<?php
$pageTitle = 'Detajet e kërkesës';
$activePage = 'ofro-ndihme';
$pageScripts = ['request-detail.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Ballina</a> / <a href="ofro-ndihme.php">Ofro Ndihmë</a> / Detajet</div>
        <div id="detail-head"><h1>Duke u ngarkuar...</h1></div>
    </div>
</section>
<section class="page-body">
    <div class="container">
        <div class="detail-grid" id="detail">
            <div class="loader"></div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
