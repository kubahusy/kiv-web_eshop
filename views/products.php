<?php
// Předpočítání počtu kusů od každého produktu v košíku
$vKosikuPodleId = [];
if (!empty($_SESSION['kosik'])) {
    foreach ($_SESSION['kosik'] as $polozka) {
        $pid = (int)$polozka['id_produktu'];
        $vKosikuPodleId[$pid] = ($vKosikuPodleId[$pid] ?? 0) + (int)$polozka['pocet'];
    }
}

// Počet aktuálně zobrazených produktů se správným českým skloňováním
$pocetProduktu = is_array($produkty) ? count($produkty) : 0;
if ($pocetProduktu === 1) {
    $pocetText = 'Zobrazen 1 produkt';
} elseif ($pocetProduktu >= 2 && $pocetProduktu <= 4) {
    $pocetText = "Zobrazeny {$pocetProduktu} produkty";
} else {
    $pocetText = "Zobrazeno {$pocetProduktu} produktů";
}

$minLimit = $cenoveHranice['min'] ?? 0;
$maxLimit = $cenoveHranice['max'] ?? 5000;
$maxCenaFiltru = (isset($_GET['max_cena']) && $_GET['max_cena'] !== '')
    ? min($maxLimit, max($minLimit, (int)$_GET['max_cena']))
    : $maxLimit;
$maAktivniFiltry = (!empty($_GET['kategorie']) || !empty($_GET['pohlavi']) || $maxCenaFiltru < $maxLimit);
?>

