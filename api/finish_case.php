<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';

try {
    $input = get_json_input();

    $caseId = (int)($input['case_id'] ?? 0);

    if ($caseId <= 0) {
        json_out([
            'success' => false,
            'message' => 'Chybí ID případu.'
        ], 400);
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

    // Případ nejde uzavřít před rozhodnutím o transportu, a když je
    // transport nutný, až po předání pacienta v nemocnici.
    if (in_array($case['stav'], ['UKONCENO', 'ZRUSENO'], true)) {
        json_out(['success' => false, 'message' => 'Událost už je uzavřená.'], 409);
    }
    $needsZzs = !isset($case['vyzaduje_zzs']) || (int)$case['vyzaduje_zzs'] === 1;
    $decision = (string)($case['transport_decision'] ?? '');
    if ($needsZzs && ($decision === '' || $decision === 'NEURCENO')) {
        json_out(['success' => false, 'message' => 'Nejdřív musí jednotka na místě rozhodnout o transportu.'], 409);
    }
    if ($decision === 'NUTNY' && $case['stav'] !== 'V_NEMOCNICI') {
        json_out(['success' => false, 'message' => 'Transport je nutný – událost lze ukončit až po předání pacienta v nemocnici.'], 409);
    }

    $stmt = $pdo->prepare("
        SELECT *
        FROM " . t('posadky') . "
        WHERE pripad_id = ?
    ");
    $stmt->execute([$caseId]);
    $units = $stmt->fetchAll();

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        UPDATE " . t('pripady') . "
        SET stav = 'UKONCENO',
            cas_ukonceni = COALESCE(cas_ukonceni, NOW())
        WHERE id = ?
    ");
    $stmt->execute([$caseId]);

    try {
        $stmt = $pdo->prepare("
            UPDATE " . t('pripad_posadky') . "
            SET released_at = COALESCE(released_at, NOW())
            WHERE pripad_id = ?
              AND released_at IS NULL
        ");
        $stmt->execute([$caseId]);
    } catch (Throwable $ignored) {
        // Starší instalace nemusí mít tabulku.
    }

    foreach ($units as $unit) {
        if (!empty($unit['stanice_id'])) {
            $stmt = $pdo->prepare("
                SELECT *
                FROM " . t('stanice') . "
                WHERE id = ?
                LIMIT 1
            ");
            $stmt->execute([(int)$unit['stanice_id']]);
            $station = $stmt->fetch();

            if ($station) {
                plan_unit_route(
                    $pdo,
                    $unit,
                    (float)$station['lat'],
                    (float)$station['lng'],
                    'Návrat na základnu: ' . $station['nazev'],
                    'RETURN_BASE',
                    7,
                    0
                );
            } else {
                $stmt = $pdo->prepare("
                    UPDATE " . t('posadky') . "
                    SET aktualni_status = 1,
                        pripad_id = NULL,
                        movement_type = 'NONE',
                        target_label = NULL
                    WHERE id = ?
                ");
                $stmt->execute([(int)$unit['id']]);
            }
        }
    }

    add_log(
        $pdo,
        !empty($case['smena_id']) ? (int)$case['smena_id'] : null,
        $caseId,
        null,
        'CASE_FINISHED',
        'Událost byla ukončena. Posádky se vrací na základny.'
    );

    $pdo->commit();

    json_out([
        'success' => true,
        'message' => 'Událost byla ukončena.'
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
