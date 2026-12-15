<?php
// Dispečink PČR MSK – trasy po silnicích (OSRM), cache tras, čekání na trasu.
// Idempotentní: bezpečné spouštět opakovaně při každém startu kontejneru.
declare(strict_types=1);
require __DIR__ . '/../db.php';
/** @var PDO $pdo */

function pcrAddColumn(PDO $pdo, string $table, string $column, string $ddl): void {
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $s->execute([$table, $column]);
    if ((int)$s->fetchColumn() === 0) $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$ddl}");
}

// Uložená trasa po silnicích pro aktuální pohyb jednotky.
pcrAddColumn($pdo, 'pcr_units', 'route_json', 'MEDIUMTEXT NULL');
pcrAddColumn($pdo, 'pcr_units', 'route_km', 'DOUBLE NULL');
// Cíl, na který jednotka čeká, dokud se nepodaří získat trasu po silnicích.
// Jednotka nikdy nejede přímkou – radši stojí a zkouší to znovu.
pcrAddColumn($pdo, 'pcr_units', 'pend_lat', 'DOUBLE NULL');
pcrAddColumn($pdo, 'pcr_units', 'pend_lng', 'DOUBLE NULL');
pcrAddColumn($pdo, 'pcr_units', 'pend_status', 'VARCHAR(30) NULL');
pcrAddColumn($pdo, 'pcr_units', 'pend_incident_id', 'INT NULL');

// Pohyb cíle pátrání po silnicích.
pcrAddColumn($pdo, 'pcr_incidents', 'target_route_json', 'MEDIUMTEXT NULL');
pcrAddColumn($pdo, 'pcr_incidents', 'target_from_lat', 'DOUBLE NULL');
pcrAddColumn($pdo, 'pcr_incidents', 'target_from_lng', 'DOUBLE NULL');
pcrAddColumn($pdo, 'pcr_incidents', 'target_to_lat', 'DOUBLE NULL');
pcrAddColumn($pdo, 'pcr_incidents', 'target_to_lng', 'DOUBLE NULL');
pcrAddColumn($pdo, 'pcr_incidents', 'target_move_start', 'DOUBLE NOT NULL DEFAULT 0');
pcrAddColumn($pdo, 'pcr_incidents', 'target_move_end', 'DOUBLE NOT NULL DEFAULT 0');

// Cache tras z OSRM (klíč = souřadnice zaokrouhlené na ~100 m), sdílená
// napříč směnami, aby se veřejné OSRM nevolalo při každém pohybu.
$pdo->exec("CREATE TABLE IF NOT EXISTS pcr_route_cache (
 cache_key VARCHAR(80) PRIMARY KEY, route_json MEDIUMTEXT NOT NULL,
 distance_km DOUBLE NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

echo "080 OK\n";
