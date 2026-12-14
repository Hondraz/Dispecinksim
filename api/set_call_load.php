<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';

try {
    $input = get_json_input();
    $load = (string)($input['load'] ?? 'normal');
    $allowed = ['low', 'normal', 'high', 'peak'];

    if (!in_array($load, $allowed, true)) {
        json_out([
            'success' => false,
            'message' => 'Neplatná intenzita provozu.'
        ], 400);
    }

    set_setting($pdo, 'call_load', $load);

    $ranges = [
        'low' => [240, 480],
        'normal' => [120, 300],
        'high' => [60, 120],
        'peak' => [20, 60],
    ];

    [$min, $max] = $ranges[$load] ?? $ranges['normal'];
    set_setting($pdo, 'next_call_due_ts', (string)(time() + random_int($min, $max)));

    json_out([
        'success' => true,
        'message' => 'Provoz nastaven: ' . $load,
        'load' => $load
    ]);

} catch (Throwable $e) {
    json_out([
        'success' => false,
        'message' => $e->getMessage()
    ], 500);
}
