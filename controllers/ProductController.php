<?php
require_once ROOT_DIR . '/models/ProductModel.php';
require_once ROOT_DIR . '/models/ReviewModel.php';

class ProductController {
    private ProductModel $productModel;
    private ReviewModel $reviewModel;

    public function __construct(?PDO $db) {
        $this->productModel = new ProductModel($db);
        $this->reviewModel = new ReviewModel($db);
    }

    public function render(string $viewName, array $data = []) {
        extract($data);
        include ROOT_DIR . '/views/layouts/header.php';
        include ROOT_DIR . '/views/' . $viewName . '.php';
        include ROOT_DIR . '/views/layouts/footer.php';
    }

    public function index(): void {
        $filters = [
            'kategorie' => $_GET['kategorie'] ?? [],
            'pohlavi'   => $_GET['pohlavi'] ?? [],
            'max_cena'  => $_GET['max_cena'] ?? ''
        ];

        $this->render('products', [
            'produkty'         => $this->productModel->getFilteredProducts($filters),
            'kategorieSeznam'  => $this->productModel->getCategories(),
            'pohlaviSeznam'    => $this->productModel->getGenders(),
            'cenoveHranice'    => $this->productModel->getPriceBounds()
        ]);
    }

    public function detail(): void {
        $id = (int)($_GET['id'] ?? 0);
        $produkt = $this->productModel->getProductById($id);

        if (!$produkt) {
            $_SESSION['flash_error'] = 'Požadovaný produkt nebyl nalezen.';
            header('Location: index.php?page=produkty');
            exit;
        }

        if ((int)$produkt['id_pohlavi'] === 3) {
            $velikosti = [28, 29, 30, 31, 32, 33, 34, 35];
        } elseif ((int)$produkt['id_pohlavi'] === 2) {
            $velikosti = [36, 37, 37.5, 38, 38.5, 39, 40, 41];
        } else {
            $velikosti = [40, 41, 41.5, 42, 42.5, 43, 44, 45, 46];
        }

        $currentUserId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
        $muzeRecenzovat = $currentUserId ? $this->reviewModel->canUserReview($currentUserId, $id) : false;
        $uzRecenzoval = $currentUserId ? $this->reviewModel->hasUserReviewed($currentUserId, $id) : false;

        $this->render('product_detail', [
            'produkt'          => $produkt,
            'velikosti'        => $velikosti,
            'recenze'          => $this->reviewModel->getReviewsByProductId($id, $currentUserId),
            'statistikyRecenzi'=> $this->reviewModel->getProductRatingStats($id),
            'muzeRecenzovat'   => $muzeRecenzovat,
            'uzRecenzoval'     => $uzRecenzoval
        ]);
    }

    public function addReview(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=produkty');
            exit;
        }

        $productId = (int)($_POST['id_produktu'] ?? 0);
        $userId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : 0;

        if ($userId <= 0) {
            $_SESSION['flash_error'] = 'Pro přidání recenze se musíte nejprve přihlásit.';
            header("Location: index.php?page=produkt&id={$productId}#recenze");
            exit;
        }

        $hodnoceni = (int)($_POST['hodnoceni'] ?? 0);
        $komentar = trim($_POST['komentar'] ?? '');

        if ($hodnoceni < 1 || $hodnoceni > 5) {
            $_SESSION['flash_error'] = 'Vyberte prosím hodnocení od 1 do 5 hvězdiček.';
            header("Location: index.php?page=produkt&id={$productId}#recenze");
            exit;
        }

        if ($komentar === '' || mb_strlen($komentar) < 5) {
            $_SESSION['flash_error'] = 'Napište prosím slovní hodnocení (alespoň 5 znaků).';
            header("Location: index.php?page=produkt&id={$productId}#recenze");
            exit;
        }

        try {
            $this->reviewModel->addReview($productId, $userId, $hodnoceni, $komentar);
            $_SESSION['flash_success'] = 'Děkujeme! Vaše recenze byla zveřejněna.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header("Location: index.php?page=produkt&id={$productId}#recenze");
        exit;
    }

    public function voteReview(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=produkty');
            exit;
        }

        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
        $productId = (int)($_POST['id_produktu'] ?? 0);
        $reviewId = (int)($_POST['id_recenze'] ?? 0);
        $hlas = trim($_POST['hlas'] ?? '');
        $userId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : 0;

        if ($userId <= 0) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Pro hodnocení recenzí se musíte přihlásit.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Pro hodnocení recenzí se musíte přihlásit.';
            header("Location: index.php?page=produkt&id={$productId}#recenze");
            exit;
        }

        try {
            $this->reviewModel->toggleVote($reviewId, $userId, $hlas);

            if ($isAjax) {
                $recenzeList = $this->reviewModel->getReviewsByProductId($productId, $userId);
                $aktualni = null;
                foreach ($recenzeList as $r) {
                    if ((int)$r['id'] === $reviewId) {
                        $aktualni = $r;
                        break;
                    }
                }

                header('Content-Type: application/json');
                echo json_encode([
                    'success'  => true,
                    'likes'    => (int)($aktualni['likes'] ?? 0),
                    'dislikes' => (int)($aktualni['dislikes'] ?? 0),
                    'muj_hlas' => $aktualni['muj_hlas'] ?? null
                ]);
                exit;
            }
        } catch (Exception $e) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                exit;
            }
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header("Location: index.php?page=produkt&id={$productId}#recenze-{$reviewId}");
        exit;
    }
}