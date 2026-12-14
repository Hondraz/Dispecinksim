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
            'message' => 'Není žádná směna k pokračování.'
        ], 404);
    }

    $stmt = $pdo->prepare("
        UPDATE " . t('smeny') . "
        SET stav = 'AKTIVNI'
        WHERE id = ?
    ");
    $stmt->execute([(int)$shift['id']]);

    set_setting($pdo, 'simulation_paused', '0');

    $nextCall = (int)(get_setting($pdo, 'next_call_due_ts', '0') ?: 0);
    if ($nextCall <= 0) {
        set_setting($pdo, 'next_call_due_ts', (string)(time() + 30));
    }

    add_log($pdo, (int)$shift['id'], null, null, 'SHIFT_RESUME', 'Směna pokračuje. Simulace a pohyb posádek byly obnoveny.');

    json_out([
        'success' => true,
        'message' => 'Směna pokračuje.',
        'simulation_paused' => 0
    ]);

} catch (Throwable $e) {
    json_out([
        'success' => false,
        'message' => $e->getMessage()
    ], 500);
}
