<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function response(int $code,array $out):never{http_response_code($code);echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$token=getenv('CONTENT_API_TOKEN')?:'';
$auth=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
if(strlen($token)<32||!hash_equals('Bearer '.$token,$auth))response(401,['error'=>'Unauthorized: API token missing or invalid']);
try{
 require dirname(__DIR__,2).'/app/bootstrap.php';
 $method=$_SERVER['REQUEST_METHOD'];
 $op=$_GET['op']??'';
 $base=rtrim(getenv('PUBLIC_BASE_URL')?:'','/');
 if(!filter_var($base,FILTER_VALIDATE_URL)||!in_array(parse_url($base,PHP_URL_SCHEME),['http','https'],true))$base='';
 function articleResult(int $id,bool $replay=false):array{
  global $base;
  $a=q('SELECT id,title,status,category_id FROM articles WHERE id=?',[$id])->fetch();
  if(!$a)response(404,['error'=>'内容不存在']);
  $a['id']=(int)$a['id'];$a['replayed']=$replay;
  $station=nsStation(nsArticleStationId($id));$a['station_code']=$station['code'];$a['station_name']=nsLabel($station);
  $a['editor_url']=$base?$base.'/index.php?page=edit&id='.$id:null;
  $a['public_url']=$a['status']==='published'&&$base?$base.'/index.php?page=detail&id='.$id:null;
  if($a['editor_url'])$a['editor_url'].='&station='.rawurlencode($station['code']);
  if($a['public_url'])$a['public_url'].='&station='.rawurlencode($station['code']);
  return $a;
 }
 // NATIONAL_STATIONS_V1
 if($method==='GET'&&$op==='stations')response(200,['stations'=>array_map(fn($s)=>['id'=>(int)$s['id'],'code'=>$s['code'],'name'=>nsLabel($s),'region_group'=>$s['region_group']],nsStations())]);
 if($method==='GET'&&$op==='categories')response(200,['categories'=>categories()]);
 if($method==='GET'&&$op==='status'){
  $rid=(string)($_GET['request_id']??'');
  $found=q('SELECT article_id FROM api_requests WHERE request_id=?',[$rid])->fetch();
  if(!$found)response(404,['error'=>'未找到该请求编号']);
  response(200,articleResult((int)$found['article_id']));
 }
 if($method!=='POST'||$op!=='create')response(405,['error'=>'Unsupported operation']);
 if(stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)response(415,['error'=>'Content-Type must be application/json']);
 $raw=file_get_contents('php://input',false,null,0,300001);
 if(strlen($raw)>300000)response(413,['error'=>'Payload too large']);
 $input=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if(!is_array($input)||array_is_list($input))response(400,['error'=>'Expected JSON object']);
 $a=normalizeContent($input);
 $rid=$a['request_id'];if(!preg_match('/^[A-Za-z0-9_-]{8,100}$/D',$rid))response(422,['error'=>'request_id must be 8–100 letters, digits, underscores or hyphens']);
 $mode=$input['mode']??'draft';if(!in_array($mode,['draft','pending','published'],true))response(422,['error'=>'Invalid mode']);
 if($mode==='published'&&(getenv('CONTENT_API_ALLOW_PUBLISH')!=='1'||($input['confirm_publish']??false)!==true))response(403,['error'=>'直接发布未授权；请改存草稿或待审核，或由站点管理员开启发布授权']);
 $targetStation=nsTargetStation($input,0,true);
 validateContent($a,$mode==='published');
 $hashInput=[$a,$mode];if(array_key_exists('station_code',$input)||array_key_exists('station_id',$input))$hashInput[]=$targetStation;
 $normalized=json_encode($hashInput,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);$hash=hash('sha256',$normalized);
 $db->beginTransaction();
 $found=q('SELECT * FROM api_requests WHERE request_id=?',[$rid])->fetch();
 if($found){$db->commit();if(!hash_equals($found['payload_hash'],$hash))response(409,['error'=>'请求编号已用于不同内容，请使用新编号']);response(200,articleResult((int)$found['article_id'],true));}
 q('INSERT INTO articles(category_id,title,author,summary,body,contact,cover,video,status,owner_id,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$a['category_id'],$a['title'],$a['author'],$a['summary'],$a['body'],'',$a['cover'],$a['video'],$mode,0,date('Y-m-d H:i:s')]);
 $id=(int)$db->lastInsertId();
 saveMeta($id,$a,'chatgpt_api');
 nsSetArticleStation($id,$targetStation);
 q('INSERT INTO api_requests(request_id,article_id,payload_hash,created_at) VALUES(?,?,?,?)',[$rid,$id,$hash,date('Y-m-d H:i:s')]);
 q('INSERT INTO audit(user_id,action,detail,created_at) VALUES(?,?,?,?)',[0,'API 内容创建',$rid.' '.$mode,date('Y-m-d H:i:s')]);
 $db->commit();
 response(201,articleResult($id));
}catch(InvalidArgumentException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();response(422,['error'=>$e->getMessage()]);}
catch(JsonException $e){response(400,['error'=>'无效 JSON']);}
catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Content API: '.$e->getMessage());response(500,['error'=>'服务异常，请检查后重试相同 request_id']);}
