<?php
declare(strict_types=1);

// Clean page routes. APIs and static assets continue to use their own handlers.
function storyPath(string $page, array $args=[]): string
{
    $station=(string)($args['station']??'cn');
    if(!preg_match('/^[a-z][a-z0-9-]{1,59}$/D',$station))$station='cn';
    unset($args['station']);
    $path='/'.$station;
    if($page==='home') {
        if(isset($args['services'])){$path.='/services/'.rawurlencode((string)$args['services']);unset($args['services']);}
        elseif(isset($args['media'])){$path.='/media/'.rawurlencode((string)$args['media']);unset($args['media']);}
    } elseif(in_array($page,['detail','category'],true)) {
        $path.=($page==='detail'?'/articles/':'/categories/').rawurlencode((string)($args['id']??0));unset($args['id']);
    } else $path.='/'.rawurlencode($page);
    $filter=false;
    foreach($args as $key=>$value){
        if($value===null||$value==='')continue;
        if(!$filter){$path.='/filter';$filter=true;}
        $path.='/'.rawurlencode((string)$key).'/'.rawurlencode(is_array($value)?http_build_query($value):(string)$value);
    }
    return $path==='/cn'?'/':$path.'/';
}

function storyDecodePath(string $path): ?array
{
    if($path==='/'||$path==='/index.php')return [];
    $parts=explode('/',trim($path,'/'));
    $station=array_shift($parts);
    if(!preg_match('/^[a-z][a-z0-9-]{1,59}$/D',$station))return null;
    $args=['page'=>'home','station'=>$station];
    if($parts&&$parts[0]!=='filter') {
        $kind=array_shift($parts);
        if(in_array($kind,['articles','categories','services','media'],true)) {
            if(!$parts)return null;
            $value=rawurldecode(array_shift($parts));
            if(in_array($kind,['articles','categories'],true)){$args['page']=$kind==='articles'?'detail':'category';$args['id']=$value;}
            else $args[$kind]=$value;
        } elseif(in_array($kind,['wuyun','search','submit','login','register','account','admin','edit','setup','institution'],true))$args['page']=$kind;
        else return null;
    }
    if($parts&&array_shift($parts)!=='filter')return null;
    while($parts){
        $key=array_shift($parts);
        if(!preg_match('/^[a-z][a-z0-9_]*$/D',$key)||!$parts)return null;
        if(in_array($key,['page','station'],true))return null;
        $args[$key]=rawurldecode(array_shift($parts));
    }
    return $args;
}

function storyRouteInit(): void
{
    $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
    $decoded=storyDecodePath($path);
    if($decoded===null){http_response_code(404);exit('页面不存在');}
    $_GET=array_replace($decoded,$_GET);
    foreach($_GET as $value)if(!is_scalar($value)){http_response_code(400);exit('无效的页面参数');}
    $page=is_string($_GET['page']??null)?$_GET['page']:'home';
    if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'){
        $args=$_GET;unset($args['page']);$canonical=storyPath($page,$args);
        if(($_SERVER['REQUEST_URI']??'/')!==$canonical){header('Location: '.$canonical,true,302);exit;}
    }
    ob_start('storyRewriteHtml');
}

function storyRewriteHtml(string $html): string
{
    // Root-relative asset links keep nested pages independent of their URL depth.
    $html=preg_replace('/(<form\b[^>]*\bmethod="get")(?![^>]*\baction=)/i','$1 action="/index.php"',$html);
    $html=preg_replace_callback('/\b(href|src|action)=("|\x27)(.*?)\2/s',function($m){
        $url=html_entity_decode($m[3],ENT_QUOTES|ENT_HTML5,'UTF-8');
        if(preg_match('~^(?:/)?index\.php(?:\?([^#]*))?(#.*)?$~',$url,$u)){
            parse_str($u[1]??'',$args);$page=is_string($args['page']??null)?$args['page']:'home';unset($args['page']);
            // GET forms still submit query fields; the server redirects to a clean route.
            $url=$m[1]==='action'?'/index.php'.($u[2]??''):storyPath($page,$args).($u[2]??'');
        }elseif(preg_match('~^(assets|api|uploads)/~',$url))$url='/'.$url;
        return $m[1].'='.$m[2].htmlspecialchars($url,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').$m[2];
    },$html);
    return $html;
}
