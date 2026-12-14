<?php
declare(strict_types=1); date_default_timezone_set('Europe/Prague'); require_once __DIR__.'/_common.php'; require_once __DIR__.'/_izs_helpers.php';
try{ $i=izs_input(); $cid=(int)($i['case_id']??0); $p=izs_player($pdo,(string)($i['player_token']??'')); if($cid&&$p){$s=$pdo->prepare("DELETE FROM ".t('pripad_zamky')." WHERE pripad_id=? AND hrac_id=?");$s->execute([$cid,(int)$p['id']]);} izs_out(['success'=>true]); }catch(Throwable $e){izs_out(['success'=>false,'message'=>$e->getMessage()],500);} 
