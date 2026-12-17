<?php
$pageTitle = 'Profili Im';
$activePage = 'profili';
$requireAuth = true;
$pageScripts = ['profile.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Ballina</a> / Profili Im</div>
        <div class="profile-head" id="profile-head">
            <span class="avatar avatar-lg" id="p-avatar">?</span>
            <div><h1 id="p-name">Profili Im</h1><div id="p-meta" class="text-muted"></div></div>
            <div style="margin-left:auto" id="p-action"></div>
        </div>
    </div>
</section>

<section class="page-body">
    <div class="container">
        <div class="tabs" role="tablist" id="tabs"></div>

        <!-- Kërkesat e mia (person në nevojë) -->
        <div class="tab-panel" id="tab-kerkesat" data-role="requester">
            <div class="mini-stats" id="req-stats"></div>
            <div class="item-list" id="my-requests"><div class="loader"></div></div>
        </div>

        <!-- Verifikimi (person në nevojë) -->
        <div class="tab-panel" id="tab-verifikimi" data-role="requester">
            <div class="card" style="max-width:820px">
                <h3>Verifikimi i identitetit</h3>
                <p class="text-muted">Kryqi i Kuq i Kosovës verifikon personat që kërkojnë ndihmë për të garantuar që ndihma arrin te ata që kanë më shumë nevojë. Të dhënat ruhen në mënyrë konfidenciale.</p>
                <div id="verification-status"></div>
                <form id="verification-form" novalidate hidden>
                    <div class="form-grid">
                        <div class="field">
                            <label for="document_type">Lloji i dokumentit <span class="req">*</span></label>
                            <select class="select" id="document_type" name="document_type" required></select>
                        </div>
                        <div class="field">
                            <label for="document_number">Numri i dokumentit <span class="req">*</span></label>
                            <input class="input" id="document_number" name="document_number" required minlength="5" maxlength="30">
                        </div>
                        <div class="field">
                            <label for="v_household">Anëtarë në familje <span class="req">*</span></label>
                            <input class="input" type="number" id="v_household" name="household_size" required min="1" max="30">
                        </div>
                        <div class="field">
                            <label for="monthly_income">Të ardhurat mujore të familjes (€) <span class="req">*</span></label>
                            <input class="input" type="number" id="monthly_income" name="monthly_income" required min="0" max="100000" step="0.01">
                        </div>
                        <div class="field full">
                            <label for="social_status">Statusi social <span class="req">*</span></label>
                            <select class="select" id="social_status" name="social_status" required></select>
                        </div>
                        <div class="field full">
                            <label for="v_notes">Shënime shtesë</label>
                            <textarea class="textarea" id="v_notes" name="notes" maxlength="1000" placeholder="Informata që na ndihmojnë ta kuptojmë situatën tuaj..."></textarea>
                        </div>
                    </div>
                    <button class="btn btn-primary mt-2" type="submit">Dërgo për verifikim</button>
                </form>
            </div>
        </div>

        <!-- Donacionet e mia (donator) -->
        <div class="tab-panel" id="tab-donacionet" data-role="donor">
            <div class="mini-stats" id="don-stats"></div>
            <div class="toolbar">
                <select class="select" id="don-filter" style="max-width:240px"></select>
            </div>
            <div id="my-donations"><div class="loader"></div></div>
        </div>

        <!-- Të dhënat personale -->
        <div class="tab-panel" id="tab-te-dhenat">
            <form id="profile-form" class="card" novalidate style="max-width:820px">
                <h3>Të dhënat personale</h3>
                <div class="form-grid">
                    <div class="field full"><label for="full_name">Emri dhe mbiemri <span class="req">*</span></label>
                        <input class="input" id="full_name" name="full_name" required minlength="3" maxlength="120"></div>
                    <div class="field"><label for="p_email">Email-i</label>
                        <input class="input" id="p_email" disabled></div>
                    <div class="field"><label for="phone">Telefoni <span class="req">*</span></label>
                        <input class="input" type="tel" id="phone" name="phone" required data-phone></div>
                    <div class="field"><label for="city">Qyteti <span class="req">*</span></label>
                        <select class="select" id="city" name="city" required></select></div>
                    <div class="field"><label for="address">Adresa</label>
                        <input class="input" id="address" name="address" maxlength="200"></div>
                    <div class="field"><label for="personal_number">Numri personal</label>
                        <input class="input" id="personal_number" name="personal_number" maxlength="20"></div>
                    <div class="field"><label for="birth_date">Data e lindjes</label>
                        <input class="input" type="date" id="birth_date" name="birth_date"></div>
                    <div class="field"><label for="household_size">Anëtarë në familje</label>
                        <input class="input" type="number" id="household_size" name="household_size" min="1" max="30"></div>
                    <div class="field full"><label for="bio">Rreth meje</label>
                        <textarea class="textarea" id="bio" name="bio" maxlength="500" style="min-height:90px"></textarea></div>
                </div>
                <button class="btn btn-primary mt-2" type="submit">Ruaj ndryshimet</button>
            </form>
        </div>

        <!-- Siguria -->
        <div class="tab-panel" id="tab-siguria">
            <form id="password-form" class="card" novalidate style="max-width:560px">
                <h3>Ndrysho fjalëkalimin</h3>
                <div class="field"><label for="current_password">Fjalëkalimi aktual <span class="req">*</span></label>
                    <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
                <div class="field"><label for="new_password">Fjalëkalimi i ri <span class="req">*</span></label>
                    <input class="input" type="password" id="new_password" name="new_password" required minlength="8" maxlength="72" data-password autocomplete="new-password">
                    <span class="hint">Së paku 8 karaktere, me shkronja dhe numra.</span></div>
                <div class="field"><label for="confirm_new">Përsërit fjalëkalimin e ri <span class="req">*</span></label>
                    <input class="input" type="password" id="confirm_new" required data-match="#new_password" autocomplete="new-password"></div>
                <button class="btn btn-primary" type="submit">Ndrysho fjalëkalimin</button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
