<?php
namespace App\Models;

use PDO;

/**
 * Model pro správu katalogu obuvi, kategorií, cílových skupin a filtrování produktů.
 *
 * @package App\Models
 */
class ProductModel {
    /** @var PDO|null Aktivní databázové připojení */
    private ?PDO $db;

    /**
     * Inicializuje model produktů.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    /**
     * Vrátí seznam všech kategorií obuvi.
     *
     * @return array Pole kategorií
     */
    public function getCategories(): array {
        $stmt = $this->db->query("SELECT * FROM kategorie ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Vrátí seznam cílových skupin (Pánské, Dámské, Dětské).
     *
     * @return array Pole cílových skupin
     */
    public function getGenders(): array {
        $stmt = $this->db->query("SELECT * FROM pohlavi ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Zjistí minimální a maximální cenu produktů odpovídajících vybraným kategoriím a cílovým skupinám.
     *
     * @param array $filters Asociativní pole filtrů ('kategorie', 'pohlavi')
     * @return array{min: int, max: int} Asociativní pole s klíči 'min' a 'max'
     */
    public function getPriceBounds(array $filters = []): array {
        $sql = "SELECT 
                    FLOOR(MIN(cena * (1 - COALESCE(sleva, 0) / 100))) AS min_cena,
                    CEIL(MAX(cena * (1 - COALESCE(sleva, 0) / 100))) AS max_cena
                FROM produkty
                WHERE 1=1";
        $params = [];

        if (!empty($filters['kategorie']) && is_array($filters['kategorie'])) {
            $placeholders = implode(',', array_fill(0, count($filters['kategorie']), '?'));
            $sql .= " AND id_kategorie IN ($placeholders)";
            foreach ($filters['kategorie'] as $katId) {
                $params[] = (int)$katId;
            }
        }

        if (!empty($filters['pohlavi']) && is_array($filters['pohlavi'])) {
            $placeholders = implode(',', array_fill(0, count($filters['pohlavi']), '?'));
            $sql .= " AND id_pohlavi IN ($placeholders)";
            foreach ($filters['pohlavi'] as $pohlId) {
                $params[] = (int)$pohlId;
            }
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $bounds = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'min' => (int)($bounds['min_cena'] ?? 0),
            'max' => (int)($bounds['max_cena'] ?? 5000),
        ];
    }

    /**
     * Načte všechny produkty včetně názvu kategorie, cílové skupiny a počtu prodaných kusů.
     *
     * @return array Seznam produktů pro dodavatelskou správu
     */
    public function getAllProductsWithDetails(): array {
        $sql = "SELECT p.*,
                       k.nazev AS kategorie_nazev,
                       poh.nazev AS pohlavi_nazev,
                       COALESCE(SUM(CASE WHEN o.id_stav != 5 THEN po.pocet ELSE 0 END), 0) AS prodano_ks
                FROM produkty p
                LEFT JOIN kategorie k ON p.id_kategorie = k.id
                LEFT JOIN pohlavi poh ON p.id_pohlavi = poh.id
                LEFT JOIN polozky_objednavky po ON p.id = po.id_produktu
                LEFT JOIN objednavky o ON po.id_objednavky = o.id
                GROUP BY p.id, k.nazev, poh.nazev
                ORDER BY p.id DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Vyhledá detail konkrétního produktu podle jeho ID.
     *
     * @param int $id ID produktu
     * @return array|null Data produktu nebo null, pokud produkt neexistuje
     */
    public function getProductById(int $id): ?array {
        $sql = "SELECT p.*, k.nazev AS kategorie_nazev, poh.nazev AS pohlavi_nazev
                FROM produkty p
                LEFT JOIN kategorie k ON p.id_kategorie = k.id
                LEFT JOIN pohlavi poh ON p.id_pohlavi = poh.id
                WHERE p.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $produkt = $stmt->fetch(PDO::FETCH_ASSOC);

        return $produkt ?: null;
    }

    /**
     * Vloží nový produkt do databáze.
     *
     * @param array $data Asociativní pole atributů produktu
     * @return int ID nově vloženého produktu
     */
    public function createProduct(array $data): int {
        $sql = "INSERT INTO produkty (nazev, popis, cena, pocet, img, sleva, id_kategorie, id_pohlavi)
                VALUES (:nazev, :popis, :cena, :pocet, :img, :sleva, :id_kategorie, :id_pohlavi)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nazev'        => $data['nazev'],
            ':popis'        => $data['popis'],
            ':cena'         => $data['cena'],
            ':pocet'        => $data['pocet'],
            ':img'          => $data['img'],
            ':sleva'        => $data['sleva'],
            ':id_kategorie' => $data['id_kategorie'],
            ':id_pohlavi'   => $data['id_pohlavi']
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Aktualizuje údaje existujícího produktu v databázi.
     *
     * @param int   $id   ID upravovaného produktu
     * @param array $data Asociativní pole aktualizovaných hodnot
     * @return bool True při úspěšné aktualizaci
     */
    public function updateProduct(int $id, array $data): bool {
        $sql = "UPDATE produkty
                SET nazev = :nazev,
                    popis = :popis,
                    cena = :cena,
                    pocet = :pocet,
                    img = :img,
                    sleva = :sleva,
                    id_kategorie = :id_kategorie,
                    id_pohlavi = :id_pohlavi
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nazev'        => $data['nazev'],
            ':popis'        => $data['popis'],
            ':cena'         => $data['cena'],
            ':pocet'        => $data['pocet'],
            ':img'          => $data['img'],
            ':sleva'        => $data['sleva'],
            ':id_kategorie' => $data['id_kategorie'],
            ':id_pohlavi'   => $data['id_pohlavi'],
            ':id'           => $id
        ]);
    }

    /**
     * Odstraní produkt z databáze podle ID.
     *
     * @param int $id ID produktu ke smazání
     * @return bool True při úspěšném smazání
     */
    public function deleteProduct(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM produkty WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Vrátí seznam produktů odpovídajících zadaným filtrům (kategorie, cílová skupina, maximální cena).
     *
     * @param array $filters Asociativní pole filtrů ('kategorie', 'pohlavi', 'max_cena')
     * @return array Pole vyfiltrovaných produktů
     */
    public function getFilteredProducts(array $filters = []): array {
        $sql = "SELECT * FROM produkty WHERE 1=1";
        $params = [];

        if (!empty($filters['kategorie']) && is_array($filters['kategorie'])) {
            $placeholders = implode(',', array_fill(0, count($filters['kategorie']), '?'));
            $sql .= " AND id_kategorie IN ($placeholders)";
            foreach ($filters['kategorie'] as $katId) {
                $params[] = $katId;
            }
        }

        if (!empty($filters['pohlavi']) && is_array($filters['pohlavi'])) {
            $placeholders = implode(',', array_fill(0, count($filters['pohlavi']), '?'));
            $sql .= " AND id_pohlavi IN ($placeholders)";
            foreach ($filters['pohlavi'] as $pohlId) {
                $params[] = $pohlId;
            }
        }

        if (isset($filters['max_cena']) && $filters['max_cena'] !== '') {
            $sql .= " AND (cena * (1 - COALESCE(sleva, 0) / 100)) <= ?";
            $params[] = $filters['max_cena'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}