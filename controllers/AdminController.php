<?php
namespace App\Controllers;

use PDO;
use App\Models\ReviewModel;
use App\Models\UserModel;

/**
 * Kontroler pro administrátorskou sekci (role 4).
 *
 * Umožňuje moderování zákaznických recenzí a správu uživatelských účtů
 * (schvalování či zamítání žádostí o roli dodavatele, změnu rolí a mazání účtů).
 *
 * @package App\Controllers
 */
class AdminController {
    /** @var ReviewModel Model pro správu recenzí */
    private ReviewModel $reviewModel;

    /** @var UserModel Model pro správu uživatelů */
    private UserModel $userModel;

    /**
     * Inicializuje kontroler a potřebné modely.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->reviewModel = new ReviewModel($db);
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
     * Ověří, zda má přihlášený uživatel roli Administrátor (ID 4).
     * Při neoprávněném přístupu přesměruje uživatele do katalogu.
     *
     * @return void
     */
    private function requireAdmin(): void {
        $roleId = (int)($_SESSION['user']['id_role'] ?? 1);
        if ($roleId !== 4) {
            $_SESSION['flash_error'] = 'Přístup odepřen. Tato sekce je určena pouze pro administrátory.';
            header('Location: index.php?page=produkty');
            exit;
        }
    }

    /**
     * Zobrazí přehled všech recenzí a zpracuje požadavek na smazání nevhodné recenze.
     *
     * @return void
     */
    public function reviews(): void {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_review') {
            $reviewId = (int)($_POST['review_id'] ?? 0);
            if ($reviewId > 0) {
                $this->reviewModel->deleteReview($reviewId);
                $_SESSION['flash_success'] = "Recenze #{$reviewId} byla odstraněna.";
            }
            header('Location: index.php?page=admin_recenze');
            exit;
        }

        $this->render('admin/reviews', [
            'recenze' => $this->reviewModel->getAllReviews()
        ]);
    }

    /**
     * Zobrazí seznam zákazníků a dodavatelů a zpracuje akce nad uživatelskými účty.
     *
     * @return void
     */
    public function users(): void {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            $targetUserId = (int)($_POST['user_id'] ?? 0);

            if ($targetUserId > 0) {
                $targetUser = $this->userModel->getUserById($targetUserId);

                if (!$targetUser || !in_array((int)$targetUser['id_role'], [2, 3], true)) {
                    $_SESSION['flash_error'] = 'Nemáte oprávnění upravovat tento uživatelský účet.';
                    header('Location: index.php?page=admin_uzivatele');
                    exit;
                }

                if ($action === 'approve_supplier') {
                    $this->userModel->updateRoleAndClearRequest($targetUserId, 3);
                    $_SESSION['flash_success'] = "Žádost schválena: uživatel „{$targetUser['uzivatelske_jmeno']}“ je nyní dodavatelem.";
                } elseif ($action === 'reject_supplier') {
                    $this->userModel->clearSupplierRequest($targetUserId);
                    $_SESSION['flash_success'] = "Žádost uživatele „{$targetUser['uzivatelske_jmeno']}“ byla zamítnuta.";
                } elseif ($action === 'change_role') {
                    $newRoleId = (int)($_POST['id_role'] ?? 0);
                    if (in_array($newRoleId, [2, 3], true)) {
                        $this->userModel->updateRoleAndClearRequest($targetUserId, $newRoleId);
                        $_SESSION['flash_success'] = "Role uživatele „{$targetUser['uzivatelske_jmeno']}“ byla změněna.";
                    }
                } elseif ($action === 'delete_user') {
                    $this->userModel->deleteUser($targetUserId);
                    $_SESSION['flash_success'] = "Uživatel „{$targetUser['uzivatelske_jmeno']}“ byl smazán.";
                }
            }

            header('Location: index.php?page=admin_uzivatele');
            exit;
        }

        $this->render('admin/users', [
            'uzivatele' => $this->userModel->getUsersForAdmin()
        ]);
    }
}