<?php
namespace App\Models;

use PDO;
use Exception;

/**
 * Model pro správu objednávek, jejich položek a skladových zásob při objednání či stornu.
 *
 * @package App\Models
 */
class OrderModel {
    /** @var PDO|null Aktivní databázové připojení */
    private ?PDO $db;

    /**
     * Inicializuje model objednávek.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    /**
     * Vytvoří novou objednávku v databázové transakci a odečte objednané kusy ze skladu.
     *
     * @param int|null $userId       ID přihlášeného uživatele nebo null pro nákup jako host
     * @param array    $customerData Asociativní pole doručovacích údajů (jmeno, prijmeni, email, adresa_doruceni)
     * @param array    $cartItems    Seznam položek z nákupního košíku
     * @return int ID nově vytvořené objednávky
     * @throws Exception Pokud některý produkt nemá dostatek kusů skladem nebo selže transakce
     */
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

    /**
     * Načte všechny objednávky konkrétního uživatele včetně jejich položek.
     *
     * @param int $userId ID uživatele
     * @return array Seznam objednávek seřazený od nejnovějších
     */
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

    /**
     * Načte všechny objednávky v systému pro správu dodavatelem.
     *
     * @return array Seznam všech objednávek včetně položek a uživatelského jména
     */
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

    /**
     * Připojí k seznamu objednávek jejich jednotlivé položky a vypočítá celkovou cenu každé objednávky.
     *
     * @param array $objednavky Pole hlaviček objednávek
     * @return array Obohacené pole objednávek s klíči 'polozky' a 'celkova_cena'
     */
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

    /**
     * Vrátí číselník všech možných stavů objednávky.
     *
     * @return array Seznam stavů objednávky
     */
    public function getOrderStatuses(): array {
        $stmt = $this->db->query("SELECT * FROM stav_objednavky ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Změní stav objednávky a automaticky upraví skladové zásoby při zrušení nebo obnovení objednávky.
     *
     * @param int $orderId     ID objednávky
     * @param int $newStatusId ID nového stavu objednávky
     * @return void
     * @throws Exception Pokud objednávka neexistuje nebo při obnovení chybí zboží skladem
     */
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

                // Zrušení objednávky -> vrácení kusů zpět na sklad
                if ($currentStatusId !== 5 && $newStatusId === 5) {
                    $stmtReturn = $this->db->prepare("UPDATE produkty SET pocet = pocet + ? WHERE id = ?");
                    foreach ($items as $item) {
                        $stmtReturn->execute([(int)$item['pocet'], (int)$item['id_produktu']]);
                    }
                }

                // Obnovení dříve zrušené objednávky -> opětovné odečtení ze skladu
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