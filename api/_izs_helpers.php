<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Prague');

if (!function_exists('izs_input')) {
    function izs_input(): array {
        $d = json_decode(file_get_contents('php://input') ?: '{}', true);
        return is_array($d) ? $d : [];
    }
}

if (!function_exists('izs_out')) {
    function izs_out(array $d, int $s = 200): void {
        http_response_code($s);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('izs_shift')) {
    function izs_shift(PDO $pdo): ?array {
        $q = $pdo->query("SELECT * FROM " . t('smeny') . " WHERE stav IN ('AKTIVNI','PAUZA') ORDER BY id DESC LIMIT 1");
        $r = $q->fetch();
        return $r ?: null;
    }
}

if (!function_exists('izs_touch')) {
    function izs_touch(PDO $pdo, string $token): void {
        if (!$token) return;
        $s = $pdo->prepare("UPDATE " . t('hraci') . " SET online=1,last_seen=NOW(),updated_at=NOW() WHERE token=?");
        $s->execute([$token]);
    }
}

if (!function_exists('izs_player')) {
    function izs_player(PDO $pdo, ?string $token = null): ?array {
        $token = $token ?: ($_GET['player_token'] ?? '');
        if (!$token) return null;
        $s = $pdo->prepare("SELECT * FROM " . t('hraci') . " WHERE token=? LIMIT 1");
        $s->execute([$token]);
        $r = $s->fetch();
        return $r ?: null;
    }
}

if (!function_exists('izs_role_label')) {
    function izs_role_label(string $r): string {
        return $r === 'PCR' ? 'PČR' : $r;
    }
}

if (!function_exists('izs_log')) {
    function izs_log(PDO $pdo, ?int $shift, ?int $case, ?int $unit, ?int $player, ?int $bot, ?string $role, string $type, string $msg): void {
        try {
            $s = $pdo->prepare("INSERT INTO " . t('akce_log') . "(smena_id,pripad_id,jednotka_id,hrac_id,bot_id,role,typ,zprava,created_at) VALUES(?,?,?,?,?,?,?,?,NOW())");
            $s->execute([$shift, $case, $unit, $player, $bot, $role, $type, $msg]);
        } catch (Throwable $e) {}
        try {
            if (function_exists('add_log')) add_log($pdo, $shift, $case, $unit, $type, $msg, false);
        } catch (Throwable $e) {}
    }
}

if (!function_exists('izs_reqs')) {
    function izs_reqs(string $text): array {
        $s = mb_strtolower($text, 'UTF-8');
        $zzs = 1; $hzs = 0; $pcr = 0; $primary = 'ZZS';
        foreach (['požár','hoří','hori','kouř','kour','zaklín','nehoda','havárie','plyn','vyproštění','voda','strom'] as $w) {
            if (str_contains($s, $w)) { $hzs = 1; $primary = 'HZS'; break; }
        }
        foreach (['napaden','rvačka','rvacka','agres','opil','nehoda','krádež','kradez','sebevrah','zbraň','zbran'] as $w) {
            if (str_contains($s, $w)) { $pcr = 1; if ($primary === 'ZZS') $primary = 'PCR'; break; }
        }
        if (str_contains($s, 'bolest') || str_contains($s, 'dušnost') || str_contains($s, 'dusnost') || str_contains($s, 'bezvědom') || str_contains($s, 'krvác')) $zzs = 1;
        return ['vyzaduje_zzs'=>$zzs, 'vyzaduje_hzs'=>$hzs, 'vyzaduje_pcr'=>$pcr, 'primarni_slozka'=>$primary];
    }
}

if (!function_exists('izs_components')) {
    function izs_components(PDO $pdo, int $caseId, array $case): void {
        foreach ([['ZZS','vyzaduje_zzs'], ['HZS','vyzaduje_hzs'], ['PCR','vyzaduje_pcr']] as $x) {
            if ((int)($case[$x[1]] ?? 0) === 1) {
                $s = $pdo->prepare("INSERT INTO " . t('pripad_slozky') . "(pripad_id,slozka,stav,requested_at) VALUES(?,?, 'CEKA', NOW()) ON DUPLICATE KEY UPDATE slozka=VALUES(slozka)");
                $s->execute([$caseId, $x[0]]);
            }
        }
    }
}

if (!function_exists('izs_ensure_components')) {
    function izs_ensure_components(PDO $pdo, int $caseId, array $case): void {
        izs_components($pdo, $caseId, $case);
    }
}

if (!function_exists('izs_human_online')) {
    function izs_human_online(PDO $pdo, string $role): bool {
        $s = $pdo->prepare("SELECT COUNT(*) FROM " . t('hraci') . " WHERE role=? AND online=1 AND last_seen>=DATE_SUB(NOW(),INTERVAL 25 SECOND)");
        $s->execute([$role]);
        return (int)$s->fetchColumn() > 0;
    }
}

if (!function_exists('izs_nearest')) {
    function izs_nearest(PDO $pdo, string $role, float $lat, float $lng): ?array {
        $s = $pdo->prepare("SELECT p.*,s.nazev AS stanice_nazev,s.kod AS stanice_kod,s.lat AS stanice_lat,s.lng AS stanice_lng,(POW(p.lat-:lat,2)+POW(p.lng-:lng,2)) d FROM " . t('posadky') . " p LEFT JOIN " . t('stanice') . " s ON s.id=p.stanice_id WHERE p.aktivni=1 AND p.aktualni_status=1 AND COALESCE(p.slozka,'ZZS')=:r ORDER BY d ASC LIMIT 1");
        $s->execute(['lat'=>$lat, 'lng'=>$lng, 'r'=>$role]);
        $u = $s->fetch();
        return $u ?: null;
    }
}

if (!function_exists('fetch_unit')) {
    function fetch_unit(PDO $pdo, int $id): ?array {
        $s = $pdo->prepare("SELECT p.*,s.nazev AS stanice_nazev,s.kod AS stanice_kod,s.lat AS stanice_lat,s.lng AS stanice_lng,s.typ AS stanice_typ FROM " . t('posadky') . " p LEFT JOIN " . t('stanice') . " s ON s.id=p.stanice_id WHERE p.id=? LIMIT 1");
        $s->execute([$id]);
        $u = $s->fetch();
        return $u ?: null;
    }
}

if (!function_exists('plan_unit_route')) {
    function plan_unit_route(PDO $pdo, array $unit, float $toLat, float $toLng, string $targetLabel, string $movementType, int $initialStatus, int $delay): array {
        $fromLat = $unit['lat'] !== null ? (float)$unit['lat'] : (float)($unit['stanice_lat'] ?? $toLat);
        $fromLng = $unit['lng'] !== null ? (float)$unit['lng'] : (float)($unit['stanice_lng'] ?? $toLng);
        $unitId = (int)$unit['id'];
        $caseId = !empty($unit['pripad_id']) ? (int)$unit['pripad_id'] : null;

        if (function_exists('schedule_unit_route')) {
            return schedule_unit_route($pdo, $unitId, $caseId, $fromLat, $fromLng, $toLat, $toLng, $movementType, $initialStatus, $delay, $targetLabel);
        }

        $start = time() + max(0, $delay);
        $end = $start + 90;
        $geometry = json_encode([[$fromLat, $fromLng], [$toLat, $toLng]], JSON_UNESCAPED_UNICODE);
        $stmt = $pdo->prepare("UPDATE " . t('posadky') . " SET aktualni_status=:status, lat=:lat, lng=:lng, route_from_lat=:from_lat, route_from_lng=:from_lng, target_lat=:to_lat, target_lng=:to_lng, target_label=:target_label, planned_departure_at=:departure, route_started_at=NULL, route_ends_at=:ends, movement_type=:movement, route_distance_m=NULL, route_duration_s=NULL, route_geometry=:geometry, last_movement_update=NOW() WHERE id=:id");
        $stmt->execute([
            'status'=>$initialStatus,
            'lat'=>$fromLat,
            'lng'=>$fromLng,
            'from_lat'=>$fromLat,
            'from_lng'=>$fromLng,
            'to_lat'=>$toLat,
            'to_lng'=>$toLng,
            'target_label'=>$targetLabel,
            'departure'=>date('Y-m-d H:i:s', $start),
            'ends'=>date('Y-m-d H:i:s', $end),
            'movement'=>$movementType,
            'geometry'=>$geometry,
            'id'=>$unitId
        ]);
        return ['source'=>'fallback', 'game_duration_s'=>90, 'departure_at'=>date('Y-m-d H:i:s', $start), 'arrival_at'=>date('Y-m-d H:i:s', $end)];
    }
}
