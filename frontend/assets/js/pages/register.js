document.addEventListener('ndihmo:ready', () => {
    if (Auth.isLoggedIn()) {
        location.replace(Auth.homeFor(Auth.user().role));
        return;
    }
    const form = document.getElementById('register-form');
    form.querySelector('#city').innerHTML = cityOptions();

    const preset = new URLSearchParams(location.search).get('role');
    if (preset) {
        const radio = form.querySelector(`[name=role][value="${preset === 'donor' ? 'donor' : 'requester'}"]`);
        if (radio) radio.checked = true;
    }
    Validation.live(form);

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        Validation.submit(form, form.querySelector('[type=submit]'), async (data) => {
            delete data.terms;
            const res = await Api.post('/auth/register', data);
            Auth.save(res.data);
            UI.flash(res.message);
            location.href = res.data.user.role === 'requester' ? 'profili.php#verifikimi' : 'ofro-ndihme.php';
        });
    });
});
