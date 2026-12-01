<div class="container my-4">
    <!-- Hlavička stránky -->
    <h1 class="h2 mb-4">Moje objednávky</h1>

    <?php if (empty($objednavky)): ?>
        <!-- Stav bez vytvořených objednávek -->
        <div class="card shadow-sm p-5 text-center">
            <h2 class="h5 text-muted mb-3">Zatím jste nevytvořili žádnou objednávku</h2>
            <div>
                <a href="index.php?page=produkty" class="btn btn-primary">Prohlédnout katalog obuvi</a>
            </div>
        </div>
    <?php else: ?>
        <!-- Seznam objednávek přihlášeného uživatele -->
        <div class="d-flex flex-column gap-4">
            <?php foreach ($objednavky as $obj): ?>
                <?php
                    $stavId = (int)$obj['id_stav'];
                    $badgeClass = 'bg-secondary';
                    if ($stavId === 1) $badgeClass = 'bg-warning text-dark';
                    elseif ($stavId === 2) $badgeClass = 'bg-info text-dark';
                    elseif ($stavId === 3) $badgeClass = 'bg-primary';
                    elseif ($stavId === 4) $badgeClass = 'bg-success';
                    elseif ($stavId === 5) $badgeClass = 'bg-danger';
                ?>
                <div class="card shadow-sm">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light">
                        <div>
                            <strong>Objednávka #<?= (int)$obj['id'] ?></strong>
                            <span class="text-muted small ms-2">
                                <?= date('d. m. Y H:i', strtotime($obj['datum_a_cas'])) ?>
                            </span>
                        </div>
                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($obj['stav_nazev']) ?></span>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-3 mobile-cards-table">
                                <thead>
                                    <tr>
                                        <th>Produkt</th>
                                        <th>Velikost</th>
                                        <th>Počet</th>
                                        <th class="text-end">Cena celkem</th>
                                        <th class="text-end">Hodnocení</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($obj['polozky'] as $pol): ?>
                                        <?php
                                            $pid = (int)$pol['id_produktu'];
                                            $uzRecenzoval = !empty($recenzovaneProdukty[$pid]);
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if ($pol['img']): ?>
                                                        <img src="uploads/<?= htmlspecialchars($pol['img']) ?>" alt="" style="width: 45px; height: 45px; object-fit: cover;" class="rounded flex-shrink-0">
                                                    <?php endif; ?>
                                                    <a href="index.php?page=produkt&id=<?= $pid ?>" class="text-decoration-none fw-semibold text-dark">
                                                        <?= htmlspecialchars($pol['nazev']) ?>
                                                    </a>
                                                </div>
                                            </td>
                                            <td data-label="Velikost">EU <?= htmlspecialchars((string)$pol['velikost']) ?></td>
                                            <td data-label="Počet"><?= (int)$pol['pocet'] ?> ks</td>
                                            <td data-label="Cena celkem" class="text-end fw-semibold">
                                                <?= number_format((float)$pol['cena_za_kus'] * (int)$pol['pocet'], 0, ',', ' ') ?> Kč
                                            </td>
                                            <td class="text-end">
                                                <?php if ($stavId === 5): ?>
                                                    <span class="text-muted small">—</span>
                                                <?php elseif ($uzRecenzoval): ?>
                                                    <a href="index.php?page=produkt&id=<?= $pid ?>#recenze" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none">
                                                        ✓ Ohodnoceno
                                                    </a>
                                                <?php else: ?>
                                                    <a href="index.php?page=produkt&id=<?= $pid ?>#recenze" class="btn btn-sm btn-outline-warning text-dark">
                                                        ★ Napsat recenzi
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                            <div class="text-muted small">
                                <strong>Doručovací adresa:</strong> <?= htmlspecialchars($obj['adresa_doruceni']) ?>
                            </div>
                            <div class="fs-5 fw-bold text-primary">
                                Celkem: <?= number_format($obj['celkova_cena'], 0, ',', ' ') ?> Kč
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>