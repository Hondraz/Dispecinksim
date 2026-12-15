<?php
declare(strict_types=1);
// Dispečink PČR MSK – API plné hry. Prepared statements, session, CSRF, rate limit.
session_start();
date_default_timezone_set('Europe/Prague');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
// State poll chodí každou sekundu – gzip výrazně zmenší odpověď (trasy jednotek).
if (extension_loaded('zlib') && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) ob_start('ob_gzhandler');
require __DIR__ . '/../db.php';
/** @var PDO $pdo */

function out(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function body(): array { $j = json_decode(file_get_contents('php://input') ?: '', true); return is_array($j) ? $j : $_POST; }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function checkCsrf(array $b): void { if (!hash_equals(csrf(), (string)($b['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? ''))) out(['ok'=>false,'error'=>'csrf'], 403); }
function uid(): ?int { return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null; }
function requireUser(PDO $pdo): array {
    $id = uid(); if (!$id) out(['ok'=>false,'error'=>'login_required'], 401);
    $s = $pdo->prepare('SELECT id,nick,email,verified,total_score,shifts_played,incidents_resolved FROM pcr_users WHERE id=?');
    $s->execute([$id]); $u = $s->fetch(); if (!$u) out(['ok'=>false,'error'=>'login_required'], 401);
    return $u;
}
function rate(PDO $pdo, string $action, int $max, int $minutes): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $s = $pdo->prepare('SELECT COUNT(*) FROM pcr_rate WHERE ip=? AND action=? AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)');
    $s->execute([$ip, $action, $minutes]);
    if ((int)$s->fetchColumn() >= $max) out(['ok'=>false,'error'=>'rate_limited'], 429);
    $pdo->prepare('INSERT INTO pcr_rate(ip,action) VALUES(?,?)')->execute([$ip, $action]);
}
function radio(PDO $pdo, int $shift, string $sender, string $msg, float $gm, string $kind='radio'): void {
    $pdo->prepare('INSERT INTO pcr_radio(shift_id,kind,sender,message,game_min) VALUES(?,?,?,?,?)')
        ->execute([$shift,$kind,$sender,$msg,$gm]);
}
function sendMailCode(string $email, string $code): bool {
    $host = getenv('SMTP_HOST') ?: ''; $from = getenv('SMTP_FROM') ?: 'dispecink@localhost';
    $subject = 'Dispecink PCR MSK – overovaci kod / verification code';
    $text = "Tvůj ověřovací kód / Your verification code: {$code}\nPlatí 30 minut / Valid for 30 minutes.";
    if (!$host) { error_log("[DispecinkPCR] verification code for {$email}: {$code}"); return false; }
    $port = (int)(getenv('SMTP_PORT') ?: 587); $user = getenv('SMTP_USER') ?: ''; $pass = getenv('SMTP_PASS') ?: '';
    $secure = strtolower(getenv('SMTP_SECURE') ?: 'tls');
    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15);
    if (!$fp) { error_log("[DispecinkPCR] SMTP connect failed: $errstr"); return false; }
    $read = function() use ($fp) { $r=''; while (($l=fgets($fp,512))!==false) { $r.=$l; if (isset($l[3]) && $l[3]===' ') break; } return $r; };
    $cmd = function(string $c) use ($fp,$read) { fwrite($fp,$c."\r\n"); return $read(); };
    $read(); $cmd('EHLO dispecink');
    if ($secure === 'tls') { $cmd('STARTTLS'); stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT); $cmd('EHLO dispecink'); }
    if ($user !== '') { $cmd('AUTH LOGIN'); $cmd(base64_encode($user)); $cmd(base64_encode($pass)); }
    $cmd('MAIL FROM: <'.$from.'>'); $cmd('RCPT TO: <'.$email.'>'); $cmd('DATA');
    fwrite($fp, "From: {$from}\r\nTo: {$email}\r\nSubject: {$subject}\r\nContent-Type: text/plain; charset=utf-8\r\n\r\n{$text}\r\n.\r\n");
    $read(); $cmd('QUIT'); fclose($fp); return true;
}
const DISTRICTS = ['Ostrava','Opava','Karviná','Frýdek-Místek','Nový Jičín','Bruntál'];
// NPC dispečeři obsadí okresy bez skutečného hráče; v multiplayeru je
// nahradí lidé. Jméno se ukazuje v rádiu i seznamu operačních.
const NPC_NAMES = ['Ostrava'=>'Martin','Opava'=>'Petra','Karviná'=>'Tomáš',
    'Frýdek-Místek'=>'Lucie','Nový Jičín'=>'Jan','Bruntál'=>'Eva'];
function npcUserId(PDO $pdo, string $district): int {
    $nick=NPC_NAMES[$district].' (NPC '.$district.')';
    $q=$pdo->prepare('SELECT id FROM pcr_users WHERE nick=?'); $q->execute([$nick]);
    $id=$q->fetchColumn(); if ($id) return (int)$id;
    $email='npc.'.md5($district).'@dispecink.local';
    $pdo->prepare('INSERT IGNORE INTO pcr_users(nick,email,pass_hash,verified) VALUES(?,?,?,0)')
        ->execute([$nick,$email,password_hash(bin2hex(random_bytes(16)),PASSWORD_BCRYPT)]);
    $q->execute([$nick]); return (int)$q->fetchColumn();
}
function ensureNpcDispatchers(PDO $pdo, int $shiftId): void {
    $q=$pdo->prepare('SELECT district FROM pcr_shift_players WHERE shift_id=?'); $q->execute([$shiftId]);
    $taken=array_column($q->fetchAll(),'district');
    foreach (DISTRICTS as $d) {
        if (in_array($d,$taken,true)) continue;
        $pdo->prepare('INSERT IGNORE INTO pcr_shift_players(shift_id,user_id,district,is_host,is_npc) VALUES(?,?,?,0,1)')
            ->execute([$shiftId,npcUserId($pdo,$d),$d]);
    }
}
function npcNameFor(PDO $pdo, int $shiftId, string $district): string {
    $q=$pdo->prepare('SELECT u.nick FROM pcr_shift_players p JOIN pcr_users u ON u.id=p.user_id WHERE p.shift_id=? AND p.district=? AND p.is_npc=1 LIMIT 1');
    $q->execute([$shiftId,$district]); $nick=$q->fetchColumn();
    if ($nick) return (string)$nick;
    $q=$pdo->prepare('SELECT u.nick FROM pcr_shift_players p JOIN pcr_users u ON u.id=p.user_id WHERE p.shift_id=? AND p.is_npc=1 LIMIT 1');
    $q->execute([$shiftId]); return (string)($q->fetchColumn() ?: 'Operační středisko');
}

// Den v týdnu směny (ISO 1=Po .. 7=Ne) podle startovního dne a herního času.
function shiftDow(array $shift, float $gm): int {
    $start=max(1,min(7,(int)($shift['start_dow'] ?? 5)));
    return (($start-1 + (int)floor(max(0.0,$gm)/1440)) % 7) + 1;
}
// Lidský operační daného okresu (null = okres řídí NPC).
function humanOfDistrict(PDO $pdo, int $shiftId, string $district): ?array {
    $q=$pdo->prepare('SELECT p.user_id,u.nick FROM pcr_shift_players p JOIN pcr_users u ON u.id=p.user_id
        WHERE p.shift_id=? AND p.district=? AND p.is_npc=0 LIMIT 1');
    $q->execute([$shiftId,$district]); $r=$q->fetch(); return $r ?: null;
}
function unitKindLabel(string $type): string {
    return ['oop'=>'hlídku','dopravka'=>'dopravku','poradkova'=>'pořádkovou jednotku',
        'zasahovka'=>'zásahovku','psovod'=>'psovoda','kriminaliste'=>'kriminalisty'][$type] ?? 'jednotku';
}
// Jednotka smí vyjet bez potvrzení jen z NPC okresu nebo z okresu
// žadatele. Z okresu jiného lidského hráče jede až po jeho potvrzení
// v bočním okně – NPC (ani kolega) mu nesmí sebrat všechny jednotky.
// Vrátí 'sent' | 'pending' | 'busy'.
function dispatchWithConsent(PDO $pdo, array $shift, array $inc, array $unit, string $kind,
                             string $requesterNick, ?int $requesterUserId, float $gm): string {
    $shiftId=(int)$shift['id'];
    $owner=humanOfDistrict($pdo,$shiftId,(string)$unit['district']);
    $needsConsent=$owner && (int)$owner['user_id']!==($requesterUserId ?? -1);
    if ($needsConsent) {
        // Jedna čekající žádost na událost+druh jednotky stačí.
        $q=$pdo->prepare("SELECT id FROM pcr_support_requests WHERE shift_id=? AND incident_id=? AND kind=? AND status='pending'");
        $q->execute([$shiftId,$inc['id'],$kind]);
        if ($q->fetch()) return 'pending';
        $pdo->prepare('INSERT INTO pcr_support_requests(shift_id,incident_id,unit_id,kind,from_nick,from_district,to_user_id,created_min)
            VALUES(?,?,?,?,?,?,?,?)')
            ->execute([$shiftId,$inc['id'],$unit['id'],$kind,$requesterNick,$inc['district'],$owner['user_id'],$gm]);
        radio($pdo,$shiftId,$requesterNick,
            'Žádám '.$owner['nick'].' o povolení vyslat '.unitKindLabel($unit['type'])
            .' ('.$unit['callsign'].') z jeho okresu na událost #'.$inc['id'].' ('.$inc['title'].', '.$inc['city'].'). Čekám na potvrzení.',$gm,'call');
        return 'pending';
    }
    if (!in_array($unit['status'],['patrol','idle','returning','checkpoint'],true)) return 'busy';
    if (!empty($unit['pend_lat']) && ($unit['pend_status']??'')!=='patrol') return 'busy';
    $tlat=($inc['search_active'] && $inc['last_seen_lat']!==null)?(float)$inc['last_seen_lat']:(float)$inc['lat'];
    $tlng=($inc['search_active'] && $inc['last_seen_lng']!==null)?(float)$inc['last_seen_lng']:(float)$inc['lng'];
    closeCheckpointIfAny($pdo,$unit,$gm);
    $res=moveUnit($pdo,$unit,$tlat,$tlng,$gm,'enroute',(int)$inc['id'],$shift['weather'] ?? 'clear',false);
    $pdo->prepare('UPDATE pcr_incidents SET status=IF(status IN ("incoming","accepted"),"dispatched",status) WHERE id=?')
        ->execute([$inc['id']]);
    radio($pdo,$shiftId,$requesterNick,'Vysílám '.$unit['callsign'].' na událost #'.$inc['id']
        .($res?' (po silnici '.number_format($res['km'],1,',',' ').' km, dojezd cca '.max(1,(int)round($res['eta_min'])).' min).'
              :', čeká na trasu po silnicích.'),$gm);
    return 'sent';
}
// Dopravka z alkoholové / silniční kontroly jde kdykoliv odvolat:
// kontrola se uzavře a jednotka jede na novou událost.
function closeCheckpointIfAny(PDO $pdo, array $unit, float $gm): void {
    if (empty($unit['incident_id'])) return;
    if (!in_array($unit['status'],['checkpoint','onscene'],true)) return;
    $q=$pdo->prepare('SELECT id,type FROM pcr_incidents WHERE id=?'); $q->execute([$unit['incident_id']]);
    $inc=$q->fetch();
    if ($inc && in_array($inc['type'],['alcohol_check','road_check'],true)) {
        $pdo->prepare('UPDATE pcr_incidents SET status="closed",check_requested=0 WHERE id=?')->execute([$inc['id']]);
        radio($pdo,(int)$unit['shift_id'],$unit['callsign'],
            'Kontrolu #'.$inc['id'].' ukončujeme, jedeme na novou událost.',$gm);
    }
}
// Kandidáti na vyslání seřazení od nejbližšího; okres události má přednost,
// po zamítnutí žádosti se okresy lidských hráčů vynechají.
function unitCandidates(PDO $pdo, int $shiftId, array $inc, array $types, float $gm, string $kind): array {
    $tlat=($inc['search_active'] && $inc['last_seen_lat']!==null)?(float)$inc['last_seen_lat']:(float)$inc['lat'];
    $tlng=($inc['search_active'] && $inc['last_seen_lng']!==null)?(float)$inc['last_seen_lng']:(float)$inc['lng'];
    $q=$pdo->prepare("SELECT COUNT(*) FROM pcr_support_requests WHERE shift_id=? AND incident_id=? AND kind=? AND status='rejected'");
    $q->execute([$shiftId,$inc['id'],$kind]); $wasRejected=(int)$q->fetchColumn()>0;
    $humans=[];
    $hq=$pdo->prepare('SELECT district FROM pcr_shift_players WHERE shift_id=? AND is_npc=0');
    $hq->execute([$shiftId]); foreach($hq->fetchAll(PDO::FETCH_COLUMN) as $d) $humans[$d]=true;
    $s=$pdo->prepare('SELECT * FROM pcr_units WHERE shift_id=?'); $s->execute([$shiftId]);
    $out=[];
    foreach($s->fetchAll() as $u){
        if (!in_array($u['type'],$types,true)) continue;
        if (!in_array($u['status'],['patrol','idle','returning','checkpoint'],true)) continue;
        if (!empty($u['pend_lat']) && ($u['pend_status']??'')!=='patrol') continue;
        if ((int)($u['incident_id']??0)===(int)$inc['id']) continue;
        if ($wasRejected && isset($humans[$u['district']]) && $u['district']!==$inc['district']) continue;
        [$ulat,$ulng]=unitPos($u,$gm);
        $score=distKm($ulat,$ulng,$tlat,$tlng) + ($u['district']===$inc['district'] ? 0 : 18);
        $out[]=[$score,$u];
    }
    usort($out,fn($a,$b)=>$a[0]<=>$b[0]);
    return array_map(fn($r)=>$r[1],$out);
}
function districtForCity(string $city): string {
    $map = ['Ostrava'=>'Ostrava','Opava'=>'Opava','Vítkov'=>'Opava','Hlučín'=>'Opava','Dolní Benešov - Zábřeh'=>'Opava',
      'Karviná'=>'Karviná','Havířov'=>'Karviná','Bohumín'=>'Karviná','Orlová'=>'Karviná','Český Těšín'=>'Karviná',
      'Frýdek-Místek'=>'Frýdek-Místek','Frýdek Místek'=>'Frýdek-Místek','Třinec'=>'Frýdek-Místek','Frenštát pod Radhoštěm'=>'Nový Jičín',
      'Frenštát p. R.'=>'Nový Jičín','Frýdlant nad Ostravicí'=>'Frýdek-Místek','Jablunkov'=>'Frýdek-Místek','Nošovice'=>'Frýdek-Místek',
      'Nový Jičín'=>'Nový Jičín','Studénka'=>'Nový Jičín','Fulnek'=>'Nový Jičín','Odry'=>'Nový Jičín','Bílovec'=>'Nový Jičín','Kopřivnice'=>'Nový Jičín','Mošnov'=>'Nový Jičín',
      'Bruntál'=>'Bruntál','Krnov'=>'Bruntál','Rýmařov'=>'Bruntál','Vrbno pod Pradědem'=>'Bruntál','Město Albrechtice'=>'Bruntál',
      'Vratimov'=>'Ostrava','Petřvald'=>'Karviná','Těrlicko'=>'Karviná','Brušperk'=>'Frýdek-Místek','Nošovice'=>'Frýdek-Místek',
      'Příbor'=>'Nový Jičín','Kravaře'=>'Opava','Velké Heraltice'=>'Opava'];
    return $map[$city] ?? 'Ostrava';
}
function readCsv(string $file): array {
    $rows=[]; if (!is_file($file)) return $rows;
    $h=fopen($file,'r'); $head=fgetcsv($h,0,';');
    while (($r=fgetcsv($h,0,';'))!==false) { if (count($r)===count($head)) $rows[]=array_combine($head,$r); }
    fclose($h); return $rows;
}
function distKm(float $a,float $b,float $c,float $d): float {
    $x=deg2rad($c-$a); $y=deg2rad($d-$b); $h=sin($x/2)**2+cos(deg2rad($a))*cos(deg2rad($c))*sin($y/2)**2;
    return 6371*2*asin(min(1,sqrt($h)));
}
// Rychlosti v km/h po silnici. Hlídkování pomalu, výjezd rychleji,
// zásahovka nejrychlejší. Počasí dojezd prodlužuje.
function unitSpeedKmh(string $type, string $status): float {
    if ($status === 'patrol') return 32;
    if ($status === 'returning') return 45;
    return ['oop'=>55,'dopravka'=>65,'poradkova'=>55,'zasahovka'=>85,
            'psovod'=>60,'kriminaliste'=>60,'zzs'=>70,'hzs'=>60][$type] ?? 55;
}
function weatherFactor(string $weather): float {
    return ['clear'=>0.9,'rain'=>1.3,'storm'=>1.5,'snow'=>1.7,'ice'=>1.9,'fog'=>1.4][$weather] ?? 1.0;
}
function travelMin(float $km, string $type, string $status='enroute', string $weather='clear'): float {
    return max(0.8, $km / unitSpeedKmh($type, $status) * 60 * weatherFactor($weather));
}

// ---------- trasy po silnicích (OSRM) ----------
// Jednotka NIKDY nejede přímkou. Když trasu získat nejde (OSRM nedostupné
// i po opakování na záložním endpointu), jednotka zůstane stát, cíl se
// uloží jako pending a tick to zkouší znovu; hráč to vidí v rádiu.
$GLOBALS['osrmBudget'] = 0;      // nových OSRM dotazů; nastavuje jen tick_all na pozadí, ne poll hráče
$GLOBALS['routeError'] = null;   // 'budget' = počkat na další tick, 'fail' = OSRM selhalo
function routeCacheKey(float $flat,float $flng,float $tlat,float $tlng): string {
    return sprintf('%.3f,%.3f>%.3f,%.3f', $flat, $flng, $tlat, $tlng);
}
// Zjednodušení geometrie (Douglas-Peucker), ať trasa v DB/state není obří.
function simplifyRoute(array $pts, float $tol): array {
    $n = count($pts); if ($n <= 2) return $pts;
    $keep = array_fill(0, $n, false); $keep[0] = $keep[$n-1] = true;
    $stack = [[0, $n-1]];
    while ($stack) {
        [$a, $b] = array_pop($stack);
        if ($b <= $a + 1) continue;
        [$ax, $ay] = $pts[$a]; [$bx, $by] = $pts[$b];
        $dx = $bx - $ax; $dy = $by - $ay; $len = hypot($dx, $dy) ?: 1e-9;
        $maxD = 0; $maxI = -1;
        for ($i = $a + 1; $i < $b; $i++) {
            $d = abs($dy * $pts[$i][0] - $dx * $pts[$i][1] + $bx * $ay - $by * $ax) / $len;
            if ($d > $maxD) { $maxD = $d; $maxI = $i; }
        }
        if ($maxI > 0 && $maxD > $tol) { $keep[$maxI] = true; $stack[] = [$a, $maxI]; $stack[] = [$maxI, $b]; }
    }
    $out = [];
    foreach ($pts as $i => $pt) if ($keep[$i]) $out[] = [round($pt[0], 6), round($pt[1], 6)];
    return $out;
}
// Vrátí ['points'=>[[lng,lat],...], 'km'=>float] nebo null (viz $GLOBALS['routeError']).
function fetchRoute(PDO $pdo, float $flat, float $flng, float $tlat, float $tlng, bool $priority=false): ?array {
    $GLOBALS['routeError'] = null;
    $key = routeCacheKey($flat, $flng, $tlat, $tlng);
    try {
        $s = $pdo->prepare('SELECT route_json,distance_km FROM pcr_route_cache WHERE cache_key=?');
        $s->execute([$key]);
        if ($row = $s->fetch()) {
            $pts = json_decode($row['route_json'], true);
            if (is_array($pts) && count($pts) >= 2) return ['points'=>$pts, 'km'=>(float)$row['distance_km']];
        }
        // Opačný směr z cache (hlídky jezdí tam a zpět) – body otočit.
        $s->execute([routeCacheKey($tlat, $tlng, $flat, $flng)]);
        if ($row = $s->fetch()) {
            $pts = json_decode($row['route_json'], true);
            if (is_array($pts) && count($pts) >= 2)
                return ['points'=>array_reverse($pts), 'km'=>(float)$row['distance_km']];
        }
    } catch (Throwable $e) { /* cache tabulka může chybět před migrací 080 */ }
    if (!$priority && $GLOBALS['osrmBudget'] <= 0) { $GLOBALS['routeError'] = 'budget'; return null; }
    $GLOBALS['osrmBudget']--;
    $coords = sprintf('%.6f,%.6f;%.6f,%.6f', $flng, $flat, $tlng, $tlat);
    $endpoints = ['https://router.project-osrm.org/route/v1/driving/',
                  'https://routing.openstreetmap.de/routed-car/route/v1/driving/'];
    foreach ($endpoints as $base) {
        for ($attempt = 0; $attempt < 1; $attempt++) {
            $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true,
                'header' => "User-Agent: DispecinkPCR-MSK/1.0 (open-source dispatch game)\r\n"]]);
            $raw = @file_get_contents($base . $coords . '?overview=full&geometries=geojson', false, $ctx);
            if ($raw === false) continue;
            $j = json_decode($raw, true);
            $r = $j['routes'][0] ?? null;
            if (($j['code'] ?? '') !== 'Ok' || !$r || empty($r['geometry']['coordinates'])) continue;
            $pts = $r['geometry']['coordinates'];
            $tol = 0.00012; // ~13 m
            $simple = simplifyRoute($pts, $tol);
            while (count($simple) > 250 && $tol < 0.01) { $tol *= 2; $simple = simplifyRoute($pts, $tol); }
            $km = max(0.05, (float)$r['distance'] / 1000);
            try {
                $pdo->prepare('INSERT IGNORE INTO pcr_route_cache(cache_key,route_json,distance_km) VALUES(?,?,?)')
                    ->execute([$key, json_encode($simple), $km]);
            } catch (Throwable $e) { /* bez cache to taky jede */ }
            return ['points'=>$simple, 'km'=>$km];
        }
    }
    $GLOBALS['routeError'] = 'fail';
    return null;
}
// Pozice na trase podle uplynulého herního času (po délce trasy, ne přímkou).
// Kumulativní délky segmentů se v rámci requestu cachují podle hashe trasy.
function routePos(array $pts, float $f, ?string $cacheKey=null): array {
    $n = count($pts);
    if ($n === 0) return [0.0, 0.0];
    if ($f <= 0) return [(float)$pts[0][1], (float)$pts[0][0]];
    if ($f >= 1) return [(float)$pts[$n-1][1], (float)$pts[$n-1][0]];
    $cum = $cacheKey !== null ? ($GLOBALS['routeCumCache'][$cacheKey] ?? null) : null;
    if ($cum === null) {
        $cum=[0.0]; $total=0.0;
        for ($i = 1; $i < $n; $i++) {
            $total += distKm((float)$pts[$i-1][1], (float)$pts[$i-1][0], (float)$pts[$i][1], (float)$pts[$i][0]);
            $cum[]=$total;
        }
        if ($cacheKey !== null) $GLOBALS['routeCumCache'][$cacheKey]=$cum;
    }
    $total=$cum[$n-1];
    if ($total <= 0) return [(float)$pts[0][1], (float)$pts[0][0]];
    $target = $f * $total;
    $lo=1; $hi=$n-1;
    while ($lo<$hi) { $mid=intdiv($lo+$hi,2); if ($cum[$mid]<$target) $lo=$mid+1; else $hi=$mid; }
    $i=$lo; $seg=$cum[$i]-$cum[$i-1];
    $g=$seg>0 ? ($target-$cum[$i-1])/$seg : 0;
    return [(float)$pts[$i-1][1] + ((float)$pts[$i][1] - (float)$pts[$i-1][1]) * $g,
            (float)$pts[$i-1][0] + ((float)$pts[$i][0] - (float)$pts[$i-1][0]) * $g];
}

// ---------- seed jednotek ----------
function seedUnits(PDO $pdo, int $shiftId, float $gm): void {
    $stations = readCsv(__DIR__.'/../data/pcr_msk_stanice.csv');
    $ins = $pdo->prepare('INSERT INTO pcr_units(shift_id,type,callsign,district,home_name,home_lat,home_lng,lat,lng,from_lat,from_lng,to_lat,to_lng,move_start,move_end,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $seedIdx = 0;
    $add = function(string $type,string $callsign,string $district,string $home,float $lat,float $lng,string $status) use ($ins,$shiftId,$gm,&$seedIdx) {
        // Hlídkování se rozjíždí postupně (rozptyl do ~4 herních minut,
        // posun podle pořadí jednotky), ať se trasy z OSRM nehledají pro
        // všechny hlídky naráz a dvě hlídky z téhož OOP nevyjely stejně.
        $seedIdx++;
        $start = $status === 'patrol' ? $gm + ($seedIdx % 8) * 0.4 + mt_rand(0, 10) / 10 : $gm;
        $ins->execute([$shiftId,$type,$callsign,$district,$home,$lat,$lng,$lat,$lng,$lat,$lng,$lat,$lng,$start,$start,$status]);
    };
    // Počty hlídek OOP podle počtu obyvatel města (sloupec hlidek v CSV,
    // tabulka v README): Ostrava 10 stanic × 2, Frýdek-Místek 4,
    // Havířov/Karviná/Opava 3-4, střední města 2, malá 1.
    foreach ($stations as $s) {
        $lat=(float)$s['lat']; $lng=(float)$s['lng']; $d=districtForCity($s['mesto']);
        $count = max(1, (int)($s['hlidek'] ?? 1));
        for ($i=1;$i<=$count;$i++) $add('oop', 'Hlídka '.$s['nazev'].' '.$i, $d, $s['nazev'], $lat, $lng, 'patrol');
    }
    $hq = ['Ostrava'=>[49.8407,18.2892],'Opava'=>[49.9335,17.8958],'Karviná'=>[49.8679,18.5317],
           'Frýdek-Místek'=>[49.6859,18.3481],'Nový Jičín'=>[49.5978,18.0062],'Bruntál'=>[49.9864,17.4659]];
    foreach ($hq as $d=>$p) {
        $add('dopravka','Dopravní inspektorát '.$d,$d,'DI '.$d,$p[0],$p[1],'idle');
        $add('poradkova','Pořádková jednotka '.$d,$d,'ÚO '.$d,$p[0],$p[1],'idle');
    }
    // Realistické sdílené síly kraje: zásahovka jen 1.
    $add('zasahovka','Zásahová jednotka KŘP MSK','Ostrava','KŘP MSK Ostrava',49.8407,18.2892,'idle');
    $add('psovod','Psovod Ostrava','Ostrava','KŘP MSK',49.8407,18.2892,'idle');
    $add('psovod','Psovod Frýdek-Místek','Frýdek-Místek','ÚO Frýdek-Místek',49.6859,18.3481,'idle');
    $add('psovod','Psovod Opava','Opava','ÚO Opava',49.9335,17.8958,'idle');
    $add('kriminaliste','Kriminalisté Ostrava','Ostrava','SKPV Ostrava',49.8407,18.2892,'idle');
    $add('kriminaliste','Kriminalisté Karviná','Karviná','SKPV Karviná',49.8679,18.5317,'idle');
    $add('kriminaliste','Kriminalisté Frýdek-Místek','Frýdek-Místek','SKPV Frýdek-Místek',49.6859,18.3481,'idle');
    $add('kriminaliste','Kriminalisté Nový Jičín','Nový Jičín','SKPV Nový Jičín',49.5978,18.0062,'idle');
}
// ---------- generátor událostí ----------
// Katalog případů: [typ, váha, priorita, minuty na místě, specialista,
// podpora, body, titulek CZ, popis CZ, titulek EN, popis EN, volby].
// Volby: night/day/evening/weekend/weekday/summer/winter/storm = násobič
// váhy, summer_only, plate/person = lustrace, check = možné výsledky,
// detained = zadržení + automatická eskorta, search = pátrání,
// cities = jen tato města, media = šance na média %, ecall/panic = data.
function incidentCatalog(): array { return [
['traffic',16,2,35,'dopravka',null,140,'Dopravní nehoda','Volající hlásí dopravní nehodu, provoz je omezený.','Traffic accident','Caller reports a traffic accident, traffic is restricted.',['plate'=>1,'check'=>['clean','clean','fine','driving_ban']]],
['hitrun',8,2,30,'dopravka',null,220,'Nehoda s ujetím','Svědek viděl vozidlo, které po nehodě ujelo.','Hit-and-run accident','A witness saw a vehicle flee after the accident.',['plate'=>1,'check'=>['stolen','wanted_person','driving_ban','clean','clean'],'search'=>1,'detained'=>1]],
['burglary',12,2,40,'kriminaliste',null,200,'Vloupání','Majitel našel vypáčené dveře, pachatel mohl být ještě uvnitř.','Burglary','Owner found a forced door, the offender may still be inside.',['night'=>2,'detained'=>1]],
['noise',8,4,15,null,null,70,'Rušení nočního klidu','Sousedé si stěžují na hlasitou hudbu a křik.','Noise disturbance','Neighbours complain about loud music and shouting.',['night'=>3]],
['fight',11,2,25,null,'ZZS',150,'Rvačka','Skupina osob se pere před podnikem.','Fight','A group of people is fighting outside a venue.',['night'=>2,'detained'=>1,'person'=>1,'check'=>['wanted_person','clean','clean']]],
['wanted',8,2,25,null,null,180,'Hledaná osoba','Občan poznal hledanou osobu.','Wanted person','A citizen recognised a wanted person.',['plate'=>1,'person'=>1,'check'=>['wanted_person','wanted_person','clean'],'search'=>1,'detained'=>1]],
['violence',9,1,40,'kriminaliste','ZZS',240,'Násilí / napadení','Nahlášeno napadení, zraněná osoba na místě.','Violence / assault','Assault reported, injured person on scene.',['person'=>1,'check'=>['wanted_person','clean','clean'],'detained'=>1]],
['car_theft',9,3,30,'kriminaliste',null,180,'Krádež vozidla','Majitel nenašel své vozidlo na parkovišti.','Vehicle theft','Owner cannot find their vehicle in the car park.',['plate'=>1,'check'=>['stolen'],'search'=>1,'detained'=>1]],
['drunk',7,4,15,null,'ZZS',70,'Opilá osoba','Osoba leží na chodníku a nereaguje na oslovení.','Intoxicated person','A person is lying on the pavement, not responding.',['night'=>3]],
['armed',1.2,1,50,'zasahovka','ZZS',400,'Ozbrojený pachatel','Hlášen muž se zbraní, lidé utíkají z místa.','Armed offender','Man with a weapon reported, people fleeing.',['detained'=>1,'media'=>50]],
['missing',5,2,45,'psovod',null,220,'Pátrání po osobě','Rodina pohřešuje blízkou osobu, naposledy viděna v okolí.','Missing person','Family is missing a loved one, last seen nearby.',['person'=>1,'check'=>['clean','clean'],'search'=>1]],
['fire_support',3,2,40,null,'HZS',160,'Požár / technická událost','Hlášen kouř a plameny, policie má zajistit okolí.','Fire / technical incident','Smoke and flames reported, police to secure the area.',[]],
['drugs',2.2,2,55,'kriminaliste',null,380,'Drogová akce','Kriminalisté mají tip na varnu, pěstírnu nebo dealera. Žádají zásahovku a pořádkovou na zajištění okolí.','Drug operation','Detectives have a tip on a drug lab, grow house or dealer. They request SWAT and public-order units to secure the area.',['detained'=>1,'person'=>1,'check'=>['wanted_person','clean'],'media'=>30]],
['ecall',4,2,35,'dopravka','ZZS',220,'eCall z vozidla','Automatické tísňové volání z vozidla po nárazu. Data z auta jsou v detailu události.','Vehicle eCall','Automatic emergency call from a vehicle after a crash. Car data is in the incident detail.',['plate'=>1,'check'=>['clean','clean','fine','driving_ban'],'ecall'=>1]],
['panic_button',4,2,25,null,null,180,'Tísňové tlačítko v mobilu','Volající stiskl tísňové tlačítko v mobilu, přesná poloha je na mapě. Hovor je krátký a nejasný.','Mobile panic button','Caller pressed the panic button in their phone, exact location is on the map. The call is short and unclear.',['person'=>1,'check'=>['clean','clean','wanted_person'],'panic'=>1]],
['lost_wallet',4,4,15,null,null,90,'Nalezená peněženka a doklady','Hlídka / občan našel ztracenou peněženku s doklady. Lustruj majitele a zajisti předání.','Lost wallet and documents','A patrol / citizen found a lost wallet with documents. Check the owner and arrange handover.',['person'=>1,'check'=>['clean','clean','clean','wanted_person'],'day'=>1]],
['ammunition',1.2,2,45,null,'HZS',300,'Nález munice / podezřelé zavazadlo','Nalezena munice nebo podezřelé zavazadlo, okolí je třeba uzavřít a přivolat pyrotechnika.','Ammunition / suspicious luggage','Ammunition or suspicious luggage found, cordon the area and call the bomb squad.',[]],
['barricade',0.8,1,60,'zasahovka','ZZS',450,'Barikáda a vyjednavač','Osoba se zabarikádovala a vyhrožuje, na místě je potřeba vyjednavač a zásahovka.','Barricade and negotiator','A person has barricaded themselves and is threatening, negotiator and SWAT needed.',['detained'=>1,'person'=>1,'check'=>['wanted_person','clean'],'media'=>60]],
['missing_child',1.5,1,60,'psovod',null,400,'Pohřešované dítě','Pohřešuje se dítě, rozjíždí se velká pátrací akce s psovody.','Missing child','A child is missing, a large search with dog handlers is starting.',['person'=>1,'check'=>['clean'],'search'=>1,'media'=>40]],
['car_theft_parking',5,3,30,'kriminaliste',null,190,'Krádež auta z parkoviště','Z parkoviště zmizelo auto, majitel hlásí SPZ, vyhlásit pátrání.','Car stolen from car park','A car vanished from a car park, owner reports the plate, declare a search.',['plate'=>1,'check'=>['stolen'],'search'=>1,'detained'=>1]],
['fan_fight',2,2,40,'poradkova','ZZS',260,'Rvačka fanoušků po zápase','Fanoušci se po zápase perou u stadionu a na cestě k nádraží.','Fan fight after a match','Fans are fighting after the match near the stadium and station.',['weekend'=>4,'evening'=>2,'detained'=>1,'media'=>40]],
['cottage_burglary',5,3,35,'kriminaliste',null,180,'Vloupání do chaty a garáže','Vypáčená chata / garáž, majitel zjistil škodu při příjezdu.','Cottage / garage burglary','Forced cottage / garage, owner discovered the damage on arrival.',['detained'=>1]],
['graffiti',4,4,15,null,null,90,'Sprejer při činu','Svědci vidí sprejera malovat na zeď, pachatel je ještě na místě.','Graffiti artist caught in the act','Witnesses see a graffiti artist spraying a wall, still on scene.',['night'=>2,'detained'=>1,'person'=>1,'check'=>['clean','wanted_person']]],
['drunk_driver',4,2,25,'dopravka',null,240,'Opilý řidič kličkuje po silnici','Svědek hlásí auto kličkující po silnici, řidič je zřejmě opilý.','Drunk driver weaving on the road','Witness reports a car weaving on the road, driver apparently drunk.',['plate'=>1,'check'=>['drunk_driver','drunk_driver','driving_ban','clean'],'search'=>1,'detained'=>1,'night'=>2,'weekend'=>2]],
['animal_hit',5,3,20,'dopravka',null,110,'Sražená zvěř','Na silnici leží sražená zvěř, provoz je omezený.','Animal hit on the road','A hit animal lies on the road, traffic is restricted.',['plate'=>1,'check'=>['clean','clean','fine']]],
['fallen_tree',3,3,30,null,'HZS',130,'Spadlý strom / zaplavená silnice','Spadlý strom nebo voda na silnici blokuje provoz, potřeba HZS.','Fallen tree / flooded road','A fallen tree or water blocks the road, fire brigade needed.',['storm'=>4]],
['domestic_children',4,1,45,'kriminaliste','ZZS',320,'Domácí násilí s dětmi v bytě','Z bytu je slyšet křik a pláč dětí, sousedé volají policii.','Domestic violence with children at home','Shouting and children crying from a flat, neighbours call the police.',['night'=>2,'detained'=>1,'person'=>1,'check'=>['wanted_person','clean']]],
['shop_theft',7,3,20,null,null,120,'Krádež v obchodě','Ostraha obchodu drží pachatele krádeže a čeká na hlídku.','Shoplifting','Store security is holding a shoplifter and waiting for a patrol.',['day'=>2,'detained'=>1,'person'=>1,'check'=>['wanted_person','clean','clean']]],
['robbery',1.5,1,50,'kriminaliste','ZZS',420,'Přepadení benzínky / herny','Přepadená benzínka nebo herna, pachatel utekl, obsluha je v šoku.','Petrol station / arcade robbery','Petrol station or arcade robbed, offender fled, staff in shock.',['night'=>2,'detained'=>1,'search'=>1,'plate'=>1,'check'=>['stolen','wanted_person','clean'],'media'=>50]],
['escape_facility',2,2,45,'psovod',null,260,'Útěk z léčebny / dětského domova','Z léčebny nebo dětského domova utekla osoba, pátrání v okolí.','Escape from treatment facility / children home','A person escaped from a facility, search in the area.',['person'=>1,'check'=>['clean','wanted_person'],'search'=>1]],
['bridge_suicide',1,1,55,'zasahovka','HZS',420,'Osoba na mostě','Osoba stojí na mostě a vyhrožuje skokem, potřeba vyjednavač a hasiči.','Person on a bridge','A person stands on a bridge threatening to jump, negotiator and firefighters needed.',['person'=>1,'check'=>['clean'],'media'=>40]],
['gas_leak',1.5,1,45,null,'HZS',340,'Únik plynu a evakuace domu','V domě je cítit plyn, probíhá evakuace, policie uzavírá okolí.','Gas leak and house evacuation','Gas smell in a house, evacuation under way, police cordon the area.',['media'=>40]],
['street_racing',2.5,2,30,'dopravka',null,240,'Nelegální závody aut','V noci se na okraji města závodí auta, svědci hlásí SPZ.','Illegal street racing','Cars are racing at night on the edge of town, witnesses report plates.',['night'=>4,'weekend'=>3,'plate'=>1,'check'=>['driving_ban','fine','clean'],'detained'=>1]],
['poaching',2,3,35,null,null,150,'Pytláctví a krádež dřeva','V lese jsou pytláci / zloději dřeva s vozidlem.','Poaching and timber theft','Poachers / timber thieves with a vehicle in the forest.',['plate'=>1,'check'=>['clean','fine','stolen'],'detained'=>1]],
['senior_scam',3,3,25,'kriminaliste',null,200,'Podvodný telefonát seniorovi','Seniorovi volá falešný bankéř / policista, hlídka jede zkontrolovat situaci.','Scam call to a senior','A fake banker / policeman is calling a senior, patrol goes to check.',['day'=>2,'person'=>1,'check'=>['clean']]],
['lost_tourist',2,2,55,'psovod','HZS',300,'Ztracený turista v horách','Turista se ztratil v Beskydech / Jeseníkách, pátrání s psovody a hasiči.','Lost tourist in the mountains','A tourist is lost in the Beskydy / Jeseníky mountains, search with dogs and firefighters.',['person'=>1,'check'=>['clean'],'search'=>1,'cities'=>['Frenštát pod Radhoštěm','Frýdlant nad Ostravicí','Jablunkov','Rýmařov','Vrbno pod Pradědem','Bruntál']]],
['copper_theft',3,3,35,'kriminaliste',null,190,'Krádež měděných kabelů a kolejnic','Zloději kradou měděné kabely / kolejnice, na místě je vozidlo.','Copper cable and rail theft','Thieves are stealing copper cables / rails, a vehicle is on scene.',['night'=>2,'plate'=>1,'check'=>['stolen','clean','fine'],'detained'=>1]],
['illegal_dump',3,4,20,null,'HZS',100,'Nelegální skládka a pálení odpadu','Někdo vysypal odpad a pálí ho, kouř obtěžuje okolí.','Illegal dumping and waste burning','Someone dumped waste and is burning it, smoke bothering the area.',[]],
['pub_fight',5,2,25,null,'ZZS',170,'Rvačka v hospodě / na diskotéce','V hospodě / na diskotéce se strhla rvačka, létají židle.','Fight in a pub / disco','A fight broke out in a pub / disco, chairs are flying.',['night'=>4,'weekend'=>3,'detained'=>1,'person'=>1,'check'=>['wanted_person','clean']]],
['dog_attack',3,2,25,null,'ZZS',190,'Agresivní pes a pokousání','Volně pobíhající agresivní pes pokousal člověka.','Aggressive dog bite','A loose aggressive dog bit a person.',['person'=>1,'check'=>['clean','fine']]],
['child_in_car',1.5,1,20,null,'HZS',360,'Dítě zamčené v autě na slunci','Dítě je zamčené v rozpáleném autě, každá minuta rozhoduje.','Child locked in a car in the sun','A child is locked in a hot car, every minute counts.',['summer_only'=>1,'day'=>3,'plate'=>1,'check'=>['clean','fine'],'media'=>30]],
['alzheimer_senior',2.5,2,50,'psovod',null,300,'Senior s Alzheimerem odešel z domu','Senior s Alzheimerem odešel z domu a neví, kde je. Pátrání v okolí.','Senior with Alzheimer left home','A senior with Alzheimer left home and does not know where they are. Search nearby.',['person'=>1,'check'=>['clean'],'search'=>1]],
['fake_banknote',2.5,3,25,'kriminaliste',null,180,'Falešná bankovka v obchodě','V obchodě zaplatili falešnou bankovkou, pokladní zadržela osobu.','Fake banknote in a shop','A fake banknote was used in a shop, cashier detained the person.',['day'=>2,'detained'=>1,'person'=>1,'check'=>['wanted_person','clean']]],
['bike_theft',5,3,20,null,null,120,'Krádež jízdních kol a elektrokoloběžek','Zloděj krade kola / elektrokoloběžky u nádraží a obchodů.','Bicycle and e-scooter theft','A thief is stealing bikes / e-scooters near the station and shops.',['detained'=>1,'person'=>1,'check'=>['wanted_person','clean','clean']]],
['cemetery_vandalism',2,3,30,'kriminaliste',null,170,'Vandalismus na hřbitově a pomnících','Na hřbitově jsou poničené hroby a pomníky.','Cemetery and memorial vandalism','Graves and memorials damaged at the cemetery.',['night'=>2,'detained'=>1]],
['drunk_cyclist',4,3,15,'dopravka',null,110,'Opilý cyklista / koloběžkář','Opilý cyklista / koloběžkář kličkuje po silnici a ohrožuje provoz.','Drunk cyclist / scooter rider','A drunk cyclist / scooter rider weaves on the road endangering traffic.',['night'=>2,'weekend'=>2,'person'=>1,'check'=>['drunk_driver','fine','clean'],'detained'=>1]],
['tram_train_crash',0.8,1,55,'dopravka','HZS',450,'Nehoda s tramvají / vlakem na přejezdu','Srážka auta s tramvají nebo vlakem na přejezdu, provoz stojí.','Tram / train level-crossing crash','Car collided with a tram or train at a crossing, traffic stopped.',['plate'=>1,'check'=>['clean','fine','driving_ban'],'media'=>70,'cities'=>['Ostrava','Opava','Karviná','Havířov','Frýdek-Místek','Nový Jičín','Bohumín','Český Těšín']]],
['diesel_spill',1.2,2,45,'dopravka','HZS',320,'Únik nafty z cisterny','Z cisterny uniká nafta na silnici, hrozí ekologická škoda a smyk.','Diesel spill from a tanker','Diesel is leaking from a tanker onto the road, environmental and skid risk.',['plate'=>1,'check'=>['clean','fine'],'media'=>40]],
['car_fire',2.5,2,35,null,'HZS',240,'Požár auta a garáže','Hoří auto / garáž, policie uzavírá okolí pro hasiče.','Car and garage fire','A car / garage is on fire, police cordon the area for firefighters.',['plate'=>1,'check'=>['stolen','clean','clean']]],
['school_burglary',2.5,2,40,'kriminaliste',null,240,'Vloupání do školy a úřadu','Vloupání do školy / úřadu, alarm hlásí pohyb uvnitř.','School / office burglary','Break-in at a school / office, alarm reports movement inside.',['night'=>2,'detained'=>1]],
['online_threats',3,2,35,'kriminaliste',null,220,'Vydírání a vyhrožování přes internet','Oběť hlásí vydírání a vyhrožování přes internet, pachatel je známý z okolí.','Online extortion and threats','Victim reports online extortion and threats, offender known locally.',['person'=>1,'check'=>['wanted_person','clean'],'detained'=>1]],
['fireworks',2.5,4,15,null,null,90,'Nelegální ohňostroj a petardy','Mimo Silvestra někdo odpaluje petardy a ohňostroj, sousedé si stěžují.','Illegal fireworks and firecrackers','Someone is setting off firecrackers and fireworks outside New Year, neighbours complain.',['night'=>3,'detained'=>1]],
['bus_stop_vandalism',3,4,15,null,null,80,'Vandalismus na zastávce','Skupina ničí zastávku MHD a odpadkové koše.','Bus stop vandalism','A group is destroying a bus stop and bins.',['night'=>2,'detained'=>1]],
['catalyst_theft',3,3,25,'kriminaliste',null,170,'Krádež katalyzátoru','Zloději řežou katalyzátory z aut na sídlišti.','Catalytic converter theft','Thieves are cutting catalytic converters from cars in a housing estate.',['night'=>2,'plate'=>1,'check'=>['stolen','clean'],'detained'=>1]],
['car_breakin',5,3,25,'kriminaliste',null,150,'Vloupání do auta','Vykradené auto s rozbitým oknem na parkovišti.','Car break-in','A car with a smashed window was looted in a car park.',['plate'=>1,'check'=>['clean','clean','fine']]],
['stalking',2.5,2,35,'kriminaliste',null,230,'Stalking a pronásledování','Oběť hlásí pronásledování bývalým partnerem, pachatel čeká před domem.','Stalking','Victim reports stalking by an ex-partner waiting outside the house.',['person'=>1,'check'=>['wanted_person','clean'],'detained'=>1]],
['mhd_harassment',3,3,20,null,null,130,'Obtěžování v MHD','Agresivní cestující obtěžuje lidi v tramvaji / autobuse.','Harassment on public transport','An aggressive passenger is harassing people on a tram / bus.',['detained'=>1,'person'=>1,'check'=>['wanted_person','clean']]],
['illegal_fishing',1.5,4,20,null,null,90,'Nelegální rybolov','Pytláci loví ryby bez povolenky u přehrady.','Illegal fishing','Poachers are fishing without a permit at the reservoir.',['detained'=>1]],
['animal_cruelty',2,3,30,null,null,170,'Týrání zvířat','Sousedé hlásí týrání psa na zahradě.','Animal cruelty','Neighbours report a dog being abused in a garden.',['person'=>1,'check'=>['clean','fine'],'detained'=>1]],
['horse_road',1.5,3,25,'dopravka',null,140,'Kůň / hospodářská zvířata na silnici','Na silnici pobíhá kůň / hospodářská zvířata, hrozí nehoda.','Horse / farm animals on the road','A horse / farm animals are running on the road, accident risk.',[]],
['wasp_nest',1.5,3,25,null,'HZS',120,'Roj včel / sršní hnízdo u školy','U školy je sršní hnízdo / roj včel, děti jsou v ohrožení.','Bee swarm / wasp nest at a school','A wasp nest / bee swarm at a school, children at risk.',['summer'=>3,'day'=>2]],
['water_pipe',2,3,35,null,'HZS',160,'Prasklé vodovodní potrubí','Prasklé potrubí zaplavuje sklep a silnici.','Burst water pipe','A burst pipe is flooding a basement and the road.',[]],
['traffic_lights_out',2.5,3,30,'dopravka',null,150,'Výpadek semaforů na křižovatce','Na rušné křižovatce nefungují semafory, dopravka řídí provoz.','Traffic lights out at a junction','Traffic lights are out at a busy junction, traffic police directing traffic.',['day'=>2]],
['truck_blocking',2.5,2,40,'dopravka','HZS',230,'Kamion blokuje silnici','Převrácený / zaseknutý kamion blokuje silnici.','Truck blocking the road','An overturned / stuck truck blocks the road.',['plate'=>1,'check'=>['clean','fine','driving_ban']]],
['cyclist_crash',4,2,30,'dopravka','ZZS',200,'Nehoda cyklisty','Sražený / spadlý cyklista, zranění na místě.','Cyclist accident','A cyclist was hit / fell, injuries on scene.',['plate'=>1,'check'=>['clean','fine']]],
['pedestrian_hit',2,1,40,'dopravka','ZZS',340,'Sražený chodec na přechodu','Auto srazilo chodce na přechodu, vážné zranění.','Pedestrian hit on a crossing','A car hit a pedestrian on a crossing, serious injury.',['plate'=>1,'check'=>['clean','driving_ban','fine'],'media'=>40]],
['container_fire',3,3,25,null,'HZS',130,'Požár popelnice / kontejneru','Hoří kontejner, oheň se šíří k zaparkovaným autům.','Dumpster fire','A dumpster is on fire, flames spreading to parked cars.',['night'=>2]],
['forest_fire',1.2,2,50,null,'HZS',320,'Požár lesa / pole','Hoří les / pole, policie uzavírá cesty a evakuuje okolí.','Forest / field fire','Forest / field on fire, police close roads and evacuate the area.',['summer'=>3,'media'=>50]],
['drowning',1,1,45,null,'HZS',380,'Osoba ve vodě / tonutí','Osoba se topí v řece / přehradě, záchrana v běhu.','Person in water / drowning','A person is drowning in a river / reservoir, rescue under way.',['summer'=>3,'media'=>40]],
['fall_height',1.5,2,40,null,'ZZS',280,'Pád z výšky / lešení','Dělník spadl z lešení / osoba spadla z výšky.','Fall from height / scaffolding','A worker fell from scaffolding / a person fell from height.',['day'=>2]],
['work_accident',2,2,40,'kriminaliste','ZZS',260,'Pracovní úraz','Vážný pracovní úraz ve firmě, kriminalisté zjišťují příčinu.','Workplace accident','Serious workplace accident, detectives investigating the cause.',['weekday'=>2,'day'=>2]],
['drug_intoxication',3,2,25,null,'ZZS',190,'Intoxikace drogami / předávkování','Mladistvý / osoba v bezvědomí po drogách, potřeba ZZS a hlídka.','Drug intoxication / overdose','A young person / person unconscious after drugs, ambulance and patrol needed.',['night'=>2,'weekend'=>2,'person'=>1,'check'=>['clean','wanted_person']]],
['hospital_aggression',2,2,30,null,'ZZS',210,'Agresivní pacient v nemocnici','Agresivní pacient napadá personál nemocnice.','Aggressive patient in hospital','An aggressive patient is attacking hospital staff.',['detained'=>1,'person'=>1,'check'=>['wanted_person','clean']]],
['illegal_campfire',2,3,25,null,'HZS',130,'Nelegální oheň v lese','V lese někdo rozdělal oheň a táboří mimo vyhrazené místo.','Illegal campfire in the forest','Someone lit a fire and is camping in the forest outside allowed areas.',['summer'=>2,'detained'=>1]],
['syringe_playground',2,4,15,null,null,90,'Odhozená stříkačka na hřišti','Na dětském hřišti leží použitá injekční stříkačka.','Discarded syringe at a playground','A used syringe lies at a children playground.',['day'=>2]],
['lost_child_mall',2.5,2,30,null,null,220,'Ztracené dítě v obchodním centru','V obchodním centru se ztratilo dítě, ostraha a hlídky prohledávají okolí.','Lost child in a shopping centre','A child is lost in a shopping centre, security and patrols searching.',['day'=>2,'weekend'=>2,'person'=>1,'check'=>['clean']]],
['senior_fall_home',3,2,30,null,'HZS',210,'Senior spadl doma','Senior spadl doma a volá o pomoc, dveře jsou zamčené.','Senior fell at home','A senior fell at home calling for help, door is locked.',['person'=>1,'check'=>['clean']]],
['fuel_theft',2.5,3,30,'kriminaliste',null,180,'Krádež paliva z nádrže kamionu','Zloději čerpají palivo z nádrže kamionu na odpočívadle.','Fuel theft from a truck tank','Thieves are siphoning fuel from a truck tank at a rest area.',['night'=>3,'plate'=>1,'check'=>['stolen','clean'],'detained'=>1]],
['atm_breakin',1.2,2,45,'kriminaliste',null,340,'Vloupání do bankomatu','Pachatelé se dobývají do bankomatu, alarm spuštěn.','ATM break-in','Offenders are breaking into an ATM, alarm triggered.',['night'=>3,'detained'=>1,'media'=>40]],
['railway_signal',1.2,2,40,'kriminaliste',null,280,'Poškození železniční signalizace','Poškozená signalizace na trati, vlaky stojí, pachatelé utekli.','Railway signalling damage','Damaged signalling on the line, trains stopped, offenders fled.',['detained'=>1]],
['person_on_tracks',1.5,1,40,'dopravka','HZS',340,'Osoba na kolejích','Osoba se pohybuje na kolejích, provoz vlaků zastaven.','Person on the tracks','A person is on the tracks, train traffic stopped.',['person'=>1,'check'=>['clean','wanted_person'],'media'=>30]],
['blocking_car',4,4,15,'dopravka',null,80,'Auto blokuje vjezd','Opuštěné auto blokuje vjezd / chodník, majitel není k zastižení.','Car blocking a driveway','An abandoned car blocks a driveway / pavement, owner unreachable.',['plate'=>1,'check'=>['clean','clean','fine','stolen']]],
['marketplace_scam',2.5,3,25,'kriminaliste',null,160,'Podvod při prodeji přes bazar','Podvodný prodej přes internetový bazar, oběť čeká na hlídku.','Online marketplace scam','Fraudulent sale via an online marketplace, victim waiting for a patrol.',['day'=>2,'person'=>1,'check'=>['wanted_person','clean']]],
['mass',1,2,60,'poradkova',null,260,'Hromadná akce','Fotbal / koncert / demonstrace, dav se přesouvá a hrozí potyčky. Pošli pořádkovou jednotku předem.','Mass event','Football / concert / demonstration, crowd moving and clashes possible. Send the public-order unit in advance.',['media'=>70]],
];}
function incidentTypes(string $season,string $weather,int $hour,int $dow=5): array {
    $night=$hour>=22||$hour<6; $evening=$hour>=17&&$hour<22; $day=$hour>=6&&$hour<17;
    $weekend=$dow>=6; $out=[];
    foreach (incidentCatalog() as $row) {
        [$type,$w,$prio,$dur,$spec,$support,$points]=$row; $o=$row[11]??[];
        if (!empty($o['summer_only']) && !($season==='summer' && $day)) continue;
        if ($night && isset($o['night'])) $w*=$o['night'];
        if (!$night && isset($o['night']) && $o['night']>=3) $w*=0.35;
        if ($day && isset($o['day'])) $w*=$o['day'];
        if ($evening && isset($o['evening'])) $w*=$o['evening'];
        if ($weekend && isset($o['weekend'])) $w*=$o['weekend'];
        if (!$weekend && isset($o['weekday'])) $w*=$o['weekday'];
        if ($season==='summer' && isset($o['summer'])) $w*=$o['summer'];
        if ($season==='winter' && isset($o['winter'])) $w*=$o['winter'];
        if ($weather==='storm' && isset($o['storm'])) $w*=$o['storm'];
        if ($type==='traffic') {
            if ($season==='winter') $w=26;
            if ($weather==='ice') $w+=36; elseif ($weather==='snow') $w+=30;
            elseif ($weather==='storm') $w+=18; elseif ($weather==='rain') $w+=14;
            elseif ($weather==='fog') $w+=10; elseif ($weather==='clear') $w=max(6,$w-4);
        }
        if ($type==='fire_support' && $weather==='storm') $w=8;
        if ($w>0) $out[]=[$type,$w,$prio,$dur,$spec,$support,$points,$row];
    }
    return $out;
}
function pickWeighted(array $t): array { $sum=array_sum(array_column($t,1));
    $r=mt_rand(0,mt_getrandmax()-1)/mt_getrandmax()*$sum;
    foreach($t as $row){ $r-=$row[1]; if($r<=0) return $row; } return $t[0]; }
function randPlate(): string { return mt_rand(1,9).chr(65+mt_rand(0,25)).chr(65+mt_rand(0,25)).' '.mt_rand(1000,9999); }
function randPerson(): string {
    $first=['Jan','Petr','Karel','Martin','Tomáš','Lucie','Pavel','Michal','David','Anna','Eva','Jana','Ondřej','Filip','Václav','Marek'];
    $last=['Novák','Svoboda','Dvořák','Procházka','Kučera','Malá','Horák','Pokorný','Král','Beneš','Fiala','Sedláček','Urban','Konečný','Slavík','Polák'];
    return $first[mt_rand(0,count($first)-1)].' '.$last[mt_rand(0,count($last)-1)];
}
function spawnCities(): array { return [
  ['Ostrava',49.8209,18.2625,34],['Opava',49.9387,17.9026,10],['Karviná',49.8546,18.5419,11],
  ['Havířov',49.7798,18.4369,11],['Frýdek-Místek',49.6839,18.3500,11],['Nový Jičín',49.5943,18.0104,8],
  ['Bruntál',49.9881,17.4647,6],['Krnov',50.0896,17.7034,5],['Třinec',49.6776,18.6708,7],
  ['Frenštát pod Radhoštěm',49.5485,18.2110,5],['Kopřivnice',49.5990,18.1450,6],
  ['Bohumín',49.9040,18.3575,6],['Orlová',49.8490,18.4310,6],['Český Těšín',49.7461,18.6261,5],
  ['Frýdlant nad Ostravicí',49.5918,18.3589,4],['Jablunkov',49.5763,18.7638,3],
  ['Hlučín',49.8953,18.1920,4],['Studénka',49.7217,18.0731,3],['Bílovec',49.7556,18.0156,3],
  ['Rýmařov',49.9311,17.2714,3],['Vrbno pod Pradědem',50.1192,17.3833,2],
  ['Příbor',49.6400,18.1447,3],['Brušperk',49.7028,18.2236,2],['Kravaře',49.9300,18.0083,3]];
}
function spawnIncident(PDO $pdo, array $shift, bool $force=false, ?string $forceType=null): ?int {
    $gm=(float)$shift['game_min']; $hour=((int)floor($gm/60))%24; $dow=shiftDow($shift,$gm);
    $cities=spawnCities();
    $hq=$pdo->prepare('SELECT district FROM pcr_shift_players WHERE shift_id=? AND is_npc=0');
    $hq->execute([$shift['id']]); $humanDistricts=$hq->fetchAll(PDO::FETCH_COLUMN);
    foreach($cities as &$c) if (in_array(districtForCity($c[0]),$humanDistricts,true)) $c[3]*=1.8;
    unset($c);
    $fake = !$forceType && mt_rand(1,100)===1;
    $types=incidentTypes($shift['season'],$shift['weather'],$hour,$dow);
    $seasonal = !$forceType && mt_rand(1,100)===1;
    if ($forceType) {
        $found=array_values(array_filter($types,fn($r)=>$r[0]===$forceType));
        if (!$found) { // vynucený typ mimo podmínky (test): vezmi z katalogu
            foreach (incidentCatalog() as $row) if ($row[0]===$forceType)
                $found=[[$row[0],1,$row[2],$row[3],$row[4],$row[5],$row[6],$row]];
        }
        if (!$found) return null;
        $row=$found[0];
    } elseif ($seasonal) {
        $st=['winter'=>$hour>=22||$hour<2?['Silvestrovské oslavy','Oslavy, pyrotechnika a davy lidí v ulicích. Pošli pořádkovou jednotku předem.','New Year celebrations','Celebrations, fireworks and crowds in the streets. Send the public-order unit in advance.']
                :['Vánoční trhy','Vánoční trhy plné lidí, hrozí krádeže a potyčky. Pošli pořádkovou jednotku předem.','Christmas markets','Christmas markets full of people, thefts and clashes possible. Send the public-order unit in advance.'],
            'summer'=>['Letní festival','Letní festival, davy lidí a doprava v okolí. Pošli pořádkovou jednotku předem.','Summer festival','Summer festival, crowds and traffic nearby. Send the public-order unit in advance.'],
            'spring'=>['Velikonoční jarmark','Velikonoční jarmark, zvýšený pohyb lidí a vozidel. Pošli pořádkovou jednotku předem.','Easter fair','Easter fair, increased movement of people and vehicles. Send the public-order unit in advance.'],
            'autumn'=>['Dušičky – zvýšený provoz u hřbitova','Dušičky, kolony u hřbitova a nervózní řidiči. Pošli pořádkovou jednotku předem.','All Souls – traffic at the cemetery','All Souls, queues at the cemetery and nervous drivers. Send the public-order unit in advance.']];
        $t=$st[$shift['season']]??$st['autumn'];
        $meta=['seasonal',1,2,60,'poradkova',null,300,$t[0],$t[1],$t[2],$t[3],['media'=>70]];
        $row=['seasonal',1,2,60,'poradkova',null,300,$meta];
    } elseif (mt_rand(1,200)===1) {
        $row=array_values(array_filter($types,fn($r)=>$r[0]==='mass'))[0];
    } else {
        $row=pickWeighted(array_values(array_filter($types,fn($r)=>$r[0]!=='mass')));
    }
    [$type,$w,$prio,$dur,$spec,$support,$points,$meta]=$row;
    $title=$meta[7]; $desc=$meta[8]; $titleEn=$meta[9]; $descEn=$meta[10]; $o=$meta[11]??[];
    // Město: některé případy jen ve vybraných městech (tramvaj, hory…).
    $pool=$cities;
    if (!empty($o['cities'])) {
        $pool=array_values(array_filter($cities,fn($c)=>in_array($c[0],$o['cities'],true)));
        if (!$pool) $pool=$cities;
    }
    $sum=array_sum(array_column($pool,3)); $r=mt_rand(1,(int)round($sum*10))/10; $city=$pool[0];
    foreach($pool as $c){$r-=$c[3]; if($r<=0){$city=$c;break;}}
    $lat=$city[1]+mt_rand(-300,300)/10000; $lng=$city[2]+mt_rand(-450,450)/10000;
    $district=districtForCity($city[0]);
    if ($fake) { $type='fake'; $title='Podezřelý hovor'; $desc='Volající mluví zmateně, směje se a nedokáže říct přesné místo. Možný prank call.';
        $titleEn='Suspicious call'; $descEn='Caller speaks confusedly, laughs and cannot give an exact place. Possible prank call.';
        $prio=4; $spec=null; $support=null; $points=50; $o=[]; }
    $plate=null;$person=null;$check=null;$witness=null;$color=null;$model=null;$outcome=null;$detail=null;
    if (!empty($o['plate'])) $plate=randPlate();
    if (!empty($o['person'])) $person=randPerson();
    if (!empty($o['check'])) { $opts=$o['check']; $check=$opts[mt_rand(0,count($opts)-1)]; }
    if ($type==='hitrun') {
        $color=['modré','červené','černé','stříbrné','bílé'][mt_rand(0,4)];
        $model=['Škoda Octavia','VW Golf','Hyundai i30','Kia Ceed','Toyota Corolla'][mt_rand(0,4)];
        $witness="Svědek: {$color} {$model}, SPZ {$plate}, ujelo směrem z místa. Na obrázku je vozidlo svědka.";
    }
    if ($type==='drugs') {
        $variant=['varna','pestirna','dealer'][mt_rand(0,2)];
        $outcome=['fail','normal','normal','big'][mt_rand(0,3)];
        $desc='Kriminalisté mají tip: '.['varna'=>'varna pervitinu v domě','pestirna'=>'pěstírna marihuany ve skladu','dealer'=>'dealer prodává u nádraží a v parku'][$variant]
            .'. Žádají zásahovku a pořádkovou na zajištění okolí, sami povedou zásah.';
        $descEn='Detectives have a tip: '.['varna'=>'meth lab in a house','pestirna'=>'marijuana grow house in a warehouse','dealer'=>'dealer selling near the station and in the park'][$variant]
            .'. They request SWAT and public-order units to secure the area.';
        $detail=json_encode(['kind'=>'drugs','variant'=>$variant],JSON_UNESCAPED_UNICODE);
    }
    if (!empty($o['ecall'])) {
        $color=['modré','červené','černé','stříbrné','bílé'][mt_rand(0,4)];
        $model=['Škoda Octavia','Škoda Fabia','VW Golf','Hyundai i30','Kia Ceed','Toyota Corolla','Dacia Duster'][mt_rand(0,6)];
        $severity=['lehký','střední','těžký'][mt_rand(0,2)];
        $airbags=$severity==='lehký'?mt_rand(0,1):1;
        $occupants=mt_rand(1,4);
        $detail=json_encode(['kind'=>'ecall','airbags'=>$airbags,'occupants'=>$occupants,
            'heading'=>mt_rand(0,359),'car_type'=>$model,'car_color'=>$color,'severity'=>$severity,
            'lat'=>round($lat,6),'lng'=>round($lng,6),
            'recommended'=>$severity==='těžký'?['ZZS','HZS','dopravka']:($severity==='střední'?['ZZS','dopravka']:['dopravka'])],
            JSON_UNESCAPED_UNICODE);
        if ($severity==='těžký') { $prio=1; $support='HZS'; $points=340; }
        elseif ($severity==='lehký') { $prio=3; $support=null; $points=150; }
        $desc='Automatické tísňové volání z vozidla ('.$color.' '.$model.', SPZ '.$plate.'). Náraz: '.$severity
            .', airbagy '.($airbags?'vystřeleny':'nevystřeleny').', osob ve vozidle: '.$occupants.'. Přesná poloha a směr jízdy v detailu.';
        $descEn='Automatic emergency call from a vehicle ('.$model.', plate '.$plate.'). Impact: '.$severity
            .', airbags '.($airbags?'deployed':'not deployed').', occupants: '.$occupants.'. Exact location and heading in the detail.';
    }
    if (!empty($o['panic'])) {
        $detail=json_encode(['kind'=>'panic','lat'=>round($lat,6),'lng'=>round($lng,6),
            'accuracy_m'=>mt_rand(5,30),'battery_pct'=>mt_rand(8,95)],JSON_UNESCAPED_UNICODE);
        $desc='Tísňové tlačítko v mobilu stisknuto, přesná poloha volajícího je na mapě. Hovor je krátký, v pozadí je slyšet křik.';
        $descEn='Mobile panic button pressed, caller exact location is on the map. Short call, shouting in the background.';
    }
    $s=$pdo->prepare('SELECT user_id FROM pcr_shift_players WHERE shift_id=? AND district=? ORDER BY is_npc ASC,last_seen DESC LIMIT 1');
    $s->execute([$shift['id'],$district]); $owner=$s->fetchColumn();
    if (!$owner) { $s=$pdo->prepare('SELECT user_id FROM pcr_shift_players WHERE shift_id=? ORDER BY is_host DESC LIMIT 1'); $s->execute([$shift['id']]); $owner=$s->fetchColumn(); }
    $mediaChance=(int)($o['media']??0);
    if ($type==='armed') $mediaChance=50;
    $media = $mediaChance>0 && mt_rand(1,100)<=$mediaChance ? 'pending' : 'none';
    $ins=$pdo->prepare('INSERT INTO pcr_incidents(shift_id,owner_id,district,type,title,description,title_en,description_en,city,lat,lng,priority,is_fake,plate,person,check_result,witness,car_color,car_model,need_specialist,need_support,media_state,created_min,resolve_after,points,outcome,detail_json) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $ins->execute([$shift['id'],$owner?:null,$district,$type,$title,$desc,$titleEn,$descEn,$city[0],$lat,$lng,$prio,$fake?1:0,$plate,$person,$check,$witness,$color,$model,$spec,$support,$media,$gm,$dur,$points,$outcome,$detail]);
    $id=(int)$pdo->lastInsertId();
    radio($pdo,(int)$shift['id'],'158 / volající',$title.' – '.$city[0].'. '.$desc,$gm,'call');
    return $id;
}

// ---------- simulace ----------
function unitPos(array $u, float $gm): array {
    if ($gm >= (float)$u['move_end'] || (float)$u['move_end'] <= (float)$u['move_start'])
        return [(float)$u['to_lat'],(float)$u['to_lng']];
    $f=($gm-(float)$u['move_start'])/((float)$u['move_end']-(float)$u['move_start']);
    // Pohyb výhradně po uložené silniční trase. Bez trasy jednotka stojí
    // na místě (čeká na trasu), nikdy nejede přímkou.
    if (!empty($u['route_json'])) {
        $key=md5($u['route_json']);
        $pts=$GLOBALS['routePtsCache'][$key] ?? null;
        if ($pts===null) { $pts=json_decode($u['route_json'],true); $GLOBALS['routePtsCache'][$key]=$pts; }
        if (is_array($pts) && count($pts)>=2) return routePos($pts,$f,$key);
    }
    return [(float)$u['from_lat'],(float)$u['from_lng']];
}
// Pošle jednotku po silnicích. Vrátí ['km'=>..,'eta_min'=>..] nebo null,
// když trasu teď získat nejde – jednotka zůstane stát, cíl se uloží jako
// pending a tick to zkouší znovu. $priority = hráčův výjezd/podpora/návrat
// (nepočítá se do OSRM rozpočtu ticku, selhání se hlásí v rádiu).
function moveUnit(PDO $pdo, array $u, float $lat,float $lng,float $gm,string $status,?int $incident,
                  string $weather='clear', bool $priority=true): ?array {
    [$clat,$clng]=unitPos($u,$gm);
    if (distKm($clat,$clng,$lat,$lng) < 0.03) {
        $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,from_lat=?,from_lng=?,to_lat=?,to_lng=?,move_start=?,move_end=?,status=?,incident_id=?,route_json=NULL,route_km=0,pend_lat=NULL,pend_lng=NULL,pend_status=NULL,pend_incident_id=NULL,pend_since=NULL WHERE id=?')
            ->execute([$lat,$lng,$lat,$lng,$lat,$lng,$gm,$gm,$status,$incident,$u['id']]);
        return ['km'=>0.0,'eta_min'=>0.0];
    }
    $route=fetchRoute($pdo,$clat,$clng,$lat,$lng,$priority);
    if (!$route) {
        $alreadyPending = !empty($u['pend_lat'])
            && abs((float)$u['pend_lat']-$lat)<1e-6 && abs((float)$u['pend_lng']-$lng)<1e-6;
        // Zastavit na aktuální pozici (konec dosavadního pohybu = tady).
        $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,from_lat=?,from_lng=?,to_lat=?,to_lng=?,move_start=?,move_end=?,route_json=NULL,pend_lat=?,pend_lng=?,pend_status=?,pend_incident_id=?,pend_since=COALESCE(pend_since,?) WHERE id=?')
            ->execute([$clat,$clng,$clat,$clng,$clat,$clng,$gm,$gm,$lat,$lng,$status,$incident,$gm,$u['id']]);
        if ($priority && !$alreadyPending && $GLOBALS['routeError']==='fail')
            radio($pdo,(int)$u['shift_id'],$u['callsign'],
                'Trasu po silnicích se nepodařilo získat (navigace nedostupná), čekáme na místě a zkoušíme znovu.',$gm);
        return null;
    }
    $etaMin=travelMin($route['km'],$u['type'],$status,$weather);
    $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,from_lat=?,from_lng=?,to_lat=?,to_lng=?,move_start=?,move_end=?,status=?,incident_id=?,route_json=?,route_km=?,pend_lat=NULL,pend_lng=NULL,pend_status=NULL,pend_incident_id=NULL,pend_since=NULL WHERE id=?')
        ->execute([$clat,$clng,$clat,$clng,$lat,$lng,$gm,$gm+$etaMin,$status,$incident,
                   json_encode($route['points']),$route['km'],$u['id']]);
    return ['km'=>$route['km'],'eta_min'=>$etaMin];
}
// Hlídkové body kolem OOP: pevná sada 6 bodů (deterministická podle domova,
// BEZ náhodného rozptylu souřadnic), aby se trasy mezi nimi daly cacheovat.
// S rozptylem měl každý úsek nový cache klíč, OSRM rozpočet ticku nestíhal
// a většina hlídek stála a čekala na trasu místo hlídkování (41 ze 71
// v reálné směně). Náhodná je jen volba bodu a délka pauzy.
function patrolPoints(array $u): array {
    // Seed i podle volacího znaku: dvě hlídky z téhož OOP (třeba
    // Kopřivnice 1 a 2) mají vlastní sadu bodů a nejezdí přesně stejně
    // za sebou / přes sebe, což vypadalo jako jedna zaseknutá hlídka.
    $seed=crc32($u['home_name'].'|'.$u['home_lat'].'|'.$u['home_lng'].'|'.$u['callsign']);
    $pts=[];
    for ($i=0;$i<6;$i++) {
        $angle=deg2rad(($seed % 360) + $i*60);
        $km=1.2 + (($seed >> ($i*3)) % 19) / 10; // 1,2–3,0 km od OOP
        $pts[]=[round((float)$u['home_lat'] + $km*cos($angle)/111.0, 6),
                round((float)$u['home_lng'] + $km*sin($angle)/(111.0*cos(deg2rad((float)$u['home_lat']))), 6)];
    }
    return $pts;
}
// Vrátí [lat,lng,indexBodu] – index -1 znamená návrat na vlastní OOP.
function patrolPoint(array $u, float $clat, float $clng): array {
    // Z hlídkového bodu se hlídka vrací přes své OOP a odtud vyjíždí na
    // další bod. Trasy jsou pak jen OOP<->bod (6 na stanici, opačný směr
    // z cache), takže se cache zahřeje za pár minut místo desítek a
    // hlídky nečekají na OSRM. Vypadá to i reálně: vyjede, projede
    // obvod, vrátí se na základnu, vyjede jinam.
    if (distKm($clat,$clng,(float)$u['home_lat'],(float)$u['home_lng'])>0.4)
        return [(float)$u['home_lat'],(float)$u['home_lng'],-1];
    $pts=patrolPoints($u);
    $skip=array_filter(explode(',',(string)($u['patrol_skip']??'')),fn($v)=>$v!=='');
    $free=array_values(array_diff(range(0,5),array_map('intval',$skip)));
    if (!$free) $free=range(0,5); // všechny body špatné: zkus znovu od začátku
    $idx=$free[mt_rand(0,count($free)-1)];
    return [$pts[$idx][0],$pts[$idx][1],$idx];
}
function patrolSkipAdd(PDO $pdo, array &$u, int $idx): void {
    if ($idx<0) return;
    $skip=array_filter(explode(',',(string)($u['patrol_skip']??'')),fn($v)=>$v!=='');
    if (!in_array((string)$idx,$skip,true)) $skip[]=(string)$idx;
    if (count($skip)>=6) $skip=[]; // reset, ať se hlídka nezasekne navždy
    $pdo->prepare('UPDATE pcr_units SET patrol_skip=? WHERE id=?')->execute([implode(',',$skip),$u['id']]);
    $u['patrol_skip']=implode(',',$skip);
}
function tickShift(PDO $pdo, array $shift, bool $background=false): array {
    if ($shift['status']!=='active') return $shift;
    // Přesný čas vč. zlomků sekundy (last_tick je DATETIME(6)), poll chodí
    // každou sekundu a herní čas musí plynout i po malých krocích.
    $dt=DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u',(string)$shift['last_tick'])
        ?: DateTimeImmutable::createFromFormat('Y-m-d H:i:s',(string)$shift['last_tick']);
    $last=$dt ? (float)$dt->format('U.u') : (float)strtotime((string)$shift['last_tick']);
    $elapsed=max(0.0,min(120.0,microtime(true)-$last)); // reálné sekundy, strop proti skoku
    if ($elapsed<0.4) return $shift;
    // Nové OSRM trasy hledá jen tick na pozadí (tick_all), nikdy poll ani
    // akce hráče – synchronní OSRM v requestu byla hlavní příčina pomalé
    // odezvy (~0,95 s na state). Hráčův výjezd má prioritu v moveUnit.
    // 6 nových tras za tick na pozadí (tick běží každé ~3 s). Hlídkové
    // trasy se díky pevným bodům většinou berou z cache, rozpočet je
    // hlavně na zahřátí cache a výjezdy NPC.
    $GLOBALS['osrmBudget']=$background ? 6 : 0;
    $gameElapsed=$elapsed*(int)$shift['speed']/3;
    $gm=(float)$shift['game_min'] + $gameElapsed; // 1s reálně = speed/3 herních min
    // dynamické počasí občas
    $weather=$shift['weather'];
    if ($shift['weather_mode']==='dynamic' && mt_rand(1,200)===1) {
        $opts=$shift['season']==='winter'?['clear','snow','ice','rain','fog']:['clear','rain','storm','fog','clear'];
        $weather=$opts[mt_rand(0,count($opts)-1)];
        radio($pdo,(int)$shift['id'],'Operační středisko','Změna počasí: '.$weather,$gm);
    }
    $pdo->prepare('UPDATE pcr_shifts SET game_min=?,weather=?,last_tick=NOW(6) WHERE id=?')->execute([$gm,$weather,$shift['id']]);
    $shift['game_min']=$gm; $shift['weather']=$weather;
    // jednotky: dojezd, hlídkování, návrat
    $s=$pdo->prepare('SELECT * FROM pcr_units WHERE shift_id=?'); $s->execute([$shift['id']]);
    $units=$s->fetchAll();
    // Náhodné pořadí: když OSRM rozpočet nestačí pro všechny čekající
    // hlídky, střídají se férově místo toho, aby první v DB braly vše.
    // Čekající výjezdy a návraty mají přednost před hlídkováním.
    shuffle($units);
    usort($units, fn($a,$b)=>
        (in_array($b['pend_status']??'',['enroute','returning'],true)?1:0)
        <=>(in_array($a['pend_status']??'',['enroute','returning'],true)?1:0));
    foreach($units as $u){
        // Pojistka: hlídkový cíl, na který se trasu nedaří získat déle než
        // 6 herních minut, se zahodí a bod se přeskočí – hlídka nesmí
        // stát navždy na místě (Kopřivnice). Výjezdy/návraty/eskorty
        // čekají dál, ty se zahodit nesmí.
        if (!empty($u['pend_lat']) && ($u['pend_status']??'')==='patrol'
            && $u['pend_since']!==null && $gm-(float)$u['pend_since']>6) {
            foreach (patrolPoints($u) as $pi=>$pt)
                if (abs($pt[0]-(float)$u['pend_lat'])<1e-6 && abs($pt[1]-(float)$u['pend_lng'])<1e-6)
                    patrolSkipAdd($pdo,$u,$pi);
            $pdo->prepare('UPDATE pcr_units SET pend_lat=NULL,pend_lng=NULL,pend_status=NULL,pend_incident_id=NULL,pend_since=NULL,move_start=?,move_end=? WHERE id=?')
                ->execute([$gm,$gm+0.3,$u['id']]);
            continue;
        }
        // Pojistka: jednotka uvázaná na vyřešenou/uzavřenou/neexistující
        // událost (kromě probíhající eskorty) se uvolní a vrací se domů,
        // místo aby zůstala zaseknutá jako onscene a nešla vyslat.
        if (!empty($u['incident_id']) && empty($u['pend_lat'])
            && in_array($u['status'],['onscene','searching','enroute'],true)) {
            $iq=$pdo->prepare('SELECT status FROM pcr_incidents WHERE id=?');
            $iq->execute([$u['incident_id']]); $ist=$iq->fetchColumn();
            if ($ist===false || in_array($ist,['resolved','closed'],true)) {
                [$ulat,$ulng]=unitPos($u,$gm);
                $u['lat']=$ulat; $u['lng']=$ulng;
                if (distKm($ulat,$ulng,(float)$u['home_lat'],(float)$u['home_lng'])<0.05)
                    $pdo->prepare('UPDATE pcr_units SET status=?,incident_id=NULL,route_json=NULL,move_start=?,move_end=? WHERE id=?')
                        ->execute([$u['type']==='oop'?'patrol':'idle',$gm,$gm,$u['id']]);
                else
                    moveUnit($pdo,$u,(float)$u['home_lat'],(float)$u['home_lng'],$gm,'returning',null,$weather,false);
                continue;
            }
        }
        // Čeká na trasu po silnicích: zkus znovu (v rámci OSRM rozpočtu).
        if (!empty($u['pend_lat'])) {
            $ok=moveUnit($pdo,$u,(float)$u['pend_lat'],(float)$u['pend_lng'],$gm,
                         $u['pend_status'] ?: 'patrol',
                         $u['pend_incident_id'] ? (int)$u['pend_incident_id'] : null,
                         $weather,false);
            if ($ok && ($u['pend_status'] ?? '')==='enroute')
                radio($pdo,(int)$shift['id'],$u['callsign'],'Trasa získána, vyrážíme po silnicích na událost #'.$u['pend_incident_id'].'.',$gm);
            continue;
        }
        // Starý pohyb bez trasy (před aktualizací): přeplánuj po silnicích,
        // jinak jednotka stojí – přímkou se nejede.
        if (empty($u['route_json']) && in_array($u['status'],['enroute','returning','patrol'],true)
            && (float)$u['move_end']>$gm
            && distKm((float)$u['from_lat'],(float)$u['from_lng'],(float)$u['to_lat'],(float)$u['to_lng'])>0.03) {
            moveUnit($pdo,$u,(float)$u['to_lat'],(float)$u['to_lng'],$gm,$u['status'],
                     $u['incident_id'] ? (int)$u['incident_id'] : null,$weather,false);
            continue;
        }
        [$lat,$lng]=unitPos($u,$gm);
        if ($gm>=(float)$u['move_end'] && $u['status']==='searching') {
            // Prohledávání okolí doběhlo: hlídka zůstává ovladatelná
            // (znovu vyslat / prohledávat / vrátit), nikdy nezůstane viset.
            $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,from_lat=?,from_lng=?,move_start=?,move_end=?,route_json=NULL WHERE id=?')
                ->execute([$lat,$lng,$lat,$lng,$gm,$gm,$u['id']]);
            radio($pdo,(int)$shift['id'],$u['callsign'],'Okolí u události #'.$u['incident_id'].' prohledáno, zatím bez nálezu. Čekáme na další pokyny.',$gm);
        } elseif ($gm>=(float)$u['move_end'] && $u['status']==='escort') {
            // Eskorta dorazila na OOP: osoba předána, hlídka se sama
            // vrací na základnu (hráč nic nemačká).
            radio($pdo,(int)$shift['id'],$u['callsign'],
                'Zadržená osoba předána na '.$u['escort_to'].', vracíme se na základnu.',$gm);
            if (distKm($lat,$lng,(float)$u['home_lat'],(float)$u['home_lng'])<0.05) {
                $st=$u['type']==='oop'?'patrol':'idle';
                $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,status=?,incident_id=NULL,route_json=NULL,move_start=?,move_end=? WHERE id=?')
                    ->execute([$lat,$lng,$st,$gm,$gm,$u['id']]);
            } else {
                moveUnit($pdo,$u,(float)$u['home_lat'],(float)$u['home_lng'],$gm,'returning',null,$weather,false);
            }
        } elseif ($gm>=(float)$u['move_end'] && $u['status']==='enroute') {
            $q=$pdo->prepare('SELECT * FROM pcr_incidents WHERE id=?'); $q->execute([$u['incident_id']]); $inc=$q->fetch();
            // Pátrání: cíl je statický a skrytý. Když na místě posledního
            // zahlédnutí není, hlídka přejde do prohledávání a jde s ní
            // dál pracovat – dřív zůstala zaseknutá jako onscene.
            if ($inc && $inc['search_active']
                && distKm($lat,$lng,(float)$inc['target_lat'],(float)$inc['target_lng'])>1.2) {
                $pdo->prepare("UPDATE pcr_units SET lat=?,lng=?,from_lat=?,from_lng=?,move_start=?,move_end=?,route_json=NULL,status='searching' WHERE id=?")
                    ->execute([$lat,$lng,$lat,$lng,$gm,$gm,$u['id']]);
                radio($pdo,(int)$shift['id'],$u['callsign'],'Na místě posledního zahlédnutí u události #'.$u['incident_id'].' nikdo není. Prohledáváme okolí, čekáme na pokyny.',$gm);
                continue;
            }
            $arrStatus=($inc && $inc['type']==='alcohol_check' && $u['type']==='dopravka') ? 'checkpoint' : 'onscene';
            $pdo->prepare("UPDATE pcr_units SET lat=?,lng=?,status=? WHERE id=?")->execute([$lat,$lng,$arrStatus,$u['id']]);
            radio($pdo,(int)$shift['id'],$u['callsign'],
                ($inc && $inc['search_active'] ? 'Máme hledanou osobu/vozidlo u události #' : 'Na místě události #').$u['incident_id'].'.',$gm);
            if ($inc && $inc['search_active'])
                $pdo->prepare('UPDATE pcr_incidents SET status="onscene",onscene_min=? WHERE id=?')->execute([$gm,$u['incident_id']]);
            else
                $pdo->prepare('UPDATE pcr_incidents SET status=?,onscene_min=COALESCE(onscene_min,?) WHERE id=? AND status IN ("accepted","dispatched")')
                    ->execute(['onscene',$gm,$u['incident_id']]);
            // žádost o lustraci / podporu z místa
            if ($inc) {
                if (($inc['plate']||$inc['person']) && !$inc['checked']) {
                    // Fronta lustrací bokem v UI, ať se žádost neztratí v rádiu.
                    $pdo->prepare('UPDATE pcr_incidents SET check_requested=1,check_requested_by=? WHERE id=?')
                        ->execute([$u['callsign'],$u['incident_id']]);
                    radio($pdo,(int)$shift['id'],$u['callsign'],'Žádám lustraci: '.($inc['plate']?:$inc['person']).'.',$gm);
                }
                if ($inc['need_specialist'] && $u['type']!==$inc['need_specialist'])
                    radio($pdo,(int)$shift['id'],$u['callsign'],'Potřebujeme podporu: '.$inc['need_specialist'].'.',$gm);
                if ($inc['need_support'] && !$inc['support_sent'])
                    radio($pdo,(int)$shift['id'],$u['callsign'],'Potřebujeme '.$inc['need_support'].' na místo.',$gm);
                // Hlídka si u větší události občas sama vyžádá posily.
                // Žádost svítí v bočním okně (ne jen v rádiu) a hráč ji
                // vyřídí jedním kliknutím; NPC okres si ji vyřídí sám.
                $aq=$pdo->prepare("SELECT COUNT(*) FROM pcr_units WHERE incident_id=? AND status IN ('enroute','onscene','searching','checkpoint')");
                $aq->execute([$u['incident_id']]); $assignedCount=(int)$aq->fetchColumn();
                if ($inc['backup_requested'] && $assignedCount>=2) {
                    $pdo->prepare('UPDATE pcr_incidents SET backup_requested=0 WHERE id=?')->execute([$u['incident_id']]);
                } elseif (!$inc['backup_requested'] && $assignedCount<=1
                    && !in_array($u['type'],['zzs','hzs'],true)
                    && !in_array($inc['type'],['road_check','alcohol_check'],true)) {
                    $chance=in_array($inc['type'],['mass','seasonal','armed'],true)?70
                        : ((int)$inc['priority']===1?60:((int)$inc['priority']===2?30:0));
                    if ($chance>0 && mt_rand(1,100)<=$chance) {
                        $pdo->prepare('UPDATE pcr_incidents SET backup_requested=1,backup_requested_by=?,backup_requested_min=? WHERE id=?')
                            ->execute([$u['callsign'],$gm,$u['incident_id']]);
                        radio($pdo,(int)$shift['id'],$u['callsign'],
                            'Žádám posily k události #'.$u['incident_id'].' ('.$inc['title'].', '.$inc['city'].'), sami to tu nezvládneme.',$gm,'call');
                    }
                }
            }
        } elseif ($gm>=(float)$u['move_end'] && $u['status']==='returning') {
            $st=$u['type']==='oop'?'patrol':'idle';
            $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,status=?,incident_id=NULL WHERE id=?')->execute([$lat,$lng,$st,$u['id']]);
        } elseif ($u['status']==='patrol' && $gm>=(float)$u['move_end'] && !empty($u['route_json'])) {
            // Hlídka dojela na hlídkový bod: chvíli tam postojí, než vyrazí dál.
            $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,from_lat=?,from_lng=?,move_start=?,move_end=?,route_json=NULL WHERE id=?')
                ->execute([$lat,$lng,$lat,$lng,$gm,$gm+mt_rand(10,25)/10,$u['id']]);
        } elseif ($u['status']==='patrol' && $gm>=(float)$u['move_end']) {
            // náhodné hlídkování kolem OOP; občas sama narazí na událost
            // a musí se řešit (1/1500 na hlídkový úsek — při ~72 hlídkách
            // zhruba jeden nález za pár herních hodin, ne pořád)
            if (mt_rand(1,1500)===1) {
                $id=spawnIncident($pdo,$shift);
                if ($id) radio($pdo,(int)$shift['id'],$u['callsign'],'Při hlídce jsme narazili na událost #'.$id.'.',$gm);
            }
            // Výjezd na hlídkový bod s pojistkou: bod, na který vede
            // nesmyslná objížďka (trasa >> vzdušná čára, třeba 20 km
            // místo 2 km), se přeskočí a zkusí se jiný – jinak hlídka
            // jede hodinu na jeden bod a vypadá zaseknutá (Kopřivnice).
            for ($try=0;$try<6;$try++) {
                [$tlat,$tlng,$pidx]=patrolPoint($u,$lat,$lng);
                $straight=distKm($lat,$lng,$tlat,$tlng);
                $res=moveUnit($pdo,$u,$tlat,$tlng,$gm,'patrol',null,$weather,false);
                if ($res) {
                    if ($pidx>=0 && $res['km']>max(7.0,$straight*3.2)) {
                        patrolSkipAdd($pdo,$u,$pidx);
                        $pdo->prepare('UPDATE pcr_units SET lat=?,lng=?,from_lat=?,from_lng=?,to_lat=?,to_lng=?,move_start=?,move_end=?,route_json=NULL,route_km=0 WHERE id=?')
                            ->execute([$lat,$lng,$lat,$lng,$lat,$lng,$gm,$gm,$u['id']]);
                        continue;
                    }
                    break;
                }
                if ($GLOBALS['routeError']==='budget') {
                    // OSRM rozpočet ticku vyčerpaný: chvíli počkat na
                    // místě, trasu si vzít v dalším ticku (z cache hned).
                    $pdo->prepare('UPDATE pcr_units SET move_end=? WHERE id=?')->execute([$gm+0.4,$u['id']]);
                    break;
                }
                // Trasa selhala: bod přeskočit a zkusit jiný, ne čekat.
                if ($pidx>=0) {
                    patrolSkipAdd($pdo,$u,$pidx);
                    $pdo->prepare('UPDATE pcr_units SET pend_lat=NULL,pend_lng=NULL,pend_status=NULL,pend_incident_id=NULL,pend_since=NULL,move_start=?,move_end=? WHERE id=?')
                        ->execute([$gm,$gm,$u['id']]);
                    $u['pend_lat']=null;
                    continue;
                }
                break; // návrat domů se nezahazuje, tick to zkouší dál
            }
        }
        // Jedoucí jednotky se do DB nepřepisují každý tick (dřív ~70 UPDATE
        // za tick) – poloha se vždy počítá z uložené trasy a herního času.
    }
    // Pátrání: cíl je STATICKÝ a skrytý, dokud ho někdo neuvidí.
    // Svědek nebo hlídka v okolí ho zahlédne -> ukáže se poslední
    // zahlédnutí a hlídky tam jedou. Když se tam dlouho nikdo nedostane,
    // stopa vychladne a cíl se přesune na nové skryté místo.
    $s=$pdo->prepare('SELECT * FROM pcr_incidents WHERE shift_id=? AND search_active=1 AND status NOT IN ("resolved","closed")');
    $s->execute([$shift['id']]);
    $searchIncs=$s->fetchAll();
    if ($searchIncs) {
        $uq=$pdo->prepare('SELECT * FROM pcr_units WHERE shift_id=?'); $uq->execute([$shift['id']]);
        $allUnits=$uq->fetchAll();
        foreach($searchIncs as $inc){
            if ($inc['target_lat']===null) {
                $pdo->prepare('UPDATE pcr_incidents SET target_lat=?,target_lng=? WHERE id=?')
                    ->execute([(float)$inc['lat'],(float)$inc['lng'],$inc['id']]);
                $inc['target_lat']=$inc['lat']; $inc['target_lng']=$inc['lng'];
            }
            $tlat=(float)$inc['target_lat']; $tlng=(float)$inc['target_lng'];
            // Hlídka v okolí cíl zahlédne; prohledávající hlídka ho rovnou zajistí.
            $spottedBy=null; $captureUnit=null;
            foreach($allUnits as $u){
                if (in_array($u['type'],['zzs','hzs'],true)) continue;
                [$ulat,$ulng]=unitPos($u,$gm);
                $udist=distKm($ulat,$ulng,$tlat,$tlng);
                if ($udist<=1.2) {
                    $spottedBy=$u;
                    if ((int)($u['incident_id']??0)===(int)$inc['id']
                        && in_array($u['status'],['searching','onscene'],true)
                        && ($udist<=0.5 || $gm>=(float)$u['move_end'])) $captureUnit=$u;
                    break;
                }
            }
            if ($captureUnit && $inc['status']!=='onscene') {
                $pdo->prepare("UPDATE pcr_units SET status='onscene',lat=?,lng=? WHERE id=?")
                    ->execute([$tlat,$tlng,$captureUnit['id']]);
                $pdo->prepare('UPDATE pcr_incidents SET status="onscene",onscene_min=?,target_known=1,target_seen_min=?,last_seen_lat=?,last_seen_lng=? WHERE id=?')
                    ->execute([$gm,$gm,$tlat,$tlng,$inc['id']]);
                radio($pdo,(int)$shift['id'],$captureUnit['callsign'],'Máme hledanou osobu/vozidlo u události #'.$inc['id'].'.',$gm);
                continue;
            }
            if (!$inc['target_known']) {
                // Svědek: náhodně, průměrně jednou za ~12 herních minut.
                $witness = mt_rand(0,mt_getrandmax()-1)/mt_getrandmax() < 1-exp(-max(0.0,$gameElapsed)/12.0);
                if ($spottedBy || $witness) {
                    $pdo->prepare('UPDATE pcr_incidents SET target_known=1,target_seen_min=?,last_seen_lat=?,last_seen_lng=? WHERE id=?')
                        ->execute([$gm,$tlat,$tlng,$inc['id']]);
                    radio($pdo,(int)$shift['id'],
                        $spottedBy ? $spottedBy['callsign'] : 'Svědek',
                        'Zahlédl jsem hledané vozidlo/osobu z události #'.$inc['id'].' v okolí '.$inc['city']
                        .'. Poloha je označená na mapě (žlutý otazník).',$gm,'call');
                }
            } elseif ($gm-(float)$inc['target_seen_min']>25 && $inc['status']!=='onscene') {
                // Stopa vychladla: cíl je pryč, nové skryté statické místo.
                $ang=deg2rad(mt_rand(0,359)); $km=mt_rand(15,35)/10;
                $nlat=(float)$inc['last_seen_lat']+$km*cos($ang)/111.0;
                $nlng=(float)$inc['last_seen_lng']+$km*sin($ang)/(111.0*cos(deg2rad((float)$inc['last_seen_lat'])));
                $pdo->prepare('UPDATE pcr_incidents SET target_known=0,target_lat=?,target_lng=?,target_route_json=NULL WHERE id=?')
                    ->execute([$nlat,$nlng,$inc['id']]);
                radio($pdo,(int)$shift['id'],'Operační středisko',
                    'Stopa k události #'.$inc['id'].' vychladla, hledaný už na místě posledního zahlédnutí není. Čekáme na nové zahlédnutí.',$gm);
            }
        }
    }
    // Alkoholové kontroly: pátek a sobota večer a v noci si volná
    // dopravka sama vybere místo u výjezdu z města / u hospody, ohlásí
    // dopravně bezpečnostní akci a chodí lustrace řidičů do bočního okna.
    // Dopravku jde kdykoliv odvolat na nehodu (dispatch/backup to umí).
    $dowNow=shiftDow($shift,$gm); $hourNow=((int)floor($gm/60))%24;
    $alcoholWindow=(($dowNow===5||$dowNow===6) && $hourNow>=20) || (($dowNow===6||$dowNow===7) && $hourNow<3);
    if ($alcoholWindow) {
        $aq=$pdo->prepare("SELECT * FROM pcr_units WHERE shift_id=? AND type='dopravka' AND status='idle'");
        $aq->execute([$shift['id']]);
        foreach($aq->fetchAll() as $du){
            // Průměrně jedna akce za ~90 herních minut na volnou dopravku.
            if (mt_rand(0,mt_getrandmax()-1)/mt_getrandmax() >= 1-exp(-max(0.0,$gameElapsed)/90.0)) continue;
            $ang=deg2rad(mt_rand(0,359)); $km=mt_rand(10,35)/10;
            $clat=(float)$du['home_lat']+$km*cos($ang)/111.0;
            $clng=(float)$du['home_lng']+$km*sin($ang)/(111.0*cos(deg2rad((float)$du['home_lat'])));
            $oq=$pdo->prepare('SELECT user_id FROM pcr_shift_players WHERE shift_id=? AND district=? ORDER BY is_npc ASC,last_seen DESC LIMIT 1');
            $oq->execute([$shift['id'],$du['district']]); $owner=$oq->fetchColumn()?:null;
            $pdo->prepare('INSERT INTO pcr_incidents(shift_id,owner_id,district,type,title,description,title_en,description_en,city,lat,lng,priority,status,created_min,resolve_after,points,next_event_min)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,4,"dispatched",?,180,160,?)')
                ->execute([$shift['id'],$owner,$du['district'],'alcohol_check','Alkoholová kontrola',
                    'Dopravně bezpečnostní akce zaměřená na alkohol. Dopravka zastavuje řidiče, lustrace chodí do bočního okna. Jednotku lze kdykoliv odvolat na jinou událost.',
                    'Alcohol checkpoint',
                    'Road safety operation focused on alcohol. Traffic police stop drivers, checks appear in the side window. The unit can be recalled to another incident anytime.',
                    $du['district'],$clat,$clng,$gm,$gm+6]);
            $aid=(int)$pdo->lastInsertId();
            moveUnit($pdo,$du,$clat,$clng,$gm,'enroute',$aid,$weather,false);
            radio($pdo,(int)$shift['id'],$du['callsign'],
                'Zahajujeme dopravně bezpečnostní akci zaměřenou na alkohol (#'.$aid.', okres '.$du['district'].'). Jedeme na stanoviště u výjezdu z města.',$gm,'call');
        }
    }
    // Řidiči na alkoholové kontrole: další lustrace po pár minutách.
    $cq=$pdo->prepare("SELECT * FROM pcr_incidents WHERE shift_id=? AND type='alcohol_check' AND status IN ('dispatched','onscene')");
    $cq->execute([$shift['id']]);
    foreach($cq->fetchAll() as $ci){
        $uq2=$pdo->prepare("SELECT * FROM pcr_units WHERE incident_id=? AND status='checkpoint' LIMIT 1");
        $uq2->execute([$ci['id']]); $cu=$uq2->fetch();
        if (!$cu) continue;
        if (!$alcoholWindow && $gm-(float)$ci['created_min']>30) {
            $pdo->prepare('UPDATE pcr_incidents SET status="closed",check_requested=0 WHERE id=?')->execute([$ci['id']]);
            moveUnit($pdo,$cu,(float)$cu['home_lat'],(float)$cu['home_lng'],$gm,'returning',null,$weather,false);
            radio($pdo,(int)$shift['id'],$cu['callsign'],'Alkoholovou kontrolu #'.$ci['id'].' ukončujeme, vracíme se na základnu.',$gm);
            continue;
        }
        if (!$ci['check_requested'] && !$ci['checked'] && $gm>=(float)($ci['next_event_min']??0)) {
            $plate=randPlate(); $person=randPerson();
            $check=['clean','clean','clean','clean','clean','clean','fine','fine','drunk_driver','drunk_driver','driving_ban','wanted_person'][mt_rand(0,11)];
            $pdo->prepare('UPDATE pcr_incidents SET plate=?,person=?,check_result=?,check_requested=1,check_requested_by=?,status="onscene",onscene_min=COALESCE(onscene_min,?) WHERE id=?')
                ->execute([$plate,$person,$check,$cu['callsign'],$gm,$ci['id']]);
            radio($pdo,(int)$shift['id'],$cu['callsign'],
                'Alkoholová kontrola #'.$ci['id'].': zastavili jsme vozidlo '.$plate.', žádám lustraci řidiče.',$gm,'call');
        }
    }
    // Expirace starých žádostí o povolení jednotky (30 herních minut).
    $pdo->prepare("UPDATE pcr_support_requests SET status='expired' WHERE shift_id=? AND status='pending' AND created_min<?")
        ->execute([$shift['id'],$gm-30]);
    // Náhodné silniční kontroly: volná dopravka občas sama zastaví auto.
    // Vyjde z toho lustrace – nic, pokuta, nebo hledané vozidlo/osoba.
    $dq=$pdo->prepare("SELECT * FROM pcr_units WHERE shift_id=? AND type='dopravka' AND status='idle'");
    $dq->execute([$shift['id']]);
    foreach($dq->fetchAll() as $du){
        if (mt_rand(0,mt_getrandmax()-1)/mt_getrandmax() >= 1-exp(-max(0.0,$gameElapsed)/240.0)) continue;
        $plate=randPlate();
        $check=['clean','clean','clean','clean','clean','fine','fine','fine','stolen','wanted_person'][mt_rand(0,9)];
        $oq=$pdo->prepare('SELECT user_id FROM pcr_shift_players WHERE shift_id=? AND district=? ORDER BY is_npc ASC,last_seen DESC LIMIT 1');
        $oq->execute([$shift['id'],$du['district']]); $owner=$oq->fetchColumn()?:null;
        $pdo->prepare('INSERT INTO pcr_incidents(shift_id,owner_id,district,type,title,description,city,lat,lng,priority,plate,check_result,check_requested,check_requested_by,status,created_min,onscene_min,resolve_after,points)
            VALUES(?,?,?,?,?,?,?,?,?,4,?,?,1,?,"onscene",?,?,6,120)')
            ->execute([$shift['id'],$owner,$du['district'],'road_check','Silniční kontrola',
                'Dopravní hlídka zastavila vozidlo ke kontrole, řidič čeká na lustraci.',
                $du['district'],(float)$du['lat'],(float)$du['lng'],$plate,$check,$du['callsign'],$gm,$gm]);
        $rid=(int)$pdo->lastInsertId();
        $pdo->prepare("UPDATE pcr_units SET status='onscene',incident_id=? WHERE id=?")->execute([$rid,$du['id']]);
        radio($pdo,(int)$shift['id'],$du['callsign'],
            'Silniční kontrola #'.$rid.': zastavili jsme vozidlo '.$plate.', žádám lustraci.',$gm,'call');
    }
    // NPC dispečeři řeší události ve svých okresech sami: přijmou hovor,
    // vyšlou nejbližší hlídku, lustrují, vyhlásí pátrání a jedou na
    // zahlédnutí. Hráčových událostí se nedotýkají.
    ensureNpcDispatchers($pdo,(int)$shift['id']);
    $pdo->prepare('UPDATE pcr_incidents i
        JOIN pcr_shift_players owner ON owner.shift_id=i.shift_id AND owner.user_id=i.owner_id AND owner.is_npc=0
        JOIN pcr_shift_players npc ON npc.shift_id=i.shift_id AND npc.district=i.district AND npc.is_npc=1
        SET i.owner_id=npc.user_id
        WHERE i.shift_id=? AND owner.district<>i.district
          AND i.status IN ("incoming","accepted","dispatched","onscene")')
        ->execute([$shift['id']]);
    $nq=$pdo->prepare('SELECT i.*,u.nick AS npc_nick FROM pcr_incidents i
        JOIN pcr_shift_players p ON p.shift_id=i.shift_id AND p.user_id=i.owner_id AND p.is_npc=1
        JOIN pcr_users u ON u.id=p.user_id
        WHERE i.shift_id=? AND i.status IN ("incoming","accepted","dispatched","onscene")');
    $nq->execute([$shift['id']]);
    $npcIncs=$nq->fetchAll();
    if ($npcIncs) {
        $uq=$pdo->prepare('SELECT * FROM pcr_units WHERE shift_id=?'); $uq->execute([$shift['id']]);
        $unitsNow=$uq->fetchAll();
        $unitPositions=[];
        foreach($unitsNow as $u) $unitPositions[(int)$u['id']]=unitPos($u,$gm);
        $freeUnit=function(?string $district, array $types, float $lat, float $lng) use ($unitsNow,$unitPositions) {
            $best=null;$bestD=1e9;
            foreach($unitsNow as $u){
                if (!in_array($u['type'],$types,true)) continue;
                if ($district!==null && $u['district']!==$district) continue;
                if (!in_array($u['status'],['patrol','idle','returning'],true)) continue;
                if (!empty($u['pend_lat']) && ($u['pend_status']??'')!=='patrol') continue;
                [$ulat,$ulng]=$unitPositions[(int)$u['id']]; $d=distKm($ulat,$ulng,$lat,$lng);
                if ($d<$bestD){$bestD=$d;$best=$u;}
            }
            return $best;
        };
        foreach($npcIncs as $inc){
            $age=$gm-(float)$inc['created_min'];
            $assigned=array_filter($unitsNow,fn($u)=>(int)($u['incident_id']??0)===(int)$inc['id']
                && in_array($u['status'],['enroute','onscene','searching','checkpoint'],true));
            if ($inc['is_fake'] && $age>3) {
                $pdo->prepare('UPDATE pcr_incidents SET status="closed" WHERE id=?')->execute([$inc['id']]);
                $pdo->prepare('UPDATE pcr_shifts SET score=score+50 WHERE id=?')->execute([$shift['id']]);
                $pdo->prepare('UPDATE pcr_shift_players SET score=score+50 WHERE shift_id=? AND user_id=?')
                    ->execute([$shift['id'],$inc['owner_id']]);
                radio($pdo,(int)$shift['id'],$inc['npc_nick'],'Událost #'.$inc['id'].' je falešný hovor, uzavírám.',$gm);
                continue;
            }
            if ($inc['status']==='incoming' && $age>1) {
                $pdo->prepare('UPDATE pcr_incidents SET status="accepted" WHERE id=?')->execute([$inc['id']]);
                $inc['status']='accepted';
                radio($pdo,(int)$shift['id'],$inc['npc_nick'],'Přijímám událost #'.$inc['id'].' ('.$inc['title'].', '.$inc['city'].').',$gm);
            }
            // Lustrace po dojezdu hlídky, případně vyhlášení pátrání.
            if ($inc['check_requested'] && !$inc['checked']
                && $inc['onscene_min']!==null && $gm-(float)$inc['onscene_min']>2) {
                $result=$inc['check_result']?:'clean';
                $labels=['stolen'=>'VOZIDLO V PÁTRÁNÍ – kradené','wanted_person'=>'OSOBA V PÁTRÁNÍ','driving_ban'=>'ZÁKAZ ŘÍZENÍ','fine'=>'POKUTA – dopravní přestupek','drunk_driver'=>'OPILÝ ŘIDIČ – zadržen','clean'=>'Bez záznamu – čisté'];
                if ($inc['type']==='alcohol_check') {
                    handleAlcoholCheckResult($pdo,$shift,$inc,$result,$gm);
                    continue;
                }
                $pdo->prepare('UPDATE pcr_incidents SET checked=1,check_requested=0 WHERE id=?')->execute([$inc['id']]);
                radio($pdo,(int)$shift['id'],'Lustrace',($inc['plate']?:$inc['person']).': '.$labels[$result].'.',$gm);
                if ($inc['type']==='lost_wallet')
                    radio($pdo,(int)$shift['id'],$inc['npc_nick'],'Majitel peněženky z události #'.$inc['id'].' lustrován, doklady předáme majiteli.',$gm);
                if ($result!=='clean' && !$inc['search_active']
                    && in_array($inc['type'],['hitrun','wanted','car_theft','car_theft_parking','road_check','drunk_driver','robbery','escape_facility','missing_child','alzheimer_senior','lost_tourist','missing'],true)) {
                    $ang=deg2rad(mt_rand(0,359)); $km=mt_rand(8,30)/10;
                    $tlat=(float)$inc['lat']+$km*cos($ang)/111.0;
                    $tlng=(float)$inc['lng']+$km*sin($ang)/(111.0*cos(deg2rad((float)$inc['lat'])));
                    $pdo->prepare('UPDATE pcr_incidents SET search_active=1,target_known=0,last_seen_lat=NULL,last_seen_lng=NULL,target_lat=?,target_lng=?,status="accepted" WHERE id=?')
                        ->execute([$tlat,$tlng,$inc['id']]);
                    $inc['search_active']=1; $inc['status']='accepted';
                    radio($pdo,(int)$shift['id'],$inc['npc_nick'],'Vyhlašuji pátrání k události #'.$inc['id'].', všechny hlídky pozor!',$gm);
                }
                continue;
            }
            if ($inc['type']==='alcohol_check') continue; // kontrolu drží dopravka, NPC tam nikoho neposílá
            $tlat=($inc['search_active'] && $inc['last_seen_lat']!==null)?(float)$inc['last_seen_lat']:(float)$inc['lat'];
            $tlng=($inc['search_active'] && $inc['last_seen_lng']!==null)?(float)$inc['last_seen_lng']:(float)$inc['lng'];
            // Prohledávající hlídka: na zahlédnutí vyrazit, jinak prohledávat dál.
            $searching=array_filter($assigned,fn($u)=>$u['status']==='searching' && $gm>=(float)$u['move_end']);
            if ($searching && $inc['search_active']) {
                $u=array_values($searching)[0];
                if ($inc['target_known']) {
                    moveUnit($pdo,$u,$tlat,$tlng,$gm,'enroute',(int)$inc['id'],$weather,false);
                    radio($pdo,(int)$shift['id'],$inc['npc_nick'],$u['callsign'].' vyráží na poslední zahlédnutí u události #'.$inc['id'].'.',$gm);
                } else {
                    $ang=deg2rad(mt_rand(0,359)); $km=mt_rand(3,14)/10;
                    moveUnit($pdo,$u,$tlat+$km*cos($ang)/111.0,
                        $tlng+$km*sin($ang)/(111.0*cos(deg2rad($tlat))),$gm,'searching',(int)$inc['id'],$weather,false);
                }
                continue;
            }
            if (!$assigned && $inc['status']!=='incoming' && $age>2) {
                // Jedna nejbližší vhodná jednotka; z hráčova okresu jen
                // po jeho potvrzení v bočním okně, nikdy všechny z kraje.
                $cands=unitCandidates($pdo,(int)$shift['id'],$inc,['oop','dopravka'],$gm,'posily');
                $unit=$cands[0]??null;
                if ($unit) {
                    dispatchWithConsent($pdo,$shift,$inc,$unit,'posily',$inc['npc_nick'],null,$gm);
                } elseif (!$inc['npc_warned']) {
                    $pdo->prepare('UPDATE pcr_incidents SET npc_warned=1 WHERE id=?')->execute([$inc['id']]);
                    radio($pdo,(int)$shift['id'],$inc['npc_nick'],'K události #'.$inc['id'].' teď nemám volnou hlídku, čekám na uvolnění.',$gm);
                }
                continue;
            }
            // Žádost hlídky o posily v NPC okrese vyřídí NPC dispečer sám.
            if ($inc['backup_requested'] && $gm-(float)$inc['backup_requested_min']>2) {
                $cands=unitCandidates($pdo,(int)$shift['id'],$inc,['oop','dopravka'],$gm,'posily');
                $unit=$cands[0]??null;
                if ($unit) {
                    $r=dispatchWithConsent($pdo,$shift,$inc,$unit,'posily',$inc['npc_nick'],null,$gm);
                    if ($r==='sent')
                        $pdo->prepare('UPDATE pcr_incidents SET backup_requested=0 WHERE id=?')->execute([$inc['id']]);
                }
            }
            // Specialista na místo, když ho událost potřebuje a je volný.
            // Jedna jednotka, z hráčova okresu jen po potvrzení.
            if ($inc['status']==='onscene' && $inc['need_specialist']) {
                $has=false; foreach($assigned as $u) if ($u['type']===$inc['need_specialist']) $has=true;
                if (!$has) {
                    $cands=unitCandidates($pdo,(int)$shift['id'],$inc,[$inc['need_specialist']],$gm,$inc['need_specialist']);
                    if ($cands) dispatchWithConsent($pdo,$shift,$inc,$cands[0],$inc['need_specialist'],$inc['npc_nick'],null,$gm);
                }
            }
            // Drogová akce: kriminalisté si žádají zásahovku a pořádkovou
            // na zajištění okolí (každou jednu, s potvrzením hráče).
            if ($inc['type']==='drugs' && $inc['status']==='onscene') {
                foreach (['zasahovka','poradkova'] as $needType) {
                    $has=false; foreach($assigned as $u) if ($u['type']===$needType) $has=true;
                    if (!$has) {
                        $cands=unitCandidates($pdo,(int)$shift['id'],$inc,[$needType],$gm,$needType);
                        if ($cands) dispatchWithConsent($pdo,$shift,$inc,$cands[0],$needType,$inc['npc_nick'],null,$gm);
                    }
                }
            }
        }
    }
    // Vyřešení událostí na místě (jednotky jedním dotazem, ne N+1).
    $s=$pdo->prepare('SELECT * FROM pcr_incidents WHERE shift_id=? AND status="onscene"'); $s->execute([$shift['id']]);
    $onsceneIncs=$s->fetchAll();
    if ($onsceneIncs) {
        $uq=$pdo->prepare("SELECT * FROM pcr_units WHERE shift_id=? AND status='onscene' AND incident_id IS NOT NULL");
        $uq->execute([$shift['id']]);
        $byIncident=[];
        foreach($uq->fetchAll() as $u) $byIncident[(int)$u['incident_id']][]=$u;
        foreach($onsceneIncs as $inc){
            if ($inc['type']==='alcohol_check') continue; // kontrola běží, dokud ji někdo neukončí
            $units=array_filter($byIncident[(int)$inc['id']]??[],
                fn($u)=>!in_array($u['type'],['zzs','hzs'],true));
            if (!$units) continue;
            if ($inc['type']==='road_check' && !$inc['checked'] && $gm-(float)$inc['created_min']<20) continue;
            if ($inc['search_active']) {
                $atTarget=false;
                foreach($units as $u) if (distKm((float)$u['lat'],(float)$u['lng'],
                    (float)$inc['target_lat'],(float)$inc['target_lng'])<=1.2) $atTarget=true;
                if (!$atTarget) continue;
                $need=2;
            } else {
                $need=(float)$inc['resolve_after'];
                if ($inc['need_specialist']) {
                    $has=false;
                    foreach($units as $u) if ($u['type']===$inc['need_specialist']) $has=true;
                    if (!$has) $need*=1.8;
                }
            }
            if ($gm-(float)$inc['onscene_min']>=$need) resolveIncident($pdo,$shift,$inc,$gm);
        }
    }
    // nové hovory: exponenciální (Poissonův proces) interval — ve dne
    // průměr 8 herních minut, v noci 15 (při rychlosti 1 je 1 herní
    // minuta = 3 reálné sekundy). Okresy drží NPC dispečeři, takže kraj
    // snese znatelně víc hovorů a hráč v menším okrese má co dělat.
    // Rozptyl je velký: občas dlouhé ticho, občas několik událostí
    // krátce po sobě, žádný pevný rytmus. Více lidských operačních
    // v multiplayeru = o něco častěji (NPC se do počtu nepočítají).
    // Žádný strop aktivních událostí — celý kraj jede, jak hovory chodí.
    if ($gm>=(float)$shift['next_incident_min']) {
        $players=$pdo->prepare('SELECT COUNT(*) FROM pcr_shift_players WHERE shift_id=? AND is_npc=0');
        $players->execute([$shift['id']]);
        $np=max(1,(int)$players->fetchColumn());
        spawnIncident($pdo,$shift);
        $hour=((int)floor($gm/60))%24;
        $night=$hour>=22||$hour<6;
        $mean=($night?15.0:8.0)/(1+0.35*($np-1));
        $u=mt_rand(0,mt_getrandmax()-1)/mt_getrandmax(); // [0,1)
        $gap=-$mean*log(1.0-$u);
        $pdo->prepare('UPDATE pcr_shifts SET next_incident_min=? WHERE id=?')->execute([$gm+$gap,$shift['id']]);
        $shift['next_incident_min']=$gm+$gap;
    }
    return $shift;
}
// Výsledek lustrace na alkoholové kontrole: čistý/pokuta = další řidič
// za pár minut; opilý řidič / hledaná osoba / kradené auto = zadržení
// a automatická eskorta na nejbližší OOP, kontrola tím končí.
function handleAlcoholCheckResult(PDO $pdo, array $shift, array $inc, string $result, float $gm): void {
    $labels=['stolen'=>'VOZIDLO V PÁTRÁNÍ – kradené','wanted_person'=>'OSOBA V PÁTRÁNÍ',
        'driving_ban'=>'ZÁKAZ ŘÍZENÍ','fine'=>'POKUTA – dopravní přestupek',
        'drunk_driver'=>'OPILÝ ŘIDIČ – zadržen','clean'=>'Bez záznamu – čisté'];
    radio($pdo,(int)$shift['id'],'Lustrace',($inc['plate']?:$inc['person']).': '.($labels[$result]??$result).'.',$gm);
    $q=$pdo->prepare("SELECT * FROM pcr_units WHERE incident_id=? AND status='checkpoint' LIMIT 1");
    $q->execute([$inc['id']]); $cu=$q->fetch();
    if (in_array($result,['drunk_driver','wanted_person','stolen'],true)) {
        $pts=$result==='drunk_driver'?200:220;
        $pdo->prepare('UPDATE pcr_incidents SET status="resolved",checked=1,check_requested=0 WHERE id=?')->execute([$inc['id']]);
        $pdo->prepare('UPDATE pcr_shifts SET score=score+?,resolved=resolved+1 WHERE id=?')->execute([$pts,$shift['id']]);
        if ($inc['owner_id']) $pdo->prepare('UPDATE pcr_shift_players SET score=score+?,resolved=resolved+1 WHERE shift_id=? AND user_id=?')
            ->execute([$pts,$shift['id'],$inc['owner_id']]);
        radio($pdo,(int)$shift['id'],'Operační středisko',
            'Alkoholová kontrola #'.$inc['id'].': řidič zadržen. +'.$pts.' bodů.',$gm);
        if ($cu) {
            $best=null;$bestD=1e9;
            foreach (readCsv(__DIR__.'/../data/pcr_msk_stanice.csv') as $st) {
                $d=distKm((float)$inc['lat'],(float)$inc['lng'],(float)$st['lat'],(float)$st['lng']);
                if ($d<$bestD) { $bestD=$d; $best=$st; }
            }
            if ($best) {
                $pdo->prepare('UPDATE pcr_units SET escort_to=? WHERE id=?')->execute([$best['nazev'],$cu['id']]);
                radio($pdo,(int)$shift['id'],$cu['callsign'],'Zadrženou osobu vezeme na '.$best['nazev'].'.',$gm);
                moveUnit($pdo,$cu,(float)$best['lat'],(float)$best['lng'],$gm,'escort',(int)$inc['id'],$shift['weather'] ?? 'clear',false);
            }
        }
        return;
    }
    if ($result==='fine' || $result==='driving_ban') {
        $pdo->prepare('UPDATE pcr_shifts SET score=score+40 WHERE id=?')->execute([$shift['id']]);
        if ($inc['owner_id']) $pdo->prepare('UPDATE pcr_shift_players SET score=score+40 WHERE shift_id=? AND user_id=?')
            ->execute([$shift['id'],$inc['owner_id']]);
    }
    // Další řidič za pár herních minut.
    $pdo->prepare('UPDATE pcr_incidents SET checked=0,check_requested=0,plate=NULL,person=NULL,check_result=NULL,next_event_min=? WHERE id=?')
        ->execute([$gm+mt_rand(4,10),$inc['id']]);
}
function catalogOpts(string $type): array {
    foreach (incidentCatalog() as $row) if ($row[0]===$type) return $row[11]??[];
    return [];
}
function resolveIncident(PDO $pdo, array $shift, array $inc, float $gm): void {
    $pdo->prepare('UPDATE pcr_incidents SET status="resolved",search_active=0,backup_requested=0,check_requested=0 WHERE id=?')->execute([$inc['id']]);
    $pts=(int)$inc['points'];
    if ($inc['type']==='drugs') {
        if (($inc['outcome']??'')==='fail') {
            $pts=80;
            radio($pdo,(int)$shift['id'],'Kriminalisté','Tip na drogy u události #'.$inc['id'].' nevyšel, na místě se nic nenašlo.',$gm);
        } elseif (($inc['outcome']??'')==='big') {
            $pts+=300;
            radio($pdo,(int)$shift['id'],'Kriminalisté','U události #'.$inc['id'].' zajištěno větší množství drog a peněz. Bonus +300 bodů.',$gm);
        } else {
            radio($pdo,(int)$shift['id'],'Kriminalisté','Drogová akce #'.$inc['id'].' dokončena, zajištěny drogy a zadržené osoby.',$gm);
        }
    }
    if ($inc['type']==='lost_wallet')
        radio($pdo,(int)$shift['id'],'Operační středisko','Peněženka a doklady z události #'.$inc['id'].' předány majiteli.',$gm);
    $pdo->prepare('UPDATE pcr_shifts SET score=score+?,resolved=resolved+1 WHERE id=?')->execute([$pts,$shift['id']]);
    if ($inc['owner_id']) $pdo->prepare('UPDATE pcr_shift_players SET score=score+?,resolved=resolved+1 WHERE shift_id=? AND user_id=?')
        ->execute([$pts,$shift['id'],$inc['owner_id']]);
    radio($pdo,(int)$shift['id'],'Operační středisko','Událost #'.$inc['id'].' ('.$inc['title'].') vyřešena. +'.$pts.' bodů.',$gm);
    $s=$pdo->prepare('SELECT * FROM pcr_units WHERE incident_id=?'); $s->execute([$inc['id']]);
    $units=$s->fetchAll();
    // Eskorta automaticky: když hlídka na místě zadržela osobu, sama ji
    // odveze na nejbližší OOP a vrátí se – hráč nic nemačká, žádná
    // tlačítka na místě, hlídky mají vlastní vůli.
    $opts=catalogOpts((string)$inc['type']);
    $detained=!empty($opts['detained'])
        || ($inc['checked'] && in_array($inc['check_result'],['wanted_person','stolen','drunk_driver'],true));
    if ($inc['type']==='drugs' && ($inc['outcome']??'')==='fail') $detained=false;
    $escortUnit=null;
    if ($detained) {
        foreach ($units as $u)
            if (in_array($u['type'],['oop','dopravka','poradkova'],true) && $u['status']==='onscene')
                { $escortUnit=$u; break; }
    }
    foreach($units as $u) {
        if ($escortUnit && (int)$u['id']===(int)$escortUnit['id']) {
            // Nejbližší OOP k místu události.
            $best=null;$bestD=1e9;
            foreach (readCsv(__DIR__.'/../data/pcr_msk_stanice.csv') as $st) {
                $d=distKm((float)$inc['lat'],(float)$inc['lng'],(float)$st['lat'],(float)$st['lng']);
                if ($d<$bestD) { $bestD=$d; $best=$st; }
            }
            if ($best) {
                $pdo->prepare('UPDATE pcr_units SET escort_to=? WHERE id=?')->execute([$best['nazev'],$u['id']]);
                $u['escort_to']=$best['nazev'];
                radio($pdo,(int)$shift['id'],$u['callsign'],
                    'Zadrženou osobu vezeme na '.$best['nazev'].'.',$gm);
                moveUnit($pdo,$u,(float)$best['lat'],(float)$best['lng'],$gm,'escort',(int)$inc['id'],$shift['weather'] ?? 'clear',false);
                continue;
            }
        }
        moveUnit($pdo,$u,(float)$u['home_lat'],(float)$u['home_lng'],$gm,'returning',null,$shift['weather'] ?? 'clear',false);
    }
}
function getShift(PDO $pdo,int $id): ?array { $s=$pdo->prepare('SELECT * FROM pcr_shifts WHERE id=?'); $s->execute([$id]); return $s->fetch()?:null; }
function requirePlayer(PDO $pdo,int $shiftId,int $userId): array {
    $s=$pdo->prepare('SELECT * FROM pcr_shift_players WHERE shift_id=? AND user_id=?'); $s->execute([$shiftId,$userId]);
    $p=$s->fetch(); if(!$p) out(['ok'=>false,'error'=>'not_in_shift'],403);
    if (time()-strtotime((string)$p['last_seen'])>20)
        $pdo->prepare('UPDATE pcr_shift_players SET last_seen=NOW() WHERE shift_id=? AND user_id=?')->execute([$shiftId,$userId]);
    return $p;
}

// Výpis z registrů pro lustraci: řádky registrů, zeleně negativní,
// červeně nález. U osoby ROB/PATROS/registr řidičů/CIS, u auta
// PATRMV/registr vozidel (+ PATROS/řidiči podle nálezu).
function registryReport(array $i, string $subject, string $result): array {
    $neg=fn(string $code)=>['code'=>$code,'status'=>'negative','detail'=>'negative'];
    $hit=fn(string $code,string $detail)=>['code'=>$code,'status'=>'hit','detail'=>$detail];
    if ($subject==='person') {
        $rows=[$neg('ROB'),
            $result==='wanted_person' ? $hit('PATROS','wanted_person') : $neg('PATROS'),
            $result==='driving_ban' ? $hit('DRIVERS','driving_ban')
                : ($result==='drunk_driver' ? $hit('DRIVERS','drunk_driver')
                : ($result==='fine' ? $hit('DRIVERS','fine') : $neg('DRIVERS'))),
            $neg('CIS')];
        if ($result==='stolen') $rows[1]=$hit('PATROS','wanted_person');
        return $rows;
    }
    $rows=[
        $result==='stolen' ? $hit('PATRMV','stolen') : $neg('PATRMV'),
        $result==='stolen' ? $hit('VEHICLES','stolen') : $neg('VEHICLES')];
    if ($result==='wanted_person') $rows[]=$hit('PATROS','wanted_person');
    if ($result==='driving_ban') $rows[]=$hit('DRIVERS','driving_ban');
    if ($result==='drunk_driver') $rows[]=$hit('DRIVERS','drunk_driver');
    if ($result==='fine') $rows[]=$hit('DRIVERS','fine');
    return $rows;
}

// ---------- akce ----------
$action=$_GET['action']??'me'; $b=body();
try {
if ($action==='me') {
    $u=uid()?requireUser($pdo):null;
    out(['ok'=>true,'user'=>$u,'csrf'=>csrf(),'districts'=>DISTRICTS]);
}
if ($action==='register') {
    checkCsrf($b); rate($pdo,'register',5,60);
    $nick=trim((string)($b['nick']??'')); $email=trim((string)($b['email']??'')); $pass=(string)($b['password']??'');
    if (!preg_match('/^[\p{L}0-9_.-]{3,40}$/u',$nick) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<8)
        out(['ok'=>false,'error'=>'invalid_input'],422);
    $hash=password_hash($pass, defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_BCRYPT);
    try {
        $pdo->prepare('INSERT INTO pcr_users(nick,email,pass_hash,verified) VALUES(?,?,?,1)')
            ->execute([$nick,$email,$hash]);
    } catch (PDOException $e) { out(['ok'=>false,'error'=>'nick_or_email_taken'],409); }
    session_regenerate_id(true); $_SESSION['uid']=(int)$pdo->lastInsertId(); $_SESSION['csrf']=bin2hex(random_bytes(16));
    out(['ok'=>true,'csrf'=>csrf(),'nick'=>$nick]);
}
if ($action==='verify') {
    checkCsrf($b); rate($pdo,'verify',10,30);
    $email=trim((string)($b['email']??'')); $code=trim((string)($b['code']??''));
    $s=$pdo->prepare('SELECT * FROM pcr_users WHERE email=?'); $s->execute([$email]); $u=$s->fetch();
    if (!$u || !$u['verify_code_hash'] || strtotime($u['verify_expires'])<time() || !hash_equals($u['verify_code_hash'],hash('sha256',$code)))
        out(['ok'=>false,'error'=>'bad_code'],422);
    $pdo->prepare('UPDATE pcr_users SET verified=1,verify_code_hash=NULL WHERE id=?')->execute([$u['id']]);
    session_regenerate_id(true); $_SESSION['uid']=(int)$u['id']; $_SESSION['csrf']=bin2hex(random_bytes(16));
    out(['ok'=>true,'csrf'=>csrf()]);
}
if ($action==='resend') {
    checkCsrf($b); rate($pdo,'resend',3,60);
    $email=trim((string)($b['email']??''));
    $s=$pdo->prepare('SELECT id FROM pcr_users WHERE email=? AND verified=0'); $s->execute([$email]);
    if ($s->fetch()) { $code=str_pad((string)mt_rand(0,999999),6,'0',STR_PAD_LEFT);
        $pdo->prepare('UPDATE pcr_users SET verify_code_hash=?,verify_expires=DATE_ADD(NOW(),INTERVAL 30 MINUTE) WHERE email=?')
            ->execute([hash('sha256',$code),$email]); sendMailCode($email,$code); }
    out(['ok'=>true]);
}
if ($action==='login') {
    checkCsrf($b); rate($pdo,'login',10,15);
    $login=trim((string)($b['login']??'')); $pass=(string)($b['password']??'');
    $s=$pdo->prepare('SELECT * FROM pcr_users WHERE nick=? OR email=?'); $s->execute([$login,$login]); $u=$s->fetch();
    if (!$u || !password_verify($pass,$u['pass_hash'])) out(['ok'=>false,'error'=>'bad_login'],401);
    session_regenerate_id(true); $_SESSION['uid']=(int)$u['id']; $_SESSION['csrf']=bin2hex(random_bytes(16));
    out(['ok'=>true,'csrf'=>csrf(),'nick'=>$u['nick']]);
}
if ($action==='logout') { checkCsrf($b); $_SESSION=[]; session_destroy(); out(['ok'=>true]); }
if ($action==='leaderboard') {
    $rows=$pdo->query('SELECT nick,total_score,shifts_played,incidents_resolved FROM pcr_users WHERE verified=1 ORDER BY total_score DESC LIMIT 20')->fetchAll();
    out(['ok'=>true,'rows'=>$rows]);
}
if ($action==='tick_all') {
    session_write_close();
    // Jen směny, kde byl hráč nedávno online – opuštěné směny nejedou
    // donekonečna a nespotřebovávají OSRM trasy.
    foreach($pdo->query('SELECT s.* FROM pcr_shifts s WHERE s.status="active"
        AND EXISTS (SELECT 1 FROM pcr_shift_players p WHERE p.shift_id=s.id
                    AND p.last_seen > NOW() - INTERVAL 10 MINUTE)')->fetchAll() as $sh) tickShift($pdo,$sh,true);
    out(['ok'=>true]);
}
$u=requireUser($pdo);
session_write_close(); // poll/akce se navzájem neblokují na session zámku
if ($action==='profile') {
    $badges=[];
    if ($u['incidents_resolved']>=1) $badges[]='first_case';
    if ($u['incidents_resolved']>=25) $badges[]='experienced';
    if ($u['incidents_resolved']>=100) $badges[]='veteran';
    if ($u['total_score']>=5000) $badges[]='top_operator';
    if ($u['shifts_played']>=10) $badges[]='shift_regular';
    out(['ok'=>true,'user'=>$u,'badges'=>$badges]);
}
if ($action==='my_shifts') {
    $s=$pdo->prepare('SELECT s.*,p.district,p.is_host,p.score AS my_score FROM pcr_shifts s JOIN pcr_shift_players p ON p.shift_id=s.id WHERE p.user_id=? AND s.status="active" ORDER BY s.id DESC');
    $s->execute([$u['id']]); out(['ok'=>true,'shifts'=>$s->fetchAll()]);
}
if ($action==='create_shift') {
    checkCsrf($b);
    $season=in_array($b['season']??'',['spring','summer','autumn','winter'],true)?$b['season']:'autumn';
    $wmode=($b['weather_mode']??'')==='fixed'?'fixed':'dynamic';
    $weather=in_array($b['weather']??'',['clear','rain','storm','snow','ice','fog'],true)?$b['weather']:'clear';
    $district=in_array($b['district']??'',DISTRICTS,true)?$b['district']:'Ostrava';
    $startHour=max(0,min(23,(int)($b['start_hour']??8)));
    $startDow=max(1,min(7,(int)($b['start_dow']??5))); // výchozí pátek (alkoholové kontroly)
    do { $code=strtoupper(substr(bin2hex(random_bytes(4)),0,6));
         $s=$pdo->prepare('SELECT COUNT(*) FROM pcr_shifts WHERE invite_code=?'); $s->execute([$code]); } while($s->fetchColumn());
    $gm=$startHour*60;
    // Rychlost 1 = 1 herní minuta za 3 reálné sekundy (20×), aby dojezdy
    // po silnicích vypadaly přirozeně; hráč si může zrychlit v UI.
    $pdo->prepare('INSERT INTO pcr_shifts(host_id,invite_code,season,weather_mode,weather,game_min,speed,next_incident_min,start_dow) VALUES(?,?,?,?,?,?,1,?,?)')
        ->execute([$u['id'],$code,$season,$wmode,$weather,$gm,$gm+1,$startDow]);
    $id=(int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO pcr_shift_players(shift_id,user_id,district,is_host) VALUES(?,?,?,1)')->execute([$id,$u['id'],$district]);
    seedUnits($pdo,$id,(float)$gm);
    ensureNpcDispatchers($pdo,$id);
    radio($pdo,$id,'Operační středisko','Směna zahájena. Okres '.$district.', roční období '.$season.', počasí '.$weather.'.',(float)$gm);
    out(['ok'=>true,'shift_id'=>$id,'invite_code'=>$code]);
}
if ($action==='join_shift') {
    checkCsrf($b); rate($pdo,'join',20,60);
    $code=strtoupper(trim((string)($b['invite_code']??'')));
    $s=$pdo->prepare('SELECT * FROM pcr_shifts WHERE invite_code=? AND status="active"'); $s->execute([$code]); $shift=$s->fetch();
    if (!$shift) out(['ok'=>false,'error'=>'bad_invite'],404);
    $s=$pdo->prepare('SELECT district FROM pcr_shift_players WHERE shift_id=? AND is_npc=0'); $s->execute([$shift['id']]);
    $taken=array_column($s->fetchAll(),'district');
    $district=in_array($b['district']??'',DISTRICTS,true)?$b['district']:null;
    if (!$district || in_array($district,$taken,true)) {
        $free=array_values(array_diff(DISTRICTS,$taken)); $district=$free[0]??DISTRICTS[mt_rand(0,5)];
    }
    // Skutečný hráč nahradí NPC dispečera ve svém okrese.
    $pdo->prepare('DELETE FROM pcr_shift_players WHERE shift_id=? AND district=? AND is_npc=1')
        ->execute([$shift['id'],$district]);
    $pdo->prepare('INSERT INTO pcr_shift_players(shift_id,user_id,district) VALUES(?,?,?) ON DUPLICATE KEY UPDATE district=VALUES(district)')
        ->execute([$shift['id'],$u['id'],$district]);
    radio($pdo,(int)$shift['id'],'Operační středisko',$u['nick'].' se připojil/a, okres '.$district.'.',(float)$shift['game_min']);
    out(['ok'=>true,'shift_id'=>(int)$shift['id'],'district'=>$district]);
}
// akce v rámci směny
$shiftId=(int)($b['shift_id']??$_GET['shift_id']??0);
$shift=getShift($pdo,$shiftId); if(!$shift) out(['ok'=>false,'error'=>'shift_not_found'],404);
$player=requirePlayer($pdo,$shiftId,(int)$u['id']);
$shift=tickShift($pdo,$shift); $gm=(float)$shift['game_min'];
if ($action==='state') {
    $q=function(string $sql) use($pdo,$shiftId){$s=$pdo->prepare($sql);$s->execute([$shiftId]);return $s->fetchAll();};
    $incidents=$q('SELECT id,type,title,description,title_en,description_en,detail_json,city,district,lat,lng,priority,status,plate,person,witness,car_color,car_model,checked,check_requested,check_requested_by,backup_requested,backup_requested_by,media_state,search_active,target_known,last_seen_lat,last_seen_lng FROM pcr_incidents WHERE shift_id=? AND status IN ("incoming","accepted","dispatched","onscene") ORDER BY priority,created_min');
    foreach($incidents as &$i){
        // Skrytý cíl pátrání se klientovi nikdy neposílá, jen poslední zahlédnutí.
        foreach (['lat','lng','last_seen_lat','last_seen_lng'] as $f)
            if ($i[$f]!==null) $i[$f]=round((float)$i[$f],6);
    }
    unset($i);
    // Trasy jednotek se posílají jen při změně (klient si je pamatuje podle
    // move_start) – dřív šlo každé 3 s 65+ KB, teď poll chodí každou sekundu.
    $known=is_array($b['route_sigs']??null)?$b['route_sigs']:[];
    $meId=(int)$u['id']; // $u se níže přepíše v cyklu jednotek
    $units=$q('SELECT id,type,callsign,district,lat,lng,move_start,move_end,status,incident_id,pend_status,escort_to,route_json FROM pcr_units WHERE shift_id=? ORDER BY type,callsign');
    foreach($units as &$u){
        $u['lat']=round((float)$u['lat'],6); $u['lng']=round((float)$u['lng'],6);
        $u['move_start']=round((float)$u['move_start'],3); $u['move_end']=round((float)$u['move_end'],3);
        if (($known[(string)$u['id']]??null)===(string)$u['move_start']) unset($u['route_json']);
    }
    unset($u);
    out(['ok'=>true,'shift'=>$shift,'me'=>$player,
      'players'=>$q('SELECT p.*,u.nick FROM pcr_shift_players p JOIN pcr_users u ON u.id=p.user_id WHERE p.shift_id=?'),
      'units'=>$units,
      'incidents'=>$incidents,
      'radio'=>array_reverse($q('SELECT * FROM pcr_radio WHERE shift_id=? ORDER BY id DESC LIMIT 40')),
      'chat'=>array_reverse($q('SELECT * FROM pcr_chat WHERE shift_id=? ORDER BY id DESC LIMIT 30')),
      'support_requests'=>array_map(function($r){$r['detail_json']=null;return $r;},
        (function() use($pdo,$shiftId,$meId){$s=$pdo->prepare(
          "SELECT r.id,r.incident_id,r.unit_id,r.kind,r.from_nick,r.from_district,r.created_min,
                  i.title,i.title_en,i.city,i.priority,u.callsign,u.type AS unit_type,u.district AS unit_district
           FROM pcr_support_requests r
           JOIN pcr_incidents i ON i.id=r.incident_id
           JOIN pcr_units u ON u.id=r.unit_id
           WHERE r.shift_id=? AND r.to_user_id=? AND r.status='pending' ORDER BY r.id");
          $s->execute([$shiftId,$meId]);return $s->fetchAll();})())]);
}
checkCsrf($b);
$incidentId=(int)($b['incident_id']??0);
$getIncident=function() use($pdo,$incidentId,$shiftId){
    $s=$pdo->prepare('SELECT * FROM pcr_incidents WHERE id=? AND shift_id=?');$s->execute([$incidentId,$shiftId]);
    $i=$s->fetch(); if(!$i) out(['ok'=>false,'error'=>'incident_not_found'],404); return $i; };
if ($action==='accept') { $i=$getIncident();
    $pdo->prepare('UPDATE pcr_incidents SET status="accepted",owner_id=? WHERE id=?')->execute([$u['id'],$incidentId]);
    radio($pdo,$shiftId,$u['nick'],'Přijímám událost #'.$incidentId.' ('.$i['title'].').',$gm); out(['ok'=>true]); }
if ($action==='close_fake') { $i=$getIncident();
    if (!$i['is_fake']) out(['ok'=>false,'error'=>'not_fake','message'=>'Tohle není falešný hovor, pošli hlídku.'],422);
    $pdo->prepare('UPDATE pcr_incidents SET status="closed" WHERE id=?')->execute([$incidentId]);
    $pdo->prepare('UPDATE pcr_shifts SET score=score+50 WHERE id=?')->execute([$shiftId]);
    $pdo->prepare('UPDATE pcr_shift_players SET score=score+50 WHERE shift_id=? AND user_id=?')->execute([$shiftId,$u['id']]);
    radio($pdo,$shiftId,$u['nick'],'Událost #'.$incidentId.' vyhodnocena jako falešný hovor. +50 bodů.',$gm); out(['ok'=>true]); }
if ($action==='dispatch') { $i=$getIncident(); $unitId=(int)($b['unit_id']??0);
    $s=$pdo->prepare('SELECT * FROM pcr_units WHERE id=? AND shift_id=?');$s->execute([$unitId,$shiftId]);$unit=$s->fetch();
    if(!$unit) out(['ok'=>false,'error'=>'unit_not_found'],404);
    // Hlídka na místě / prohledávající u téže události jde vždy znovu
    // vyslat (pátrání), nikdy nezůstane zaseknutá bez ovládání.
    $recallFromCheckpoint=false;
    if (in_array($unit['status'],['checkpoint','onscene'],true)
        && (int)($unit['incident_id']??0)!==$incidentId && !empty($unit['incident_id'])) {
        $cq=$pdo->prepare('SELECT type FROM pcr_incidents WHERE id=?'); $cq->execute([$unit['incident_id']]);
        $recallFromCheckpoint=in_array($cq->fetchColumn(),['alcohol_check','road_check'],true);
    }
    if($unit['status']==='enroute'
       || (in_array($unit['status'],['onscene','searching','checkpoint'],true)
           && (int)($unit['incident_id']??0)!==$incidentId && !$recallFromCheckpoint))
        out(['ok'=>false,'error'=>'unit_busy'],409);
    if ($recallFromCheckpoint) closeCheckpointIfAny($pdo,$unit,$gm);
    $tlat=($i['search_active'] && $i['last_seen_lat']!==null)?(float)$i['last_seen_lat']:(float)$i['lat'];
    $tlng=($i['search_active'] && $i['last_seen_lng']!==null)?(float)$i['last_seen_lng']:(float)$i['lng'];
    $res=moveUnit($pdo,$unit,$tlat,$tlng,$gm,'enroute',$incidentId,$shift['weather'],true);
    if (!$res) out(['ok'=>true,'waiting_route'=>true,
        'message'=>'Trasu po silnicích se nepodařilo získat, hlídka čeká na místě a zkouší to znovu.']);
    $pdo->prepare('UPDATE pcr_incidents SET status=IF(status="incoming","dispatched",status) WHERE id=?')->execute([$incidentId]);
    radio($pdo,$shiftId,$u['nick'],$unit['callsign'].' vyslána na událost #'.$incidentId
        .' (po silnici '.number_format($res['km'],1,',',' ').' km, dojezd cca '.max(1,(int)round($res['eta_min'])).' min).',$gm);
    out(['ok'=>true,'route_km'=>$res['km'],'eta_min'=>$res['eta_min']]); }
if ($action==='support') { $i=$getIncident(); $kind=($b['kind']??'')==='HZS'?'HZS':'ZZS';
    // nejbližší reálná základna ZZS/HZS z dat
    $best=null;$bestD=1e9;
    if($kind==='HZS'){ foreach(readCsv(__DIR__.'/../data/hzs_msk_stanice.csv') as $st){
        $d=distKm((float)$i['lat'],(float)$i['lng'],(float)$st['lat'],(float)$st['lng']);
        if($d<$bestD){$bestD=$d;$best=['name'=>'HZS '.$st['nazev'],'lat'=>(float)$st['lat'],'lng'=>(float)$st['lng']];} } }
    else { foreach(readCsv(__DIR__.'/../data/stanice_vozidla_msk.csv') as $st){ if(($st['typ']??'')!=='stanice')continue;
        $d=distKm((float)$i['lat'],(float)$i['lng'],(float)$st['lat'],(float)$st['lng']);
        if($d<$bestD){$bestD=$d;$best=['name'=>'ZZS '.$st['nazev'],'lat'=>(float)$st['lat'],'lng'=>(float)$st['lng']];} } }
    if(!$best) out(['ok'=>false,'error'=>'no_base'],500);
    $pdo->prepare('INSERT INTO pcr_units(shift_id,type,callsign,district,home_name,home_lat,home_lng,lat,lng,from_lat,from_lng,to_lat,to_lng,move_start,move_end,status,incident_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$shiftId,strtolower($kind),$best['name'],$i['district'],$best['name'],$best['lat'],$best['lng'],$best['lat'],$best['lng'],$best['lat'],$best['lng'],$best['lat'],$best['lng'],$gm,$gm,'idle',$incidentId]);
    $uid2=(int)$pdo->lastInsertId();
    $s=$pdo->prepare('SELECT * FROM pcr_units WHERE id=?');$s->execute([$uid2]);$unit=$s->fetch();
    $res=moveUnit($pdo,$unit,(float)$i['lat'],(float)$i['lng'],$gm,'enroute',$incidentId,$shift['weather'],true);
    $pdo->prepare('UPDATE pcr_incidents SET support_sent=1 WHERE id=?')->execute([$incidentId]);
    radio($pdo,$shiftId,$u['nick'],'Vyžádána podpora '.$kind.': '.$best['name']
        .($res ? ' vyjíždí po silnici na událost #'.$incidentId.' (dojezd cca '.max(1,(int)round($res['eta_min'])).' min).'
               : ' čeká na trasu po silnicích na událost #'.$incidentId.'.'),$gm);
    out(['ok'=>true,'unit'=>$best['name'],'waiting_route'=>!$res]); }
if ($action==='check') { $i=$getIncident(); $query=strtoupper(trim((string)($b['query']??'')));
    $plate=strtoupper(str_replace(' ','',(string)$i['plate'])); $q=str_replace(' ','',$query);
    $personMatch=$i['person'] && mb_stripos($query,explode(' ',$i['person'])[1]??$i['person'])!==false;
    $plateMatch=$plate!=='' && $q===$plate;
    // Předmět lustrace: SPZ -> vozidlo, jméno -> osoba.
    $subject=$plateMatch ? 'vehicle' : ($personMatch ? 'person' : ($i['plate'] ? 'vehicle' : 'person'));
    $subjectLabel=$subject==='vehicle' ? ($i['plate']?:$query) : ($i['person']?:$query);
    if ($query!=='' && !$plateMatch && !$personMatch) {
        radio($pdo,$shiftId,'Lustrace','Dotaz „'.$query.'“ – bez záznamu / neshoduje se s událostí.',$gm);
        $guessSubject=preg_match('/^[0-9]/',$q) ? 'vehicle' : 'person';
        out(['ok'=>true,'result'=>'no_match','subject'=>$guessSubject,'subject_label'=>$query,
             'registries'=>registryReport($i,$guessSubject,'clean')]); }
    $result=$i['check_result']?:'clean';
    $labels=['stolen'=>'VOZIDLO V PÁTRÁNÍ – kradené','wanted_person'=>'OSOBA V PÁTRÁNÍ','driving_ban'=>'ZÁKAZ ŘÍZENÍ','fine'=>'POKUTA – dopravní přestupek','drunk_driver'=>'OPILÝ ŘIDIČ – zadržen','clean'=>'Bez záznamu – čisté'];
    if ($i['type']==='alcohol_check') {
        handleAlcoholCheckResult($pdo,$shift,$i,$result,$gm);
        out(['ok'=>true,'result'=>$result,'label'=>$labels[$result],'subject'=>$subject,
             'subject_label'=>$subjectLabel,'registries'=>registryReport($i,$subject,$result)]);
    }
    $pdo->prepare('UPDATE pcr_incidents SET checked=1,check_requested=0 WHERE id=?')->execute([$incidentId]);
    radio($pdo,$shiftId,'Lustrace',($i['plate']?:$i['person']?:$query).': '.$labels[$result].'.',$gm);
    if ($i['type']==='lost_wallet')
        radio($pdo,$shiftId,$u['nick'],'Majitel peněženky z události #'.$incidentId.' lustrován, doklady se předají majiteli.',$gm);
    if($result!=='clean'){ $pdo->prepare('UPDATE pcr_shift_players SET score=score+40 WHERE shift_id=? AND user_id=?')->execute([$shiftId,$u['id']]);
        $pdo->prepare('UPDATE pcr_shifts SET score=score+40 WHERE id=?')->execute([$shiftId]); }
    out(['ok'=>true,'result'=>$result,'label'=>$labels[$result],'subject'=>$subject,
         'subject_label'=>$subjectLabel,'registries'=>registryReport($i,$subject,$result)]); }
if ($action==='backup_send') { $i=$getIncident();
    // Jedno kliknutí v bočním okně: jedna nejbližší volná hlídka.
    // Z okresu jiného lidského hráče jede až po jeho potvrzení.
    $cands=unitCandidates($pdo,$shiftId,$i,['oop','dopravka'],$gm,'posily');
    $best=$cands[0]??null;
    if (!$best) out(['ok'=>true,'busy'=>true,
        'message'=>'Žádná volná hlídka k dispozici, žádost o posily zůstává v okně.']);
    $r=dispatchWithConsent($pdo,$shift,$i,$best,'posily',$u['nick'],(int)$u['id'],$gm);
    if ($r==='sent')
        $pdo->prepare('UPDATE pcr_incidents SET backup_requested=0 WHERE id=?')->execute([$incidentId]);
    $msg=$r==='pending'
        ? 'Žádost o '.$best['callsign'].' čeká na potvrzení kolegy z okresu '.$best['district'].'.'
        : 'Posily k události #'.$incidentId.': vysílám '.$best['callsign'].'.';
    out(['ok'=>true,'busy'=>$r!=='sent','pending'=>$r==='pending','unit'=>$best['callsign'],'message'=>$msg]); }
if ($action==='search_declare') { $i=$getIncident();
    if(!$i['checked']) out(['ok'=>false,'error'=>'check_first'],422);
    // Cíl je statický a skrytý kousek od místa události, dokud ho
    // svědek nebo hlídka v okolí nezahlédne.
    $ang=deg2rad(mt_rand(0,359)); $km=mt_rand(8,30)/10;
    $tlat=(float)$i['lat']+$km*cos($ang)/111.0;
    $tlng=(float)$i['lng']+$km*sin($ang)/(111.0*cos(deg2rad((float)$i['lat'])));
    $pdo->prepare('UPDATE pcr_incidents SET search_active=1,target_known=0,target_seen_min=0,last_seen_lat=NULL,last_seen_lng=NULL,target_lat=?,target_lng=?,target_move_min=?,target_route_json=NULL,target_move_start=0,target_move_end=0,status="accepted" WHERE id=?')
        ->execute([$tlat,$tlng,$gm,$incidentId]);
    radio($pdo,$shiftId,$u['nick'],'Vyhlašuji pátrání k události #'.$incidentId.' ('.($i['plate']?:$i['person']).'). Všechny hlídky pozor, hlaste zahlédnutí!',$gm);
    out(['ok'=>true]); }
if ($action==='unit_search') { $i=$getIncident(); $unitId=(int)($b['unit_id']??0);
    $s=$pdo->prepare('SELECT * FROM pcr_units WHERE id=? AND shift_id=?');$s->execute([$unitId,$shiftId]);$unit=$s->fetch();
    if(!$unit) out(['ok'=>false,'error'=>'unit_not_found'],404);
    if($unit['status']==='enroute') out(['ok'=>false,'error'=>'unit_busy'],409);
    $clat=$i['last_seen_lat']!==null?(float)$i['last_seen_lat']:(float)$i['lat'];
    $clng=$i['last_seen_lng']!==null?(float)$i['last_seen_lng']:(float)$i['lng'];
    $ang=deg2rad(mt_rand(0,359)); $km=mt_rand(3,14)/10;
    $tlat=$clat+$km*cos($ang)/111.0; $tlng=$clng+$km*sin($ang)/(111.0*cos(deg2rad($clat)));
    $res=moveUnit($pdo,$unit,$tlat,$tlng,$gm,'searching',$incidentId,$shift['weather'],true);
    radio($pdo,$shiftId,$u['nick'],$unit['callsign'].' prohledává okolí u události #'.$incidentId.'.',$gm);
    out(['ok'=>true,'waiting_route'=>!$res]); }
if ($action==='unit_return') { $unitId=(int)($b['unit_id']??0);
    $s=$pdo->prepare('SELECT * FROM pcr_units WHERE id=? AND shift_id=?');$s->execute([$unitId,$shiftId]);$unit=$s->fetch();
    if(!$unit) out(['ok'=>false,'error'=>'unit_not_found'],404);
    if($unit['status']==='enroute') out(['ok'=>false,'error'=>'unit_busy'],409);
    $res=moveUnit($pdo,$unit,(float)$unit['home_lat'],(float)$unit['home_lng'],$gm,'returning',null,$shift['weather'],true);
    radio($pdo,$shiftId,$u['nick'],$unit['callsign'].' se vrací na základnu.',$gm);
    out(['ok'=>true,'waiting_route'=>!$res]); }
if ($action==='npc_support') { $i=$getIncident();
    $kind=in_array($b['kind']??'',['posily','zasahovka','psovod','kriminaliste','poradkova'],true)?$b['kind']:'posily';
    $types=$kind==='posily'?['oop','dopravka']:[$kind];
    $labels=['posily'=>'posily','zasahovka'=>'zásahovku','psovod'=>'psovoda','kriminaliste'=>'kriminalisty','poradkova'=>'pořádkovou jednotku'];
    // Jedna nejbližší vhodná jednotka, nikdy všechny z kraje. Posily
    // mají přijet odjinud; z okresu jiného hráče jen po jeho potvrzení.
    $cands=unitCandidates($pdo,$shiftId,$i,$types,$gm,$kind);
    if ($kind==='posily')
        $cands=array_values(array_filter($cands,fn($x)=>$x['district']!==$player['district']));
    $best=$cands[0]??null;
    $npc=npcNameFor($pdo,$shiftId,$best['district']??$i['district']);
    if (!$best) {
        $msg='Žádost o '.$labels[$kind].' k události #'.$incidentId.': jednotka je právě obsazená, jakmile se uvolní, pošlu ji.';
        radio($pdo,$shiftId,$npc,$msg,$gm);
        out(['ok'=>true,'busy'=>true,'message'=>$msg]);
    }
    $owner=humanOfDistrict($pdo,$shiftId,(string)$best['district']);
    $requester=$owner && (int)$owner['user_id']!==(int)$u['id'] ? $u['nick'] : $npc;
    $r=dispatchWithConsent($pdo,$shift,$i,$best,$kind,$requester,(int)$u['id'],$gm);
    $msg=$r==='pending'
        ? 'Žádost o '.$best['callsign'].' čeká na potvrzení hráče z okresu '.$best['district'].'. Bez potvrzení jednotka nevyjede.'
        : 'Rozumím, vysílám '.$best['callsign'].' na událost #'.$incidentId.'.';
    out(['ok'=>true,'busy'=>$r!=='sent','pending'=>$r==='pending','unit'=>$best['callsign'],'message'=>$msg]); }
if ($action==='support_decide') {
    $reqId=(int)($b['request_id']??0); $approve=!empty($b['approve']);
    $s=$pdo->prepare("SELECT * FROM pcr_support_requests WHERE id=? AND shift_id=? AND to_user_id=? AND status='pending'");
    $s->execute([$reqId,$shiftId,$u['id']]); $req=$s->fetch();
    if (!$req) out(['ok'=>false,'error'=>'request_not_found'],404);
    $iq=$pdo->prepare('SELECT * FROM pcr_incidents WHERE id=?'); $iq->execute([$req['incident_id']]); $inc=$iq->fetch();
    $uq=$pdo->prepare('SELECT * FROM pcr_units WHERE id=?'); $uq->execute([$req['unit_id']]); $unit=$uq->fetch();
    if (!$approve) {
        $pdo->prepare("UPDATE pcr_support_requests SET status='rejected',decided_min=? WHERE id=?")->execute([$gm,$reqId]);
        radio($pdo,$shiftId,$u['nick'],'Nepovoluji vyslat '.($unit['callsign']??'jednotku')
            .' z mého okresu na událost #'.$req['incident_id'].', potřebuji ji tady.',$gm);
        out(['ok'=>true,'approved'=>false]);
    }
    if (!$inc || !$unit || !in_array($unit['status'],['patrol','idle','returning','checkpoint'],true)
        || in_array($inc['status'],['resolved','closed'],true)) {
        $pdo->prepare("UPDATE pcr_support_requests SET status='expired',decided_min=? WHERE id=?")->execute([$gm,$reqId]);
        out(['ok'=>true,'approved'=>false,'message'=>'Jednotka nebo událost už není k dispozici.']);
    }
    $pdo->prepare("UPDATE pcr_support_requests SET status='approved',decided_min=? WHERE id=?")->execute([$gm,$reqId]);
    radio($pdo,$shiftId,$u['nick'],'Povoluji vyslat '.$unit['callsign'].' z mého okresu na událost #'.$inc['id'].'.',$gm);
    closeCheckpointIfAny($pdo,$unit,$gm);
    $tlat=($inc['search_active'] && $inc['last_seen_lat']!==null)?(float)$inc['last_seen_lat']:(float)$inc['lat'];
    $tlng=($inc['search_active'] && $inc['last_seen_lng']!==null)?(float)$inc['last_seen_lng']:(float)$inc['lng'];
    $res=moveUnit($pdo,$unit,$tlat,$tlng,$gm,'enroute',(int)$inc['id'],$shift['weather'],true);
    $pdo->prepare('UPDATE pcr_incidents SET status=IF(status IN ("incoming","accepted"),"dispatched",status),backup_requested=0 WHERE id=?')
        ->execute([$inc['id']]);
    radio($pdo,$shiftId,$req['from_nick'],'Díky, vysílám '.$unit['callsign'].' na událost #'.$inc['id']
        .($res?' (po silnici '.number_format($res['km'],1,',',' ').' km, dojezd cca '.max(1,(int)round($res['eta_min'])).' min).'
              :', čeká na trasu po silnicích.'),$gm);
    out(['ok'=>true,'approved'=>true,'unit'=>$unit['callsign']]); }
if ($action==='transfer') { $i=$getIncident(); $to=(int)($b['to_user_id']??0);
    $s=$pdo->prepare('SELECT * FROM pcr_shift_players WHERE shift_id=? AND user_id=?');$s->execute([$shiftId,$to]);$tp=$s->fetch();
    if(!$tp) out(['ok'=>false,'error'=>'player_not_found'],404);
    $pdo->prepare('UPDATE pcr_incidents SET owner_id=?,district=? WHERE id=?')->execute([$to,$tp['district'],$incidentId]);
    radio($pdo,$shiftId,$u['nick'],'Předávám událost #'.$incidentId.' kolegovi (okres '.$tp['district'].').',$gm); out(['ok'=>true]); }
if ($action==='media') { $i=$getIncident(); $give=!empty($b['statement']);
    $pdo->prepare('UPDATE pcr_incidents SET media_state=? WHERE id=?')->execute([$give?'statement':'refused',$incidentId]);
    if($give){ $pdo->prepare('UPDATE pcr_shifts SET score=score+30 WHERE id=?')->execute([$shiftId]);
        $pdo->prepare('UPDATE pcr_shift_players SET score=score+30 WHERE shift_id=? AND user_id=?')->execute([$shiftId,$u['id']]); }
    radio($pdo,$shiftId,'Mluvčí PČR',$give?'Poskytnuto vyjádření médiím k události #'.$incidentId.'. +30 bodů.':'Média odkázána na pozdější tiskovou zprávu.',$gm);
    out(['ok'=>true]); }
if ($action==='chat') { $msg=trim((string)($b['message']??'')); if($msg==='') out(['ok'=>false],422);
    $pdo->prepare('INSERT INTO pcr_chat(shift_id,user_id,nick,message) VALUES(?,?,?,?)')->execute([$shiftId,$u['id'],$u['nick'],mb_substr($msg,0,500)]);
    out(['ok'=>true]); }
if ($action==='set_speed') { $speed=in_array((int)($b['speed']??2),[1,2,4,8,16],true)?(int)$b['speed']:2;
    $pdo->prepare('UPDATE pcr_shifts SET speed=? WHERE id=?')->execute([$speed,$shiftId]); out(['ok'=>true]); }
if ($action==='kick') { if(!$player['is_host']) out(['ok'=>false,'error'=>'host_only'],403);
    $to=(int)($b['user_id']??0);
    $pdo->prepare('DELETE FROM pcr_shift_players WHERE shift_id=? AND user_id=? AND is_host=0')->execute([$shiftId,$to]);
    out(['ok'=>true]); }
if ($action==='leave') { $pdo->prepare('DELETE FROM pcr_shift_players WHERE shift_id=? AND user_id=?')->execute([$shiftId,$u['id']]); out(['ok'=>true]); }
if ($action==='end_shift') {
    if(!$player['is_host'] && (int)$shift['host_id']!==(int)$u['id']) {
        // ne-hostitel jen odejde, směna běží dál
        $pdo->prepare('DELETE FROM pcr_shift_players WHERE shift_id=? AND user_id=?')->execute([$shiftId,$u['id']]);
        out(['ok'=>true,'left'=>true]);
    }
    $pdo->prepare('UPDATE pcr_shifts SET status="ended",ended_at=NOW() WHERE id=?')->execute([$shiftId]);
    $s=$pdo->prepare('SELECT * FROM pcr_shift_players WHERE shift_id=?');$s->execute([$shiftId]);$players=$s->fetchAll();
    foreach($players as $p) $pdo->prepare('UPDATE pcr_users SET total_score=total_score+?,shifts_played=shifts_played+1,incidents_resolved=incidents_resolved+? WHERE id=?')
        ->execute([$p['score'],$p['resolved'],$p['user_id']]);
    $grade=$shift['score']>=2000?'S':($shift['score']>=1200?'A':($shift['score']>=700?'B':($shift['score']>=300?'C':'D')));
    out(['ok'=>true,'report'=>['score'=>(int)$shift['score'],'resolved'=>(int)$shift['resolved'],'grade'=>$grade,
        'players'=>array_map(fn($p)=>['district'=>$p['district'],'score'=>(int)$p['score'],'resolved'=>(int)$p['resolved']],$players)]]);
}
out(['ok'=>false,'error'=>'unknown_action'],404);
} catch (Throwable $e) { error_log('[DispecinkPCR] '.$e->getMessage()); out(['ok'=>false,'error'=>'server_error'],500); }
