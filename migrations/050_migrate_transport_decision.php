<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/../db.php';

header('Content-Type: text/html; charset=utf-8');

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function tt(string $name): string { return function_exists('table_name') ? table_name($name) : 'disp_' . $name; }
function col_exists(PDO $pdo, string $table, string $column): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $s->execute([$table, $column]);
    return (int)$s->fetchColumn() > 0;
}
function add_col(PDO $pdo, string $table, string $column, string $definition, array &$changes): void {
    if (col_exists($pdo, $table, $column)) {
        $changes[] = "OK: {$column} už existuje";
        return;
    }
    $safe = '`' . str_replace('`', '``', $column) . '`';
    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$safe} {$definition}");
    $changes[] = "PŘIDÁNO: {$column}";
}

$changes = [];
try {
    $p = tt('pripady');
    add_col($pdo, $p, 'transport_decision', "VARCHAR(20) NULL DEFAULT 'NEURCENO'", $changes);
    add_col($pdo, $p, 'transport_decided_at', "DATETIME NULL", $changes);
    add_col($pdo, $p, 'transport_hospital_id', "INT NULL", $changes);
    add_col($pdo, $p, 'transport_note', "TEXT NULL", $changes);

    echo '<!doctype html><html lang="cs"><head><meta charset="utf-8"><title>Transport migrace</title></head><body>';
    echo '<h1>Transport decision migrace hotová</h1><ul>';
    foreach ($changes as $c) echo '<li>' . h($c) . '</li>';
    echo '</ul></body></html>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h1>Chyba migrace</h1><pre>' . h($e->getMessage()) . '</pre>';
}
