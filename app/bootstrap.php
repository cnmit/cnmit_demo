<?php
declare(strict_types=1);
require_once __DIR__.'/routes.php';
date_default_timezone_set('Asia/Shanghai');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','use_strict_mode'=>true]);
$config=require __DIR__.'/config.php';
$db=new PDO($config['dsn'],$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
if (!$mysql) {$db->exec('PRAGMA busy_timeout=5000');}
function q(string $sql,array $args=[]): PDOStatement {global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function e($s): string{return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function u(string $page='home',array $args=[]): string{if(function_exists('nsUrlArgs'))$args=nsUrlArgs($page,$args);return function_exists('storyPath')?storyPath($page,$args):'index.php?'.http_build_query(['page'=>$page]+$args);}
function go(string $page,array $args=[]): never{header('Location: '.u($page,$args));exit;}
function csrf(): string {return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']??=bin2hex(random_bytes(32))).'">';}
function verify(): void {if(!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){http_response_code(403);exit('请求校验失败');}}
function me(): ?array {if(function_exists('msSessionValid')&&!msSessionValid())return null;return isset($_SESSION['uid']) ? (q('SELECT id,username,role FROM users WHERE id=?',[$_SESSION['uid']])->fetch()?:null):null;}
function admin(): bool{return (me()['role']??'')==='admin';}
function requireAdmin(): void {if(!admin()){http_response_code(403);exit('请先以管理员身份登录');}}
function post(string $key): string{return trim((string)($_POST[$key]??''));}
function flash(string $msg): void {$_SESSION['flash']=$msg;}
function validUrl(string $url): bool{return $url===''||(filter_var($url,FILTER_VALIDATE_URL)&&in_array(parse_url($url,PHP_URL_SCHEME),['http','https'],true));}
function categories(): array{return q('SELECT * FROM categories ORDER BY id')->fetchAll();}
function countRows(string $sql,array $args=[]): int{return (int)q($sql,$args)->fetchColumn();}
$idType=$mysql?'INT AUTO_INCREMENT PRIMARY KEY':'INTEGER PRIMARY KEY AUTOINCREMENT';
$db->exec("CREATE TABLE IF NOT EXISTS users(id $idType,username VARCHAR(100) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,role VARCHAR(20) NOT NULL)");
$db->exec("CREATE TABLE IF NOT EXISTS categories(id $idType,name VARCHAR(100) UNIQUE NOT NULL,description TEXT NOT NULL)");
$db->exec("CREATE TABLE IF NOT EXISTS articles(id $idType,category_id INT NOT NULL,title VARCHAR(255) NOT NULL,author VARCHAR(100) NOT NULL,summary TEXT NOT NULL,body TEXT NOT NULL,contact VARCHAR(255) NOT NULL,cover TEXT NOT NULL,video TEXT NOT NULL,status VARCHAR(20) NOT NULL,owner_id INT NOT NULL,views INT NOT NULL DEFAULT 0,likes INT NOT NULL DEFAULT 0,created_at VARCHAR(25) NOT NULL)");
$db->exec("CREATE TABLE IF NOT EXISTS institutions(id $idType,name VARCHAR(255) NOT NULL,contact VARCHAR(255) NOT NULL,description TEXT NOT NULL,status VARCHAR(20) NOT NULL,owner_id INT NOT NULL)");
$db->exec("CREATE TABLE IF NOT EXISTS settings(name VARCHAR(100) PRIMARY KEY,value TEXT NOT NULL)");
$db->exec("CREATE TABLE IF NOT EXISTS reactions(user_id INT NOT NULL,article_id INT NOT NULL,PRIMARY KEY(user_id,article_id))");
$db->exec("CREATE TABLE IF NOT EXISTS audit(id $idType,user_id INT NOT NULL,action VARCHAR(100) NOT NULL,detail TEXT NOT NULL,created_at VARCHAR(25) NOT NULL)");
$db->exec("CREATE TABLE IF NOT EXISTS content_meta(article_id INT PRIMARY KEY,tags TEXT NOT NULL,source TEXT NOT NULL,rights TEXT NOT NULL,seo_title TEXT NOT NULL,seo_description TEXT NOT NULL,origin VARCHAR(30) NOT NULL,updated_at VARCHAR(25) NOT NULL)");
$db->exec("CREATE TABLE IF NOT EXISTS api_requests(request_id VARCHAR(100) PRIMARY KEY,article_id INT NOT NULL,payload_hash VARCHAR(64) NOT NULL,created_at VARCHAR(25) NOT NULL)");
require_once __DIR__.'/content.php';
function logAction(string $action,string $detail): void{q('INSERT INTO audit(user_id,action,detail,created_at) VALUES(?,?,?,?)',[me()['id']??0,$action,$detail,date('Y-m-d H:i:s')]);}
function setting(string $name,string $fallback): string{return q('SELECT value FROM settings WHERE name=?',[$name])->fetchColumn()?:$fallback;}
if(!countRows('SELECT COUNT(*) FROM categories')){
 $db->beginTransaction();
 foreach([['故事中国','人物、城市、乡村、科技与品牌故事'],['文化中国','传统文化、非遗、书院、文旅融合'],['体育中国','全民健身、网络运动、赛事IP'],['公益中国','公益项目、乡村振兴、书香成长'],['影像中国','短视频、纪录片、直播传播'],['非遗中国','非遗传承与数字化']] as $c)q('INSERT INTO categories(name,description) VALUES(?,?)',$c);
 $seed=[ [1,'新时代的中国：机遇与未来','以城市更新、科技创新、青年奋斗为主线，记录可感可知的中国发展故事。'],[2,'一杯茶里的东方智慧','从茶礼、茶器、茶路讲述中华文明的温度与审美。'],[3,'全民健身让城市更有活力','以社区赛事、网络运动、AI体育构建全民健身新场景。'],[6,'非遗数字空间计划','通过数字化展示、直播传播、文创转化，助力非遗活态传承。'],[4,'文体书香成长计划','以公益捐赠、阅读陪伴、体育活动赋能青少年成长。'],[5,'中国故事国际传播短视频征集','面向全球创作者征集短视频、纪录片、图文故事。'],[1,'乡村振兴中的中国智慧','以乡村文化、产业和教育为观察方向。'],[1,'中外青年交流的美好瞬间','关注跨文化交流与青年参与。'],[2,'传统技艺的数字化传承','探索文化记录与传播的方式。']];
 foreach($seed as [$cat,$title,$summary])q('INSERT INTO articles(category_id,title,author,summary,body,contact,cover,video,status,owner_id,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$cat,$title,'演示编辑部',$summary,"【示例内容，非实际新闻报道】\n".$summary."\n欢迎创作者提供真实案例、原创素材及授权说明，待编辑部审核后发布。",'','','','published',0,date('Y-m-d H:i:s')]);
 $db->commit();
}

// NATIONAL_STATIONS_V1
require_once __DIR__.'/national.php';
nsEnsureSchema();
