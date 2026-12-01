<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <?php
    // Výpočet celkového počtu párů v košíku a zjištění aktuální role a stránky
    $pocetVKosiku = 0;
    if (!empty($_SESSION['kosik'])) {
        foreach ($_SESSION['kosik'] as $polozka) {
            $pocetVKosiku += (int)$polozka['pocet'];
        }
    }
    $roleId = (int)($_SESSION['user']['id_role'] ?? 1);
    $currentPage = $_GET['page'] ?? 'produkty';
    ?>

    <!-- Hlavní navigační lišta -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php?page=produkty">
                <img src="uploads/logo.png" alt="E-shop" height="36">
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Přepnout navigaci">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($currentPage, ['produkty', 'produkt'], true) ? 'active' : '' ?>" 
                           href="index.php?page=produkty">Katalog bot</a>
                    </li>

                    <!-- Sekce pro roli Dodavatel (role 3) -->
                    <?php if ($roleId === 3): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= in_array($currentPage, ['dodavatel_produkty', 'dodavatel_produkt_form'], true) ? 'active link-offset-4' : '' ?>" 
                               href="index.php?page=dodavatel_produkty">Správa bot</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dodavatel_objednavky' ? 'active link-offset-4' : '' ?>" 
                               href="index.php?page=dodavatel_objednavky">Objednávky</a>
                        </li>
                    <?php endif; ?>

                    <!-- Sekce pro roli Administrátor (role 4) -->
                    <?php if ($roleId === 4): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'admin_recenze' ? 'active link-offset-4' : '' ?>" 
                               href="index.php?page=admin_recenze">Recenze</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'admin_uzivatele' ? 'active link-offset-4' : '' ?>" 
                               href="index.php?page=admin_uzivatele">Uživatelé</a>
                        </li>
                    <?php endif; ?>

                    <!-- Sekce pro roli Superadmin (role 5) -->
                    <?php if ($roleId === 5): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'superadmin_uzivatele' ? 'active link-offset-4' : '' ?>" 
                               href="index.php?page=superadmin_uzivatele">Správa uživatelů</a>
                        </li>
                    <?php endif; ?>

                    <!-- Uživatelské menu / Přihlášení a registrace -->
                    <?php if (!empty($_SESSION['user'])): ?>
                        <?php
                            $roleLabels = [
                                3 => ['text' => 'Dodavatel', 'class' => 'bg-info text-dark'],
                                4 => ['text' => 'Admin', 'class' => 'bg-primary'],
                                5 => ['text' => 'Superadmin', 'class' => 'bg-warning text-dark'],
                            ];
                        ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-1 <?= in_array($currentPage, ['moje_objednavky', 'profil'], true) ? 'active' : '' ?>" 
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0m4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4m-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10s-3.516.68-4.168 1.332c-.678.678-.83 1.418-.832 1.664z"/>
                                </svg>
                                <span><?= htmlspecialchars($_SESSION['user']['uzivatelske_jmeno']) ?></span>
                                <?php if (isset($roleLabels[$roleId])): ?>
                                    <span class="badge <?= $roleLabels[$roleId]['class'] ?> ms-1" style="font-size: 0.7rem;">
                                        <?= $roleLabels[$roleId]['text'] ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item <?= $currentPage === 'moje_objednavky' ? 'active' : '' ?>" 
                                       href="index.php?page=moje_objednavky">Moje objednávky</a>
                                </li>
                                <li>
                                    <a class="dropdown-item <?= $currentPage === 'profil' ? 'active' : '' ?>" 
                                       href="index.php?page=profil">Můj profil</a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="index.php?page=logout">Odhlásit se</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'login' ? 'active' : '' ?>" 
                               href="index.php?page=login">Přihlásit se</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn <?= $currentPage === 'register' ? 'btn-light text-dark' : 'btn-outline-light' ?> btn-sm" 
                               href="index.php?page=register">Registrace</a>
                        </li>
                    <?php endif; ?>

                    <!-- Ikona nákupního košíku -->
                    <li class="nav-item ms-lg-1">
                        <a class="nav-link position-relative d-inline-flex align-items-center <?= $currentPage === 'kosik' ? 'active' : '' ?>" 
                           href="index.php?page=kosik" title="Nákupní košík" aria-label="Nákupní košík">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                            </svg>
                            <?php if ($pocetVKosiku > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.7rem;">
                                    <?= $pocetVKosiku ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hlavní kontejner obsahu a globální flash zprávy -->
    <div class="container flex-grow-1">
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['flash_error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zavřít"></button>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['flash_success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zavřít"></button>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>