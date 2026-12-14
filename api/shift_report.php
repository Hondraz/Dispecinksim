<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Prague');
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/_report.php';

try {
    $shiftId = (int)($_REQUEST['shift_id'] ?? 0);
    if ($shiftId <= 0) {
        $shift = active_shift($pdo);
        if (!$shift) {
            $shift = $pdo->query("SELECT * FROM " . t('smeny') . " ORDER BY id DESC LIMIT 1")->fetch() ?: null;
        }
        $shiftId = $shift ? (int)$shift['id'] : 0;
    }
    if ($shiftId <= 0) {
        json_out(['success' => false, 'message' => 'Žádná směna zatím neproběhla.'], 404);
    }
    json_out(['success' => true, 'report' => shift_report($pdo, $shiftId)]);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Report se nepodařilo spočítat.'], 500);
}
