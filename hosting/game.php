<?php
// HellzGate WDGW, 2026-12-13. Adapted from Kavitate's WDGWars Sidekick. GPL-3.0.
const BOARDS = ['today'=>'Today','week'=>'This week','all_time'=>'All time','gangs'=>'Gangs','hunters'=>'Bounty hunters'];
function label($value) {
    $safe=preg_replace('/[^\pL\pN ._-]/u', '', (string)$value);
    preg_match('/^.{0,32}/u',$safe,$matches);
    return $matches[0] ?: 'Unknown';
}
function embed($title,$body) {
    return ['allowed_mentions'=>['parse'=>[]], 'embeds'=>[[
        'author'=>['name'=>'HELLZGATE  //  WDGW'],
        'title'=>$title,'description'=>$body,'color'=>0xFA2638,
        'footer'=>['text'=>'Watch Dogs Go Wars   •   Sidekick by Kavitate']
    ]]];
}
function game($cfg,$paths,$budget=1700) {
    $multi=curl_multi_init();
    $handles=[];
    foreach($paths as $id=>$path) {
        $ch=curl_init('https://wdgwars.pl'.$path);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT_MS=>min(900,$budget),
            CURLOPT_TIMEOUT_MS=>$budget,CURLOPT_USERAGENT=>'HellzGate-WDGW/1.0',
            CURLOPT_HTTPHEADER=>str_starts_with($path,'/api/')?['X-API-Key: '.$cfg['key']]:[]]);
        curl_multi_add_handle($multi,$ch);
        $handles[$id]=$ch;
    }
    do {
        if(curl_multi_exec($multi,$running)!==CURLM_OK) throw new RuntimeException();
        if($running) curl_multi_select($multi,0.05);
    } while($running);
    $result=[];
    foreach($handles as $id=>$ch) {
        $code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        if($code!==200) throw new RuntimeException('Game unavailable',$code);
        $result[$id]=json_decode(curl_multi_getcontent($ch),true,32,JSON_THROW_ON_ERROR);
        curl_multi_remove_handle($multi,$ch);
    }
    return $result;
}
function playerPaths($names) {
    $paths=[];
    foreach($names as $i=>$name) {
        if(!preg_match('/^[\pL\pN _.-]{1,48}$/uD',$name)||trim($name,'. ')==='') throw new RuntimeException('',404);
        $handle=rawurlencode($name);
        $paths["p$i"]="/api/users/$handle/stats";
        $paths["c$i"]="/card/$handle.json";
    }
    return $paths;
}
function player($stats,$card) {
    if(empty($card['ok']) || !isset($stats['username'],$stats['stats']['total'],$stats['recent_7d'])) throw new RuntimeException();
    $s=$stats['stats'];
    return ['name'=>label($stats['username']),'team'=>$card['team']??'','total'=>(int)$s['total'],
        'week'=>(int)$stats['recent_7d'],'today'=>(int)($stats['recent_today']??0),
        'level'=>(int)($card['level']??0),'rank'=>label($card['rank']??''),
        'progress'=>(int)($card['pct']??0),'badges'=>count($stats['badges']??[]),
        'wifi'=>(int)($s['wifi']??0),'ble'=>(int)($s['ble']??0),
        'aircraft'=>(int)($s['aircraft']??0),'mesh'=>(int)($s['mesh']??0)];
}
function standings($rows,$category) {
    $lines=[];
    foreach(array_slice($rows,0,25) as $i=>$r) {
        $name=label($r['username']??$r['name']??'?');
        $score=match($category){
            'gangs'=>number_format($r['ap_count']).' APs · '.$r['member_count'].' members',
            'hunters'=>number_format($r['completed']).' bounties · '.number_format($r['earned']).' earned',
            default=>number_format($r['total'])
        };
        $lines[]=sprintf("**%02d**  %s  ·  %s",$i+1,$name,$score);
    }
    return implode("\n",$lines)?:'No results yet.';
}
function teamView($snapshot,$top) {
    if(empty($snapshot['players']) || time()-$snapshot['at']>30*3600)
        throw new RuntimeException('',410);
    $rows=$snapshot['players'];
    usort($rows,fn($a,$b)=>$b['week']<=>$a['week']);
    $lines=[count($rows).' listed players · <t:'.$snapshot['at'].':R>'];
    if($top){
        foreach(array_slice($rows,0,25) as $i=>$p)
            $lines[]=sprintf("**%02d**  %s  ·  %s",$i+1,$p['name'],number_format($p['week']));
    }else{
        foreach(['week'=>'Last 7 days','total'=>'All time','wifi'=>'Wi-Fi','ble'=>'Bluetooth','aircraft'=>'Aircraft','mesh'=>'Mesh'] as $k=>$v)
            $lines[]=$v.'   **'.number_format(array_sum(array_column($rows,$k))).'**';
        $lines[]='Sum of player counts. Shared finds may overlap.';
    }
    return embed($top?'HellzGate  /  Last 7 days':'HellzGate  /  Roster totals',implode("\n",$lines));
}
function command($data,$cfg,$snapshot,$fetch='game') {
    $opts=array_column($data['options']??[],'value','name');
    $cmd=$data['name'];
    if($cmd==='help')return embed('Field guide',"/stats  ·  Player card\n/compare  ·  Two players\n/leaderboards  ·  Global top 25\n/hellzgate  ·  Roster totals\n/teamtop  ·  Seven-day rankings\n\n[Open WDGWars](https://wdgwars.pl)");
    if(in_array($cmd,['hellzgate','teamtop'],true))return teamView($snapshot,$cmd==='teamtop');
    if($cmd==='leaderboards'){
        $key=$opts['category']??'today';
        $boards=$fetch($cfg,['/api/leaderboard'])[0];
        if(!isset(BOARDS[$key],$boards[$key]))throw new RuntimeException();
        return embed('Top 25  /  '.BOARDS[$key],standings($boards[$key],$key));
    }
    $names=match($cmd){'stats'=>[$opts['username']],'compare'=>[$opts['username1'],$opts['username2']]};
    $results=$fetch($cfg,playerPaths($names));
    $out=embed(count($names)==1?'Player stats':'Head to head','Watch Dogs Go Wars');
    foreach($names as $i=>$name){
        $p=player($results["p$i"],$results["c$i"]);
        if($cmd==='stats'){
            // Use the canonical game handle after the public-profile check, never the formatted label.
            $handle=$results["c$i"]['handle']??$results["p$i"]['username'];
            $out['embeds'][0]['image']=['url'=>'https://wdgwars.pl/card/'.rawurlencode($handle).'.png'];
        }
        $lines=[label($p['team']).' · Lv '.$p['level'].' · '.$p['rank'],'Next level  '.$p['progress'].'%'];
        foreach(['total'=>'Total','today'=>'Today','week'=>'Last 7 days','wifi'=>'Wi-Fi','ble'=>'Bluetooth','aircraft'=>'Aircraft','mesh'=>'Mesh','badges'=>'Badges'] as $k=>$title)
            $lines[]=$title.'  **'.number_format($p[$k]).'**';
        $out['embeds'][0]['fields'][]=['name'=>$p['name'],'value'=>implode("\n",$lines),'inline'=>true];
    }
    return $out;
}
