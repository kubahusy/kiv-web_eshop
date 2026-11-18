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
        $filters = [
            'kategorie' => $_GET['kategorie'] ?? [],
            'pohlavi' => $_GET['pohlavi'] ?? [],
            'max_cena' => $_GET['max_cena'] ?? null
        ];

        $data = [
            'produkty' => $this->productModel->getFilteredProducts($filters),
            'kategorieSeznam' => $this->productModel->getCategories(),
            'pohlaviSeznam' => $this->productModel->getGenders(),
            'cenoveHranice' => $this->productModel->getPriceBounds()
        ];

        $this->render('products', $data);
    }

    public function detail() {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $produkt = $this->productModel->getProductById($id);

        if (!$produkt) {
            header('Location: index.php?page=produkty');
            exit;
        }

        // Velikosti podle cílové skupiny (3 = Dětské, 2 = Dámské, 1 = Pánské)
        if ((int)$produkt['id_pohlavi'] === 3) {
            $velikosti = [28, 29, 30, 31, 32, 33, 34, 35];
        } elseif ((int)$produkt['id_pohlavi'] === 2) {
            $velikosti = [36, 37, 37.5, 38, 38.5, 39, 40, 41];
        } else {
            $velikosti = [40, 41, 41.5, 42, 42.5, 43, 44, 45, 46];
        }

        $this->render('product_detail', [
            'produkt' => $produkt,
            'velikosti' => $velikosti
        ]);
    }
}