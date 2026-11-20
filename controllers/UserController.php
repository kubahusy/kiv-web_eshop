<?php
require_once ROOT_DIR . '/models/UserModel.php';
require_once ROOT_DIR . '/models/OrderModel.php';

class UserController {
    private UserModel $userModel;
    private OrderModel $orderModel;

    public function __construct(?PDO $db) {
        $this->userModel = new UserModel($db);
        $this->orderModel = new OrderModel($db);
    }

    public function render(string $viewName, array $data = []) {
        extract($data);
        include ROOT_DIR . '/views/layouts/header.php';
        include ROOT_DIR . '/views/' . $viewName . '.php';
        include ROOT_DIR . '/views/layouts/footer.php';
    }

    public function login() {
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

    public function register() {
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
                'psc'               => trim($_POST['psc'] ?? '')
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
                    'heslo'             => $heslo
                ]);
                $user = $this->userModel->getUserById($newUserId);
                unset($user['heslo']);
                $_SESSION['user'] = $user;

                header('Location: index.php?page=produkty');
                exit;
            }
        }

        $this->render('register', ['error' => $error, 'old' => $old]);
    }

    public function logout() {
        unset($_SESSION['user'], $_SESSION['kosik']);
        header('Location: index.php?page=produkty');
        exit;
    }

    public function profile() {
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

    public function orders() {
        if (empty($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        $userId = (int)$_SESSION['user']['id'];
        $objednavky = $this->orderModel->getOrdersByUserId($userId);

        $this->render('orders', ['objednavky' => $objednavky]);
    }
}