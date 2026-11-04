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
    if (!empty($filters['max_cena'])) {
        // Vypočítá zlevněnou cenu: cena * (1 - sleva / 100)
        $sql .= " AND (cena * (1 - COALESCE(sleva, 0) / 100)) <= ?";
        $params[] = $filters['max_cena'];
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
}