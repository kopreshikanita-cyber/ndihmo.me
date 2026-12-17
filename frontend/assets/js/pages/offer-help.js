document.addEventListener('ndihmo:ready', async () => {
    const params = new URLSearchParams(location.search);
    const state = { category: params.get('category') || '', q: '', city: '', urgency: '', sort: '', page: 1 };
    const list = document.getElementById('request-list');
    const info = document.getElementById('results-info');
    const pager = document.getElementById('pagination');
    const chips = document.getElementById('category-chips');
    document.getElementById('f-city').innerHTML = cityOptions('', 'Të gjitha qytetet');

    try {
        const { data } = await Api.get('/help/categories');
        chips.innerHTML = `<button type="button" class="chip" data-cat="">${UI.icon('grid')} Të gjitha</button>` +
            data.map((c) => `<button type="button" class="chip" data-cat="${UI.esc(c.slug)}">${UI.icon(c.icon)} ${UI.esc(c.name)}</button>`).join('');
    } catch (e) {}

    const markChips = () => chips.querySelectorAll('.chip').forEach((c) => c.classList.toggle('active', c.dataset.cat === state.category));
    chips.addEventListener('click', (e) => {
        const chip = e.target.closest('.chip');
        if (!chip) return;
        state.category = chip.dataset.cat;
        state.page = 1;
        markChips();
        const url = new URL(location.href);
        state.category ? url.searchParams.set('category', state.category) : url.searchParams.delete('category');
        history.replaceState(null, '', url);
        load();
    });

    let timer;
    document.getElementById('filters').addEventListener('input', (e) => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            state[e.target.name] = e.target.value.trim();
            state.page = 1;
            load();
        }, e.target.name === 'q' ? 350 : 0);
    });

    pager.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-page]');
        if (!b || b.disabled) return;
        state.page = Number(b.dataset.page);
        load();
        window.scrollTo({ top: list.offsetTop - 160, behavior: 'smooth' });
    });

    async function load() {
        list.innerHTML = '<div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>';
        try {
            const { data } = await Api.get('/help/requests', { ...state, per_page: 9 });
            info.textContent = data.total ? `U gjetën ${data.total} kërkesa aktive` : '';
            list.innerHTML = data.items.length
                ? data.items.map((r) => UI.requestCard(r)).join('')
                : `<div style="grid-column:1/-1">${UI.empty('Nuk u gjet asnjë kërkesë', 'Provoni të ndryshoni filtrat ose kthehuni më vonë.')}</div>`;
            UI.reveal(list);
            renderPager(data.page, data.pages);
        } catch (e) {
            list.innerHTML = `<div class="form-alert error" style="grid-column:1/-1">${UI.esc(e.message)}</div>`;
            pager.innerHTML = '';
        }
    }

    function renderPager(page, pages) {
        if (pages <= 1) { pager.innerHTML = ''; return; }
        let html = `<button data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} aria-label="Faqja e mëparshme">&lsaquo;</button>`;
        for (let i = 1; i <= pages; i++) html += `<button data-page="${i}" class="${i === page ? 'active' : ''}">${i}</button>`;
        html += `<button data-page="${page + 1}" ${page >= pages ? 'disabled' : ''} aria-label="Faqja tjetër">&rsaquo;</button>`;
        pager.innerHTML = html;
    }

    markChips();
    load();
});
