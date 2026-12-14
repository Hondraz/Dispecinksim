<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/../db.php';

header('Content-Type: text/html; charset=utf-8');

/*
 OPRAVA MIGRACE REALISMUS UPDATE 2

 Původní chyba:
 SQLSTATE[42000]: Syntax error ... near 'signal TINYINT...'

 Důvod:
 SIGNAL je v MariaDB/MySQL problematické slovo.
 Tady je sloupec ponechaný jako `signal`, ale všude je bezpečně uzavřený do backticků,
 aby zůstala kompatibilita s bot_call_tick.php, který čte $tpl['signal'].
*/

function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function tt(string $name): string
{
    return function_exists('table_name') ? table_name($name) : 'disp_' . $name;
}

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
    ");
    $stmt->execute([$table]);

    return (int)$stmt->fetchColumn() > 0;
}

function col_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);

    return (int)$stmt->fetchColumn() > 0;
}

function add_col(PDO $pdo, string $table, string $column, string $definition, array &$changes): void
{
    try {
        if (col_exists($pdo, $table, $column)) {
            $changes[] = "OK: {$table}.{$column} už existuje";
            return;
        }

        $safeColumn = '`' . str_replace('`', '``', $column) . '`';

        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$safeColumn} {$definition}");
        $changes[] = "PŘIDÁNO: {$table}.{$column}";
    } catch (Throwable $e) {
        $changes[] = "INFO/CHYBA: {$table}.{$column} – " . $e->getMessage();
    }
}

