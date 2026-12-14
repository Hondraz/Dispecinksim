<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Prague');

require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/_izs_helpers.php';

function dt_table_exists(PDO $pdo, string $table): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
    $s->execute([$table]);
    return (int)$s->fetchColumn() > 0;
}

function dt_col_exists(PDO $pdo, string $table, string $col): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $s->execute([$table, $col]);
    return (int)$s->fetchColumn() > 0;
}

function dt_add_col(PDO $pdo, string $table, string $col, string $def): void {
    if (dt_col_exists($pdo, $table, $col)) return;
    $safe = '`' . str_replace('`', '``', $col) . '`';
    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$safe} {$def}");
}

function dt_ensure_transport_columns(PDO $pdo): void {
    $p = t('pripady');
    dt_add_col($pdo, $p, 'transport_decision', "VARCHAR(20) NULL DEFAULT 'NEURCENO'");
    dt_add_col($pdo, $p, 'transport_decided_at', "DATETIME NULL");
    dt_add_col($pdo, $p, 'transport_hospital_id', "INT NULL");
    dt_add_col($pdo, $p, 'transport_note', "TEXT NULL");
}

function dt_pick_hospital(PDO $pdo, float $lat, float $lng): ?array {
    $table = t('nemocnice');
    if (!dt_table_exists($pdo, $table)) return null;

    $hospitals = $pdo->query("SELECT * FROM {$table} WHERE aktivni=1")->fetchAll();
    $best = null;
    $bestScore = null;

    foreach ($hospitals as $h) {
        if (!isset($h['lat'], $h['lng'])) continue;

        $stav = mb_strtolower((string)($h['stav_prijmu'] ?? ''), 'UTF-8');
        if (str_contains($stav, 'mimo')) continue;

        $d = function_exists('distance_km')
            ? distance_km($lat, $lng, (float)$h['lat'], (float)$h['lng'])
            : sqrt((($lat - (float)$h['lat']) ** 2) + (($lng - (float)$h['lng']) ** 2)) * 111;

        $zatez = isset($h['zatez']) ? (int)$h['zatez'] : 35;
        $penalty = 0.0;
        if (str_contains($stav, 'omez')) $penalty += 12.0;
        if (str_contains($stav, 'vytí') || str_contains($stav, 'vyti')) $penalty += 7.0;

        $score = $d + ($zatez / 18.0) + $penalty;

        if ($bestScore === null || $score < $bestScore) {
            $bestScore = $score;
            $h['distance_km'] = round($d, 1);
            $best = $h;
        }
    }

    return $best;
}

try {
    dt_ensure_transport_columns($pdo);

    $input = izs_input();
    $caseId = (int)($input['case_id'] ?? 0);
    if ($caseId <= 0) {
        izs_out(['success'=>false, 'message'=>'Chybí ID události.'], 400);
    }

    $s = $pdo->prepare("SELECT * FROM " . t('pripady') . " WHERE id=? LIMIT 1");
    $s->execute([$caseId]);
    $case = $s->fetch();

    if (!$case) {
        izs_out(['success'=>false, 'message'=>'Událost neexistuje.'], 404);
    }

    $decision = (string)($case['transport_decision'] ?? '');
    if ($decision && $decision !== 'NEURCENO') {
        $hospital = null;
        if (!empty($case['transport_hospital_id'])) {
            $h = $pdo->prepare("SELECT * FROM " . t('nemocnice') . " WHERE id=? LIMIT 1");
            $h->execute([(int)$case['transport_hospital_id']]);
            $hospital = $h->fetch() ?: null;
        }
        izs_out(['success'=>true, 'decision'=>$decision, 'hospital'=>$hospital, 'already'=>true, 'note'=>$case['transport_note'] ?? null]);
    }

    $u = $pdo->prepare("
        SELECT *
        FROM " . t('posadky') . "
        WHERE pripad_id=? AND aktualni_status=4 AND COALESCE(slozka,'ZZS')='ZZS'
        ORDER BY id ASC
        LIMIT 1
    ");
    $u->execute([$caseId]);
    $unit = $u->fetch();

    if (!$unit) {
        izs_out(['success'=>false, 'message'=>'Rozhodnutí o transportu se provede až po příjezdu ZZS jednotky na místo.'], 409);
    }

    $text = mb_strtolower(($case['manual_indikace'] ?? '') . ' ' . ($case['caller_text'] ?? '') . ' ' . ($case['popis'] ?? ''), 'UTF-8');
    $priority = strtoupper((string)($case['priorita'] ?? 'P3'));

    $mustTransport = false;
    foreach (['bezvědom', 'bezvedom', 'dušnost', 'dusnost', 'bolest na hrudi', 'krvác', 'krvac', 'intoxik', 'mrtvic', 'kolaps', 'těžk', 'tezk', 'popálen', 'popalen', 'pád z výšky', 'pad z vysky'] as $kw) {
        if (str_contains($text, $kw)) {
            $mustTransport = true;
            break;
        }
    }

    $roll = crc32((string)$caseId . '|transport') % 100;
    $needTransport = $mustTransport
        || in_array($priority, ['P1','P2'], true)
        || ($priority === 'P3' && $roll < 45)
        || ($priority === 'P4' && $roll < 12);

    $hospital = null;
    $note = '';

    if ($needTransport) {
        $hospital = dt_pick_hospital($pdo, (float)$case['lat'], (float)$case['lng']);
        if (!$hospital) {
            izs_out(['success'=>false, 'message'=>'Jednotka doporučila transport, ale nebyla nalezena vhodná nemocnice.'], 500);
        }

        $note = 'Pacient vyšetřen na místě. Jednotka doporučuje transport do nemocnice.';
        $stmt = $pdo->prepare("
            UPDATE " . t('pripady') . "
            SET transport_decision='NUTNY',
                transport_decided_at=NOW(),
                transport_hospital_id=?,
                transport_note=?,
                nemocnice_id=?
            WHERE id=?
        ");
        $stmt->execute([(int)$hospital['id'], $note, (int)$hospital['id'], $caseId]);

        izs_log($pdo, $case['smena_id'] ? (int)$case['smena_id'] : null, $caseId, (int)$unit['id'], null, null, 'ZZS', 'TRANSPORT_DECISION', $unit['volaci_znak'] . ' rozhodla: transport nutný do ' . $hospital['nazev'] . '.');

        izs_out(['success'=>true, 'decision'=>'NUTNY', 'hospital'=>$hospital, 'note'=>$note]);
    }

    $note = 'Pacient vyšetřen na místě. Jednotka transport nedoporučuje.';
    $stmt = $pdo->prepare("
        UPDATE " . t('pripady') . "
        SET transport_decision='NENI_NUTNY',
            transport_decided_at=NOW(),
            transport_hospital_id=NULL,
            transport_note=?
        WHERE id=?
    ");
    $stmt->execute([$note, $caseId]);

    izs_log($pdo, $case['smena_id'] ? (int)$case['smena_id'] : null, $caseId, (int)$unit['id'], null, null, 'ZZS', 'TRANSPORT_DECISION', $unit['volaci_znak'] . ' rozhodla: transport není nutný.');

    izs_out(['success'=>true, 'decision'=>'NENI_NUTNY', 'hospital'=>null, 'note'=>$note]);
} catch (Throwable $e) {
    izs_out(['success'=>false, 'message'=>$e->getMessage(), 'file'=>basename($e->getFile()), 'line'=>$e->getLine()], 500);
}
