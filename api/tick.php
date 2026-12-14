<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

// api/tick.php
// Oprava časové zóny + bezpečná verze ticku.
// Když nastane chyba, vrátí JSON místo prázdné stránky / HTTP 500.
// Špička generuje hovory cca 20–60 sekund.
// Posádky se po planned_departure_at přepnou z Přípravy na Na cestě.

require_once __DIR__ . '/_common.php';

header('Content-Type: application/json; charset=utf-8');

function tick_json(array $data): void
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function tick_time(?string $value): int
{
    if (!$value) {
        return 0;
    }

    $ts = strtotime($value);
    return $ts ? (int)$ts : 0;
}

function tick_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earth = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    $a =
        sin($dLat / 2) * sin($dLat / 2) +
        cos(deg2rad($lat1)) *
        cos(deg2rad($lat2)) *
        sin($dLng / 2) *
        sin($dLng / 2);

    return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function tick_interpolate(array $points, float $progress): ?array
{
    if (count($points) < 2) {
        return null;
    }

    $progress = max(0.0, min(1.0, $progress));
    $segments = [];
    $total = 0.0;

    for ($i = 0; $i < count($points) - 1; $i++) {
        if (!isset($points[$i][0], $points[$i][1], $points[$i + 1][0], $points[$i + 1][1])) {
            continue;
        }

        $d = tick_km(
            (float)$points[$i][0],
            (float)$points[$i][1],
            (float)$points[$i + 1][0],
            (float)$points[$i + 1][1]
        );

        $segments[] = [$i, $d];
        $total += $d;
    }

    if ($total <= 0) {
        $last = end($points);
        return [(float)$last[0], (float)$last[1]];
    }

    $target = $total * $progress;
    $covered = 0.0;

    foreach ($segments as $segment) {
        $i = (int)$segment[0];
        $d = (float)$segment[1];

        if ($covered + $d >= $target) {
            $part = $d > 0 ? (($target - $covered) / $d) : 0;

            $lat1 = (float)$points[$i][0];
            $lng1 = (float)$points[$i][1];
            $lat2 = (float)$points[$i + 1][0];
            $lng2 = (float)$points[$i + 1][1];

            return [
                $lat1 + ($lat2 - $lat1) * $part,
                $lng1 + ($lng2 - $lng1) * $part
            ];
        }

        $covered += $d;
    }

    $last = end($points);
    return [(float)$last[0], (float)$last[1]];
}

