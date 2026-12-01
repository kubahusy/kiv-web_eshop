<?php
namespace App\Controllers;

use PDO;
use PDOException;
use Exception;
use App\Models\ProductModel;
use App\Models\OrderModel;

/**
 * Kontroler pro dodavatelskou sekci (role 3).
 *
 * Umožňuje správu katalogu obuvi (přidávání, úpravu a mazání produktů včetně
 * sanitizace HTML z WYSIWYG editoru a nahrávání fotografií) a správu stavů objednávek.
 *
 * @package App\Controllers
 */
class SupplierController {
    /** @var ProductModel Model pro správu produktů */
    private ProductModel $productModel;

    /** @var OrderModel Model pro správu objednávek */
    private OrderModel $orderModel;

    /**
     * Inicializuje kontroler dodavatele.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->productModel = new ProductModel($db);
        $this->orderModel = new OrderModel($db);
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
     * Ověří, zda má přihlášený uživatel roli Dodavatel (ID 3).
     *
     * @return void
     */
    private function requireSupplier(): void {
        $roleId = (int)($_SESSION['user']['id_role'] ?? 1);
        if ($roleId !== 3) {
            $_SESSION['flash_error'] = 'Přístup odepřen. Tato sekce je určena pouze pro dodavatele.';
            header('Location: index.php?page=produkty');
            exit;
        }
    }

    /**
     * Vyčistí HTML výstup z WYSIWYG editoru Quill — ponechá pouze povolené formátovací tagy a odstraní atributy (ochrana proti XSS).
     *
     * @param string $html Surový HTML řetězec z formuláře
     * @return string Bezpečný HTML řetězec
     */
    private function sanitizeHtml(string $html): string {
        $allowed = '<p><br><b><strong><i><em><u><s><ul><ol><li><h3><h4>';
        $clean = strip_tags($html, $allowed);
        $clean = preg_replace('/<([a-z][a-z0-9]*)[^>]*?(\/?)>/i', '<$1$2>', $clean);
        return trim($clean);
    }

    /**
     * Zvaliduje a uloží nahranou fotografii produktu do složky uploads/.
     *
     * @param array       $file         Záznam z pole $_FILES['img']
     * @param bool        $isRequired   Zda je nahrání obrázku povinné (true při zakládání nového produktu)
     * @param string|null $currentImage Název stávajícího souboru obrázku při editaci
     * @return string|null Název uloženého souboru obrázku
     * @throws Exception Pokud soubor chybí, překročí 5 MB, má nepovolený MIME typ nebo selže uložení
     */
    private function handleImageUpload(array $file, bool $isRequired, ?string $currentImage = null): ?string {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($isRequired) {
                throw new Exception('Nahrajte prosím obrázek produktu.');
            }
            return $currentImage;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Chyba při nahrávání souboru.');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Obrázek nesmí být větší než 5 MB.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedMimes[$mime])) {
            throw new Exception('Povolené formáty obrázků jsou pouze JPG, PNG a WEBP.');
        }

