<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';

try {
    $stmt = $pdo->query("
        SELECT *
        FROM " . t('smeny') . "
        WHERE stav IN ('AKTIVNI', 'PAUZA')
        ORDER BY id DESC
        LIMIT 1
    ");
    $shift = $stmt->fetch();

    if (!$shift) {
        json_out([
            'success' => false,
            'message' => 'Není aktivní směna k pozastavení.'
        ], 404);
    }

    $stmt = $pdo->prepare("
        UPDATE " . t('smeny') . "
        SET stav = 'PAUZA'
        WHERE id = ?
    ");
    $stmt->execute([(int)$shift['id']]);

    set_setting($pdo, 'simulation_paused', '1');

    add_log($pdo, (int)$shift['id'], null, null, 'SHIFT_PAUSE', 'Směna byla pozastavena. Hovory i pohyb posádek jsou zastavené.');

    json_out([
        'success' => true,
        'message' => 'Směna je pozastavena.',
        'simulation_paused' => 1
    ]);

} catch (Throwable $e) {
    json_out([
        'success' => false,
        'message' => $e->getMessage()
    ], 500);
}
