<?php
$cena = (float)$produkt['cena'];
$sleva = (int)($produkt['sleva'] ?? 0);
$finalniCena = $sleva > 0 ? $cena * (1 - $sleva / 100) : $cena;
$skladem = (int)$produkt['pocet'];

// Spočítáme, kolik párů tohoto modelu už má uživatel v košíku (napříč velikostmi)
$vKosiku = 0;
if (!empty($_SESSION['kosik'])) {
    foreach ($_SESSION['kosik'] as $polozka) {
        if ((int)$polozka['id_produktu'] === (int)$produkt['id']) {
            $vKosiku += (int)$polozka['pocet'];
        }
    }
}
$dostupneKs = max(0, $skladem - $vKosiku);
?>

<div class="container my-4">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?page=produkty">Katalog obuvi</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($produkt['nazev']) ?></li>
        </ol>
    </nav>

    <div class="card shadow-sm p-4">
        <div class="row g-4 align-items-center">
            <!-- Levý sloupec: Velká fotka -->
            <div class="col-12 col-md-6 text-center">
                <?php if ($produkt['img']): ?>
                    <img src="uploads/<?= htmlspecialchars($produkt['img']) ?>" 
                         alt="<?= htmlspecialchars($produkt['nazev']) ?>" 
                         class="img-fluid rounded" 
                         style="max-height: 420px; object-fit: contain;">
                <?php endif; ?>
            </div>

            <!-- Pravý sloupec: Info, velikosti a košík -->
            <div class="col-12 col-md-6">
                <div class="mb-2 d-flex gap-2">
                    <span class="badge bg-secondary"><?= htmlspecialchars($produkt['kategorie_nazev'] ?? '') ?></span>
                    <span class="badge bg-info text-dark"><?= htmlspecialchars($produkt['pohlavi_nazev'] ?? '') ?></span>
                </div>

                <h1 class="h2 mb-3"><?= htmlspecialchars($produkt['nazev']) ?></h1>
                <p class="card-text text-muted small flex-grow-1"><?= strip_tags(str_replace(['</p>', '</li>', '<br>', '<br/>'], ' ', $produkt['popis'] ?? 'Bez popisu'), '<b><strong><i><em><u><s>') ?></p>
                <!-- Cena -->
                <div class="mb-3">
                    <?php if ($sleva > 0): ?>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-muted text-decoration-line-through fs-5"><?= number_format($cena, 0, ',', ' ') ?> Kč</span>
                            <span class="badge bg-danger">-<?= $sleva ?>%</span>
                        </div>
                        <div class="fw-bold text-danger fs-2"><?= number_format($finalniCena, 0, ',', ' ') ?> Kč</div>
                    <?php else: ?>
                        <div class="fw-bold text-primary fs-2"><?= number_format($cena, 0, ',', ' ') ?> Kč</div>
                    <?php endif; ?>
                </div>

                <!-- Skladová dostupnost -->
                <div class="mb-4">
                    <?php if ($dostupneKs > 0): ?>
                        <span class="text-success fw-semibold">
                            ● Skladem (<?= $dostupneKs ?> ks)
                            <?php if ($vKosiku > 0): ?>
                                <span class="text-muted fw-normal small">(další <?= $vKosiku ?> ks máte v košíku)</span>
                            <?php endif; ?>
                        </span>
                    <?php elseif ($vKosiku > 0): ?>
                        <span class="text-warning text-dark fw-semibold">● Všechny dostupné kusy (<?= $vKosiku ?> ks) už máte v košíku</span>
                    <?php else: ?>
                        <span class="text-danger fw-semibold">● Momentálně vyprodáno</span>
                    <?php endif; ?>
                </div>

                <!-- Formulář pro přidání do košíku -->
                <?php if ($dostupneKs > 0): ?>
                    <form method="POST" action="index.php?page=kosik&action=pridat">
                        <input type="hidden" name="id_produktu" value="<?= (int)$produkt['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold">Vyberte velikost (EU):</label>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($velikosti as $index => $vel): ?>
                                    <input type="radio" class="btn-check" name="velikost" 
                                           id="vel_<?= str_replace('.', '_', (string)$vel) ?>" 
                                           value="<?= $vel ?>" <?= $index === 0 ? 'checked' : '' ?> required>
                                    <label class="btn btn-outline-dark" for="vel_<?= str_replace('.', '_', (string)$vel) ?>">
                                        <?= $vel ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="row g-2 align-items-end mb-4">
                            <div class="col-4 col-sm-3">
                                <label for="pocet" class="form-label fw-bold">Počet párů:</label>
                                <input type="number" class="form-control" name="pocet" id="pocet" value="1" min="1" max="<?= $dostupneKs ?>" required>
                            </div>
                            <div class="col-8 col-sm-9">
                                <button type="submit" class="btn btn-primary btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                                    </svg>
                                    <span>Přidat do košíku</span>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php elseif ($vKosiku > 0): ?>
                    <a href="index.php?page=kosik" class="btn btn-outline-primary btn-lg w-100">Přejít do košíku</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>