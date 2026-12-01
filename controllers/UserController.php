<?php
namespace App\Controllers;

use PDO;
use App\Models\UserModel;
use App\Models\OrderModel;
use App\Models\ReviewModel;

/**
 * Kontroler pro autentizaci uživatelů (přihlášení, registrace, odhlášení),
 * správu uživatelského profilu, smazání vlastního účtu a přehled vlastních objednávek.
 *
 * @package App\Controllers
 */
class UserController {
    /** @var UserModel Model pro práci s uživatelskými účty */
    private UserModel $userModel;

    /** @var OrderModel Model pro načtení objednávek uživatele */
    private OrderModel $orderModel;

    /** @var ReviewModel Model pro zjištění již ohodnocených produktů */
    private ReviewModel $reviewModel;

    /**
     * Inicializuje uživatelský kontroler.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->userModel = new UserModel($db);
        $this->orderModel = new OrderModel($db);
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
     * Zobrazí přihlašovací formulář a ověří přihlašovací údaje uživatele.
     *
     * @return void
     */
    public function login(): void {
        if (!empty($_SESSION['user'])) {
            header('Location: index.php?page=produkty');
            exit;
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $heslo = $_POST['heslo'] ?? '';

            $user = $this->userModel->findByUsernameOrEmail($login);

            if ($user && password_verify($heslo, $user['heslo'])) {
                unset($user['heslo']);
                $_SESSION['user'] = $user;
                header('Location: index.php?page=produkty');
                exit;
            } else {
                $error = 'Nesprávné uživatelské jméno/e-mail nebo heslo.';
            }
        }

        $this->render('login', ['error' => $error]);
    }

    /**
     * Zobrazí registrační formulář, zvaliduje vstupní data a vytvoří nový zákaznický účet.
     *
     * @return void
     */
    public function register(): void {
        if (!empty($_SESSION['user'])) {
            header('Location: index.php?page=produkty');
            exit;
        }

        $error = null;
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'uzivatelske_jmeno' => trim($_POST['uzivatelske_jmeno'] ?? ''),
                'jmeno'             => trim($_POST['jmeno'] ?? ''),
                'prijmeni'          => trim($_POST['prijmeni'] ?? ''),
                'email'             => trim($_POST['email'] ?? ''),
                'ulice'             => trim($_POST['ulice'] ?? ''),
                'cp'                => trim($_POST['cp'] ?? ''),
                'mesto'             => trim($_POST['mesto'] ?? ''),
                'psc'               => trim($_POST['psc'] ?? ''),
                'zadost_dodavatel'  => isset($_POST['zadost_dodavatel']) ? 1 : 0
            ];
            $heslo = $_POST['heslo'] ?? '';
            $hesloPotvrzeni = $_POST['heslo_potvrzeni'] ?? '';

            $castiAdresy = [$old['ulice'], $old['cp'], $old['mesto'], $old['psc']];
            $vyplneneCasti = count(array_filter($castiAdresy, fn($v) => $v !== ''));

