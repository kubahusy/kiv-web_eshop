<div class="container my-4" style="max-width: 900px;">
    <!-- Hlavička formuláře -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0"><?= $isEdit ? 'Upravit produkt' : 'Nový produkt' ?></h1>
        <a href="index.php?page=dodavatel_produkty" class="btn btn-outline-secondary">← Zpět na seznam produktů</a>
    </div>

    <!-- Chybová hláška validace -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Formulář pro vytvoření nebo úpravu produktu -->
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form method="POST"
                  action="index.php?page=dodavatel_produkt_form<?= $isEdit ? '&id=' . (int)$productId : '' ?>"
                  enctype="multipart/form-data"
                  id="product-form">

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="nazev" class="form-label fw-bold">Název obuvi *</label>
                        <input type="text" class="form-control" id="nazev" name="nazev" maxlength="100"
                               value="<?= htmlspecialchars($formData['nazev']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="id_kategorie" class="form-label fw-bold">Kategorie *</label>
                        <select class="form-select" id="id_kategorie" name="id_kategorie" required>
                            <option value="" disabled <?= empty($formData['id_kategorie']) ? 'selected' : '' ?>>-- Vyberte --</option>
                            <?php foreach ($kategorie as $kat): ?>
                                <option value="<?= (int)$kat['id'] ?>" <?= (int)$kat['id'] === (int)$formData['id_kategorie'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kat['nazev']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="id_pohlavi" class="form-label fw-bold">Cílová skupina *</label>
                        <select class="form-select" id="id_pohlavi" name="id_pohlavi" required>
                            <option value="" disabled <?= empty($formData['id_pohlavi']) ? 'selected' : '' ?>>-- Vyberte --</option>
                            <?php foreach ($pohlavi as $pohl): ?>
                                <option value="<?= (int)$pohl['id'] ?>" <?= (int)$pohl['id'] === (int)$formData['id_pohlavi'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pohl['nazev']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="cena" class="form-label fw-bold">Základní cena (Kč) *</label>
                        <input type="number" step="0.01" min="1" class="form-control" id="cena" name="cena"
                               value="<?= htmlspecialchars((string)$formData['cena']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="sleva" class="form-label fw-bold">Sleva (%)</label>
                        <input type="number" min="0" max="99" class="form-control" id="sleva" name="sleva"
                               value="<?= (int)$formData['sleva'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="pocet" class="form-label fw-bold">Počet párů skladem *</label>
                        <input type="number" min="0" class="form-control" id="pocet" name="pocet"
                               value="<?= (int)$formData['pocet'] ?>" required>
                    </div>
                </div>

                <!-- WYSIWYG editor pro popis produktu -->
                <div class="mb-4">
                    <label class="form-label fw-bold">Podrobný popis produktu *</label>
                    <div id="quill-editor" style="height: 200px; background: #fff;"><?= $formData['popis'] ?></div>
                    <input type="hidden" name="popis" id="popis-hidden">
                    <div class="form-text">Můžete použít tučné písmo, kurzívu, podtržení i odrážkové seznamy.</div>
                </div>

                <!-- Nahrání fotografie produktu -->
                <div class="mb-4">
                    <label for="img" class="form-label fw-bold">
                        Fotografie produktu <?= $isEdit ? '(nechte prázdné, pokud chcete ponechat stávající)' : '*' ?>
                    </label>
                    <input type="file" class="form-control" id="img" name="img" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $isEdit ? '' : 'required' ?>>
                    <div class="form-text">Podporované formáty: JPG, PNG, WEBP (max. 5 MB).</div>

                    <?php if (!empty($formData['img'])): ?>
                        <div class="mt-3 d-flex align-items-center gap-3">
                            <img src="uploads/<?= htmlspecialchars($formData['img']) ?>" alt="Aktuální foto" class="rounded border" style="height: 90px; object-fit: cover;">
                            <span class="text-muted small">Aktuální soubor: <code><?= htmlspecialchars($formData['img']) ?></code></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dodavatel_produkty" class="btn btn-outline-secondary">Zrušit</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <?= $isEdit ? 'Uložit změny' : 'Přidat produkt' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Inicializace WYSIWYG editoru Quill -->
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const quill = new Quill('#quill-editor', {
        theme: 'snow',
        placeholder: 'Popište materiál, určení a vlastnosti obuvi...',
        modules: {
            toolbar: [
                [{ 'header': [3, 4, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                ['clean']
            ]
        }
    });

    const form = document.getElementById('product-form');
    const hiddenInput = document.getElementById('popis-hidden');

    form.addEventListener('submit', function () {
        hiddenInput.value = quill.root.innerHTML;
    });
});
</script>