<div class="container my-4">
    <!-- Hlavička stránky -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h1 class="h2 mb-0">Správa produktů</h1>
            <span class="badge bg-info text-dark">Dodavatelská sekce</span>
        </div>
        <a href="index.php?page=dodavatel_produkt_form" class="btn btn-success">
            + Přidat nový produkt
        </a>
    </div>

    <?php if (empty($produkty)): ?>
        <!-- Stav bez produktů v katalogu -->
        <div class="alert alert-info">V katalogu zatím nejsou žádné produkty.</div>
    <?php else: ?>
        <!-- Tabulka produktů v katalogu -->
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 mobile-cards-table">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 70px;">Foto</th>
                            <th>Název produktu</th>
                            <th>Kategorie / Skupina</th>
                            <th>Cena</th>
                            <th>Sklad</th>
                            <th>Objednáno</th>
                            <th class="text-end">Akce</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produkty as $p): ?>
                            <?php
                                $cena = (float)$p['cena'];
                                $sleva = (int)$p['sleva'];
                                $poSleve = $sleva > 0 ? $cena * (1 - $sleva / 100) : $cena;
                                $sklad = (int)$p['pocet'];
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if (!empty($p['img'])): ?>
                                            <a href="index.php?page=produkt&id=<?= (int)$p['id'] ?>" class="flex-shrink-0">
                                                <img src="uploads/<?= htmlspecialchars($p['img']) ?>" alt="" class="rounded border" style="width: 54px; height: 54px; object-fit: cover;">
                                            </a>
                                        <?php endif; ?>
                                        <div class="d-md-none" style="min-width: 0; max-width: 210px;">
                                            <a href="index.php?page=produkt&id=<?= (int)$p['id'] ?>" class="fw-bold text-decoration-none text-dark d-block text-truncate">
                                                <?= htmlspecialchars($p['nazev']) ?>
                                            </a>
                                            <div class="text-muted small text-truncate">
                                                <?= strip_tags(str_replace(['</p>', '</li>', '<br>', '<br/>'], ' ', $p['popis'] ?? ''), '<b><strong><i><em><u><s>') ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="d-none d-md-table-cell" data-label="Produkt">
                                    <a href="index.php?page=produkt&id=<?= (int)$p['id'] ?>" class="fw-bold text-decoration-none text-dark">
                                        <?= htmlspecialchars($p['nazev']) ?>
                                    </a>
                                    <div class="text-muted small text-truncate" style="max-width: 300px;">
                                        <?= strip_tags(str_replace(['</p>', '</li>', '<br>', '<br/>'], ' ', $p['popis'] ?? ''), '<b><strong><i><em><u><s>') ?>
                                    </div>
                                </td>
                                <td data-label="Kategorie">
                                    <div>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($p['kategorie_nazev'] ?? '') ?></span>
                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($p['pohlavi_nazev'] ?? '') ?></span>
                                    </div>
                                </td>
                                <td data-label="Cena">
                                    <div>
                                        <?php if ($sleva > 0): ?>
                                            <span class="fw-bold text-danger"><?= number_format($poSleve, 0, ',', ' ') ?> Kč</span>
                                            <span class="badge bg-danger ms-1">-<?= $sleva ?>%</span>
                                            <div class="text-muted text-decoration-line-through small"><?= number_format($cena, 0, ',', ' ') ?> Kč</div>
                                        <?php else: ?>
                                            <span class="fw-bold"><?= number_format($cena, 0, ',', ' ') ?> Kč</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Sklad">
                                    <?php if ($sklad === 0): ?>
                                        <span class="badge bg-danger">Vyprodáno (0 ks)</span>
                                    <?php elseif ($sklad <= 3): ?>
                                        <span class="badge bg-warning text-dark">Poslední <?= $sklad ?> ks</span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?= $sklad ?> ks</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Objednáno">
                                    <span class="badge bg-light text-dark border"><?= (int)($p['prodano_ks'] ?? 0) ?> ks</span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="index.php?page=dodavatel_produkt_form&id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            Upravit
                                        </a>
                                        <form method="POST" action="index.php?page=dodavatel_produkty" onsubmit="return confirm('Opravdu chcete odstranit produkt <?= htmlspecialchars($p['nazev']) ?>?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Smazat</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>