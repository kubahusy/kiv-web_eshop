<div class="container my-4">
    <!-- Hlavička stránky -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h1 class="h2 mb-0">Moderování recenzí</h1>
            <span class="badge bg-primary">Administrátorská sekce</span>
        </div>
        <span class="text-muted">Celkem recenzí: <?= count($recenze) ?></span>
    </div>

    <?php if (empty($recenze)): ?>
        <!-- Stav bez vytvořených recenzí -->
        <div class="alert alert-info">V databázi zatím nejsou žádné recenze.</div>
    <?php else: ?>
        <!-- Tabulka všech recenzí v systému -->
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 mobile-cards-table">
                    <thead class="table-dark">
                        <tr>
                            <th>Produkt</th>
                            <th>Autor</th>
                            <th>Hodnocení</th>
                            <th>Komentář</th>
                            <th>Hlasy</th>
                            <th>Datum</th>
                            <th class="text-end">Akce</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recenze as $rec): ?>
                            <?php $hvezdy = (int)$rec['hodnoceni']; ?>
                            <tr>
                                <td>
                                    <a href="index.php?page=produkt&id=<?= (int)$rec['id_produktu'] ?>#recenze-<?= (int)$rec['id'] ?>" class="d-inline-flex align-items-center gap-2 fw-semibold text-decoration-none text-dark">
                                        <?php if (!empty($rec['produkt_img'])): ?>
                                            <img src="uploads/<?= htmlspecialchars($rec['produkt_img']) ?>" alt="" class="rounded border flex-shrink-0" style="width: 42px; height: 42px; object-fit: cover;">
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($rec['produkt_nazev']) ?></span>
                                    </a>
                                </td>
                                <td data-label="Autor"><strong><?= htmlspecialchars($rec['uzivatelske_jmeno']) ?></strong></td>
                                <td data-label="Hodnocení" class="text-warning text-nowrap">
                                    <?= str_repeat('★', $hvezdy) ?><span class="text-muted opacity-25"><?= str_repeat('★', 5 - $hvezdy) ?></span>
                                </td>
                                <td data-label="Komentář" style="max-width: 340px;">
                                    <?php if (!empty($rec['komentar'])): ?>
                                        <div class="small"><?= nl2br(htmlspecialchars($rec['komentar'])) ?></div>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">Bez komentáře</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Hlasy" class="text-nowrap small">
                                    <div>
                                        <span class="text-success fw-semibold">👍 <?= (int)$rec['likes'] ?></span>
                                        <span class="text-muted mx-1">/</span>
                                        <span class="text-danger fw-semibold">👎 <?= (int)$rec['dislikes'] ?></span>
                                    </div>
                                </td>
                                <td data-label="Datum" class="small text-muted text-nowrap">
                                    <?= date('d. m. Y H:i', strtotime($rec['datum_a_cas'])) ?>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="index.php?page=admin_recenze" onsubmit="return confirm('Opravdu chcete trvale smazat tuto recenzi od uživatele <?= htmlspecialchars($rec['uzivatelske_jmeno']) ?>?');">
                                        <input type="hidden" name="action" value="delete_review">
                                        <input type="hidden" name="review_id" value="<?= (int)$rec['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Smazat</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>