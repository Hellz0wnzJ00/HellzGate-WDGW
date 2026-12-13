<?php
// Run via CLI cron. No public trigger.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/game.php';
function refresh($cfg,$fetch='game'){
    $rows=[];
    foreach(array_unique(array_map('trim',$cfg['roster'])) as $name){
        try{
            $pair=$fetch($cfg,playerPaths([$name]),4500);
            $p=player($pair['p0'],$pair['c0']);
            if(strcasecmp(trim($p['team']),$cfg['team'])===0)
                $rows[strtolower($p['name'])]=$p;
        }catch(RuntimeException $e){
            if(!in_array($e->getCode(),[403,404],true))throw $e;
        }
    }
    return ['at'=>time(),'players'=>array_values($rows)];
}
function reportFor($now,$old,$week){
    $lines=[];
    $prior=array_column($old['players']??[],'total','name');
    foreach($now['players'] as $p){
        $name=$p['name'];
        $threshold=intdiv($p['total'],10000)*10000;
        if(isset($prior[$name]) && $prior[$name]<$threshold)
            $lines[]='🏆 **'.$name.'** reached '.number_format($threshold).' captures';
    }
    if($week){
        $lines[]='**Team · last 7 days**  '.number_format(array_sum(array_column($now['players'],'week'))).' captures';
        $lines[]=teamView($now,true)['embeds'][0]['description'];
    }
    return $lines?embed('HellzGate  /  Team report',implode("\n",$lines)):null;
}
function saveState($file,$value){
    $json=json_encode($value,JSON_THROW_ON_ERROR);
    if(file_put_contents($file.'.tmp',$json)!==strlen($json)||!rename($file.'.tmp',$file))throw new RuntimeException('Write failed');
}
function runRefresh(){
    umask(0077);
    date_default_timezone_set('America/New_York');
    $dir=dirname(__DIR__,2).'/hg-wdgw-private';
    $cfg=require $dir.'/config.php';
    $lock=fopen($dir.'/lock','c');
    if(!flock($lock,LOCK_EX|LOCK_NB))return;
    $now=refresh($cfg);
    saveState($dir.'/snapshot.json',$now);
    if(empty($cfg['webhook'])||!$now['players'])return;
    $file=$dir.'/sent.json';
    $old=is_file($file)?json_decode(file_get_contents($file),true,32,JSON_THROW_ON_ERROR):[];
    $weekly=date('N')==='1' && ($old['week']??'')!==date('o-W');
    $payload=reportFor($now,$old,$weekly);
    if($payload){
        if(!preg_match('~^https://discord\.com/api/webhooks/[0-9]+/[\w.-]+$~D',$cfg['webhook']))throw new RuntimeException('Invalid destination');
        $ch=curl_init($cfg['webhook'].'?wait=true');
        curl_setopt_array($ch,[CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);
        if(curl_exec($ch)===false || curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException('Delivery failed');
    }
    $now['week']=$weekly?date('o-W'):($old['week']??'');
    saveState($file,$now);
}
if(realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__)runRefresh();

