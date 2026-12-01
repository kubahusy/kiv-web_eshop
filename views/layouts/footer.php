</div>

    <!-- Patička stránky -->
    <footer class="text-center text-muted mt-5 py-4 border-top">
        <p class="mb-0">&copy; 2026 Husák Jakub - KIV/WEB Semestrální práce</p>
    </footer>

    <!-- Modální okno po úspěšném přidání produktu do košíku -->
    <?php if (!empty($_SESSION['added_to_cart_modal'])): ?>
        <?php $modalItem = $_SESSION['added_to_cart_modal']; ?>
        <?php unset($_SESSION['added_to_cart_modal']); ?>

        <div class="modal fade" id="addedToCartModal" tabindex="-1" role="dialog" aria-labelledby="addedToCartModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow">
                    <div class="modal-header bg-success text-white">
                        <h2 class="modal-title h5 d-flex align-items-center gap-2" id="addedToCartModalLabel">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                            </svg>
                            <span>Zboží bylo přidáno do košíku</span>
                        </h2>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Zavřít"></button>
                    </div>

                    <div class="modal-body">
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($modalItem['img'])): ?>
                                <img src="uploads/<?= htmlspecialchars($modalItem['img']) ?>" 
                                     alt="<?= htmlspecialchars($modalItem['nazev']) ?>" 
                                     class="rounded border p-1" 
                                     style="width: 80px; height: 80px; object-fit: cover;">
                            <?php endif; ?>
                            <div>
                                <div class="mb-1 fw-bold"><?= htmlspecialchars($modalItem['nazev']) ?></div>
                                <div class="text-muted small">
                                    Velikost: <strong><?= htmlspecialchars((string)$modalItem['velikost']) ?></strong> | 
                                    Počet: <strong><?= (int)$modalItem['pocet'] ?> ks</strong>
                                </div>
                                <div class="text-primary fw-bold mt-1">
                                    <?= number_format($modalItem['cena'] * $modalItem['pocet'], 0, ',', ' ') ?> Kč
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer d-flex justify-content-between">
                        <a href="index.php?page=produkty" class="btn btn-outline-secondary">
                            &larr; Zpět do katalogu
                        </a>
                        <a href="index.php?page=kosik" class="btn btn-primary">
                            Přejít do košíku &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('addedToCartModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const cartModal = new bootstrap.Modal(modalEl);
                    cartModal.show();
                }
            });
        </script>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>