<?php
$pageTitle = 'Kërko Ndihmë';
$activePage = 'kerko-ndihme';
$pageScripts = ['request-help.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Ballina</a> / Kërko Ndihmë</div>
        <h1 id="form-title">Kërko Ndihmë</h1>
        <p>Përshkruani nevojën tuaj. Kërkesa shqyrtohet nga stafi i Kryqit të Kuq të Kosovës dhe, pas aprovimit, shfaqet për donatorët. Adresa dhe telefoni juaj nuk publikohen.</p>
    </div>
</section>

<section class="page-body">
    <div class="container">
        <div id="gate" class="card gate" hidden></div>

        <div id="form-wrap" hidden>
            <div id="verification-banner"></div>
            <form id="request-form" class="card" novalidate style="max-width:860px;margin:0 auto">
                <h3>1. Kategoria e ndihmës</h3>
                <div class="field">
                    <div class="choice-grid" id="category-choices"><div class="loader"></div></div>
                </div>

                <h3 class="mt-3">2. Përshkrimi i nevojës</h3>
                <div class="form-grid">
                    <div class="field full">
                        <label for="title">Titulli i kërkesës <span class="req">*</span></label>
                        <input class="input" id="title" name="title" required minlength="5" maxlength="150" placeholder="p.sh. Pako ushqimore për familje me 4 anëtarë">
                    </div>
                    <div class="field full">
                        <label for="description">Përshkrimi në detaje <span class="req">*</span></label>
                        <textarea class="textarea" id="description" name="description" required minlength="20" maxlength="3000" placeholder="Shpjegoni situatën tuaj dhe çfarë saktësisht ju nevojitet..."></textarea>
                        <span class="hint"><span id="desc-count">0</span>/3000 karaktere</span>
                    </div>
                    <div class="field" id="quantity-field">
                        <label for="quantity">Sasia / madhësia</label>
                        <input class="input" id="quantity" name="quantity" maxlength="150" placeholder="p.sh. 2 pako, këpucë nr. 35">
                    </div>
                    <div class="field" id="amount-field" hidden>
                        <label for="amount_needed">Shuma e nevojshme (€) <span class="req">*</span></label>
                        <input class="input" type="number" id="amount_needed" name="amount_needed" min="1" max="50000" step="0.01" placeholder="p.sh. 150">
                    </div>
                    <div class="field">
                        <label for="urgency">Urgjenca <span class="req">*</span></label>
                        <select class="select" id="urgency" name="urgency" required>
                            <option value="">Zgjidhni urgjencën</option>
                            <option value="high">E lartë – nevojë e menjëhershme</option>
                            <option value="medium">Mesatare – brenda disa javëve</option>
                            <option value="low">E ulët – mund të presë</option>
                        </select>
                    </div>
                </div>

                <h3 class="mt-3">3. Të dhënat për dorëzim</h3>
                <div class="form-grid">
                    <div class="field">
                        <label for="city">Qyteti <span class="req">*</span></label>
                        <select class="select" id="city" name="city" required></select>
                    </div>
                    <div class="field">
                        <label for="household_size">Anëtarë në familje <span class="req">*</span></label>
                        <input class="input" type="number" id="household_size" name="household_size" required min="1" max="30" value="1">
                    </div>
                    <div class="field">
                        <label for="address">Adresa <span class="req">*</span></label>
                        <input class="input" id="address" name="address" required minlength="3" maxlength="200" placeholder="Rruga, numri, lagjja">
                        <span class="hint">E dukshme vetëm për stafin e Kryqit të Kuq.</span>
                    </div>
                    <div class="field">
                        <label for="contact_phone">Telefoni për kontakt <span class="req">*</span></label>
                        <input class="input" type="tel" id="contact_phone" name="contact_phone" required data-phone placeholder="+383 44 123 456">
                    </div>
                    <div class="field full">
                        <label class="checkbox"><input type="checkbox" name="confirm" required> <span>Konfirmoj se të dhënat janë të sakta dhe pajtohem që Kryqi i Kuq t'i verifikojë ato.</span></label>
                    </div>
                </div>
                <div class="flex mt-3" style="justify-content:flex-end">
                    <a class="btn btn-light" href="profili.php#kerkesat">Anulo</a>
                    <button class="btn btn-primary btn-lg" type="submit" id="submit-btn">Publiko kërkesën</button>
                </div>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
