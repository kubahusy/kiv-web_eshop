<?php
$badgeClasses = [
    1 => 'bg-secondary',
    2 => 'bg-warning text-dark',
    3 => 'bg-info text-dark',
    4 => 'bg-success',
    5 => 'bg-danger'
];
?>

<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex align-items-center gap-3">
            <h2 class="mb-0">Správa objednávek</h2>
            <span class="badge bg-info text-dark">Dodavatelská sekce</span>
        </div>
        <span class="text-muted">Celkem objednávek: <?= count($objednavky) ?></span>
    </div>

    <?php if (empty($objednavky)): ?>
        <div class="alert alert-info">Zatím nebyly vytvořeny žádné objednávky.</div>
    <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($objednavky as $obj): ?>
                <?php $stavId = (int)$obj['id_stav']; ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="fw-bold fs-5 me-2">Objednávka #<?= (int)$obj['id'] ?></span>
                            <span class="badge <?= $badgeClasses[$stavId] ?? 'bg-secondary' ?>">
                                <?= htmlspecialchars($obj['stav_nazev']) ?>
                            </span>
                            <div class="text-muted small mt-1">
                                Vytvořeno: <?= date('d. m. Y H:i', strtotime($obj['datum_a_cas'])) ?>
                                <?php if (!empty($obj['uzivatelske_jmeno'])): ?>
                                    · Účet: <strong><?= htmlspecialchars($obj['uzivatelske_jmeno']) ?></strong>
                                <?php else: ?>
                                    · <em>Neregistrovaný zákazník</em>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="POST" action="index.php?page=dodavatel_objednavky" class="d-flex align-items-center gap-2">
                            <input type="hidden" name="action" value="change_status">
                            <input type="hidden" name="order_id" value="<?= (int)$obj['id'] ?>">
                            <label class="small fw-bold text-muted mb-0">Stav:</label>
                            <select name="id_stav" class="form-select form-select-sm" style="width: 190px;" onchange="this.form.submit()">
                                <?php foreach ($stavy as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $stavId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['nazev']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4 border-end">
                                <div class="small text-muted fw-bold text-uppercase mb-1">Doručovací údaje</div>
                                <div class="fw-semibold"><?= htmlspecialchars($obj['jmeno'] . ' ' . $obj['prijmeni']) ?></div>
                                <div class="small"><a href="mailto:<?= htmlspecialchars($obj['email']) ?>"><?= htmlspecialchars($obj['email']) ?></a></div>
                                <div class="small text-muted mt-1"><?= htmlspecialchars($obj['adresa_doruceni']) ?></div>
                            </div>

                            <div class="col-md-8">
                                <div class="small text-muted fw-bold text-uppercase mb-2">Objednané položky</div>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <tbody>
                                            <?php foreach ($obj['polozky'] as $pol): ?>
                                                <tr>
                                                    <td style="width: 44px;">
                                                        <?php if (!empty($pol['img'])): ?>
                                                            <a href="index.php?page=produkt&id=<?= (int)$pol['id_produktu'] ?>">
                                                                <img src="uploads/<?= htmlspecialchars($pol['img']) ?>" alt="" class="rounded" style="width: 36px; height: 36px; object-fit: cover;">
                                                            </a>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <a href="index.php?page=produkt&id=<?= (int)$pol['id_produktu'] ?>" class="fw-bold text-decoration-none text-dark">
                                                            <?= htmlspecialchars($pol['nazev']) ?>
                                                        </a>
                                                        <span class="badge bg-light text-dark border ms-1">EU <?= htmlspecialchars((string)$pol['velikost']) ?></span>
                                                    </td>
                                                    <td class="text-end"><?= (int)$pol['pocet'] ?> × <?= number_format((float)$pol['cena_za_kus'], 0, ',', ' ') ?> Kč</td>
                                                    <td class="text-end fw-bold"><?= number_format((float)$pol['cena_za_kus'] * (int)$pol['pocet'], 0, ',', ' ') ?> Kč</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="3" class="text-end fw-bold">Celkem k úhradě:</td>
                                                <td class="text-end fw-bold text-primary fs-6"><?= number_format((float)$obj['celkova_cena'], 0, ',', ' ') ?> Kč</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>