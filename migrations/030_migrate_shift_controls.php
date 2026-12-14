<?php
// migrate_shift_controls.php – doplnění sloupců pro směny, pohyb, realističtější hovory a více posádek
// Spusť jednou po nahrání balíku.
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
header('Content-Type: text/html; charset=utf-8');
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function tn(string $n): string { return table_name($n); }
function col_exists(PDO $pdo,string $table,string $col): bool { $stmt=$pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:t AND COLUMN_NAME=:c"); $stmt->execute(['t'=>$table,'c'=>$col]); return (int)$stmt->fetchColumn()>0; }
function add_col(PDO $pdo,string $table,string $col,string $def): string { if(col_exists($pdo,$table,$col)) return "OK: $col"; $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def"); return "PŘIDÁNO: $col"; }
function set_opt(PDO $pdo,string $k,string $v): void { $stmt=$pdo->prepare("INSERT INTO ".tn('nastaveni_hry')." (klic,hodnota) VALUES (:k,:v) ON DUPLICATE KEY UPDATE hodnota=VALUES(hodnota)"); $stmt->execute(['k'=>$k,'v'=>$v]); }
try{
    $changes=[]; $p=tn('posadky'); $c=tn('pripady');
    $changes[] = add_col($pdo,$p,'route_from_lat',"DECIMAL(10,8) NULL AFTER lng");
    $changes[] = add_col($pdo,$p,'route_from_lng',"DECIMAL(11,8) NULL AFTER route_from_lat");
    $changes[] = add_col($pdo,$p,'target_lat',"DECIMAL(10,8) NULL AFTER route_from_lng");
    $changes[] = add_col($pdo,$p,'target_lng',"DECIMAL(11,8) NULL AFTER target_lat");
    $changes[] = add_col($pdo,$p,'target_label',"VARCHAR(180) NULL AFTER target_lng");
    $changes[] = add_col($pdo,$p,'planned_departure_at',"DATETIME NULL AFTER target_label");
    $changes[] = add_col($pdo,$p,'route_started_at',"DATETIME NULL AFTER planned_departure_at");
    $changes[] = add_col($pdo,$p,'route_ends_at',"DATETIME NULL AFTER route_started_at");
    $changes[] = add_col($pdo,$p,'movement_type',"VARCHAR(30) NOT NULL DEFAULT 'NONE' AFTER route_ends_at");
    $changes[] = add_col($pdo,$p,'route_distance_m',"INT NULL AFTER movement_type");
    $changes[] = add_col($pdo,$p,'route_duration_s',"INT NULL AFTER route_distance_m");
    $changes[] = add_col($pdo,$p,'route_geometry',"LONGTEXT NULL AFTER route_duration_s");
    $changes[] = add_col($pdo,$p,'last_movement_update',"DATETIME NULL AFTER route_geometry");
    $changes[] = add_col($pdo,$c,'stav_pacienta',"VARCHAR(120) NULL AFTER poznamka");
    $changes[] = add_col($pdo,$c,'vedomi',"VARCHAR(120) NULL AFTER stav_pacienta");
    $changes[] = add_col($pdo,$c,'dychani',"VARCHAR(120) NULL AFTER vedomi");
    $changes[] = add_col($pdo,$c,'riziko',"VARCHAR(120) NULL AFTER dychani");
    $changes[] = add_col($pdo,$c,'transport_nutny',"TINYINT(1) NULL AFTER riziko");
    $changes[] = add_col($pdo,$c,'doporucena_posadka',"VARCHAR(160) NULL AFTER transport_nutny");
    $changes[] = add_col($pdo,$c,'doporuceny_prostredek',"VARCHAR(160) NULL AFTER doporucena_posadka");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ".tn('pripad_posadky')." (id INT AUTO_INCREMENT PRIMARY KEY, pripad_id INT NOT NULL, posadka_id INT NOT NULL, role VARCHAR(40) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, released_at DATETIME NULL, INDEX idx_pripad (pripad_id), INDEX idx_posadka (posadka_id), INDEX idx_released (released_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pp = tn('pripad_posadky');
    $changes[] = add_col($pdo,$pp,'role',"VARCHAR(40) NULL AFTER posadka_id");
    $changes[] = add_col($pdo,$pp,'created_at',"DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER role");
    $changes[] = add_col($pdo,$pp,'released_at',"DATETIME NULL AFTER created_at");
    $changes[] = add_col($pdo,$pp,'assigned_at',"DATETIME NULL AFTER role");
    set_opt($pdo,'routing_provider','osrm_demo'); set_opt($pdo,'routing_base_url','https://router.project-osrm.org'); set_opt($pdo,'movement_time_factor','2'); set_opt($pdo,'departure_delay_min_sec','25'); set_opt($pdo,'departure_delay_max_sec','80'); set_opt($pdo,'call_load','normal'); set_opt($pdo,'next_call_due_ts','0');
    echo '<!doctype html><meta charset="utf-8"><body style="font-family:Arial;background:#eef2f7;padding:30px"><div style="background:#fff;border:1px solid #aaa;padding:20px;max-width:900px;margin:auto"><h1 style="color:#148a2b">Migrace dokončena</h1><ul>'; foreach($changes as $ch) echo '<li>'.h($ch).'</li>'; echo '</ul><p>Teď spusť <code>migrate_realism_msk.php</code>.</p></div></body>';
}catch(Throwable $e){ http_response_code(500); echo '<h1>Chyba migrace</h1><pre>'.h($e->getMessage()).'</pre>'; }
