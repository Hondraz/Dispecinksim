<?php
// Dispečink PČR MSK – statické skryté pátrání, fronta lustrací, výkon.
// Idempotentní: bezpečné spouštět opakovaně při každém startu kontejneru.
declare(strict_types=1);
require __DIR__ . '/../db.php';
/** @var PDO $pdo */

function pcrAddColumn090(PDO $pdo, string $table, string $column, string $ddl): void {
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $s->execute([$table, $column]);
    if ((int)$s->fetchColumn() === 0) $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$ddl}");
}

// Pátrání: cíl statický a skrytý (target_lat/lng), klientovi se posílá
// jen poslední zahlédnutí (last_seen_*), dokud stopa nevychladne.
pcrAddColumn090($pdo, 'pcr_incidents', 'target_known', 'TINYINT NOT NULL DEFAULT 0');
pcrAddColumn090($pdo, 'pcr_incidents', 'target_seen_min', 'DOUBLE NOT NULL DEFAULT 0');
pcrAddColumn090($pdo, 'pcr_incidents', 'last_seen_lat', 'DOUBLE NULL');
pcrAddColumn090($pdo, 'pcr_incidents', 'last_seen_lng', 'DOUBLE NULL');
// Fronta žádostí o lustraci (malé okno bokem v UI).
pcrAddColumn090($pdo, 'pcr_incidents', 'check_requested', 'TINYINT NOT NULL DEFAULT 0');
pcrAddColumn090($pdo, 'pcr_incidents', 'check_requested_by', 'VARCHAR(80) NULL');
// Přesný čas ticku vč. zlomků sekundy (poll každou sekundu).
$pdo->exec('ALTER TABLE pcr_shifts MODIFY last_tick DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)');
// Indexy pro tick a state poll.
foreach ([
    ['pcr_units', 'idx_shift_status', '(shift_id,status)'],
    ['pcr_incidents', 'idx_shift_search', '(shift_id,search_active)'],
] as [$table, $index, $cols]) {
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?');
    $s->execute([$table, $index]);
    if ((int)$s->fetchColumn() === 0) $pdo->exec("ALTER TABLE {$table} ADD INDEX {$index} {$cols}");
}

pcrAddColumn090($pdo, 'pcr_shift_players', 'is_npc', 'TINYINT NOT NULL DEFAULT 0');
pcrAddColumn090($pdo, 'pcr_incidents', 'npc_warned', 'TINYINT NOT NULL DEFAULT 0');

echo "090 OK\n";
