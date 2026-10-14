<?php
require_once 'models/Database.php';

$database = new Database();
$db = $database->connect();

if ($db) {
    echo "<h1>Připojení k databázi proběhlo úspěšně!</h1>";
}
