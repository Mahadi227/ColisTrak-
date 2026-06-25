/**
 * ColisTrak UCC — WebRTC engine (audio + video + recording)
 */
(function () {
    'use strict';

    window.UCC = window.UCC || {};
    var cfg = window.__UCC__ || {};

    var state = {
        pc: null,
        localStream: null,
        remoteStream: null,
        call: null,
        muted: false,
        videoOff: false,
        onHold: false,
        isVideo: false,
        recordingEnabled: false,
        screenTrack: null,
        cameraTrack: null,
        mediaRecorder: null,
        recordedChunks: [],
        timer: null,
        seconds: 0,
        iceServers: [],
        pendingSignals: [],
    };

    function api(action, options) {
        return UCC.fetch(action, options);
    }

    function subscribeCall(uuid) {
        if (!uuid || !UCC._ws) return;
        UCC._wsSend({ type: 'subscribe', channel: 'call:' + uuid });
    }

    function signal(toUser, callUuid, callId, signalType, payload) {
        UCC._wsSend({
            type: 'call.signal',
            to_user: toUser,
            call_uuid: callUuid,
            call_id: callId,
            signal: signalType,
            payload: payload || {},
        });
    }

    function loadConfig() {
        return api('call_config').then(function (res) {
            if (res.success && res.data) {
                if (res.data.iceServers) state.iceServers = res.data.iceServers;
                state.recordingEnabled = !!res.data.recording_enabled;
            }
        });
    }

    function isVideoCall(call) {
        return call && (call.call_type === 'video' || state.isVideo);
    }

    function getUserMedia(audioOnly) {
        return navigator.mediaDevices.getUserMedia({
            audio: true,
            video: audioOnly ? false : { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
        });
    }

    function bindLocalVideo() {
        var local = document.getElementById('uccLocalVideo');
        if (local && state.localStream) {
            local.srcObject = state.localStream;
            local.muted = true;
            local.play().catch(function () {});
        }
    }

    function bindRemoteMedia(stream) {
        state.remoteStream = stream;
        var remoteV = document.getElementById('uccRemoteVideo');
        var remoteA = document.getElementById('uccRemoteAudio');
        if (remoteV && isVideoCall(state.call)) {
            remoteV.srcObject = stream;
            remoteV.play().catch(function () {});
            remoteV.hidden = false;
        }
        if (remoteA) {
            remoteA.srcObject = stream;
            remoteA.play().catch(function () {});
        }
        UCC._emit('call:remote_stream', { stream: stream });
    }

    function createPeer() {
        if (state.pc) state.pc.close();
        state.pc = new RTCPeerConnection({ iceServers: state.iceServers });
        state.pc.onicecandidate = function (ev) {
            if (!ev.candidate || !state.call) return;
            var peerId = state.call.is_outgoing ? state.call.callee_id : state.call.initiator_id;
            signal(peerId, state.call.uuid, state.call.id, 'ice', { candidate: ev.candidate });
        };
        state.pc.ontrack = function (ev) {
            bindRemoteMedia(ev.streams[0]);
        };
        state.pc.onconnectionstatechange = function () {
            UCC._emit('call:connection', { state: state.pc.connectionState });
            if (state.pc.connectionState === 'connected') {
                startTimer();
                startRecording();
                UCC._emit('call:active', state.call);
            }
        };
        flushPendingSignals();
    }

    function flushPendingSignals() {
        var pending = state.pendingSignals.splice(0);
        pending.forEach(function (msg) { handleSignal(msg); });
    }

    function attachLocal(stream) {
        state.localStream = stream;
        stream.getTracks().forEach(function (track) {
            state.pc.addTrack(track, stream);
        });
        bindLocalVideo();
    }

    function buildRecordingStream() {
        var tracks = [];
        if (state.localStream) {
            state.localStream.getAudioTracks().forEach(function (t) { tracks.push(t); });
            if (isVideoCall(state.call)) {
                state.localStream.getVideoTracks().forEach(function (t) { tracks.push(t); });
            }
        }
        if (state.remoteStream) {
            state.remoteStream.getAudioTracks().forEach(function (t) { tracks.push(t); });
            if (isVideoCall(state.call)) {
                state.remoteStream.getVideoTracks().forEach(function (t) { tracks.push(t); });
            }
        }
        return tracks.length ? new MediaStream(tracks) : null;
    }

    function startRecording() {
        if (!state.recordingEnabled || !window.MediaRecorder || state.mediaRecorder) return;
        var stream = buildRecordingStream();
        if (!stream) return;
        try {
            state.recordedChunks = [];
            var mime = isVideoCall(state.call) ? 'video/webm;codecs=vp8,opus' : 'audio/webm;codecs=opus';
            if (!MediaRecorder.isTypeSupported(mime)) mime = 'video/webm';
            state.mediaRecorder = new MediaRecorder(stream, { mimeType: mime });
            state.mediaRecorder.ondataavailable = function (e) {
                if (e.data && e.data.size > 0) state.recordedChunks.push(e.data);
            };
            state.mediaRecorder.start(1000);
            UCC._emit('call:recording', { active: true });
        } catch (e) {}
    }

    function stopRecordingAndUpload() {
        return new Promise(function (resolve) {
            if (!state.mediaRecorder || state.mediaRecorder.state === 'inactive') {
                resolve();
                return;
            }
            state.mediaRecorder.onstop = function () {
                UCC._emit('call:recording', { active: false });
                var blob = new Blob(state.recordedChunks, { type: state.mediaRecorder.mimeType || 'video/webm' });
                state.mediaRecorder = null;
                state.recordedChunks = [];
                if (!state.call || blob.size < 1024) {
                    resolve();
                    return;
                }
                var fd = new FormData();
                fd.append('call_id', String(state.call.id));
                fd.append('duration_sec', String(state.seconds));
                fd.append('recording', blob, 'call_' + state.call.id + '.webm');
                fetch((cfg.api || '') + (cfg.api.indexOf('?') >= 0 ? '&' : '?') + 'action=recording_upload', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: fd,
                }).finally(resolve);
            };
            try {
                state.mediaRecorder.stop();
            } catch (e) {
                resolve();
            }
        });
    }

    function startTimer() {
        stopTimer();
        state.seconds = 0;
        state.timer = setInterval(function () {
            state.seconds += 1;
            UCC._emit('call:timer', { seconds: state.seconds, label: formatTime(state.seconds) });
        }, 1000);
    }

    function stopTimer() {
        if (state.timer) clearInterval(state.timer);
        state.timer = null;
    }

    function formatTime(sec) {
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        return m + ':' + String(s).padStart(2, '0');
    }

    function cleanup() {
        stopTimer();
        if (state.localStream) {
            state.localStream.getTracks().forEach(function (t) { t.stop(); });
            state.localStream = null;
        }
        state.remoteStream = null;
        if (state.pc) {
            state.pc.close();
            state.pc = null;
        }
        state.call = null;
        state.muted = false;
        state.videoOff = false;
        state.onHold = false;
        state.isVideo = false;
        state.screenTrack = null;
        state.cameraTrack = null;
        var local = document.getElementById('uccLocalVideo');
        var remote = document.getElementById('uccRemoteVideo');
        if (local) { local.srcObject = null; local.hidden = true; }
        if (remote) { remote.srcObject = null; remote.hidden = true; }
    }

    UCC._wsHandlers = UCC._wsHandlers || [];
    UCC._wsHandlers.push(function (msg) {
        if (msg.type !== 'call.signal') return;
        handleSignal(msg);
    });

    function handleSignal(msg) {
        var sig = msg.signal;
        var payload = msg.payload || {};
        if (!state.call && sig === 'invite') {
            var callType = payload.call_type || 'audio';
            state.isVideo = callType === 'video';
            state.call = {
                id: msg.call_id || payload.call_id,
                uuid: msg.call_uuid || payload.call_uuid,
                initiator_id: msg.from_user,
                call_type: callType,
                status: 'ringing',
                is_outgoing: false,
            };
            subscribeCall(state.call.uuid);
            UCC._emit('call:incoming', {
                call_id: state.call.id,
                call_uuid: state.call.uuid,
                from_user: msg.from_user,
                initiator_id: msg.from_user,
                call_type: callType,
            });
            return;
        }
        if (!state.pc) {
            if (sig === 'offer' || sig === 'ice' || sig === 'answer') {
                state.pendingSignals.push(msg);
            }
            return;
        }
        if (sig === 'offer' && payload.sdp) {
            state.pc.setRemoteDescription(new RTCSessionDescription(payload.sdp))
                .then(function () { return state.pc.createAnswer(); })
                .then(function (answer) { return state.pc.setLocalDescription(answer); })
                .then(function () {
                    signal(msg.from_user, state.call.uuid, state.call.id, 'answer', { sdp: state.pc.localDescription });
                })
                .catch(function () {});
        }
        if (sig === 'answer' && payload.sdp) {
            state.pc.setRemoteDescription(new RTCSessionDescription(payload.sdp)).catch(function () {});
        }
        if (sig === 'ice' && payload.candidate) {
            state.pc.addIceCandidate(new RTCIceCandidate(payload.candidate)).catch(function () {});
        }
        if (sig === 'end') {
            UCC.WebRTC.hangup(false);
        }
    }

    UCC.WebRTC = {
        loadConfig: loadConfig,
        getCall: function () { return state.call; },
        isVideo: function () { return isVideoCall(state.call); },

        initiate: function (calleeId, callType) {
            state.isVideo = callType === 'video';
            return loadConfig().then(function () {
                return api('call_initiate', { method: 'POST', body: { callee_id: calleeId, call_type: callType || 'audio' } });
            }).then(function (res) {
                if (!res.success || !res.data) throw new Error(res.error || 'failed');
                state.call = res.data;
                subscribeCall(state.call.uuid);
                return getUserMedia(callType !== 'video').then(function (stream) {
                    var cam = stream.getVideoTracks()[0];
                    if (cam) state.cameraTrack = cam;
                    createPeer();
                    attachLocal(stream);
                    UCC._emit('call:video_mode', { video: state.isVideo });
                    return state.pc.createOffer().then(function (offer) {
                        return state.pc.setLocalDescription(offer);
                    }).then(function () {
                        signal(state.call.callee_id, state.call.uuid, state.call.id, 'invite', {
                            call_type: state.call.call_type,
                            call_id: state.call.id,
                        });
                        signal(state.call.callee_id, state.call.uuid, state.call.id, 'offer', { sdp: state.pc.localDescription });
                        UCC._emit('call:outgoing', state.call);
                        return state.call;
                    });
                });
            });
        },

        answer: function (callId) {
            return loadConfig().then(function () {
                return api('call_answer', { method: 'POST', body: { call_id: callId } });
            }).then(function (res) {
                if (!res.success || !res.data) throw new Error(res.error || 'failed');
                state.call = res.data;
                state.isVideo = state.call.call_type === 'video';
                subscribeCall(state.call.uuid);
                return getUserMedia(state.call.call_type !== 'video').then(function (stream) {
                    var cam = stream.getVideoTracks()[0];
                    if (cam) state.cameraTrack = cam;
                    createPeer();
                    attachLocal(stream);
                    UCC._emit('call:video_mode', { video: state.isVideo });
                    return state.call;
                });
            });
        },

        reject: function (callId) {
            return stopRecordingAndUpload().then(function () {
                return api('call_reject', { method: 'POST', body: { call_id: callId } });
            }).then(function () {
                signal(null, state.call && state.call.uuid, callId, 'end', {});
                cleanup();
                UCC._emit('call:ended', {});
            });
        },

        hangup: function (notifyApi) {
            var callId = state.call && state.call.id;
            return stopRecordingAndUpload().then(function () {
                if (notifyApi !== false && callId) {
                    var peerId = state.call.is_outgoing ? state.call.callee_id : state.call.initiator_id;
                    signal(peerId, state.call.uuid, callId, 'end', {});
                    return api('call_end', { method: 'POST', body: { call_id: callId } });
                }
            }).finally(function () {
                cleanup();
                UCC._emit('call:ended', {});
            });
        },

        toggleMute: function () {
            if (!state.localStream) return;
            state.muted = !state.muted;
            state.localStream.getAudioTracks().forEach(function (t) { t.enabled = !state.muted; });
            if (state.call) {
                api('call_mute', { method: 'POST', body: { call_id: state.call.id, mute: state.muted } });
            }
            UCC._emit('call:mute', { muted: state.muted });
        },

        toggleCamera: function () {
            if (!state.localStream || !isVideoCall(state.call)) return;
            state.videoOff = !state.videoOff;
            state.localStream.getVideoTracks().forEach(function (t) { t.enabled = !state.videoOff; });
            if (state.call) {
                api('call_mute', { method: 'POST', body: { call_id: state.call.id, mute: state.muted, mute_video: state.videoOff } });
            }
            UCC._emit('call:video', { off: state.videoOff });
        },

        toggleHold: function () {
            if (!state.call) return;
            state.onHold = !state.onHold;
            api('call_hold', { method: 'POST', body: { call_id: state.call.id, hold: state.onHold } }).then(function () {
                UCC._emit('call:hold', { hold: state.onHold });
            });
        },

        toggleFullscreen: function () {
            var el = document.getElementById('uccRemoteVideo');
            if (!el) return;
            if (!document.fullscreenElement) {
                el.requestFullscreen().catch(function () {});
            } else {
                document.exitFullscreen();
            }
        },

        toggleScreenShare: function () {
            if (!state.pc || !state.call || !navigator.mediaDevices.getDisplayMedia) {
                return Promise.resolve(false);
            }

            function renegotiate(peerId) {
                return state.pc.createOffer().then(function (offer) {
                    return state.pc.setLocalDescription(offer);
                }).then(function () {
                    signal(peerId, state.call.uuid, state.call.id, 'offer', { sdp: state.pc.localDescription, renegotiate: true });
                    return true;
                }).catch(function () { return false; });
            }

            function videoSender() {
                return state.pc.getSenders().find(function (s) { return s.track && s.track.kind === 'video'; }) || null;
            }

            if (state.screenTrack) {
                var track = state.screenTrack;
                state.screenTrack = null;
                track.stop();
                var restore = state.cameraTrack;
                var sender = videoSender();
                if (sender && restore) {
                    return sender.replaceTrack(restore).then(function () {
                        bindLocalVideo();
                        UCC._emit('call:screenshare', { active: false });
                        var peerId = state.call.is_outgoing ? state.call.callee_id : state.call.initiator_id;
                        return renegotiate(peerId);
                    });
                }
                UCC._emit('call:screenshare', { active: false });
                return Promise.resolve(false);
            }

            return navigator.mediaDevices.getDisplayMedia({ video: true, audio: false }).then(function (displayStream) {
                var screen = displayStream.getVideoTracks()[0];
                if (!screen) return false;
                if (!state.cameraTrack && state.localStream) {
                    var cam = state.localStream.getVideoTracks()[0];
                    if (cam) state.cameraTrack = cam;
                }
                state.screenTrack = screen;
                screen.onended = function () {
                    if (state.screenTrack) UCC.WebRTC.toggleScreenShare();
                };
                if (state.localStream && !state.localStream.getTracks().includes(screen)) {
                    state.localStream.addTrack(screen);
                }
                bindLocalVideo();
                var sender = videoSender();
                var op = sender ? sender.replaceTrack(screen) : state.pc.addTrack(screen, displayStream);
                return Promise.resolve(op).then(function () {
                    UCC._emit('call:screenshare', { active: true });
                    var peerId = state.call.is_outgoing ? state.call.callee_id : state.call.initiator_id;
                    return renegotiate(peerId);
                });
            }).catch(function () { return false; });
        },

        setCallMeta: function (call) {
            state.call = call;
            state.isVideo = call && call.call_type === 'video';
            if (call && call.uuid) subscribeCall(call.uuid);
        },

        onOfferAsCallee: function () {},
    };

    UCC._emit = UCC._emit || function (name, detail) {
        document.dispatchEvent(new CustomEvent(name, { detail: detail || {} }));
    };

    document.addEventListener('DOMContentLoaded', function () {
        loadConfig();
        api('call_active').then(function (res) {
            if (res.success && res.data && res.data.status === 'ringing' && !res.data.is_outgoing) {
                UCC._emit('call:incoming', res.data);
            }
        });
    });
})();
