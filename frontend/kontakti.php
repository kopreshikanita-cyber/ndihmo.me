<?php
$pageTitle = 'Kontakti';
$activePage = 'kontakti';
$pageScripts = ['contact.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Ballina</a> / Kontakti</div>
        <h1>Na kontaktoni</h1>
        <p>Keni pyetje rreth platformës, dëshironi të bëheni vullnetar apo partner? Na shkruani dhe ekipi ynë do t'ju përgjigjet sa më shpejt.</p>
    </div>
</section>
<section class="page-body">
    <div class="container contact-grid">
        <div class="contact-info">
            <div class="card">
                <div class="contact-item mb-3"><span class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>
                    <div><strong>Selia qendrore</strong><span>Rr. Ilaz Agushi, 10000 Prishtinë, Kosovë</span></div></div>
                <div class="contact-item mb-3"><span class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2Z"/></svg></span>
                    <div><strong>Telefoni</strong><span><a href="tel:+38338000000">+383 38 000 000</a></span></div></div>
                <div class="contact-item mb-3"><span class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                    <div><strong>Email</strong><span><a href="mailto:info@ndihmo.me">info@ndihmo.me</a></span></div></div>
                <div class="contact-item"><span class="cat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <div><strong>Orari</strong><span>E hënë – E premte, 08:00 – 16:00</span></div></div>
            </div>
            <div class="emergency">
                <small>Në rast emergjence</small>
                <strong>112</strong>
                <span>Për situata që rrezikojnë jetën, kontaktoni menjëherë shërbimet emergjente.</span>
            </div>
        </div>
        <form id="contact-form" class="card" novalidate>
            <h3>Dërgoni një mesazh</h3>
            <div class="form-grid">
                <div class="field"><label for="name">Emri dhe mbiemri <span class="req">*</span></label>
                    <input class="input" id="name" name="name" required minlength="3" maxlength="120" autocomplete="name"></div>
                <div class="field"><label for="email">Email-i <span class="req">*</span></label>
                    <input class="input" type="email" id="email" name="email" required maxlength="150" autocomplete="email"></div>
                <div class="field"><label for="phone">Telefoni</label>
                    <input class="input" type="tel" id="phone" name="phone" data-phone autocomplete="tel"></div>
                <div class="field"><label for="subject">Tema <span class="req">*</span></label>
                    <select class="select" id="subject" name="subject" required>
                        <option value="">Zgjidhni temën</option>
                        <option>Pyetje e përgjithshme</option>
                        <option>Ndihmë me llogarinë</option>
                        <option>Dua të bëhem vullnetar</option>
                        <option>Partneritet / donacion korporativ</option>
                        <option>Ankesë ose sugjerim</option>
                    </select></div>
                <div class="field full"><label for="message">Mesazhi <span class="req">*</span></label>
                    <textarea class="textarea" id="message" name="message" required minlength="10" maxlength="3000"></textarea></div>
                <div class="sr-only" aria-hidden="true"><label for="website">Mos e plotësoni</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
            </div>
            <button class="btn btn-primary mt-2" type="submit">Dërgo mesazhin</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
