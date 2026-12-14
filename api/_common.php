<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Prague');
require_once __DIR__ . '/../db.php';

if (!function_exists('t')) {
    function t(string $name): string { return table_name($name); }
}

function json_out(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function get_json_input(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return $_POST;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}

function active_shift(PDO $pdo): ?array {
    $stmt = $pdo->query("SELECT * FROM " . t('smeny') . " WHERE stav IN ('AKTIVNI','PAUZA') ORDER BY id DESC LIMIT 1");
    $shift = $stmt->fetch();
    return $shift ?: null;
}

function add_log(PDO $pdo, ?int $shiftId, ?int $caseId, ?int $unitId, string $type, string $message, bool $writeAkce = true): void {
    // Doplň směnu z případu, tick ji často nezná.
    if ($shiftId === null && $caseId) {
        try {
            $s = $pdo->prepare("SELECT smena_id FROM " . t('pripady') . " WHERE id=?");
            $s->execute([$caseId]);
            $v = $s->fetchColumn();
            if ($v) $shiftId = (int)$v;
        } catch (Throwable $e) {}
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO " . t('log_udalosti') . " (smena_id, pripad_id, posadka_id, typ, zprava, created_at) VALUES (:smena_id,:pripad_id,:posadka_id,:typ,:zprava,NOW())");
        $stmt->execute(['smena_id'=>$shiftId,'pripad_id'=>$caseId,'posadka_id'=>$unitId,'typ'=>$type,'zprava'=>$message]);
    } catch (Throwable $e) {}
    // Operační log v UI čte z akce_log – zapisuj i tam, jinak události
    // z ticku (hovor, výjezd, příjezd) v logu chyběly.
    if ($writeAkce) {
        try {
            $stmt = $pdo->prepare("INSERT INTO " . t('akce_log') . " (smena_id,pripad_id,jednotka_id,hrac_id,bot_id,role,typ,zprava,created_at) VALUES (?,?,?,NULL,NULL,NULL,?,?,NOW())");
            $stmt->execute([$shiftId, $caseId, $unitId, $type, $message]);
        } catch (Throwable $e) {}
    }
}

function get_setting(PDO $pdo, string $key, ?string $default = null): ?string {
    $stmt = $pdo->prepare("SELECT hodnota FROM " . t('nastaveni_hry') . " WHERE klic=?");
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : (string)$value;
}

function set_setting(PDO $pdo, string $key, string $value): void {
    $stmt = $pdo->prepare("INSERT INTO " . t('nastaveni_hry') . " (klic,hodnota) VALUES (:k,:v) ON DUPLICATE KEY UPDATE hodnota=VALUES(hodnota)");
    $stmt->execute(['k'=>$key,'v'=>$value]);
}

function table_has_column(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:t AND COLUMN_NAME=:c");
    $stmt->execute(['t'=>t($table), 'c'=>$column]);
    return (int)$stmt->fetchColumn() > 0;
}

function distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $r = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat/2)**2 + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)**2;
    return $r * 2 * atan2(sqrt($a), sqrt(1-$a));
}

function nearest_hospital(PDO $pdo, float $lat, float $lng): ?array {
    $stmt = $pdo->query("SELECT * FROM " . t('nemocnice') . " WHERE aktivni=1");
    $best = null; $bestDist = null;
    foreach ($stmt->fetchAll() as $h) {
        $d = distance_km($lat, $lng, (float)$h['lat'], (float)$h['lng']);
        if ($bestDist === null || $d < $bestDist) { $bestDist = $d; $best = $h; $best['distance_km'] = round($d,1); }
    }
    return $best;
}

function create_straight_route(float $fromLat, float $fromLng, float $toLat, float $toLng): array {
    $points = [];
    for ($i=0; $i<=24; $i++) {
        $p = $i / 24;
        $points[] = [$fromLat + ($toLat-$fromLat)*$p, $fromLng + ($toLng-$fromLng)*$p];
    }
    $dist = distance_km($fromLat,$fromLng,$toLat,$toLng) * 1000;
    return ['geometry'=>$points,'distance_m'=>(int)round($dist),'duration_s'=>(int)max(60, round(($dist/1000)/55*3600)), 'provider'=>'fallback_straight'];
}

function osrm_route(float $fromLat, float $fromLng, float $toLat, float $toLng, bool $air = false): array {
    if ($air) {
        $r = create_straight_route($fromLat,$fromLng,$toLat,$toLng);
        $r['duration_s'] = (int)max(50, round(($r['distance_m']/1000)/190*3600));
        $r['provider'] = 'air_direct';
        return $r;
    }
    $url = 'https://router.project-osrm.org/route/v1/driving/' . rawurlencode((string)$fromLng) . ',' . rawurlencode((string)$fromLat) . ';' . rawurlencode((string)$toLng) . ',' . rawurlencode((string)$toLat) . '?overview=full&geometries=geojson&steps=false';
    $context = stream_context_create(['http'=>['timeout'=>4,'ignore_errors'=>true]]);
    $json = @file_get_contents($url, false, $context);
    if (!$json) return create_straight_route($fromLat,$fromLng,$toLat,$toLng);
    $data = json_decode($json, true);
    if (!is_array($data) || ($data['code'] ?? '') !== 'Ok' || empty($data['routes'][0]['geometry']['coordinates'])) return create_straight_route($fromLat,$fromLng,$toLat,$toLng);
    $coords = $data['routes'][0]['geometry']['coordinates'];
    $points = [];
    foreach ($coords as $c) $points[] = [(float)$c[1], (float)$c[0]];
    return ['geometry'=>$points, 'distance_m'=>(int)round($data['routes'][0]['distance'] ?? 0), 'duration_s'=>(int)max(60, round($data['routes'][0]['duration'] ?? 60)), 'provider'=>'osrm_demo'];
}

