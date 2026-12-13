<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/index.php';
require __DIR__.'/refresh.php';
function check($v){if(!$v)throw new Exception('Failure on line '.debug_backtrace()[0]['line']);}
$pair=sodium_crypto_sign_keypair();
$key=bin2hex(sodium_crypto_sign_publickey($pair));
$t=(string)time();
$sig=bin2hex(sodium_crypto_sign_detached($t.'test',sodium_crypto_sign_secretkey($pair)));
check(validSignature($key,$sig,$t,'test'));
check(!validSignature($key,$sig,$t,'edited'));
check(!validSignature($key,'',$t,'test'));
$cfg=['app'=>'1','guild'=>'2','channels'=>['3'],'team'=>'Example','roster'=>['A','a','B','C']];
$ping=['application_id'=>'1','type'=>1];
check(respond($ping,$cfg,[])===['type'=>1]);
$cmd=['application_id'=>'1','type'=>2,'guild_id'=>'2','channel_id'=>'3','data'=>['name'=>'help']];
check(respond($cmd,$cfg,[])['type']===4);
check(respond(['guild_id'=>'4']+$cmd,$cfg,[])===null);
check(respond(['channel_id'=>'4']+$cmd,$cfg,[])['data']['flags']===64);
$fake=function($cfg,$paths){
    $out=[];
    foreach($paths as $i=>$url){
        if($url==='/api/leaderboard')return [['today'=>[['username'=>'A','total'=>10]]]];
        $name=explode('/',$url)[3]??'';
        if($name==='C')throw new RuntimeException('',403);
        $out[$i]=str_starts_with($url,'/card/')?['ok'=>true,'team'=>$url==='/card/B.json'?'Elsewhere':'Example']:
            ['username'=>strtoupper($name),'stats'=>['total'=>10001],'recent_7d'=>123];
    }
    return $out;
};
$s=refresh($cfg,$fake);
check(count($s['players'])===1);
foreach(['stats','compare','leaderboards','hellzgate','teamtop','help'] as $name){
    $options=[['name'=>'username','value'=>'A'],['name'=>'username1','value'=>'A'],['name'=>'username2','value'=>'B']];
    $result=command(compact('name','options'),$cfg,$s,$fake);
    check(isset($result['embeds'][0]['title']));
    check($result['allowed_mentions']['parse']===[]);
    if($name==='compare')check(count($result['embeds'][0]['fields'])===2);
    if($name==='stats')check($result['embeds'][0]['image']['url']==='https://wdgwars.pl/card/A.png');
    else check(!isset($result['embeds'][0]['image']));
}
$cardTest=command(['name'=>'stats','options'=>$options],$cfg,[],function($cfg,$paths)use($fake){
    $result=$fake($cfg,$paths);
    $result['c0']['handle']='Team Alpha+1';
    return $result;
});
check($cardTest['embeds'][0]['image']['url']==='https://wdgwars.pl/card/Team%20Alpha%2B1.png');
check(reportFor($s,[],false)===null);
check(reportFor($s,$s,false)===null);
check(reportFor($s,$s,true)!==null);
$old=$s;
$old['players'][0]['total']=9999;
check(str_contains(reportFor($s,$old,false)['embeds'][0]['description'],'10,000'));
echo "PASS signatures, scope, six commands, private players, roster, weekly and milestone reports\n";

