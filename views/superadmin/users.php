<div class="container my-4">
    <!-- Hlavička stránky -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h1 class="h2 mb-0">Správa uživatelů</h1>
            <span class="badge bg-danger">Superadmin panel</span>
        </div>
        <button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#addUserCollapse" aria-expanded="<?= $openAddForm ? 'true' : 'false' ?>">
            + Přidat uživatele
        </button>
    </div>

    <!-- Notifikační hlášky -->
    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zavřít"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zavřít"></button>
        </div>
    <?php endif; ?>

    <!-- Rozbalovací formulář pro vytvoření nového uživatele -->
    <div class="collapse <?= $openAddForm ? 'show' : '' ?> mb-4" id="addUserCollapse">
        <div class="card shadow-sm border-success">
            <div class="card-header bg-success text-white fw-bold">
                Nový uživatelský účet
            </div>
            <div class="card-body">
                <form method="POST" action="index.php?page=superadmin_uzivatele">
                    <input type="hidden" name="action" value="add_user">

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label for="sa_username" class="form-label fw-bold small">Uživatelské jméno *</label>
                            <input type="text" id="sa_username" class="form-control" name="uzivatelske_jmeno" 
                                   value="<?= htmlspecialchars($old['uzivatelske_jmeno'] ?? '') ?>" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="sa_email" class="form-label fw-bold small">E-mail *</label>
                            <input type="email" id="sa_email" class="form-control" name="email" 
                                   value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="sa_role" class="form-label fw-bold small">Role *</label>
                            <select id="sa_role" name="id_role" class="form-select">
                                <?php foreach ($roleSeznam as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>" <?= (int)$r['id'] === (int)($old['id_role'] ?? 2) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r['nazev']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label for="sa_jmeno" class="form-label fw-bold small">Jméno *</label>
                            <input type="text" id="sa_jmeno" class="form-control" name="jmeno" 
                                   value="<?= htmlspecialchars($old['jmeno'] ?? '') ?>" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="sa_prijmeni" class="form-label fw-bold small">Příjmení *</label>
                            <input type="text" id="sa_prijmeni" class="form-control" name="prijmeni" 
                                   value="<?= htmlspecialchars($old['prijmeni'] ?? '') ?>" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="sa_heslo" class="form-label fw-bold small">Heslo (min. 6 znaků) *</label>
                            <input type="password" id="sa_heslo" class="form-control" name="heslo" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Adresa <span class="text-muted fw-normal">(volitelné)</span></label>
                        <div class="row g-2">
                            <div class="col-12 col-sm-8 col-md-4">
                                <input type="text" class="form-control" name="ulice" placeholder="Ulice" 
                                       value="<?= htmlspecialchars($old['ulice'] ?? '') ?>">
                            </div>
                            <div class="col-12 col-sm-4 col-md-2">
                                <input type="text" class="form-control" name="cp" placeholder="Č.p." 
                                       value="<?= htmlspecialchars($old['cp'] ?? '') ?>">
                            </div>
                            <div class="col-12 col-sm-8 col-md-4">
                                <input type="text" class="form-control" name="mesto" placeholder="Město" 
                                       value="<?= htmlspecialchars($old['mesto'] ?? '') ?>">
                            </div>
                            <div class="col-12 col-sm-4 col-md-2">
                                <input type="text" class="form-control" name="psc" placeholder="PSČ" maxlength="6" 
                                       value="<?= htmlspecialchars($old['psc'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#addUserCollapse">Zrušit</button>
                        <button type="submit" class="btn btn-success">Vytvořit uživatele</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabulka všech uživatelských účtů v systému -->
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 mobile-cards-table">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Uživatelské jméno</th>
                        <th>Jméno a příjmení</th>
                        <th>E-mail</th>
                        <th>Adresa</th>
                        <th style="width: 210px;">Role</th>
                        <th class="text-end">Akce</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($uzivatele as $u): ?>
                        <?php $isSelf = ((int)$u['id'] === $currentUserId); ?>
                        <tr>
                            <td class="text-muted">
                                <span class="me-2">#<?= (int)$u['id'] ?></span>
                                <strong class="text-dark d-md-none"><?= htmlspecialchars($u['uzivatelske_jmeno']) ?></strong>
                                <?php if ($isSelf): ?>
                                    <span class="badge bg-secondary ms-1 d-md-none">Vy</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold d-none d-md-table-cell" data-label="Uživatel">
                                <?= htmlspecialchars($u['uzivatelske_jmeno']) ?>
                                <?php if ($isSelf): ?>
                                    <span class="badge bg-secondary ms-1">Vy</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Jméno"><?= htmlspecialchars($u['jmeno'] . ' ' . $u['prijmeni']) ?></td>
                            <td data-label="E-mail"><a href="mailto:<?= htmlspecialchars($u['email']) ?>" class="text-break"><?= htmlspecialchars($u['email']) ?></a></td>
                            <td data-label="Adresa" class="small text-muted"><?= htmlspecialchars($u['adresa'] ?? '—') ?></td>
                            <td data-label="Role">
                                <?php if ($isSelf): ?>
                                    <span class="badge bg-danger"><?= htmlspecialchars($u['role_nazev']) ?></span>
                                <?php else: ?>
                                    <form method="POST" action="index.php?page=superadmin_uzivatele" class="d-inline-block">
                                        <input type="hidden" name="action" value="change_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="id_role" class="form-select form-select-sm" style="width: 175px;" onchange="this.form.submit()">
                                            <?php foreach ($roleSeznam as $r): ?>
                                                <option value="<?= (int)$r['id'] ?>" <?= (int)$r['id'] === (int)$u['id_role'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($r['nazev']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (!$isSelf): ?>
                                    <form method="POST" action="index.php?page=superadmin_uzivatele" onsubmit="return confirm('Opravdu chcete smazat uživatele <?= htmlspecialchars($u['uzivatelske_jmeno']) ?>?');">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Smazat</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>