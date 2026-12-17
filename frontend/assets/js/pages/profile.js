document.addEventListener('ndihmo:ready', async () => {
    const user = Auth.user();
    const tabsEl = document.getElementById('tabs');
    const tabs = [
        ...(user.role === 'requester' ? [['kerkesat', 'Kërkesat e mia'], ['verifikimi', 'Verifikimi']] : []),
        ...(user.role === 'donor' ? [['donacionet', 'Donacionet e mia']] : []),
        ['te-dhenat', 'Të dhënat personale'],
        ['siguria', 'Siguria'],
    ];
    tabsEl.innerHTML = tabs.map(([id, label]) => `<button class="tab" role="tab" data-tab="${id}">${label}</button>`).join('');

    const activate = (id) => {
        if (!tabs.some(([t]) => t === id)) id = tabs[0][0];
        tabsEl.querySelectorAll('.tab').forEach((t) => t.classList.toggle('active', t.dataset.tab === id));
        document.querySelectorAll('.tab-panel').forEach((p) => p.classList.toggle('active', p.id === 'tab-' + id));
        history.replaceState(null, '', '#' + id);
    };
    tabsEl.addEventListener('click', (e) => { const t = e.target.closest('.tab'); if (t) activate(t.dataset.tab); });
    window.addEventListener('hashchange', () => activate(location.hash.slice(1)));
    activate(location.hash.slice(1));

    document.getElementById('p-action').innerHTML = user.role === 'requester'
        ? '<a class="btn btn-primary" href="kerko-ndihme.php">+ Kërkesë e re</a>'
        : user.role === 'donor' ? '<a class="btn btn-primary" href="ofro-ndihme.php">Ofro ndihmë</a>'
        : '<a class="btn btn-primary" href="admin.php">Paneli i Administratorit</a>';

    const profile = await loadProfile();
    if (user.role === 'requester') {
        loadRequests();
        renderVerification(profile);
    }
    if (user.role === 'donor') loadDonations();
    bindPasswordForm();
});

async function loadProfile() {
    const form = document.getElementById('profile-form');
    form.querySelector('#city').innerHTML = cityOptions();
    let p;
    try {
        ({ data: p } = await Api.get('/users/profile'));
    } catch (e) {
        Validation.alert(form, e.message);
        return null;
    }
    document.getElementById('p-avatar').textContent = UI.initials(p.full_name);
    document.getElementById('p-name').textContent = p.full_name;
    document.getElementById('p-meta').innerHTML = `${UI.esc(UI.label('role', p.role))} · ${UI.esc(p.city)} · anëtar që nga ${UI.date(p.created_at)}
        ${p.role === 'requester' ? ' · ' + UI.badge('verification', p.verification_status) : ''}`;
    ['full_name', 'phone', 'city', 'address', 'personal_number', 'birth_date', 'household_size', 'bio']
        .forEach((k) => { form.elements[k].value = p[k] ?? ''; });
    form.querySelector('#p_email').value = p.email;
    Validation.live(form);
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        Validation.submit(form, form.querySelector('[type=submit]'), async (data) => {
            const res = await Api.put('/users/profile', data);
            Auth.updateUser({ full_name: res.data.full_name });
            Auth.renderNav();
            document.getElementById('p-name').textContent = res.data.full_name;
            UI.toast(res.message);
        });
    });
    return p;
}

