<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/../db.php';

header('Content-Type: text/html; charset=utf-8');

/*
 OPRAVENÁ MIGRACE IZS MULTIPLAYER
 Důvod opravy: MySQL u ALTER/CREATE TABLE dělá implicitní COMMIT.
 Původní migrace proto mohla skončit chybou "There is no active transaction".
 Tahle verze záměrně NEPOUŽÍVÁ beginTransaction/commit.
*/

function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function izs_t(string $name): string
{
    if (function_exists('table_name')) {
        return table_name($name);
    }

    return 'disp_' . $name;
}

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table
    ");
    $stmt->execute(['table' => $table]);

    return (int)$stmt->fetchColumn() > 0;
}

function col_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table
          AND COLUMN_NAME = :column
    ");
    $stmt->execute([
        'table' => $table,
        'column' => $column
    ]);

    return (int)$stmt->fetchColumn() > 0;
}

function add_col(PDO $pdo, string $table, string $column, string $definition, array &$changes): void
{
    try {
        if (col_exists($pdo, $table, $column)) {
            $changes[] = "OK: {$table}.{$column} už existuje";
            return;
        }

        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        $changes[] = "PŘIDÁNO: {$table}.{$column}";
    } catch (Throwable $e) {
        $changes[] = "INFO/CHYBA: {$table}.{$column} – " . $e->getMessage();
    }
}

function safe_exec(PDO $pdo, string $sql, string $label, array &$changes): void
{
    try {
        $pdo->exec($sql);
        $changes[] = "OK: {$label}";
    } catch (Throwable $e) {
        $changes[] = "INFO/CHYBA: {$label} – " . $e->getMessage();
    }
}

function safe_query_value(PDO $pdo, string $sql, array $params = [])
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    } catch (Throwable $e) {
        return null;
    }
}

function city_id(PDO $pdo, string $city): int
{
    $mesta = izs_t('mesta');

    if (!table_exists($pdo, $mesta)) {
        return 1;
    }

    $id = safe_query_value($pdo, "SELECT id FROM {$mesta} WHERE nazev = ? LIMIT 1", [$city]);

    if ($id) {
        return (int)$id;
    }

    $id = safe_query_value($pdo, "SELECT id FROM {$mesta} ORDER BY id LIMIT 1");

    return $id ? (int)$id : 1;
}

function setting_set(PDO $pdo, string $key, string $value, array &$changes): void
{
    $settings = izs_t('nastaveni_hry');

    if (!table_exists($pdo, $settings)) {
        $changes[] = "PŘESKOČENO: tabulka nastaveni_hry neexistuje";
        return;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO {$settings} (klic, hodnota)
            VALUES (:klic, :hodnota)
            ON DUPLICATE KEY UPDATE hodnota = VALUES(hodnota)
        ");
        $stmt->execute([
            'klic' => $key,
            'hodnota' => $value
        ]);
        $changes[] = "OK: nastavení {$key}={$value}";
    } catch (Throwable $e) {
        $changes[] = "INFO/CHYBA: nastavení {$key} – " . $e->getMessage();
    }
}

