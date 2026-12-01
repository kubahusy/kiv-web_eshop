<div class="container my-5" style="max-width: 450px;">
    <div class="card shadow-sm p-4">
        <!-- Hlavička přihlašovacího formuláře -->
        <h1 class="h3 mb-4 text-center">Přihlášení</h1>

        <!-- Chybová hláška při neúspěšném přihlášení -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Přihlašovací formulář -->
        <form method="POST" action="index.php?page=login">
            <div class="mb-3">
                <label for="login" class="form-label fw-bold">Uživatelské jméno nebo e-mail</label>
                <input type="text" class="form-control" id="login" name="login" required autofocus>
            </div>
            <div class="mb-3">
                <label for="heslo" class="form-label fw-bold">Heslo</label>
                <input type="password" class="form-control" id="heslo" name="heslo" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Přihlásit se</button>
        </form>

        <hr class="my-4">
        <p class="text-center text-muted small mb-0">
            Ještě nemáte účet? <a href="index.php?page=register">Zaregistrujte se</a>
        </p>
    </div>
</div>