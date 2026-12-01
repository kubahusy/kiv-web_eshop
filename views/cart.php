<div class="container my-4">
    <!-- Hlavička stránky -->
    <h1 class="h2 mb-4">Nákupní košík</h1>

    <!-- Notifikační hlášky -->
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['flash_success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zavřít"></button>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['flash_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zavřít"></button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (empty($polozky)): ?>
        <!-- Stav prázdného košíku -->
        <div class="card shadow-sm p-5 text-center">
            <h2 class="h4 text-muted mb-3">Váš košík je zatím prázdný</h2>
            <div>
                <a href="index.php?page=produkty" class="btn btn-primary">Přejít do katalogu obuvi</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Levý sloupec: Položky v košíku -->
            <div class="col-12 col-lg-8">
                <div class="card shadow-sm p-2 p-md-3">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 mobile-cards-table">
                            <thead>
                                <tr>
                                    <th>Produkt</th>
                                    <th style="width: 110px;">Velikost</th>
                                    <th style="width: 100px;">Počet</th>
                                    <th class="text-end">Cena</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($polozky as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if ($item['img']): ?>
                                                    <img src="uploads/<?= htmlspecialchars($item['img']) ?>" alt="" style="width: 60px; height: 60px; object-fit: cover;" class="rounded flex-shrink-0">
                                                <?php endif; ?>
                                                <div>
                                                    <a href="index.php?page=produkt&id=<?= $item['id_produktu'] ?>" class="fw-bold text-decoration-none text-dark">
                                                        <?= htmlspecialchars($item['nazev']) ?>
                                                    </a>
                                                    <div class="text-muted small"><?= number_format($item['cena_za_kus'], 0, ',', ' ') ?> Kč / pár</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Velikost (EU)">
                                            <form method="POST" action="index.php?page=kosik&action=upravit" class="d-inline-block">
                                                <input type="hidden" name="key" value="<?= htmlspecialchars($item['key']) ?>">
                                                <input type="hidden" name="pocet" value="<?= $item['pocet'] ?>">
                                                <select name="velikost" class="form-select form-select-sm" style="min-width: 85px;" onchange="this.form.submit()">
                                                    <?php foreach ($item['dostupneVelikosti'] as $vel): ?>
                                                        <option value="<?= $vel ?>" <?= (float)$vel === (float)$item['velikost'] ? 'selected' : '' ?>>
                                                            <?= $vel ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </td>
                                        <td data-label="Počet párů">
                                            <form method="POST" action="index.php?page=kosik&action=upravit" class="d-inline-block">
                                                <input type="hidden" name="key" value="<?= htmlspecialchars($item['key']) ?>">
                                                <input type="hidden" name="velikost" value="<?= $item['velikost'] ?>">
                                                <input type="number" name="pocet" class="form-control form-control-sm" style="width: 85px;"
                                                       value="<?= $item['pocet'] ?>" min="1" max="<?= $item['skladem'] ?>" 
                                                       onchange="this.form.submit()">
                                            </form>
                                        </td>
                                        <td data-label="Mezisoučet" class="text-end fw-bold">
                                            <?= number_format($item['mezisoucet'], 0, ',', ' ') ?> Kč
                                        </td>
                                        <td class="text-end">
                                            <a href="index.php?page=kosik&action=smazat&key=<?= urlencode($item['key']) ?>" class="btn btn-sm btn-outline-danger" title="Odebrat">
                                                <span class="d-md-none">Odebrat z košíku</span>
                                                <span class="d-none d-md-inline">&times;</span>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pravý sloupec: Souhrn a doručovací údaje -->
            <div class="col-12 col-lg-4">
                <div class="card shadow-sm p-4">
                    <h2 class="h5 mb-3">Doručovací údaje</h2>

                    <?php if (empty($_SESSION['user'])): ?>
                        <div class="alert alert-light border small mb-3">
                            Nakupujete jako <strong>host</strong>. Máte už účet? <a href="index.php?page=login">Přihlaste se</a> pro uložení objednávky do historie.
                        </div>
                    <?php endif; ?>

                    <?php $user = $_SESSION['user'] ?? []; ?>

                    <form method="POST" action="index.php?page=kosik&action=odeslat">
                        <div class="mb-2">
                            <label for="jmeno" class="form-label small fw-bold">Jméno *</label>
                            <input type="text" class="form-control" id="jmeno" name="jmeno" 
                                   value="<?= htmlspecialchars($user['jmeno'] ?? '') ?>" required>
                        </div>
                        <div class="mb-2">
                            <label for="prijmeni" class="form-label small fw-bold">Příjmení *</label>
                            <input type="text" class="form-control" id="prijmeni" name="prijmeni" 
                                   value="<?= htmlspecialchars($user['prijmeni'] ?? '') ?>" required>
                        </div>
                        <div class="mb-2">
                            <label for="email" class="form-label small fw-bold">E-mail *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Adresa doručení *</label>
                            <div class="row g-2 mb-2">
                                <div class="col-12 col-sm-8">
                                    <input type="text" class="form-control" name="ulice" placeholder="Ulice" 
                                           value="<?= htmlspecialchars($adresaParts['ulice'] ?? '') ?>" required>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <input type="text" class="form-control" name="cp" placeholder="Č.p." 
                                           value="<?= htmlspecialchars($adresaParts['cp'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-12 col-sm-7">
                                    <input type="text" class="form-control" name="mesto" placeholder="Město" 
                                           value="<?= htmlspecialchars($adresaParts['mesto'] ?? '') ?>" required>
                                </div>
                                <div class="col-12 col-sm-5">
                                    <input type="text" class="form-control" name="psc" placeholder="PSČ" 
                                           maxlength="6" value="<?= htmlspecialchars($adresaParts['psc'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fs-5">Celkem k úhradě:</span>
                            <span class="fs-4 fw-bold text-primary"><?= number_format($celkovaCena, 0, ',', ' ') ?> Kč</span>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg w-100">
                            Dokončit objednávku
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>