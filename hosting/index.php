<?php
ini_set('display_errors','0');
require_once __DIR__.'/game.php';
function validSignature($key,$sig,$ts,$raw){
    return preg_match('/^[a-f0-9]{64}$/iD',$key) && preg_match('/^[a-f0-9]{128}$/iD',$sig)
        && ctype_digit($ts) && abs(time()-(int)$ts)<=300
        && sodium_crypto_sign_verify_detached(hex2bin($sig),$ts.$raw,hex2bin($key));
}
function respond($request,$cfg,$snapshot){
    if(($request['application_id']??'')!==$cfg['app'])return null;
    if($request['type']===1)return ['type'=>1];
    if($request['type']!==2 || ($request['guild_id']??'')!==$cfg['guild'])return null;
    if(!in_array($request['channel_id']??'', $cfg['channels'],true))
        return ['type'=>4,'data'=>['flags'=>64,'content'=>'Use the designated WDGW channel.']];
    try{
        $data=command($request['data'],$cfg,$snapshot);
    }catch(Throwable $e){
        $data=['flags'=>64,'content'=>match($e->getCode()){
            403,404=>'Player unavailable or private.',
            410=>'Roster refresh needed. Try again after the next update.',
            429=>'WDGWars is rate limiting requests. Try again later.',
            default=>'WDGWars is unavailable. Try again shortly.'
        }];
    }
    return ['type'=>4,'data'=>$data];
}
if(PHP_SAPI==='cli')return;
header('Content-Type: application/json');
header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
$private=dirname(__DIR__,2).'/hg-wdgw-private';
$cfg=require $private.'/config.php';
$raw=file_get_contents('php://input');
if(!validSignature($cfg['public'],$_SERVER['HTTP_X_SIGNATURE_ED25519']??'',$_SERVER['HTTP_X_SIGNATURE_TIMESTAMP']??'',$raw)){
    http_response_code(401);exit;
}
$snapshot=json_decode(@file_get_contents($private.'/snapshot.json')?:'{}',true);
$response=respond(json_decode($raw,true),$cfg,$snapshot);
if(!$response){http_response_code(403);exit;}
echo json_encode($response);

