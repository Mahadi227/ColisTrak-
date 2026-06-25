(function () {
  'use strict';
  var filter = document.getElementById('whInvFilter');
  var table = document.getElementById('whInvTable');

  filter?.addEventListener('input', function () {
    var q = filter.value.trim().toLowerCase();
    table?.querySelectorAll('tbody tr[data-search]').forEach(function (tr) {
      tr.hidden = q !== '' && tr.getAttribute('data-search').indexOf(q) < 0;
    });
  });
})();
