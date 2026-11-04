<?php
require_once ROOT_DIR . '/models/ProductModel.php';

class ProductController {
    private ProductModel $productModel;

    public function __construct(?PDO $db) {
        $this->productModel = new ProductModel($db);
    }

    public function render(string $viewName, array $data = []) {
        extract($data);
        include ROOT_DIR . '/views/layouts/header.php';
        include ROOT_DIR . '/views/' . $viewName . '.php';
        include ROOT_DIR . '/views/layouts/footer.php';
    }

    public function index() {
        // Veškeré filtry získáme z GET požadavku
        $filters = [
            'kategorie' => $_GET['kategorie'] ?? [],
            'pohlavi' => $_GET['pohlavi'] ?? [],
            'max_cena' => $_GET['max_cena'] ?? null
        ];

        $data = [
            'produkty' => $this->productModel->getFilteredProducts($filters),
            'kategorieSeznam' => $this->productModel->getCategories(),
            'pohlaviSeznam' => $this->productModel->getGenders()
        ];

        $this->render('products', $data);
    }
}