<div class="container my-4" style="max-width: 600px;">
    <!-- Hlavička stránky -->
    <h1 class="h2 mb-4">Můj profil</h1>

    <!-- Notifikační hlášky -->
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Karta uživatelského profilu -->
    <div class="card shadow-sm p-4">
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                <span class="text-muted small">Uživatelské jméno:</span>
                <div class="fw-bold fs-5"><?= htmlspecialchars($user['uzivatelske_jmeno']) ?></div>
            </div>
            <span class="badge bg-secondary"><?= htmlspecialchars($user['role_nazev']) ?></span>
        </div>

        <hr>

        <!-- Formulář pro úpravu osobních údajů a adresy -->
        <form method="POST" action="index.php?page=profil">
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label for="jmeno" class="form-label fw-bold">Jméno *</label>
                    <input type="text" class="form-control" id="jmeno" name="jmeno" 
                           value="<?= htmlspecialchars($user['jmeno']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="prijmeni" class="form-label fw-bold">Příjmení *</label>
                    <input type="text" class="form-control" id="prijmeni" name="prijmeni" 
                           value="<?= htmlspecialchars($user['prijmeni']) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-bold">E-mail *</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Výchozí doručovací adresa</label>
                <div class="row g-2 mb-2">
                    <div class="col-12 col-sm-8">
                        <input type="text" class="form-control" name="ulice" placeholder="Ulice"
                               value="<?= htmlspecialchars($adresaParts['ulice'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-sm-4">
                        <input type="text" class="form-control" name="cp" placeholder="Č.p. / orient."
                               value="<?= htmlspecialchars($adresaParts['cp'] ?? '') ?>">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-12 col-sm-8">
                        <input type="text" class="form-control" name="mesto" placeholder="Město / obec"
                               value="<?= htmlspecialchars($adresaParts['mesto'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-sm-4">
                        <input type="text" class="form-control" name="psc" placeholder="PSČ (např. 301 00)"
                               maxlength="6" value="<?= htmlspecialchars($adresaParts['psc'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Uložit změny</button>

                <?php if ((int)($user['id_role'] ?? 2) !== 5): ?>
                    <button type="submit" form="delete-account-form" class="btn btn-danger"
                            onclick="return confirm('Opravdu chcete trvale smazat svůj účet? Tuto akci nelze vrátit zpět.');">
                        Smazat účet
                    </button>
                <?php endif; ?>
            </div>
        </form>

        <!-- Skrytý formulář pro trvalé smazání účtu -->
        <?php if ((int)($user['id_role'] ?? 2) !== 5): ?>
            <form id="delete-account-form" method="POST" action="index.php?page=smazat_ucet" class="d-none"></form>
        <?php endif; ?>
    </div>
</div>