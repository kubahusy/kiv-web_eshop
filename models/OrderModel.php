<?php
namespace App\Models;

use PDO;
use Exception;
class OrderModel {
    private ?PDO $db;

    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    public function createOrder(?int $userId, array $customerData, array $cartItems): int {
        try {
            $this->db->beginTransaction();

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

            $sqlItem = "INSERT INTO polozky_objednavky (id_objednavky, id_produktu, pocet, velikost, cena_za_kus)
                        VALUES (:id_objednavky, :id_produktu, :pocet, :velikost, :cena_za_kus)";
            $stmtItem = $this->db->prepare($sqlItem);

            $sqlStock = "UPDATE produkty SET pocet = pocet - :pocet WHERE id = :id_produktu AND pocet >= :pocet_check";
            $stmtStock = $this->db->prepare($sqlStock);

            foreach ($cartItems as $item) {
                $stmtStock->execute([
                    ':pocet'       => $item['pocet'],
                    ':id_produktu' => $item['id_produktu'],
                    ':pocet_check' => $item['pocet']
                ]);

                if ($stmtStock->rowCount() === 0) {
                    throw new Exception("Produkt '{$item['nazev']}' již není skladem v požadovaném množství.");
                }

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

        return $this->attachItemsToOrders($objednavky);
    }

    public function getAllOrders(): array {
        $sql = "SELECT o.*, s.nazev AS stav_nazev, u.uzivatelske_jmeno
                FROM objednavky o
                JOIN stav_objednavky s ON o.id_stav = s.id
                LEFT JOIN uzivatele u ON o.id_uzivatele = u.id
                ORDER BY o.datum_a_cas DESC";
        $stmt = $this->db->query($sql);
        $objednavky = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->attachItemsToOrders($objednavky);
    }

    private function attachItemsToOrders(array $objednavky): array {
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

    public function getOrderStatuses(): array {
        $stmt = $this->db->query("SELECT * FROM stav_objednavky ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateOrderStatus(int $orderId, int $newStatusId): void {
        try {
            $this->db->beginTransaction();

            $stmtCur = $this->db->prepare("SELECT id_stav FROM objednavky WHERE id = ? FOR UPDATE");
            $stmtCur->execute([$orderId]);
            $currentStatusId = (int)$stmtCur->fetchColumn();

            if ($currentStatusId === 0) {
                throw new Exception('Objednávka nebyla nalezena.');
            }

            if ($currentStatusId !== $newStatusId) {
                $stmtItems = $this->db->prepare("SELECT id_produktu, pocet FROM polozky_objednavky WHERE id_objednavky = ?");
                $stmtItems->execute([$orderId]);
                $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                // Zrušení objednávky -> vrátíme kusy zpět na sklad
                if ($currentStatusId !== 5 && $newStatusId === 5) {
                    $stmtReturn = $this->db->prepare("UPDATE produkty SET pocet = pocet + ? WHERE id = ?");
                    foreach ($items as $item) {
                        $stmtReturn->execute([(int)$item['pocet'], (int)$item['id_produktu']]);
                    }
                }

                // Obnovení dříve zrušené objednávky -> znovu odečteme ze skladu
                if ($currentStatusId === 5 && $newStatusId !== 5) {
                    $stmtTake = $this->db->prepare("UPDATE produkty SET pocet = pocet - ? WHERE id = ? AND pocet >= ?");
                    foreach ($items as $item) {
                        $stmtTake->execute([(int)$item['pocet'], (int)$item['id_produktu'], (int)$item['pocet']]);
                        if ($stmtTake->rowCount() === 0) {
                            throw new Exception('Nelze obnovit objednávku — některý z produktů už nemá dostatek kusů skladem.');
                        }
                    }
                }

                $stmtUpd = $this->db->prepare("UPDATE objednavky SET id_stav = ? WHERE id = ?");
                $stmtUpd->execute([$newStatusId, $orderId]);
            }

            $this->db->commit();
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}