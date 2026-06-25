(function () {
  'use strict';
  document.getElementById('exportReportCsv')?.addEventListener('click', function () {
    var el = document.getElementById('reportExport');
    el.hidden = false;
    var rows = [['metric', 'value']];
    el.querySelectorAll('.cashier-report-row').forEach(function (row) {
      var spans = row.querySelectorAll('span, strong');
      if (spans.length >= 2) rows.push([spans[0].textContent, spans[1].textContent]);
    });
    var csv = rows.map(function (r) { return r.map(function (c) { return '"' + String(c).replace(/"/g, '""') + '"'; }).join(','); }).join('\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'cashier-report.csv';
    a.click();
  });
})();
