<?php
class ProductModel {
    private ?PDO $db;

    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    public function getCategories(): array {
        $stmt = $this->db->query("SELECT * FROM kategorie ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGenders(): array {
        $stmt = $this->db->query("SELECT * FROM pohlavi ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPriceBounds(): array {
        $sql = "SELECT 
                    FLOOR(MIN(cena * (1 - COALESCE(sleva, 0) / 100))) AS min_cena,
                    CEIL(MAX(cena * (1 - COALESCE(sleva, 0) / 100))) AS max_cena
                FROM produkty";
        $stmt = $this->db->query($sql);
        $bounds = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'min' => (int)($bounds['min_cena'] ?? 0),
            'max' => (int)($bounds['max_cena'] ?? 5000),
        ];
    }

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

    public function deleteProduct(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM produkty WHERE id = ?");
        return $stmt->execute([$id]);
    }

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

    public function canUserReview(int $userId, int $productId): bool {
        $stmtCheck = $this->db->prepare("SELECT COUNT(*) FROM recenze WHERE id_uzivatele = ? AND id_produktu = ?");
        $stmtCheck->execute([$userId, $productId]);
        if ($stmtCheck->fetchColumn() > 0) {
            return false;
        }

        $sql = "SELECT COUNT(*) 
                FROM objednavky o
                JOIN polozky_objednavky po ON o.id = po.id_objednavky
                WHERE o.id_uzivatele = ? 
                  AND po.id_produktu = ? 
                  AND o.id_stav != 5";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $productId]);

        return $stmt->fetchColumn() > 0;
    }
}