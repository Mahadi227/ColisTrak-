(function () {
  'use strict';
  var list = document.getElementById('cashierNotifList');
  function load() {
    CashierApi.get('notifications').then(function (res) {
      if (!res.rows || !res.rows.length) { list.innerHTML = '<li class="cashier-muted">—</li>'; return; }
      list.innerHTML = res.rows.map(function (n) {
        var unread = !n.is_read || n.is_read === '0';
        return '<li class="' + (unread ? 'is-unread' : '') + '" data-id="' + n.id + '"><strong>' + cashierEsc(n.title) + '</strong><br>' + cashierEsc(n.message) + '</li>';
      }).join('');
      list.querySelectorAll('.is-unread').forEach(function (li) {
        li.addEventListener('click', function () {
          CashierApi.post('mark_notification_read', { id: li.getAttribute('data-id') }).then(load);
        });
      });
    });
  }
  document.getElementById('cashierNotifMarkAll')?.addEventListener('click', function () {
    CashierApi.post('mark_all_notifications_read').then(load);
  });
  load();
})();
