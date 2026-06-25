(function () {
  'use strict';
  // Operations page — optional live refresh
  if (!window.BranchApi) return;
  setInterval(function () {
    BranchApi.get('operations');
  }, 120000);
})();