            if ($old['uzivatelske_jmeno'] === '' || $old['jmeno'] === '' || $old['prijmeni'] === '' || $old['email'] === '' || $heslo === '') {
                $error = 'Vyplňte prosím všechna povinná pole označená hvězdičkou.';
            } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Zadejte platnou e-mailovou adresu.';
            } elseif ($vyplneneCasti > 0 && $vyplneneCasti < 4) {
                $error = 'Pokud zadáváte doručovací adresu, vyplňte prosím ulici, číslo popisné, město i PSČ.';
            } elseif ($vyplneneCasti === 4 && !preg_match('/^\d{3}\s?\d{2}$/', $old['psc'])) {
                $error = 'PSČ musí obsahovat 5 číslic (např. 301 00).';
            } elseif (strlen($heslo) < 6) {
                $error = 'Heslo musí mít alespoň 6 znaků.';
            } elseif ($heslo !== $hesloPotvrzeni) {
                $error = 'Zadaná hesla se neshodují.';
            } elseif ($this->userModel->existsUsernameOrEmail($old['uzivatelske_jmeno'], $old['email'])) {
                $error = 'Uživatel s tímto uživatelským jménem nebo e-mailem již existuje.';
            } else {
                $sloucenaAdresa = UserModel::formatAddress($old['ulice'], $old['cp'], $old['mesto'], $old['psc']);
                $newUserId = $this->userModel->register([
                    'uzivatelske_jmeno' => $old['uzivatelske_jmeno'],
                    'jmeno'             => $old['jmeno'],
                    'prijmeni'          => $old['prijmeni'],
                    'email'             => $old['email'],
                    'adresa'            => $sloucenaAdresa ?? '',
                    'heslo'             => $heslo,
                    'zadost_dodavatel'  => $old['zadost_dodavatel']
                ]);
                $user = $this->userModel->getUserById($newUserId);
                unset($user['heslo']);
                $_SESSION['user'] = $user;

                if (!empty($old['zadost_dodavatel'])) {
                    $_SESSION['flash_success'] = 'Registrace proběhla úspěšně. Vaše žádost o roli dodavatele byla odeslána ke schválení administrátorovi.';
                } else {
                    $_SESSION['flash_success'] = 'Registrace proběhla úspěšně. Vítejte!';
                }

                header('Location: index.php?page=produkty');
                exit;
            }
        }

        $this->render('register', ['error' => $error, 'old' => $old]);
    }

    /**
     * Odhlásí aktuálního uživatele, vyprázdní košík v session a přesměruje do katalogu.
     *
     * @return void
     */
    public function logout(): void {
        unset($_SESSION['user'], $_SESSION['kosik']);
        header('Location: index.php?page=produkty');
        exit;
    }

    /**
     * Zobrazí profil přihlášeného uživatele a zpracuje uložení upravených osobních údajů či adresy.
     *
     * @return void
     */
    public function profile(): void {
        if (empty($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        $userId = (int)$_SESSION['user']['id'];
        $success = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ulice = trim($_POST['ulice'] ?? '');
            $cp    = trim($_POST['cp'] ?? '');
            $mesto = trim($_POST['mesto'] ?? '');
            $psc   = trim($_POST['psc'] ?? '');

            $castiAdresy = [$ulice, $cp, $mesto, $psc];
            $vyplneneCasti = count(array_filter($castiAdresy, fn($v) => $v !== ''));

            $data = [
                'jmeno'    => trim($_POST['jmeno'] ?? ''),
                'prijmeni' => trim($_POST['prijmeni'] ?? ''),
                'email'    => trim($_POST['email'] ?? ''),
                'adresa'   => UserModel::formatAddress($ulice, $cp, $mesto, $psc) ?? ''
            ];

            if ($data['jmeno'] === '' || $data['prijmeni'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Vyplňte prosím správně jméno, příjmení a e-mail.';
            } elseif ($vyplneneCasti > 0 && $vyplneneCasti < 4) {
                $error = 'Pokud zadáváte doručovací adresu, vyplňte prosím ulici, číslo popisné, město i PSČ.';
            } elseif ($vyplneneCasti === 4 && !preg_match('/^\d{3}\s?\d{2}$/', $psc)) {
                $error = 'PSČ musí obsahovat 5 číslic (např. 301 00).';
            } else {
                $this->userModel->updateProfile($userId, $data);
                $updatedUser = $this->userModel->getUserById($userId);
                unset($updatedUser['heslo']);
                $_SESSION['user'] = $updatedUser;
                $success = 'Údaje v profilu byly úspěšně uloženy.';
            }
        }

        $adresaParts = UserModel::parseAddress($_SESSION['user']['adresa'] ?? null);

        $this->render('profile', [
            'user'        => $_SESSION['user'],
            'adresaParts' => $adresaParts,
            'success'     => $success,
            'error'       => $error
        ]);
    }

    /**
     * Zobrazí historii objednávek přihlášeného uživatele a stav ohodnocení zakoupených produktů.
     *
     * @return void
     */
    public function orders(): void {
        if (empty($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        $userId = (int)$_SESSION['user']['id'];
        $objednavky = $this->orderModel->getOrdersByUserId($userId);

        $recenzovaneProdukty = [];
        foreach ($objednavky as $obj) {
            foreach ($obj['polozky'] as $pol) {
                $pid = (int)$pol['id_produktu'];
                if (!isset($recenzovaneProdukty[$pid])) {
                    $recenzovaneProdukty[$pid] = $this->reviewModel->hasUserReviewed($userId, $pid);
                }
            }
        }

        $this->render('orders', [
            'objednavky'          => $objednavky,
            'recenzovaneProdukty' => $recenzovaneProdukty
        ]);
    }

    /**
     * Trvale odstraní účet aktuálně přihlášeného uživatele (kromě účtu Superadmina).
     *
     * @return void
     */
    public function deleteAccount(): void {
        if (empty($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=profil');
            exit;
        }

        $userId = (int)$_SESSION['user']['id'];
        $roleId = (int)($_SESSION['user']['id_role'] ?? 2);

        if ($roleId === 5) {
            $_SESSION['flash_error'] = 'Účet Superadmina nelze smazat.';
            header('Location: index.php?page=profil');
            exit;
        }

        $this->userModel->deleteUser($userId);
        unset($_SESSION['user'], $_SESSION['kosik']);
        $_SESSION['flash_success'] = 'Váš účet byl trvale odstraněn.';

        header('Location: index.php?page=produkty');
        exit;
    }
}