
const Auth = {
    token() { return localStorage.getItem(NDIHMO_CONFIG.tokenKey); },
    user() {
        try { return JSON.parse(localStorage.getItem(NDIHMO_CONFIG.userKey)); } catch (e) { return null; }
    },
    isLoggedIn() { return !!this.token() && !!this.user(); },
    hasRole(...roles) { const u = this.user(); return !!u && roles.includes(u.role); },

    save(data) {
        localStorage.setItem(NDIHMO_CONFIG.tokenKey, data.token);
        localStorage.setItem(NDIHMO_CONFIG.userKey, JSON.stringify(data.user));
    },
    updateUser(patch) {
        const u = this.user();
        if (u) localStorage.setItem(NDIHMO_CONFIG.userKey, JSON.stringify(Object.assign(u, patch)));
    },
    clear() {
        localStorage.removeItem(NDIHMO_CONFIG.tokenKey);
        localStorage.removeItem(NDIHMO_CONFIG.userKey);
    },

    async logout() {
        try { await Api.post('/auth/logout'); } catch (e) {  }
        this.clear();
        UI.flash('U çkyçët me sukses. Mirupafshim!');
        window.location.href = 'index.php';
    },

    homeFor(role) {
        return role === 'admin' ? 'admin.php' : 'profili.php';
    },

    guard() {
        const body = document.body;
        if (body.dataset.requireAuth !== '1') return true;
        if (!this.isLoggedIn()) {
            const back = encodeURIComponent(location.pathname.split('/').pop() + location.search + location.hash);
            location.replace('kycu.php?redirect=' + back);
            return false;
        }
        const roles = (body.dataset.roles || '').split(',').filter(Boolean);
        if (roles.length && !this.hasRole(...roles)) {
            UI.flash('Nuk keni qasje në atë faqe.', 'error');
            location.replace(this.homeFor(this.user().role));
            return false;
        }
        return true;
    },

    renderNav() {
        const holder = document.getElementById('nav-actions');
        if (!holder) return;
        const u = this.user();
        if (!this.isLoggedIn()) {
            holder.innerHTML = `
                <a class="btn btn-ghost btn-sm" href="kycu.php">Kyçu</a>
                <a class="btn btn-primary btn-sm guest-register" href="regjistrohu.php">Regjistrohu</a>`;
            return;
        }
        holder.innerHTML = `
            <div class="user-menu">
                <button class="user-chip" type="button" aria-haspopup="true" aria-expanded="false">
                    <span class="avatar">${UI.esc(UI.initials(u.full_name))}</span>
                    <span class="user-chip-name">${UI.esc(String(u.full_name).split(' ')[0])}</span>
                </button>
                <div class="dropdown" role="menu">
                    <div class="dropdown-head"><strong>${UI.esc(u.full_name)}</strong><small>${UI.esc(UI.label('role', u.role))}</small></div>
                    ${u.role === 'admin' ? `<a href="admin.php">${UI.icon('grid')} Paneli i Administratorit</a>` : ''}
                    <a href="profili.php">${UI.icon('user')} Profili Im</a>
                    ${u.role === 'requester' ? `<a href="kerko-ndihme.php">${UI.icon('file')} Kërkesë e re</a>` : ''}
                    ${u.role === 'donor' ? `<a href="ofro-ndihme.php">${UI.icon('heart')} Ofro ndihmë</a>` : ''}
                    <button type="button" data-logout>${UI.icon('logout')} Çkyçu</button>
                </div>
            </div>`;
        const chip = holder.querySelector('.user-chip');
        const dd = holder.querySelector('.dropdown');
        chip.addEventListener('click', (e) => {
            e.stopPropagation();
            dd.classList.toggle('open');
            chip.setAttribute('aria-expanded', dd.classList.contains('open'));
        });
        document.addEventListener('click', () => dd.classList.remove('open'));
        holder.querySelector('[data-logout]').addEventListener('click', () => this.logout());
    },
};

document.addEventListener('DOMContentLoaded', () => {
    if (!Auth.guard()) return;
    Auth.renderNav();
    UI.showFlash();
    UI.reveal();
    const toggle = document.querySelector('.nav-toggle');
    if (toggle) toggle.addEventListener('click', () => {
        document.body.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', document.body.classList.contains('nav-open'));
    });
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.textContent = input.type === 'password' ? 'Shfaq' : 'Fshih';
        });
    });
    document.dispatchEvent(new CustomEvent('ndihmo:ready'));
});
