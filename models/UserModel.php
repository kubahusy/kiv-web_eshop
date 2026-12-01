<?php
namespace App\Models;

use PDO;

/**
 * Model pro správu uživatelských účtů, autentizaci, uživatelských rolí a formátování doručovacích adres.
 *
 * @package App\Models
 */
class UserModel {
    /** @var PDO|null Aktivní databázové připojení */
    private ?PDO $db;

    /**
     * Inicializuje model uživatelů.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    /**
     * Vyhledá uživatele podle uživatelského jména nebo e-mailové adresy.
     *
     * @param string $login Uživatelské jméno nebo e-mail
     * @return array|null Data uživatele včetně názvu role nebo null
     */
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

    /**
     * Načte detail uživatele podle jeho ID.
     *
     * @param int $id ID uživatele
     * @return array|null Data uživatele nebo null
     */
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

    /**
     * Ověří, zda uživatelské jméno nebo e-mail již existují v databázi.
     *
     * @param string $username Uživatelské jméno
     * @param string $email    E-mailová adresa
     * @return bool True, pokud účet se stejným jménem nebo e-mailem již existuje
     */
    public function existsUsernameOrEmail(string $username, string $email): bool {
        $sql = "SELECT COUNT(*) FROM uzivatele WHERE uzivatelske_jmeno = ? OR email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$username, $email]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Zaregistruje nového zákazníka s hashovaným heslem a případnou žádostí o roli dodavatele.
     *
     * @param array $data Registrační údaje uživatele
     * @return int ID nově vytvořeného uživatele
     */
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

    /**
     * Aktualizuje osobní údaje a výchozí doručovací adresu v profilu uživatele.
     *
     * @param int   $userId ID uživatele
     * @param array $data   Aktualizovaná data (jmeno, prijmeni, email, adresa)
     * @return bool True při úspěšné aktualizaci
     */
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

    /**
     * Složí jednotlivé části adresy do jednotného formátu "Ulice č.p., PSČ Město".
     *
     * @param string $ulice Název ulice
     * @param string $cp    Číslo popisné / orientační
     * @param string $mesto Název města nebo obce
     * @param string $psc   Poštovní směrovací číslo
     * @return string|null Naformátovaná adresa nebo null, pokud jsou všechna pole prázdná
     */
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

    /**
     * Rozparsuje uložený řetězec adresy zpět na jednotlivé složky pro předvyplnění formuláře.
     *
     * @param string|null $adresa Adresa uložená v databázi
     * @return array{ulice: string, cp: string, psc: string, mesto: string} Rozdělené části adresy
     */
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
            // Záložní fallback pro starší adresy v nestandardním formátu
            $result['ulice'] = $adresa;
        }

        return $result;
    }

    /**
     * Načte seznam všech uživatelských účtů v systému pro Superadmina.
     *
     * @return array Seznam všech uživatelů včetně názvu role
     */
    public function getAllUsers(): array {
        $sql = "SELECT u.id, u.id_role, u.uzivatelske_jmeno, u.jmeno, u.prijmeni, u.email, u.adresa, r.nazev AS role_nazev
                FROM uzivatele u
                JOIN role r ON u.id_role = r.id
                ORDER BY u.id ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Vrátí seznam přiřaditelných rolí (Zákazník, Dodavatel, Administrátor).
     *
     * @return array Seznam rolí
     */
    public function getAssignableRoles(): array {
        $stmt = $this->db->query("SELECT * FROM role WHERE id > 1 AND id < 5 ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Změní uživatelskou roli daného účtu.
     *
     * @param int $userId    ID uživatele
     * @param int $newRoleId ID nové role
     * @return bool True při úspěšné změně
     */
    public function updateUserRole(int $userId, int $newRoleId): bool {
        $stmt = $this->db->prepare("UPDATE uzivatele SET id_role = ? WHERE id = ?");
        return $stmt->execute([$newRoleId, $userId]);
    }

    /**
     * Odstraní uživatelský účet a zachová jeho historické objednávky (odpojením cizího klíče na NULL).
     *
     * @param int $userId ID uživatele ke smazání
     * @return bool True při úspěšném odstranění
     */
    public function deleteUser(int $userId): bool {
        $this->db->prepare("UPDATE objednavky SET id_uzivatele = NULL WHERE id_uzivatele = ?")->execute([$userId]);

        $stmt = $this->db->prepare("DELETE FROM uzivatele WHERE id = ?");
        return $stmt->execute([$userId]);
    }

    /**
     * Vytvoří nový uživatelský účet se zvolenou rolí z administrace Superadmina.
     *
     * @param array $data Údaje nového uživatele
     * @return int ID nově vytvořeného uživatele
     */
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

    /**
     * Načte seznam uživatelů pro administrátora seřazený tak, aby čekající žádosti o roli dodavatele byly nahoře.
     *
     * @return array Seznam uživatelů
     */
    public function getUsersForAdmin(): array {
        $sql = "SELECT u.id, u.uzivatelske_jmeno, u.jmeno, u.prijmeni, u.email, u.id_role, u.zadost_dodavatel, r.nazev AS role_nazev
                FROM uzivatele u
                JOIN role r ON u.id_role = r.id
                ORDER BY u.zadost_dodavatel DESC, u.id_role DESC, u.id ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Změní roli uživatele a zároveň vynuluje příznak čekající žádosti o roli dodavatele.
     *
     * @param int $userId    ID uživatele
     * @param int $newRoleId ID nové role
     * @return bool True při úspěšné aktualizaci
     */
    public function updateRoleAndClearRequest(int $userId, int $newRoleId): bool {
        $stmt = $this->db->prepare("UPDATE uzivatele SET id_role = ?, zadost_dodavatel = 0 WHERE id = ?");
        return $stmt->execute([$newRoleId, $userId]);
    }

    /**
     * Zamítne žádost o roli dodavatele (vynuluje příznak zadost_dodavatel bez změny role).
     *
     * @param int $userId ID uživatele
     * @return bool True při úspěšném vynulování příznaku
     */
    public function clearSupplierRequest(int $userId): bool {
        $stmt = $this->db->prepare("UPDATE uzivatele SET zadost_dodavatel = 0 WHERE id = ?");
        return $stmt->execute([$userId]);
    }
}