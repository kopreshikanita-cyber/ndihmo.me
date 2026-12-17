<?php
$pageTitle = 'Regjistrohu';
$activePage = 'regjistrohu';
$hideFooter = true;
$pageScripts = ['register.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <aside class="auth-side">
        <h2>Bëhuni pjesë e ndihmo.me</h2>
        <p>Një llogari, dy mënyra për të qenë pjesë e solidaritetit.</p>
        <ul>
            <li>Personat në nevojë publikojnë kërkesa të verifikuara</li>
            <li>Donatorët zgjedhin ku dhe si të ndihmojnë</li>
            <li>Kryqi i Kuq koordinon dhe shpërndan ndihmën</li>
        </ul>
    </aside>
    <div class="auth-main">
        <div class="auth-box" style="max-width:560px">
            <div class="card">
                <h1>Krijo llogari</h1>
                <p class="text-muted">Plotësoni të dhënat më poshtë. Fushat me <span style="color:var(--primary)">*</span> janë të detyrueshme.</p>
                <form id="register-form" novalidate>
                    <div class="field">
                        <span class="label">Unë dua të... <span class="req">*</span></span>
                        <div class="choice-grid">
                            <label class="choice">
                                <input type="radio" name="role" value="requester" required>
                                <span class="choice-box"><strong>Kërkoj ndihmë</strong><small>Për veten ose familjen time</small></span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="role" value="donor">
                                <span class="choice-box"><strong>Ofroj ndihmë</strong><small>Si individ, biznes ose organizatë</small></span>
                            </label>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="full_name">Emri dhe mbiemri <span class="req">*</span></label>
                            <input class="input" id="full_name" name="full_name" required minlength="3" maxlength="120" autocomplete="name" placeholder="p.sh. Arta Krasniqi">
                        </div>
                        <div class="field">
                            <label for="email">Email-i <span class="req">*</span></label>
                            <input class="input" type="email" id="email" name="email" required maxlength="150" autocomplete="email" placeholder="emri@shembull.com">
                        </div>
                        <div class="field">
                            <label for="phone">Telefoni <span class="req">*</span></label>
                            <input class="input" type="tel" id="phone" name="phone" required data-phone autocomplete="tel" placeholder="+383 44 123 456">
                        </div>
                        <div class="field full">
                            <label for="city">Qyteti <span class="req">*</span></label>
                            <select class="select" id="city" name="city" required></select>
                        </div>
                        <div class="field">
                            <label for="password">Fjalëkalimi <span class="req">*</span></label>
                            <div class="input-icon">
                                <input class="input" type="password" id="password" name="password" required minlength="8" maxlength="72" data-password autocomplete="new-password" placeholder="Min. 8 karaktere">
                                <button type="button" class="toggle-pass" data-toggle-password>Shfaq</button>
                            </div>
                            <span class="hint">Së paku 8 karaktere, me shkronja dhe numra.</span>
                        </div>
                        <div class="field">
                            <label for="password_confirm">Përsërit fjalëkalimin <span class="req">*</span></label>
                            <input class="input" type="password" id="password_confirm" name="password_confirm" required data-match="#password" autocomplete="new-password" placeholder="••••••••">
                        </div>
                        <div class="field full">
                            <label class="checkbox"><input type="checkbox" name="terms" required> <span>Pajtohem që të dhënat e mia të përpunohen nga Kryqi i Kuq i Kosovës vetëm për qëllime të ndihmës humanitare.</span></label>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block btn-lg mt-2" type="submit">Krijo llogarinë</button>
                </form>
                <p class="auth-switch">Keni llogari? <a href="kycu.php">Kyçuni</a></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
