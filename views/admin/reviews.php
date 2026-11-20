<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex align-items-center gap-3">
            <h2 class="mb-0">Moderování recenzí</h2>
            <span class="badge bg-primary">Administrátorská sekce</span>
        </div>
        <span class="text-muted">Celkem recenzí: <?= count($recenze) ?></span>
    </div>

    <?php if (empty($recenze)): ?>
        <div class="alert alert-info">V databázi zatím nejsou žádné recenze.</div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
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
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($rec['produkt_img'])): ?>
                                            <img src="uploads/<?= htmlspecialchars($rec['produkt_img']) ?>" alt="" class="rounded border" style="width: 42px; height: 42px; object-fit: cover;">
                                        <?php endif; ?>
                                        <a href="index.php?page=produkt&id=<?= (int)$rec['id_produktu'] ?>#recenze-<?= (int)$rec['id'] ?>" class="fw-semibold text-decoration-none text-dark">
                                            <?= htmlspecialchars($rec['produkt_nazev']) ?>
                                        </a>
                                    </div>
                                </td>
                                <td><strong><?= htmlspecialchars($rec['uzivatelske_jmeno']) ?></strong></td>
                                <td class="text-warning text-nowrap">
                                    <?= str_repeat('★', $hvezdy) ?><span class="text-muted opacity-25"><?= str_repeat('★', 5 - $hvezdy) ?></span>
                                </td>
                                <td style="max-width: 340px;">
                                    <div class="small"><?= nl2br(htmlspecialchars($rec['komentar'])) ?></div>
                                </td>
                                <td class="text-nowrap small">
                                    <span class="text-success fw-semibold">👍 <?= (int)$rec['likes'] ?></span>
                                    <span class="text-muted mx-1">/</span>
                                    <span class="text-danger fw-semibold">👎 <?= (int)$rec['dislikes'] ?></span>
                                </td>
                                <td class="small text-muted text-nowrap">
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