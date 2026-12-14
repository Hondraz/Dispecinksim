<?php
declare(strict_types=1);

// Skóre a report směny počítané z případů dané směny.
if (!function_exists('shift_report')) {
    function shift_report(PDO $pdo, int $shiftId): array {
        $hasTransport = false;
        try { $hasTransport = table_has_column($pdo, 'pripady', 'transport_decision'); } catch (Throwable $e) {}
        $transportCol = $hasTransport ? "transport_decision" : "NULL AS transport_decision";
        $stmt = $pdo->prepare(
            "SELECT priorita, stav, cas_vytvoreni, cas_prijeti, cas_vyslani, cas_na_miste, cas_transport, cas_ukonceni, {$transportCol}
             FROM " . t('pripady') . " WHERE smena_id = ?"
        );
        $stmt->execute([$shiftId]);
        $cases = $stmt->fetchAll();

        $total = count($cases);
        $finished = 0; $transports = 0; $noTransport = 0; $active = 0;
        $byPriority = ['P1'=>0,'P2'=>0,'P3'=>0,'P4'=>0];
        $responseTimes = []; $dispatchTimes = []; $score = 0;

        foreach ($cases as $c) {
            $pri = strtoupper((string)($c['priorita'] ?? 'P3'));
            if (isset($byPriority[$pri])) $byPriority[$pri]++;
            $decision = (string)($c['transport_decision'] ?? '');
            if ($decision === 'NUTNY' || !empty($c['cas_transport'])) $transports++;
            if ($decision === 'NENI_NUTNY') $noTransport++;
            if ($c['stav'] === 'UKONCENO') {
                $finished++;
                $score += 100;
                $score += ['P1'=>60,'P2'=>40,'P3'=>20,'P4'=>10][$pri] ?? 10;
                if ($decision === 'NUTNY' || !empty($c['cas_transport'])) $score += 50;
                if ($decision === 'NENI_NUTNY') $score += 30;
            } elseif ($c['stav'] !== 'ZRUSENO') {
                $active++;
            }
            if (!empty($c['cas_vytvoreni']) && !empty($c['cas_na_miste'])) {
                $dt = strtotime($c['cas_na_miste']) - strtotime($c['cas_vytvoreni']);
                if ($dt >= 0 && $dt < 86400) {
                    $responseTimes[] = $dt;
                    // Bonus za rychlý dojezd: do 5 min plný, pak klesá.
                    if ($c['stav'] === 'UKONCENO') $score += max(0, 50 - intdiv(max(0, $dt - 300), 60) * 5);
                }
            }
            if (!empty($c['cas_vytvoreni']) && !empty($c['cas_vyslani'])) {
                $dt = strtotime($c['cas_vyslani']) - strtotime($c['cas_vytvoreni']);
                if ($dt >= 0 && $dt < 86400) $dispatchTimes[] = $dt;
            }
        }

        $avg = fn(array $a) => $a ? (int)round(array_sum($a) / count($a)) : null;
        $grade = $finished === 0 ? '—'
            : ($score / max(1,$finished) >= 200 ? 'S' : ($score / max(1,$finished) >= 170 ? 'A'
            : ($score / max(1,$finished) >= 140 ? 'B' : ($score / max(1,$finished) >= 110 ? 'C' : 'D'))));

        return [
            'shift_id' => $shiftId,
            'total_cases' => $total,
            'finished_cases' => $finished,
            'active_cases' => $active,
            'transports' => $transports,
            'no_transport' => $noTransport,
            'by_priority' => $byPriority,
            'avg_response_s' => $avg($responseTimes),
            'avg_dispatch_s' => $avg($dispatchTimes),
            'score' => $score,
            'grade' => $grade,
        ];
    }
}
