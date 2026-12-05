<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit('CLI only');}

/** Apply integration hooks to either V3 or the live V4, without replacing footer/runtime. */
function nationalPatch(string $name,string $s): string
{
    if($name==='public/api/openapi.json'){
        $schema=json_decode($s,true,512,JSON_THROW_ON_ERROR);
        $schema['info']['version']='5.0.0';
        $schema['info']['description']='全国分站内容投递接口。先查询栏目与分站，再指定 station_code 投递；默认草稿，由总站审核发布。';
        $schema['paths']['/api/stations.php']=['get'=>[
            'operationId'=>'listStations','description'=>'查询当前开放的全国总站和地区分站编号、代码、名称。地区代码以此接口返回为准。',
            'responses'=>$schema['paths']['/api/categories.php']['get']['responses'],
        ]];
        $props=&$schema['paths']['/api/create.php']['post']['requestBody']['content']['application/json']['schema']['properties'];
        $props['station_code']=['type'=>'string','description'=>'listStations 返回的分站代码，如 beijing；省略时投递全国总站 cn。'];
        $props['station_id']=['type'=>'integer','description'=>'可用分站编号代替代码；同时传入时必须与 station_code 一致。'];
        return json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
    }
    if(str_contains($s,'NATIONAL_STATIONS_V1'))return $s;
    $one=function(string $before,string $after)use(&$s,$name):void{
        if(substr_count($s,$before)!==1)throw new RuntimeException($name.': incompatible source at '.substr($before,0,100));
        $s=str_replace($before,$after,$s);
    };
    if($name==='app/bootstrap.php'){
        $one("function u(string \$page='home',array \$args=[]): string{return 'index.php?'.http_build_query(['page'=>\$page]+\$args);}","function u(string \$page='home',array \$args=[]): string{if(function_exists('nsUrlArgs'))\$args=nsUrlArgs(\$page,\$args);return 'index.php?'.http_build_query(['page'=>\$page]+\$args);}");
        $s.="\n// NATIONAL_STATIONS_V1\nrequire_once __DIR__.'/national.php';\nnsEnsureSchema();\n";
    }elseif($name==='public/index.php'){
        $one("\$cats=categories();\$catIds=array_column(\$cats,'id');","// NATIONAL_STATIONS_V1\nnsPageInit(\$page);\n\$cats=categories();\$catIds=array_column(\$cats,'id');");
        $one("function articleFields(array \$a=[]):void{","function articleFields(array \$a=[]):void{\n nsArticleField(\$a);");
        $one(" if(\$action==='setup'){"," if(nsAdminAction(\$action)){}\n elseif(\$action==='setup'){");
        $one("\$edit=(int)post('edit');if(\$edit)requireAdmin();","\$edit=(int)post('edit');if(\$edit&&!nsCanEditArticle(\$edit))throw new Exception('无权编辑这篇文章');\n  \$targetStation=nsTargetStation(\$_POST,\$edit);");
        $one("?post('status'):'pending';","?post('status'):((nsIsEditor()&&post('status')==='draft')?'draft':'pending');");
        $one("  logAction('保存内容',post('title'));","  nsSetArticleStation(\$savedId,\$targetStation);\n  logAction('保存内容',post('title'));");
        $one("if(\$page==='admin'||\$page==='edit')requireAdmin();","// Access enforced by nsPageInit above.");
        $one("go(\$a['role']==='admin'?'admin':'account');","go(nsIsEditor()?'admin':'account');");
        $one("if(!q(\"SELECT id FROM articles WHERE id=? AND status='published'\",[\$id])->fetch())throw new Exception('文章不存在');","if(!nsPublicArticle(\$id))throw new Exception('文章不存在');");
        $one("\$seo=[];if(\$page==='detail'&&q(\"SELECT id FROM articles WHERE id=? AND status='published'\",[\$id])->fetch())\$seo=metadata(\$id);","\$seo=[];if(\$page==='detail'&&nsPublicArticle(\$id))\$seo=metadata(\$id);");
        $one(".e(\$a['category']).'</span><h4>'",".e(\$a['category']).'</span>'.nsArticleBadge((int)\$a['id']).'<h4>'");
        $one("if(!\$rows)echo '<p>暂无内容。</p>';","if(!\$rows)nsEmptyState();");
        $one("WHERE a.status='published' \".\$where.","WHERE a.status='published'\".nsPublicWhere('a').\" \".\$where.");
        $one("\$a=q(\"SELECT a.*,c.name category FROM articles a JOIN categories c ON c.id=a.category_id WHERE a.id=? AND a.status='published'\",[\$id])->fetch();","\$a=nsPublicArticle(\$id);");
        $one('<link rel="stylesheet" href="assets/style.css">','<link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/national.css?v=1"><script defer src="assets/national.js?v=1"></script>');
        $one('</div></header>','</div></header><?php nsStationHeader();?>');
        $one('<input type="hidden" name="page" value="search">','<input type="hidden" name="page" value="search"><input type="hidden" name="station" value="<?=e(nsCurrent()[\'code\'])?>">');
        $one('<h2>讲好中国故事</h2>','<h2><?=e(nsHeroTitle())?></h2>');
        $one("<?=e(setting('slogan','传播中国声音　展现中国形象'))?>","<?=e(nsHeroSlogan())?>");
        $one('<?php cards($all);?>','<?php cards($all);nsNationalFeed();?>');
        $one("articleFields(\$a);if(admin()):?>","articleFields(\$a);if(nsIsEditor()):?>");
        $one("foreach(['draft'=>'草稿','pending'=>'待审核','published'=>'已发布','rejected'=>'退回'] as \$k=>\$v)","foreach(admin()?['draft'=>'草稿','pending'=>'待审核','published'=>'已发布','rejected'=>'退回']:['draft'=>'草稿','pending'=>'待审核'] as \$k=>\$v)");
        $one("finish(admin()?'保存内容':'提交审核');","finish(nsIsEditor()?'保存内容':'提交审核');");
        $one("go(admin()?'admin':'account');","go(nsIsEditor()?'admin':'account');");
        $one("<?php if(admin()):?><a class=\"btn\" href=\"<?=u('admin')?>\">管理后台</a>","<?php if(nsIsEditor()):?><a class=\"btn\" href=\"<?=u('admin')?>\">管理后台</a>");
        $start=strpos($s,"<?php foreach(['overview'=>'数据概览'");
        if($start===false)throw new RuntimeException('Sidebar not found');
        $end=strpos($s,' as $k=>$v):?>',$start);
        if($end===false)throw new RuntimeException('Sidebar end not found');
        $s=substr_replace($s,'<?php foreach(nsAdminNav()',$start,$end-$start);
        $statsStart=strpos($s,"<?php foreach(['文章总量'=>");
        $statsEnd=$statsStart===false?false:strpos($s,' as $k=>$sql):?>',$statsStart);
        if($statsStart===false||$statsEnd===false)throw new RuntimeException('Metrics not found');
        $s=substr_replace($s,'<?php foreach(nsAdminMetrics()',$statsStart,$statsEnd-$statsStart);
        $one('<?=countRows($sql)?>','<?=(int)$sql?>');
        $start=strpos($s,"<?php if(in_array(\$tab,['overview','content','pending','video'])):");
        $end=$start===false?false:strpos($s,"<?php elseif(\$tab==='categories'):",$start);
        if($start===false||$end===false)throw new RuntimeException('Content section not found');
        $s=substr_replace($s,"<?php if(in_array(\$tab,['overview','content','pending','video'],true)): nsRenderAdminContent();\n elseif(\$tab==='stations'):nsRenderStationsAdmin();\n ",$start,$end-$start);
        $s=str_replace("\n <?php elseif(\$tab==='categories'):","\n elseif(\$tab==='categories'):",$s);
    }elseif($name==='public/api/content.php'){
        $one(" if(\$method==='GET'&&\$op==='categories')", " // NATIONAL_STATIONS_V1\n if(\$method==='GET'&&\$op==='stations')response(200,['stations'=>array_map(fn(\$s)=>['id'=>(int)\$s['id'],'code'=>\$s['code'],'name'=>nsLabel(\$s),'region_group'=>\$s['region_group']],nsStations())]);\n if(\$method==='GET'&&\$op==='categories')");
        $one(" validateContent(\$a,\$mode==='published');"," \$targetStation=nsTargetStation(\$input,0,true);\n validateContent(\$a,\$mode==='published');");
        $one("\$normalized=json_encode([\$a,\$mode],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);","\$hashInput=[\$a,\$mode];if(array_key_exists('station_code',\$input)||array_key_exists('station_id',\$input))\$hashInput[]=\$targetStation;\n \$normalized=json_encode(\$hashInput,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);");
        $one(" saveMeta(\$id,\$a,'chatgpt_api');"," saveMeta(\$id,\$a,'chatgpt_api');\n nsSetArticleStation(\$id,\$targetStation);");
        $one("  \$a['id']=(int)\$a['id'];\$a['replayed']=\$replay;","  \$a['id']=(int)\$a['id'];\$a['replayed']=\$replay;\n  \$station=nsStation(nsArticleStationId(\$id));\$a['station_code']=\$station['code'];\$a['station_name']=nsLabel(\$station);");
        $one("  return \$a;","  if(\$a['editor_url'])\$a['editor_url'].='&station='.rawurlencode(\$station['code']);\n  if(\$a['public_url'])\$a['public_url'].='&station='.rawurlencode(\$station['code']);\n  return \$a;");
    }elseif($name==='public/assets/editor.js'){
        $one("'title','category_id','author'","'title','category_id','station_id','author'");
        $one("'。正文用纯文本，标签逗号分隔", "'。station_id 可选：'+Array.from(F('station_id').options).map(o=>o.value+'='+o.textContent).join('；')+'。正文用纯文本，标签逗号分隔");
        $one("for(const k of fields){if(k in a){if(k==='category_id')", "if(a.station_id!==undefined&&!Array.from(F('station_id').options).some(o=>o.value===String(a.station_id)))throw Error('分站编号无效');for(const k of fields){if(k in a){if(k==='category_id'||k==='station_id')");
        $one("k==='category_id'?Number(V(k))", "(k==='category_id'||k==='station_id')?Number(V(k))");
        $s.="\n// NATIONAL_STATIONS_V1\n";
    }
    return $s;
}

