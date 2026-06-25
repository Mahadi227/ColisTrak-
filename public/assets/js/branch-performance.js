(function () {
  'use strict';
  var canvas = document.getElementById('branchPerfCanvas');
  if (!canvas || !window.BranchApi) return;

  BranchApi.get('performance', { days: 30 }).then(function (res) {
    if (!res.success || !res.trend) return;
    var ctx = canvas.getContext('2d');
    var data = res.trend;
    var w = canvas.parentElement.clientWidth || 400;
    canvas.width = w;
    canvas.height = 120;
    var max = Math.max.apply(null, data.map(function (d) { return parseInt(d.cnt, 10) || 0; }).concat([1]));
    var barW = Math.max(20, (w - 40) / Math.max(data.length, 1) - 8);

    ctx.fillStyle = '#e2e8f0';
    ctx.fillRect(0, 0, w, 120);

    data.forEach(function (d, i) {
      var h = ((parseInt(d.cnt, 10) || 0) / max) * 90;
      var x = 20 + i * (barW + 8);
      ctx.fillStyle = '#0d9488';
      ctx.fillRect(x, 110 - h, barW, h);
      ctx.fillStyle = '#64748b';
      ctx.font = '10px sans-serif';
      ctx.fillText(String(d.status).slice(0, 6), x, 118);
    });
  });
})();
