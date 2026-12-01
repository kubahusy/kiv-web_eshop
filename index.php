<?php
/**
 * Vstupní bod (Front Controller) webové aplikace E-shop s obuví.
 *
 * Inicializuje session, registruje PSR-4 autoloader pro jmenný prostor App\,
 * navazuje spojení s databází a směruje příchozí HTTP požadavky na příslušné kontrolery.
 *
 * @package App
 * @author  Jakub Husák
 */

session_start();
define('ROOT_DIR', __DIR__);

// Automatické načítání tříd podle jmenného prostoru App\Models a App\Controllers
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $parts = explode('\\', $relativeClass);
    $parts[0] = strtolower($parts[0]); // Models -> models, Controllers -> controllers
    $file = ROOT_DIR . '/' . implode('/', $parts) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Models\DatabaseModel;
use App\Controllers\ProductController;
use App\Controllers\CartController;
use App\Controllers\UserController;
use App\Controllers\SupplierController;
use App\Controllers\AdminController;
use App\Controllers\SuperAdminController;

// Inicializace databázového připojení
$database = new DatabaseModel();
$db = $database->connect();

// Směrování požadavků podle GET parametru 'page'
$page = $_GET['page'] ?? 'produkty';

switch ($page) {
    case 'produkty':
        (new ProductController($db))->index();
        break;
    case 'produkt':
        (new ProductController($db))->detail();
        break;
    case 'pridat_recenzi':
        (new ProductController($db))->addReview();
        break;
    case 'hlasovat_recenze':
        (new ProductController($db))->voteReview();
        break;
    case 'kosik':
        (new CartController($db))->handleRequest();
        break;
    case 'login':
        (new UserController($db))->login();
        break;
    case 'register':
        (new UserController($db))->register();
        break;
    case 'logout':
        (new UserController($db))->logout();
        break;
    case 'profil':
        (new UserController($db))->profile();
        break;
    case 'smazat_ucet':
        (new UserController($db))->deleteAccount();
        break;
    case 'moje_objednavky':
        (new UserController($db))->orders();
        break;
    case 'dodavatel_produkty':
        (new SupplierController($db))->products();
        break;
    case 'dodavatel_produkt_form':
        (new SupplierController($db))->productForm();
        break;
    case 'dodavatel_objednavky':
        (new SupplierController($db))->orders();
        break;
    case 'admin_recenze':
        (new AdminController($db))->reviews();
        break;
    case 'admin_uzivatele':
        (new AdminController($db))->users();
        break;
    case 'superadmin_uzivatele':
        (new SuperAdminController($db))->users();
        break;
    default:
        (new ProductController($db))->index();
        break;
}