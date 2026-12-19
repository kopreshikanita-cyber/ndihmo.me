<?php
$pageTitle = 'Ballina';
$activePage = 'ballina';
$pageScripts = ['home.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container">
        <div>
            <span class="eyebrow">Kryqi i Kuq i Kosovës</span>
            <h1>Ndihma e duhur, <span>te njerëzit e duhur.</span></h1>
            <p class="lead">ndihmo.me lidh drejtpërdrejt familjet në nevojë me qytetarët, bizneset dhe organizatat që duan të kontribuojnë – në mënyrë të sigurt, transparente dhe të koordinuar nga Kryqi i Kuq i Kosovës.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="kerko-ndihme.php">Kërko Ndihmë</a>
                <a class="btn btn-outline btn-lg" href="ofro-ndihme.php">Ofro Ndihmë</a>
            </div>
            <div class="hero-trust">
                <span class="cat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6Z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <span>Çdo kërkesë <strong>verifikohet</strong> nga stafi i Kryqit të Kuq para publikimit.</span>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="hero-card">
                <div class="hc-row">
                    <span class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11h18M5 11a7 7 0 0 0 14 0M12 4v3M8 5l1 2M16 5l-1 2"/><path d="M6 21h12"/></svg></span>
                    <div><div class="hc-title">Pako ushqimore për familje</div><div class="hc-sub">Prishtinë · 5 anëtarë</div></div>
                </div>
                <div class="progress-steps"><span class="done"></span><span class="done"></span><span class="done"></span><span></span></div>
                <div class="hc-sub">Në realizim · 2 donatorë</div>
            </div>
            <div class="hero-card">
                <div class="hc-row">
                    <span class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3 4 5 2 10l4 1v10h12V11l4-1-2-5-4-2a4 4 0 0 1-8 0Z"/></svg></span>
                    <div><div class="hc-title">Veshje dimërore për fëmijë</div><div class="hc-sub">Prizren · E dorëzuar</div></div>
                </div>
                <div class="progress-steps"><span class="done"></span><span class="done"></span><span class="done"></span><span class="done"></span></div>
                <div class="hc-sub">Faleminderit donatorëve!</div>
            </div>
            <div class="hero-float"><strong id="hero-people">—</strong><small>persona të ndihmuar</small></div>
        </div>
    </div>
</section>

<section class="stats-strip">
    <div class="container">
        <div class="grid grid-4">
            <div class="stat"><strong data-stat="active">—</strong><span>Kërkesa aktive</span></div>
            <div class="stat"><strong data-stat="fulfilled">—</strong><span>Kërkesa të përmbushura</span></div>
            <div class="stat"><strong data-stat="people_helped">—</strong><span>Persona të ndihmuar</span></div>
            <div class="stat"><strong data-stat="cities">—</strong><span>Qytete të përfshira</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Kategoritë e ndihmës</span>
            <h2>Si mund të ndihmoni sot?</h2>
            <p>Kërkesat organizohen në katër kategori, që donatorët ta gjejnë shpejt nevojën ku mund të kontribuojnë më së shumti.</p>
        </div>
        <div class="grid grid-4" id="categories">
            <div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>
        </div>
    </div>
</section>

<section class="section section-soft" id="si-funksionon">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Si funksionon</span>
            <h2>Katër hapa nga nevoja te ndihma</h2>
            <p>Procesi është i thjeshtë për të gjithë dhe çdo hap përcillet në kohë reale.</p>
        </div>
        <div class="grid grid-4 steps">
            <div class="step reveal"><div class="step-num">1</div><h3>Regjistrohu</h3><p>Krijo llogari si person që kërkon ndihmë ose si donator në më pak se një minutë.</p></div>
            <div class="step reveal"><div class="step-num">2</div><h3>Publiko ose zgjidh</h3><p>Personat në nevojë përshkruajnë nevojën; donatorët filtrojnë kërkesat sipas kategorisë.</p></div>
            <div class="step reveal"><div class="step-num">3</div><h3>Verifikim nga KKK</h3><p>Stafi i Kryqit të Kuq verifikon personat dhe aprovon kërkesat para publikimit.</p></div>
            <div class="step reveal"><div class="step-num">4</div><h3>Shpërndarja</h3><p>Vullnetarët tanë e dorëzojnë ndihmën dhe të dyja palët e shohin statusin deri në fund.</p></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Kërkesat e fundit</span>
            <h2>Njerëz që kanë nevojë për ju tani</h2>
        </div>
        <div class="grid grid-3" id="latest-requests">
            <div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>
        </div>
        <div class="text-center mt-4"><a class="btn btn-outline" href="ofro-ndihme.php">Shiko të gjitha kërkesat</a></div>
    </div>
</section>

<section class="section section-soft">
    <div class="container audience">
        <div class="card reveal">
            <span class="eyebrow">Për personat në nevojë</span>
            <h3>Kërkoni ndihmë me dinjitet</h3>
            <ul>
                <li>Publikoni kërkesën dhe përshkruani nevojën tuaj</li>
                <li>Të dhënat tuaja private nuk shfaqen publikisht</li>
                <li>Shihni statusin e kërkesës dhe të shpërndarjes</li>
            </ul>
            <a class="btn btn-primary" href="kerko-ndihme.php">Kërko Ndihmë</a>
        </div>
        <div class="card dark reveal">
            <span class="eyebrow">Për donatorët</span>
            <h3>Ndihmoni aty ku ka më shumë nevojë</h3>
            <ul>
                <li>Filtroni kërkesat e verifikuara sipas kategorisë dhe qytetit</li>
                <li>Dhuroni artikuj materialë ose mbështetje financiare</li>
                <li>Përcillni kontributin tuaj deri te dorëzimi</li>
            </ul>
            <a class="btn btn-white" href="ofro-ndihme.php">Ofro Ndihmë</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band reveal">
            <div>
                <h2>Bashkohuni me komunitetin e solidaritetit</h2>
                <p>Çdo kontribut, sado i vogël, ndryshon jetën e një familjeje. Krijoni llogarinë tuaj sot.</p>
            </div>
            <div class="flex flex-wrap">
                <a class="btn btn-white btn-lg" href="regjistrohu.php">Regjistrohu falas</a>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
