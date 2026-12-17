document.addEventListener('ndihmo:ready', () => {
    const params = new URLSearchParams(location.search);
    const redirect = params.get('redirect');
    const safeRedirect = redirect && /^[a-z0-9\-]+\.php([?#].*)?$/i.test(redirect) ? redirect : null;

    if (Auth.isLoggedIn()) {
        location.replace(safeRedirect || Auth.homeFor(Auth.user().role));
        return;
    }
    const form = document.getElementById('login-form');
    if (redirect) Validation.alert(form, 'Ju lutem kyçuni për të vazhduar.', 'info');
    Validation.live(form);

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        Validation.submit(form, form.querySelector('[type=submit]'), async (data) => {
            const res = await Api.post('/auth/login', data);
            Auth.save(res.data);
            UI.flash(`Mirë se erdhe, ${res.data.user.full_name.split(' ')[0]}!`);
            location.href = safeRedirect || Auth.homeFor(res.data.user.role);
        });
    });
});
