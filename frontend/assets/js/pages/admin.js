const Admin = {
    content: null,
    current: 'dashboard',

    init() {
        this.content = document.getElementById('admin-content');
        document.querySelectorAll('.side-link').forEach((b) => b.addEventListener('click', () => this.go(b.dataset.section)));
        document.getElementById('mobile-section').addEventListener('change', (e) => this.go(e.target.value));
        window.addEventListener('hashchange', () => this.go(location.hash.slice(1), false));
        this.go(location.hash.slice(1) || 'dashboard', false);
    },

    go(section, push = true) {
        if (!this.sections[section]) section = 'dashboard';
        this.current = section;
        document.querySelectorAll('.side-link').forEach((b) => b.classList.toggle('active', b.dataset.section === section));
        document.getElementById('mobile-section').value = section;
        if (push) history.replaceState(null, '', '#' + section);
        this.content.innerHTML = '<div class="loader"></div>';
        this.sections[section].call(this).catch((e) => {
            this.content.innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
        });
        window.scrollTo({ top: 0 });
    },

    reload() { this.go(this.current, false); },

    head(title, sub = '', actions = '') {
        return `<div class="admin-head"><div><h1>${UI.esc(title)}</h1>${sub ? `<p>${UI.esc(sub)}</p>` : ''}</div><div class="flex flex-wrap no-print">${actions}</div></div>`;
    },

    setCount(key, n) {
        const el = document.querySelector(`[data-count="${key}"]`);
        if (!el) return;
        el.textContent = n;
        el.hidden = !n;
    },

    kpi(label, value, sub = '', accent = false) {
        return `<div class="kpi ${accent ? 'accent' : ''}"><small>${UI.esc(label)}</small><strong>${value}</strong>${sub ? `<div class="kpi-sub">${sub}</div>` : ''}</div>`;
    },

    table(headers, rows, emptyText = 'Nuk ka të dhëna.') {
        if (!rows.length) return `<div class="panel">${UI.empty(emptyText)}</div>`;
        return `<div class="table-wrap"><table class="table"><thead><tr>${headers.map((h) => `<th>${UI.esc(h)}</th>`).join('')}</tr></thead>
                <tbody>${rows.join('')}</tbody></table></div>`;
    },

    bars(items, valueKey = 'total', labelKey = 'label', format = (v) => UI.number(v)) {
        if (!items || !items.length) return '<p class="text-muted">Nuk ka të dhëna.</p>';
        const max = Math.max(1, ...items.map((i) => Number(i[valueKey]) || 0));
        return `<div class="bars">${items.map((i) => `
            <div class="bar-row"><span class="bar-label" title="${UI.esc(i[labelKey])}">${UI.esc(i[labelKey])}</span>
            <div class="bar-track"><div class="bar-fill" data-w="${((Number(i[valueKey]) || 0) / max) * 100}"></div></div>
            <span class="bar-value">${format(i[valueKey])}</span></div>`).join('')}</div>`;
    },

    animateBars() {
        requestAnimationFrame(() => this.content.querySelectorAll('.bar-fill').forEach((b) => (b.style.width = b.dataset.w + '%')));
    },

    /** Modal i përgjithshëm për ndryshimin e statusit me shënim. */
    statusModal({ title, group, current, statuses, endpoint, noteRequired = [], extra = '', onDone }) {
        const m = UI.modal({
            title,
            body: `<form id="status-form" novalidate>
                <div class="field"><label for="s-status">Statusi i ri <span class="req">*</span></label>
                    <select class="select" id="s-status" name="status" required>${statuses.map((s) => `<option value="${s}" ${s === current ? 'selected' : ''}>${UI.esc(UI.label(group, s))}</option>`).join('')}</select></div>
                <div class="field"><label for="s-note">Shënimi / arsyeja <span class="req" id="note-req" hidden>*</span></label>
                    <textarea class="textarea" id="s-note" name="note" maxlength="500" style="min-height:90px" placeholder="Opsionale – shfaqet në historikun e statusit"></textarea></div>
                ${extra}
            </form>`,
            footer: '<button class="btn btn-light" data-close>Anulo</button><button class="btn btn-primary" id="s-save">Ruaj</button>',
        });
        const form = m.querySelector('#status-form');
        const syncReq = () => {
            const req = noteRequired.includes(form.status.value);
            form.note.required = req;
            m.querySelector('#note-req').hidden = !req;
        };
        form.status.addEventListener('change', syncReq);
        syncReq();
        m.querySelector('#s-save').addEventListener('click', () => {
            Validation.submit(form, m.querySelector('#s-save'), async (data) => {
                const res = await Api.put(endpoint, data);
                UI.closeModal();
                UI.toast(res.message);
                if (onDone) onDone(res); else this.reload();
            });
        });
    },

    sections: {
        // =============== PANELI KRYESOR ===============
        async dashboard() {
            const { data } = await Api.get('/admin/dashboard');
            const s = data.stats;
            const rq = s.requests || { by_status: {} };
            const dn = s.donations || { by_status: {} };
            const ds = s.distributions || { by_status: {} };
            const ac = s.accounts || { by_role: {} };
            this.setCount('requests', rq.by_status.pending || 0);
            this.setCount('verifications', (s.users || {}).pending_verifications || 0);
            this.setCount('donations', dn.by_status.pledged || 0);
            this.setCount('messages', data.unread_messages || 0);

            const warn = s.unavailable.length
                ? `<div class="form-alert warning">Disa shërbime nuk u përgjigjën: ${UI.esc(s.unavailable.join(', '))}. Statistikat mund të jenë të paplota.</div>` : '';
            this.content.innerHTML = this.head('Mirë se erdhe, ' + Auth.user().full_name, 'Pasqyra e platformës ndihmo.me në kohë reale.',
                '<a class="btn btn-light btn-sm" href="#reports">Raportet</a><a class="btn btn-primary btn-sm" href="#distributions">Planifiko shpërndarje</a>') + warn + `
                <div class="kpis">
                    ${this.kpi('Kërkesa në shqyrtim', UI.number(rq.by_status.pending), 'presin vendimin tuaj', true)}
                    ${this.kpi('Kërkesa aktive', UI.number((rq.by_status.approved || 0) + (rq.by_status.in_progress || 0)), `${UI.number(rq.by_status.in_progress)} në realizim`)}
                    ${this.kpi('Të përmbushura', UI.number(rq.by_status.fulfilled), `${UI.number(rq.people_helped)} persona të ndihmuar`)}
                    ${this.kpi('Përdorues', UI.number(ac.total), `${UI.number(ac.by_role.donor)} donatorë · ${UI.number(ac.by_role.requester)} kërkues`)}
                    ${this.kpi('Donacione', UI.number((dn.total || 0) - (dn.by_status.cancelled || 0)), `${UI.number(dn.by_status.pledged)} presin konfirmim`)}
                    ${this.kpi('Fonde të pranuara', UI.money(dn.financial_received), `${UI.money(dn.financial_pledged)} të premtuara`)}
                    ${this.kpi('Shpërndarje të kryera', UI.number(ds.by_status.delivered), `${UI.number((ds.by_status.planned || 0) + (ds.by_status.in_transit || 0))} në proces`)}
                    ${this.kpi('Verifikime në pritje', UI.number((s.users || {}).pending_verifications), 'persona për t\'u verifikuar')}
                </div>
                <div class="panel-grid">
                    <div class="panel"><div class="panel-head"><h3>Kërkesat që presin shqyrtim</h3><a href="#requests" class="btn btn-ghost btn-sm">Të gjitha</a></div>
                        <div class="list-compact">${data.pending_requests.length ? data.pending_requests.map((r) => `
                            <div class="lc-row"><div><div class="cell-title">${UI.esc(r.title)}</div><div class="cell-sub">${UI.esc(r.requester_name)} · ${UI.esc(r.city)} · ${UI.timeAgo(r.created_at)}</div></div>
                            <div class="flex">${UI.badge('urgency', r.urgency)}<button class="btn btn-light btn-xs" data-view-request="${r.id}">Shqyrto</button></div></div>`).join('') : UI.empty('Asnjë kërkesë në pritje')}</div></div>
                    <div class="panel"><div class="panel-head"><h3>Verifikimet në pritje</h3><a href="#verifications" class="btn btn-ghost btn-sm">Të gjitha</a></div>
                        <div class="list-compact">${data.pending_verifications.length ? data.pending_verifications.map((v) => `
                            <div class="lc-row"><div><div class="cell-title">${UI.esc(v.full_name)}</div><div class="cell-sub">${UI.esc(v.city)} · ${UI.esc(UI.label('social', v.social_status))} · ${UI.timeAgo(v.created_at)}</div></div>
                            <button class="btn btn-light btn-xs" data-go="verifications">Shqyrto</button></div>`).join('') : UI.empty('Asnjë verifikim në pritje')}</div></div>
                    <div class="panel"><div class="panel-head"><h3>Donacionet për t'u konfirmuar</h3><a href="#donations" class="btn btn-ghost btn-sm">Të gjitha</a></div>
                        <div class="list-compact">${data.pending_donations.length ? data.pending_donations.map((d) => `
                            <div class="lc-row"><div><div class="cell-title">${UI.esc(d.donor_name)} → ${UI.esc(d.request_title)}</div><div class="cell-sub">${d.type === 'financial' ? UI.money(d.amount) : UI.esc(d.items_description)}</div></div>
                            <button class="btn btn-light btn-xs" data-go="donations">Menaxho</button></div>`).join('') : UI.empty('Asnjë donacion në pritje')}</div></div>
                    <div class="panel"><div class="panel-head"><h3>Shpërndarjet e ardhshme</h3><a href="#distributions" class="btn btn-ghost btn-sm">Të gjitha</a></div>
                        <div class="list-compact">${(ds.upcoming || []).length ? ds.upcoming.map((d) => `
                            <div class="lc-row"><div><div class="cell-title">${UI.esc(d.request_title)}</div><div class="cell-sub">${UI.date(d.scheduled_date)} · ${UI.esc(d.city)} · ${UI.esc(d.volunteer_name)}</div></div>
                            ${UI.badge('distribution', d.status)}</div>`).join('') : UI.empty('Asnjë shpërndarje e planifikuar')}</div></div>
                </div>`;
            this.content.onclick = (e) => {
                const v = e.target.closest('[data-view-request]');
                const g = e.target.closest('[data-go]');
                if (v) this.requestDetail(v.dataset.viewRequest);
                if (g) this.go(g.dataset.go);
            };
        },

        // =============== KËRKESAT ===============
        async requests() {
            const cats = (await Api.get('/help/categories')).data;
            this.content.innerHTML = this.head('Kërkesat për ndihmë', 'Pranoni, refuzoni dhe menaxhoni kërkesat e publikuara.') + `
                <div class="toolbar no-print">
                    <input class="input search" type="search" id="f-q" placeholder="Kërko sipas titullit ose emrit...">
                    <select class="select" id="f-status">${UI.options(UI.labels.request, 'pending', 'Të gjitha statuset')}</select>
                    <select class="select" id="f-category"><option value="">Të gjitha kategoritë</option>${cats.map((c) => `<option value="${c.id}">${UI.esc(c.name)}</option>`).join('')}</select>
                    <select class="select" id="f-urgency">${UI.options({ high: 'E lartë', medium: 'Mesatare', low: 'E ulët' }, '', 'Çdo urgjencë')}</select>
                </div>
                <div id="list"><div class="loader"></div></div>`;
            const load = async () => {
                const params = { q: f('q'), status: f('status'), category: f('category'), urgency: f('urgency') };
                const { data } = await Api.get('/admin/requests', params);
                document.getElementById('list').innerHTML = this.table(['ID', 'Kërkesa', 'Personi', 'Qyteti', 'Urgjenca', 'Statusi', 'Data', ''], data.map((r) => `
                    <tr><td>#${r.id}</td>
                    <td><div class="cell-title">${UI.esc(r.title)}</div><div class="cell-sub">${UI.esc(r.category_name)}${r.amount_needed ? ' · ' + UI.money(r.amount_needed) : ''}</div></td>
                    <td>${UI.esc(r.requester_name)}<div>${UI.badge('verification', r.verification_status)}</div></td>
                    <td>${UI.esc(r.city)}</td><td>${UI.badge('urgency', r.urgency)}</td><td>${UI.badge('request', r.status)}</td>
                    <td>${UI.date(r.created_at)}</td>
                    <td><div class="actions">
                        ${r.status === 'pending' ? `<button class="btn btn-success btn-xs" data-approve="${r.id}">Aprovo</button><button class="btn btn-danger btn-xs" data-reject="${r.id}">Refuzo</button>` : ''}
                        <button class="btn btn-light btn-xs" data-view-request="${r.id}">Detajet</button></div></td></tr>`), 'Nuk u gjet asnjë kërkesë me këto filtra.');
            };
            const f = (k) => document.getElementById('f-' + k).value.trim();
            let t;
            this.content.querySelector('.toolbar').addEventListener('input', () => { clearTimeout(t); t = setTimeout(load, 300); });
            this.content.onclick = async (e) => {
                const a = e.target.closest('[data-approve]');
                const r = e.target.closest('[data-reject]');
                const v = e.target.closest('[data-view-request]');
                if (a) {
                    try {
                        const res = await Api.put(`/admin/requests/${a.dataset.approve}/status`, { status: 'approved', note: 'Kërkesa u aprovua nga Kryqi i Kuq.' });
                        UI.toast(res.message); load();
                    } catch (err) { UI.toast(err.message, 'error'); }
                }
                if (r) this.statusModal({ title: 'Refuzo kërkesën #' + r.dataset.reject, group: 'request', current: 'rejected', statuses: ['rejected'], endpoint: `/admin/requests/${r.dataset.reject}/status`, noteRequired: ['rejected'], onDone: load });
                if (v) this.requestDetail(v.dataset.viewRequest, load);
            };
            await load();
        },

        // =============== VERIFIKIMET ===============
        async verifications() {
            this.content.innerHTML = this.head('Verifikimi i personave', 'Shqyrtoni dokumentet dhe situatën sociale të personave që kërkojnë ndihmë.') + `
                <div class="toolbar no-print"><select class="select" id="f-status" style="max-width:240px">${UI.options({ pending: 'Në pritje', approved: 'Aprovuar', rejected: 'Refuzuar' }, 'pending', 'Të gjitha')}</select></div>
                <div id="list"><div class="loader"></div></div>`;
            let items = [];
            const load = async () => {
                ({ data: items } = await Api.get('/admin/verifications', { status: document.getElementById('f-status').value }));
                this.setCount('verifications', items.filter((v) => v.status === 'pending').length);
                document.getElementById('list').innerHTML = this.table(['Personi', 'Dokumenti', 'Familja', 'Të ardhurat', 'Statusi social', 'Dërguar', 'Statusi', ''], items.map((v) => `
                    <tr><td><div class="cell-title">${UI.esc(v.full_name)}</div><div class="cell-sub">${UI.esc(v.email)} · ${UI.esc(v.city)}</div></td>
                    <td>${UI.esc(UI.label('document', v.document_type))}<div class="cell-sub">${UI.esc(v.document_number)}</div></td>
                    <td>${UI.esc(v.household_size)} anëtarë</td><td>${UI.money(v.monthly_income)}</td>
                    <td>${UI.esc(UI.label('social', v.social_status))}</td><td>${UI.date(v.created_at)}</td>
                    <td>${UI.badge('verification', v.status)}</td>
                    <td><button class="btn btn-light btn-xs" data-review="${v.id}">${v.status === 'pending' ? 'Shqyrto' : 'Shiko'}</button></td></tr>`), 'Nuk ka verifikime me këtë status.');
            };
            document.getElementById('f-status').addEventListener('change', load);
            this.content.onclick = (e) => {
                const b = e.target.closest('[data-review]');
                if (!b) return;
                const v = items.find((x) => String(x.id) === b.dataset.review);
                const m = UI.modal({
                    title: 'Verifikimi i ' + v.full_name,
                    body: `<dl class="detail-list">
                        <dt>Email / telefoni</dt><dd>${UI.esc(v.email)} · ${UI.esc(v.phone)}</dd>
                        <dt>Qyteti</dt><dd>${UI.esc(v.city)}</dd>
                        <dt>Dokumenti</dt><dd>${UI.esc(UI.label('document', v.document_type))} – ${UI.esc(v.document_number)}</dd>
                        <dt>Anëtarë në familje</dt><dd>${UI.esc(v.household_size)}</dd>
                        <dt>Të ardhurat mujore</dt><dd>${UI.money(v.monthly_income)}</dd>
                        <dt>Statusi social</dt><dd>${UI.esc(UI.label('social', v.social_status))}</dd>
                        <dt>Shënimet</dt><dd>${UI.esc(v.notes || '—')}</dd>
                        <dt>Statusi</dt><dd>${UI.badge('verification', v.status)} ${v.admin_note ? '· ' + UI.esc(v.admin_note) : ''}</dd></dl>
                        ${v.status === 'pending' ? `<form id="v-form" class="mt-3" novalidate><div class="field"><label for="v-note">Shënimi (i detyrueshëm për refuzim)</label>
                        <textarea class="textarea" id="v-note" name="note" maxlength="500" style="min-height:80px"></textarea></div></form>` : ''}`,
                    footer: v.status === 'pending'
                        ? '<button class="btn btn-danger" data-decide="rejected">Refuzo</button><button class="btn btn-success" data-decide="approved">Verifiko personin</button>'
                        : '<button class="btn btn-light" data-close>Mbyll</button>',
                });
                m.querySelectorAll('[data-decide]').forEach((btn) => btn.addEventListener('click', async () => {
                    const note = m.querySelector('#v-note').value.trim();
                    if (btn.dataset.decide === 'rejected' && !note) {
                        Validation.setError(m.querySelector('#v-note'), 'Shkruani arsyen e refuzimit.');
                        return;
                    }
                    UI.loading(btn, true, 'Duke ruajtur...');
                    try {
                        const res = await Api.put('/admin/verifications/' + v.id, { status: btn.dataset.decide, note });
                        UI.closeModal(); UI.toast(res.message); load();
                    } catch (err) { UI.toast(err.message, 'error'); UI.loading(btn, false); }
                }));
            };
            await load();
        },

        // =============== DONACIONET ===============
        async donations() {
            this.content.innerHTML = this.head('Donacionet', 'Konfirmoni, pranoni dhe përcillni donacionet materiale dhe financiare.') + `
                <div class="toolbar no-print">
                    <input class="input search" type="search" id="f-q" placeholder="Kërko sipas donatorit ose kërkesës...">
                    <select class="select" id="f-status">${UI.options(UI.labels.donation, '', 'Të gjitha statuset')}</select>
                    <select class="select" id="f-type">${UI.options(UI.labels.donationType, '', 'Të gjitha llojet')}</select>
                </div><div id="list"><div class="loader"></div></div>`;
            const next = { pledged: ['pledged', 'confirmed', 'received', 'cancelled'], confirmed: ['confirmed', 'received', 'cancelled'], received: ['received', 'distributed'], distributed: ['distributed'], cancelled: ['cancelled'] };
            let items = [];
            const load = async () => {
                const g = (k) => document.getElementById('f-' + k).value.trim();
                ({ data: items } = await Api.get('/admin/donations', { q: g('q'), status: g('status'), type: g('type') }));
                document.getElementById('list').innerHTML = this.table(['Ref.', 'Donatori', 'Kërkesa', 'Kontributi', 'Dorëzimi', 'Data', 'Statusi', ''], items.map((d) => `
                    <tr><td>DON-${d.id}</td>
                    <td><div class="cell-title">${UI.esc(d.donor_name)}</div>${Number(d.is_anonymous) ? '<div class="cell-sub">Dëshiron anonimitet</div>' : ''}</td>
                    <td><a href="#" data-view-request="${d.request_id}">${UI.esc(d.request_title)}</a></td>
                    <td>${d.type === 'financial' ? `<strong>${UI.money(d.amount)}</strong>` : UI.esc(d.items_description)}${d.message ? `<div class="cell-sub">"${UI.esc(d.message)}"</div>` : ''}</td>
                    <td>${d.delivery_method ? UI.esc(UI.label('delivery', d.delivery_method)) + (d.pickup_address ? `<div class="cell-sub">${UI.esc(d.pickup_address)}</div>` : '') : 'Transfer bankar'}</td>
                    <td>${UI.date(d.created_at)}</td><td>${UI.badge('donation', d.status)}</td>
                    <td>${next[d.status].length > 1 ? `<button class="btn btn-light btn-xs" data-status="${d.id}">Ndrysho statusin</button>` : ''}</td></tr>`), 'Nuk u gjet asnjë donacion.');
            };
            let t;
            this.content.querySelector('.toolbar').addEventListener('input', () => { clearTimeout(t); t = setTimeout(load, 300); });
            this.content.onclick = (e) => {
                const s = e.target.closest('[data-status]');
                const v = e.target.closest('[data-view-request]');
                if (v) { e.preventDefault(); this.requestDetail(v.dataset.viewRequest); }
                if (!s) return;
                const d = items.find((x) => String(x.id) === s.dataset.status);
                this.statusModal({ title: 'Statusi i donacionit DON-' + d.id, group: 'donation', current: d.status, statuses: next[d.status], endpoint: `/admin/donations/${d.id}/status`, onDone: load });
            };
            await load();
        },

        // =============== SHPËRNDARJA ===============
        async distributions() {
            this.content.innerHTML = this.head('Shpërndarja e ndihmave', 'Koordinoni ekipet e vullnetarëve dhe përcillni dorëzimin e ndihmave.',
                '<button class="btn btn-primary btn-sm" id="new-dist">+ Planifiko shpërndarje</button>') + `
                <div class="toolbar no-print">
                    <input class="input search" type="search" id="f-q" placeholder="Kërko sipas kërkesës, përfituesit, qytetit...">
                    <select class="select" id="f-status">${UI.options(UI.labels.distribution, '', 'Të gjitha statuset')}</select>
                </div><div id="list"><div class="loader"></div></div>`;
            const load = async () => {
                const { data } = await Api.get('/admin/distributions', { q: document.getElementById('f-q').value.trim(), status: document.getElementById('f-status').value });
                document.getElementById('list').innerHTML = this.table(['#', 'Kërkesa / përfituesi', 'Donacioni', 'Data', 'Vendi', 'Ekipi', 'Statusi', ''], data.map((d) => `
                    <tr><td>${d.id}</td>
                    <td><div class="cell-title">${UI.esc(d.request_title)}</div><div class="cell-sub">${UI.esc(d.beneficiary_name)} · ${UI.esc(d.city)}</div></td>
                    <td>${d.donation_id ? 'DON-' + d.donation_id : '—'}</td>
                    <td>${UI.date(d.scheduled_date)}${d.delivered_at ? `<div class="cell-sub">Dorëzuar ${UI.date(d.delivered_at, true)}</div>` : ''}</td>
                    <td>${UI.esc(d.location)}</td><td>${UI.esc(d.volunteer_name)}<div class="cell-sub">${UI.esc(d.volunteer_phone || '')}</div></td>
                    <td>${UI.badge('distribution', d.status)}</td>
                    <td><div class="actions">
                        ${d.status === 'planned' ? `<button class="btn btn-light btn-xs" data-set="in_transit" data-id="${d.id}">Nise</button>` : ''}
                        ${['planned', 'in_transit'].includes(d.status) ? `<button class="btn btn-success btn-xs" data-set="delivered" data-id="${d.id}">Dorëzuar</button><button class="btn btn-danger btn-xs" data-set="failed" data-id="${d.id}">Dështoi</button>` : ''}
                    </div></td></tr>`), 'Nuk ka shpërndarje.');
            };
            let t;
            this.content.querySelector('.toolbar').addEventListener('input', () => { clearTimeout(t); t = setTimeout(load, 300); });
            document.getElementById('new-dist').addEventListener('click', () => this.planDistribution(null, load));
            this.content.onclick = async (e) => {
                const b = e.target.closest('[data-set]');
                if (!b) return;
                const status = b.dataset.set;
                if (status === 'failed' || status === 'delivered') {
                    this.statusModal({
                        title: status === 'delivered' ? 'Konfirmo dorëzimin' : 'Shëno si të dështuar', group: 'distribution', current: status, statuses: [status],
                        endpoint: `/admin/distributions/${b.dataset.id}/status`, noteRequired: ['failed'],
                        extra: status === 'delivered' ? '<label class="checkbox"><input type="checkbox" name="mark_request_fulfilled" checked> <span>Shëno edhe kërkesën si "E përmbushur"</span></label>' : '',
                        onDone: load,
                    });
                    return;
                }
                try {
                    const res = await Api.put(`/admin/distributions/${b.dataset.id}/status`, { status, note: 'Ekipi u nis drejt adresës.' });
                    UI.toast(res.message); load();
                } catch (err) { UI.toast(err.message, 'error'); }
            };
            await load();
        },

        // =============== PËRDORUESIT ===============
        async users() {
            this.content.innerHTML = this.head('Përdoruesit', 'Menaxhoni llogaritë, rolet dhe qasjen në platformë.') + `
                <div class="toolbar no-print">
                    <input class="input search" type="search" id="f-q" placeholder="Kërko sipas emrit, email-it ose qytetit...">
                    <select class="select" id="f-role">${UI.options(UI.labels.role, '', 'Të gjitha rolet')}</select>
                    <select class="select" id="f-status">${UI.options(UI.labels.account, '', 'Të gjitha statuset')}</select>
                </div><div id="list"><div class="loader"></div></div>`;
            const me = Auth.user().id;
            const load = async () => {
                const g = (k) => document.getElementById('f-' + k).value.trim();
                const { data } = await Api.get('/admin/users', { q: g('q'), role: g('role'), status: g('status') });
                document.getElementById('list').innerHTML = this.table(['Përdoruesi', 'Kontakti', 'Roli', 'Verifikimi', 'Statusi', 'Kyçja e fundit', ''], data.map((u) => `
                    <tr><td><div class="flex"><span class="avatar">${UI.esc(UI.initials(u.full_name))}</span><div><div class="cell-title">${UI.esc(u.full_name)}</div><div class="cell-sub">Regjistruar ${UI.date(u.created_at)}</div></div></div></td>
                    <td>${UI.esc(u.email)}<div class="cell-sub">${UI.esc(u.phone)} · ${UI.esc(u.city)}</div></td>
                    <td>${u.id === me ? UI.esc(UI.label('role', u.role)) : `<select class="select" style="padding:6px 30px 6px 10px;min-width:150px" data-role="${u.id}">${UI.options(UI.labels.role, u.role)}</select>`}</td>
                    <td>${u.role === 'requester' ? UI.badge('verification', u.verification_status) : '—'}</td>
                    <td>${UI.badge('account', u.status)}</td>
                    <td>${u.last_login_at ? UI.date(u.last_login_at, true) : 'Asnjëherë'}</td>
                    <td><div class="actions"><button class="btn btn-light btn-xs" data-user="${u.id}">Profili</button>
                        ${u.id === me ? '' : `<button class="btn ${u.status === 'active' ? 'btn-danger' : 'btn-success'} btn-xs" data-block="${u.id}" data-to="${u.status === 'active' ? 'blocked' : 'active'}">${u.status === 'active' ? 'Blloko' : 'Aktivizo'}</button>`}</div></td></tr>`), 'Nuk u gjet asnjë përdorues.');
            };
            let t;
            this.content.querySelector('.toolbar').addEventListener('input', () => { clearTimeout(t); t = setTimeout(load, 300); });
            this.content.onchange = async (e) => {
                const sel = e.target.closest('[data-role]');
                if (!sel) return;
                if (!await UI.confirm('Ndrysho rolin', `Roli i përdoruesit do të ndryshohet në "${UI.label('role', sel.value)}". Vazhdoni?`)) { load(); return; }
                try { const res = await Api.put(`/admin/users/${sel.dataset.role}/role`, { role: sel.value }); UI.toast(res.message); } catch (err) { UI.toast(err.message, 'error'); }
                load();
            };
            this.content.onclick = async (e) => {
                const b = e.target.closest('[data-block]');
                const u = e.target.closest('[data-user]');
                if (u) this.userDetail(u.dataset.user);
                if (!b) return;
                const blocking = b.dataset.to === 'blocked';
                if (!await UI.confirm(blocking ? 'Blloko përdoruesin' : 'Aktivizo përdoruesin', blocking ? 'Përdoruesi nuk do të mund të kyçet dhe sesionet aktive do të ndërpriten menjëherë.' : 'Përdoruesi do të mund të kyçet përsëri.', blocking ? 'Po, blloko' : 'Po, aktivizo', blocking)) return;
                try { const res = await Api.put(`/admin/users/${b.dataset.block}/status`, { status: b.dataset.to }); UI.toast(res.message); load(); } catch (err) { UI.toast(err.message, 'error'); }
            };
            await load();
        },

        // =============== RAPORTET ===============
        async reports() {
            const { data } = await Api.get('/admin/reports');
            const s = data.stats;
            const rq = s.requests || { by_status: {}, by_category: [], by_city: [], monthly: [] };
            const dn = s.donations || { by_status: {}, monthly: [], top_donors: [] };
            const ds = s.distributions || { by_status: {}, delivered_by_city: [] };
            const toItems = (obj, group) => Object.entries(obj || {}).map(([k, v]) => ({ label: UI.label(group, k), total: v }));
            this.content.innerHTML = this.head('Statistikat dhe raportet', 'Gjeneruar më ' + UI.date(data.generated_at, true) + ' nga të dhënat e të gjitha mikroserviseve.',
                '<button class="btn btn-light btn-sm" onclick="window.print()">Printo / Ruaj si PDF</button>') + `
                <div class="kpis">
                    ${this.kpi('Shkalla e përmbushjes', data.fulfillment_rate + '%', 'kërkesa të përmbushura nga totali', true)}
                    ${this.kpi('Persona të ndihmuar', UI.number(rq.people_helped), 'anëtarë të familjeve')}
                    ${this.kpi('Fonde të pranuara', UI.money(dn.financial_received), 'nga ' + UI.money(dn.financial_pledged) + ' të premtuara')}
                    ${this.kpi('Donatorë unikë', UI.number(dn.unique_donors), UI.number(dn.material_total) + ' donacione materiale')}
                </div>
                <div class="panel-grid">
                    <div class="panel"><div class="panel-head"><h3>Kërkesat sipas statusit</h3></div>${this.bars(toItems(rq.by_status, 'request'))}</div>
                    <div class="panel"><div class="panel-head"><h3>Kërkesat sipas kategorisë</h3></div>${this.bars(rq.by_category.map((c) => ({ label: c.name, total: c.total })))}</div>
                    <div class="panel"><div class="panel-head"><h3>Kërkesat sipas qytetit</h3></div>${this.bars(rq.by_city.map((c) => ({ label: c.city, total: c.total })))}</div>
                    <div class="panel"><div class="panel-head"><h3>Kërkesa të reja për muaj</h3></div>${this.bars(rq.monthly.map((m) => ({ label: m.month, total: m.total })))}</div>
                    <div class="panel"><div class="panel-head"><h3>Donacionet sipas statusit</h3></div>${this.bars(toItems(dn.by_status, 'donation'))}</div>
                    <div class="panel"><div class="panel-head"><h3>Fondet e premtuara për muaj</h3></div>${this.bars(dn.monthly.map((m) => ({ label: m.month, total: m.amount })), 'total', 'label', (v) => UI.money(v))}</div>
                    <div class="panel"><div class="panel-head"><h3>Shpërndarjet sipas statusit</h3></div>${this.bars(toItems(ds.by_status, 'distribution'))}</div>
                    <div class="panel"><div class="panel-head"><h3>Donatorët më aktivë</h3></div>${this.bars(dn.top_donors.map((d) => ({ label: d.donor_name, total: d.donations })))}</div>
                </div>`;
            this.animateBars();
        },

        // =============== MESAZHET ===============
        async messages() {
            const { data } = await Api.get('/admin/messages');
            this.setCount('messages', data.filter((m) => !Number(m.is_read)).length);
            this.content.innerHTML = this.head('Mesazhet nga faqja Kontakti', data.length + ' mesazhe gjithsej') +
                (data.length ? `<div class="item-list">${data.map((m) => `
                    <div class="card" style="padding:20px;${Number(m.is_read) ? '' : 'border-left:4px solid var(--primary)'}">
                        <div class="flex between flex-wrap"><div><strong>${UI.esc(m.subject)}</strong><div class="cell-sub">${UI.esc(m.name)} · <a href="mailto:${UI.esc(m.email)}">${UI.esc(m.email)}</a>${m.phone ? ' · ' + UI.esc(m.phone) : ''} · ${UI.date(m.created_at, true)}</div></div>
                        ${Number(m.is_read) ? '<span class="badge badge-gray">Lexuar</span>' : `<button class="btn btn-light btn-xs" data-read="${m.id}">Shëno si të lexuar</button>`}</div>
                        <p class="mt-2 mb-0" style="white-space:pre-line">${UI.esc(m.message)}</p></div>`).join('')}</div>` : `<div class="panel">${UI.empty('Nuk ka mesazhe')}</div>`);
            this.content.onclick = async (e) => {
                const b = e.target.closest('[data-read]');
                if (!b) return;
                try { await Api.put(`/admin/messages/${b.dataset.read}/read`); this.reload(); } catch (err) { UI.toast(err.message, 'error'); }
            };
        },

        // =============== AUDITIMI ===============
        async audit() {
            const { data } = await Api.get('/admin/audit-log');
            const actions = {
                'request.approved': 'Aprovoi kërkesën', 'request.rejected': 'Refuzoi kërkesën', 'request.in_progress': 'Kërkesa në realizim', 'request.fulfilled': 'Përmbushi kërkesën',
                'request.closed': 'Mbylli kërkesën', 'request.pending': 'Ktheu kërkesën në shqyrtim', 'verification.approved': 'Verifikoi personin', 'verification.rejected': 'Refuzoi verifikimin',
                'user.block': 'Bllokoi përdoruesin', 'user.activate': 'Aktivizoi përdoruesin', 'user.role': 'Ndryshoi rolin', 'distribution.create': 'Planifikoi shpërndarje',
                'distribution.in_transit': 'Nisi shpërndarjen', 'distribution.delivered': 'Konfirmoi dorëzimin', 'distribution.failed': 'Shpërndarja dështoi', 'message.read': 'Lexoi mesazhin',
            };
            this.content.innerHTML = this.head('Regjistri i veprimeve', 'Çdo veprim i administratorëve ruhet në Admin Service për transparencë.') +
                this.table(['Koha', 'Administratori', 'Veprimi', 'Objekti', 'Detaje'], data.map((a) => `
                    <tr><td>${UI.date(a.created_at, true)}</td><td>${UI.esc(a.admin_email || '#' + a.admin_id)}</td>
                    <td>${UI.esc(actions[a.action] || a.action)}</td><td>${UI.esc(a.target_type)} #${UI.esc(a.target_id)}</td>
                    <td class="cell-sub">${a.details ? UI.esc(Object.entries(a.details).filter(([, v]) => v).map(([k, v]) => k + ': ' + v).join(', ')) : ''}</td></tr>`), 'Ende nuk ka veprime të regjistruara.');
        },

        // =============== MIKROSERVISET ===============
        async services() {
            const start = performance.now();
            const { data } = await Api.get('/admin/services-health');
            const total = Math.round(performance.now() - start);
            const names = { auth: 'Authentication Service', user: 'User Service', 'help-request': 'Help Request Service', donation: 'Donation Service', distribution: 'Distribution Service', admin: 'Admin Service' };
            const ok = data.filter((s) => s.status === 'ok').length;
            this.content.innerHTML = this.head('Gjendja e mikroserviseve', 'Admin Service thërret endpoint-in /health të secilit shërbim përmes REST.',
                '<button class="btn btn-light btn-sm" id="refresh">Rifresko</button>') + `
                <div class="kpis">
                    ${this.kpi('Shërbime aktive', ok + ' / ' + data.length, ok === data.length ? 'Të gjitha funksionojnë' : 'Kontrolloni shërbimet joaktive', ok === data.length)}
                    ${this.kpi('Koha totale e kontrollit', total + ' ms', 'Gateway → Admin → 6 shërbime')}
                </div>` + this.table(['', 'Shërbimi', 'URL', 'Databaza', 'Vonesa'], data.map((s) => `
                    <tr><td><span class="health-dot ${UI.esc(s.status)}"></span></td>
                    <td><div class="cell-title">${UI.esc(names[s.service] || s.service)}</div><div class="cell-sub">${UI.esc(s.status)}${s.error ? ' – ' + UI.esc(s.error) : ''}</div></td>
                    <td class="cell-sub" style="word-break:break-all">${UI.esc(s.url)}</td>
                    <td>${s.database ? UI.esc(s.database.name) + `<div class="cell-sub">${UI.esc(s.database.status)}</div>` : '—'}</td>
                    <td>${s.latency_ms != null ? s.latency_ms + ' ms' : '—'}</td></tr>`)) + `
                <div class="panel mt-3"><div class="panel-head"><h3>Rrugëzimi në API Gateway</h3></div>
                    <div class="table-wrap"><table class="table"><thead><tr><th>Prefiksi në Gateway</th><th>Shërbimi</th><th>Qasja</th></tr></thead><tbody>
                    <tr><td><code>/auth/*</code></td><td>Authentication Service</td><td>Publik (regjistrim, kyçje) / i kyçur</td></tr>
                    <tr><td><code>/users/*</code></td><td>User Service</td><td>Çdo përdorues i kyçur</td></tr>
                    <tr><td><code>/help/*</code></td><td>Help Request Service</td><td>Publik (lexim) / person në nevojë</td></tr>
                    <tr><td><code>/donations/*</code></td><td>Donation Service</td><td>Donator</td></tr>
                    <tr><td><code>/distribution/*</code></td><td>Distribution Service</td><td>I kyçur (përcjellje)</td></tr>
                    <tr><td><code>/admin/*</code></td><td>Admin Service</td><td>Vetëm administrator</td></tr>
                    <tr><td><code>/contact</code></td><td>Admin Service</td><td>Publik</td></tr>
                    <tr><td><code>*/internal/*</code></td><td>—</td><td>I bllokuar nga jashtë</td></tr></tbody></table></div></div>`;
            document.getElementById('refresh').addEventListener('click', () => this.reload());
        },
    },

    // ---------- Detajet e kërkesës (Help Request + User + Donation + Distribution) ----------
    async requestDetail(id, onChange) {
        const m = UI.modal({ title: 'Kërkesa #' + id, body: '<div class="loader"></div>', size: 'modal-lg' });
        let r;
        try {
            ({ data: r } = await Api.get('/admin/requests/' + id));
        } catch (e) {
            m.querySelector('.modal-body').innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
            return;
        }
        const p = r.requester || {};
        const canPlan = ['approved', 'in_progress'].includes(r.status);
        m.querySelector('.modal-body').innerHTML = `
            <div class="flex flex-wrap mb-2">${UI.badge('request', r.status)} ${UI.badge('urgency', r.urgency)} <span class="badge badge-plain badge-gray">${UI.esc(r.category_name)}</span></div>
            <h3>${UI.esc(r.title)}</h3>
            <p style="white-space:pre-line">${UI.esc(r.description)}</p>
            <div class="grid grid-2 mt-3">
                <div><h4>Të dhënat e kërkesës</h4><dl class="detail-list">
                    <dt>Sasia</dt><dd>${UI.esc(r.quantity || '—')}</dd>
                    <dt>Shuma</dt><dd>${r.amount_needed ? UI.money(r.amount_needed) : '—'}</dd>
                    <dt>Adresa</dt><dd>${UI.esc(r.address)}, ${UI.esc(r.city)}</dd>
                    <dt>Telefoni</dt><dd>${UI.esc(r.contact_phone)}</dd>
                    <dt>Familja</dt><dd>${UI.esc(r.household_size)} anëtarë</dd>
                    <dt>Krijuar</dt><dd>${UI.date(r.created_at, true)}</dd>
                    ${r.admin_note ? `<dt>Shënimi i adminit</dt><dd>${UI.esc(r.admin_note)}</dd>` : ''}</dl></div>
                <div><h4>Personi</h4><dl class="detail-list">
                    <dt>Emri</dt><dd>${UI.esc(p.full_name || r.requester_name)}</dd>
                    <dt>Email</dt><dd>${UI.esc(p.email || '—')}</dd>
                    <dt>Telefoni</dt><dd>${UI.esc(p.phone || '—')}</dd>
                    <dt>Verifikimi</dt><dd>${UI.badge('verification', p.verification_status)}</dd></dl></div>
            </div>
            <div class="grid grid-2 mt-3">
                <div><h4>Historiku</h4>${UI.timeline(r.history, 'request')}</div>
                <div><h4>Donacionet (${r.donations.length})</h4>${r.donations.length ? '<div class="list-compact">' + r.donations.map((d) => `
                    <div class="lc-row"><div><div class="cell-title">${UI.esc(d.donor_name)}</div><div class="cell-sub">${d.type === 'financial' ? UI.money(d.amount) : UI.esc(d.items_description)}</div></div>${UI.badge('donation', d.status)}</div>`).join('') + '</div>' : '<p class="text-muted">Ende pa donacione.</p>'}
                    <h4 class="mt-3">Shpërndarjet (${r.distributions.length})</h4>${r.distributions.length ? '<div class="list-compact">' + r.distributions.map((d) => `
                    <div class="lc-row"><div><div class="cell-title">${UI.date(d.scheduled_date)} · ${UI.esc(d.volunteer_name)}</div><div class="cell-sub">${UI.esc(d.location)}</div></div>${UI.badge('distribution', d.status)}</div>`).join('') + '</div>' : '<p class="text-muted">Ende pa shpërndarje.</p>'}
                </div>
            </div>`;
        const foot = document.createElement('div');
        foot.className = 'modal-foot';
        foot.innerHTML = `${canPlan ? '<button class="btn btn-light" data-plan>Planifiko shpërndarje</button>' : ''}
            ${r.status === 'pending' ? '<button class="btn btn-danger" data-quick="rejected">Refuzo</button><button class="btn btn-success" data-quick="approved">Aprovo</button>' : ''}
            <button class="btn btn-primary" data-change>Ndrysho statusin</button>`;
        m.querySelector('.modal').appendChild(foot);
        const done = () => { if (onChange) onChange(); else this.reload(); };
        const changeStatus = (current) => this.statusModal({
            title: 'Statusi i kërkesës #' + r.id, group: 'request', current, statuses: Object.keys(UI.labels.request),
            endpoint: `/admin/requests/${r.id}/status`, noteRequired: ['rejected'], onDone: done,
        });
        foot.querySelector('[data-change]').addEventListener('click', () => changeStatus(r.status));
        foot.querySelectorAll('[data-quick]').forEach((b) => b.addEventListener('click', async () => {
            if (b.dataset.quick === 'rejected') { changeStatus('rejected'); return; }
            UI.loading(b, true, 'Duke aprovuar...');
            try {
                const res = await Api.put(`/admin/requests/${r.id}/status`, { status: 'approved', note: 'Kërkesa u aprovua nga Kryqi i Kuq.' });
                UI.closeModal(); UI.toast(res.message); done();
            } catch (err) { UI.toast(err.message, 'error'); UI.loading(b, false); }
        }));
        const plan = foot.querySelector('[data-plan]');
        if (plan) plan.addEventListener('click', () => this.planDistribution(r, done));
    },

    // ---------- Profili i përdoruesit + aktiviteti ----------
    async userDetail(id) {
        const m = UI.modal({ title: 'Profili i përdoruesit', body: '<div class="loader"></div>', size: 'modal-lg' });
        try {
            const { data } = await Api.get('/admin/users/' + id);
            const p = data.profile;
            const list = data.activity.requests
                ? '<h4>Kërkesat</h4>' + (data.activity.requests.length ? data.activity.requests.map((r) => `<div class="lc-row"><span>${UI.esc(r.title)}</span>${UI.badge('request', r.status)}</div>`).join('') : '<p class="text-muted">Asnjë kërkesë.</p>')
                : data.activity.donations
                    ? '<h4>Donacionet</h4>' + (data.activity.donations.length ? data.activity.donations.map((d) => `<div class="lc-row"><span>${UI.esc(d.request_title)} · ${d.type === 'financial' ? UI.money(d.amount) : 'materiale'}</span>${UI.badge('donation', d.status)}</div>`).join('') : '<p class="text-muted">Asnjë donacion.</p>')
                    : '';
            m.querySelector('.modal-body').innerHTML = `
                <div class="profile-head mb-3"><span class="avatar avatar-lg">${UI.esc(UI.initials(p.full_name))}</span><div><h3 class="mb-0">${UI.esc(p.full_name)}</h3><span class="text-muted">${UI.esc(UI.label('role', p.role))}</span></div></div>
                <div class="grid grid-2"><dl class="detail-list">
                    <dt>Email</dt><dd>${UI.esc(p.email)}</dd><dt>Telefoni</dt><dd>${UI.esc(p.phone)}</dd>
                    <dt>Qyteti</dt><dd>${UI.esc(p.city)}</dd><dt>Adresa</dt><dd>${UI.esc(p.address || '—')}</dd>
                    <dt>Nr. personal</dt><dd>${UI.esc(p.personal_number || '—')}</dd><dt>Familja</dt><dd>${UI.esc(p.household_size || '—')}</dd>
                    <dt>Verifikimi</dt><dd>${UI.badge('verification', p.verification_status)}</dd><dt>Regjistruar</dt><dd>${UI.date(p.created_at)}</dd></dl>
                <div class="list-compact">${list}</div></div>`;
        } catch (e) {
            m.querySelector('.modal-body').innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
        }
    },

    // ---------- Planifikimi i shpërndarjes ----------
    async planDistribution(request, onDone) {
        const m = UI.modal({ title: 'Planifiko shpërndarje', body: '<div class="loader"></div>' });
        let requests = [];
        try {
            if (request) {
                requests = [request];
            } else {
                const [a, b] = await Promise.all([Api.get('/admin/requests', { status: 'approved' }), Api.get('/admin/requests', { status: 'in_progress' })]);
                requests = [...b.data, ...a.data];
            }
        } catch (e) {
            m.querySelector('.modal-body').innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
            return;
        }
        if (!requests.length) {
            m.querySelector('.modal-body').innerHTML = UI.empty('Nuk ka kërkesa të aprovuara', 'Shpërndarja mund të planifikohet vetëm për kërkesa aktive ose në realizim.');
            return;
        }
        const today = new Date().toISOString().slice(0, 10);
        m.querySelector('.modal-body').innerHTML = `
            <form id="dist-form" novalidate>
                <div class="field"><label for="d-request">Kërkesa <span class="req">*</span></label>
                    <select class="select" id="d-request" name="request_id" required>${requests.length > 1 ? '<option value="">Zgjidhni kërkesën</option>' : ''}
                    ${requests.map((r) => `<option value="${r.id}">#${r.id} – ${UI.esc(r.title)} (${UI.esc(r.requester_name)}, ${UI.esc(r.city)})</option>`).join('')}</select></div>
                <div class="field"><label for="d-donation">Donacioni i lidhur</label>
                    <select class="select" id="d-donation" name="donation_id"><option value="">Pa donacion specifik (nga rezervat e KKK)</option></select>
                    <span class="hint">Shfaqen vetëm donacionet e konfirmuara ose të pranuara të kësaj kërkese.</span></div>
                <div class="form-grid">
                    <div class="field"><label for="d-date">Data <span class="req">*</span></label><input class="input" type="date" id="d-date" name="scheduled_date" required min="${today}" value="${today}"></div>
                    <div class="field"><label for="d-location">Vendi i dorëzimit</label><input class="input" id="d-location" name="location" maxlength="200" placeholder="Bosh = adresa e kërkesës"></div>
                    <div class="field"><label for="d-vol">Vullnetari / ekipi <span class="req">*</span></label><input class="input" id="d-vol" name="volunteer_name" required minlength="3" maxlength="120"></div>
                    <div class="field"><label for="d-phone">Telefoni i ekipit</label><input class="input" type="tel" id="d-phone" name="volunteer_phone" data-phone></div>
                    <div class="field full"><label for="d-notes">Shënime</label><textarea class="textarea" id="d-notes" name="notes" maxlength="1000" style="min-height:80px"></textarea></div>
                </div>
            </form>`;
        const foot = document.createElement('div');
        foot.className = 'modal-foot';
        foot.innerHTML = '<button class="btn btn-light" data-close>Anulo</button><button class="btn btn-primary" id="d-save">Planifiko</button>';
        m.querySelector('.modal').appendChild(foot);
        const form = m.querySelector('#dist-form');
        const loadDonations = async () => {
            const sel = form.querySelector('#d-donation');
            sel.innerHTML = '<option value="">Pa donacion specifik (nga rezervat e KKK)</option>';
            if (!form.request_id.value) return;
            try {
                const { data } = await Api.get('/admin/donations', { request_id: form.request_id.value });
                data.filter((d) => ['confirmed', 'received'].includes(d.status)).forEach((d) => {
                    sel.insertAdjacentHTML('beforeend', `<option value="${d.id}">DON-${d.id} – ${UI.esc(d.donor_name)}: ${d.type === 'financial' ? UI.money(d.amount) : UI.esc(d.items_description)}</option>`);
                });
            } catch (e) { /* lista mbetet bosh */ }
        };
        form.request_id.addEventListener('change', loadDonations);
        loadDonations();
        Validation.live(form);
        foot.querySelector('#d-save').addEventListener('click', () => {
            Validation.submit(form, foot.querySelector('#d-save'), async (data) => {
                const res = await Api.post('/admin/distributions', data);
                UI.closeModal();
                UI.toast(res.message);
                if (onDone) onDone(); else this.reload();
            });
        });
    },
};

document.addEventListener('ndihmo:ready', () => Admin.init());
