(function () {
  'use strict';
  var list = document.getElementById('agentNotifList');
  function load() {
    AgentApi.get('notifications').then(function (res) {
      if (!res.rows || !res.rows.length) { list.innerHTML = '<li class="agent-muted">—</li>'; return; }
      list.innerHTML = res.rows.map(function (n) {
        var unread = !n.is_read || n.is_read === '0';
        return '<li class="' + (unread ? 'is-unread' : '') + '" data-id="' + n.id + '"><strong>' + agentEsc(n.title) + '</strong><br>' +
          agentEsc(n.message) + '<br><small>' + agentEsc(n.created_at) + '</small></li>';
      }).join('');
      list.querySelectorAll('.is-unread').forEach(function (li) {
        li.addEventListener('click', function () {
          AgentApi.post('mark_notification_read', { id: li.getAttribute('data-id') }).then(load);
        });
      });
    });
  }
  document.getElementById('agentNotifMarkAll')?.addEventListener('click', function () {
    AgentApi.post('mark_all_notifications_read').then(load);
  });
  load();
})();
