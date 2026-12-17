document.addEventListener('ndihmo:ready', async () => {
    const id = new URLSearchParams(location.search).get('id');
    const box = document.getElementById('detail');
    const head = document.getElementById('detail-head');
    if (!id || !/^\d+$/.test(id)) {
        head.innerHTML = '<h1>Kërkesa nuk u gjet</h1>';
        box.innerHTML = UI.empty('Lidhja nuk është e vlefshme', '', '<a class="btn btn-primary mt-2" href="ofro-ndihme.php">Kthehu te kërkesat</a>');
        return;
    }

    let r;
    try {
        ({ data: r } = await Api.get('/help/requests/' + id));
    } catch (e) {
        head.innerHTML = '<h1>Kërkesa nuk u gjet</h1>';
        box.innerHTML = `<div style="grid-column:1/-1">${UI.empty(e.message, 'Kërkesa mund të jetë mbyllur ose ende nuk është aprovuar.', '<a class="btn btn-primary mt-2" href="ofro-ndihme.php">Kthehu te kërkesat</a>')}</div>`;
        return;
    }
    document.title = r.title + ' | ndihmo.me';
    const s = r.donation_summary || { donations: 0, donors: 0, financial_total: 0 };
    const acceptsDonations = ['approved', 'in_progress'].includes(r.status);

    head.innerHTML = `
        <div class="flex flex-wrap mb-2">
            <span class="cat-pill"><span class="cat-icon">${UI.icon(r.category_icon)}</span>${UI.esc(r.category_name)}</span>
            ${UI.badge('urgency', r.urgency)} ${UI.badge('request', r.status)}
        </div>
        <h1>${UI.esc(r.title)}</h1>
        <p>Publikuar ${UI.timeAgo(r.created_at)} nga <strong>${UI.esc(r.requester_name)}</strong>
        ${Number(r.requester_verified) ? `<span class="verified-mark">${UI.icon('check')} Person i verifikuar nga KKK</span>` : ''}</p>`;

    const financialProgress = r.amount_needed
        ? `<div class="mt-2"><div class="flex between"><small class="text-muted">Mbledhur ${UI.money(s.financial_total)}</small><small class="text-muted">nga ${UI.money(r.amount_needed)}</small></div>
           <div class="bar-track" style="height:10px;background:var(--gray-100);border-radius:999px;overflow:hidden;margin-top:6px">
           <div style="height:100%;background:var(--primary);width:${Math.min(100, (s.financial_total / r.amount_needed) * 100)}%"></div></div></div>`
        : '';

    box.innerHTML = `
        <div>
            <div class="card">
                <h3>Përshkrimi i nevojës</h3>
                <p class="detail-desc">${UI.esc(r.description)}</p>
                <div class="detail-facts">
                    <div class="fact"><small>Qyteti</small><strong>${UI.esc(r.city)}</strong></div>
                    <div class="fact"><small>Anëtarë në familje</small><strong>${UI.esc(r.household_size)}</strong></div>
                    ${r.quantity ? `<div class="fact"><small>Sasia</small><strong>${UI.esc(r.quantity)}</strong></div>` : ''}
                    ${r.amount_needed ? `<div class="fact"><small>Shuma e nevojshme</small><strong>${UI.money(r.amount_needed)}</strong></div>` : ''}
                    <div class="fact"><small>Data</small><strong>${UI.date(r.created_at)}</strong></div>
                </div>
                ${financialProgress}
            </div>
            ${r.history ? `<div class="card mt-3"><h3>Historiku i statusit</h3>${UI.timeline(r.history, 'request')}</div>` : ''}
            <div class="form-alert info mt-3">${UI.icon('shield').replace('<svg', '<svg style="width:18px;height:18px;display:inline;vertical-align:-4px;margin-right:6px"')}
                Të dhënat private të personit (adresa, telefoni) nuk shfaqen. Ndihma koordinohet dhe dorëzohet nga Kryqi i Kuq i Kosovës.</div>
        </div>
        <aside class="sticky">
            <div class="card">
                <div class="summary-box">
                    <div><strong>${UI.number(s.donations)}</strong><small>donacione</small></div>
                    <div><strong>${UI.number(s.donors)}</strong><small>donatorë</small></div>
                </div>
                <div id="donate-area"></div>
            </div>
        </aside>`;

    renderDonateArea(r, acceptsDonations);
});

