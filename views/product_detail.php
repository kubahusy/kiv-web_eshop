<?php
// Výpočet výsledné ceny po slevě a zjištění dostupného množství mimo košík
$cena = (float)$produkt['cena'];
$sleva = (int)($produkt['sleva'] ?? 0);
$finalniCena = $sleva > 0 ? $cena * (1 - $sleva / 100) : $cena;
$skladem = (int)$produkt['pocet'];

$vKosiku = 0;
if (!empty($_SESSION['kosik'])) {
    foreach ($_SESSION['kosik'] as $polozka) {
        if ((int)$polozka['id_produktu'] === (int)$produkt['id']) {
            $vKosiku += (int)$polozka['pocet'];
        }
    }
}
$dostupneKs = max(0, $skladem - $vKosiku);
$currentUserId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : 0;
?>

<div class="container my-4">
    <!-- Drobečková navigace -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?page=produkty">Katalog obuvi</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($produkt['nazev']) ?></li>
        </ol>
    </nav>

    <!-- Karta produktu -->
    <div class="card shadow-sm p-4 mb-5">
        <div class="row g-4 align-items-center">
            <!-- Levý sloupec: Fotografie produktu -->
            <div class="col-12 col-md-6 text-center">
                <?php if ($produkt['img']): ?>
                    <img src="uploads/<?= htmlspecialchars($produkt['img']) ?>" 
                         alt="<?= htmlspecialchars($produkt['nazev']) ?>" 
                         class="img-fluid rounded" 
                         style="max-height: 420px; object-fit: contain;">
                <?php endif; ?>
            </div>

            <!-- Pravý sloupec: Informace, výběr velikosti a košík -->
            <div class="col-12 col-md-6">
                <div class="mb-2 d-flex align-items-center flex-wrap gap-2">
                    <span class="badge bg-secondary"><?= htmlspecialchars($produkt['kategorie_nazev'] ?? '') ?></span>
                    <span class="badge bg-info text-dark"><?= htmlspecialchars($produkt['pohlavi_nazev'] ?? '') ?></span>
                    <?php if (($statistikyRecenzi['pocet'] ?? 0) > 0): ?>
                        <a href="#recenze" class="text-decoration-none text-dark ms-1 small fw-semibold">
                            <span class="text-warning">★</span> <?= number_format($statistikyRecenzi['prumer'], 1, ',', ' ') ?> / 5
                            <span class="text-muted fw-normal">(<?= $statistikyRecenzi['pocet'] ?>×)</span>
                        </a>
                    <?php endif; ?>
                </div>

                <h1 class="h2 mb-3"><?= htmlspecialchars($produkt['nazev']) ?></h1>
                <div class="text-muted mb-4"><?= $produkt['popis'] ?></div>

                <!-- Cena a sleva -->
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

    <!-- Sekce hodnocení a recenzí -->
    <div id="recenze" class="mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h4 mb-0">Hodnocení a recenze zákazníků</h2>
            <?php if (($statistikyRecenzi['pocet'] ?? 0) > 0): ?>
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-4 text-warning">★</span>
                    <span class="fw-bold fs-5"><?= number_format($statistikyRecenzi['prumer'], 1, ',', ' ') ?> / 5</span>
                    <span class="text-muted">(celkem <?= $statistikyRecenzi['pocet'] ?> <?= $statistikyRecenzi['pocet'] === 1 ? 'recenze' : ($statistikyRecenzi['pocet'] <= 4 ? 'recenze' : 'recenzí') ?>)</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Formulář nebo stav možnosti přidat recenzi -->
        <?php if ($muzeRecenzovat): ?>
            <div class="card shadow-sm mb-4 border-primary">
                <div class="card-body">
                    <h3 class="h5 card-title mb-3">Napsat recenzi k zakoupenému produktu</h3>
                    <form method="POST" action="index.php?page=pridat_recenzi">
                        <input type="hidden" name="id_produktu" value="<?= (int)$produkt['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold d-block">Počet hvězdiček:</label>
                            <div class="btn-group" role="group" aria-label="Hodnocení hvězdičkami">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <input type="radio" class="btn-check" name="hodnoceni" id="star_<?= $i ?>" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?> required>
                                    <label class="btn btn-outline-warning text-dark fw-semibold" for="star_<?= $i ?>">
                                        <?= $i ?> ★
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="komentar" class="form-label fw-bold">Vaše zkušenost s obuví <span class="text-muted fw-normal">(volitelné)</span>:</label>
                            <textarea class="form-control" id="komentar" name="komentar" rows="3" placeholder="Jak boty sedí, jak jsou pohodlné, kvalita zpracování..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Odeslat recenzi</button>
                    </form>
                </div>
            </div>
        <?php elseif ($currentUserId > 0 && $uzRecenzoval): ?>
            <div class="alert alert-light border mb-4">
                ✓ Tento produkt jste již ohodnotili. Děkujeme za vaši zpětnou vazbu!
            </div>
        <?php elseif ($currentUserId > 0): ?>
            <div class="alert alert-light border text-muted mb-4">
                Recenzi mohou přidat pouze zákazníci, kteří si tento model zakoupili.
            </div>
        <?php else: ?>
            <div class="alert alert-light border text-muted mb-4">
                Pro přidání recenze nebo hodnocení komentářů se prosím <a href="index.php?page=login">přihlaste</a>.
            </div>
        <?php endif; ?>

        <!-- Výpis existujících recenzí -->
        <?php if (empty($recenze)): ?>
            <div class="card shadow-sm">
                <div class="card-body text-center text-muted py-4">
                    Zatím nikdo nenapsal žádnou recenzi. Buďte první, kdo se podělí o zkušenost po nákupu!
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($recenze as $rec): ?>
                    <?php
                        $recId = (int)$rec['id'];
                        $hvezdy = (int)$rec['hodnoceni'];
                        $mujHlas = $rec['muj_hlas'] ?? null;
                        $jeMoje = ($currentUserId > 0 && (int)$rec['id_uzivatele'] === $currentUserId);
                        $muzeHlasovat = ($currentUserId > 0 && !$jeMoje);
                    ?>
                    <div class="card shadow-sm" id="recenze-<?= $recId ?>">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="fw-bold me-2"><?= htmlspecialchars($rec['uzivatelske_jmeno']) ?></span>
                                    <div class="text-warning fs-5 lh-1 mt-1" role="img" aria-label="Hodnocení <?= $hvezdy ?> z 5">
                                        <?= str_repeat('★', $hvezdy) ?><span class="text-muted opacity-25"><?= str_repeat('★', 5 - $hvezdy) ?></span>
                                    </div>
                                </div>
                                <small class="text-muted"><?= date('d. m. Y H:i', strtotime($rec['datum_a_cas'])) ?></small>
                            </div>

                            <?php if (!empty($rec['komentar'])): ?>
                                <p class="card-text mb-3"><?= nl2br(htmlspecialchars($rec['komentar'])) ?></p>
                            <?php endif; ?>

                            <!-- Hlasování o užitečnosti recenze -->
                            <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top vote-box" data-review-id="<?= $recId ?>">
                                <span class="text-muted small me-1">Byla tato recenze užitečná?</span>

                                <?php if ($muzeHlasovat): ?>
                                    <form method="POST" action="index.php?page=hlasovat_recenze" class="d-inline vote-form">
                                        <input type="hidden" name="id_produktu" value="<?= (int)$produkt['id'] ?>">
                                        <input type="hidden" name="id_recenze" value="<?= $recId ?>">
                                        <input type="hidden" name="hlas" value="like">
                                        <button type="submit" class="btn btn-sm like-btn <?= $mujHlas === 'like' ? 'btn-success' : 'btn-outline-success' ?> d-inline-flex align-items-center gap-1" title="Užitečné">
                                            <span>👍</span>
                                            <span class="vote-count"><?= (int)$rec['likes'] ?></span>
                                        </button>
                                    </form>

                                    <form method="POST" action="index.php?page=hlasovat_recenze" class="d-inline vote-form">
                                        <input type="hidden" name="id_produktu" value="<?= (int)$produkt['id'] ?>">
                                        <input type="hidden" name="id_recenze" value="<?= $recId ?>">
                                        <input type="hidden" name="hlas" value="dislike">
                                        <button type="submit" class="btn btn-sm dislike-btn <?= $mujHlas === 'dislike' ? 'btn-danger' : 'btn-outline-danger' ?> d-inline-flex align-items-center gap-1" title="Neužitečné">
                                            <span>👎</span>
                                            <span class="vote-count"><?= (int)$rec['dislikes'] ?></span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" disabled
                                            title="<?= $jeMoje ? 'Nemůžete hodnotit vlastní recenzi' : 'Pro hlasování se přihlaste' ?>">
                                        <span>👍</span>
                                        <span><?= (int)$rec['likes'] ?></span>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" disabled
                                            title="<?= $jeMoje ? 'Nemůžete hodnotit vlastní recenzi' : 'Pro hlasování se přihlaste' ?>">
                                        <span>👎</span>
                                        <span><?= (int)$rec['dislikes'] ?></span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- AJAX skript pro hlasování u recenzí bez znovunačtení stránky -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.vote-form').forEach(function (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const box = form.closest('.vote-box');
            const likeBtn = box.querySelector('.like-btn');
            const dislikeBtn = box.querySelector('.dislike-btn');
            const formData = new FormData(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                const data = await response.json();

                if (!data.success) {
                    alert(data.error || 'Chyba při hlasování.');
                    return;
                }

                likeBtn.querySelector('.vote-count').textContent = data.likes;
                dislikeBtn.querySelector('.vote-count').textContent = data.dislikes;

                likeBtn.classList.toggle('btn-success', data.muj_hlas === 'like');
                likeBtn.classList.toggle('btn-outline-success', data.muj_hlas !== 'like');

                dislikeBtn.classList.toggle('btn-danger', data.muj_hlas === 'dislike');
                dislikeBtn.classList.toggle('btn-outline-danger', data.muj_hlas !== 'dislike');
            } catch (err) {
                form.submit();
            }
        });
    });
});
</script>