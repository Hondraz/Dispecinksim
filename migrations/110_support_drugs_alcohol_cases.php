<?php
// Dispečink PČR MSK – potvrzení posil z okresu hráče, drogy, alkoholové
// kontroly, velký katalog případů, eCall/tísňové tlačítko. Idempotentní.
declare(strict_types=1);
require __DIR__ . '/../db.php';
/** @var PDO $pdo */

function pcrAddColumn110(PDO $pdo, string $table, string $column, string $ddl): void {
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $s->execute([$table, $column]);
    if ((int)$s->fetchColumn() === 0) $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$ddl}");
}

// Startovní den v týdnu směny (ISO 1=Po .. 7=Ne, výchozí pátek) –
// alkoholové kontroly běží pátek/sobotu večer a v noci.
pcrAddColumn110($pdo, 'pcr_shifts', 'start_dow', 'INT NOT NULL DEFAULT 5');
// Anglické texty událostí, výsledek akce (drogy) a strukturovaná data
// (eCall z auta, tísňové tlačítko, varianta drogové akce).
pcrAddColumn110($pdo, 'pcr_incidents', 'title_en', 'VARCHAR(160) NULL');
pcrAddColumn110($pdo, 'pcr_incidents', 'description_en', 'TEXT NULL');
pcrAddColumn110($pdo, 'pcr_incidents', 'outcome', 'VARCHAR(40) NULL');
pcrAddColumn110($pdo, 'pcr_incidents', 'detail_json', 'TEXT NULL');
// Kdy má přijít další řidič na alkoholovou kontrolu.
pcrAddColumn110($pdo, 'pcr_incidents', 'next_event_min', 'DOUBLE NOT NULL DEFAULT 0');

// Žádosti o povolení vyslat jednotku z okresu lidského hráče.
// Bez potvrzení hráče jednotka z jeho okresu nevyjede.
$pdo->exec("CREATE TABLE IF NOT EXISTS pcr_support_requests (
 id INT AUTO_INCREMENT PRIMARY KEY, shift_id INT NOT NULL, incident_id INT NOT NULL,
 unit_id INT NOT NULL, kind VARCHAR(30) NOT NULL, from_nick VARCHAR(80) NOT NULL,
 from_district VARCHAR(40) NOT NULL DEFAULT '', to_user_id INT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 created_min DOUBLE NOT NULL DEFAULT 0, decided_min DOUBLE NULL,
 INDEX idx_shift_status(shift_id,status), INDEX idx_to_user(to_user_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

echo "110 OK\n";
