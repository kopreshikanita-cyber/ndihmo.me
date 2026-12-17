<?php

$pageScripts = $pageScripts ?? [];
$hideFooter = $hideFooter ?? false;
?>
</main>
<?php if (!$hideFooter): ?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="index.php"><img src="<?= asset('img/logo.svg') ?>" alt="" width="38" height="38"><span class="brand-name">ndihmo<span>.me</span></span></a>
                <p>Platforma për ndihmë dhe solidaritet e Kryqit të Kuq të Kosovës. Lidhim drejtpërdrejt ata që kanë nevojë me ata që duan të ndihmojnë.</p>
            </div>
            <div>
                <h4>Platforma</h4>
                <ul>
                    <li><a href="kerko-ndihme.php">Kërko ndihmë</a></li>
                    <li><a href="ofro-ndihme.php">Ofro ndihmë</a></li>
                    <li><a href="regjistrohu.php">Krijo llogari</a></li>
                    <li><a href="kycu.php">Kyçu</a></li>
                </ul>
            </div>
            <div>
                <h4>Informata</h4>
                <ul>
                    <li><a href="rreth-nesh.php">Rreth nesh</a></li>
                    <li><a href="rreth-nesh.php#si-funksionon">Si funksionon</a></li>
                    <li><a href="kontakti.php">Kontakti</a></li>
                    <li><a href="profili.php">Profili im</a></li>
                </ul>
            </div>
            <div>
                <h4>Na kontaktoni</h4>
                <ul>
                    <li>Rr. Ilaz Agushi, Prishtinë</li>
                    <li><a href="mailto:info@ndihmo.me">info@ndihmo.me</a></li>
                    <li><a href="tel:+38338000000">+383 38 000 000</a></li>
                    <li>E hënë – E premte, 08:00 – 16:00</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> ndihmo.me – Kryqi i Kuq i Kosovës. Të gjitha të drejtat e rezervuara.</span>
            <span>Humanitet · Paanshmëri · Vullnetarizëm</span>
        </div>
    </div>
</footer>
<?php endif; ?>
<script src="<?= asset('js/config.js') ?>"></script>
<script src="<?= asset('js/api.js') ?>"></script>
<script src="<?= asset('js/ui.js') ?>"></script>
<script src="<?= asset('js/validation.js') ?>"></script>
<script src="<?= asset('js/cities.js') ?>"></script>
<script src="<?= asset('js/auth.js') ?>"></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= asset('js/pages/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
