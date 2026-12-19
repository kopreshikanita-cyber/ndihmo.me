<?php
$pageTitle = 'Ballina';
$pageDescription = 'ndihmo.me — platforma e Kryqit të Kuq të Kosovës që lidh drejtpërdrejt personat në nevojë me donatorët dhe vullnetarët.';
$activePage = 'ballina';
$pageScripts = ['home.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="hero-copy">
            <span class="eyebrow">Kryqi i Kuq i Kosovës</span>
            <h1>Solidariteti që arrin <span>te kush ka nevojë</span></h1>
            <p class="lead">ndihmo.me lidh drejtpërdrejt familjet në nevojë me donatorët dhe vullnetarët. Çdo kërkesë verifikohet nga stafi i Kryqit të Kuq, çdo donacion ndiqet deri në dorëzim.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="kerko-ndihme.php">Kërko Ndihmë</a>
                <a class="btn btn-outline btn-lg" href="ofro-ndihme.php">Ofro Ndihmë</a>
            </div>
            <div class="hero-trust">
                <span class="cat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5S3 15 3 8.8A4.8 4.8 0 0 1 12 6a4.8 4.8 0 0 1 9 2.8C21 15 12 20.5 12 20.5Z"/></svg>
                </span>
                <span><strong><span id="hero-people">0</span>+</strong> njerëz të ndihmuar deri më tani në Kosovë</span>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true" style="padding-bottom:44px">
            <div class="hero-card">
                <div class="hc-row">
                    <span class="cat-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>
                    </span>
                    <div>
                        <div class="hc-title">Pako ushqimore për familje me 5 anëtarë</div>
                        <div class="hc-sub">Prishtinë · Verifikuar nga KKK</div>
                    </div>
                </div>
            </div>
            <div class="hero-card">
                <div class="hc-row">
                    <span class="cat-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5S3 15 3 8.8A4.8 4.8 0 0 1 12 6a4.8 4.8 0 0 1 9 2.8C21 15 12 20.5 12 20.5Z"/></svg>
                    </span>
                    <div>
                        <div class="hc-title">Donacion veshjesh dimërore u konfirmua</div>
                        <div class="hc-sub">Në rrugë drejt destinacionit</div>
                    </div>
                </div>
            </div>
            <div class="hero-float">
                <strong><span data-stat="fulfilled_requests">0</span>+</strong>
                <small>kërkesa të përmbushura</small>
            </div>
        </div>
    </div>
</section>

<section class="stats-strip" aria-label="Statistikat e platformës">
    <div class="container">
        <div class="grid grid-4">
            <div class="stat"><strong data-stat="active_requests">0</strong><span>Kërkesa aktive</span></div>
            <div class="stat"><strong data-stat="fulfilled_requests">0</strong><span>Kërkesa të përmbushura</span></div>
            <div class="stat"><strong data-stat="people_helped">0</strong><span>Njerëz të ndihmuar</span></div>
            <div class="stat"><strong data-stat="cities">0</strong><span>Qytete të mbuluara</span></div>
        </div>
    </div>
</section>

<section class="section" id="kategorite">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Kategoritë</span>
            <h2>Si mund të ndihmojmë?</h2>
            <p>Zgjidhni një kategori dhe shihni kërkesat e verifikuara që presin mbështetjen tuaj.</p>
        </div>
        <div class="grid grid-4" id="categories"><div class="loader" style="grid-column:1/-1"></div></div>
    </div>
</section>

<section class="section section-soft" id="kerkesat-e-reja">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Kërkesat më të reja</span>
            <h2>Ndihma që pret sot</h2>
            <p>Vetëm kërkesat e verifikuara dhe të aprovuara nga Kryqi i Kuq i Kosovës shfaqen publikisht.</p>
        </div>
        <div class="grid grid-3" id="latest-requests"><div class="loader" style="grid-column:1/-1"></div></div>
        <div class="text-center mt-4 reveal">
            <a class="btn btn-outline" href="ofro-ndihme.php">Shiko të gjitha kërkesat</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Për kë jemi</span>
            <h2>Një urë mes nevojës dhe solidaritetit</h2>
        </div>
        <div class="audience">
            <div class="card reveal">
                <span class="eyebrow">Për personat në nevojë</span>
                <h3>Kërkoni ndihmën që ju duhet</h3>
                <ul>
                    <li>Regjistrohuni falas dhe plotësoni profilin tuaj</li>
                    <li>Dërgoni dokumentet për verifikim nga stafi i KKK</li>
                    <li>Publikoni kërkesën tuaj në kategorinë përkatëse</li>
                    <li>Ndiqni statusin deri në përmbushje</li>
                </ul>
                <a class="btn btn-primary" href="kerko-ndihme.php">Kërko Ndihmë</a>
            </div>
            <div class="card dark reveal">
                <span class="eyebrow" style="color:#fca5a5">Për donatorët</span>
                <h3>Zgjidhni si doni të ndihmoni</h3>
                <ul>
                    <li>Shihni kërkesat e verifikuara sipas kategorisë</li>
                    <li>Ofroni donacion material ose financiar</li>
                    <li>Ndiqni çdo hap: premtim, konfirmim, dorëzim</li>
                    <li>Transparencë e plotë për çdo kontribut</li>
                </ul>
                <a class="btn btn-white" href="ofro-ndihme.php">Ofro Ndihmë</a>
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="cta-band reveal">
            <div>
                <h2>Bashkohuni me rrjetin e solidaritetit</h2>
                <p>Çdo ndihmë, e vogël apo e madhe, arrin te një familje që ka nevojë. Krijo llogarinë tuaj për më pak se një minutë.</p>
            </div>
            <div class="flex flex-wrap">
                <a class="btn btn-white btn-lg" href="regjistrohu.php">Krijo llogari</a>
                <a class="btn btn-outline btn-lg" href="kontakti.php">Na kontaktoni</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
