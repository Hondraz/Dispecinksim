<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/_report.php';

function end_col_exists(PDO $pdo, string $table, string $column): bool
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

    $stmt = $pdo->query("
        SELECT *
        FROM " . t('smeny') . "
        WHERE stav IN ('AKTIVNI', 'PAUZA')
        ORDER BY id DESC
        LIMIT 1
    ");
    $shift = $stmt->fetch();
    $shiftId = $shift ? (int)$shift['id'] : null;
    $report = $shiftId ? shift_report($pdo, $shiftId) : null;

    if ($shiftId) {
        $stmt = $pdo->prepare("
            UPDATE " . t('smeny') . "
            SET stav = 'UKONCENA',
                cas_konce = COALESCE(cas_konce, NOW())
            WHERE id = ?
        ");
        $stmt->execute([$shiftId]);
    }

    $pdo->exec("
        UPDATE " . t('pripady') . "
        SET stav = 'UKONCENO',
            cas_ukonceni = COALESCE(cas_ukonceni, NOW())
        WHERE stav NOT IN ('UKONCENO', 'ZRUSENO')
    ");

    try {
        $pp = t('pripad_posadky');
        if (end_col_exists($pdo, $pp, 'released_at')) {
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

    set_setting($pdo, 'simulation_paused', '1');
    set_setting($pdo, 'next_call_due_ts', '0');

    if ($shiftId) {
        add_log($pdo, $shiftId, null, null, 'SHIFT_END', 'Směna byla ukončena. Aktivní události byly uzavřeny a posádky vráceny na základny.');
    }

    $pdo->commit();

    if ($shiftId && $report) {
        try {
            $stmt = $pdo->prepare("UPDATE " . t('smeny') . " SET statistika_json = ? WHERE id = ?");
            $stmt->execute([json_encode($report, JSON_UNESCAPED_UNICODE), $shiftId]);
        } catch (Throwable $ignored) {}
    }

    json_out([
        'success' => true,
        'message' => 'Směna byla ukončena a systém byl resetován.',
        'simulation_paused' => 1,
        'report' => $report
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
