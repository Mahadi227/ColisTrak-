(function () {
    'use strict';

    var activeEntryId = null;

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    function loadWorkspace() {
        UCC.fetch('support_workspace').then(function (res) {
            if (!res.success || !res.data) return;
            var d = res.data;
            var stats = d.stats || {};
            var cb = document.getElementById('uccStatCallbacks');
            var tk = document.getElementById('uccStatTickets');
            var cl = document.getElementById('uccStatCalls');
            if (cb) cb.textContent = String(stats.waiting_callbacks || 0);
            if (tk) tk.textContent = String(stats.open_tickets || 0);
            if (cl) cl.textContent = String(stats.active_calls || 0);
            renderCallbacks(d.callbacks || []);
            renderTickets(d.tickets || []);
            if (d.queue) {
                renderAcdQueue(d.queue.waiting || []);
                renderAgents(d.queue.agents || []);
            }
        });
    }

    function renderAcdQueue(items) {
        var el = document.getElementById('uccAcdQueue');
        if (!el) return;
        if (!items.length) {
            el.innerHTML = '<li class="ucc-empty">—</li>';
            return;
        }
        el.innerHTML = items.map(function (e) {
            return '<li class="ucc-queue-item">' +
                '<div><strong>' + escapeHtml(e.driver_name || '—') + '</strong>' +
                '<span>P' + e.priority + ' · ' + escapeHtml(e.enqueued_at) + '</span>' +
                (e.wait_reason ? '<em>' + escapeHtml(e.wait_reason) + '</em>' : '') +
                (e.phone ? '<span>' + escapeHtml(e.phone) + '</span>' : '') + '</div></li>';
        }).join('');
    }

    function renderAgents(items) {
        var el = document.getElementById('uccAcdAgents');
        if (!el) return;
        el.innerHTML = items.map(function (a) {
            return '<li><span class="ucc-badge ucc-badge-' + escapeHtml(a.status) + '">' +
                escapeHtml(a.status) + '</span> ' + escapeHtml(a.name) + '</li>';
        }).join('') || '<li class="ucc-empty">—</li>';
    }

    function renderCallbacks(items) {
        var el = document.getElementById('uccCallbackList');
        if (!el) return;
        if (!items.length) {
            el.innerHTML = '<li class="ucc-empty">—</li>';
            return;
        }
        el.innerHTML = items.map(function (c) {
            return '<li class="ucc-queue-item">' +
                '<div><strong>' + escapeHtml(c.driver_name || ('#' + c.driver_id)) + '</strong>' +
                '<span>' + escapeHtml(c.phone) + ' · ' + escapeHtml(c.created_at) + '</span>' +
                (c.notes ? '<em>' + escapeHtml(c.notes) + '</em>' : '') + '</div>' +
                '<button type="button" class="ucc-btn-sm" data-cb="' + c.id + '" data-driver="' + c.driver_id + '">' +
                escapeHtml(UCC.label('comm_support_claim')) + '</button></li>';
        }).join('');
        el.querySelectorAll('[data-cb]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-cb'), 10);
                var driverId = parseInt(btn.getAttribute('data-driver'), 10);
                UCC.fetch('support_claim_callback', { method: 'POST', body: { callback_id: id } }).then(function () {
                    loadWorkspace();
                    if (driverId && UCC.WebRTC) {
                        UCC.WebRTC.initiate(driverId, 'audio').catch(function () {});
                    }
                    loadContext(driverId);
                });
            });
        });
    }

    function renderTickets(items) {
        var el = document.getElementById('uccTicketList');
        if (!el) return;
        el.innerHTML = items.map(function (t) {
            return '<li><strong>' + escapeHtml(t.reference) + '</strong> ' + escapeHtml(t.subject) +
                ' <span class="ucc-badge">' + escapeHtml(t.status) + '</span></li>';
        }).join('') || '<li class="ucc-empty">—</li>';
    }

    function loadContext(userId) {
        if (!userId) return;
        UCC.fetch('support_context', { params: { user_id: userId } }).then(function (res) {
            var body = document.getElementById('uccContextBody');
            if (!body || !res.success || !res.data) return;
            var u = res.data.user || {};
            var parcels = res.data.parcels || [];
            body.innerHTML = '<p><strong>' + escapeHtml(u.name) + '</strong><br>' +
                escapeHtml(u.phone) + '<br>' + escapeHtml(u.agency) + '</p>' +
                '<h3>Colis</h3><ul>' + parcels.map(function (p) {
                    return '<li>' + escapeHtml(p.tracking_number) + ' — ' + escapeHtml(p.status) + '</li>';
                }).join('') + '</ul>';
        });
    }

    function setAgentStatus(status) {
        UCC.fetch('queue_agent_status', { method: 'POST', body: { status: status } }).then(function () {
            document.querySelectorAll('#uccAgentStatus [data-status]').forEach(function (btn) {
                btn.classList.toggle('is-active', btn.getAttribute('data-status') === status);
            });
            loadWorkspace();
        });
    }

    var statusBar = document.getElementById('uccAgentStatus');
    if (statusBar) {
        statusBar.querySelectorAll('[data-status]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setAgentStatus(btn.getAttribute('data-status') || 'available');
            });
        });
    }

    var assignBtn = document.getElementById('uccQueueAssign');
    if (assignBtn) {
        assignBtn.addEventListener('click', function () {
            UCC.fetch('queue_assign', { method: 'POST', body: {} }).then(function (res) {
                if (!res.success || !res.data) return;
                activeEntryId = res.data.entry_id;
                var cb = res.data.callback;
                if (cb && cb.driver_id && UCC.WebRTC) {
                    UCC.WebRTC.initiate(parseInt(cb.driver_id, 10), 'audio').catch(function () {});
                    loadContext(parseInt(cb.driver_id, 10));
                }
                loadWorkspace();
            });
        });
    }

    document.addEventListener('call:ended', function () {
        if (activeEntryId) {
            UCC.fetch('queue_complete', { method: 'POST', body: { entry_id: activeEntryId } }).finally(function () {
                activeEntryId = null;
                loadWorkspace();
            });
        }
    });

    var form = document.getElementById('uccTicketForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var sub = document.getElementById('uccTicketSubject');
            var desc = document.getElementById('uccTicketDesc');
            UCC.fetch('support_ticket', {
                method: 'POST',
                body: {
                    subject: sub ? sub.value : '',
                    description: desc ? desc.value : '',
                },
            }).then(function () {
                if (sub) sub.value = '';
                if (desc) desc.value = '';
                loadWorkspace();
            });
        });
    }

    loadWorkspace();
    setInterval(loadWorkspace, 15000);
})();
