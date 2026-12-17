document.addEventListener('ndihmo:ready', () => {
    const form = document.getElementById('contact-form');
    const user = Auth.user();
    if (user) {
        form.elements.name.value = user.full_name || '';
        form.elements.email.value = user.email || '';
    }
    Validation.live(form);
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        Validation.submit(form, form.querySelector('[type=submit]'), async (data) => {
            const res = await Api.post('/contact', data);
            form.reset();
            Validation.alert(form, res.message, 'success');
            UI.toast(res.message);
        });
    });
});
