<?php
define('ROOT_DIR', __DIR__);

require_once ROOT_DIR . '/models/DatabaseModel.php';
$database = new DatabaseModel();
$db = $database->connect();

require_once ROOT_DIR . '/controllers/HomeController.php';
require_once ROOT_DIR . '/controllers/ProductController.php';

$page = $_GET['page'] ?? 'home';

switch ($page) {
    case 'produkty':
        $controller = new ProductController($db);
        $controller->index();
        break;
        
    case 'home':
    default:
        $controller = new HomeController();
        $controller->index();
        break;
}