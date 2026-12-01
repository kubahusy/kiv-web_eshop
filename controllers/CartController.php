<?php
namespace App\Controllers;

use PDO;
use Exception;
use App\Models\ProductModel;
use App\Models\OrderModel;
use App\Models\UserModel;

/**
 * Kontroler pro správu nákupního košíku v session a dokončení objednávky.
 *
 * @package App\Controllers
 */
class CartController {
    /** @var ProductModel Model pro ověření cen a skladových zásob produktů */
    private ProductModel $productModel;

    /** @var OrderModel Model pro vytvoření závazné objednávky */
    private OrderModel $orderModel;

    /**
     * Inicializuje kontroler košíku a zajistí existenci pole $_SESSION['kosik'].
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->productModel = new ProductModel($db);
        $this->orderModel = new OrderModel($db);

        if (!isset($_SESSION['kosik'])) {
            $_SESSION['kosik'] = [];
        }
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
     * Rozcestník akcí nákupního košíku podle GET parametru 'action'.
     *
     * @return void
     */
    public function handleRequest(): void {
        $action = $_GET['action'] ?? 'index';

        switch ($action) {
            case 'pridat':
                $this->add();
                break;
            case 'upravit':
                $this->update();
                break;
            case 'smazat':
                $this->remove();
                break;
            case 'odeslat':
                $this->checkout();
                break;
            default:
                $this->index();
                break;
        }
    }

    /**
     * Přidá vybranou velikost a počet párů produktu do košíku s kontrolou skladového limitu.
     *
     * @return void
     */
    private function add(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=produkty');
            exit;
        }

        $productId = (int)($_POST['id_produktu'] ?? 0);
        $velikost = (float)($_POST['velikost'] ?? 42);
        $pocet = max(1, (int)($_POST['pocet'] ?? 1));

