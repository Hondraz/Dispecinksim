<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
try {
    $input=get_json_input();$caseId=(int)($input['case_id']??0); if($caseId<=0) json_out(['success'=>false,'message'=>'Chybí ID případu.'],400);
    $stmt=$pdo->prepare("SELECT * FROM ".t('pripady')." WHERE id=? LIMIT 1");$stmt->execute([$caseId]);$case=$stmt->fetch(); if(!$case) json_out(['success'=>false,'message'=>'Případ neexistuje.'],404);
    if($case['stav']==='NOVY'){$stmt=$pdo->prepare("UPDATE ".t('pripady')." SET stav='CEKA_NA_POSADKU', cas_prijeti=NOW() WHERE id=?");$stmt->execute([$caseId]); add_log($pdo,$case['smena_id']?(int)$case['smena_id']:null,$caseId,null,'CALL_ACCEPTED','Dispečer přijal hovor a zahájil vyhodnocení.');}
    json_out(['success'=>true,'message'=>'Hovor přijat.']);
} catch(Throwable $e){json_out(['success'=>false,'message'=>$e->getMessage()],500);} 
