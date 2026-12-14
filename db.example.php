<?php
// db.example.php – ukázková konfigurace databáze
// 1) Zkopíruj tento soubor jako db.php
// 2) Doplň vlastní údaje k databázi
// 3) db.php nikdy neposílej na GitHub

declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

// =============================
// NASTAVENÍ DATABÁZE
// =============================

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_port = getenv('DB_PORT') ?: '3306';
$db_name = getenv('DB_NAME') ?: 'dispecink_izs_msk';
$db_user = getenv('DB_USER') ?: 'database_user';
$db_pass = getenv('DB_PASS') ?: 'database_password';
$db_charset = 'utf8mb4';

// Prefix tabulek hry, aby se nemíchaly s jinou aplikací ve stejné DB.
define('DB_PREFIX', 'disp_');

// =============================
// PŘIPOJENÍ PDO
// =============================

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset={$db_charset}";

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Databáze musí používat stejné časové pásmo jako PHP (Europe/Prague),
    // jinak NOW() vrací UTC a časy v logu jsou o hodinu pozadu.
    $offset = (new DateTimeZone('Europe/Prague'))->getOffset(new DateTime('now', new DateTimeZone('Europe/Prague')));
    $sign = $offset < 0 ? '-' : '+';
    $offset = abs($offset);
    $pdo->exec(sprintf("SET time_zone = '%s%02d:%02d'", $sign, intdiv($offset, 3600), intdiv($offset % 3600, 60)));
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => 'Chyba připojení k databázi.'
        // V produkci nezobrazuj $e->getMessage(), aby neunikly detaily DB.
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Pomocná funkce pro názvy tabulek.
function table_name(string $name): string
{
    return DB_PREFIX . $name;
}
