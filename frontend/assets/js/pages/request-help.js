document.addEventListener('ndihmo:ready', async () => {
    const gate = document.getElementById('gate');
    const wrap = document.getElementById('form-wrap');
    const user = Auth.user();

    if (!Auth.isLoggedIn() || user.role !== 'requester') {
        gate.hidden = false;
        gate.innerHTML = !Auth.isLoggedIn()
            ? `<div class="empty-icon">${UI.icon('lock')}</div>
               <h2>Kyçuni për të kërkuar ndihmë</h2>
               <p class="text-muted">Për të publikuar një kërkesë duhet të keni llogari si person që kërkon ndihmë. Regjistrimi është falas dhe zgjat më pak se një minutë.</p>
               <div class="flex" style="justify-content:center"><a class="btn btn-primary" href="regjistrohu.php?role=requester">Regjistrohu</a>
               <a class="btn btn-outline" href="kycu.php?redirect=kerko-ndihme.php">Kyçu</a></div>`
            : `<div class="empty-icon">${UI.icon('heart')}</div>
               <h2>Kjo faqe është për personat në nevojë</h2>
               <p class="text-muted">Llogaria juaj është e llojit "${UI.esc(UI.label('role', user.role))}". Donatorët mund t'i shohin dhe t'i mbështesin kërkesat aktive.</p>
               <a class="btn btn-primary" href="${user.role === 'admin' ? 'admin.php' : 'ofro-ndihme.php'}">${user.role === 'admin' ? 'Paneli i Administratorit' : 'Shiko kërkesat aktive'}</a>`;
        return;
    }

    wrap.hidden = false;
    const form = document.getElementById('request-form');
    const editId = new URLSearchParams(location.search).get('edit');
    form.querySelector('#city').innerHTML = cityOptions();
    Validation.live(form);

    const desc = form.querySelector('#description');
    desc.addEventListener('input', () => (document.getElementById('desc-count').textContent = desc.value.length));

    try {
        const { data } = await Api.get('/help/categories');
        document.getElementById('category-choices').innerHTML = data.map((c) => `
            <label class="choice">
                <input type="radio" name="category_id" value="${c.id}" data-slug="${UI.esc(c.slug)}" required>
                <span class="choice-box"><span class="cat-icon">${UI.icon(c.icon)}</span><strong>${UI.esc(c.name)}</strong><small>${UI.esc(c.description)}</small></span>
            </label>`).join('');
    } catch (e) {
        Validation.alert(form, e.message);
    }

    const amountField = document.getElementById('amount-field');
    const amountInput = form.querySelector('#amount_needed');
    const toggleAmount = () => {
        const checked = form.querySelector('[name=category_id]:checked');
        const financial = checked && checked.dataset.slug === 'financiare';
        amountField.hidden = !financial;
        amountInput.required = !!financial;
        document.getElementById('quantity-field').hidden = !!financial;
    };
    form.addEventListener('change', (e) => { if (e.target.name === 'category_id') toggleAmount(); });

    try {
        const { data: profile } = await Api.get('/users/profile');
        const banner = document.getElementById('verification-banner');
        if (profile.verification_status !== 'verified') {
            const msg = {
                unverified: 'Llogaria juaj ende nuk është verifikuar. Kërkesat e personave të verifikuar aprovohen më shpejt.',
                pending: 'Verifikimi i llogarisë suaj është në shqyrtim nga Kryqi i Kuq.',
                rejected: 'Verifikimi i llogarisë suaj është refuzuar. Mund ta dërgoni përsëri nga profili.',
            }[profile.verification_status];
            banner.innerHTML = `<div class="form-alert warning" style="max-width:860px;margin:0 auto 20px">${UI.esc(msg)}
                ${profile.verification_status !== 'pending' ? ' <a href="profili.php#verifikimi">Verifikohu tani &rarr;</a>' : ''}</div>`;
        }
        if (!editId) {
            form.elements.city.value = profile.city || '';
            form.elements.address.value = profile.address || '';
            form.elements.contact_phone.value = profile.phone || '';
            if (profile.household_size) form.elements.household_size.value = profile.household_size;
        }
    } catch (e) {}

    if (editId) {
        try {
            const { data: r } = await Api.get('/help/requests/' + encodeURIComponent(editId));
            if (!r.is_owner || !['pending', 'rejected'].includes(r.status)) throw new Error('Kjo kërkesë nuk mund të ndryshohet.');
            document.getElementById('form-title').textContent = 'Ndrysho kërkesën';
            document.getElementById('submit-btn').textContent = r.status === 'rejected' ? 'Ruaj dhe ridërgo për shqyrtim' : 'Ruaj ndryshimet';
            ['title', 'description', 'quantity', 'amount_needed', 'urgency', 'city', 'address', 'household_size', 'contact_phone']
                .forEach((k) => { if (form.elements[k]) form.elements[k].value = r[k] ?? ''; });
            const radio = form.querySelector(`[name=category_id][value="${r.category_id}"]`);
            if (radio) radio.checked = true;
            toggleAmount();
            desc.dispatchEvent(new Event('input'));
            if (r.status === 'rejected' && r.admin_note) Validation.alert(form, 'Arsyeja e refuzimit: ' + r.admin_note, 'warning');
        } catch (e) {
            UI.flash(e.message, 'error');
            location.replace('profili.php#kerkesat');
            return;
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        Validation.submit(form, document.getElementById('submit-btn'), async (data) => {
            delete data.confirm;
            if (amountField.hidden) data.amount_needed = '';
            const res = editId
                ? await Api.put('/help/requests/' + encodeURIComponent(editId), data)
                : await Api.post('/help/requests', data);
            UI.flash(res.message);
            location.href = 'profili.php#kerkesat';
        });
    });
});
