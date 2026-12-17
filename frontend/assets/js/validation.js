const Validation = {
    messages: {
        required: 'Kjo fushë është e detyrueshme.',
        email: 'Shënoni një adresë email valide.',
        minlength: (n) => `Duhet të ketë së paku ${n} karaktere.`,
        maxlength: (n) => `Mund të ketë maksimum ${n} karaktere.`,
        min: (n) => `Vlera minimale është ${n}.`,
        max: (n) => `Vlera maksimale është ${n}.`,
        match: 'Fjalëkalimet nuk përputhen.',
        password: 'Fjalëkalimi duhet të përmbajë së paku një shkronjë dhe një numër.',
        phone: 'Shënoni një numër telefoni valid (p.sh. +383 44 123 456).',
        number: 'Shënoni një numër valid.',
    },

    fieldError(field) {
        const value = field.value.trim();
        if (field.type === 'radio') {
            const group = field.form.querySelectorAll(`[name="${field.name}"]`);
            return field.required && ![...group].some((r) => r.checked) ? 'Zgjidhni një opsion.' : '';
        }
        if (field.type === 'checkbox') return field.required && !field.checked ? 'Duhet ta pranoni këtë kusht.' : '';
        if (field.required && !value) return this.messages.required;
        if (!value) return '';
        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) return this.messages.email;
        if (field.minLength > 0 && value.length < field.minLength) return this.messages.minlength(field.minLength);
        if (field.maxLength > 0 && value.length > field.maxLength) return this.messages.maxlength(field.maxLength);
        if (field.type === 'number') {
            if (isNaN(Number(value))) return this.messages.number;
            if (field.min !== '' && Number(value) < Number(field.min)) return this.messages.min(field.min);
            if (field.max !== '' && Number(value) > Number(field.max)) return this.messages.max(field.max);
        }
        if (field.dataset.password !== undefined && !(/[A-Za-z]/.test(value) && /\d/.test(value))) return this.messages.password;
        if (field.dataset.phone !== undefined && !/^\+?[0-9\s\-/]{6,20}$/.test(value)) return this.messages.phone;
        if (field.dataset.match) {
            const other = field.form.querySelector(field.dataset.match);
            if (other && other.value !== field.value) return this.messages.match;
        }
        return '';
    },

    setError(field, message) {
        const wrap = field.closest('.field') || field.parentElement;
        if (!wrap) return;
        let el = wrap.querySelector('.field-error');
        if (!el) {
            el = document.createElement('div');
            el.className = 'field-error';
            wrap.appendChild(el);
        }
        el.textContent = message || '';
        wrap.classList.toggle('has-error', !!message);
        if (field.type !== 'radio') field.setAttribute('aria-invalid', message ? 'true' : 'false');
    },

    
    validate(form) {
        let firstInvalid = null;
        const seenRadio = new Set();
        form.querySelectorAll('input, select, textarea').forEach((field) => {
            if (field.disabled || field.type === 'hidden' || field.closest('[hidden]')) return;
            if (field.type === 'radio') {
                if (seenRadio.has(field.name)) return;
                seenRadio.add(field.name);
            }
            const msg = this.fieldError(field);
            this.setError(field, msg);
            if (msg && !firstInvalid) firstInvalid = field;
        });
        if (firstInvalid) {
            firstInvalid.focus({ preventScroll: true });
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return !firstInvalid;
    },

    showServerErrors(form, errors) {
        Object.entries(errors || {}).forEach(([name, message]) => {
            const field = form.querySelector(`[name="${name}"]`);
            if (field) this.setError(field, message);
        });
    },

    clear(form) {
        form.querySelectorAll('.field-error').forEach((e) => (e.textContent = ''));
        form.querySelectorAll('.has-error').forEach((e) => e.classList.remove('has-error'));
        const alert = form.querySelector('.form-alert');
        if (alert) alert.remove();
    },

    alert(form, message, type = 'error') {
        let el = form.querySelector('.form-alert');
        if (!el) {
            el = document.createElement('div');
            form.prepend(el);
        }
        el.className = `form-alert ${type}`;
        el.textContent = message;
    },

    live(form) {
        form.addEventListener('focusout', (e) => {
            if (e.target.matches('input, select, textarea') && e.target.type !== 'radio') {
                this.setError(e.target, this.fieldError(e.target));
            }
        });
        form.addEventListener('change', (e) => {
            if (e.target.type === 'radio' || e.target.type === 'checkbox') this.setError(e.target, '');
        });
    },

    data(form) {
        const out = {};
        new FormData(form).forEach((value, key) => { out[key] = typeof value === 'string' ? value.trim() : value; });
        form.querySelectorAll('input[type="checkbox"][name]').forEach((c) => { out[c.name] = c.checked ? '1' : '0'; });
        return out;
    },

    async submit(form, button, action) {
        this.clear(form);
        if (!this.validate(form)) return;
        UI.loading(button, true);
        try {
            await action(this.data(form));
        } catch (err) {
            if (err.errors && Object.keys(err.errors).length) this.showServerErrors(form, err.errors);
            this.alert(form, err.message || 'Ndodhi një gabim.');
            form.querySelector('.form-alert').scrollIntoView({ behavior: 'smooth', block: 'center' });
        } finally {
            UI.loading(button, false);
        }
    },
};
