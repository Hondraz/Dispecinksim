<?php
// migrate_realism_msk.php – přesný model stanovišť a posádek podle vloženého seznamu
// Spusť po migrate_shift_controls.php. db.php nepřepisuj.
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
header('Content-Type: text/html; charset=utf-8');
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function tn(string $n): string { return table_name($n); }
function get_city(PDO $pdo, string $name, float $lat, float $lng): int {
    $stmt=$pdo->prepare("INSERT INTO ".tn('mesta')." (nazev,okres,lat,lng,aktivni) VALUES (:n,'MSK',:lat,:lng,1) ON DUPLICATE KEY UPDATE lat=VALUES(lat), lng=VALUES(lng), aktivni=1");
    $stmt->execute(['n'=>$name,'lat'=>$lat,'lng'=>$lng]);
    $stmt=$pdo->prepare("SELECT id FROM ".tn('mesta')." WHERE nazev=? LIMIT 1");$stmt->execute([$name]);return (int)$stmt->fetchColumn();
}
function up_station(PDO $pdo, array $s, int $cityId): int {
    $typ = $s['kod']==='OVA-ZAB' ? 'KOMBINOVANA' : 'ZZS';
    $stmt=$pdo->prepare("INSERT INTO ".tn('stanice')." (kod,nazev,mesto_id,typ,lat,lng,aktivni,poznamka) VALUES (:kod,:nazev,:mesto,:typ,:lat,:lng,1,'Model převzatý z vloženého seznamu stanovišť') ON DUPLICATE KEY UPDATE nazev=VALUES(nazev), mesto_id=VALUES(mesto_id), typ=VALUES(typ), lat=VALUES(lat), lng=VALUES(lng), aktivni=1, poznamka=VALUES(poznamka)");
    $stmt->execute(['kod'=>$s['kod'],'nazev'=>$s['nazev'],'mesto'=>$cityId,'typ'=>$typ,'lat'=>$s['lat'],'lng'=>$s['lng']]);
    $stmt=$pdo->prepare("SELECT id FROM ".tn('stanice')." WHERE kod=? LIMIT 1");$stmt->execute([$s['kod']]);return (int)$stmt->fetchColumn();
}
function up_unit(PDO $pdo, string $volaci, string $typ, int $stationId, float $lat, float $lng): void {
    if ($volaci === '7 Ostrava Zábřeh LZS /K05/') $volaci = 'KRYŠTOF 05 / K05';
    $stmt=$pdo->prepare("INSERT INTO ".tn('posadky')." (volaci_znak,stanice_id,typ_posadky,aktualni_status,pripad_id,lat,lng,aktivni,poznamka,movement_type,route_geometry,target_label) VALUES (:v,:s,:t,1,NULL,:lat,:lng,1,'Importováno z vloženého seznamu', 'NONE', NULL, NULL) ON DUPLICATE KEY UPDATE stanice_id=VALUES(stanice_id), typ_posadky=VALUES(typ_posadky), aktualni_status=1, pripad_id=NULL, lat=VALUES(lat), lng=VALUES(lng), aktivni=1, poznamka=VALUES(poznamka), movement_type='NONE', route_geometry=NULL, target_label=NULL");
    $stmt->execute(['v'=>$volaci,'s'=>$stationId,'t'=>$typ,'lat'=>$lat,'lng'=>$lng]);
}
try {
    foreach (['movement_type'=>"VARCHAR(30) NOT NULL DEFAULT 'NONE'",'route_geometry'=>'LONGTEXT NULL','target_label'=>'VARCHAR(180) NULL'] as $col=>$def) {
        $chk=$pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
        $chk->execute([tn('posadky'),$col]);
        if ((int)$chk->fetchColumn()===0) $pdo->exec("ALTER TABLE ".tn('posadky')." ADD COLUMN $col $def");
    }
    $stations = [
    ['kod'=>'BOH','nazev'=>'Výjezdové stanoviště Bohumín','mesto'=>'Bohumín','lat'=>49.9095134,'lng'=>18.3578819,'units'=>[['typ'=>'RZP','volaci'=>'4 Bohumín RZP /452/']]],
    ['kod'=>'BRU','nazev'=>'Výjezdové stanoviště Bruntál','mesto'=>'Bruntál','lat'=>49.9889654,'lng'=>17.453983,'units'=>[['typ'=>'RLP','volaci'=>'2 Bruntál RLP /217/'], ['typ'=>'RZP','volaci'=>'2 Bruntál RZP 1 /211/'], ['typ'=>'RZP','volaci'=>'2 Bruntál RZP 2 /215/'], ['typ'=>'RZP','volaci'=>'2 Bruntál RZP 3 /217/']]],
    ['kod'=>'BIL','nazev'=>'Výjezdové stanoviště Bílovec','mesto'=>'Bílovec','lat'=>49.7575247,'lng'=>18.0246621,'units'=>[['typ'=>'RZP','volaci'=>'5 Bílovec RZP /533/']]],
    ['kod'=>'DBZ','nazev'=>'Výjezdové stanoviště Dolní Benešov - Zábřeh','mesto'=>'Dolní Benešov','lat'=>49.9219118,'lng'=>18.0786333,'units'=>[['typ'=>'RZP','volaci'=>'6 Dolní Benešov RZP /628/']]],
    ['kod'=>'FRE','nazev'=>'Výjezdové stanoviště Frenštát p. R.','mesto'=>'Frenštát pod Radhoštěm','lat'=>49.5495965,'lng'=>18.2044266,'units'=>[['typ'=>'RZP','volaci'=>'5 Frenštát p.Radh. RZP /542/']]],
    ['kod'=>'FM','nazev'=>'Výjezdové stanoviště Frýdek Místek','mesto'=>'Frýdek-Místek','lat'=>49.6910426,'lng'=>18.3567975,'units'=>[['typ'=>'RV','volaci'=>'3 Frýdek-Místek RV /313/'], ['typ'=>'RZP','volaci'=>'3 Frýdek-Místek RZP 1 /347/'], ['typ'=>'RZP','volaci'=>'3 Frýdek-Místek RZP 2 /337/']]],
    ['kod'=>'FNO','nazev'=>'Výjezdové stanoviště Frýdlant n. O.','mesto'=>'Frýdlant nad Ostravicí','lat'=>49.5892797,'lng'=>18.345897,'units'=>[['typ'=>'RZP','volaci'=>'3 Frýdlant n.Ostr. RZP /346/']]],
    ['kod'=>'FUL','nazev'=>'Výjezdové stanoviště Fulnek','mesto'=>'Fulnek','lat'=>49.714095,'lng'=>17.9108922,'units'=>[['typ'=>'RZP','volaci'=>'5 Fulnek RZP /546/']]],
    ['kod'=>'HAV','nazev'=>'Výjezdové stanoviště Havířov','mesto'=>'Havířov','lat'=>49.7858579,'lng'=>18.4378997,'units'=>[['typ'=>'RLP','volaci'=>'4 Havířov RLP /423/'], ['typ'=>'RZP','volaci'=>'4 Havířov RZP 1 /422/'], ['typ'=>'RZP','volaci'=>'4 Havířov RZP 2 /424/'], ['typ'=>'RZP','volaci'=>'4 Havířov RZP 3 /426/']]],
    ['kod'=>'HLU','nazev'=>'Výjezdové stanoviště Hlučín','mesto'=>'Hlučín','lat'=>49.8997946,'lng'=>18.186678,'units'=>[['typ'=>'RV','volaci'=>'6 Hlučín RV /646/'], ['typ'=>'RZP','volaci'=>'6 Hlučín RZP /612/']]],
    ['kod'=>'JAB','nazev'=>'Výjezdové stanoviště Jablunkov','mesto'=>'Jablunkov','lat'=>49.5759262,'lng'=>18.7621464,'units'=>[['typ'=>'RZP','volaci'=>'3 Jablunkov RZP /323/']]],
    ['kod'=>'KAR','nazev'=>'Výjezdové stanoviště Karviná','mesto'=>'Karviná','lat'=>49.8484098,'lng'=>18.5484721,'units'=>[['typ'=>'RLP','volaci'=>'4 Karviná RLP /413/'], ['typ'=>'RZP','volaci'=>'4 Karviná RZP 1 /412/'], ['typ'=>'RZP','volaci'=>'4 Karviná RZP 2 /414/']]],
    ['kod'=>'KOP','nazev'=>'Výjezdové stanoviště Kopřivnice','mesto'=>'Kopřivnice','lat'=>49.6034574,'lng'=>18.1706678,'units'=>[['typ'=>'RV','volaci'=>'5 Kopřivnice RV /515/'], ['typ'=>'RZP','volaci'=>'5 Kopřivnice RZP /536/']]],
    ['kod'=>'KRN','nazev'=>'Výjezdové stanoviště Krnov','mesto'=>'Krnov','lat'=>50.0778585,'lng'=>17.6885167,'units'=>[['typ'=>'RV','volaci'=>'2 Krnov RV /227/'], ['typ'=>'RZP','volaci'=>'2 Krnov RZP 1 /226/'], ['typ'=>'RZP','volaci'=>'2 Krnov RZP 2 /224/']]],
    ['kod'=>'MOS','nazev'=>'Výjezdové stanoviště Mošnov','mesto'=>'Mošnov','lat'=>49.6882268,'lng'=>18.1241613,'units'=>[['typ'=>'RZP','volaci'=>'3 Mošnov RZP /355/']]],
    ['kod'=>'MAL','nazev'=>'Výjezdové stanoviště Město Albrechtice','mesto'=>'Město Albrechtice','lat'=>50.1615437,'lng'=>17.5788466,'units'=>[['typ'=>'RZP','volaci'=>'2 M.Albrechtice RZP /216/']]],
    ['kod'=>'NJ','nazev'=>'Výjezdové stanoviště Nový Jičín','mesto'=>'Nový Jičín','lat'=>49.5958169,'lng'=>18.0074934,'units'=>[['typ'=>'RLP','volaci'=>'5 Nový Jičín RLP /522/'], ['typ'=>'RZP','volaci'=>'5 Nový Jičín RZP 1 /518/'], ['typ'=>'RZP','volaci'=>'5 Nový Jičín RZP 2 /519/']]],
    ['kod'=>'NOS','nazev'=>'Výjezdové stanoviště Nošovice','mesto'=>'Nošovice','lat'=>49.6701949,'lng'=>18.4372584,'units'=>[['typ'=>'RZP','volaci'=>'3 Nošovice RZP /328/']]],
    ['kod'=>'ODR','nazev'=>'Výjezdové stanoviště Odry','mesto'=>'Odry','lat'=>49.6652515,'lng'=>17.8302531,'units'=>[['typ'=>'RZP','volaci'=>'5 Odry RZP /525/']]],
    ['kod'=>'OPA-HZS','nazev'=>'Výjezdové stanoviště Opava HZS','mesto'=>'Opava','lat'=>49.9343233,'lng'=>17.9181982,'units'=>[['typ'=>'RZP','volaci'=>'6 Opava HZS RZP /631/']]],
    ['kod'=>'OPA-SN','nazev'=>'Výjezdové stanoviště Opava SN','mesto'=>'Opava','lat'=>49.9364762,'lng'=>17.8766066,'units'=>[['typ'=>'RV','volaci'=>'6 Opava SN RV /647/'], ['typ'=>'RZP','volaci'=>'6 Opava SN RZP 1 /630/'], ['typ'=>'RZP','volaci'=>'6 Opava SN RZP 2 /623/']]],
    ['kod'=>'ORL','nazev'=>'Výjezdové stanoviště Orlová','mesto'=>'Orlová','lat'=>49.8762024,'lng'=>18.4346096,'units'=>[['typ'=>'RLP','volaci'=>'4 Orlová RLP /434/'], ['typ'=>'RZP','volaci'=>'4 Orlová RZP 1 /432/'], ['typ'=>'RZP','volaci'=>'4 Orlová RZP 2 /434/']]],
    ['kod'=>'OVA-IBC','nazev'=>'Výjezdové stanoviště Ostrava IBC','mesto'=>'Ostrava','lat'=>49.8332207,'lng'=>18.2795253,'units'=>[['typ'=>'RLP','volaci'=>'1 Ostrava IBC RLP /142/'], ['typ'=>'RZP','volaci'=>'1 Ostrava IBC RZP 1 /141/'], ['typ'=>'RZP','volaci'=>'1 Ostrava IBC RZP 2 /137/']]],
    ['kod'=>'OVA-JIH','nazev'=>'Výjezdové Stanoviště Ostrava Jih','mesto'=>'Ostrava','lat'=>49.7726155,'lng'=>18.2554821,'units'=>[['typ'=>'RLP','volaci'=>'1 Ostrava Jih RLP /131/'], ['typ'=>'RZP','volaci'=>'1 Ostrava Jih RZP /146/'], ['typ'=>'RZP','volaci'=>'7 Ostrava Jih Speciál HPZ /747/'], ['typ'=>'RZP','volaci'=>'7 Ostrava Jih VNN RZP /126/']]],
    ['kod'=>'OVA-POR','nazev'=>'Výjezdové stanoviště Ostrava Poruba','mesto'=>'Ostrava','lat'=>49.8432131,'lng'=>18.1826292,'units'=>[['typ'=>'RV','volaci'=>'1 Ostrava Poruba RV /140/'], ['typ'=>'RZP','volaci'=>'1 Ostrava Poruba RZP 1 /143/'], ['typ'=>'RZP','volaci'=>'1 Ostrava Poruba RZP 2 /148/'], ['typ'=>'RLP','volaci'=>'7 Novorozenecká RLP /133/']]],
    ['kod'=>'OVA-SLE','nazev'=>'Výjezdové stanoviště Ostrava Slezská','mesto'=>'Ostrava','lat'=>49.8417647,'lng'=>18.3318097,'units'=>[['typ'=>'RZP','volaci'=>'1 Ostrava Slezská RZP /123/']]],
    ['kod'=>'OVA-ZAB','nazev'=>'Výjezdové stanoviště Ostrava Zábřeh','mesto'=>'Ostrava','lat'=>49.8019208,'lng'=>18.2312268,'units'=>[['typ'=>'RV','volaci'=>'1 Ostrava Zábřeh RV /128/'], ['typ'=>'RZP','volaci'=>'1 Ostrava Zábřeh RZP 1 /127/'], ['typ'=>'RZP','volaci'=>'1 Ostrava Zábřeh RZP 2 /121/'], ['typ'=>'RZP','volaci'=>'1 Ostrava Zábřeh RZP 3 /130/'], ['typ'=>'LZZS','volaci'=>'7 Ostrava Zábřeh LZS /K05/']]],
    ['kod'=>'RYM','nazev'=>'Výjezdové stanoviště Rýmařov','mesto'=>'Rýmařov','lat'=>49.9346411,'lng'=>17.2724631,'units'=>[['typ'=>'RV','volaci'=>'2 Rýmařov RV /236/'], ['typ'=>'RZP','volaci'=>'2 Rýmařov RZP 1 /233/'], ['typ'=>'RZP','volaci'=>'2 Rýmařov RZP 2 /237/']]],
    ['kod'=>'STU','nazev'=>'Výjezdové stanoviště Studénka','mesto'=>'Studénka','lat'=>49.7088936,'lng'=>18.0542738,'units'=>[['typ'=>'RZP','volaci'=>'5 Studénka RZP /527/']]],
    ['kod'=>'TRI','nazev'=>'Výjezdové stanoviště Třinec','mesto'=>'Třinec','lat'=>49.6758555,'lng'=>18.6904321,'units'=>[['typ'=>'RLP','volaci'=>'3 Třinec RLP /332/'], ['typ'=>'RZP','volaci'=>'3 Třinec RZP 1 /334/'], ['typ'=>'RZP','volaci'=>'3 Třinec RZP 2 /349/']]],
    ['kod'=>'VRB','nazev'=>'Výjezdové stanoviště Vrbno pod Pradědem','mesto'=>'Vrbno pod Pradědem','lat'=>50.1210039,'lng'=>17.3813099,'units'=>[['typ'=>'RZP','volaci'=>'2 Vrbno p.Pr. RZP /253/']]],
    ['kod'=>'VIT','nazev'=>'Výjezdové stanoviště Vítkov','mesto'=>'Vítkov','lat'=>49.774224,'lng'=>17.7490059,'units'=>[['typ'=>'RZP','volaci'=>'6 Vítkov RZP 1 /629/'], ['typ'=>'RZP','volaci'=>'6 Vítkov RZP 2 /633/']]],
    ['kod'=>'CTE','nazev'=>'Výjezdové stanoviště Český Těšín','mesto'=>'Český Těšín','lat'=>49.7495564,'lng'=>18.6237019,'units'=>[['typ'=>'RZP','volaci'=>'4 Český Těšín RZP /442/']]]
    ];
    $pdo->exec("UPDATE ".tn('smeny')." SET stav='UKONCENA', cas_konce=COALESCE(cas_konce,NOW()) WHERE stav IN ('AKTIVNI','PAUZA')");
    $pdo->exec("UPDATE ".tn('pripady')." SET stav='ZRUSENO', cas_ukonceni=COALESCE(cas_ukonceni,NOW()) WHERE stav NOT IN ('UKONCENO','ZRUSENO')");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ".tn('pripad_posadky')." (id INT AUTO_INCREMENT PRIMARY KEY, pripad_id INT NOT NULL, posadka_id INT NOT NULL, role VARCHAR(40) NULL, assigned_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, released_at DATETIME NULL, INDEX idx_pripad (pripad_id), INDEX idx_posadka (posadka_id), INDEX idx_released (released_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("UPDATE ".tn('pripad_posadky')." SET released_at=NOW() WHERE released_at IS NULL");
    $pdo->exec("UPDATE ".tn('stanice')." SET aktivni=0");
    $pdo->exec("UPDATE ".tn('posadky')." SET aktivni=0, aktualni_status=8, movement_type='NONE', route_geometry=NULL");
    $stationCount=0; $unitCount=0;
    foreach($stations as $s) {
        $cityId=get_city($pdo,$s['mesto'],(float)$s['lat'],(float)$s['lng']);
        $sid=up_station($pdo,$s,$cityId); $stationCount++;
        foreach($s['units'] as $u) { up_unit($pdo,$u['volaci'],$u['typ'],$sid,(float)$s['lat'],(float)$s['lng']); $unitCount++; }
    }
    $stmt=$pdo->prepare("INSERT INTO ".tn('nastaveni_hry')." (klic,hodnota) VALUES ('model_stanovist','realism_msk_import') ON DUPLICATE KEY UPDATE hodnota=VALUES(hodnota)");$stmt->execute();
    echo '<!doctype html><meta charset="utf-8"><body style="font-family:Arial;background:#eef2f7;padding:30px"><div style="background:#fff;border:1px solid #aaa;padding:20px;max-width:900px;margin:auto"><h1 style="color:#148a2b">Realismus MSK importován</h1><p>Aktivní stanoviště: '.h((string)$stationCount).'</p><p>Aktivní posádky: '.h((string)$unitCount).'</p><p>Starý model byl vypnut. Zahaj novou směnu.</p></div></body>';
} catch(Throwable $e) { http_response_code(500); echo '<h1>Chyba migrace realismu</h1><pre>'.h($e->getMessage()).'</pre>'; }