function renderDonateArea(r, acceptsDonations) {
    const area = document.getElementById('donate-area');
    const user = Auth.user();

    if (!acceptsDonations) {
        area.innerHTML = `<div class="form-alert ${r.status === 'fulfilled' ? 'success' : 'info'} mb-0">
            ${r.status === 'fulfilled' ? 'Kjo kërkesë është përmbushur. Faleminderit të gjithë donatorëve!' : 'Kjo kërkesë aktualisht nuk pranon donacione.'}</div>
            ${r.is_owner ? '<a class="btn btn-light btn-block mt-2" href="profili.php#kerkesat">Kërkesat e mia</a>' : ''}`;
        return;
    }
    if (!Auth.isLoggedIn()) {
        area.innerHTML = `<h3>Dëshironi të ndihmoni?</h3><p class="text-muted">Kyçuni ose regjistrohuni si donator për të ofruar ndihmë për këtë kërkesë.</p>
            <a class="btn btn-primary btn-block" href="kycu.php?redirect=${encodeURIComponent('kerkesa.php?id=' + r.id)}">Kyçu për të dhuruar</a>
            <a class="btn btn-light btn-block mt-1" href="regjistrohu.php?role=donor">Regjistrohu si donator</a>`;
        return;
    }
    if (user.role !== 'donor') {
        area.innerHTML = r.is_owner
            ? `<div class="form-alert info mb-0">Kjo është kërkesa juaj. Statusin e saj e gjeni te profili.</div><a class="btn btn-light btn-block mt-2" href="profili.php#kerkesat">Kërkesat e mia</a>`
            : `<div class="form-alert info mb-0">Vetëm llogaritë e donatorëve mund të ofrojnë donacione.</div>`;
        return;
    }

    area.innerHTML = `
        <h3>Ofro ndihmë</h3>
        <form id="donate-form" novalidate>
            <div class="field">
                <span class="label">Lloji i donacionit <span class="req">*</span></span>
                <div class="choice-grid" style="grid-template-columns:1fr 1fr">
                    <label class="choice"><input type="radio" name="type" value="material" required ${r.category_slug !== 'financiare' ? 'checked' : ''}>
                        <span class="choice-box"><strong>Materiale</strong><small>Artikuj, ushqim, veshje</small></span></label>
                    <label class="choice"><input type="radio" name="type" value="financial" ${r.category_slug === 'financiare' ? 'checked' : ''}>
                        <span class="choice-box"><strong>Financiare</strong><small>Transfer bankar</small></span></label>
                </div>
            </div>
            <div data-type="material">
                <div class="field">
                    <label for="items_description">Çfarë do të dhuroni? <span class="req">*</span></label>
                    <textarea class="textarea" id="items_description" name="items_description" minlength="5" maxlength="1000" style="min-height:90px" placeholder="p.sh. 2 jakna dimërore, 1 palë çizme nr. 34"></textarea>
                </div>
                <div class="field">
                    <label for="delivery_method">Mënyra e dorëzimit <span class="req">*</span></label>
                    <select class="select" id="delivery_method" name="delivery_method">
                        ${UI.options(UI.labels.delivery, '', 'Zgjidhni mënyrën')}
                    </select>
                </div>
                <div class="field" id="pickup-field" hidden>
                    <label for="pickup_address">Adresa për marrje <span class="req">*</span></label>
                    <input class="input" id="pickup_address" name="pickup_address" maxlength="200" placeholder="Rruga, numri, qyteti">
                </div>
            </div>
            <div data-type="financial" hidden>
                <div class="field">
                    <label for="amount">Shuma (€) <span class="req">*</span></label>
                    <input class="input" type="number" id="amount" name="amount" min="1" max="50000" step="0.01" placeholder="p.sh. 50">
                </div>
            </div>
            <div class="field">
                <label for="message">Mesazh për familjen (opsional)</label>
                <input class="input" id="message" name="message" maxlength="500" placeholder="Një fjalë inkurajimi...">
            </div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="is_anonymous"> <span>Dua të mbetem anonim</span></label></div>
            <button class="btn btn-primary btn-block btn-lg" type="submit">Konfirmo donacionin</button>
        </form>`;

    const form = document.getElementById('donate-form');
    const sync = () => {
        const type = form.querySelector('[name=type]:checked')?.value;
        form.querySelectorAll('[data-type]').forEach((el) => (el.hidden = el.dataset.type !== type));
        form.items_description.required = type === 'material';
        form.delivery_method.required = type === 'material';
        form.amount.required = type === 'financial';
        const pickup = form.delivery_method.value === 'pickup' && type === 'material';
        document.getElementById('pickup-field').hidden = !pickup;
        form.pickup_address.required = pickup;
    };
    form.addEventListener('change', sync);
    sync();
    Validation.live(form);

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        Validation.submit(form, form.querySelector('[type=submit]'), async (data) => {
            data.request_id = r.id;
            const res = await Api.post('/donations/donations', data);
            const d = res.data;
            const pay = d.payment_instructions
                ? `<p>Ju lutem kryeni transferin bankar me këto të dhëna. Pasi ta pranojmë, statusi do të ndryshojë në "E pranuar".</p>
                   <dl class="payment-box"><dt>Përfituesi</dt><dd>${UI.esc(d.payment_instructions.beneficiary)}</dd>
                   <dt>IBAN</dt><dd>${UI.esc(d.payment_instructions.iban)}</dd>
                   <dt>Shuma</dt><dd>${UI.money(d.amount)}</dd>
                   <dt>Referenca (e detyrueshme)</dt><dd>${UI.esc(d.payment_instructions.reference)}</dd></dl>`
                : `<p>Stafi ynë do t'ju kontaktojë për ${d.delivery_method === 'pickup' ? 'marrjen e artikujve nga adresa juaj' : 'dorëzimin e artikujve në qendrën më të afërt të KKK'}.</p>`;
            UI.modal({
                title: 'Faleminderit për bujarinë tuaj!',
                body: `<p><strong>${UI.esc(res.message)}</strong></p>${pay}`,
                footer: '<a class="btn btn-light" href="ofro-ndihme.php">Kërkesa të tjera</a><a class="btn btn-primary" href="profili.php#donacionet">Donacionet e mia</a>',
            });
            form.reset();
            sync();
        });
    });
}
