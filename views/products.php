<div class="container my-4">
    <h2 class="mb-4">Katalog obuvi</h2>

    <div class="row">
        <!-- Boční panel s filtry -->
        <div class="col-md-3 mb-4">
            <div class="card shadow-sm p-3">
                <h5 class="mb-3">Filtry</h5>
                
                <form method="GET" action="index.php" id="filter-form">
                    <!-- Skrytý parametr pro routování na stránku produktů -->
                    <input type="hidden" name="page" value="produkty">

                    <hr>

                    <!-- Sekce: Cena -->
                    <div class="mb-3">
                        <?php 
                            // Výchozí max cena, pokud není zvolena, dáme např. 5000 Kč
                            $maxCenaFiltru = $_GET['max_cena'] ?? 5000; 
                        ?>
                        <label for="max_cena" class="form-label fw-bold d-flex justify-content-between">
                            <span>Cena do:</span>
                            <span class="text-primary"><span id="cena-hodnota"><?= htmlspecialchars($maxCenaFiltru) ?></span> Kč</span>
                        </label>
                        <input type="range" class="form-range" min="0" max="5000" step="100" name="max_cena" id="max_cena" 
                            value="<?= htmlspecialchars($maxCenaFiltru) ?>"
                            oninput="document.getElementById('cena-hodnota').innerText = this.value"
                            onchange="this.form.submit()">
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

                    <!-- Tlačítko pro vymazání filtrů, pokud by bylo potřeba -->
                    <?php if (!empty($_GET['kategorie']) || !empty($_GET['pohlavi'])): ?>
                        <a href="index.php?page=produkty" class="btn btn-outline-secondary btn-sm w-100 mt-2">Zrušit filtry</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Hlavní obsah s produkty -->
        <div class="col-md-9">
            <?php if (!$produkty): ?>
                <div class="alert alert-info">Zatím nejsou v databázi žádné produkty odpovídající vybraným filtrům.</div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-3 g-4">
                    <?php foreach ($produkty as $produkt): ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm">
                                <?php if ($produkt['img']): ?>
                                    <img src="uploads/<?= htmlspecialchars($produkt['img']) ?>" alt="<?= htmlspecialchars($produkt['nazev'] ?? 'Neznámý produkt') ?>" class="card-img-top p-2" style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?= htmlspecialchars($produkt['nazev'] ?? 'Neznámý produkt') ?></h5>
                                    <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($produkt['popis'] ?? 'Bez popisu') ?></p>
                                    
                                    <!-- Sekce pro ceny a slevu -->
                                    <div class="mt-auto">
                                        <?php 
                                        $cena = (float)$produkt['cena'];
                                        $sleva = (int)($produkt['sleva'] ?? 0);
                                        ?>

                                        <?php if ($sleva > 0): ?>
                                            <?php 
                                                // Výpočet zlevněné ceny (zaokrouhleno na celé koruny nebo 2 desetinná místa)
                                                $zlevnenaCena = $cena * (1 - $sleva / 100);
                                            ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <!-- Původní přeškrtnutá cena -->
                                                <span class="text-muted text-decoration-line-through small"><?= number_format($cena, 0, ',', ' ') ?> Kč</span>
                                                <!-- Štítek se slevou -->
                                                <span class="badge bg-danger">-<?= $sleva ?>%</span>
                                            </div>
                                            <!-- Nová cena -->
                                            <p class="fw-bold text-danger fs-5 mb-0"><?= number_format($zlevnenaCena, 0, ',', ' ') ?> Kč</p>
                                        <?php else: ?>
                                            <!-- Běžná cena bez slevy -->
                                            <p class="fw-bold text-primary fs-5 mb-0"><?= number_format($cena, 0, ',', ' ') ?> Kč</p>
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