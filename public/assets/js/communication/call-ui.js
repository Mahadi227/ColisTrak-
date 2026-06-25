/**
 * Shared call overlay UI (incoming + active + video)
 */
(function () {
    'use strict';

    var overlay = document.getElementById('uccCallOverlay');
    if (!overlay) return;

    var els = {
        card: document.getElementById('uccCallCard'),
        videoWrap: document.getElementById('uccCallVideoWrap'),
        avatar: document.getElementById('uccCallAvatar'),
        peer: document.getElementById('uccCallPeerName'),
        status: document.getElementById('uccCallStatus'),
        timer: document.getElementById('uccCallTimer'),
        incoming: document.getElementById('uccCallActionsIncoming'),
        active: document.getElementById('uccCallActionsActive'),
        answer: document.getElementById('uccCallAnswer'),
        reject: document.getElementById('uccCallReject'),
        end: document.getElementById('uccCallEnd'),
        mute: document.getElementById('uccCallMute'),
        hold: document.getElementById('uccCallHold'),
        camera: document.getElementById('uccCallCamera'),
        fullscreen: document.getElementById('uccCallFullscreen'),
        screenshare: document.getElementById('uccCallScreenshare'),
        rec: document.getElementById('uccRecIndicator'),
    };

    var pendingCallId = null;

    function setVideoMode(on) {
        if (els.videoWrap) els.videoWrap.hidden = !on;
        if (els.avatar) els.avatar.hidden = on;
        if (els.card) els.card.classList.toggle('is-video', on);
        if (els.camera) els.camera.hidden = !on;
        if (els.fullscreen) els.fullscreen.hidden = !on;
        if (els.screenshare) els.screenshare.hidden = !on;
    }

    function show(mode, name, statusText, isVideo) {
        overlay.hidden = false;
        setVideoMode(!!isVideo);
        if (els.peer) els.peer.textContent = name || '—';
        if (els.status) els.status.textContent = statusText || '';
        if (els.incoming) els.incoming.hidden = mode !== 'incoming';
        if (els.active) els.active.hidden = mode !== 'active';
        if (els.timer) els.timer.hidden = mode !== 'active';
    }

    function hide() {
        overlay.hidden = true;
        pendingCallId = null;
        setVideoMode(false);
        if (els.timer) {
            els.timer.hidden = true;
            els.timer.textContent = '0:00';
        }
        if (els.rec) els.rec.hidden = true;
    }

    document.addEventListener('call:incoming', function (ev) {
        var d = ev.detail || {};
        pendingCallId = d.call_id || d.id;
        var isVideo = d.call_type === 'video';
        var name = d.peer_name || d.initiator_name || ('User #' + (d.from_user || d.initiator_id || ''));
        show('incoming', name, UCC.label('comm_call_incoming'), isVideo);
        if (window.UCC && UCC.WebRTC) UCC.WebRTC.setCallMeta(d);
    });

    document.addEventListener('call:outgoing', function (ev) {
        var d = ev.detail || {};
        show('active', d.peer_name || '—', UCC.label('comm_call_connecting'), d.call_type === 'video');
    });

    document.addEventListener('call:video_mode', function (ev) {
        setVideoMode(!!(ev.detail && ev.detail.video));
    });

    document.addEventListener('call:active', function (ev) {
        var d = ev.detail || {};
        show('active', d.peer_name || '—', UCC.label('comm_call_active'), d.call_type === 'video' || (UCC.WebRTC && UCC.WebRTC.isVideo()));
    });

    document.addEventListener('call:ended', hide);
    document.addEventListener('call:timer', function (ev) {
        if (els.timer && ev.detail) els.timer.textContent = ev.detail.label || '0:00';
    });
    document.addEventListener('call:connection', function (ev) {
        if (els.status && ev.detail) els.status.textContent = ev.detail.state || '';
    });
    document.addEventListener('call:recording', function (ev) {
        if (els.rec) els.rec.hidden = !(ev.detail && ev.detail.active);
    });

    document.addEventListener('call:screenshare', function (ev) {
        if (els.screenshare) els.screenshare.classList.toggle('is-active', !!(ev.detail && ev.detail.active));
    });

    if (els.answer) {
        els.answer.addEventListener('click', function () {
            if (!pendingCallId || !UCC.WebRTC) return;
            UCC.WebRTC.answer(pendingCallId).catch(function () { hide(); });
        });
    }
    if (els.reject) {
        els.reject.addEventListener('click', function () {
            if (pendingCallId && UCC.WebRTC) UCC.WebRTC.reject(pendingCallId);
            else hide();
        });
    }
    if (els.end) els.end.addEventListener('click', function () { if (UCC.WebRTC) UCC.WebRTC.hangup(true); });
    if (els.mute) els.mute.addEventListener('click', function () { if (UCC.WebRTC) UCC.WebRTC.toggleMute(); });
    if (els.hold) els.hold.addEventListener('click', function () { if (UCC.WebRTC) UCC.WebRTC.toggleHold(); });
    if (els.camera) els.camera.addEventListener('click', function () { if (UCC.WebRTC) UCC.WebRTC.toggleCamera(); });
    if (els.fullscreen) els.fullscreen.addEventListener('click', function () { if (UCC.WebRTC) UCC.WebRTC.toggleFullscreen(); });
    if (els.screenshare) els.screenshare.addEventListener('click', function () { if (UCC.WebRTC) UCC.WebRTC.toggleScreenShare(); });

    window.UCC = window.UCC || {};
    UCC.CallUI = { show: show, hide: hide, setVideoMode: setVideoMode };
})();
