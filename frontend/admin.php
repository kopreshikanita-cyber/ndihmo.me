<?php
$pageTitle = 'Paneli i Administratorit';
$activePage = 'admin';
$requireAuth = true;
$roles = ['admin'];
$hideFooter = true;
$pageScripts = ['admin.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="admin-shell">
    <aside class="admin-side" aria-label="Menyja e administrimit">
        <div class="side-title">Përmbledhja</div>
        <button class="side-link" data-section="dashboard"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>Paneli kryesor</button>
        <button class="side-link" data-section="reports"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18"/><path d="M7 15v2M11 11v6M15 7v10M19 12v5"/></svg>Statistikat dhe raportet</button>
        <div class="side-title">Menaxhimi</div>
        <button class="side-link" data-section="requests"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>Kërkesat<span class="count" data-count="requests" hidden></span></button>
        <button class="side-link" data-section="verifications"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6Z"/><path d="m9 12 2 2 4-4"/></svg>Verifikimet<span class="count" data-count="verifications" hidden></span></button>
        <button class="side-link" data-section="donations"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13"/></svg>Donacionet<span class="count" data-count="donations" hidden></span></button>
        <button class="side-link" data-section="distributions"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 5h12v11H2zM14 9h4l4 4v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>Shpërndarja</button>
        <button class="side-link" data-section="users"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/></svg>Përdoruesit</button>
        <div class="side-title">Sistemi</div>
        <button class="side-link" data-section="messages"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>Mesazhet<span class="count" data-count="messages" hidden></span></button>
        <button class="side-link" data-section="audit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>Regjistri i veprimeve</button>
        <button class="side-link" data-section="services"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/></svg>Mikroserviset</button>
    </aside>
    <div class="admin-main">
        <div class="admin-mobile-nav">
            <label class="sr-only" for="mobile-section">Seksioni</label>
            <select class="select" id="mobile-section">
                <option value="dashboard">Paneli kryesor</option>
                <option value="reports">Statistikat dhe raportet</option>
                <option value="requests">Kërkesat</option>
                <option value="verifications">Verifikimet</option>
                <option value="donations">Donacionet</option>
                <option value="distributions">Shpërndarja</option>
                <option value="users">Përdoruesit</option>
                <option value="messages">Mesazhet</option>
                <option value="audit">Regjistri i veprimeve</option>
                <option value="services">Mikroserviset</option>
            </select>
        </div>
        <div id="admin-content"><div class="loader"></div></div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
