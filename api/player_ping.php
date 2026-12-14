<?php
declare(strict_types=1); date_default_timezone_set('Europe/Prague'); require_once __DIR__.'/_common.php'; require_once __DIR__.'/_izs_helpers.php';
try{ $i=izs_input(); $t=(string)($i['token']??$_GET['player_token']??''); if(!$t) izs_out(['success'=>false,'message'=>'Chybí token.'],400); izs_touch($pdo,$t); izs_out(['success'=>true]); }catch(Throwable $e){izs_out(['success'=>false,'message'=>$e->getMessage()],500);}
