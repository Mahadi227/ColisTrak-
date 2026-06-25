/**
 * ColisTrak UCC — mesh conference room (Phase 4)
 */
(function () {
    'use strict';

    var cfg = window.__UCC__ || {};
    var myId = String(cfg.userId || '');
    var room = null;
    var iceServers = [];
    var peers = {};
    var localStream = null;
    var lkRoom = null;

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function api(action, options) {
        return UCC.fetch(action, options);
    }

    function subscribeRoom(uuid) {
        if (!uuid || !UCC._ws) return;
        UCC._wsSend({ type: 'subscribe', channel: 'conference:' + uuid });
    }

    function signal(toUser, roomUuid, signalType, payload) {
        UCC._wsSend({
            type: 'conference.signal',
            to_user: toUser,
            room_uuid: roomUuid,
            signal: signalType,
            payload: payload || {},
        });
    }

    function loadConfig() {
        return api('call_config').then(function (res) {
            if (res.success && res.data && res.data.iceServers) {
                iceServers = res.data.iceServers;
            }
        });
    }

    function getUserMedia(audioOnly) {
        return navigator.mediaDevices.getUserMedia({
            audio: true,
            video: audioOnly ? false : { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
        });
    }

    function showLobby() {
        var lobby = document.getElementById('uccConferenceLobby');
        var roomEl = document.getElementById('uccConferenceRoom');
        if (lobby) lobby.hidden = false;
        if (roomEl) roomEl.hidden = true;
        cleanupPeers();
        room = null;
        loadList();
    }

    function showRoom(data) {
        room = data;
        var lobby = document.getElementById('uccConferenceLobby');
        var roomEl = document.getElementById('uccConferenceRoom');
        if (lobby) lobby.hidden = true;
        if (roomEl) roomEl.hidden = false;
        var title = document.getElementById('uccConfRoomTitle');
        var meta = document.getElementById('uccConfRoomMeta');
        if (title) title.textContent = data.title || 'Meeting';
        var modeLabel = data.sfu_provider === 'livekit' ? 'LiveKit SFU' : 'Mesh P2P';
        if (meta) meta.textContent = (data.uuid || '') + ' · ' + modeLabel;
        subscribeRoom(data.uuid);
        renderParticipants(data.participants || []);
        if (data.sfu_provider === 'livekit' && data.livekit_token) {
            return connectLiveKit(data);
        }
        setupMesh(data.participants || []);
        return Promise.resolve();
    }

    function loadLiveKitScript() {
        return new Promise(function (resolve, reject) {
            if (window.LivekitClient) {
                resolve();
                return;
            }
            var s = document.createElement('script');
            s.src = 'https://unpkg.com/livekit-client@2/dist/livekit-client.umd.min.js';
            s.onload = function () { resolve(); };
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    function connectLiveKit(data) {
        var tokenData = data.livekit_token;
        if (!tokenData || !tokenData.token || !tokenData.url) {
            setupMesh(data.participants || []);
            return Promise.resolve();
        }
        return loadLiveKitScript().then(function () {
            var LK = window.LivekitClient;
            if (!LK) throw new Error('livekit_unavailable');
            lkRoom = new LK.Room({ adaptiveStream: true, dynacast: true });
            lkRoom.on(LK.RoomEvent.TrackSubscribed, function (track, publication, participant) {
                var uid = String(participant.identity || '').replace('user_', '');
                var tile = document.getElementById('uccConfTile_' + uid);
                if (!tile) videoTile(uid, participant.name || uid, null);
                tile = document.getElementById('uccConfTile_' + uid);
                if (!tile) return;
                var media = track.attach();
                if (track.kind === 'video') {
                    var video = tile.querySelector('video');
                    if (video) video.replaceWith(media);
                    else tile.insertBefore(media, tile.firstChild);
                }
            });
            return lkRoom.connect(tokenData.url, tokenData.token).then(function () {
                var audioOnly = data.call_type === 'audio';
                return lkRoom.localParticipant.setMicrophoneEnabled(true).then(function () {
                    if (!audioOnly) {
                        return lkRoom.localParticipant.setCameraEnabled(true).then(function () {
                            var pub = lkRoom.localParticipant.getTrackPublication(LK.Track.Source.Camera);
                            if (pub && pub.track) {
                                videoTile(myId, 'You', null);
                                var tile = document.getElementById('uccConfTile_' + myId);
                                if (tile) {
                                    var v = pub.track.attach();
                                    var old = tile.querySelector('video');
                                    if (old) old.replaceWith(v);
                                }
                            }
                        });
                    }
                    videoTile(myId, 'You', null);
                });
            });
        }).catch(function () {
            setupMesh(data.participants || []);
        });
    }

    function renderParticipants(list) {
        var ul = document.getElementById('uccConfParticipants');
        if (!ul) return;
        ul.innerHTML = list.map(function (p) {
            return '<li><i class="fa-solid fa-user"></i> ' + escapeHtml(p.name) +
                (String(p.user_id) === myId ? ' <em>(you)</em>' : '') + '</li>';
        }).join('') || '<li class="ucc-empty">—</li>';
    }

    function videoTile(userId, name, stream) {
        var grid = document.getElementById('uccConfVideoGrid');
        if (!grid) return;
        var id = 'uccConfTile_' + userId;
        var tile = document.getElementById(id);
        if (!tile) {
            tile = document.createElement('div');
            tile.className = 'ucc-conf-tile';
            tile.id = id;
            tile.innerHTML = '<video autoplay playsinline></video><span class="ucc-conf-tile-label"></span>';
            grid.appendChild(tile);
        }
        var video = tile.querySelector('video');
        var label = tile.querySelector('.ucc-conf-tile-label');
        if (video && stream) {
            video.srcObject = stream;
            video.muted = String(userId) === myId;
            video.play().catch(function () {});
        }
        if (label) label.textContent = name || ('User ' + userId);
    }

    function removeTile(userId) {
        var tile = document.getElementById('uccConfTile_' + userId);
        if (tile) tile.remove();
    }

    function cleanupPeers() {
        if (lkRoom) {
            try { lkRoom.disconnect(); } catch (e) {}
            lkRoom = null;
        }
        Object.keys(peers).forEach(function (uid) {
            try { peers[uid].pc.close(); } catch (e) {}
            removeTile(uid);
        });
        peers = {};
        if (localStream) {
            localStream.getTracks().forEach(function (t) { t.stop(); });
            localStream = null;
        }
        removeTile(myId);
    }

    function createPeer(remoteId, remoteName, isInitiator) {
        if (peers[remoteId] || remoteId === myId) return peers[remoteId];
        var pc = new RTCPeerConnection({ iceServers: iceServers });
        var entry = { pc: pc, name: remoteName || ('User ' + remoteId) };
        peers[remoteId] = entry;

        if (localStream) {
            localStream.getTracks().forEach(function (track) {
                pc.addTrack(track, localStream);
            });
        }

        pc.onicecandidate = function (ev) {
            if (!ev.candidate || !room) return;
            signal(remoteId, room.uuid, 'ice', { candidate: ev.candidate });
        };

        pc.ontrack = function (ev) {
            videoTile(remoteId, entry.name, ev.streams[0]);
        };

        if (isInitiator) {
            pc.createOffer().then(function (offer) {
                return pc.setLocalDescription(offer);
            }).then(function () {
                signal(remoteId, room.uuid, 'offer', { sdp: pc.localDescription });
            }).catch(function () {});
        }

        return entry;
    }

    function setupMesh(participants) {
        if (!room) return;
        videoTile(myId, 'You', localStream);
        participants.forEach(function (p) {
            var uid = String(p.user_id);
            if (uid === myId) return;
            var initiator = parseInt(myId, 10) < parseInt(uid, 10);
            createPeer(uid, p.name, initiator);
        });
    }

    function handleSignal(msg) {
        if (!room || msg.room_uuid !== room.uuid) return;
        var from = String(msg.from_user);
        if (from === myId) return;
        var sig = msg.signal;
        var payload = msg.payload || {};
        var entry = peers[from] || createPeer(from, 'User ' + from, false);
        var pc = entry.pc;

        if (sig === 'offer' && payload.sdp) {
            pc.setRemoteDescription(new RTCSessionDescription(payload.sdp))
                .then(function () { return pc.createAnswer(); })
                .then(function (answer) { return pc.setLocalDescription(answer); })
                .then(function () {
                    signal(from, room.uuid, 'answer', { sdp: pc.localDescription });
                })
                .catch(function () {});
        }
        if (sig === 'answer' && payload.sdp) {
            pc.setRemoteDescription(new RTCSessionDescription(payload.sdp)).catch(function () {});
        }
        if (sig === 'ice' && payload.candidate) {
            pc.addIceCandidate(new RTCIceCandidate(payload.candidate)).catch(function () {});
        }
        if (sig === 'leave') {
            try { pc.close(); } catch (e) {}
            delete peers[from];
            removeTile(from);
        }
    }

    function joinRoom(uuid) {
        return loadConfig().then(function () {
            return api('conference_join', { method: 'POST', body: { room_uuid: uuid } });
        }).then(function (res) {
            if (!res.success || !res.data) throw new Error(res.error || 'failed');
            if (res.data.sfu_provider === 'livekit' && res.data.livekit_token) {
                return showRoom(res.data);
            }
            var audioOnly = res.data.call_type === 'audio';
            return getUserMedia(audioOnly).then(function (stream) {
                localStream = stream;
                return showRoom(res.data);
            });
        });
    }

    function leaveRoom() {
        if (!room) {
            showLobby();
            return;
        }
        var uuid = room.uuid;
        Object.keys(peers).forEach(function (uid) {
            signal(uid, uuid, 'leave', {});
        });
        api('conference_leave', { method: 'POST', body: { room_uuid: uuid } }).finally(function () {
            cleanupPeers();
            showLobby();
        });
    }

    function loadList() {
        api('conference_list').then(function (res) {
            var el = document.getElementById('uccConferenceList');
            if (!el) return;
            var items = (res.success && res.data) ? res.data : [];
            if (!items.length) {
                el.innerHTML = '<li class="ucc-empty">—</li>';
                return;
            }
            el.innerHTML = items.map(function (r) {
                return '<li class="ucc-conference-item">' +
                    '<div><strong>' + escapeHtml(r.title) + '</strong>' +
                    '<span>' + escapeHtml(r.host_name) + ' · ' + r.participant_count + ' p.</span></div>' +
                    '<button type="button" class="ucc-btn-sm" data-uuid="' + escapeHtml(r.uuid) + '">' +
                    escapeHtml(UCC.label('comm_conference_join')) + '</button></li>';
            }).join('');
            el.querySelectorAll('[data-uuid]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    joinRoom(btn.getAttribute('data-uuid')).catch(function () {});
                });
            });
        });
    }

    UCC._wsHandlers = UCC._wsHandlers || [];
    UCC._wsHandlers.push(function (msg) {
        if (msg.type === 'conference.signal') handleSignal(msg);
    });

    var createForm = document.getElementById('uccCreateConference');
    if (createForm) {
        createForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var title = document.getElementById('uccConfTitle');
            var type = document.getElementById('uccConfType');
            api('conference_create', {
                method: 'POST',
                body: {
                    title: title ? title.value : '',
                    call_type: type ? type.value : 'video',
                },
            }).then(function (res) {
                if (res.success && res.data && res.data.uuid) {
                    if (res.data.sfu_provider === 'livekit' && res.data.livekit_token) {
                        showRoom(res.data).catch(function () {});
                    } else {
                        joinRoom(res.data.uuid).catch(function () {});
                    }
                }
            });
        });
    }

    var joinBtn = document.getElementById('uccConfJoinBtn');
    if (joinBtn) {
        joinBtn.addEventListener('click', function () {
            var input = document.getElementById('uccConfJoinUuid');
            var uuid = input ? input.value.trim() : '';
            if (uuid) joinRoom(uuid).catch(function () {});
        });
    }

    var leaveBtn = document.getElementById('uccConfLeaveBtn');
    if (leaveBtn) leaveBtn.addEventListener('click', leaveRoom);

    document.addEventListener('DOMContentLoaded', function () {
        loadList();
        setInterval(function () {
            if (!room) loadList();
        }, 20000);
    });
})();