function scaled_duration(PDO $pdo, int $duration): int {
    $factor = min(20, max(1, (int)get_setting($pdo, 'movement_time_factor', '2')));
    return max(20, (int)ceil($duration / $factor));
}

function clear_unit_route(PDO $pdo, int $unitId): void {
    $stmt = $pdo->prepare("UPDATE " . t('posadky') . " SET movement_type='NONE', route_from_lat=NULL, route_from_lng=NULL, target_lat=NULL, target_lng=NULL, target_label=NULL, planned_departure_at=NULL, route_started_at=NULL, route_ends_at=NULL, route_distance_m=NULL, route_duration_s=NULL, route_geometry=NULL, last_movement_update=NOW() WHERE id=?");
    $stmt->execute([$unitId]);
}

function plan_unit_route(PDO $pdo, array $unit, float $toLat, float $toLng, string $targetLabel, string $movementType, int $status, int $delaySec = 0): void {
    $fromLat = (float)($unit['lat'] ?? $unit['stanice_lat'] ?? 0);
    $fromLng = (float)($unit['lng'] ?? $unit['stanice_lng'] ?? 0);
    if (!$fromLat || !$fromLng) { $fromLat = (float)$unit['stanice_lat']; $fromLng = (float)$unit['stanice_lng']; }
    $air = (($unit['typ_posadky'] ?? '') === 'LZZS');
    $route = osrm_route($fromLat, $fromLng, $toLat, $toLng, $air);
    $scaled = scaled_duration($pdo, (int)$route['duration_s']);
    // I příprava k výjezdu se zrychluje s rychlostí simulace.
    if ($delaySec > 0) {
        $factor = min(20, max(1, (int)get_setting($pdo, 'movement_time_factor', '2')));
        $delaySec = max(2, (int)ceil($delaySec / $factor));
    }
    $plannedSql = $delaySec > 0 ? "DATE_ADD(NOW(), INTERVAL {$delaySec} SECOND)" : "NOW()";
    $startSql = $delaySec > 0 ? "NULL" : "NOW()";
    $endSql = $delaySec > 0 ? "NULL" : "DATE_ADD(NOW(), INTERVAL {$scaled} SECOND)";
    $stmt = $pdo->prepare("UPDATE " . t('posadky') . " SET aktualni_status=:status, route_from_lat=:from_lat, route_from_lng=:from_lng, target_lat=:to_lat, target_lng=:to_lng, target_label=:label, movement_type=:movement, planned_departure_at={$plannedSql}, route_started_at={$startSql}, route_ends_at={$endSql}, route_distance_m=:dist, route_duration_s=:dur, route_geometry=:geom, last_movement_update=NOW() WHERE id=:id");
    $stmt->execute(['status'=>$status,'from_lat'=>$fromLat,'from_lng'=>$fromLng,'to_lat'=>$toLat,'to_lng'=>$toLng,'label'=>$targetLabel,'movement'=>$movementType,'dist'=>$route['distance_m'],'dur'=>$scaled,'geom'=>json_encode($route['geometry'], JSON_UNESCAPED_UNICODE),'id'=>(int)$unit['id']]);
}

function interpolate_route_position(?string $geometryJson, float $progress, float $fallbackLat, float $fallbackLng): array {
    $points = json_decode((string)$geometryJson, true);
    if (!is_array($points) || count($points) < 2) return [$fallbackLat, $fallbackLng];
    $progress = max(0, min(1, $progress));
    $dist = [];$total=0.0;
    for ($i=1; $i<count($points); $i++) {
        $d = distance_km((float)$points[$i-1][0],(float)$points[$i-1][1],(float)$points[$i][0],(float)$points[$i][1]);
        $dist[$i] = $d; $total += $d;
    }
    if ($total <= 0) return [(float)$points[count($points)-1][0], (float)$points[count($points)-1][1]];
    $target = $total * $progress; $walk = 0.0;
    for ($i=1; $i<count($points); $i++) {
        $d = $dist[$i];
        if ($walk + $d >= $target) {
            $local = $d > 0 ? (($target - $walk) / $d) : 1;
            $lat = (float)$points[$i-1][0] + ((float)$points[$i][0] - (float)$points[$i-1][0]) * $local;
            $lng = (float)$points[$i-1][1] + ((float)$points[$i][1] - (float)$points[$i-1][1]) * $local;
            return [$lat,$lng];
        }
        $walk += $d;
    }
    return [(float)$points[count($points)-1][0], (float)$points[count($points)-1][1]];
}

function fetch_unit(PDO $pdo, int $unitId): ?array {
    $stmt = $pdo->prepare("SELECT p.*, s.lat AS stanice_lat, s.lng AS stanice_lng, s.nazev AS stanice_nazev FROM " . t('posadky') . " p LEFT JOIN " . t('stanice') . " s ON s.id=p.stanice_id WHERE p.id=? LIMIT 1");
    $stmt->execute([$unitId]);
    $u = $stmt->fetch();
    return $u ?: null;
}
