<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';

function start_col_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table
          AND COLUMN_NAME = :column
    ");
    $stmt->execute(['table' => $table, 'column' => $column]);
    return (int)$stmt->fetchColumn() > 0;
}

try {
    $pdo->beginTransaction();

    $pdo->exec("
        UPDATE " . t('smeny') . "
        SET stav = 'UKONCENA',
            cas_konce = COALESCE(cas_konce, NOW())
        WHERE stav IN ('AKTIVNI', 'PAUZA')
    ");

    $pdo->exec("
        UPDATE " . t('pripady') . "
        SET stav = 'ZRUSENO',
            cas_ukonceni = COALESCE(cas_ukonceni, NOW())
        WHERE stav NOT IN ('UKONCENO', 'ZRUSENO')
    ");

    try {
        $pp = t('pripad_posadky');
        if (start_col_exists($pdo, $pp, 'released_at')) {
            $pdo->exec("UPDATE {$pp} SET released_at = COALESCE(released_at, NOW()) WHERE released_at IS NULL");
        }
    } catch (Throwable $ignored) {}

    $pdo->exec("
        UPDATE " . t('posadky') . " p
        LEFT JOIN " . t('stanice') . " s ON s.id = p.stanice_id
        SET p.aktualni_status = 1,
            p.pripad_id = NULL,
            p.lat = s.lat,
            p.lng = s.lng,
            p.route_from_lat = NULL,
            p.route_from_lng = NULL,
            p.target_lat = NULL,
            p.target_lng = NULL,
            p.target_label = NULL,
            p.planned_departure_at = NULL,
            p.route_started_at = NULL,
            p.route_ends_at = NULL,
            p.movement_type = 'NONE',
            p.route_distance_m = NULL,
            p.route_duration_s = NULL,
            p.route_geometry = NULL,
            p.last_movement_update = NULL
    ");

    $stmt = $pdo->prepare("
        INSERT INTO " . t('smeny') . "
            (nazev, typ_smeny, cas_zacatku, stav, poznamka, statistika_json)
        VALUES
            (:nazev, 'DENNI', NOW(), 'AKTIVNI', :poznamka, :statistika_json)
    ");
    $stmt->execute([
        'nazev' => 'Směna ZZS MSK ' . date('d.m.Y H:i'),
        'poznamka' => 'Nová směna spuštěná dispečerem',
        'statistika_json' => json_encode(['prijate_pripady' => 0], JSON_UNESCAPED_UNICODE)
    ]);

    $shiftId = (int)$pdo->lastInsertId();

    set_setting($pdo, 'simulation_paused', '0');
    set_setting($pdo, 'bot_dispatch_enabled', '1');

    $load = get_setting($pdo, 'call_load', 'normal') ?: 'normal';
    $ranges = [
        'low' => [240, 480],
        'normal' => [120, 300],
        'high' => [60, 120],
        'peak' => [20, 60],
    ];
    [$min, $max] = $ranges[$load] ?? $ranges['normal'];
    set_setting($pdo, 'next_call_due_ts', (string)(time() + random_int($min, $max)));

    add_log($pdo, $shiftId, null, null, 'SHIFT_START', 'Byla zahájena nová směna. Simulace je aktivní.');

    $pdo->commit();

    json_out([
        'success' => true,
        'message' => 'Nová směna byla zahájena.',
        'shift_id' => $shiftId,
        'simulation_paused' => 0
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    json_out([
        'success' => false,
        'message' => $e->getMessage()
    ], 500);
}
