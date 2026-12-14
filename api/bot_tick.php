<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/_izs_helpers.php';

try {
    $sh = izs_shift($pdo);
    if (!$sh || $sh['stav'] !== 'AKTIVNI' || (string)get_setting($pdo, 'simulation_paused', '0') === '1') {
        izs_out(['success'=>true, 'actions'=>0, 'paused'=>true]);
    }

    if ((string)get_setting($pdo, 'bot_dispatch_enabled', '1') !== '1') {
        izs_out(['success'=>true, 'actions'=>0, 'disabled'=>true]);
    }

    $actions = 0;

    $q = $pdo->query("
        SELECT ps.*, c.lat, c.lng, c.adresa, c.smena_id, c.stav case_stav, c.zpracovava_hrac_id
        FROM " . t('pripad_slozky') . " ps
        INNER JOIN " . t('pripady') . " c ON c.id = ps.pripad_id
        WHERE ps.stav IN ('CEKA','CEKA_NA_JEDNOTKU')
          AND c.stav NOT IN ('NOVY','UKONCENO','ZRUSENO')
        ORDER BY ps.id ASC
        LIMIT 15
    ");

    foreach ($q->fetchAll() as $c) {
        $role = (string)$c['slozka'];

        // Pokud stejnou složku právě obsluhuje živý hráč a případ není botí/kolegovský,
        // bot mu to nevezme. Botí vlastní události ale řeší boti i při online hráči.
        if (!empty($c['zpracovava_hrac_id']) && izs_human_online($pdo, $role)) {
            continue;
        }

        $b = $pdo->prepare("
            SELECT *
            FROM " . t('bot_dispeceri') . "
            WHERE role=? AND aktivni=1
            ORDER BY last_action_at IS NULL DESC, last_action_at ASC, id ASC
            LIMIT 1
        ");
        $b->execute([$role]);
        $bot = $b->fetch();
        if (!$bot) {
            continue;
        }

        $u = izs_nearest($pdo, $role, (float)$c['lat'], (float)$c['lng']);

        if (!$u) {
            $s = $pdo->prepare("
                UPDATE " . t('pripad_slozky') . "
                SET stav='CEKA_NA_JEDNOTKU', obsluhuje_bot_id=?
                WHERE id=?
            ");
            $s->execute([(int)$bot['id'], (int)$c['id']]);

            // Log jen občas, aby se nezaspamoval.
            if (random_int(1, 6) === 1) {
                izs_log(
                    $pdo,
                    (int)$c['smena_id'],
                    (int)$c['pripad_id'],
                    null,
                    null,
                    (int)$bot['id'],
                    $role,
                    'BOT_WAIT',
                    $bot['jmeno'] . ' čeká na volnou jednotku ' . izs_role_label($role) . '.'
                );
            }

            $actions++;
            continue;
        }

        $pdo->beginTransaction();

        $s = $pdo->prepare("
            UPDATE " . t('pripad_slozky') . "
            SET stav='VYSLANO', obsluhuje_bot_id=?, jednotka_id=?, assigned_at=NOW()
            WHERE id=?
        ");
        $s->execute([(int)$bot['id'], (int)$u['id'], (int)$c['id']]);

        try {
            $s = $pdo->prepare("
                INSERT INTO " . t('pripad_posadky') . " (pripad_id,posadka_id,role,assigned_at,created_at)
                VALUES (?,?,?,NOW(),NOW())
            ");
            $s->execute([(int)$c['pripad_id'], (int)$u['id'], $u['typ_posadky'] ?? $role]);
        } catch (Throwable $e) {}

        $s = $pdo->prepare("
            UPDATE " . t('pripady') . "
            SET stav='POSADKA_VYSLANA',
                cas_vyslani=COALESCE(cas_vyslani,NOW()),
                prirazena_posadka_id=COALESCE(prirazena_posadka_id,?)
            WHERE id=?
        ");
        $s->execute([(int)$u['id'], (int)$c['pripad_id']]);

        $s = $pdo->prepare("
            UPDATE " . t('posadky') . "
            SET pripad_id=?, assigned_by_bot_id=?, assigned_by_hrac_id=NULL
            WHERE id=?
        ");
        $s->execute([(int)$c['pripad_id'], (int)$bot['id'], (int)$u['id']]);

        $u['pripad_id'] = (int)$c['pripad_id'];

        $min = (int)get_setting($pdo, 'departure_delay_min_sec', '20');
        $max = (int)get_setting($pdo, 'departure_delay_max_sec', '70');
        if ($max < $min) $max = $min + 10;
        $delay = random_int(max(0, $min), $max);

        plan_unit_route(
            $pdo,
            $u,
            (float)$c['lat'],
            (float)$c['lng'],
            'Místo zásahu: ' . $c['adresa'],
            'TO_CASE',
            2,
            $delay
        );

        $s = $pdo->prepare("UPDATE " . t('bot_dispeceri') . " SET last_action_at=NOW() WHERE id=?");
        $s->execute([(int)$bot['id']]);

        izs_log(
            $pdo,
            (int)$c['smena_id'],
            (int)$c['pripad_id'],
            (int)$u['id'],
            null,
            (int)$bot['id'],
            $role,
            'BOT_DISPATCH',
            $bot['jmeno'] . ' vyslal ' . $u['volaci_znak'] . ' k události. Výjezd za ' . $delay . ' s.'
        );

        $pdo->commit();
        $actions++;
    }

    izs_out(['success'=>true, 'actions'=>$actions]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    izs_out(['success'=>false, 'message'=>$e->getMessage(), 'file'=>basename($e->getFile()), 'line'=>$e->getLine()], 500);
}
