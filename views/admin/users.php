<?php
// Mapování ID rolí na barevné odznaky Bootstrapu
$roleBadges = [
    2 => 'bg-secondary',
    3 => 'bg-info text-dark',
    4 => 'bg-primary',
    5 => 'bg-warning text-dark'
];
?>

<div class="container my-4">
    <!-- Hlavička stránky -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h1 class="h2 mb-0">Správa zákazníků a dodavatelů</h1>
            <span class="badge bg-primary">Administrátorská sekce</span>
        </div>
    </div>

    <!-- Tabulka uživatelů a žádostí o roli dodavatele -->
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 mobile-cards-table">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Uživatelské jméno</th>
                        <th>Jméno a příjmení</th>
                        <th>E-mail</th>
                        <th>Role</th>
                        <th class="text-end">Akce</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($uzivatele as $u): ?>
                        <?php
                            $uRole = (int)$u['id_role'];
                            $cekaNaSchvaleni = ($uRole === 2 && (int)($u['zadost_dodavatel'] ?? 0) === 1);
                            $muzeUpravit = in_array($uRole, [2, 3], true);
                        ?>
                        <tr class="<?= $cekaNaSchvaleni ? 'table-warning' : '' ?>">
                            <td class="text-muted">
                                <span class="me-2">#<?= (int)$u['id'] ?></span>
                                <strong class="text-dark d-md-none"><?= htmlspecialchars($u['uzivatelske_jmeno']) ?></strong>
                                <?php if ($cekaNaSchvaleni): ?>
                                    <span class="badge bg-warning text-dark border border-dark-subtle ms-1 d-md-none">Žádá o dodavatele</span>
                                <?php endif; ?>
                            </td>
                            <td class="d-none d-md-table-cell" data-label="Uživatel">
                                <strong><?= htmlspecialchars($u['uzivatelske_jmeno']) ?></strong>
                                <?php if ($cekaNaSchvaleni): ?>
                                    <div><span class="badge bg-warning text-dark border border-dark-subtle">Žádá o roli dodavatele</span></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Jméno"><?= htmlspecialchars($u['jmeno'] . ' ' . $u['prijmeni']) ?></td>
                            <td data-label="E-mail"><a href="mailto:<?= htmlspecialchars($u['email']) ?>" class="text-break"><?= htmlspecialchars($u['email']) ?></a></td>
                            <td data-label="Role">
                                <?php if ($muzeUpravit): ?>
                                    <form method="POST" action="index.php?page=admin_uzivatele" class="d-inline-block">
                                        <input type="hidden" name="action" value="change_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="id_role" class="form-select form-select-sm" style="width: 145px;" onchange="this.form.submit()">
                                            <option value="2" <?= $uRole === 2 ? 'selected' : '' ?>>Zákazník</option>
                                            <option value="3" <?= $uRole === 3 ? 'selected' : '' ?>>Dodavatel</option>
                                        </select>
                                    </form>
                                <?php else: ?>
                                    <span class="badge <?= $roleBadges[$uRole] ?? 'bg-dark' ?>">
                                        <?= htmlspecialchars($u['role_nazev']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($muzeUpravit): ?>
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <?php if ($cekaNaSchvaleni): ?>
                                            <form method="POST" action="index.php?page=admin_uzivatele">
                                                <input type="hidden" name="action" value="approve_supplier">
                                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-success">✓ Schválit dodavatele</button>
                                            </form>
                                            <form method="POST" action="index.php?page=admin_uzivatele">
                                                <input type="hidden" name="action" value="reject_supplier">
                                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">✕ Zamítnout</button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" action="index.php?page=admin_uzivatele" onsubmit="return confirm('Opravdu chcete odstranit účet <?= htmlspecialchars($u['uzivatelske_jmeno']) ?>?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Smazat</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">Chráněný účet</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>