async function loadRequests() {
    const box = document.getElementById('my-requests');
    try {
        const { data } = await Api.get('/help/my-requests');
        const count = (statuses) => data.filter((r) => statuses.includes(r.status)).length;
        document.getElementById('req-stats').innerHTML = `
            <div class="mini-stat"><small>Gjithsej</small><strong>${data.length}</strong></div>
            <div class="mini-stat"><small>Në shqyrtim</small><strong>${count(['pending'])}</strong></div>
            <div class="mini-stat"><small>Aktive / në realizim</small><strong>${count(['approved', 'in_progress'])}</strong></div>
            <div class="mini-stat"><small>Të përmbushura</small><strong>${count(['fulfilled'])}</strong></div>`;
        if (!data.length) {
            box.innerHTML = `<div class="card">${UI.empty('Nuk keni ende asnjë kërkesë', 'Publikoni kërkesën e parë dhe Kryqi i Kuq do ta shqyrtojë së shpejti.', '<a class="btn btn-primary mt-2" href="kerko-ndihme.php">Kërko ndihmë</a>')}</div>`;
            return;
        }
        const steps = { pending: 1, approved: 2, in_progress: 3, fulfilled: 4 };
        box.innerHTML = data.map((r) => `
            <div class="card item-row">
                <div class="item-main">
                    <span class="cat-icon">${UI.icon(r.category_icon)}</span>
                    <div style="min-width:0">
                        <h4>${UI.esc(r.title)}</h4>
                        <div class="item-sub">${UI.esc(r.category_name)} · ${UI.date(r.created_at)} · ${UI.esc(r.city)}</div>
                        ${steps[r.status] ? `<div class="progress-steps" style="max-width:260px">${[1, 2, 3, 4].map((i) => `<span class="${i <= steps[r.status] ? 'done' : ''}"></span>`).join('')}</div>` : ''}
                        ${r.status === 'rejected' && r.admin_note ? `<div class="item-sub" style="color:var(--red-700)">Arsyeja: ${UI.esc(r.admin_note)}</div>` : ''}
                    </div>
                </div>
                <div class="flex flex-wrap">
                    ${UI.badge('request', r.status)}
                    <button class="btn btn-light btn-sm" data-track="${r.id}">Përcjell</button>
                    ${['pending', 'rejected'].includes(r.status) ? `<a class="btn btn-light btn-sm" href="kerko-ndihme.php?edit=${r.id}">Ndrysho</a>` : ''}
                    ${!['fulfilled', 'closed'].includes(r.status) ? `<button class="btn btn-danger btn-sm" data-cancel="${r.id}">Mbyll</button>` : ''}
                </div>
            </div>`).join('');
    } catch (e) {
        box.innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
        return;
    }
    box.onclick = async (e) => {
        const track = e.target.closest('[data-track]');
        const cancel = e.target.closest('[data-cancel]');
        if (track) trackRequest(track.dataset.track);
        if (cancel && await UI.confirm('Mbyll kërkesën', 'Jeni i sigurt që dëshironi ta mbyllni këtë kërkesë? Ajo nuk do të shfaqet më për donatorët.', 'Po, mbylle', true)) {
            try {
                const res = await Api.put(`/help/requests/${cancel.dataset.cancel}/cancel`);
                UI.toast(res.message);
                loadRequests();
            } catch (err) { UI.toast(err.message, 'error'); }
        }
    };
}

async function trackRequest(id) {
    const m = UI.modal({ title: 'Përcjellja e kërkesës', body: '<div class="loader"></div>', size: 'modal-lg' });
    try {
        const [{ data: r }, { data: t }] = await Promise.all([
            Api.get('/help/requests/' + id),
            Api.get('/distribution/track/request/' + id),
        ]);
        const dist = t.distributions.length
            ? t.distributions.map((d) => `
                <div class="card mb-2" style="padding:18px">
                    <div class="flex between flex-wrap"><strong>Shpërndarja #${d.id}</strong>${UI.badge('distribution', d.status)}</div>
                    <dl class="detail-list mt-2">
                        <dt>Data e planifikuar</dt><dd>${UI.date(d.scheduled_date)}</dd>
                        <dt>Vendi</dt><dd>${UI.esc(d.location)}</dd>
                        <dt>Ekipi</dt><dd>${UI.esc(d.volunteer_name)}${d.volunteer_phone ? ' · ' + UI.esc(d.volunteer_phone) : ''}</dd>
                        ${d.delivered_at ? `<dt>Dorëzuar më</dt><dd>${UI.date(d.delivered_at, true)}</dd>` : ''}
                    </dl>
                </div>`).join('')
            : '<p class="text-muted">Ende nuk është planifikuar shpërndarja. Do ta shihni këtu sapo stafi ta planifikojë.</p>';
        const s = r.donation_summary || { donations: 0, donors: 0 };
        m.querySelector('.modal-body').innerHTML = `
            <h3>${UI.esc(r.title)}</h3>
            <p>${UI.badge('request', r.status)} · ${UI.number(s.donations)} donacione nga ${UI.number(s.donors)} donatorë</p>
            <div class="grid grid-2 mt-3">
                <div><h4>Historiku i statusit</h4>${UI.timeline(r.history, 'request')}</div>
                <div><h4>Shpërndarja e ndihmës</h4>${dist}</div>
            </div>`;
    } catch (e) {
        m.querySelector('.modal-body').innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
    }
}

