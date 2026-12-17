<?php
$pageTitle = 'Ofro Ndihmë';
$activePage = 'ofro-ndihme';
$pageScripts = ['offer-help.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Ballina</a> / Ofro Ndihmë</div>
        <h1>Ofro Ndihmë</h1>
        <p>Këto janë kërkesat aktive të verifikuara nga Kryqi i Kuq i Kosovës. Zgjidhni një kërkesë, shihni detajet dhe ofroni donacion material ose financiar.</p>
    </div>
</section>

<section class="page-body">
    <div class="container">
        <div class="chips" id="category-chips" role="group" aria-label="Filtro sipas kategorisë"></div>
        <form class="filters" id="filters" onsubmit="return false">
            <label class="sr-only" for="q">Kërko</label>
            <input class="input search" type="search" id="q" name="q" placeholder="Kërko sipas titullit ose përshkrimit..." maxlength="100">
            <label class="sr-only" for="f-city">Qyteti</label>
            <select class="select" id="f-city" name="city"></select>
            <label class="sr-only" for="f-urgency">Urgjenca</label>
            <select class="select" id="f-urgency" name="urgency">
                <option value="">Çdo urgjencë</option>
                <option value="high">Urgjencë e lartë</option>
                <option value="medium">Urgjencë mesatare</option>
                <option value="low">Urgjencë e ulët</option>
            </select>
            <label class="sr-only" for="f-sort">Renditja</label>
            <select class="select" id="f-sort" name="sort">
                <option value="">Më të rejat</option>
                <option value="urgent">Më urgjentet</option>
            </select>
        </form>
        <div class="results-info" id="results-info"></div>
        <div class="grid grid-3" id="request-list"><div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div></div>
        <div class="pagination" id="pagination"></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
