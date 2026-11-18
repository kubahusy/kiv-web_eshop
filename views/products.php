<style>
    .product-card {
        transition: transform 0.15s ease-in-out, box-shadow 0.15s ease-in-out, border-color 0.15s ease-in-out;
    }
    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        border-color: #0d6efd;
    }
</style>

<div class="container my-4">
    <h2 class="mb-4">Katalog obuvi</h2>

    <div class="row">
        <!-- Boční panel s filtry -->
        <div class="col-12 col-md-4 col-lg-3 mb-4">
            <div class="card shadow-sm p-3">
                <h5 class="mb-3">Filtry</h5>
                
                <form method="GET" action="index.php" id="filter-form">
                    <input type="hidden" name="page" value="produkty">

                    <hr>

                    <!-- Sekce: Cena -->
                    <div class="mb-3">
                        <?php 
                            $minLimit = $cenoveHranice['min'] ?? 0;
                            $maxLimit = $cenoveHranice['max'] ?? 5000;
                            $maxCenaFiltru = isset($_GET['max_cena']) ? (int)$_GET['max_cena'] : $maxLimit;
                        ?>
                        <label for="max_cena" class="form-label fw-bold d-flex justify-content-between">
                            <span>Cena do:</span>
                            <span class="text-primary"><span id="cena-hodnota"><?= htmlspecialchars($maxCenaFiltru) ?></span> Kč</span>
                        </label>
                        <input type="range" class="form-range" 
                            min="<?= $minLimit ?>" 
                            max="<?= $maxLimit ?>" 
                            step="1" 
                            name="max_cena" 
                            id="max_cena" 
                            value="<?= htmlspecialchars($maxCenaFiltru) ?>"
                            oninput="document.getElementById('cena-hodnota').innerText = this.value"
                            onchange="this.form.submit()">
                        <div class="d-flex justify-content-between text-muted small">
                            <span><?= number_format($minLimit, 0, ',', ' ') ?> Kč</span>
                            <span><?= number_format($maxLimit, 0, ',', ' ') ?> Kč</span>
                        </div>
                    </div>

                    <!-- Sekce: Kategorie -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Kategorie</label>
                        <?php if (!empty($kategorieSeznam)): ?>
                            <?php foreach ($kategorieSeznam as $kat): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="kategorie[]" value="<?= $kat['id'] ?>" id="kat_<?= $kat['id'] ?>" 
                                        <?= (isset($_GET['kategorie']) && in_array($kat['id'], $_GET['kategorie'])) ? 'checked' : '' ?>
                                        onchange="this.form.submit()">
                                    <label class="form-check-label" for="kat_<?= $kat['id'] ?>">
                                        <?= htmlspecialchars($kat['nazev']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <hr>

                    <!-- Sekce: Pohlaví / Cílová skupina -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Cílová skupina</label>
                        <?php if (!empty($pohlaviSeznam)): ?>
                            <?php foreach ($pohlaviSeznam as $pohl): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="pohlavi[]" value="<?= $pohl['id'] ?>" id="pohl_<?= $pohl['id'] ?>" 
                                        <?= (isset($_GET['pohlavi']) && in_array($pohl['id'], $_GET['pohlavi'])) ? 'checked' : '' ?>
                                        onchange="this.form.submit()">
                                    <label class="form-check-label" for="pohl_<?= $pohl['id'] ?>">
                                        <?= htmlspecialchars($pohl['nazev']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Tlačítko pro vymazání filtrů -->
                    <?php if (!empty($_GET['kategorie']) || !empty($_GET['pohlavi']) || $maxCenaFiltru < $maxLimit): ?>
                        <a href="index.php?page=produkty" class="btn btn-outline-secondary btn-sm w-100 mt-2">Zrušit filtry</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Hlavní obsah s produkty -->
        <div class="col-12 col-md-8 col-lg-9">
            <?php if (!$produkty): ?>
                <div class="alert alert-info">Zatím nejsou v databázi žádné produkty odpovídající vybraným filtrům.</div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">
                    <?php foreach ($produkty as $produkt): ?>
                        <?php 
                            $cena = (float)$produkt['cena'];
                            $sleva = (int)($produkt['sleva'] ?? 0);
                            $skladem = (int)($produkt['pocet'] ?? 0);

                            // Výchozí velikost pro rychlé vložení do košíku přímo z katalogu
                            $vychoziVelikost = 42;
                            if ((int)$produkt['id_pohlavi'] === 3) {
                                $vychoziVelikost = 32;
                            } elseif ((int)$produkt['id_pohlavi'] === 2) {
                                $vychoziVelikost = 38;
                            }
                        ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm product-card position-relative">
                                <?php if ($produkt['img']): ?>
                                    <img src="uploads/<?= htmlspecialchars($produkt['img']) ?>" alt="<?= htmlspecialchars($produkt['nazev'] ?? 'Neznámý produkt') ?>" class="card-img-top p-2" style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">
                                        <a href="index.php?page=produkt&id=<?= (int)$produkt['id'] ?>" class="text-decoration-none text-dark stretched-link">
                                            <?= htmlspecialchars($produkt['nazev'] ?? 'Neznámý produkt') ?>
                                        </a>
                                    </h5>
                                    <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($produkt['popis'] ?? 'Bez popisu') ?></p>
                                    
                                    <!-- Sekce pro ceny a slevu -->
                                    <div class="mt-auto mb-3">
                                        <?php if ($sleva > 0): ?>
                                            <?php $zlevnenaCena = $cena * (1 - $sleva / 100); ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="text-muted text-decoration-line-through small"><?= number_format($cena, 0, ',', ' ') ?> Kč</span>
                                                <span class="badge bg-danger">-<?= $sleva ?>%</span>
                                            </div>
                                            <p class="fw-bold text-danger fs-5 mb-0"><?= number_format($zlevnenaCena, 0, ',', ' ') ?> Kč</p>
                                        <?php else: ?>
                                            <p class="fw-bold text-primary fs-5 mb-0"><?= number_format($cena, 0, ',', ' ') ?> Kč</p>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Tlačítko Do košíku (nad vrstvou stretched-link) -->
                                    <div class="position-relative" style="z-index: 2;">
                                        <?php if ($skladem > 0): ?>
                                            <form method="POST" action="index.php?page=kosik&action=pridat">
                                                <input type="hidden" name="id_produktu" value="<?= (int)$produkt['id'] ?>">
                                                <input type="hidden" name="velikost" value="<?= $vychoziVelikost ?>">
                                                <input type="hidden" name="pocet" value="1">
                                                <button type="submit" class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                        <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                                                    </svg>
                                                    <span>Do košíku</span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline-secondary w-100" disabled>Vyprodáno</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>