<div class="container my-4">
    <!-- Hlavička stránky -->
    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-4">
        <h1 class="h2 mb-0">Katalog obuvi</h1>
        <span class="text-muted" id="products-count"><?= $pocetText ?></span>
    </div>

    <div class="row">
        <!-- Boční panel s filtry -->
        <div class="col-12 col-md-4 col-lg-3 mb-4">
            <div class="card shadow-sm p-3">
                <h2 class="h5 mb-3">Filtry</h2>
                
                <form method="GET" action="index.php" id="filter-form">
                    <input type="hidden" name="page" value="produkty">

                    <hr>

                    <!-- Filtr: Maximální cena -->
                    <div class="mb-3">
                        <label for="max_cena" class="form-label fw-bold d-flex justify-content-between">
                            <span>Cena do:</span>
                            <span class="text-primary"><span id="cena-hodnota"><?= htmlspecialchars((string)$maxCenaFiltru) ?></span> Kč</span>
                        </label>
                        <input type="range" class="form-range" 
                            min="<?= $minLimit ?>" 
                            max="<?= $maxLimit ?>" 
                            step="1" 
                            name="max_cena" 
                            id="max_cena" 
                            value="<?= htmlspecialchars((string)$maxCenaFiltru) ?>">
                        <div class="d-flex justify-content-between text-muted small">
                            <span id="cena-min-label"><?= number_format($minLimit, 0, ',', ' ') ?> Kč</span>
                            <span id="cena-max-label"><?= number_format($maxLimit, 0, ',', ' ') ?> Kč</span>
                        </div>
                    </div>

                    <!-- Filtr: Kategorie obuvi -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Kategorie</label>
                        <?php if (!empty($kategorieSeznam)): ?>
                            <?php foreach ($kategorieSeznam as $kat): ?>
                                <div class="form-check">
                                    <input class="form-check-input js-filter-checkbox" type="checkbox" name="kategorie[]" value="<?= $kat['id'] ?>" id="kat_<?= $kat['id'] ?>" 
                                        <?= (isset($_GET['kategorie']) && in_array($kat['id'], $_GET['kategorie'])) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="kat_<?= $kat['id'] ?>">
                                        <?= htmlspecialchars($kat['nazev']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <hr>

                    <!-- Filtr: Cílová skupina -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Cílová skupina</label>
                        <?php if (!empty($pohlaviSeznam)): ?>
                            <?php foreach ($pohlaviSeznam as $pohl): ?>
                                <div class="form-check">
                                    <input class="form-check-input js-filter-checkbox" type="checkbox" name="pohlavi[]" value="<?= $pohl['id'] ?>" id="pohl_<?= $pohl['id'] ?>" 
                                        <?= (isset($_GET['pohlavi']) && in_array($pohl['id'], $_GET['pohlavi'])) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="pohl_<?= $pohl['id'] ?>">
                                        <?= htmlspecialchars($pohl['nazev']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Reset filtrů -->
                    <a href="index.php?page=produkty" id="reset-filters-btn" class="btn btn-outline-secondary btn-sm w-100 mt-2 <?= $maAktivniFiltry ? '' : 'd-none' ?>">Zrušit filtry</a>
                </form>
            </div>
        </div>

        <!-- Hlavní obsah s kartami produktů -->
        <div class="col-12 col-md-8 col-lg-9" id="products-container">
            <?php if (!$produkty): ?>
                <div class="alert alert-info">Zatím nejsou v databázi žádné produkty odpovídající vybraným filtrům.</div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">
                    <?php foreach ($produkty as $produkt): ?>
                        <?php 
                            $pid = (int)$produkt['id'];
                            $cena = (float)$produkt['cena'];
                            $sleva = (int)($produkt['sleva'] ?? 0);
                            $zlevnenaCena = $sleva > 0 ? $cena * (1 - $sleva / 100) : $cena;
                            $skladem = (int)($produkt['pocet'] ?? 0);
                            $vKosiku = $vKosikuPodleId[$pid] ?? 0;
                            $dostupneKs = max(0, $skladem - $vKosiku);
                        ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm product-card position-relative">
                                <?php if ($produkt['img']): ?>
                                    <img src="uploads/<?= htmlspecialchars($produkt['img']) ?>" alt="<?= htmlspecialchars($produkt['nazev'] ?? 'Neznámý produkt') ?>" class="card-img-top p-2" style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body d-flex flex-column">
                                    <h2 class="h5 card-title">
                                        <a href="index.php?page=produkt&id=<?= $pid ?>" class="text-decoration-none text-dark stretched-link">
                                            <?= htmlspecialchars($produkt['nazev'] ?? 'Neznámý produkt') ?>
                                        </a>
                                    </h2>
                                    <p class="card-text text-muted small flex-grow-1"><?= strip_tags(str_replace(['</p>', '</li>', '<br>', '<br/>'], ' ', $produkt['popis'] ?? 'Bez popisu'), '<b><strong><i><em><u><s>') ?></p>

                                    <!-- Cena a případná sleva -->
                                    <div class="mt-auto mb-3">
                                        <?php if ($sleva > 0): ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="text-muted text-decoration-line-through small"><?= number_format($cena, 0, ',', ' ') ?> Kč</span>
                                                <span class="badge bg-danger">-<?= $sleva ?>%</span>
                                            </div>
                                            <p class="fw-bold text-danger fs-5 mb-0"><?= number_format($zlevnenaCena, 0, ',', ' ') ?> Kč</p>
                                        <?php else: ?>
                                            <p class="fw-bold text-primary fs-5 mb-0"><?= number_format($cena, 0, ',', ' ') ?> Kč</p>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Tlačítko Do košíku (otevře výběr velikosti) -->
                                    <div class="position-relative" style="z-index: 2;">
                                        <?php if ($dostupneKs > 0): ?>
                                            <button type="button"
                                                    class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#quickAddModal"
                                                    data-id="<?= $pid ?>"
                                                    data-nazev="<?= htmlspecialchars($produkt['nazev'] ?? 'Neznámý produkt') ?>"
                                                    data-img="<?= htmlspecialchars($produkt['img'] ?? '') ?>"
                                                    data-cena="<?= number_format($zlevnenaCena, 0, ',', ' ') ?> Kč"
                                                    data-pohlavi="<?= (int)$produkt['id_pohlavi'] ?>"
                                                    data-max="<?= $dostupneKs ?>">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                                                </svg>
                                                <span>Do košíku</span>
                                            </button>
                                        <?php elseif ($vKosiku > 0): ?>
                                            <button type="button" class="btn btn-outline-secondary w-100" disabled>Všechny kusy v košíku</button>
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

<!-- Modální okno pro rychlý výběr velikosti -->
<div class="modal fade" id="quickAddModal" tabindex="-1" role="dialog" aria-labelledby="quickAddModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="index.php?page=kosik&action=pridat">
                <input type="hidden" name="id_produktu" id="qa-id" value="">

                <div class="modal-header">
                    <h2 class="modal-title h5" id="quickAddModalLabel">Vyberte velikost</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavřít"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                        <img id="qa-img" src="uploads/logo.png" alt="Náhled produktu" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
                        <div>
                            <div class="fw-bold mb-1" id="qa-nazev"></div>
                            <div class="fw-bold text-primary" id="qa-cena"></div>
                            <small class="text-success" id="qa-sklad"></small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Velikost (EU):</label>
                        <div class="d-flex flex-wrap gap-2" id="qa-velikosti"></div>
                    </div>

                    <div style="max-width: 140px;">
                        <label for="qa-pocet" class="form-label fw-bold">Počet párů:</label>
                        <input type="number" class="form-control" name="pocet" id="qa-pocet" value="1" min="1" max="1" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Zrušit</button>
                    <button type="submit" class="btn btn-primary">Přidat do košíku</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Skript pro AJAX filtrování katalogu, dynamický cenový rozptyl a modální výběr velikosti -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. AJAX filtrování katalogu a dynamická úprava cenových hranic
    const filterForm = document.getElementById('filter-form');
    const priceSlider = document.getElementById('max_cena');
    const priceValueEl = document.getElementById('cena-hodnota');
    const priceMinLabel = document.getElementById('cena-min-label');
    const priceMaxLabel = document.getElementById('cena-max-label');
    const productsContainer = document.getElementById('products-container');
    const productsCountEl = document.getElementById('products-count');
    const resetBtn = document.getElementById('reset-filters-btn');
    const checkboxes = document.querySelectorAll('.js-filter-checkbox');

    function formatCzk(value) {
        return Math.round(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' Kč';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function formatCountText(count) {
        if (count === 1) return 'Zobrazen 1 produkt';
        if (count >= 2 && count <= 4) return 'Zobrazeny ' + count + ' produkty';
        return 'Zobrazeno ' + count + ' produktů';
    }

    function renderProducts(items) {
        if (!items || items.length === 0) {
            productsContainer.innerHTML = '<div class="alert alert-info">Zatím nejsou v databázi žádné produkty odpovídající vybraným filtrům.</div>';
            return;
        }

        const cardsHtml = items.map(function (p) {
            const imgHtml = p.img
                ? `<img src="uploads/${escapeHtml(p.img)}" alt="${escapeHtml(p.nazev)}" class="card-img-top p-2" style="height: 200px; object-fit: cover;">`
                : '';

            const priceHtml = p.sleva > 0
                ? `<div class="d-flex align-items-center gap-2">
                       <span class="text-muted text-decoration-line-through small">${formatCzk(p.cena)}</span>
                       <span class="badge bg-danger">-${p.sleva}%</span>
                   </div>
                   <p class="fw-bold text-danger fs-5 mb-0">${formatCzk(p.po_sleve)}</p>`
                : `<p class="fw-bold text-primary fs-5 mb-0">${formatCzk(p.cena)}</p>`;

            let actionBtnHtml = '';
            if (p.dostupne_ks > 0) {
                actionBtnHtml = `
                    <button type="button"
                            class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2"
                            data-bs-toggle="modal"
                            data-bs-target="#quickAddModal"
                            data-id="${p.id}"
                            data-nazev="${escapeHtml(p.nazev)}"
                            data-img="${escapeHtml(p.img || '')}"
                            data-cena="${formatCzk(p.po_sleve)}"
                            data-pohlavi="${p.id_pohlavi}"
                            data-max="${p.dostupne_ks}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                        </svg>
                        <span>Do košíku</span>
                    </button>`;
            } else if (p.v_kosiku > 0) {
                actionBtnHtml = '<button type="button" class="btn btn-outline-secondary w-100" disabled>Všechny kusy v košíku</button>';
            } else {
                actionBtnHtml = '<button type="button" class="btn btn-outline-secondary w-100" disabled>Vyprodáno</button>';
            }

            return `
                <div class="col">
                    <div class="card h-100 shadow-sm product-card position-relative">
                        ${imgHtml}
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 card-title">
                                <a href="index.php?page=produkt&id=${p.id}" class="text-decoration-none text-dark stretched-link">
                                    ${escapeHtml(p.nazev)}
                                </a>
                            </h2>
                            <p class="card-text text-muted small flex-grow-1">${p.popis_html || 'Bez popisu'}</p>
                            <div class="mt-auto mb-3">${priceHtml}</div>
                            <div class="position-relative" style="z-index: 2;">${actionBtnHtml}</div>
                        </div>
                    </div>
                </div>`;
        }).join('');

        productsContainer.innerHTML = `<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">${cardsHtml}</div>`;
    }

    async function applyFiltersAjax(resetPriceToMax = false) {
        const formData = new FormData(filterForm);
        if (resetPriceToMax) {
            formData.delete('max_cena');
        }

        const params = new URLSearchParams(formData);
        const url = 'index.php?' + params.toString();

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (!data.success) return;

            const newMin = parseInt(data.cenoveHranice.min, 10) || 0;
            const newMax = parseInt(data.cenoveHranice.max, 10) || 5000;
            const currentVal = resetPriceToMax ? newMax : parseInt(data.aktivniMax, 10);

            priceSlider.min = newMin;
            priceSlider.max = newMax;
            priceSlider.value = currentVal;
            priceValueEl.textContent = currentVal;
            priceMinLabel.textContent = formatCzk(newMin);
            priceMaxLabel.textContent = formatCzk(newMax);

            renderProducts(data.produkty);
            productsCountEl.textContent = formatCountText(data.produkty.length);

            const hasAnyCheckbox = Array.from(checkboxes).some(cb => cb.checked);
            const isPriceFiltered = currentVal < newMax;
            if (resetBtn) {
                resetBtn.classList.toggle('d-none', !(hasAnyCheckbox || isPriceFiltered));
            }

            if (resetPriceToMax) {
                params.delete('max_cena');
            }
            window.history.replaceState({}, '', 'index.php?' + params.toString());
        } catch (err) {
            filterForm.submit();
        }
    }

    if (filterForm && priceSlider) {
        priceSlider.addEventListener('input', function () {
            priceValueEl.textContent = this.value;
        });

        priceSlider.addEventListener('change', function () {
            applyFiltersAjax(false);
        });

        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', function () {
                // Při změně kategorie nebo cílové skupiny přepočítáme rozptyl cen a posuneme posuvník na nové maximum
                applyFiltersAjax(true);
            });
        });

        filterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            applyFiltersAjax(false);
        });
    }

    // 2. Naplnění modálního okna výběru velikosti
    const quickAddModal = document.getElementById('quickAddModal');
    if (!quickAddModal) return;

    const velikostiPodlePohlavi = {
        1: [40, 41, 41.5, 42, 42.5, 43, 44, 45, 46], // Pánské
        2: [36, 37, 37.5, 38, 38.5, 39, 40, 41],     // Dámské
        3: [28, 29, 30, 31, 32, 33, 34, 35]          // Dětské
    };

    quickAddModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        const id = btn.getAttribute('data-id');
        const nazev = btn.getAttribute('data-nazev');
        const img = btn.getAttribute('data-img');
        const cena = btn.getAttribute('data-cena');
        const pohlavi = parseInt(btn.getAttribute('data-pohlavi'), 10) || 1;
        const maxKs = parseInt(btn.getAttribute('data-max'), 10) || 1;

        document.getElementById('qa-id').value = id;
        document.getElementById('qa-nazev').textContent = nazev;
        document.getElementById('qa-cena').textContent = cena;
        document.getElementById('qa-sklad').textContent = '● Skladem k dispozici: ' + maxKs + ' ks';

        const imgEl = document.getElementById('qa-img');
        if (img) {
            imgEl.src = 'uploads/' + img;
            imgEl.alt = nazev;
            imgEl.style.display = 'block';
        } else {
            imgEl.style.display = 'none';
        }

        const pocetInput = document.getElementById('qa-pocet');
        pocetInput.value = 1;
        pocetInput.max = maxKs;

        const container = document.getElementById('qa-velikosti');
        container.innerHTML = '';
        const sizes = velikostiPodlePohlavi[pohlavi] || velikostiPodlePohlavi[1];

        sizes.forEach(function (vel, idx) {
            const safeId = 'qa_vel_' + String(vel).replace('.', '_');

            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.className = 'btn-check';
            radio.name = 'velikost';
            radio.id = safeId;
            radio.value = vel;
            if (idx === 0) radio.checked = true;

            const label = document.createElement('label');
            label.className = 'btn btn-outline-dark';
            label.setAttribute('for', safeId);
            label.textContent = vel;

            container.appendChild(radio);
            container.appendChild(label);
        });
    });
});
</script>