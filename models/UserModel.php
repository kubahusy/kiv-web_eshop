<?php
namespace App\Models;

use PDO;
class UserModel {
    private ?PDO $db;

    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    public function findByUsernameOrEmail(string $login): ?array {
        $sql = "SELECT u.*, r.nazev AS role_nazev
                FROM uzivatele u
                JOIN role r ON u.id_role = r.id
                WHERE u.uzivatelske_jmeno = ? OR u.email = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function getUserById(int $id): ?array {
        $sql = "SELECT u.*, r.nazev AS role_nazev
                FROM uzivatele u
                JOIN role r ON u.id_role = r.id
                WHERE u.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function existsUsernameOrEmail(string $username, string $email): bool {
        $sql = "SELECT COUNT(*) FROM uzivatele WHERE uzivatelske_jmeno = ? OR email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$username, $email]);
        return $stmt->fetchColumn() > 0;
    }

    public function register(array $data): int {
        $sql = "INSERT INTO uzivatele (uzivatelske_jmeno, jmeno, prijmeni, email, adresa, heslo, id_role, zadost_dodavatel)
                VALUES (:uzivatelske_jmeno, :jmeno, :prijmeni, :email, :adresa, :heslo, 2, :zadost_dodavatel)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':uzivatelske_jmeno' => $data['uzivatelske_jmeno'],
            ':jmeno'             => $data['jmeno'],
            ':prijmeni'          => $data['prijmeni'],
            ':email'             => $data['email'],
            ':adresa'            => $data['adresa'],
            ':heslo'             => password_hash($data['heslo'], PASSWORD_DEFAULT),
            ':zadost_dodavatel'  => !empty($data['zadost_dodavatel']) ? 1 : 0
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $userId, array $data): bool {
        $sql = "UPDATE uzivatele 
                SET jmeno = :jmeno, prijmeni = :prijmeni, email = :email, adresa = :adresa
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':jmeno'    => $data['jmeno'],
            ':prijmeni' => $data['prijmeni'],
            ':email'    => $data['email'],
            ':adresa'   => $data['adresa'] !== '' ? $data['adresa'] : null,
            ':id'       => $userId
        ]);
    }
    public static function formatAddress(string $ulice, string $cp, string $mesto, string $psc): ?string {
        $ulice = trim($ulice);
        $cp    = trim($cp);
        $mesto = trim($mesto);
        // Vyčistí mezery a naformátuje PSČ jako "123 45"
        $pscClean = preg_replace('/\s+/', '', trim($psc));
        if (strlen($pscClean) === 5) {
            $pscClean = substr($pscClean, 0, 3) . ' ' . substr($pscClean, 3, 2);
        }

        if ($ulice === '' && $cp === '' && $mesto === '' && $pscClean === '') {
            return null;
        }

        return "{$ulice} {$cp}, {$pscClean} {$mesto}";
    }

    public static function parseAddress(?string $adresa): array {
        $result = ['ulice' => '', 'cp' => '', 'psc' => '', 'mesto' => ''];
        if (empty($adresa)) {
            return $result;
        }

        // Očekávaný formát: "Ulice č.p., 123 45 Město"
        if (preg_match('/^(.+?)\s+(\S+),\s*(\d{3}\s?\d{2})\s+(.+)$/u', trim($adresa), $m)) {
            $result['ulice'] = $m[1];
            $result['cp']    = $m[2];
            $result['psc']   = $m[3];
            $result['mesto'] = $m[4];
        } else {
            // Záložní fallback, kdyby v DB byla starší adresa v jiném formátu
            $result['ulice'] = $adresa;
        }

        return $result;
    }
    public function getAllUsers(): array {
        $sql = "SELECT u.id, u.id_role, u.uzivatelske_jmeno, u.jmeno, u.prijmeni, u.email, u.adresa, r.nazev AS role_nazev
                FROM uzivatele u
                JOIN role r ON u.id_role = r.id
                ORDER BY u.id ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAssignableRoles(): array {
        $stmt = $this->db->query("SELECT * FROM role WHERE id > 1 AND id < 5 ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateUserRole(int $userId, int $newRoleId): bool {
        $stmt = $this->db->prepare("UPDATE uzivatele SET id_role = ? WHERE id = ?");
        return $stmt->execute([$newRoleId, $userId]);
    }

    public function deleteUser(int $userId): bool {
        // Před smazáním uživatele odpojíme jeho případné objednávky (id_uzivatele = NULL), aby nespadl cizí klíč
        $this->db->prepare("UPDATE objednavky SET id_uzivatele = NULL WHERE id_uzivatele = ?")->execute([$userId]);

        $stmt = $this->db->prepare("DELETE FROM uzivatele WHERE id = ?");
        return $stmt->execute([$userId]);
    }
    public function createUserByAdmin(array $data): int {
        $sql = "INSERT INTO uzivatele (id_role, uzivatelske_jmeno, jmeno, prijmeni, heslo, email, adresa)
                VALUES (:id_role, :username, :jmeno, :prijmeni, :heslo, :email, :adresa)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_role'  => $data['id_role'],
            ':username' => $data['uzivatelske_jmeno'],
            ':jmeno'    => $data['jmeno'],
            ':prijmeni' => $data['prijmeni'],
            ':heslo'    => password_hash($data['heslo'], PASSWORD_DEFAULT),
            ':email'    => $data['email'],
            ':adresa'   => $data['adresa'] !== '' ? $data['adresa'] : null
        ]);

        return (int)$this->db->lastInsertId();
    }
    public function getUsersForAdmin(): array {
        $sql = "SELECT u.id, u.uzivatelske_jmeno, u.jmeno, u.prijmeni, u.email, u.id_role, u.zadost_dodavatel, r.nazev AS role_nazev
                FROM uzivatele u
                JOIN role r ON u.id_role = r.id
                ORDER BY u.zadost_dodavatel DESC, u.id_role DESC, u.id ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateRoleAndClearRequest(int $userId, int $newRoleId): bool {
        $stmt = $this->db->prepare("UPDATE uzivatele SET id_role = ?, zadost_dodavatel = 0 WHERE id = ?");
        return $stmt->execute([$newRoleId, $userId]);
    }

    public function clearSupplierRequest(int $userId): bool {
        $stmt = $this->db->prepare("UPDATE uzivatele SET zadost_dodavatel = 0 WHERE id = ?");
        return $stmt->execute([$userId]);
    }
}