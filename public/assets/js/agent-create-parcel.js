(function () {
  'use strict';

  var form = document.getElementById('agentCreateParcel');
  var success = document.getElementById('agentCreateSuccess');
  var search = document.getElementById('senderSearch');
  var results = document.getElementById('senderResults');
  var senderId = document.getElementById('senderCustomerId');
  var senderLabel = document.getElementById('senderSelected');
  var timer;

  if (search) {
    search.addEventListener('input', function () {
      clearTimeout(timer);
      var q = search.value.trim();
      if (q.length < 2) { results.hidden = true; return; }
      timer = setTimeout(function () {
        AgentApi.get('customers', { q: q }).then(function (res) {
          if (!res.rows || !res.rows.length) { results.hidden = true; return; }
          results.innerHTML = res.rows.map(function (c) {
            return '<button type="button" data-id="' + c.id + '" data-name="' + agentEsc(c.full_name) + '" data-phone="' + agentEsc(c.phone) + '">' +
              agentEsc(c.full_name) + ' · ' + agentEsc(c.phone) + '</button>';
          }).join('');
          results.hidden = false;
          results.querySelectorAll('button').forEach(function (btn) {
            btn.addEventListener('click', function () {
              senderId.value = btn.getAttribute('data-id');
              senderLabel.textContent = btn.getAttribute('data-name') + ' (' + btn.getAttribute('data-phone') + ')';
              results.hidden = true;
              search.value = '';
            });
          });
        });
      }, 200);
    });
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!senderId.value) {
        var q = search.value.trim();
        if (q.length >= 2) {
          document.getElementById('newCustomerName').value = q;
          document.getElementById('newCustomerPhone').value = document.querySelector('[name="receiver_phone"]')?.value || '0700000000';
        } else {
          agentToast('Select or enter sender', false);
          return;
        }
      }
      var data = Object.fromEntries(new FormData(form));
      AgentApi.post('create_parcel', data).then(function (res) {
        if (!res.success) { agentToast(res.error || 'Error', false); return; }
        form.hidden = true;
        success.hidden = false;
        document.getElementById('createdTracking').textContent = res.tracking_number;
        document.getElementById('createdBarcode').textContent = res.barcode_value || '';
        document.getElementById('createdLabelPreview').innerHTML =
          '<img src="' + agentQrUrl(res.tracking_number) + '" width="160" alt="QR">';
        document.getElementById('btnViewQr').href = 'qr_code.php?code=' + encodeURIComponent(res.tracking_number);
        document.getElementById('btnPrintLabel').onclick = function () {
          window.open('print_labels.php?code=' + encodeURIComponent(res.tracking_number), '_blank');
        };
        agentToast(window.__AGENT__.labels.parcel_created, true);
      });
    });
  }
})();
