<?php
namespace App\Controllers;

use PDO;
use Exception;
use App\Models\ProductModel;
use App\Models\ReviewModel;

/**
 * Kontroler pro veřejný katalog obuvi, detail produktu, zákaznické recenze a hlasování o recenzích.
 *
 * @package App\Controllers
 */
class ProductController {
    /** @var ProductModel Model pro práci s produkty */
    private ProductModel $productModel;

    /** @var ReviewModel Model pro práci s recenzemi */
    private ReviewModel $reviewModel;

    /**
     * Inicializuje kontroler produktů.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->productModel = new ProductModel($db);
        $this->reviewModel = new ReviewModel($db);
    }

    /**
     * Vykreslí zadanou šablonu včetně společné hlavičky a patičky.
     *
     * @param string $viewName Relativní cesta k pohledu uvnitř složky views/
     * @param array  $data     Asociativní pole proměnných předaných do šablony
     * @return void
     */
    public function render(string $viewName, array $data = []): void {
        extract($data);
        include ROOT_DIR . '/views/layouts/header.php';
        include ROOT_DIR . '/views/' . $viewName . '.php';
        include ROOT_DIR . '/views/layouts/footer.php';
    }

  /**
     * Zobrazí hlavní katalog obuvi s možností filtrování podle kategorie, cílové skupiny a ceny.
     * Podporuje klasické vykreslení i asynchronní AJAX požadavky (vrací JSON včetně dynamických cenových hranic).
     *
     * @return void
     */
    public function index(): void {
        $filters = [
            'kategorie' => $_GET['kategorie'] ?? [],
            'pohlavi'   => $_GET['pohlavi'] ?? [],
            'max_cena'  => $_GET['max_cena'] ?? ''
        ];

        $cenoveHranice = $this->productModel->getPriceBounds($filters);

        // Pokud uživatel poslal max_cena mimo nový rozptyl vybraných kategorií, ořízneme jej
        if ($filters['max_cena'] !== '' && is_numeric($filters['max_cena'])) {
            $maxVal = (float)$filters['max_cena'];
            if ($maxVal > $cenoveHranice['max'] || $maxVal < $cenoveHranice['min']) {
                $filters['max_cena'] = $cenoveHranice['max'];
            }
        }

        $produkty = $this->productModel->getFilteredProducts($filters);

       // AJAX odpověď pro živé filtrování katalogu bez obnovení stránky
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            $vKosikuPodleId = [];
            if (!empty($_SESSION['kosik'])) {
                foreach ($_SESSION['kosik'] as $polozka) {
                    $pid = (int)$polozka['id_produktu'];
                    $vKosikuPodleId[$pid] = ($vKosikuPodleId[$pid] ?? 0) + (int)$polozka['pocet'];
                }
            }

            $items = array_map(static function (array $p) use ($vKosikuPodleId): array {
                $pid = (int)$p['id'];
                $cena = (float)$p['cena'];
                $sleva = (int)($p['sleva'] ?? 0);
                $poSleve = $sleva > 0 ? round($cena * (1 - $sleva / 100), 2) : $cena;
                $skladem = (int)($p['pocet'] ?? 0);
                $vKosiku = $vKosikuPodleId[$pid] ?? 0;

                return [
                    'id'          => $pid,
                    'nazev'       => $p['nazev'],
                    'popis_html'  => strip_tags(str_replace(['</p>', '</li>', '<br>', '<br/>'], ' ', $p['popis'] ?? 'Bez popisu'), '<b><strong><i><em><u><s>'),
                    'img'         => $p['img'],
                    'cena'        => $cena,
                    'sleva'       => $sleva,
                    'po_sleve'    => $poSleve,
                    'id_pohlavi'  => (int)$p['id_pohlavi'],
                    'v_kosiku'    => $vKosiku,
                    'dostupne_ks' => max(0, $skladem - $vKosiku)
                ];
            }, $produkty);

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success'       => true,
                'produkty'      => $items,
                'cenoveHranice' => $cenoveHranice,
                'aktivniMax'    => $filters['max_cena'] !== '' ? (int)$filters['max_cena'] : $cenoveHranice['max']
            ]);
            exit;
        }

        $this->render('products', [
            'produkty'        => $produkty,
            'kategorieSeznam' => $this->productModel->getCategories(),
            'pohlaviSeznam'   => $this->productModel->getGenders(),
            'cenoveHranice'   => $cenoveHranice
        ]);
    }

    /**
     * Zobrazí detail konkrétního produktu včetně dostupných velikostí, hodnocení a recenzí.
     *
     * @return void
     */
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

    /**
     * Zpracuje formulář pro vložení nové zákaznické recenze k zakoupenému produktu.
     *
     * @return void
     */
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
        $komentar = ($komentar !== '') ? $komentar : null;

        if ($hodnoceni < 1 || $hodnoceni > 5) {
            $_SESSION['flash_error'] = 'Vyberte prosím hodnocení od 1 do 5 hvězdiček.';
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

    /**
     * Zpracuje hlasování o užitečnosti recenze (like/dislike), podporuje standardní POST i asynchronní AJAX (JSON).
     *
     * @return void
     */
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