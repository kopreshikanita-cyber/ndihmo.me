document.addEventListener('ndihmo:ready', async () => {
    const countUp = (el, target) => {
        const start = performance.now();
        const step = (t) => {
            const p = Math.min(1, (t - start) / 900);
            el.textContent = UI.number(Math.round(target * (1 - Math.pow(1 - p, 3))));
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };

    Api.get('/help/public-stats').then(({ data }) => {
        document.querySelectorAll('[data-stat]').forEach((el) => countUp(el, data[el.dataset.stat] || 0));
        countUp(document.getElementById('hero-people'), data.people_helped || 0);
    }).catch(() => document.querySelectorAll('[data-stat]').forEach((el) => (el.textContent = '0')));

    const catBox = document.getElementById('categories');
    Api.get('/help/categories').then(({ data }) => {
        catBox.innerHTML = data.map((c) => `
            <a class="card card-hover category-card reveal" href="ofro-ndihme.php?category=${encodeURIComponent(c.slug)}">
                <div class="cat-icon">${UI.icon(c.icon)}</div>
                <h3>${UI.esc(c.name)}</h3>
                <p>${UI.esc(c.description)}</p>
                <span class="cat-count">${UI.number(c.active_requests)} kërkesa aktive &rarr;</span>
            </a>`).join('');
        UI.reveal(catBox);
    }).catch((e) => (catBox.innerHTML = `<div class="form-alert error" style="grid-column:1/-1">${UI.esc(e.message)}</div>`));

    const latest = document.getElementById('latest-requests');
    Api.get('/help/requests', { per_page: 3 }).then(({ data }) => {
        latest.innerHTML = data.items.length
            ? data.items.map((r) => UI.requestCard(r)).join('')
            : `<div style="grid-column:1/-1">${UI.empty('Nuk ka kërkesa aktive për momentin', 'Kthehuni së shpejti.')}</div>`;
        UI.reveal(latest);
    }).catch((e) => (latest.innerHTML = `<div class="form-alert error" style="grid-column:1/-1">${UI.esc(e.message)}</div>`));
});
