<?php
namespace App\Models;

use PDO;
use PDOException;

/**
 * Třída zajišťující připojení k relační databázi MySQL/MariaDB přes rozhraní PDO.
 *
 * @package App\Models
 */
class DatabaseModel {
    /** @var string Adresa databázového serveru */
    private string $host = 'localhost';

    /** @var string Název databázového schématu */
    private string $db_name = 'eshop';

    /** @var string Přihlašovací jméno k databázi */
    private string $username = 'root';

    /** @var string Přihlašovací heslo k databázi */
    private string $password = '';

    /** @var PDO|null sdílená instance PDO připojení */
    private ?PDO $conn = null;

    /**
     * Naváže nebo vrátí existující PDO připojení k databázi.
     *
     * @return PDO|null Aktivní instance PDO připojení
     */
    public function connect(): ?PDO {
        if ($this->conn === null) {
            try {
                $this->conn = new PDO(
                    "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                    $this->username,
                    $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                echo "Chyba připojení k databázi: " . $e->getMessage();
                exit;
            }
        }
        return $this->conn;
    }
}