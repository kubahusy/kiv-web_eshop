<?php
// Mapování ID stavů objednávek na barevné třídy Bootstrapu
$badgeClasses = [
    1 => 'bg-secondary',
    2 => 'bg-warning text-dark',
    3 => 'bg-info text-dark',
    4 => 'bg-success',
    5 => 'bg-danger'
];
?>

<div class="container my-4">
    <!-- Hlavička stránky -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h1 class="h2 mb-0">Správa objednávek</h1>
            <span class="badge bg-info text-dark">Dodavatelská sekce</span>
        </div>
        <span class="text-muted">Celkem objednávek: <strong><?= count($objednavky) ?></strong></span>
    </div>

    <?php if (empty($objednavky)): ?>
        <!-- Stav bez vytvořených objednávek -->
        <div class="alert alert-info">Zatím nebyly vytvořeny žádné objednávky.</div>
    <?php else: ?>
        <!-- Seznam všech objednávek ke zpracování -->
        <div class="d-flex flex-column gap-4">
            <?php foreach ($objednavky as $obj): ?>
                <?php $stavId = (int)$obj['id_stav']; ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold fs-4">Objednávka #<?= (int)$obj['id'] ?></span>
                                <span class="badge fs-6 <?= $badgeClasses[$stavId] ?? 'bg-secondary' ?>">
                                    <?= htmlspecialchars($obj['stav_nazev']) ?>
                                </span>
                            </div>
                            <div class="text-muted mt-1">
                                Vytvořeno: <?= date('d. m. Y H:i', strtotime($obj['datum_a_cas'])) ?>
                                <?php if (!empty($obj['uzivatelske_jmeno'])): ?>
                                    · Účet: <strong><?= htmlspecialchars($obj['uzivatelske_jmeno']) ?></strong>
                                <?php else: ?>
                                    · <em>Neregistrovaný zákazník</em>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Formulář pro změnu stavu objednávky -->
                        <form method="POST" action="index.php?page=dodavatel_objednavky" class="d-flex align-items-center gap-2">
                            <input type="hidden" name="action" value="change_status">
                            <input type="hidden" name="order_id" value="<?= (int)$obj['id'] ?>">
                            <label for="stav_<?= (int)$obj['id'] ?>" class="fw-bold text-muted mb-0">Stav:</label>
                            <select id="stav_<?= (int)$obj['id'] ?>" name="id_stav" class="form-select" style="width: 210px;" onchange="this.form.submit()">
                                <?php foreach ($stavy as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $stavId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['nazev']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-4">
                            <!-- Levý sloupec: Doručovací údaje zákazníka -->
                            <div class="col-12 col-md-4 order-delivery-col pb-3 pb-md-0">
                                <div class="small text-muted fw-bold text-uppercase mb-2">Doručovací údaje</div>
                                <div class="fw-bold fs-5 mb-1"><?= htmlspecialchars($obj['jmeno'] . ' ' . $obj['prijmeni']) ?></div>
                                <div class="mb-1"><a href="mailto:<?= htmlspecialchars($obj['email']) ?>" class="text-break"><?= htmlspecialchars($obj['email']) ?></a></div>
                                <div class="text-muted"><?= htmlspecialchars($obj['adresa_doruceni']) ?></div>
                            </div>

                            <!-- Pravý sloupec: Objednané položky a celková cena -->
                            <div class="col-12 col-md-8">
                                <div class="small text-muted fw-bold text-uppercase mb-2">Objednané položky</div>
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <tbody>
                                            <?php foreach ($obj['polozky'] as $pol): ?>
                                                <?php
                                                    $pocetKs = (int)$pol['pocet'];
                                                    $cenaKus = (float)$pol['cena_za_kus'];
                                                    $mezisoucet = $cenaKus * $pocetKs;
                                                ?>
                                                <tr>
                                                    <td style="width: 66px;" class="ps-0">
                                                        <?php if (!empty($pol['img'])): ?>
                                                            <a href="index.php?page=produkt&id=<?= (int)$pol['id_produktu'] ?>">
                                                                <img src="uploads/<?= htmlspecialchars($pol['img']) ?>" alt="" class="rounded border" style="width: 54px; height: 54px; object-fit: cover;">
                                                            </a>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                                            <a href="index.php?page=produkt&id=<?= (int)$pol['id_produktu'] ?>" class="fw-bold fs-6 text-decoration-none text-dark">
                                                                <?= htmlspecialchars($pol['nazev']) ?>
                                                            </a>
                                                            <span class="badge bg-light text-dark border">EU <?= htmlspecialchars((string)$pol['velikost']) ?></span>
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center mt-1 d-md-none small">
                                                            <span class="text-muted text-nowrap"><?= $pocetKs ?> × <?= number_format($cenaKus, 0, ',', ' ') ?> Kč</span>
                                                            <span class="fw-bold text-nowrap"><?= number_format($mezisoucet, 0, ',', ' ') ?> Kč</span>
                                                        </div>
                                                    </td>
                                                    <td class="text-end text-muted text-nowrap d-none d-md-table-cell">
                                                        <?= $pocetKs ?> × <?= number_format($cenaKus, 0, ',', ' ') ?> Kč
                                                    </td>
                                                    <td class="text-end fw-bold fs-6 text-nowrap pe-0 d-none d-md-table-cell">
                                                        <?= number_format($mezisoucet, 0, ',', ' ') ?> Kč
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="d-flex justify-content-end align-items-center gap-3 pt-3 mt-2 border-top">
                                    <span class="fw-bold fs-6">Celkem k úhradě:</span>
                                    <span class="fw-bold text-primary fs-4 text-nowrap"><?= number_format((float)$obj['celkova_cena'], 0, ',', ' ') ?> Kč</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>