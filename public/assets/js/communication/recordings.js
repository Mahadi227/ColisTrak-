(function () {
    'use strict';

    var list = document.getElementById('uccRecordingsList');
    var video = document.getElementById('uccRecordingVideo');
    var audio = document.getElementById('uccRecordingAudio');
    var placeholder = document.getElementById('uccRecordingPlaceholder');

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function formatDuration(sec) {
        if (!sec) return '—';
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        return m + ':' + String(s).padStart(2, '0');
    }

    function formatSize(bytes) {
        if (!bytes) return '';
        if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function play(item) {
        var isVideo = (item.mime_type || '').indexOf('video') >= 0 || item.call_type === 'video';
        if (video) { video.hidden = !isVideo; video.src = isVideo ? item.media_url : ''; }
        if (audio) { audio.hidden = isVideo; audio.src = !isVideo ? item.media_url : ''; }
        if (placeholder) placeholder.hidden = true;
        if (isVideo && video) video.play();
        else if (audio) audio.play();
    }

    UCC.fetch('recordings').then(function (res) {
        if (!list) return;
        if (!res.success || !res.data || !res.data.length) {
            list.innerHTML = '<p class="ucc-empty">' + UCC.label('comm_no_recordings') + '</p>';
            return;
        }
        list.innerHTML = res.data.map(function (row) {
            var icon = row.call_type === 'video' ? 'fa-video' : 'fa-phone';
            return '<button type="button" class="ucc-recording-item" data-id="' + row.id + '">' +
                '<span class="ucc-recording-icon"><i class="fa-solid ' + icon + '"></i></span>' +
                '<span class="ucc-recording-meta"><strong>' + escapeHtml(row.peer_name || '—') + '</strong>' +
                '<small>' + escapeHtml(row.created_at) + ' · ' + formatDuration(row.duration_sec) +
                (row.file_size ? ' · ' + formatSize(row.file_size) : '') + '</small></span>' +
                '<i class="fa-solid fa-play"></i></button>';
        }).join('');

        var rows = res.data;
        list.querySelectorAll('.ucc-recording-item').forEach(function (btn, index) {
            btn.addEventListener('click', function () {
                list.querySelectorAll('.ucc-recording-item').forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                play(rows[index]);
            });
        });
    });
})();
