(function () {
  'use strict';

  var btn = document.getElementById('branchExportCsv');
  var section = document.getElementById('branchReportData');

  if (btn && section) {
    btn.addEventListener('click', function () {
      var rows = [['metric', 'value']];
      section.querySelectorAll('.branch-report-row').forEach(function (row) {
        var spans = row.querySelectorAll('span, strong');
        if (spans.length >= 2) {
          rows.push([spans[0].textContent, spans[1].textContent]);
        }
      });
      var csv = rows.map(function (r) {
        return r.map(function (c) { return '"' + String(c).replace(/"/g, '""') + '"'; }).join(',');
      }).join('\n');
      var blob = new Blob([csv], { type: 'text/csv' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'branch-report.csv';
      a.click();
    });
  }
})();
