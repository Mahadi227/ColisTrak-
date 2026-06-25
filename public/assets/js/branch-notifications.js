(function () {
  'use strict';

  var list = document.getElementById('branchNotificationsList');
  var refresh = document.getElementById('branchNotifRefresh');
  var markAll = document.getElementById('branchNotifMarkAll');

  function load() {
    if (!list || !window.BranchApi) return;
    BranchApi.get('notifications').then(function (res) {
      if (!res.success || !res.rows || !res.rows.length) {
        list.innerHTML = '<li class="branch-empty">—</li>';
        return;
      }
      list.innerHTML = res.rows.map(function (n) {
        var unread = !n.is_read || n.is_read === '0' || n.is_read === 0;
        return '<li class="branch-notif-item' + (unread ? ' is-unread' : '') + '" data-id="' + n.id + '">' +
          '<strong>' + branchEsc(n.title) + '</strong><br>' +
          '<span>' + branchEsc(n.message) + '</span><br>' +
          '<small>' + branchEsc(n.created_at) + '</small></li>';
      }).join('');

      list.querySelectorAll('.branch-notif-item.is-unread').forEach(function (item) {
        item.style.cursor = 'pointer';
        item.addEventListener('click', function () {
          BranchApi.post('mark_notification_read', { id: item.getAttribute('data-id') }).then(load);
        });
      });
    });
  }

  if (refresh) refresh.addEventListener('click', load);
  if (markAll) markAll.addEventListener('click', function () {
    BranchApi.post('mark_all_notifications_read').then(load);
  });
  load();
})();
