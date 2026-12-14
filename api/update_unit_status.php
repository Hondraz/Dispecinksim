<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';

try {
    $input = get_json_input();

    $unitId = (int)($input['unit_id'] ?? 0);
    $status = (int)($input['status'] ?? 0);

    if ($unitId <= 0 || $status <= 0) {
        json_out([
            'success' => false,
            'message' => 'Chybí ID posádky nebo stav.'
        ], 400);
    }

    $unit = fetch_unit($pdo, $unitId);

    if (!$unit) {
        json_out([
            'success' => false,
            'message' => 'Posádka neexistuje.'
        ], 404);
    }

    $caseId = !empty($unit['pripad_id']) ? (int)$unit['pripad_id'] : 0;

    if ($status === 5) {
        if ($caseId <= 0) {
            json_out([
                'success' => false,
                'message' => 'Posádka nemá přiřazený případ.'
            ], 409);
        }

        $stmt = $pdo->prepare("
            SELECT *
            FROM " . t('pripady') . "
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$caseId]);
        $case = $stmt->fetch();

        if (!$case) {
            json_out([
                'success' => false,
                'message' => 'Případ neexistuje.'
            ], 404);
        }

        $hospital = null;

        if (!empty($case['nemocnice_id'])) {
            $stmt = $pdo->prepare("
                SELECT *
                FROM " . t('nemocnice') . "
                WHERE id = ?
                LIMIT 1
            ");
            $stmt->execute([(int)$case['nemocnice_id']]);
            $hospital = $stmt->fetch();
        }

        if (!$hospital) {
            $stmt = $pdo->prepare("
                SELECT *,
                    (
                        POW(lat - :lat, 2) + POW(lng - :lng, 2)
                    ) AS dist_score
                FROM " . t('nemocnice') . "
                WHERE aktivni = 1
                ORDER BY urgent_prijem DESC, dist_score ASC
                LIMIT 1
            ");
            $stmt->execute([
                'lat' => (float)$case['lat'],
                'lng' => (float)$case['lng']
            ]);
            $hospital = $stmt->fetch();
        }

        if (!$hospital) {
            json_out([
                'success' => false,
                'message' => 'Nebyla nalezena nemocnice pro transport.'
            ], 500);
        }

        $stmt = $pdo->prepare("
            UPDATE " . t('pripady') . "
            SET stav = 'TRANSPORT',
                nemocnice_id = :nemocnice_id,
                cas_transport = COALESCE(cas_transport, NOW())
            WHERE id = :case_id
        ");
        $stmt->execute([
            'nemocnice_id' => (int)$hospital['id'],
            'case_id' => $caseId
        ]);

        plan_unit_route(
            $pdo,
            $unit,
            (float)$hospital['lat'],
            (float)$hospital['lng'],
            'Nemocnice: ' . $hospital['nazev'],
            'TO_HOSPITAL',
            5,
            0
        );

        add_log(
            $pdo,
            !empty($case['smena_id']) ? (int)$case['smena_id'] : null,
            $caseId,
            $unitId,
            'TRANSPORT',
            $unit['volaci_znak'] . ' zahájila transport do ' . $hospital['nazev'] . '.'
        );

        json_out([
            'success' => true,
            'message' => 'Transport zahájen.'
        ]);
    }

    $stmt = $pdo->prepare("
        UPDATE " . t('posadky') . "
        SET aktualni_status = :status,
            last_movement_update = NOW()
        WHERE id = :unit_id
    ");
    $stmt->execute([
        'status' => $status,
        'unit_id' => $unitId
    ]);

    json_out([
        'success' => true,
        'message' => 'Stav posádky byl změněn.'
    ]);

} catch (Throwable $e) {
    json_out([
        'success' => false,
        'message' => $e->getMessage()
    ], 500);
}
