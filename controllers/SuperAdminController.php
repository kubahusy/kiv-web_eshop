<?php
namespace App\Controllers;

use PDO;
use App\Models\UserModel;

/**
 * Kontroler pro sekci Superadmina (role 5).
 *
 * Umožňuje kompletní správu uživatelských účtů v systému včetně zakládání nových
 * účtů s libovolnou přiřaditelnou rolí (Zákazník, Dodavatel, Administrátor).
 *
 * @package App\Controllers
 */
class SuperAdminController {
    /** @var UserModel Model pro správu uživatelských účtů */
    private UserModel $userModel;

    /**
     * Inicializuje kontroler Superadmina.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->userModel = new UserModel($db);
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
     * Ověří, zda má přihlášený uživatel roli Superadmin (ID 5).
     *
     * @return void
     */
    private function requireSuperadmin(): void {
        $roleId = (int)($_SESSION['user']['id_role'] ?? 1);
        if ($roleId !== 5) {
            $_SESSION['flash_error'] = 'Na zobrazení této stránky nemáte oprávnění.';
            header('Location: index.php?page=produkty');
            exit;
        }
    }

    /**
     * Zobrazí přehled všech uživatelů a zpracuje vytváření účtů, změnu rolí i mazání uživatelů.
     *
     * @return void
     */
    public function users(): void {
        $this->requireSuperadmin();

        $currentUserId = (int)$_SESSION['user']['id'];
        $success = null;
        $error = null;
        $old = [];
        $openAddForm = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            // 1. Přidání nového uživatele (pouze role 2, 3, 4)
            if ($action === 'add_user') {
                $openAddForm = true;
                $old = [
                    'uzivatelske_jmeno' => trim($_POST['uzivatelske_jmeno'] ?? ''),
                    'jmeno'             => trim($_POST['jmeno'] ?? ''),
                    'prijmeni'          => trim($_POST['prijmeni'] ?? ''),
                    'email'             => trim($_POST['email'] ?? ''),
                    'id_role'           => (int)($_POST['id_role'] ?? 2),
                    'ulice'             => trim($_POST['ulice'] ?? ''),
                    'cp'                => trim($_POST['cp'] ?? ''),
                    'mesto'             => trim($_POST['mesto'] ?? ''),
                    'psc'               => trim($_POST['psc'] ?? '')
                ];
                $heslo = $_POST['heslo'] ?? '';

                $castiAdresy = [$old['ulice'], $old['cp'], $old['mesto'], $old['psc']];
                $vyplneneCasti = count(array_filter($castiAdresy, fn($v) => $v !== ''));

                if ($old['uzivatelske_jmeno'] === '' || $old['jmeno'] === '' || $old['prijmeni'] === '' || $old['email'] === '' || $heslo === '') {
                    $error = 'Vyplňte prosím všechna povinná pole označená hvězdičkou.';
                } elseif (!in_array($old['id_role'], [2, 3, 4], true)) {
                    $error = 'Zvolena neplatná role.';
                } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                    $error = 'Zadejte platnou e-mailovou adresu.';
                } elseif ($vyplneneCasti > 0 && $vyplneneCasti < 4) {
                    $error = 'Pokud zadáváte adresu, vyplňte prosím ulici, číslo popisné, město i PSČ.';
                } elseif ($vyplneneCasti === 4 && !preg_match('/^\d{3}\s?\d{2}$/', $old['psc'])) {
                    $error = 'PSČ musí obsahovat 5 číslic (např. 301 00).';
                } elseif (strlen($heslo) < 6) {
                    $error = 'Heslo musí mít alespoň 6 znaků.';
                } elseif ($this->userModel->existsUsernameOrEmail($old['uzivatelske_jmeno'], $old['email'])) {
                    $error = 'Uživatel s tímto uživatelským jménem nebo e-mailem již existuje.';
                } else {
                    $sloucenaAdresa = UserModel::formatAddress($old['ulice'], $old['cp'], $old['mesto'], $old['psc']);
                    $this->userModel->createUserByAdmin([
                        'uzivatelske_jmeno' => $old['uzivatelske_jmeno'],
                        'jmeno'             => $old['jmeno'],
                        'prijmeni'          => $old['prijmeni'],
                        'email'             => $old['email'],
                        'id_role'           => $old['id_role'],
                        'adresa'            => $sloucenaAdresa ?? '',
                        'heslo'             => $heslo
                    ]);
                    $success = "Uživatel „{$old['uzivatelske_jmeno']}“ byl úspěšně vytvořen.";
                    $old = [];
                    $openAddForm = false;
                }
            }

            // 2. Změna role uživatele (pouze role 2, 3, 4)
            if ($action === 'change_role') {
                $targetUserId = (int)($_POST['user_id'] ?? 0);
                $newRoleId    = (int)($_POST['id_role'] ?? 0);

                if ($targetUserId === $currentUserId) {
                    $error = 'Nemůžete změnit roli sami sobě.';
                } elseif (!in_array($newRoleId, [2, 3, 4], true)) {
                    $error = 'Neplatná role.';
                } else {
                    $this->userModel->updateUserRole($targetUserId, $newRoleId);
                    $success = 'Role uživatele byla úspěšně změněna.';
                }
            }

            // 3. Smazání uživatele
            if ($action === 'delete_user') {
                $targetUserId = (int)($_POST['user_id'] ?? 0);

                if ($targetUserId === $currentUserId) {
                    $error = 'Nemůžete smazat svůj vlastní účet.';
                } else {
                    $this->userModel->deleteUser($targetUserId);
                    $success = 'Uživatel byl úspěšně odstraněn.';
                }
            }
        }

        $this->render('superadmin/users', [
            'uzivatele'     => $this->userModel->getAllUsers(),
            'roleSeznam'    => $this->userModel->getAssignableRoles(),
            'currentUserId' => $currentUserId,
            'success'       => $success,
            'error'         => $error,
            'old'           => $old,
            'openAddForm'   => $openAddForm
        ]);
    }
}