if(realpath($_SERVER['SCRIPT_FILENAME']??'')!==__FILE__)return;
$root=realpath($argv[1]??dirname(__DIR__));
if(!$root||!is_file($root.'/app/bootstrap.php'))throw new RuntimeException('Provide the existing website project root');
$files=['app/bootstrap.php','public/index.php','public/api/content.php','public/assets/editor.js','public/api/openapi.json'];
$outputs=[];
// Install service and assets before switching existing entry points to the new hooks.
foreach(['app/national.php','app/national-views.php','public/assets/national.css','public/assets/national.js','public/api/stations.php'] as $name){
    $payload=dirname(__DIR__).'/'.$name;
    if(!is_file($payload))throw new RuntimeException('Missing upgrade payload: '.$name);
    $old=is_file($root.'/'.$name)?file_get_contents($root.'/'.$name):null;$new=file_get_contents($payload);
    if($new!==$old)$outputs[$name]=[$old,$new];
}
foreach($files as $name){$old=file_get_contents($root.'/'.$name);$new=nationalPatch($name,$old);if($new!==$old)$outputs[$name]=[$old,$new];}
if(!$outputs){echo "NATIONAL_ALREADY_APPLIED\n";exit;}
$backup=$root.'/data/upgrade-backups/national-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
if(!mkdir($backup,0700,true))throw new RuntimeException('Cannot create private backup');
$metadata=[];
foreach($outputs as $name=>[$old,$new]){
    $path=$root.'/'.$name;$saved=$backup.'/'.$name;
    $reference=is_file($path)?$path:dirname($path);
    $metadata[$name]=['uid'=>fileowner($reference),'gid'=>filegroup($reference),'mode'=>is_file($path)?fileperms($path)&0777:0644];
    if(!is_dir(dirname($saved)))mkdir(dirname($saved),0700,true);
    if($old!==null&&file_put_contents($saved,$old)===false)throw new RuntimeException('Backup failed: '.$name);
    $tmp=$path.'.national-next';if(file_put_contents($tmp,$new)===false)throw new RuntimeException('Cannot stage: '.$name);
    if(str_ends_with($name,'.php')){
        $out=[];$code=0;exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1',$out,$code);
        if($code!==0)throw new RuntimeException('PHP lint failed: '.implode("\n",$out));
    }
    // Atomic replacement creates a new inode. Preserve owner as well as mode,
    // otherwise a root-run update of a www-owned 0600 PHP file breaks FPM.
    $meta=$metadata[$name];
    if(fileowner($tmp)!==$meta['uid']&&!chown($tmp,$meta['uid']))throw new RuntimeException('Cannot preserve file owner: '.$name);
    if(filegroup($tmp)!==$meta['gid']&&!chgrp($tmp,$meta['gid']))throw new RuntimeException('Cannot preserve file group: '.$name);
    if(!chmod($tmp,$meta['mode']))throw new RuntimeException('Cannot preserve file permissions: '.$name);
}
$installed=[];
try{
    file_put_contents($backup.'/manifest.json',json_encode(array_map(fn($v)=>$v[0]!==null,$outputs),JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    file_put_contents($backup.'/metadata.json',json_encode($metadata,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    foreach($outputs as $name=>$_){$path=$root.'/'.$name;$tmp=$path.'.national-next';if(!rename($tmp,$path))throw new RuntimeException('Cannot install '.$name);$installed[]=$name;}
}catch(Throwable $e){foreach(array_reverse($installed) as $name){if(is_file($backup.'/'.$name))copy($backup.'/'.$name,$root.'/'.$name);else unlink($root.'/'.$name);}throw $e;}
echo 'NATIONAL_INSTALLED '.count($installed).' files'.PHP_EOL.'BACKUP '.$backup.PHP_EOL;