function insert_station(PDO $pdo, string $kod, string $nazev, string $mesto, string $typ, float $lat, float $lng, array &$changes): ?int
{
    $table = izs_t('stanice');

    if (!table_exists($pdo, $table)) {
        $changes[] = "PŘESKOČENO: tabulka stanice neexistuje";
        return null;
    }

    $cityId = city_id($pdo, $mesto);

    try {
        $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE kod = ? LIMIT 1");
        $stmt->execute([$kod]);
        $id = $stmt->fetchColumn();

        if ($id) {
            $stmt = $pdo->prepare("
                UPDATE {$table}
                SET nazev = :nazev,
                    mesto_id = :mesto_id,
                    typ = :typ,
                    lat = :lat,
                    lng = :lng,
                    aktivni = 1,
                    poznamka = :poznamka
                WHERE id = :id
            ");
            $stmt->execute([
                'nazev' => $nazev,
                'mesto_id' => $cityId,
                'typ' => $typ,
                'lat' => $lat,
                'lng' => $lng,
                'poznamka' => 'IZS multiplayer model',
                'id' => (int)$id
            ]);

            return (int)$id;
        }

        $stmt = $pdo->prepare("
            INSERT INTO {$table}
                (kod, nazev, mesto_id, typ, lat, lng, aktivni, poznamka)
            VALUES
                (:kod, :nazev, :mesto_id, :typ, :lat, :lng, 1, :poznamka)
        ");
        $stmt->execute([
            'kod' => $kod,
            'nazev' => $nazev,
            'mesto_id' => $cityId,
            'typ' => $typ,
            'lat' => $lat,
            'lng' => $lng,
            'poznamka' => 'IZS multiplayer model'
        ]);

        return (int)$pdo->lastInsertId();
    } catch (Throwable $e) {
        $changes[] = "INFO/CHYBA: stanice {$kod} – " . $e->getMessage();
        return null;
    }
}

function insert_unit(PDO $pdo, string $volaci, ?int $staniceId, string $slozka, string $typ, array &$changes): void
{
    $table = izs_t('posadky');
    $stanice = izs_t('stanice');

    if (!$staniceId || !table_exists($pdo, $table)) {
        $changes[] = "PŘESKOČENO: jednotka {$volaci}";
        return;
    }

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE volaci_znak = ?");
        $stmt->execute([$volaci]);

        if ((int)$stmt->fetchColumn() > 0) {
            $stmt = $pdo->prepare("
                UPDATE {$table}
                SET slozka = :slozka,
                    typ_jednotky = :typ_jednotky,
                    typ_posadky = :typ_posadky,
                    aktivni = 1
                WHERE volaci_znak = :volaci
            ");
            $stmt->execute([
                'slozka' => $slozka,
                'typ_jednotky' => $typ,
                'typ_posadky' => $typ,
                'volaci' => $volaci
            ]);
            return;
        }

        $st = $pdo->prepare("SELECT lat, lng FROM {$stanice} WHERE id = ? LIMIT 1");
        $st->execute([$staniceId]);
        $station = $st->fetch(PDO::FETCH_ASSOC);

        $lat = $station ? (float)$station['lat'] : 49.8209226;
        $lng = $station ? (float)$station['lng'] : 18.2625243;

        $stmt = $pdo->prepare("
            INSERT INTO {$table}
                (volaci_znak, stanice_id, typ_posadky, aktualni_status, pripad_id, lat, lng, aktivni, poznamka, slozka, typ_jednotky)
            VALUES
                (:volaci, :stanice_id, :typ_posadky, 1, NULL, :lat, :lng, 1, :poznamka, :slozka, :typ_jednotky)
        ");
        $stmt->execute([
            'volaci' => $volaci,
            'stanice_id' => $staniceId,
            'typ_posadky' => $typ,
            'lat' => $lat,
            'lng' => $lng,
            'poznamka' => 'IZS multiplayer model',
            'slozka' => $slozka,
            'typ_jednotky' => $typ
        ]);
    } catch (Throwable $e) {
        $changes[] = "INFO/CHYBA: jednotka {$volaci} – " . $e->getMessage();
    }
}

$changes = [];

try {
    $stanice = izs_t('stanice');
    $posadky = izs_t('posadky');
    $pripady = izs_t('pripady');

    if (!table_exists($pdo, $stanice) || !table_exists($pdo, $posadky) || !table_exists($pdo, $pripady)) {
        throw new RuntimeException('Chybí základní tabulky hry. Nejdřív musí být dokončen původní install/migrate_realism.');
    }

    // Stanice – doplnění sloupců, kdyby chyběly.
    add_col($pdo, $stanice, 'kod', "VARCHAR(50) NULL", $changes);
    add_col($pdo, $stanice, 'mesto_id', "INT NULL", $changes);
    add_col($pdo, $stanice, 'aktivni', "TINYINT(1) NOT NULL DEFAULT 1", $changes);
    add_col($pdo, $stanice, 'poznamka', "TEXT NULL", $changes);
    safe_exec($pdo, "ALTER TABLE {$stanice} MODIFY typ VARCHAR(30) NOT NULL DEFAULT 'ZZS'", "stanice.typ jako VARCHAR", $changes);

    // Posádky / jednotky.
    safe_exec($pdo, "ALTER TABLE {$posadky} MODIFY typ_posadky VARCHAR(30) NOT NULL", "posadky.typ_posadky jako VARCHAR", $changes);
    add_col($pdo, $posadky, 'slozka', "VARCHAR(10) NOT NULL DEFAULT 'ZZS'", $changes);
    add_col($pdo, $posadky, 'typ_jednotky', "VARCHAR(30) NULL", $changes);
    add_col($pdo, $posadky, 'assigned_by_hrac_id', "INT NULL", $changes);
    add_col($pdo, $posadky, 'assigned_by_bot_id', "INT NULL", $changes);

    safe_exec($pdo, "UPDATE {$posadky} SET slozka = 'ZZS' WHERE slozka IS NULL OR slozka = ''", "existující posádky = ZZS", $changes);
    safe_exec($pdo, "UPDATE {$posadky} SET typ_jednotky = typ_posadky WHERE typ_jednotky IS NULL OR typ_jednotky = ''", "typ_jednotky doplněn", $changes);

    // Případy – ruční vyhodnocení a IZS složky.
    add_col($pdo, $pripady, 'caller_text', "TEXT NULL", $changes);
    add_col($pdo, $pripady, 'manual_nalehavost', "VARCHAR(10) NULL", $changes);
    add_col($pdo, $pripady, 'manual_indikace', "VARCHAR(120) NULL", $changes);
    add_col($pdo, $pripady, 'signalni_pristup', "TINYINT(1) NOT NULL DEFAULT 0", $changes);
    add_col($pdo, $pripady, 'vyzaduje_zzs', "TINYINT(1) NOT NULL DEFAULT 1", $changes);
    add_col($pdo, $pripady, 'vyzaduje_hzs', "TINYINT(1) NOT NULL DEFAULT 0", $changes);
    add_col($pdo, $pripady, 'vyzaduje_pcr', "TINYINT(1) NOT NULL DEFAULT 0", $changes);
    add_col($pdo, $pripady, 'primarni_slozka', "VARCHAR(10) NOT NULL DEFAULT 'ZZS'", $changes);
    add_col($pdo, $pripady, 'zpracovava_hrac_id', "INT NULL", $changes);
    add_col($pdo, $pripady, 'manual_poznamka', "TEXT NULL", $changes);

    // Multiplayer tabulky.
    safe_exec($pdo, "
        CREATE TABLE IF NOT EXISTS " . izs_t('hraci') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            jmeno VARCHAR(80) NOT NULL,
            role VARCHAR(10) NOT NULL,
            token VARCHAR(80) NOT NULL UNIQUE,
            smena_id INT NULL,
            online TINYINT(1) NOT NULL DEFAULT 1,
            last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ", "tabulka hraci", $changes);

    safe_exec($pdo, "
        CREATE TABLE IF NOT EXISTS " . izs_t('bot_dispeceri') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            jmeno VARCHAR(80) NOT NULL,
            role VARCHAR(10) NOT NULL,
            aktivni TINYINT(1) NOT NULL DEFAULT 1,
            last_action_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ", "tabulka bot_dispeceri", $changes);

    safe_exec($pdo, "
        CREATE TABLE IF NOT EXISTS " . izs_t('pripad_zamky') . " (
            pripad_id INT PRIMARY KEY,
            hrac_id INT NOT NULL,
            locked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ", "tabulka pripad_zamky", $changes);

    safe_exec($pdo, "
        CREATE TABLE IF NOT EXISTS " . izs_t('pripad_slozky') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pripad_id INT NOT NULL,
            slozka VARCHAR(10) NOT NULL,
            stav VARCHAR(30) NOT NULL DEFAULT 'CEKA',
            obsluhuje_hrac_id INT NULL,
            obsluhuje_bot_id INT NULL,
            jednotka_id INT NULL,
            requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            assigned_at DATETIME NULL,
            finished_at DATETIME NULL,
            poznamka TEXT NULL,
            UNIQUE KEY uniq_pripad_slozka (pripad_id, slozka)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ", "tabulka pripad_slozky", $changes);

    safe_exec($pdo, "
        CREATE TABLE IF NOT EXISTS " . izs_t('akce_log') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            smena_id INT NULL,
            pripad_id INT NULL,
            jednotka_id INT NULL,
            hrac_id INT NULL,
            bot_id INT NULL,
            role VARCHAR(10) NULL,
            typ VARCHAR(40) NOT NULL DEFAULT 'INFO',
            zprava TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ", "tabulka akce_log", $changes);

    // Boti.
    $botTable = izs_t('bot_dispeceri');
    if (table_exists($pdo, $botTable)) {
        foreach ([
            ['BOT-ZZS-1', 'ZZS'],
            ['BOT-ZZS-2', 'ZZS'],
            ['BOT-HZS-1', 'HZS'],
            ['BOT-PČR-1', 'PCR'],
        ] as $bot) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$botTable} WHERE jmeno = ? AND role = ?");
                $stmt->execute([$bot[0], $bot[1]]);

                if ((int)$stmt->fetchColumn() === 0) {
                    $stmt = $pdo->prepare("INSERT INTO {$botTable} (jmeno, role, aktivni) VALUES (?, ?, 1)");
                    $stmt->execute([$bot[0], $bot[1]]);
                }
            } catch (Throwable $e) {
                $changes[] = "INFO/CHYBA: bot {$bot[0]} – " . $e->getMessage();
            }
        }
        $changes[] = "OK: boti";
    }

    // HZS/PČR stanice a jednotky.
    $stationIds = [];

    foreach ([
        ['HZS-OVA-ZAB', 'HZS Ostrava-Zábřeh', 'Ostrava', 'HZS', 49.8016, 18.2320],
        ['HZS-OVA-POR', 'HZS Ostrava-Poruba', 'Ostrava', 'HZS', 49.8357, 18.1749],
        ['HZS-FM', 'HZS Frýdek-Místek', 'Frýdek-Místek', 'HZS', 49.6853, 18.3489],
        ['HZS-OPA', 'HZS Opava', 'Opava', 'HZS', 49.9343, 17.9182],
        ['HZS-KAR', 'HZS Karviná', 'Karviná', 'HZS', 49.8481, 18.5448],
        ['PCR-OVA-C', 'PČR Ostrava centrum', 'Ostrava', 'PCR', 49.8342, 18.2816],
        ['PCR-FM', 'PČR Frýdek-Místek', 'Frýdek-Místek', 'PCR', 49.6859, 18.3481],
        ['PCR-OPA', 'PČR Opava', 'Opava', 'PCR', 49.9380, 17.9021],
        ['PCR-KAR', 'PČR Karviná', 'Karviná', 'PCR', 49.8541, 18.5422],
    ] as $s) {
        $stationIds[$s[0]] = insert_station($pdo, $s[0], $s[1], $s[2], $s[3], (float)$s[4], (float)$s[5], $changes);
    }

    foreach ([
        ['CAS 20 Ostrava-Zábřeh 1', 'HZS-OVA-ZAB', 'HZS', 'CAS'],
        ['RZA Ostrava-Zábřeh 1', 'HZS-OVA-ZAB', 'HZS', 'RZA'],
        ['CAS 20 Ostrava-Poruba 1', 'HZS-OVA-POR', 'HZS', 'CAS'],
        ['CAS 20 Frýdek-Místek 1', 'HZS-FM', 'HZS', 'CAS'],
        ['RZA Frýdek-Místek 1', 'HZS-FM', 'HZS', 'RZA'],
        ['CAS 20 Opava 1', 'HZS-OPA', 'HZS', 'CAS'],
        ['CAS 20 Karviná 1', 'HZS-KAR', 'HZS', 'CAS'],
        ['PČR Ostrava hlídka 1', 'PCR-OVA-C', 'PCR', 'PCR-HLIDKA'],
        ['PČR Ostrava dopravní 1', 'PCR-OVA-C', 'PCR', 'PCR-DOPRAVNI'],
        ['PČR Frýdek-Místek hlídka 1', 'PCR-FM', 'PCR', 'PCR-HLIDKA'],
        ['PČR Opava hlídka 1', 'PCR-OPA', 'PCR', 'PCR-HLIDKA'],
        ['PČR Karviná hlídka 1', 'PCR-KAR', 'PCR', 'PCR-HLIDKA'],
    ] as $u) {
        insert_unit($pdo, $u[0], $stationIds[$u[1]] ?? null, $u[2], $u[3], $changes);
    }

    $changes[] = "OK: základ HZS/PČR jednotek";

    setting_set($pdo, 'izs_multiplayer_enabled', '1', $changes);
    setting_set($pdo, 'bot_dispatch_enabled', '1', $changes);
    setting_set($pdo, 'manual_call_evaluation', '1', $changes);

    echo '<!doctype html><html lang="cs"><head><meta charset="utf-8"><title>IZS multiplayer migrace</title>';
    echo '<style>body{font-family:Arial;background:#edf2f7;padding:30px}.box{background:white;border:1px solid #9aa8b8;padding:20px;max-width:1050px;margin:auto}h1{color:#147a30}li{padding:4px 0}.warn{background:#fff2c6;padding:10px;border:1px solid #c49a33}</style>';
    echo '</head><body><div class="box">';
    echo '<h1>IZS multiplayer migrace dokončena</h1>';
    echo '<div class="warn">Tahle opravená verze nepoužívá transakci, takže chyba <code>There is no active transaction</code> už nemá vzniknout.</div>';
    echo '<ul>';
    foreach ($changes as $change) {
        echo '<li>' . h($change) . '</li>';
    }
    echo '</ul>';
    echo '<p>Teď otevři hlavní hru a dej <strong>Ctrl + F5</strong>.</p>';
    echo '</div></body></html>';

} catch (Throwable $e) {
    http_response_code(500);
    echo '<!doctype html><html lang="cs"><head><meta charset="utf-8"><title>Chyba migrace</title></head><body>';
    echo '<h1>Chyba migrace</h1>';
    echo '<pre>' . h($e->getMessage()) . '</pre>';
    echo '</body></html>';
}
