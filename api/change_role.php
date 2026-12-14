<?php
declare(strict_types=1);

/*
 SAFE change_role.php
 Oprava chyby: "Nepodařilo se zavolat API pro změnu střediska."

 Tohle API je záměrně samostatné a obrněné:
 - vrací vždy JSON
 - nepoužívá _izs_helpers.php jako povinnou závislost
 - umí pracovat s table_name(), pokud existuje
 - fallbackuje na prefix disp_
 - změnu střediska povolí jen mimo aktivní směnu
*/

date_default_timezone_set('Europe/Prague');

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
error_reporting(E_ALL);

function out_json(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_input(): array
{
    $raw = file_get_contents('php://input');
    $json = json_decode((string)$raw, true);

    if (is_array($json)) {
        return $json;
    }

    return $_POST ?: $_GET ?: [];
}

function load_pdo(): PDO
{
    $candidates = [
        __DIR__ . '/_common.php',
        __DIR__ . '/../db.php',
        dirname(__DIR__) . '/db.php',
    ];

    foreach ($candidates as $file) {
        if (is_file($file)) {
            require_once $file;

            if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
                return $GLOBALS['pdo'];
            }

            if (isset($pdo) && $pdo instanceof PDO) {
                return $pdo;
            }
        }
    }

    throw new RuntimeException('Nepodařilo se načíst databázové připojení.');
}

