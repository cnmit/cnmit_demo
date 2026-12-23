<?php
require_once dirname(__DIR__).'/app/routes.php';
storyRouteInit();
require dirname(__DIR__).'/app/bootstrap.php';
$page=(string)($_GET['page']??'home');$id=max(0,(int)($_GET['id']??0));$error='';
// NATIONAL_STATIONS_V1
nsPageInit($page);
require_once dirname(__DIR__).'/app/rural.php';
$cats=categories();$catIds=array_column($cats,'id');
function field(string $label,string $name,string $value='',string $type='text',bool $required=true): void{echo '<div class="field"><label>'.e($label).'</label><input name="'.e($name).'" type="'.e($type).'" value="'.e($value).'" '.($required?'required':'').'></div>';}
function area(string $label,string $name,string $value=''): void{echo '<div class="field"><label>'.e($label).'</label><textarea name="'.e($name).'" required>'.e($value).'</textarea></div>';}
function selectCat(int $id=1):void{echo '<div class="field"><label>栏目</label><select name="category_id">';foreach(categories() as $c)echo '<option value="'.e($c['id']).'" '.($id==(int)$c['id']?'selected':'').'>'.e($c['name']).'</option>';echo '</select></div>';}
function formStart(string $action):void{echo '<form class="form" method="post">'.csrf().'<input type="hidden" name="action" value="'.e($action).'">';}
function finish(string $label):void{echo '<button class="btn">'.e($label).'</button></form>';}
function articleFields(array $a=[]):void{
 nsArticleField($a);
 $m=isset($a['id'])?metadata((int)$a['id']):[];
 echo '<div class="smart-panel"><h3>智能内容生产工作台</h3><p>支持直接导入 ChatGPT JSON 内容；本地辅助功能不会虚构新闻事实。</p><div class="field"><label>粘贴 ChatGPT 生成的 JSON（不发送至第三方）</label><textarea id="import-json" placeholder="粘贴结构化 JSON 内容"></textarea></div><div class="editor-tools"><button type="button" id="import-content">导入内容</button><button type="button" id="copy-prompt">复制 ChatGPT 生产指令</button><button type="button" id="export-content">导出 JSON</button></div><p id="editor-message" aria-live="polite"></p></div>';
 field('标题','title',$a['title']??'');selectCat((int)($a['category_id']??1));field('作者/机构','author',$a['author']??'');
 field('联系方式（仅后台可见）','contact',$a['contact']??'','text',false);
 echo '<div class="editor-tools"><button type="button" id="summary-auto">提取摘要</button><button type="button" id="tags-auto">推荐标签</button><button type="button" id="seo-auto">生成 SEO 字段</button><button type="button" id="format-body">整理段落空白</button></div>';
 area('作品摘要','summary',$a['summary']??'');area('正文','body',$a['body']??'');
 field('封面图片 HTTPS/HTTP 链接','cover',$a['cover']??'','url',false);field('视频文件或视频页面链接','video',$a['video']??'','url',false);
 field('标签（逗号分隔）','tags',$m['tags']??$a['topic_tags']??'','text',false);field('内容来源（来源名称或链接）','source',$m['source']??'','text',false);field('素材权利或授权情况','rights',$m['rights']??'','text',false);field('SEO 标题','seo_title',$m['seo_title']??'','text',false);field('SEO 描述','seo_description',$m['seo_description']??'','text',false);
 echo '<div class="smart-panel"><h3>发布前检查与实时预览</h3><p id="quality" aria-live="polite"></p><div id="article-preview" class="card"></div><p class="muted">检查仅用于编辑辅助，事实核验、资质及真实性仍需人工确认。</p></div><script defer src="assets/editor.js"></script>';
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify();$action=post('action');
 try{
 if(nsAdminAction($action)){}
 elseif($action==='setup'){
  if(countRows("SELECT COUNT(*) FROM users WHERE role='admin'"))throw new Exception('管理员已初始化');
  $key=getenv('SETUP_TOKEN');if(!$key||!hash_equals($key,post('token')))throw new Exception('初始化令牌不正确，请先在服务器设置 SETUP_TOKEN');
  if(strlen(post('password'))<12||strlen(post('username'))<3)throw new Exception('用户名至少3字符，密码至少12字符');
  q("INSERT INTO users(username,password,role) VALUES(?,?,'admin')",[post('username'),password_hash(post('password'),PASSWORD_DEFAULT)]);flash('初始化成功，请登录');go('login');
 }elseif($action==='login'){
  if(($_SESSION['login_until']??0)>time())throw new Exception('请稍后再尝试登录');
  $a=q('SELECT * FROM users WHERE username=?',[post('username')])->fetch();
  if(!$a||!password_verify(post('password'),$a['password'])){$_SESSION['fails']=($_SESSION['fails']??0)+1;if($_SESSION['fails']>=5){$_SESSION['login_until']=time()+60;$_SESSION['fails']=0;}throw new Exception('账号或密码错误');}
  session_regenerate_id(true);$_SESSION['uid']=$a['id'];$_SESSION['ms_epoch']=msSessionEpoch((int)$a['id']);unset($_SESSION['fails']);if($dest=wyReturn($_GET['wuyun']??'')){header('Location: '.$dest);exit;}if($dest=ruralReturn($_GET['rural']??'')){header('Location: '.$dest);exit;}go(nsIsEditor()?'admin':'account');
 }elseif($action==='register'){
  if(strlen(post('username'))<3||strlen(post('username'))>100||strlen(post('password'))<12)throw new Exception('用户名3–100字节，密码至少12字符');
  if(q('SELECT id FROM users WHERE username=?',[post('username')])->fetch())throw new Exception('用户名已存在');
  q("INSERT INTO users(username,password,role) VALUES(?,?,'user')",[post('username'),password_hash(post('password'),PASSWORD_DEFAULT)]);flash('注册成功，请登录');go('login');
 }elseif($action==='logout'){$_SESSION=[];session_destroy();go('home');
 }elseif($action==='save'){
  $user=me();if(!$user)throw new Exception('请先登录');
  $edit=(int)post('edit');if($edit&&!nsCanEditArticle($edit))throw new Exception('无权编辑这篇文章');
  $targetStation=nsTargetStation($_POST,$edit);
  $cat=(int)post('category_id');if(!in_array($cat,array_map('intval',$catIds),true))throw new Exception('栏目无效');
  foreach(['title','author','summary','body'] as $f)if(post($f)==='')throw new Exception('请完整填写必要字段');
  if(strlen(post('title'))>255||strlen(post('author'))>100||strlen(post('contact'))>255||strlen(post('body'))>200000)throw new Exception('内容超出长度限制');
  if(!validUrl(post('cover'))||!validUrl(post('video')))throw new Exception('媒体链接须为 HTTP/HTTPS');
  $args=[$cat,post('title'),post('author'),post('summary'),post('body'),post('contact'),post('cover'),post('video')];
  $status=admin()&&in_array(post('status'),['draft','pending','published','rejected'],true)?post('status'):((nsIsEditor()&&post('status')==='draft')?'draft':'pending');
  $normalized=normalizeContent($_POST);validateContent($normalized,false);$db->beginTransaction();
  if($edit){q('UPDATE articles SET category_id=?,title=?,author=?,summary=?,body=?,contact=?,cover=?,video=?,status=? WHERE id=?',[...$args,$status,$edit]);}
  else q('INSERT INTO articles(category_id,title,author,summary,body,contact,cover,video,status,owner_id,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[...$args,$status,$user['id'],date('Y-m-d H:i:s')]);
  $savedId=$edit?:((int)$db->lastInsertId());$oldMeta=metadata($savedId);saveMeta($savedId,$normalized,$oldMeta['origin']??(post('imported')==='1'?'chatgpt_json':'web_editor'));
  nsSetArticleStation($savedId,$targetStation);
  logAction('保存内容',post('title'));$db->commit();flash('保存成功');go(nsIsEditor()?'admin':'account');
 }elseif($action==='review'){
  requireAdmin();$status=post('status');if(!in_array($status,['published','rejected','draft','pending'],true))throw new Exception('状态错误');
  q('UPDATE articles SET status=? WHERE id=?',[$status,(int)post('id')]);logAction('审核内容',post('id').' '.$status);flash('审核状态已更新');go('admin',['tab'=>'content']);
 }elseif($action==='like'){
  $user=me();if(!$user)go('login');if(!nsPublicArticle($id))throw new Exception('文章不存在');
  $db->beginTransaction();if(!q('SELECT 1 FROM reactions WHERE user_id=? AND article_id=?',[$user['id'],$id])->fetch()){q('INSERT INTO reactions VALUES(?,?)',[$user['id'],$id]);q('UPDATE articles SET likes=likes+1 WHERE id=?',[$id]);}$db->commit();go('detail',['id'=>$id]);
 }elseif($action==='institution'){
  if(!me())go('login');if(!post('name')||!post('contact')||!post('description'))throw new Exception('请填写完整申请');
  q("INSERT INTO institutions(name,contact,description,status,owner_id) VALUES(?,?,?,'pending',?)",[post('name'),post('contact'),post('description'),me()['id']]);flash('机构申请已提交');go('account');
 }elseif($action==='institution_review'){
  requireAdmin();if(!in_array(post('status'),['approved','rejected','pending'],true))throw new Exception('状态错误');
  q('UPDATE institutions SET status=? WHERE id=?',[post('status'),(int)post('id')]);logAction('机构审核',post('id'));go('admin',['tab'=>'institutions']);
 }elseif($action==='category'){
  requireAdmin();if(!post('name')||!post('description'))throw new Exception('请填写栏目名称和简介');
  if((int)post('id'))q('UPDATE categories SET name=?,description=? WHERE id=?',[post('name'),post('description'),(int)post('id')]);else q('INSERT INTO categories(name,description) VALUES(?,?)',[post('name'),post('description')]);go('admin',['tab'=>'categories']);
 }elseif($action==='settings'){
  requireAdmin();foreach(['site_name','slogan','contact'] as $k){q('DELETE FROM settings WHERE name=?',[$k]);q('INSERT INTO settings VALUES(?,?)',[$k,post($k)]);}go('admin',['tab'=>'settings']);
 }elseif($action==='password'){
  if(!me())go('login');$old=q('SELECT password FROM users WHERE id=?',[me()['id']])->fetchColumn();if(!password_verify(post('old'),$old)||strlen(post('password'))<12)throw new Exception('原密码错误或新密码不足12字符');
  q('UPDATE users SET password=? WHERE id=?',[password_hash(post('password'),PASSWORD_DEFAULT),me()['id']]);flash('密码已修改');go('account');
 }else throw new Exception('未知操作');
 }catch(Throwable $ex){if($db->inTransaction())$db->rollBack();$error=$ex instanceof PDOException?'数据库操作失败，请检查输入或联系管理员':$ex->getMessage();}
}
// Access enforced by nsPageInit above.
if($page==='edit' && $id && !q('SELECT id FROM articles WHERE id=?',[$id])->fetch()){http_response_code(404);exit('内容不存在');}
$site=setting('site_name','讲好中国故事网');$user=me();
$seo=[];if($page==='category' && $id>0 && $id===ruralId() && ($rc=ruralCategory()))$seo=['seo_title'=>$rc['name'].' · '.nsLabel(nsCurrent()).' | '.$site,'seo_description'=>$rc['description']];if($page==='detail'&&nsPublicArticle($id))$seo=metadata($id);
if($page==='wuyun')$seo=['seo_title'=>'大地流彩 · 和美中国·舞韵大地 | '.nsLabel(nsCurrent()).' | '.$site,'seo_description'=>'乡村广场舞展演介绍、舞队故事、地方报道与公益传播服务。'];

function cards(array $rows):void{echo '<div class="article-grid">';foreach($rows as $a){echo '<article class="article"><a href="'.e(u('detail',['id'=>$a['id']])).'">';if($a['cover'])echo '<img class="article-img" src="'.e($a['cover']).'" alt="" loading="lazy">';else echo '<div class="article-img"></div>';echo '</a><div class="article-body"><span class="badge">'.e($a['category']).'</span>'.nsArticleBadge((int)$a['id']).'<h4>'.e($a['title']).'</h4><p>'.e($a['summary']).'</p><p class="muted">'.e($a['views']).' 阅读 · '.e($a['likes']).' 点赞</p><a class="btn" href="'.e(u('detail',['id'=>$a['id']])).'">查看详情</a></div></article>';}echo '</div>';if(!$rows)nsEmptyState();}
function banner(string $title,string $desc=''):void{echo '<section class="page-banner"><div class="wrap"><h2>'.e($title).'</h2><p>'.e($desc).'</p></div></section>';}
function articles(string $where='',array $args=[]):array{return q("SELECT a.*,c.name category FROM articles a JOIN categories c ON a.category_id=c.id WHERE a.status='published'".nsPublicWhere('a')." ".$where." ORDER BY a.id DESC LIMIT 100",$args)->fetchAll();}
?>
<!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e(($seo['seo_title']??'')?:$site)?></title><?php if(!empty($seo['seo_description'])):?><meta name="description" content="<?=e($seo['seo_description'])?>"><?php endif;?><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/national.css?v=1"><script defer src="assets/national.js?v=1"></script><link rel="stylesheet" href="/assets/wuyun.css?v=1"><link rel="stylesheet" href="/assets/rural.css?v=2"></head><body>
<div class="topbar"><div class="wrap"><span>欢迎来到<?=e($site)?></span><span><?php if($user):?><a href="<?=u('account')?>"><?=e($user['username'])?> · 个人中心</a><?php else:?><a href="<?=u('login')?>">登录</a> | <a href="<?=u('register')?>">注册</a><?php endif;?></span></div></div>
<header class="header"><div class="wrap"><div class="brand"><div class="logo-mark">中</div><div><h1><?=e($site)?></h1><p>Tell China’s Stories Well</p></div></div><nav class="nav"><a href="<?=u()?>">首页</a><?php foreach($cats as $c):?><a href="<?=u('category',['id'=>$c['id']])?>"><?=e($c['name'])?></a><?php endforeach;?><a href="<?=u('submit')?>">我要投稿</a></nav><form class="search" method="get"><input type="hidden" name="page" value="search"><input type="hidden" name="station" value="<?=e(nsCurrent()['code'])?>"><input name="q" placeholder="请输入关键词" value="<?=e($_GET['q']??'')?>"><button>搜索</button></form></div></header><?php nsStationHeader();?>
<?php if($error||isset($_SESSION['flash'])):?><div class="notice wrap"><?=e($error?:$_SESSION['flash'])?></div><?php unset($_SESSION['flash']);endif;?>
<?php if($page==='wuyun'): wyPage(); elseif($page==='home'):?>
<section class="hero"><div class="hero-inner"><div><h2><?=e(nsHeroTitle())?></h2><p><?=e(nsHeroSlogan())?></p></div></div></section>
<section class="quick"><div class="wrap"><div class="quick-grid"><?php foreach([['▧','故事征集','全民参与讲好身边故事',u('submit')],['◎','国际传播','多语种讲述中国故事',u('category',['id'=>1])],['▷','影像作品','用影像记录中国',u('category',['id'=>5])],['文','文化交流','促进文明互鉴',u('category',['id'=>2])],['体','活动赛事','文体融合活动中心',u('category',['id'=>3])],['⚙','管理后台','内容审核发布管理',u('login')]] as $i):?><a class="quick-item" href="<?=e($i[3])?>"><b><?=e($i[0])?></b><strong><?=e($i[1])?></strong><span><?=e($i[2])?></span></a><?php endforeach;?></div></div></section>
<main class="wrap"><section class="section"><div class="section-title"><h3>今日推荐</h3><a href="<?=u('search')?>">更多 &gt;</a></div><div class="grid-3"><?php $all=articles();$first=$all?($all[count($all)-1]):null;$v=articles('AND a.category_id=?',[5])[0]??null;?><a class="feature" style="background-image:linear-gradient(135deg,#134,#b21)" href="<?=e($first?u('detail',['id'=>$first['id']]):u('search'))?>"><div class="txt"><h4><?=e($first['title']??'暂无推荐')?></h4><p><?=e($first['summary']??'')?></p></div></a><div class="list"><?php foreach(array_slice($all,0,5) as $a):?><a href="<?=u('detail',['id'=>$a['id']])?>"><?=e($a['title'])?><span><?=e(substr($a['created_at'],5,5))?></span></a><?php endforeach;?></div><a class="video-card" href="<?=e($v?u('detail',['id'=>$v['id']]):u('category',['id'=>5]))?>"><div class="thumb">▶</div><h4><?=e($v['title']??'影像中国')?></h4></a></div></section><section class="section"><div class="section-title"><h3>专题栏目</h3></div><?php ruralTeaser();?><?php wyTeaser();?><div class="topic-grid"><?php foreach(['中国梦·我的梦','中国智慧','网络运动汇','公益中国'] as $i=>$t):?><a class="topic" href="<?=u('category',['id'=>$i+1])?>"><?=e($t)?></a><?php endforeach;?></div></section><section class="section"><div class="section-title"><h3>内容矩阵</h3><a href="<?=u('search')?>">更多</a></div><?php cards($all);nsNationalFeed();?></section></main>
<?php elseif($page==='category' && $id>0 && $id===ruralId() && ruralCategory()): ruralPage(ruralCategory());?>
<?php elseif($page==='category'||$page==='search'):
$c=$page==='category'?q('SELECT * FROM categories WHERE id=?',[$id])->fetch():null;$kw=trim((string)($_GET['q']??''));banner($c['name']??'站内搜索',$c['description']??$kw);?><main class="wrap section"><?php if(($c && in_array((int)$c['id'],[2,3],true)) || (!$c && preg_match('/大地流彩|舞韵大地|和美中国/u',$kw)))wyTeaser(); if($c)policyWindow((int)$c['id']); cards($c?articles('AND a.category_id=?',[$id]):articles('AND (a.title LIKE ? OR a.summary LIKE ? OR a.body LIKE ? OR EXISTS (SELECT 1 FROM content_meta m WHERE m.article_id=a.id AND m.tags LIKE ?))',array_fill(0,4,'%'.$kw.'%')));?></main>
<?php elseif($page==='detail'):
$a=nsPublicArticle($id);if(!$a){http_response_code(404);echo '<main class="wrap section">内容不存在或尚未发布。</main>';}else{q('UPDATE articles SET views=views+1 WHERE id=?',[$id]);banner($a['category']);?><main class="wrap section"><article class="card"><h1><?=e($a['title'])?></h1><p class="muted"><?=e($a['author'])?> · <?=e($a['created_at'])?> · <?=e($a['views']+1)?> 阅读</p><?php if($a['cover']):?><img class="detail-cover" src="<?=e($a['cover'])?>" alt="作品封面"><?php endif;?><p><strong><?=e($a['summary'])?></strong></p><div class="bodycopy"><?=nl2br(e($a['body']))?></div><?php $m=metadata((int)$a['id']);if(!empty($m['tags'])):?><p><?php foreach(preg_split('/[,，、]+/u',$m['tags']) as $tag):?><a class="badge" href="<?=u('search',['q'=>trim($tag)])?>"><?=e($tag)?></a> <?php endforeach;?></p><?php endif;if(!empty($m['source'])):?><p class="muted">来源：<?=e($m['source'])?></p><?php endif;?><?php if($a['video']):?><?php if(preg_match('/\.(mp4|webm|ogg)(\?|$)/i',$a['video'])):?><video controls preload="metadata" src="<?=e($a['video'])?>"></video><?php else:?><p><a target="_blank" rel="noopener noreferrer" href="<?=e($a['video'])?>">打开视频作品 ↗</a></p><?php endif;endif;?><form method="post"><?=csrf()?><input type="hidden" name="action" value="like"><button class="btn">点赞 · <?=e($a['likes'])?></button></form></article><?php if((int)$a['category_id']===ruralId())ruralWindow();else policyWindow((int)$a['category_id']);?></main><?php }?>
<?php elseif(in_array($page,['login','register','setup'])): ?><main class="wrap section"><div class="login"><h2><?=e(['login'=>'账号登录','register'=>'用户注册','setup'=>'首次初始化'][$page])?></h2><?php formStart($page);if($page==='setup')field('服务器初始化令牌','token','','password');field('用户名','username');field('密码','password','','password');finish('确认');?><p><a href="<?=u('register')?>">注册账号</a> · <a href="<?=u('login')?>">登录</a><?php if(!countRows("SELECT COUNT(*) FROM users WHERE role='admin'")):?> · <a href="<?=u('setup')?>">初始化管理员</a><?php endif;?></p></div></main>
<?php elseif($page==='submit'||$page==='edit'):banner($page==='edit'?'编辑内容':'我要投稿','面向全国征集中国故事、文化故事、体育故事、公益故事与影像作品');?><main class="wrap section"><?php if($page==='submit' && ($_GET['topic']??'')==='wuyun'):?><p>舞韵大地专题投稿 · 请注明舞队、所在地及素材授权。本站投稿不代办展演报名。</p><?php endif;?>
<?php if(!$user && ($_GET['topic']??'')==='wuyun'):?><p>投稿须登录。<a href="<?=e(u('login',['wuyun'=>'submit']))?>">登录后继续投稿</a></p><?php elseif(!$user):?><p>投稿须登录。<a href="<?=e(($_GET['topic']??'')==='rural'?ruralLogin('submit'):u('login'))?>">立即登录</a></p><?php else: $a=$page==='edit'?(q('SELECT * FROM articles WHERE id=?',[$id])->fetch()?:[]):[];formStart('save');echo '<input type="hidden" name="edit" value="'.e($a['id']??0).'"><input type="hidden" name="imported" value="0">';if($page==='submit' && ($_GET['topic']??'')==='wuyun'){$a['category_id']=ruralId()?:2;$a['topic_tags']='舞韵大地,乡村振兴';}if($page==='submit' && ($_GET['topic']??'')==='rural' && ruralId())$a['category_id']=ruralId();articleFields($a);if(nsIsEditor()):?><div class="field"><label>发布状态</label><select name="status"><?php foreach(admin()?['draft'=>'草稿','pending'=>'待审核','published'=>'已发布','rejected'=>'退回']:['draft'=>'草稿','pending'=>'待审核'] as $k=>$v):?><option value="<?=$k?>" <?=($a['status']??'draft')===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select></div><?php endif;finish(nsIsEditor()?'保存内容':'提交审核');endif;?></main>
<?php elseif($page==='account'||$page==='institution'):banner('个人中心');?><main class="wrap section"><?php if(!$user):?><a href="<?=u('login')?>">请登录</a><?php else:?><p><a class="btn" href="<?=u('submit')?>">新增投稿</a> <a class="btn" href="<?=u('institution')?>">机构认证申请</a> <?php if(nsIsEditor()):?><a class="btn" href="<?=u('admin')?>">管理后台</a><?php endif;?></p><h3>我的投稿</h3><?php foreach(q('SELECT * FROM articles WHERE owner_id=? ORDER BY id DESC',[$user['id']])->fetchAll() as $a):?><p><?=e($a['title'])?> · <?=e(['published'=>'已发布','draft'=>'草稿','pending'=>'待审核','rejected'=>'已退回'][$a['status']]??$a['status'])?></p><?php endforeach;?><h3>我的机构申请</h3><?php foreach(q('SELECT * FROM institutions WHERE owner_id=?',[$user['id']])->fetchAll() as $i):?><p><?=e($i['name'])?> · <?=e(['approved'=>'已认证','pending'=>'待审核','rejected'=>'已退回'][$i['status']])?></p><?php endforeach;if($page==='institution'){formStart('institution');field('机构名称','name');field('联系方式','contact');area('机构介绍与认证材料说明','description');finish('提交申请');}else{formStart('password');field('原密码','old','','password');field('新密码（至少12字符）','password','','password');finish('修改密码');}formStart('logout');finish('退出登录');endif;?></main>
<?php elseif($page==='admin'): $tab=$_GET['tab']??'overview';?><div class="admin-shell"><aside class="side"><h2>管理后台</h2><?php foreach(nsAdminNav() as $k=>$v):?><a class="<?=$tab===$k?'active':''?>" href="<?=u('admin',['tab'=>$k])?>"><?=e($v)?></a><?php endforeach;?><a href="<?=u('account')?>">账号与退出</a></aside><main class="main"><h1>运营管理</h1><div class="stats"><?php foreach(nsAdminMetrics() as $k=>$sql):?><div class="stat"><p><?=e($k)?></p><b><?=(int)$sql?></b></div><?php endforeach;?></div><section class="section">
<?php if(in_array($tab,['overview','content','pending','video'],true)): nsRenderAdminContent();
 elseif($tab==='stations'):nsRenderStationsAdmin();
 elseif($tab==='media'):smWorkspace();
 elseif($tab==='categories'):foreach([...$cats,['id'=>0,'name'=>'','description'=>'']] as $c){formStart('category');echo '<input type="hidden" name="id" value="'.e($c['id']).'">';field('栏目名称','name',$c['name']);area('栏目简介','description',$c['description']);finish($c['id']?'更新栏目':'新增栏目');}
elseif($tab==='institutions'):foreach(q('SELECT * FROM institutions ORDER BY id DESC')->fetchAll() as $i):?><div class="card"><h3><?=e($i['name'])?></h3><p><?=e($i['contact'])?> · <?=e($i['status'])?></p><p><?=e($i['description'])?></p><form method="post"><?=csrf()?><input type="hidden" name="action" value="institution_review"><input type="hidden" name="id" value="<?=e($i['id'])?>"><select name="status"><option value="approved">通过</option><option value="rejected">退回</option><option value="pending">待审</option></select><button>确认</button></form></div><?php endforeach;
elseif($tab==='settings'):formStart('settings');field('网站名称','site_name',$site);field('宣传标语','slogan',setting('slogan','传播中国声音　展现中国形象'));field('联系信息','contact',setting('contact','待配置'));finish('保存设置');
elseif($tab==='chatgpt'):?><div class="card"><h3>ChatGPT 直连发布</h3><p>API 状态：<?=strlen(getenv('CONTENT_API_TOKEN')?:'')>=32?'已配置':'未配置'?> · 直接发布：<?=getenv('CONTENT_API_ALLOW_PUBLISH')==='1'?'已授权':'默认关闭'?></p><p>设定 CONTENT_API_TOKEN、PUBLIC_BASE_URL，并在 ChatGPT Actions 配置 Bearer Token 和 OpenAPI 文件。密钥仅存服务器，不显示在网页。</p><a class="btn" href="api/openapi.json">查看接口定义</a> <a class="btn" href="<?=u('edit')?>">打开 JSON 导入工作台</a><h4>最近 API 投稿</h4><div class="table-scroll"><table><tr><th>请求编号</th><th>内容</th><th>状态</th><th>时间</th></tr><?php foreach(q('SELECT r.*,a.title,a.status FROM api_requests r JOIN articles a ON a.id=r.article_id ORDER BY r.created_at DESC LIMIT 50')->fetchAll() as $r):?><tr><td><?=e($r['request_id'])?></td><td><a href="<?=u('edit',['id'=>$r['article_id']])?>"><?=e($r['title'])?></a></td><td><?=e($r['status'])?></td><td><?=e($r['created_at'])?></td></tr><?php endforeach;?></table></div></div><?php
elseif($tab==='audit'):?><div class="table-scroll"><table><tr><th>用户编号</th><th>操作</th><th>详情</th><th>时间</th></tr><?php foreach(q('SELECT * FROM audit ORDER BY id DESC LIMIT 200')->fetchAll() as $a):?><tr><td><?=e($a['user_id'])?></td><td><?=e($a['action'])?></td><td><?=e($a['detail'])?></td><td><?=e($a['created_at'])?></td></tr><?php endforeach;?></table></div><?php endif;?></section></main></div>
<?php else: http_response_code(404);?><main class="wrap section">页面不存在</main><?php endif;?>
<?php smPublic(); ?><footer class="footer"><div class="wrap"><div class="footer-grid"><div><h3><?=e($site)?></h3><p>以文化传播、体育融合、公益项目、国际交流和AI数字传播为核心，打造新时代中国故事传播生态平台。</p></div><div><h4>平台栏目</h4><p>故事中国<br>文化中国<br>体育中国<br>影像中国</p></div><div><h4>联系我们</h4><p><?=e(setting('contact','联系方式待配置'))?></p></div></div><div class="copyright">© 2026 <?=e($site)?> · 示例内容仅供测试 · ICP备案信息待配置</div></div></footer></body></html>
