<?php
declare(strict_types=1);
require __DIR__.'/../app/routes.php';
require __DIR__.'/../app/policy-services.php';
require __DIR__.'/../app/rural.php';
function nsCurrent(){return ['code'=>'beijing'];}
function setting($key,$default){return '32';}
function u($page,$args=[]){return storyPath($page,$args+['station'=>'beijing']);}
function ensure($v){if(!$v)throw new Exception('Rural contract failed');}
$cats=[['id'=>32,'name'=>'乡村振兴']];
ensure(ruralCategory()['name']==='乡村振兴');
ensure(ruralReturn('https://example.org')===null);
ensure(ruralReturn('submit')==='/beijing/submit/filter/topic/rural/');
foreach(['policy'=>'public','policybiz'=>'industry'] as $service=>$mode){
    $url=ruralReturn($service);
    ensure($url==='/beijing/services/apply/filter/service/'.$service.'/policy/rural/#services');
    $_GET=storyDecodePath(parse_url($url,PHP_URL_PATH));
    ensure($_GET['station']==='beijing' && $_GET['policy']==='rural');
    ob_start();policyApplyFields();$form=ob_get_clean();
    ensure(str_contains($form,'value="rural" selected'));
    ensure(str_contains($form,'value="'.$mode.'" selected'));
}
function e($s){return htmlspecialchars($s);}
echo "RURAL_FORM_DEFAULTS_AND_LOGIN_OK\n";