function table_name_safe(string $name): string
{
    if (function_exists('table_name')) {
        return table_name($name);
    }

    if (function_exists('t')) {
        return t($name);
    }

    return 'disp_' . $name;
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

function column_exists(PDO $pdo, string $table, string $column): bool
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

function safe_log(PDO $pdo, ?int $playerId, string $role, string $message): void
{
    $log = table_name_safe('akce_log');

    if (!table_exists($pdo, $log)) {
        return;
    }

    try {
        $cols = ['typ', 'zprava', 'created_at'];
        $vals = ['PLAYER_ROLE_CHANGE', $message, date('Y-m-d H:i:s')];
        $placeholders = ['?', '?', '?'];

        if (column_exists($pdo, $log, 'hrac_id')) {
            $cols[] = 'hrac_id';
            $vals[] = $playerId;
            $placeholders[] = '?';
        }

        if (column_exists($pdo, $log, 'role')) {
            $cols[] = 'role';
            $vals[] = $role;
            $placeholders[] = '?';
        }

        $sql = "INSERT INTO {$log} (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($vals);
    } catch (Throwable $e) {
        // Log nesmí shodit API.
    }
}

try {
    $pdo = load_pdo();
    $input = read_input();

    $token = trim((string)($input['player_token'] ?? $input['token'] ?? ''));
    $name = trim((string)($input['jmeno'] ?? $input['name'] ?? ''));
    $role = strtoupper(trim((string)($input['role'] ?? '')));

    if ($token === '') {
        out_json([
            'success' => false,
            'message' => 'Chybí token hráče. Zkus obnovit stránku a přihlásit se znovu.'
        ], 400);
    }

    if ($name === '') {
        out_json([
            'success' => false,
            'message' => 'Zadej jméno dispečera.'
        ], 400);
    }

    if (!in_array($role, ['ZZS', 'HZS', 'PCR'], true)) {
        out_json([
            'success' => false,
            'message' => 'Neplatné středisko. Povolené hodnoty jsou ZZS, HZS, PCR.'
        ], 400);
    }

    $players = table_name_safe('hraci');
    $shifts = table_name_safe('smeny');

    if (!table_exists($pdo, $players)) {
        out_json([
            'success' => false,
            'message' => "Chybí tabulka hráčů: {$players}. Nejdřív musí být spuštěná multiplayer migrace."
        ], 500);
    }

    // Kontrola aktivní směny.
    // Pokud tabulka/sloupce existují jinak, neblokujeme stránku fatální chybou.
    if (table_exists($pdo, $shifts)) {
        try {
            $statusColumn = column_exists($pdo, $shifts, 'stav') ? 'stav' : null;

            if ($statusColumn) {
                $stmt = $pdo->query("
                    SELECT {$statusColumn}
                    FROM {$shifts}
                    ORDER BY id DESC
                    LIMIT 1
                ");
                $shiftState = $stmt ? $stmt->fetchColumn() : null;

                if (in_array((string)$shiftState, ['AKTIVNI', 'PAUZA'], true)) {
                    out_json([
                        'success' => false,
                        'message' => 'Nejdřív ukonči směnu. Středisko lze změnit až mimo aktivní směnu.'
                    ], 409);
                }
            }
        } catch (Throwable $e) {
            // Kontrola směny nesmí shodit API.
        }
    }

    // Najdi starou roli.
    $oldRole = null;
    $playerId = null;

    try {
        $stmt = $pdo->prepare("SELECT * FROM {$players} WHERE token = ? LIMIT 1");
        $stmt->execute([$token]);
        $old = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($old) {
            $oldRole = (string)($old['role'] ?? '');
            $playerId = isset($old['id']) ? (int)$old['id'] : null;
        }
    } catch (Throwable $e) {}

    // Zjisti dostupné sloupce v hraci.
    $available = [];
    foreach (['jmeno','role','token','smena_id','online','last_seen','created_at','updated_at'] as $col) {
        if (column_exists($pdo, $players, $col)) {
            $available[$col] = true;
        }
    }

    if (!isset($available['token']) || !isset($available['jmeno']) || !isset($available['role'])) {
        out_json([
            'success' => false,
            'message' => 'Tabulka hráčů nemá očekávané sloupce token/jmeno/role.'
        ], 500);
    }

    if ($playerId) {
        $sets = [];
        $vals = [];

        $sets[] = "jmeno = ?";
        $vals[] = $name;

        $sets[] = "role = ?";
        $vals[] = $role;

        if (isset($available['smena_id'])) {
            $sets[] = "smena_id = NULL";
        }

        if (isset($available['online'])) {
            $sets[] = "online = 1";
        }

        if (isset($available['last_seen'])) {
            $sets[] = "last_seen = NOW()";
        }

        if (isset($available['updated_at'])) {
            $sets[] = "updated_at = NOW()";
        }

        $vals[] = $playerId;

        $stmt = $pdo->prepare("UPDATE {$players} SET " . implode(', ', $sets) . " WHERE id = ?");
        $stmt->execute($vals);
    } else {
        $cols = ['jmeno', 'role', 'token'];
        $vals = [$name, $role, $token];
        $ph = ['?', '?', '?'];

        if (isset($available['smena_id'])) {
            $cols[] = 'smena_id';
            $vals[] = null;
            $ph[] = '?';
        }

        if (isset($available['online'])) {
            $cols[] = 'online';
            $vals[] = 1;
            $ph[] = '?';
        }

        if (isset($available['last_seen'])) {
            $cols[] = 'last_seen';
            $vals[] = date('Y-m-d H:i:s');
            $ph[] = '?';
        }

        if (isset($available['created_at'])) {
            $cols[] = 'created_at';
            $vals[] = date('Y-m-d H:i:s');
            $ph[] = '?';
        }

        if (isset($available['updated_at'])) {
            $cols[] = 'updated_at';
            $vals[] = date('Y-m-d H:i:s');
            $ph[] = '?';
        }

        $stmt = $pdo->prepare("INSERT INTO {$players} (" . implode(',', $cols) . ") VALUES (" . implode(',', $ph) . ")");
        $stmt->execute($vals);
        $playerId = (int)$pdo->lastInsertId();
    }

    $stmt = $pdo->prepare("SELECT * FROM {$players} WHERE token = ? LIMIT 1");
    $stmt->execute([$token]);
    $player = $stmt->fetch(PDO::FETCH_ASSOC);

    safe_log(
        $pdo,
        $playerId,
        $role,
        $name . ' změnil středisko: ' . ($oldRole ?: 'neznámé') . ' → ' . $role . '.'
    );

    out_json([
        'success' => true,
        'message' => 'Středisko změněno.',
        'player' => $player,
        'token' => $token,
        'role' => $role,
        'old_role' => $oldRole
    ]);
} catch (Throwable $e) {
    out_json([
        'success' => false,
        'message' => 'Chyba change_role.php: ' . $e->getMessage()
    ], 500);
}