function renderVerification(profile) {
    if (!profile) return;
    const status = document.getElementById('verification-status');
    const form = document.getElementById('verification-form');
    form.querySelector('#document_type').innerHTML = UI.options(UI.labels.document, '', 'Zgjidhni dokumentin');
    form.querySelector('#social_status').innerHTML = UI.options(UI.labels.social, '', 'Zgjidhni statusin');
    if (profile.household_size) form.elements.household_size.value = profile.household_size;
    const v = profile.verification;
    const vs = profile.verification_status;

    const messages = {
        verified: ['success', 'Llogaria juaj është e verifikuar. Kërkesat tuaja shfaqen me shenjën "Person i verifikuar".'],
        pending: ['info', 'Kërkesa juaj për verifikim është në shqyrtim. Do të njoftoheni këtu sapo të shqyrtohet.'],
        rejected: ['error', 'Verifikimi u refuzua' + (v && v.admin_note ? ': ' + v.admin_note : '.') + ' Mund ta dërgoni përsëri me të dhëna të sakta.'],
        unverified: ['warning', 'Llogaria juaj nuk është verifikuar ende. Plotësoni formularin më poshtë.'],
    };
    const [type, text] = messages[vs] || messages.unverified;
    status.innerHTML = `<div class="form-alert ${type}">${UI.esc(text)}</div>` +
        (v ? `<dl class="detail-list mb-3"><dt>Dërguar më</dt><dd>${UI.date(v.created_at, true)}</dd>
              <dt>Dokumenti</dt><dd>${UI.esc(UI.label('document', v.document_type))} · ${UI.esc(v.document_number)}</dd>
              <dt>Statusi social</dt><dd>${UI.esc(UI.label('social', v.social_status))}</dd></dl>` : '');
    form.hidden = ['verified', 'pending'].includes(vs);

    Validation.live(form);
    form.onsubmit = (e) => {
        e.preventDefault();
        Validation.submit(form, form.querySelector('[type=submit]'), async (data) => {
            const res = await Api.post('/users/verification', data);
            UI.toast(res.message);
            const { data: fresh } = await Api.get('/users/profile');
            renderVerification(fresh);
            document.getElementById('p-meta').innerHTML = `${UI.esc(UI.label('role', fresh.role))} · ${UI.esc(fresh.city)} · ${UI.badge('verification', fresh.verification_status)}`;
        });
    };
}