function setv(PDO $pdo, string $key, string $value, array &$changes): void
{
    $table = tt('nastaveni_hry');

    try {
        if (!table_exists($pdo, $table)) {
            $changes[] = "PŘESKOČENO: tabulka nastaveni_hry neexistuje";
            return;
        }

        $stmt = $pdo->prepare("
            INSERT INTO {$table} (klic, hodnota)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE hodnota = VALUES(hodnota)
        ");
        $stmt->execute([$key, $value]);

        $changes[] = "OK: nastavení {$key}={$value}";
    } catch (Throwable $e) {
        $changes[] = "INFO/CHYBA: nastavení {$key} – " . $e->getMessage();
    }
}

function template_exists(PDO $pdo, string $table, string $role, string $name): bool
{
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE role = ? AND nazev = ?");
        $stmt->execute([$role, $name]);

        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

$changes = [];

try {
    $pripady = tt('pripady');
    $nemocnice = tt('nemocnice');
    $templatesTable = tt('izs_event_templates');

    if (!table_exists($pdo, $pripady)) {
        throw new RuntimeException("Chybí tabulka {$pripady}. Nejdřív musí fungovat základní instalace hry.");
    }

    // Rozšíření případů pro lepší ruční vyhodnocení.
    add_col($pdo, $pripady, 'pocet_zranenych', 'INT NULL', $changes);
    add_col($pdo, $pripady, 'vedomi', 'VARCHAR(80) NULL', $changes);
    add_col($pdo, $pripady, 'dychani', 'VARCHAR(80) NULL', $changes);
    add_col($pdo, $pripady, 'misto_bezpecne', 'TINYINT(1) NOT NULL DEFAULT 1', $changes);
    add_col($pdo, $pripady, 'agresivni_osoba', 'TINYINT(1) NOT NULL DEFAULT 0', $changes);
    add_col($pdo, $pripady, 'pozar_kour_plyn', 'TINYINT(1) NOT NULL DEFAULT 0', $changes);
    add_col($pdo, $pripady, 'doporuceni_json', 'TEXT NULL', $changes);

    // Rozšíření nemocnic.
    if (table_exists($pdo, $nemocnice)) {
        add_col($pdo, $nemocnice, 'stav_prijmu', "VARCHAR(30) NOT NULL DEFAULT 'bezny'", $changes);
        add_col($pdo, $nemocnice, 'zatez', 'INT NOT NULL DEFAULT 35', $changes);
    } else {
        $changes[] = "PŘESKOČENO: tabulka {$nemocnice} neexistuje";
    }

    // Šablony událostí.
    // Důležité: `signal` je v backtickách.
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS {$templatesTable} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            role VARCHAR(10) NOT NULL,
            nazev VARCHAR(120) NOT NULL,
            priority VARCHAR(10) NOT NULL DEFAULT 'P3',
            zzs TINYINT(1) NOT NULL DEFAULT 0,
            hzs TINYINT(1) NOT NULL DEFAULT 0,
            pcr TINYINT(1) NOT NULL DEFAULT 0,
            `signal` TINYINT(1) NOT NULL DEFAULT 0,
            aktivni TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uniq_role_nazev (role, nazev)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $changes[] = "OK: tabulka {$templatesTable}";

    // Kdyby tabulka existovala z nějakého mezistavu bez sloupce signal.
    add_col($pdo, $templatesTable, 'signal', 'TINYINT(1) NOT NULL DEFAULT 0', $changes);
    add_col($pdo, $templatesTable, 'aktivni', 'TINYINT(1) NOT NULL DEFAULT 1', $changes);

    $templates = [
        ['ZZS', 'dušnost', 'P2', 1, 0, 0, 1],
        ['ZZS', 'bolest na hrudi', 'P2', 1, 0, 0, 1],
        ['ZZS', 'bezvědomí', 'P1', 1, 0, 0, 1],
        ['ZZS', 'pád seniora', 'P3', 1, 0, 0, 0],
        ['ZZS', 'krvácení', 'P2', 1, 0, 0, 1],
        ['ZZS', 'intoxikace', 'P2', 1, 0, 1, 1],

        ['HZS', 'požár bytu', 'P2', 1, 1, 1, 1],
        ['HZS', 'požár kontejneru', 'P3', 0, 1, 0, 0],
        ['HZS', 'technická pomoc', 'P3', 0, 1, 0, 0],
        ['HZS', 'únik plynu', 'P2', 1, 1, 1, 1],
        ['HZS', 'dopravní nehoda se zaklíněním', 'P1', 1, 1, 1, 1],
        ['HZS', 'otevření bytu', 'P3', 1, 1, 0, 0],

        ['PCR', 'napadení', 'P2', 1, 0, 1, 1],
        ['PCR', 'dopravní nehoda bez zranění', 'P3', 0, 0, 1, 0],
        ['PCR', 'agresivní osoba', 'P2', 1, 0, 1, 1],
        ['PCR', 'rušení nočního klidu', 'P4', 0, 0, 1, 0],
        ['PCR', 'pohřešovaná osoba', 'P3', 0, 0, 1, 0],

        ['IZS', 'hromadná dopravní nehoda', 'P1', 1, 1, 1, 1],
        ['IZS', 'požár s osobami uvnitř', 'P1', 1, 1, 1, 1],
        ['IZS', 'únik nebezpečné látky', 'P1', 1, 1, 1, 1]
    ];

    $inserted = 0;

    $stmt = $pdo->prepare("
        INSERT INTO {$templatesTable}
            (role, nazev, priority, zzs, hzs, pcr, `signal`)
        VALUES
            (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            priority = VALUES(priority),
            zzs = VALUES(zzs),
            hzs = VALUES(hzs),
            pcr = VALUES(pcr),
            `signal` = VALUES(`signal`),
            aktivni = 1
    ");

    foreach ($templates as $template) {
        try {
            $stmt->execute($template);
            $inserted++;
        } catch (Throwable $e) {
            $changes[] = "INFO/CHYBA: šablona {$template[1]} – " . $e->getMessage();
        }
    }

    $changes[] = "OK: šablony událostí doplněny/aktualizovány ({$inserted})";

    setv($pdo, 'difficulty_mode', 'normal', $changes);
    setv($pdo, 'next_bot_call_due_ts', '0', $changes);

    echo '<!doctype html><html lang="cs"><head><meta charset="utf-8"><title>Realismus Update 2 migrace</title>';
    echo '<style>
        body{font-family:Arial;background:#edf2f7;padding:30px}
        .box{background:white;border:1px solid #9aa8b8;padding:20px;max-width:1050px;margin:auto}
        h1{color:#147a30}
        li{padding:4px 0}
        .ok{background:#e5ffe9;border:1px solid #73b982;padding:10px;margin-bottom:12px}
        code{background:#eef;padding:2px 5px}
    </style>';
    echo '</head><body><div class="box">';
    echo '<h1>Realismus Update 2 migrace hotová</h1>';
    echo '<div class="ok">Oprava sloupce <code>signal</code> byla provedena bezpečně přes backticky.</div>';
    echo '<ul>';
    foreach ($changes as $change) {
        echo '<li>' . h($change) . '</li>';
    }
    echo '</ul>';
    echo '<p>Teď spusť <code>import_izs_real_stations.php</code> a potom dej ve hře <strong>Ctrl + F5</strong>.</p>';
    echo '</div></body></html>';

} catch (Throwable $e) {
    http_response_code(500);

    echo '<!doctype html><html lang="cs"><head><meta charset="utf-8"><title>Chyba migrace Realismus 2</title></head><body>';
    echo '<h1>Chyba migrace Realismus 2</h1>';
    echo '<pre>' . h($e->getMessage()) . '</pre>';
    echo '</body></html>';
}