        $produkt = $this->productModel->getProductById($productId);
        if (!$produkt || (int)$produkt['pocet'] <= 0) {
            $_SESSION['flash_error'] = 'Produkt není dostupný.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=produkty'));
            exit;
        }

        // Součet kusů tohoto produktu v košíku napříč všemi velikostmi
        $celkemVKosikuProProdukt = 0;
        foreach ($_SESSION['kosik'] as $v) {
            if ((int)$v['id_produktu'] === $productId) {
                $celkemVKosikuProProdukt += (int)$v['pocet'];
            }
        }

        $zbyvaSkladem = max(0, (int)$produkt['pocet'] - $celkemVKosikuProProdukt);
        if ($zbyvaSkladem <= 0) {
            $_SESSION['flash_error'] = 'V košíku už máte všechny dostupné kusy tohoto modelu skladem.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=produkty'));
            exit;
        }

        $pridatPocet = min($zbyvaSkladem, $pocet);
        $key = $productId . '_' . number_format($velikost, 1, '.', '');
        $aktualniProVelikost = $_SESSION['kosik'][$key]['pocet'] ?? 0;

        $_SESSION['kosik'][$key] = [
            'id_produktu' => $productId,
            'velikost'    => $velikost,
            'pocet'       => $aktualniProVelikost + $pridatPocet
        ];

        $cena = (float)$produkt['cena'];
        $sleva = (int)($produkt['sleva'] ?? 0);
        $finalniCena = $sleva > 0 ? round($cena * (1 - $sleva / 100), 2) : $cena;

        $_SESSION['added_to_cart_modal'] = [
            'nazev'    => $produkt['nazev'],
            'img'      => $produkt['img'],
            'velikost' => $velikost,
            'pocet'    => $pridatPocet,
            'cena'     => $finalniCena
        ];

        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=produkty'));
        exit;
    }

    /**
     * Aktualizuje velikost nebo počet kusů existující položky v košíku.
     *
     * @return void
     */
    private function update(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $oldKey = $_POST['key'] ?? '';
            $novyPocet = (int)($_POST['pocet'] ?? 1);
            $novaVelikost = isset($_POST['velikost']) ? (float)$_POST['velikost'] : null;

            if (isset($_SESSION['kosik'][$oldKey])) {
                $item = $_SESSION['kosik'][$oldKey];
                $produkt = $this->productModel->getProductById($item['id_produktu']);

                if (!$produkt || $novyPocet <= 0) {
                    unset($_SESSION['kosik'][$oldKey]);
                } else {
                    $velikost = $novaVelikost ?? $item['velikost'];
                    $newKey = $item['id_produktu'] . '_' . number_format($velikost, 1, '.', '');
                    $maxSklad = (int)$produkt['pocet'];

                    unset($_SESSION['kosik'][$oldKey]);

                    // Kusy stejného produktu v ostatních velikostech, které už v košíku zůstávají
                    $ostatniVelikostiPocet = 0;
                    foreach ($_SESSION['kosik'] as $k => $v) {
                        if ((int)$v['id_produktu'] === (int)$item['id_produktu'] && $k !== $newKey) {
                            $ostatniVelikostiPocet += (int)$v['pocet'];
                        }
                    }

                    $existujiciPocet = $_SESSION['kosik'][$newKey]['pocet'] ?? 0;
                    $volnaKapacita = max(0, $maxSklad - $ostatniVelikostiPocet);
                    $vyslednyPocet = min($volnaKapacita, $existujiciPocet + $novyPocet);

                    if ($vyslednyPocet > 0) {
                        $_SESSION['kosik'][$newKey] = [
                            'id_produktu' => $item['id_produktu'],
                            'velikost'    => $velikost,
                            'pocet'       => $vyslednyPocet
                        ];
                    }
                }
            }
        }
        header('Location: index.php?page=kosik');
        exit;
    }

    /**
     * Odebere konkrétní položku z nákupního košíku.
     *
     * @return void
     */
    private function remove(): void {
        $key = $_GET['key'] ?? '';
        if (isset($_SESSION['kosik'][$key])) {
            unset($_SESSION['kosik'][$key]);
            $_SESSION['flash_success'] = 'Položka byla odebrána z košíku.';
        }
        header('Location: index.php?page=kosik');
        exit;
    }

    /**
     * Sestaví podrobný přehled položek v košíku včetně aktuálních cen po slevě, dostupných velikostí a celkové ceny.
     *
     * @return array{polozky: array, celkovaCena: float} Data košíku pro zobrazení nebo odeslání objednávky
     */
    private function getCartDetails(): array {
        $polozky = [];
        $celkovaCena = 0;

        // Nejdříve spočítáme celkové počty po produktech kvůli správnému limitu max v inputu
        $souctyProduktu = [];
        foreach ($_SESSION['kosik'] as $item) {
            $pid = (int)$item['id_produktu'];
            $souctyProduktu[$pid] = ($souctyProduktu[$pid] ?? 0) + (int)$item['pocet'];
        }

        foreach ($_SESSION['kosik'] as $key => $item) {
            $produkt = $this->productModel->getProductById($item['id_produktu']);
            if (!$produkt) {
                unset($_SESSION['kosik'][$key]);
                continue;
            }

            $pid = (int)$produkt['id'];
            $cena = (float)$produkt['cena'];
            $sleva = (int)($produkt['sleva'] ?? 0);
            $cenaZaKus = $sleva > 0 ? round($cena * (1 - $sleva / 100), 2) : $cena;
            $mezisoucet = $cenaZaKus * $item['pocet'];
            $celkovaCena += $mezisoucet;

            if ((int)$produkt['id_pohlavi'] === 3) {
                $dostupneVelikosti = [28, 29, 30, 31, 32, 33, 34, 35];
            } elseif ((int)$produkt['id_pohlavi'] === 2) {
                $dostupneVelikosti = [36, 37, 37.5, 38, 38.5, 39, 40, 41];
            } else {
                $dostupneVelikosti = [40, 41, 41.5, 42, 42.5, 43, 44, 45, 46];
            }

            $ostatniVelikosti = ($souctyProduktu[$pid] ?? 0) - (int)$item['pocet'];
            $maxProTentoRadek = max(1, (int)$produkt['pocet'] - $ostatniVelikosti);

            $polozky[$key] = [
                'key'               => $key,
                'id_produktu'       => $pid,
                'nazev'             => $produkt['nazev'],
                'img'               => $produkt['img'],
                'skladem'           => $maxProTentoRadek,
                'velikost'          => $item['velikost'],
                'pocet'             => $item['pocet'],
                'cena_za_kus'       => $cenaZaKus,
                'mezisoucet'        => $mezisoucet,
                'dostupneVelikosti' => $dostupneVelikosti
            ];
        }

        return [
            'polozky'     => $polozky,
            'celkovaCena' => $celkovaCena
        ];
    }

    /**
     * Zobrazí stránku nákupního košíku s předvyplněnou adresou přihlášeného uživatele.
     *
     * @return void
     */
    public function index(): void {
        $cartData = $this->getCartDetails();
        $cartData['adresaParts'] = UserModel::parseAddress($_SESSION['user']['adresa'] ?? null);
        $this->render('cart', $cartData);
    }

    /**
     * Zvaliduje doručovací údaje a odešle objednávku do databáze.
     *
     * @return void
     */
    private function checkout(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=kosik');
            exit;
        }

        $cartData = $this->getCartDetails();
        if (empty($cartData['polozky'])) {
            $_SESSION['flash_error'] = 'Váš košík je prázdný.';
            header('Location: index.php?page=kosik');
            exit;
        }

        $ulice = trim($_POST['ulice'] ?? '');
        $cp    = trim($_POST['cp'] ?? '');
        $mesto = trim($_POST['mesto'] ?? '');
        $psc   = trim($_POST['psc'] ?? '');

        $jmeno    = trim($_POST['jmeno'] ?? '');
        $prijmeni = trim($_POST['prijmeni'] ?? '');
        $email    = trim($_POST['email'] ?? '');

        if ($jmeno === '' || $prijmeni === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Vyplňte prosím správně jméno, příjmení a e-mail.';
            header('Location: index.php?page=kosik');
            exit;
        }

        if ($ulice === '' || $cp === '' || $mesto === '' || !preg_match('/^\d{3}\s?\d{2}$/', $psc)) {
            $_SESSION['flash_error'] = 'Vyplňte prosím kompletní doručovací adresu včetně 5místného PSČ.';
            header('Location: index.php?page=kosik');
            exit;
        }

        $customerData = [
            'jmeno'           => $jmeno,
            'prijmeni'        => $prijmeni,
            'email'           => $email,
            'adresa_doruceni' => UserModel::formatAddress($ulice, $cp, $mesto, $psc)
        ];

        $userId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;

        try {
            $orderId = $this->orderModel->createOrder($userId, $customerData, $cartData['polozky']);
            $_SESSION['kosik'] = [];
            $_SESSION['flash_success'] = "Děkujeme! Vaše objednávka č. #{$orderId} byla úspěšně přijata.";
            header('Location: index.php?page=kosik');
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Chyba při vytváření objednávky: ' . $e->getMessage();
            header('Location: index.php?page=kosik');
            exit;
        }
    }
}