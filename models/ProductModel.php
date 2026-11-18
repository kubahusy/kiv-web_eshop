<?php
class ProductModel {
    private ?PDO $db;

    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    public function getCategories(): array {
        $stmt = $this->db->query("SELECT * FROM kategorie");
        return $stmt->fetchAll();
    }

    public function getGenders(): array {
        $stmt = $this->db->query("SELECT * FROM pohlavi");
        return $stmt->fetchAll();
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

    public function getFilteredProducts(array $filters = []): array {
        $sql = "SELECT * FROM produkty WHERE 1=1";
        $params = [];

        // Filtrování podle kategorií
        if (!empty($filters['kategorie']) && is_array($filters['kategorie'])) {
            $placeholders = implode(',', array_fill(0, count($filters['kategorie']), '?'));
            $sql .= " AND id_kategorie IN ($placeholders)";
            foreach ($filters['kategorie'] as $katId) {
                $params[] = $katId;
            }
        }

        // Filtrování podle pohlaví
        if (!empty($filters['pohlavi']) && is_array($filters['pohlavi'])) {
            $placeholders = implode(',', array_fill(0, count($filters['pohlavi']), '?'));
            $sql .= " AND id_pohlavi IN ($placeholders)";
            foreach ($filters['pohlavi'] as $pohlId) {
                $params[] = $pohlId;
            }
        }

        // Filtrování podle maximální ceny z posuvníku
        if (isset($filters['max_cena']) && $filters['max_cena'] !== '') {
            $sql .= " AND (cena * (1 - COALESCE(sleva, 0) / 100)) <= ?";
            $params[] = $filters['max_cena'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public function canUserReview(int $userId, int $productId): bool {
    // 1. Zkontrolujeme, zda už uživatel tento produkt nerecenzoval
    $stmtCheck = $this->db->prepare("SELECT COUNT(*) FROM recenze WHERE id_uzivatele = ? AND id_produktu = ?");
    $stmtCheck->execute([$userId, $productId]);
    if ($stmtCheck->fetchColumn() > 0) {
        return false;
    }

    // 2. Zkontrolujeme, zda má uživatel dokončenou/nezrušenou objednávku s tímto produktem
    // (id_stav != 5 znamená, že objednávka nebyla zrušena; případně můžeš dát id_stav = 4 pro 'Doručena')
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