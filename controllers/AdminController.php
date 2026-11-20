<?php
require_once ROOT_DIR . '/models/ReviewModel.php';
require_once ROOT_DIR . '/models/UserModel.php';

class AdminController {
    private ReviewModel $reviewModel;
    private UserModel $userModel;
    private PDO $db;

    public function __construct(?PDO $db) {
        $this->db = $db;
        $this->reviewModel = new ReviewModel($db);
        $this->userModel = new UserModel($db);
    }

    public function render(string $viewName, array $data = []) {
        extract($data);
        include ROOT_DIR . '/views/layouts/header.php';
        include ROOT_DIR . '/views/' . $viewName . '.php';
        include ROOT_DIR . '/views/layouts/footer.php';
    }

    private function requireAdmin(): void {
        $roleId = (int)($_SESSION['user']['id_role'] ?? 1);
        if ($roleId !== 4) {
            $_SESSION['flash_error'] = 'Přístup odepřen. Tato sekce je určena pouze pro administrátory.';
            header('Location: index.php?page=produkty');
            exit;
        }
    }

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

        $sql = "SELECT r.*,
                       u.uzivatelske_jmeno,
                       p.nazev AS produkt_nazev,
                       p.img AS produkt_img,
                       COALESCE(SUM(CASE WHEN rh.hlas = 'like' THEN 1 ELSE 0 END), 0) AS likes,
                       COALESCE(SUM(CASE WHEN rh.hlas = 'dislike' THEN 1 ELSE 0 END), 0) AS dislikes
                FROM recenze r
                JOIN uzivatele u ON r.id_uzivatele = u.id
                JOIN produkty p ON r.id_produktu = p.id
                LEFT JOIN recenze_hlasy rh ON r.id = rh.id_recenze
                GROUP BY r.id, u.uzivatelske_jmeno, p.nazev, p.img
                ORDER BY r.datum_a_cas DESC";
        $recenze = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $this->render('admin/reviews', [
            'recenze' => $recenze
        ]);
    }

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
                    $stmt = $this->db->prepare("UPDATE uzivatele SET id_role = 3, zadost_dodavatel = 0 WHERE id = ?");
                    $stmt->execute([$targetUserId]);
                    $_SESSION['flash_success'] = "Žádost schválena: uživatel „{$targetUser['uzivatelske_jmeno']}“ je nyní dodavatelem.";
                } elseif ($action === 'reject_supplier') {
                    $stmt = $this->db->prepare("UPDATE uzivatele SET zadost_dodavatel = 0 WHERE id = ?");
                    $stmt->execute([$targetUserId]);
                    $_SESSION['flash_success'] = "Žádost uživatele „{$targetUser['uzivatelske_jmeno']}“ byla zamítnuta.";
                } elseif ($action === 'change_role') {
                    $newRoleId = (int)($_POST['id_role'] ?? 0);
                    if (in_array($newRoleId, [2, 3], true)) {
                        $stmt = $this->db->prepare("UPDATE uzivatele SET id_role = ?, zadost_dodavatel = 0 WHERE id = ?");
                        $stmt->execute([$newRoleId, $targetUserId]);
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

        $sql = "SELECT u.id, u.uzivatelske_jmeno, u.jmeno, u.prijmeni, u.email, u.id_role, u.zadost_dodavatel, r.nazev AS role_nazev
                FROM uzivatele u
                JOIN role r ON u.id_role = r.id
                ORDER BY u.zadost_dodavatel DESC, u.id_role DESC, u.id ASC";
        $uzivatele = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $this->render('admin/users', [
            'uzivatele' => $uzivatele
        ]);
    }
}