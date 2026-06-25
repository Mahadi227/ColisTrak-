(function () {
  'use strict';
  var form = document.getElementById('agentRegisterCustomer');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var data = Object.fromEntries(new FormData(form));
    AgentApi.post('register_customer', data).then(function (res) {
      if (res.success) {
        agentToast((window.__AGENT__ && window.__AGENT__.labels.customer_registered) || 'OK', true);
        form.reset();
      } else {
        agentToast(res.error || res.message || 'Error', false);
      }
    });
  });

  function cfgLabel(k) {
    return (window.__AGENT__ && window.__AGENT__.labels && window.__AGENT__.labels[k]) || null;
  }
})();