async function loadDonations() {
    const box = document.getElementById('my-donations');
    const filter = document.getElementById('don-filter');
    filter.innerHTML = UI.options(UI.labels.donation, '', 'Të gjitha statuset');
    let all = [];
    try {
        ({ data: all } = await Api.get('/donations/my-donations'));
    } catch (e) {
        box.innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
        return;
    }
    const active = all.filter((d) => d.status !== 'cancelled');
    document.getElementById('don-stats').innerHTML = `
        <div class="mini-stat"><small>Donacione</small><strong>${active.length}</strong></div>
        <div class="mini-stat"><small>Kërkesa të mbështetura</small><strong>${new Set(active.map((d) => d.request_id)).size}</strong></div>
        <div class="mini-stat"><small>Kontribut financiar</small><strong>${UI.money(active.reduce((s, d) => s + Number(d.amount || 0), 0))}</strong></div>
        <div class="mini-stat"><small>Të shpërndara</small><strong>${all.filter((d) => d.status === 'distributed').length}</strong></div>`;

    const render = () => {
        const list = filter.value ? all.filter((d) => d.status === filter.value) : all;
        if (!list.length) {
            box.innerHTML = `<div class="card">${UI.empty('Nuk keni donacione këtu', 'Zgjidhni një kërkesë aktive dhe bëni dallimin sot.', '<a class="btn btn-primary mt-2" href="ofro-ndihme.php">Shiko kërkesat</a>')}</div>`;
            return;
        }
        box.innerHTML = `<div class="table-wrap"><table class="table">
            <thead><tr><th>Kërkesa</th><th>Lloji</th><th>Kontributi</th><th>Data</th><th>Statusi</th><th></th></tr></thead>
            <tbody>${list.map((d) => `
                <tr>
                    <td><a class="cell-title" href="kerkesa.php?id=${d.request_id}">${UI.esc(d.request_title)}</a><div class="cell-sub">DON-${d.id}</div></td>
                    <td>${UI.esc(UI.label('donationType', d.type))}</td>
                    <td>${d.type === 'financial' ? UI.money(d.amount) : UI.esc(d.items_description)}</td>
                    <td>${UI.date(d.created_at)}</td>
                    <td>${UI.badge('donation', d.status)}</td>
                    <td><div class="actions">
                        <button class="btn btn-light btn-xs" data-track="${d.id}">Përcjell</button>
                        ${d.status === 'pledged' ? `<button class="btn btn-danger btn-xs" data-cancel="${d.id}">Anulo</button>` : ''}
                    </div></td>
                </tr>`).join('')}</tbody></table></div>`;
    };
    filter.onchange = render;
    render();

    box.onclick = async (e) => {
        const track = e.target.closest('[data-track]');
        const cancel = e.target.closest('[data-cancel]');
        if (track) trackDonation(track.dataset.track);
        if (cancel && await UI.confirm('Anulo donacionin', 'Jeni i sigurt që dëshironi ta anuloni këtë donacion?', 'Po, anuloje', true)) {
            try {
                const res = await Api.put(`/donations/donations/${cancel.dataset.cancel}/cancel`);
                UI.toast(res.message);
                loadDonations();
            } catch (err) { UI.toast(err.message, 'error'); }
        }
    };
}

async function trackDonation(id) {
    const m = UI.modal({ title: 'Përcjellja e donacionit DON-' + id, body: '<div class="loader"></div>', size: 'modal-lg' });
    try {
        const [{ data: d }, { data: t }] = await Promise.all([
            Api.get('/donations/donations/' + id),
            Api.get('/distribution/track/donation/' + id),
        ]);
        const pay = d.payment_instructions && ['pledged', 'confirmed'].includes(d.status)
            ? `<div class="payment-box mb-3"><strong>Udhëzimet e pagesës</strong><dl class="mt-1">
                <dt>IBAN</dt><dd>${UI.esc(d.payment_instructions.iban)}</dd>
                <dt>Referenca</dt><dd>${UI.esc(d.payment_instructions.reference)}</dd></dl></div>` : '';
        const dist = t.distributions.length
            ? t.distributions.map((x) => `<div class="card mb-2" style="padding:16px"><div class="flex between"><strong>${UI.date(x.scheduled_date)} · ${UI.esc(x.city)}</strong>${UI.badge('distribution', x.status)}</div>
                ${UI.timeline(x.logs, 'distribution')}</div>`).join('')
            : '<p class="text-muted">Ende nuk është planifikuar shpërndarja e këtij donacioni.</p>';
        m.querySelector('.modal-body').innerHTML = `
            <p><strong>${UI.esc(d.request_title)}</strong><br>${UI.badge('donation', d.status)} · ${d.type === 'financial' ? UI.money(d.amount) : UI.esc(d.items_description)}</p>
            ${pay}
            <div class="grid grid-2">
                <div><h4>Statusi i donacionit</h4>${UI.timeline(d.history, 'donation')}</div>
                <div><h4>Shpërndarja</h4>${dist}</div>
            </div>`;
    } catch (e) {
        m.querySelector('.modal-body').innerHTML = `<div class="form-alert error">${UI.esc(e.message)}</div>`;
    }
}

function bindPasswordForm() {
    const form = document.getElementById('password-form');
    Validation.live(form);
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        Validation.submit(form, form.querySelector('[type=submit]'), async (data) => {
            const res = await Api.put('/auth/change-password', { current_password: data.current_password, new_password: data.new_password });
            form.reset();
            UI.toast(res.message);
        });
    });
}
