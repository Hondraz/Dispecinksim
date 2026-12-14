<?php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';

try {
    $input = get_json_input();
    $speed = (int)($input['speed'] ?? 2);
    if (!in_array($speed, [1,2,4,6,8,10,16,20], true)) {
        json_out(['success' => false, 'message' => 'Neplatná rychlost hry. Povolené: 1, 2, 4, 6, 8, 10, 16, 20.'], 400);
    }

    set_setting($pdo, 'movement_time_factor', (string)$speed);

    json_out([
        'success' => true,
        'message' => 'Rychlost hry nastavena na ' . $speed . '×.',
        'speed' => $speed
    ]);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => $e->getMessage()], 500);
}
