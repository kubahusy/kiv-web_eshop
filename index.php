<?php
session_start();
define('ROOT_DIR', __DIR__);

require_once ROOT_DIR . '/models/DatabaseModel.php';
$database = new DatabaseModel();
$db = $database->connect();

require_once ROOT_DIR . '/controllers/ProductController.php';

$page = $_GET['page'] ?? 'produkty';

switch ($page) {
    case 'produkty':
        $controller = new ProductController($db);
        $controller->index();
        break;
    case 'produkt':
        $productController = new ProductController($db);
        $productController->detail();
        break;
    case 'kosik':
        require_once ROOT_DIR . '/controllers/CartController.php';
        $cartController = new CartController($db);
        $cartController->handleRequest();
        break;
    case 'login':
        require_once ROOT_DIR . '/controllers/UserController.php';
        (new UserController($db))->login();
        break;
    case 'register':
        require_once ROOT_DIR . '/controllers/UserController.php';
        (new UserController($db))->register();
        break;
    case 'logout':
        require_once ROOT_DIR . '/controllers/UserController.php';
        (new UserController($db))->logout();
        break;
    case 'profil':
        require_once ROOT_DIR . '/controllers/UserController.php';
        (new UserController($db))->profile();
        break;
    case 'moje_objednavky':
        require_once ROOT_DIR . '/controllers/UserController.php';
        (new UserController($db))->orders();
        break;
    case 'dodavatel_produkty':
        require_once ROOT_DIR . '/controllers/SupplierController.php';
        (new SupplierController($db))->products();
        break;
    case 'dodavatel_produkt_form':
        require_once ROOT_DIR . '/controllers/SupplierController.php';
        (new SupplierController($db))->productForm();
        break;
    case 'dodavatel_objednavky':
        require_once ROOT_DIR . '/controllers/SupplierController.php';
        (new SupplierController($db))->orders();
        break;
    case 'superadmin_uzivatele':
        require_once ROOT_DIR . '/controllers/SuperAdminController.php';
        (new SuperAdminController($db))->users();
        break;
    case 'pridat_recenzi':
        $productController = new ProductController($db);
        $productController->addReview();
        break;
    case 'hlasovat_recenze':
        $productController = new ProductController($db);
        $productController->voteReview();
        break;
    case 'admin_recenze':
        require_once ROOT_DIR . '/controllers/AdminController.php';
        (new AdminController($db))->reviews();
        break;
    case 'admin_uzivatele':
        require_once ROOT_DIR . '/controllers/AdminController.php';
        (new AdminController($db))->users();
        break;
    case 'smazat_ucet':
        require_once ROOT_DIR . '/controllers/UserController.php';
        (new UserController($db))->deleteAccount();
        break;
    default:
        $controller = new ProductController($db);
        $controller->index();
        break;
}