function tick_clear_route(PDO $pdo, int $unitId, ?float $lat = null, ?float $lng = null): void
{
    $sets = [
        "route_from_lat = NULL",
        "route_from_lng = NULL",
        "target_lat = NULL",
        "target_lng = NULL",
        "target_label = NULL",
        "planned_departure_at = NULL",
        "route_started_at = NULL",
        "route_ends_at = NULL",
        "movement_type = 'NONE'",
        "route_distance_m = NULL",
        "route_duration_s = NULL",
        "route_geometry = NULL",
        "last_movement_update = NOW()"
    ];

    $params = ['unit_id' => $unitId];

    if ($lat !== null && $lng !== null) {
        array_unshift($sets, "lng = :lng");
        array_unshift($sets, "lat = :lat");
        $params['lat'] = $lat;
        $params['lng'] = $lng;
    }

    $stmt = $pdo->prepare("
        UPDATE " . t('posadky') . "
        SET " . implode(", ", $sets) . "
        WHERE id = :unit_id
    ");
    $stmt->execute($params);
}

function tick_process_unit(PDO $pdo, array $unit): void
{
    $status = (int)($unit['aktualni_status'] ?? 0);
    $movementType = (string)($unit['movement_type'] ?? 'NONE');
    $now = time();

    if (!in_array($status, [2, 3, 5, 7], true)) {
        return;
    }

    if ($movementType === 'NONE') {
        return;
    }

    $unitId = (int)$unit['id'];
    $caseId = !empty($unit['pripad_id']) ? (int)$unit['pripad_id'] : null;

    // 2 = Příprava k výjezdu.
    if ($status === 2) {
        $departureTs = tick_time($unit['planned_departure_at'] ?? null);

        if ($departureTs <= 0 || $now < $departureTs) {
            return;
        }

        // route_duration_s už je při plánování trasy vydělená rychlostí
        // simulace (scaled_duration), tady se znovu nedělí.
        $routeDuration = (int)($unit['route_duration_s'] ?? 120);
        if ($routeDuration < 10) {
            $routeDuration = 120;
        }

        $gameDuration = max(5, $routeDuration);
        $routeEndsAt = date('Y-m-d H:i:s', $now + $gameDuration);

        $stmt = $pdo->prepare("
            UPDATE " . t('posadky') . "
            SET aktualni_status = 3,
                route_started_at = NOW(),
                route_ends_at = :route_ends_at,
                last_movement_update = NOW()
            WHERE id = :unit_id
        ");
        $stmt->execute([
            'route_ends_at' => $routeEndsAt,
            'unit_id' => $unitId
        ]);

        if ($caseId) {
            $stmt = $pdo->prepare("
                UPDATE " . t('pripady') . "
                SET stav = 'NA_CESTE'
                WHERE id = ?
                  AND stav NOT IN ('UKONCENO', 'ZRUSENO')
            ");
            $stmt->execute([$caseId]);
        }

        add_log(
            $pdo,
            null,
            $caseId,
            $unitId,
            'UNIT_DEPARTED',
            ($unit['volaci_znak'] ?? 'Posádka') . ' vyjela k cíli.'
        );

        return;
    }

    $started = tick_time($unit['route_started_at'] ?? null);
    $ends = tick_time($unit['route_ends_at'] ?? null);

    if ($started <= 0 || $ends <= 0) {
        return;
    }

    $targetLat = isset($unit['target_lat']) ? (float)$unit['target_lat'] : null;
    $targetLng = isset($unit['target_lng']) ? (float)$unit['target_lng'] : null;

    // Dojezd do cíle.
    if ($now >= $ends) {
        if ($movementType === 'TO_CASE') {
            $stmt = $pdo->prepare("
                UPDATE " . t('posadky') . "
                SET aktualni_status = 4,
                    lat = COALESCE(target_lat, lat),
                    lng = COALESCE(target_lng, lng),
                    last_movement_update = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$unitId]);

            tick_clear_route($pdo, $unitId, $targetLat, $targetLng);

            if ($caseId) {
                $stmt = $pdo->prepare("
                    UPDATE " . t('pripady') . "
                    SET stav = 'ZASAH_NA_MISTE',
                        cas_na_miste = COALESCE(cas_na_miste, NOW())
                    WHERE id = ?
                      AND stav NOT IN ('UKONCENO', 'ZRUSENO')
                ");
                $stmt->execute([$caseId]);
            }

            add_log($pdo, null, $caseId, $unitId, 'UNIT_ON_SCENE', ($unit['volaci_znak'] ?? 'Posádka') . ' dorazila na místo zásahu.');
            return;
        }

        if ($movementType === 'TO_HOSPITAL') {
            $stmt = $pdo->prepare("
                UPDATE " . t('posadky') . "
                SET aktualni_status = 6,
                    lat = COALESCE(target_lat, lat),
                    lng = COALESCE(target_lng, lng),
                    last_movement_update = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$unitId]);

            tick_clear_route($pdo, $unitId, $targetLat, $targetLng);

            if ($caseId) {
                $stmt = $pdo->prepare("
                    UPDATE " . t('pripady') . "
                    SET stav = 'V_NEMOCNICI'
                    WHERE id = ?
                      AND stav NOT IN ('UKONCENO', 'ZRUSENO')
                ");
                $stmt->execute([$caseId]);
            }

            add_log($pdo, null, $caseId, $unitId, 'UNIT_AT_HOSPITAL', ($unit['volaci_znak'] ?? 'Posádka') . ' předala pacienta v nemocnici.');
            return;
        }

        if ($movementType === 'RETURN_BASE') {
            $stmt = $pdo->prepare("
                UPDATE " . t('posadky') . " p
                LEFT JOIN " . t('stanice') . " s ON s.id = p.stanice_id
                SET p.aktualni_status = 1,
                    p.pripad_id = NULL,
                    p.lat = s.lat,
                    p.lng = s.lng,
                    p.last_movement_update = NOW()
                WHERE p.id = ?
            ");
            $stmt->execute([$unitId]);

            tick_clear_route($pdo, $unitId);

            add_log($pdo, null, $caseId, $unitId, 'UNIT_AVAILABLE', ($unit['volaci_znak'] ?? 'Posádka') . ' je zpět na základně a volná.');
            return;
        }
    }

    // Průběžný pohyb.
    $geometry = [];

    if (!empty($unit['route_geometry'])) {
        $decoded = json_decode((string)$unit['route_geometry'], true);
        if (is_array($decoded)) {
            $geometry = $decoded;
        }
    }

    $progress = ($now - $started) / max(1, ($ends - $started));
    $position = tick_interpolate($geometry, $progress);

    if ($position) {
        $stmt = $pdo->prepare("
            UPDATE " . t('posadky') . "
            SET lat = :lat,
                lng = :lng,
                last_movement_update = NOW()
            WHERE id = :unit_id
        ");
        $stmt->execute([
            'lat' => $position[0],
            'lng' => $position[1],
            'unit_id' => $unitId
        ]);
    }
}

function tick_call_ranges(): array
{
    return [
        'low' => [240, 480],
        'normal' => [120, 300],
        'high' => [60, 120],
        'peak' => [20, 60],
    ];
}

function tick_plan_next_call(PDO $pdo): void
{
    $load = (string)(get_setting($pdo, 'call_load', 'normal') ?: 'normal');
    $ranges = tick_call_ranges();
    [$min, $max] = $ranges[$load] ?? $ranges['normal'];

    set_setting($pdo, 'next_call_due_ts', (string)(time() + random_int($min, $max)));
}

function tick_create_call(PDO $pdo, array $shift): array
{
    $now = time();
    $nextCallDue = (int)(get_setting($pdo, 'next_call_due_ts', '0') ?: 0);

    if ($nextCallDue <= 0) {
        tick_plan_next_call($pdo);
        return ['created' => false];
    }

    if ($now < $nextCallDue) {
        return ['created' => false];
    }

    $active = (int)$pdo->query("
        SELECT COUNT(*)
        FROM " . t('pripady') . "
        WHERE stav NOT IN ('UKONCENO', 'ZRUSENO')
    ")->fetchColumn();

    if ($active >= 14) {
        set_setting($pdo, 'next_call_due_ts', (string)(time() + 120));
        return ['created' => false];
    }

    $caseType = $pdo->query("
        SELECT *
        FROM " . t('typy_pripadu') . "
        WHERE aktivni = 1
        ORDER BY RAND()
        LIMIT 1
    ")->fetch();

    $city = $pdo->query("
        SELECT *
        FROM " . t('mesta') . "
        WHERE aktivni = 1
        ORDER BY RAND()
        LIMIT 1
    ")->fetch();

    if (!$caseType || !$city) {
        tick_plan_next_call($pdo);
        return ['created' => false, 'message' => 'Chybí typ případu nebo město.'];
    }

    $lat = (float)$city['lat'] + (random_int(-120, 120) / 10000);
    $lng = (float)$city['lng'] + (random_int(-120, 120) / 10000);

    $streets = [
        'Hlavní', 'Nádražní', 'Sokolská', 'Dlouhá', 'Krátká', 'Mírová',
        'Polní', 'Lesní', 'Školní', 'U nemocnice', 'Průmyslová',
        'Sportovní', 'Komenského', 'Masarykova'
    ];

    $texts = [
        'Volající je rozrušený, uvádí zhoršení stavu pacienta.',
        'Volající sděluje, že pacient potřebuje okamžitou pomoc.',
        'Na místě je více osob, situace je nepřehledná.',
        'Volající je u pacienta a čeká na instrukce.',
        'Pacient je při vědomí, stav se podle volajícího zhoršuje.',
        'Událost byla nahlášena přes tísňovou linku, informace jsou zatím neúplné.'
    ];

    $adresa = $streets[array_rand($streets)] . ' ' . random_int(1, 180) . ', ' . $city['nazev'];
    $popis = $caseType['nazev'] . '. ' . $texts[array_rand($texts)];

    $stmt = $pdo->prepare("
        INSERT INTO " . t('pripady') . "
            (smena_id, typ_pripadu_id, mesto_id, popis, adresa, lat, lng, priorita, stav, cas_vytvoreni)
        VALUES
            (:smena_id, :typ_pripadu_id, :mesto_id, :popis, :adresa, :lat, :lng, :priorita, 'NOVY', NOW())
    ");

    $stmt->execute([
        'smena_id' => (int)$shift['id'],
        'typ_pripadu_id' => (int)$caseType['id'],
        'mesto_id' => (int)$city['id'],
        'popis' => $popis,
        'adresa' => $adresa,
        'lat' => $lat,
        'lng' => $lng,
        'priorita' => $caseType['priorita_default']
    ]);

    $caseId = (int)$pdo->lastInsertId();

    add_log($pdo, (int)$shift['id'], $caseId, null, 'CALL', 'Nový příchozí hovor: ' . $caseType['nazev'] . ' – ' . $city['nazev']);

    set_setting($pdo, 'last_call_at_ts', (string)$now);
    tick_plan_next_call($pdo);

    return [
        'created' => true,
        'case_id' => $caseId
    ];
}

try {
    // Zámek proti souběžnému ticku z prohlížeče a serverové smyčky.
    $lock = (int)$pdo->query("SELECT GET_LOCK('disp_tick', 0)")->fetchColumn();
    if ($lock !== 1) {
        tick_json(['success' => true, 'created' => false, 'skipped' => true]);
    }

    $shiftStmt = $pdo->query("
        SELECT *
        FROM " . t('smeny') . "
        WHERE stav IN ('AKTIVNI', 'PAUZA')
        ORDER BY id DESC
        LIMIT 1
    ");

    $shift = $shiftStmt->fetch();

    if (!$shift) {
        tick_json([
            'success' => true,
            'created' => false,
            'message' => 'Není aktivní směna.'
        ]);
    }

    $paused = (string)(get_setting($pdo, 'simulation_paused', '0') ?: '0');

    if ($shift['stav'] !== 'AKTIVNI' || $paused === '1') {
        tick_json([
            'success' => true,
            'created' => false,
            'paused' => true,
            'message' => 'Simulace je pozastavená.'
        ]);
    }

    $units = $pdo->query("
        SELECT p.*, s.lat AS stanice_lat, s.lng AS stanice_lng
        FROM " . t('posadky') . " p
        LEFT JOIN " . t('stanice') . " s ON s.id = p.stanice_id
        WHERE p.aktivni = 1
          AND p.aktualni_status IN (2, 3, 5, 7)
    ")->fetchAll();

    foreach ($units as $unit) {
        tick_process_unit($pdo, $unit);
    }

    $call = tick_create_call($pdo, $shift);

    tick_json([
        'success' => true,
        'created' => (bool)($call['created'] ?? false),
        'case_id' => $call['case_id'] ?? null,
        'paused' => false
    ]);

} catch (Throwable $e) {
    tick_json([
        'success' => false,
        'created' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}
