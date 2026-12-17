
const UI = {
   
    labels: {
        request: { pending: 'Në shqyrtim', approved: 'Aktive', rejected: 'E refuzuar', in_progress: 'Në realizim', fulfilled: 'E përmbushur', closed: 'E mbyllur' },
        donation: { pledged: 'E premtuar', confirmed: 'E konfirmuar', received: 'E pranuar', distributed: 'E shpërndarë', cancelled: 'E anuluar' },
        distribution: { planned: 'E planifikuar', in_transit: 'Në rrugë', delivered: 'E dorëzuar', failed: 'E dështuar' },
        verification: { not_required: 'Nuk kërkohet', unverified: 'I paverifikuar', pending: 'Në verifikim', verified: 'I verifikuar', rejected: 'I refuzuar', approved: 'Aprovuar' },
        urgency: { low: 'Urgjencë e ulët', medium: 'Urgjencë mesatare', high: 'Urgjencë e lartë' },
        role: { requester: 'Person në nevojë', donor: 'Donator', admin: 'Administrator' },
        account: { active: 'Aktiv', blocked: 'I bllokuar' },
        donationType: { material: 'Materiale', financial: 'Financiare' },
        delivery: { dropoff: 'E sjell vetë në qendrën e KKK', pickup: 'Ekipi e merr nga adresa ime' },
        document: { leternjoftim: 'Letërnjoftim', pasaporte: 'Pasaportë', leje_vozitjeje: 'Leje vozitjeje' },
        social: {
            asistence_sociale: 'Përfitues i asistencës sociale', i_papune: 'I papunë', pensionist: 'Pensionist',
            familje_njeprinderore: 'Familje njëprindërore', person_me_aftesi_te_kufizuara: 'Person me aftësi të kufizuara', tjeter: 'Tjetër',
        },
    },
    colors: {
        request: { pending: 'amber', approved: 'blue', rejected: 'red', in_progress: 'violet', fulfilled: 'green', closed: 'gray' },
        donation: { pledged: 'amber', confirmed: 'blue', received: 'violet', distributed: 'green', cancelled: 'gray' },
        distribution: { planned: 'amber', in_transit: 'blue', delivered: 'green', failed: 'red' },
        verification: { not_required: 'gray', unverified: 'gray', pending: 'amber', verified: 'green', rejected: 'red', approved: 'green' },
        urgency: { low: 'gray', medium: 'amber', high: 'red' },
        account: { active: 'green', blocked: 'red' },
    },

    badge(group, value) {
        if (!value) return '';
        const label = (this.labels[group] && this.labels[group][value]) || value;
        const color = (this.colors[group] && this.colors[group][value]) || 'gray';
        return `<span class="badge badge-${color}">${this.esc(label)}</span>`;
    },

    label(group, value) {
        return (this.labels[group] && this.labels[group][value]) || value || '—';
    },

    esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    },

    date(value, withTime = false) {
        if (!value) return '—';
        const d = new Date(String(value).replace(' ', 'T'));
        if (isNaN(d)) return value;
        const pad = (n) => String(n).padStart(2, '0');
        const out = `${pad(d.getDate())}.${pad(d.getMonth() + 1)}.${d.getFullYear()}`;
        return withTime ? `${out}, ${pad(d.getHours())}:${pad(d.getMinutes())}` : out;
    },
    timeAgo(value) {
        const d = new Date(String(value).replace(' ', 'T'));
        const s = Math.floor((Date.now() - d) / 1000);
        if (s < 60) return 'tani';
        if (s < 3600) return `para ${Math.floor(s / 60)} min`;
        if (s < 86400) return `para ${Math.floor(s / 3600)} orësh`;
        if (s < 86400 * 30) return `para ${Math.floor(s / 86400)} ditësh`;
        return this.date(value);
    },
    money(value) {
        return Number(value || 0).toLocaleString('de-DE', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' €';
    },
    number(value) {
        return Number(value || 0).toLocaleString('de-DE');
    },
    initials(name) {
        return String(name || '?').trim().split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase();
    },

    toast(message, type = 'success', timeout = 4500) {
        let stack = document.querySelector('.toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'toast-stack';
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }
        const el = document.createElement('div');
        el.className = `toast ${type}`;
        el.textContent = message;
        stack.appendChild(el);
        setTimeout(() => { el.classList.add('hide'); setTimeout(() => el.remove(), 300); }, timeout);
    },
  
    flash(message, type = 'success') {
        sessionStorage.setItem('ndihmo_flash', JSON.stringify({ message, type }));
    },
    showFlash() {
        const raw = sessionStorage.getItem('ndihmo_flash');
        if (raw) {
            sessionStorage.removeItem('ndihmo_flash');
            const { message, type } = JSON.parse(raw);
            this.toast(message, type);
        }
    },

    loading(button, isLoading, text) {
        if (!button) return;
        if (isLoading) {
            button.dataset.label = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `<span class="spinner"></span> ${this.esc(text || 'Duke u dërguar...')}`;
        } else {
            button.disabled = false;
            if (button.dataset.label) button.innerHTML = button.dataset.label;
        }
    },

    modal({ title, body, footer = '', size = '' }) {
        this.closeModal();
        const wrap = document.createElement('div');
        wrap.className = 'modal-backdrop open';
        wrap.innerHTML = `
            <div class="modal ${size}" role="dialog" aria-modal="true" aria-label="${this.esc(title)}">
                <div class="modal-head"><h3>${this.esc(title)}</h3><button type="button" class="modal-close" aria-label="Mbyll">&times;</button></div>
                <div class="modal-body">${body}</div>
                ${footer ? `<div class="modal-foot">${footer}</div>` : ''}
            </div>`;
        wrap.addEventListener('click', (e) => {
            if (e.target === wrap || e.target.closest('.modal-close') || e.target.closest('[data-close]')) this.closeModal();
        });
        document.body.appendChild(wrap);
        document.body.style.overflow = 'hidden';
        const first = wrap.querySelector('input, select, textarea');
        if (first) setTimeout(() => first.focus(), 50);
        return wrap;
    },
    closeModal() {
        document.querySelectorAll('.modal-backdrop').forEach((m) => m.remove());
        document.body.style.overflow = '';
    },
    confirm(title, message, confirmText = 'Po, vazhdo', danger = false) {
        return new Promise((resolve) => {
            const m = this.modal({
                title,
                body: `<p class="mb-0">${this.esc(message)}</p>`,
                footer: `<button class="btn btn-light" data-close>Anulo</button><button class="btn ${danger ? 'btn-danger' : 'btn-primary'}" data-ok>${this.esc(confirmText)}</button>`,
            });
            m.querySelector('[data-ok]').addEventListener('click', () => { this.closeModal(); resolve(true); });
            m.addEventListener('click', (e) => { if (e.target.closest('[data-close]') || e.target === m) resolve(false); });
        });
    },

    // ---------- Gjendjet bosh ----------
    empty(title, text = '', action = '') {
        return `<div class="empty-state"><div class="empty-icon">${this.icon('inbox')}</div><h3>${this.esc(title)}</h3>
                ${text ? `<p>${this.esc(text)}</p>` : ''}${action}</div>`;
    },

    timeline(items, group) {
        if (!items || !items.length) return '<p class="text-muted">Nuk ka histori.</p>';
        return '<ul class="timeline">' + items.map((h) => `
            <li><div class="tl-title">${this.esc(this.label(group, h.new_status || h.status))}</div>
            <div class="tl-meta">${this.date(h.created_at, true)}</div>
            ${h.note ? `<div class="tl-note">${this.esc(h.note)}</div>` : ''}</li>`).join('') + '</ul>';
    },

    // ---------- Ikonat SVG ----------
    icons: {
        clothes: '<path d="M8 3 4 5 2 10l4 1v10h12V11l4-1-2-5-4-2a4 4 0 0 1-8 0Z"/>',
        food: '<path d="M3 11h18M5 11a7 7 0 0 0 14 0M12 4v3M8 5l1 2M16 5l-1 2"/><path d="M6 21h12"/>',
        money: '<rect x="2" y="6" width="20" height="13" rx="2"/><circle cx="12" cy="12.5" r="3"/><path d="M6 10v.01M18 15v.01"/>',
        box: '<path d="M21 8 12 3 3 8v8l9 5 9-5Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
        pin: '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
        heart: '<path d="M12 20.5S3 15 3 8.8A4.8 4.8 0 0 1 12 6a4.8 4.8 0 0 1 9 2.8C21 15 12 20.5 12 20.5Z"/>',
        check: '<path d="M20 6 9 17l-5-5"/>',
        shield: '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6Z"/><path d="m9 12 2 2 4-4"/>',
        inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13L22 12v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6Z"/>',
        lock: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        truck: '<path d="M2 5h12v11H2zM14 9h4l4 4v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        chart: '<path d="M3 3v18h18"/><path d="M7 15v2M11 11v6M15 7v10M19 12v5"/>',
        grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        file: '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        gift: '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8S10.5 3 7.5 4 9 8 12 8Zm0 0s1.5-5 4.5-4S15 8 12 8Z"/>',
        mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        phone: '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2Z"/>',
        list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        server: '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
        logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
        search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        home: '<path d="M3 11 12 3l9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/>',
    },
    icon(name) {
        return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${this.icons[name] || this.icons.box}</svg>`;
    },

    // Kartela e një kërkese (përdoret në ballinë dhe te "Ofro Ndihmë")
    requestCard(r) {
        return `
        <a class="card card-hover request-card reveal" href="kerkesa.php?id=${encodeURIComponent(r.id)}">
            <div class="rc-top">
                <span class="cat-pill"><span class="cat-icon">${this.icon(r.category_icon)}</span>${this.esc(r.category_name)}</span>
                ${this.badge('urgency', r.urgency)}
            </div>
            <div class="rc-body">
                <h3>${this.esc(r.title)}</h3>
                <p>${this.esc(r.description)}</p>
            </div>
            <div class="rc-meta">
                <span>${this.icon('pin')}${this.esc(r.city)}</span>
                <span>${this.icon('users')}${this.esc(r.household_size)} anëtarë</span>
                <span>${this.icon('clock')}${this.timeAgo(r.created_at)}</span>
                ${r.amount_needed ? `<span>${this.icon('money')}${this.money(r.amount_needed)}</span>` : ''}
                ${r.status === 'in_progress' ? this.badge('request', 'in_progress') : ''}
            </div>
        </a>`;
    },

    // Animacion i lehtë kur elementet shfaqen në ekran
    reveal(root = document) {
        const items = root.querySelectorAll('.reveal:not(.is-visible)');
        if (!('IntersectionObserver' in window)) { items.forEach((el) => el.classList.add('is-visible')); return; }
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) { entry.target.classList.add('is-visible'); io.unobserve(entry.target); }
            });
        }, { threshold: 0.08 });
        items.forEach((el, i) => { el.style.transitionDelay = `${Math.min(i % 6, 5) * 60}ms`; io.observe(el); });
    },

    // Plotëson një <select> me opsione nga një objekt etiketash
    options(map, selected = '', placeholder = '') {
        return (placeholder ? `<option value="">${this.esc(placeholder)}</option>` : '') +
            Object.entries(map).map(([v, l]) => `<option value="${this.esc(v)}" ${String(v) === String(selected) ? 'selected' : ''}>${this.esc(l)}</option>`).join('');
    },
};
