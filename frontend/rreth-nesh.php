<?php
$pageTitle = 'Rreth Nesh';
$activePage = 'rreth-nesh';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Ballina</a> / Rreth Nesh</div>
        <h1>Rreth ndihmo.me</h1>
        <p>Një platformë e Kryqit të Kuq të Kosovës që e bën solidaritetin më të shpejtë, më transparent dhe më afër njerëzve.</p>
    </div>
</section>

<section class="section">
    <div class="container about-split">
        <div class="reveal">
            <span class="eyebrow">Misioni ynë</span>
            <h2>Asnjë familje pa ndihmën që i nevojitet</h2>
            <p>Kryqi i Kuq i Kosovës për dekada me radhë ka qenë pranë njerëzve në nevojë – në emergjenca, në dimër, në periudha të vështira ekonomike. ndihmo.me e sjell këtë punë në epokën digjitale: çdo nevojë regjistrohet, verifikohet dhe lidhet me dikë që mund të ndihmojë.</p>
            <p>Platforma u shërben tri grupeve: <strong>personave dhe familjeve në nevojë</strong>, që publikojnë kërkesa me dinjitet; <strong>donatorëve</strong> – qytetarë, biznese dhe organizata – që zgjedhin vetë ku të kontribuojnë; dhe <strong>stafit të Kryqit të Kuq</strong>, që verifikon, koordinon dhe shpërndan ndihmat në terren.</p>
        </div>
        <div class="about-figure reveal">
            <blockquote>“Humaniteti nuk matet me madhësinë e dhuratës, por me shpejtësinë me të cilën ajo arrin te ai që ka nevojë.”</blockquote>
            <cite>— Ekipi i ndihmo.me</cite>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Parimet</span>
            <h2>Vlerat që na udhëheqin</h2>
        </div>
        <div class="grid grid-4">
            <div class="card value-card reveal"><div class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5S3 15 3 8.8A4.8 4.8 0 0 1 12 6a4.8 4.8 0 0 1 9 2.8C21 15 12 20.5 12 20.5Z"/></svg></div><h3>Humaniteti</h3><p>Lehtësimi i vuajtjes njerëzore kudo që ndodh, pa dallim.</p></div>
            <div class="card value-card reveal"><div class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6Z"/><path d="m9 12 2 2 4-4"/></svg></div><h3>Transparenca</h3><p>Donatori e sheh statusin e kontributit të tij deri në dorëzim.</p></div>
            <div class="card value-card reveal"><div class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></div><h3>Privatësia</h3><p>Adresat dhe të dhënat personale nuk publikohen kurrë.</p></div>
            <div class="card value-card reveal"><div class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/></svg></div><h3>Vullnetarizmi</h3><p>Vullnetarët tanë janë zemra e shpërndarjes në çdo komunë.</p></div>
        </div>
    </div>
</section>

<section class="section" id="si-funksionon">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Si funksionon</span>
            <h2>Cikli i plotë i një ndihme</h2>
        </div>
        <div class="grid grid-3 steps">
            <div class="step reveal"><div class="step-num">1</div><h3>Kërkesa</h3><p>Personi regjistrohet, plotëson të dhënat, dërgon dokumentet për verifikim dhe publikon kërkesën në kategorinë përkatëse.</p></div>
            <div class="step reveal"><div class="step-num">2</div><h3>Verifikimi</h3><p>Stafi i KKK shqyrton personin dhe kërkesën. Vetëm kërkesat e aprovuara shfaqen për donatorët.</p></div>
            <div class="step reveal"><div class="step-num">3</div><h3>Donacioni</h3><p>Donatori zgjedh kërkesën dhe ofron artikuj materialë ose mbështetje financiare me referencë pagese.</p></div>
            <div class="step reveal"><div class="step-num">4</div><h3>Konfirmimi</h3><p>KKK e konfirmon donacionin, e pranon në depo ose në llogari dhe e lidh me kërkesën.</p></div>
            <div class="step reveal"><div class="step-num">5</div><h3>Shpërndarja</h3><p>Ekipi i vullnetarëve planifikon dorëzimin dhe e përditëson statusin: e planifikuar, në rrugë, e dorëzuar.</p></div>
            <div class="step reveal"><div class="step-num">6</div><h3>Përmbyllja</h3><p>Kërkesa shënohet e përmbushur dhe donatori njoftohet se ndihma arriti në destinacion.</p></div>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Teknologjia</span>
            <h2>E ndërtuar me arkitekturë mikroservisesh</h2>
            <p>Çdo pjesë e sistemit është shërbim i pavarur me databazën e vet, që komunikon me të tjerët përmes REST API-ve nëpërmjet një API Gateway.</p>
        </div>
        <div class="arch-list">
            <div class="arch-item reveal"><strong>API Gateway</strong><small>Rrugëzimi, verifikimi i token-ave dhe kontrolli i roleve</small></div>
            <div class="arch-item reveal"><strong>Authentication Service</strong><small>Regjistrimi, kyçja, token-at dhe rolet</small></div>
            <div class="arch-item reveal"><strong>User Service</strong><small>Profilet dhe verifikimi i personave</small></div>
            <div class="arch-item reveal"><strong>Help Request Service</strong><small>Kategoritë dhe kërkesat për ndihmë</small></div>
            <div class="arch-item reveal"><strong>Donation Service</strong><small>Donacionet materiale dhe financiare</small></div>
            <div class="arch-item reveal"><strong>Distribution Service</strong><small>Planifikimi dhe përcjellja e shpërndarjes</small></div>
            <div class="arch-item reveal"><strong>Admin Service</strong><small>Paneli, statistikat, raportet dhe auditimi</small></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band reveal">
            <div><h2>Keni pyetje?</h2><p>Ekipi ynë është gati t'ju ndihmojë me çdo paqartësi rreth platformës.</p></div>
            <a class="btn btn-white btn-lg" href="kontakti.php">Na kontaktoni</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
