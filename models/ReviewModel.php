<?php
namespace App\Models;

use PDO;
use Exception;

/**
 * Model pro správu zákaznických recenzí, hodnocení hvězdičkami a hlasování o užitečnosti recenzí.
 *
 * @package App\Models
 */
class ReviewModel {
    /** @var PDO|null Aktivní databázové připojení */
    private ?PDO $db;

    /**
     * Inicializuje model recenzí.
     *
     * @param PDO|null $db Instance PDO připojení
     */
    public function __construct(?PDO $db) {
        $this->db = $db;
    }

    /**
     * Načte všechny recenze ke konkrétnímu produktu seřazené podle užitečnosti (skóre like - dislike).
     *
     * @param int      $productId     ID produktu
     * @param int|null $currentUserId ID aktuálně přihlášeného uživatele (pro zjištění vlastního hlasu)
     * @return array Seznam recenzí včetně počtu hlasů a jména autora
     */
    public function getReviewsByProductId(int $productId, ?int $currentUserId = null): array {
        $sql = "SELECT r.*,
                       u.uzivatelske_jmeno,
                       COALESCE(SUM(CASE WHEN rh.hlas = 'like' THEN 1 ELSE 0 END), 0) AS likes,
                       COALESCE(SUM(CASE WHEN rh.hlas = 'dislike' THEN 1 ELSE 0 END), 0) AS dislikes,
                       MAX(CASE WHEN rh.id_uzivatele = :uid THEN rh.hlas ELSE NULL END) AS muj_hlas
                FROM recenze r
                JOIN uzivatele u ON r.id_uzivatele = u.id
                LEFT JOIN recenze_hlasy rh ON r.id = rh.id_recenze
                WHERE r.id_produktu = :pid
                GROUP BY r.id, u.uzivatelske_jmeno
                ORDER BY COALESCE(SUM(CASE WHEN rh.hlas = 'like' THEN 1 ELSE -1 END), 0) DESC, r.datum_a_cas DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':pid' => $productId,
            ':uid' => $currentUserId ?? 0
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Vypočítá celkový počet recenzí a průměrné hodnocení daného produktu.
     *
     * @param int $productId ID produktu
     * @return array{pocet: int, prumer: float} Statistiky hodnocení produktu
     */
    public function getProductRatingStats(int $productId): array {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS pocet, COALESCE(AVG(hodnoceni), 0) AS prumer FROM recenze WHERE id_produktu = ?");
        $stmt->execute([$productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'pocet'  => (int)($row['pocet'] ?? 0),
            'prumer' => round((float)($row['prumer'] ?? 0), 1)
        ];
    }

    /**
     * Ověří, zda uživatel již daný produkt v minulosti hodnotil.
     *
     * @param int $userId    ID uživatele
     * @param int $productId ID produktu
     * @return bool True, pokud recenze již existuje
     */
    public function hasUserReviewed(int $userId, int $productId): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM recenze WHERE id_uzivatele = ? AND id_produktu = ?");
        $stmt->execute([$userId, $productId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Zkontroluje, zda uživatel splňuje podmínky pro přidání recenze (produkt zakoupil a ještě jej nehodnotil).
     *
     * @param int $userId    ID uživatele
     * @param int $productId ID produktu
     * @return bool True, pokud uživatel může vložit recenzi
     */
    public function canUserReview(int $userId, int $productId): bool {
        if ($this->hasUserReviewed($userId, $productId)) {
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

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Uloží novou recenzi k produktu po ověření oprávnění uživatele.
     *
     * @param int         $productId ID produktu
     * @param int         $userId    ID autora recenze
     * @param int         $hodnoceni Počet hvězdiček (1–5)
     * @param string|null $komentar  Volitelný slovní komentář
     * @return void
     * @throws Exception Pokud uživatel nesplňuje podmínky pro vložení recenze
     */
    public function addReview(int $productId, int $userId, int $hodnoceni, ?string $komentar): void {
        if (!$this->canUserReview($userId, $productId)) {
            throw new Exception('Recenzi můžete přidat pouze k zakoupenému produktu, a to maximálně jednou.');
        }

        $stmt = $this->db->prepare("INSERT INTO recenze (id_produktu, id_uzivatele, hodnoceni, komentar) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $userId, $hodnoceni, $komentar]);
    }

    /**
     * Přepne hlas uživatele (like/dislike) u cizí recenze — vloží nový, zruší stejný nebo změní opačný hlas.
     *
     * @param int    $reviewId ID recenze
     * @param int    $userId   ID hlasujícího uživatele
     * @param string $hlas     Typ hlasu ('like' nebo 'dislike')
     * @return void
     * @throws Exception Pokud je hlas neplatný, recenze neexistuje nebo uživatel hodnotí vlastní recenzi
     */
    public function toggleVote(int $reviewId, int $userId, string $hlas): void {
        if (!in_array($hlas, ['like', 'dislike'], true)) {
            throw new Exception('Neplatný typ hlasu.');
        }

        $stmtOwner = $this->db->prepare("SELECT id_uzivatele FROM recenze WHERE id = ?");
        $stmtOwner->execute([$reviewId]);
        $ownerId = $stmtOwner->fetchColumn();

        if ($ownerId === false) {
            throw new Exception('Recenze nebyla nalezena.');
        }

        if ((int)$ownerId === $userId) {
            throw new Exception('Nemůžete hodnotit vlastní recenzi.');
        }

        $stmtCheck = $this->db->prepare("SELECT id, hlas FROM recenze_hlasy WHERE id_recenze = ? AND id_uzivatele = ?");
        $stmtCheck->execute([$reviewId, $userId]);
        $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            $stmtIns = $this->db->prepare("INSERT INTO recenze_hlasy (id_recenze, id_uzivatele, hlas) VALUES (?, ?, ?)");
            $stmtIns->execute([$reviewId, $userId, $hlas]);
        } elseif ($existing['hlas'] === $hlas) {
            $stmtDel = $this->db->prepare("DELETE FROM recenze_hlasy WHERE id = ?");
            $stmtDel->execute([(int)$existing['id']]);
        } else {
            $stmtUpd = $this->db->prepare("UPDATE recenze_hlasy SET hlas = ? WHERE id = ?");
            $stmtUpd->execute([$hlas, (int)$existing['id']]);
        }
    }

    /**
     * Načte všechny recenze v systému pro moderování administrátorem.
     *
     * @return array Seznam všech recenzí včetně detailů produktu, autora a počtu hlasů
     */
    public function getAllReviews(): array {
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
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Trvale odstraní recenzi z databáze.
     *
     * @param int $reviewId ID recenze ke smazání
     * @return bool True při úspěšném odstranění
     */
    public function deleteReview(int $reviewId): bool {
        $stmt = $this->db->prepare("DELETE FROM recenze WHERE id = ?");
        return $stmt->execute([$reviewId]);
    }
}