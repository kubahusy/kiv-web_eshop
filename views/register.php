<div class="container my-5" style="max-width: 550px;">
    <div class="card shadow-sm p-4">
        <!-- Hlavička formuláře -->
        <h1 class="h3 mb-4 text-center">Registrace nového účtu</h1>

        <!-- Chybová hláška validace -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Registrační formulář -->
        <form method="POST" action="index.php?page=register">
            <div class="mb-3">
                <label for="uzivatelske_jmeno" class="form-label fw-bold">Uživatelské jméno *</label>
                <input type="text" class="form-control" id="uzivatelske_jmeno" name="uzivatelske_jmeno" 
                       value="<?= htmlspecialchars($old['uzivatelske_jmeno'] ?? '') ?>" required>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label for="jmeno" class="form-label fw-bold">Jméno *</label>
                    <input type="text" class="form-control" id="jmeno" name="jmeno" 
                           value="<?= htmlspecialchars($old['jmeno'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="prijmeni" class="form-label fw-bold">Příjmení *</label>
                    <input type="text" class="form-control" id="prijmeni" name="prijmeni" 
                           value="<?= htmlspecialchars($old['prijmeni'] ?? '') ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-bold">E-mail *</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
            </div>

            <!-- Volitelná doručovací adresa -->
            <div class="mb-3">
                <label class="form-label fw-bold">Doručovací adresa <span class="text-muted fw-normal">(volitelné)</span></label>
                <div class="row g-2 mb-2">
                    <div class="col-12 col-sm-8">
                        <input type="text" class="form-control" name="ulice" placeholder="Ulice" 
                               value="<?= htmlspecialchars($old['ulice'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-sm-4">
                        <input type="text" class="form-control" name="cp" placeholder="Č.p. / orient." 
                               value="<?= htmlspecialchars($old['cp'] ?? '') ?>">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-12 col-sm-8">
                        <input type="text" class="form-control" name="mesto" placeholder="Město / obec" 
                               value="<?= htmlspecialchars($old['mesto'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-sm-4">
                        <input type="text" class="form-control" name="psc" placeholder="PSČ (např. 301 00)" 
                               maxlength="6" value="<?= htmlspecialchars($old['psc'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-4">
                <div class="col-md-6">
                    <label for="heslo" class="form-label fw-bold">Heslo (min. 6 znaků) *</label>
                    <input type="password" class="form-control" id="heslo" name="heslo" required>
                </div>
                <div class="col-md-6">
                    <label for="heslo_potvrzeni" class="form-label fw-bold">Potvrzení hesla *</label>
                    <input type="password" class="form-control" id="heslo_potvrzeni" name="heslo_potvrzeni" required>
                </div>
            </div>

            <!-- Žádost o roli dodavatele -->
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="zadost_dodavatel" name="zadost_dodavatel" value="1"
                    <?= !empty($old['zadost_dodavatel']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="zadost_dodavatel">
                    Chci se registrovat jako <strong>dodavatel</strong>
                    <span class="d-block text-muted small">(dodavatelský účet bude vytvořen po schválení administrátorem)</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100">Vytvořit účet</button>
        </form>

        <hr class="my-4">
        <p class="text-center text-muted small mb-0">
            Už máte účet? <a href="index.php?page=login">Přihlaste se</a>
        </p>
    </div>
</div>