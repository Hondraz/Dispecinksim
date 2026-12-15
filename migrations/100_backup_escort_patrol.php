<?php
// Dispečink PČR MSK – žádosti hlídek o posily, automatické eskorty,
// pojistky proti zaseknutým hlídkám. Idempotentní.
declare(strict_types=1);
require __DIR__ . '/../db.php';
/** @var PDO $pdo */

function pcrAddColumn100(PDO $pdo, string $table, string $column, string $ddl): void {
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $s->execute([$table, $column]);
    if ((int)$s->fetchColumn() === 0) $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$ddl}");
}

// Žádost hlídky o posily (boční okno jako lustrace, ať se neztratí v rádiu).
pcrAddColumn100($pdo, 'pcr_incidents', 'backup_requested', 'TINYINT NOT NULL DEFAULT 0');
pcrAddColumn100($pdo, 'pcr_incidents', 'backup_requested_by', 'VARCHAR(80) NULL');
pcrAddColumn100($pdo, 'pcr_incidents', 'backup_requested_min', 'DOUBLE NOT NULL DEFAULT 0');
// Hlídkové body, na které vede nesmyslná objížďka / trasa nejde získat –
// hlídka si je pamatuje a příště volí jiný bod, místo aby stála.
pcrAddColumn100($pdo, 'pcr_units', 'patrol_skip', "VARCHAR(50) NOT NULL DEFAULT ''");
// Od kdy jednotka čeká na trasu (pojistka proti nekonečnému čekání).
pcrAddColumn100($pdo, 'pcr_units', 'pend_since', 'DOUBLE NULL');

// Kam hlídka veze zadrženou osobu (název OOP pro rádio/UI).
pcrAddColumn100($pdo, 'pcr_units', 'escort_to', 'VARCHAR(120) NULL');

echo "100 OK\n";
