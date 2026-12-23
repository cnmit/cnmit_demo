<?php
require __DIR__.'/rural.php';
foreach(['cn','beijing','hebei'] as $station){
    $args=['station'=>$station];
    ensure(storyDecodePath(storyPath('wuyun',$args))===['page'=>'wuyun']+$args);
}
ensure(wyReturn('https://example.org')===null && wyReturn('joinchief')===null);
ensure(wyReturn('submit')==='/beijing/submit/filter/topic/wuyun/');
foreach(['impact','campaign'] as $key){
    $_GET=storyDecodePath(parse_url(wyReturn($key),PHP_URL_PATH));
    ensure(wyRequest($key) && !wyRequest('joinchief') && $_GET['service']===$key && $_GET['station']==='beijing');
}
$_GET=[];
ensure(!wyRequest('impact'));
echo "WUYUN ROUTES AND BOUNDARIES OK\n";
