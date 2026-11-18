<?php
class OrderModel {
    private ?PDO $db;

    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    public function createOrder(?int $userId, array $customerData, array $cartItems): int {
        try {
            $this->db->beginTransaction();

            // 1. Vložení hlavičky objednávky (id_stav = 1 je 'Čeká na zpracování')
            $sqlOrder = "INSERT INTO objednavky (id_uzivatele, id_stav, jmeno, prijmeni, email, adresa_doruceni)
                         VALUES (:id_uzivatele, 1, :jmeno, :prijmeni, :email, :adresa)";
            $stmtOrder = $this->db->prepare($sqlOrder);
            $stmtOrder->execute([
                ':id_uzivatele' => $userId,
                ':jmeno'        => $customerData['jmeno'],
                ':prijmeni'     => $customerData['prijmeni'],
                ':email'        => $customerData['email'],
                ':adresa'       => $customerData['adresa_doruceni']
            ]);

            $orderId = (int)$this->db->lastInsertId();

            // 2. Příprava dotazů pro položky a odečet ze skladu
            $sqlItem = "INSERT INTO polozky_objednavky (id_objednavky, id_produktu, pocet, velikost, cena_za_kus)
                        VALUES (:id_objednavky, :id_produktu, :pocet, :velikost, :cena_za_kus)";
            $stmtItem = $this->db->prepare($sqlItem);

            $sqlStock = "UPDATE produkty SET pocet = pocet - :pocet WHERE id = :id_produktu AND pocet >= :pocet_check";
            $stmtStock = $this->db->prepare($sqlStock);

            foreach ($cartItems as $item) {
                // Kontrola a odečtení ze skladu
                $stmtStock->execute([
                    ':pocet'       => $item['pocet'],
                    ':id_produktu' => $item['id_produktu'],
                    ':pocet_check' => $item['pocet']
                ]);

                if ($stmtStock->rowCount() === 0) {
                    throw new Exception("Produkt '{$item['nazev']}' již není skladem v požadovaném množství.");
                }

                // Uložení položky objednávky
                $stmtItem->execute([
                    ':id_objednavky' => $orderId,
                    ':id_produktu'   => $item['id_produktu'],
                    ':pocet'         => $item['pocet'],
                    ':velikost'      => $item['velikost'],
                    ':cena_za_kus'   => $item['cena_za_kus']
                ]);
            }

            $this->db->commit();
            return $orderId;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
    public function getOrdersByUserId(int $userId): array {
        $sql = "SELECT o.*, s.nazev AS stav_nazev
                FROM objednavky o
                JOIN stav_objednavky s ON o.id_stav = s.id
                WHERE o.id_uzivatele = ?
                ORDER BY o.datum_a_cas DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        $objednavky = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sqlItems = "SELECT po.*, p.nazev, p.img
                     FROM polozky_objednavky po
                     JOIN produkty p ON po.id_produktu = p.id
                     WHERE po.id_objednavky = ?";
        $stmtItems = $this->db->prepare($sqlItems);

        foreach ($objednavky as &$obj) {
            $stmtItems->execute([$obj['id']]);
            $obj['polozky'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            $celkem = 0;
            foreach ($obj['polozky'] as $pol) {
                $celkem += (float)$pol['cena_za_kus'] * (int)$pol['pocet'];
            }
            $obj['celkova_cena'] = $celkem;
        }

        return $objednavky;
    }
}