        $uploadDir = ROOT_DIR . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newFilename = uniqid('shoe_', true) . '.' . $allowedMimes[$mime];
        $destination = $uploadDir . '/' . $newFilename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception('Nepodařilo se uložit nahraný obrázek na server.');
        }

        // Smazání starého souboru, pokud šlo o nahranou fotku
        if ($currentImage && str_starts_with($currentImage, 'shoe_')) {
            $oldPath = $uploadDir . '/' . basename($currentImage);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return $newFilename;
    }

    /**
     * Zobrazí přehled všech produktů v katalogu a zpracuje případné smazání produktu.
     *
     * @return void
     */
    public function products(): void {
        $this->requireSupplier();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $produkt = $this->productModel->getProductById($id);

            if ($produkt) {
                try {
                    $this->productModel->deleteProduct($id);
                    if (!empty($produkt['img']) && str_starts_with($produkt['img'], 'shoe_')) {
                        $path = ROOT_DIR . '/uploads/' . basename($produkt['img']);
                        if (is_file($path)) {
                            @unlink($path);
                        }
                    }
                    $_SESSION['flash_success'] = "Produkt „{$produkt['nazev']}“ byl odstraněn.";
                } catch (PDOException $e) {
                    $_SESSION['flash_error'] = 'Produkt nelze smazat, protože už figuruje v existujících objednávkách (nastavte raději sklad na 0 ks).';
                }
            }

            header('Location: index.php?page=dodavatel_produkty');
            exit;
        }

        $this->render('supplier/products', [
            'produkty' => $this->productModel->getAllProductsWithDetails()
        ]);
    }

    /**
     * Zobrazí a zpracuje formulář pro vytvoření nového nebo úpravu existujícího produktu.
     *
     * @return void
     */
    public function productForm(): void {
        $this->requireSupplier();

        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $isEdit = $id > 0;
        $produkt = $isEdit ? $this->productModel->getProductById($id) : null;

        if ($isEdit && !$produkt) {
            $_SESSION['flash_error'] = 'Požadovaný produkt nebyl nalezen.';
            header('Location: index.php?page=dodavatel_produkty');
            exit;
        }

        $error = null;
        $formData = [
            'nazev'        => $produkt['nazev'] ?? '',
            'popis'        => $produkt['popis'] ?? '',
            'cena'         => $produkt['cena'] ?? '',
            'pocet'        => $produkt['pocet'] ?? 10,
            'sleva'        => $produkt['sleva'] ?? 0,
            'id_kategorie' => $produkt['id_kategorie'] ?? 1,
            'id_pohlavi'   => $produkt['id_pohlavi'] ?? 1,
            'img'          => $produkt['img'] ?? null
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formData['nazev']        = trim($_POST['nazev'] ?? '');
            $formData['popis']        = $this->sanitizeHtml($_POST['popis'] ?? '');
            $formData['cena']         = str_replace(',', '.', trim($_POST['cena'] ?? ''));
            $formData['pocet']        = (int)($_POST['pocet'] ?? 0);
            $formData['sleva']        = (int)($_POST['sleva'] ?? 0);
            $formData['id_kategorie'] = (int)($_POST['id_kategorie'] ?? 0);
            $formData['id_pohlavi']   = (int)($_POST['id_pohlavi'] ?? 0);

            if ($formData['nazev'] === '' || mb_strlen($formData['nazev']) > 100) {
                $error = 'Zadejte název produktu (max. 100 znaků).';
            } elseif (trim(strip_tags($formData['popis'])) === '') {
                $error = 'Vyplňte prosím popis produktu.';
            } elseif (!is_numeric($formData['cena']) || (float)$formData['cena'] <= 0) {
                $error = 'Cena musí být kladné číslo.';
            } elseif ($formData['pocet'] < 0) {
                $error = 'Počet kusů skladem nemůže být záporný.';
            } elseif ($formData['sleva'] < 0 || $formData['sleva'] > 99) {
                $error = 'Sleva musí být v rozmezí 0 až 99 %.';
            } elseif ($formData['id_kategorie'] <= 0 || $formData['id_pohlavi'] <= 0) {
                $error = 'Vyberte kategorii i cílovou skupinu.';
            } else {
                try {
                    $imgFilename = $this->handleImageUpload(
                        $_FILES['img'] ?? [],
                        !$isEdit,
                        $formData['img']
                    );

                    $payload = [
                        'nazev'        => $formData['nazev'],
                        'popis'        => $formData['popis'],
                        'cena'         => round((float)$formData['cena'], 2),
                        'pocet'        => $formData['pocet'],
                        'img'          => $imgFilename,
                        'sleva'        => $formData['sleva'],
                        'id_kategorie' => $formData['id_kategorie'],
                        'id_pohlavi'   => $formData['id_pohlavi']
                    ];

                    if ($isEdit) {
                        $this->productModel->updateProduct($id, $payload);
                        $_SESSION['flash_success'] = "Produkt „{$payload['nazev']}“ byl upraven.";
                    } else {
                        $this->productModel->createProduct($payload);
                        $_SESSION['flash_success'] = "Produkt „{$payload['nazev']}“ byl přidán do katalogu.";
                    }

                    header('Location: index.php?page=dodavatel_produkty');
                    exit;
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }
        }

        $this->render('supplier/product_form', [
            'isEdit'     => $isEdit,
            'productId'  => $id,
            'formData'   => $formData,
            'kategorie'  => $this->productModel->getCategories(),
            'pohlavi'    => $this->productModel->getGenders(),
            'error'      => $error
        ]);
    }

    /**
     * Zobrazí přehled všech objednávek a zpracuje změnu stavu objednávky.
     *
     * @return void
     */
    public function orders(): void {
        $this->requireSupplier();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_status') {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $newStatusId = (int)($_POST['id_stav'] ?? 0);

            if ($orderId > 0 && in_array($newStatusId, [1, 2, 3, 4, 5], true)) {
                try {
                    $this->orderModel->updateOrderStatus($orderId, $newStatusId);
                    $_SESSION['flash_success'] = "Stav objednávky č. #{$orderId} byl aktualizován.";
                } catch (Exception $e) {
                    $_SESSION['flash_error'] = $e->getMessage();
                }
            }

            header('Location: index.php?page=dodavatel_objednavky');
            exit;
        }

        $this->render('supplier/orders', [
            'objednavky' => $this->orderModel->getAllOrders(),
            'stavy'      => $this->orderModel->getOrderStatuses()
        ]);
    }
}