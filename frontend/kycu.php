<?php
$pageTitle = 'Kyçu';
$activePage = 'kycu';
$hideFooter = true;
$pageScripts = ['login.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <aside class="auth-side">
        <h2>Mirë se u kthyet!</h2>
        <p>Kyçuni për të vazhduar aty ku e latë – kërkesat, donacionet ose panelin e administrimit.</p>
        <ul>
            <li>Shihni statusin e kërkesave tuaja</li>
            <li>Përcillni donacionet deri te dorëzimi</li>
            <li>Të dhënat tuaja mbrohen me enkriptim</li>
        </ul>
    </aside>
    <div class="auth-main">
        <div class="auth-box">
            <div class="card">
                <h1>Kyçu</h1>
                <p class="text-muted">Shënoni email-in dhe fjalëkalimin e llogarisë suaj.</p>
                <form id="login-form" novalidate>
                    <div class="field">
                        <label for="email">Email-i <span class="req">*</span></label>
                        <input class="input" type="email" id="email" name="email" required maxlength="150" autocomplete="email" placeholder="emri@shembull.com">
                    </div>
                    <div class="field">
                        <label for="password">Fjalëkalimi <span class="req">*</span></label>
                        <div class="input-icon">
                            <input class="input" type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                            <button type="button" class="toggle-pass" data-toggle-password>Shfaq</button>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block btn-lg" type="submit">Kyçu</button>
                </form>
                <p class="auth-switch">Nuk keni llogari? <a href="regjistrohu.php">Regjistrohuni këtu</a></p>
            </div>
            <div class="demo-box">
                <strong>Llogari për testim:</strong><br>
                Admin: <code>admin@ndihmo.me</code> / <code>Admin@2026</code><br>
                Person në nevojë: <code>arta.krasniqi@example.com</code> / <code>Test1234</code><br>
                Donator: <code>driton.berisha@example.com</code> / <code>Test1234</code>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
