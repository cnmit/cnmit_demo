<?php
// Shared content contract for the web editor and machine publishing API.
function clipText(string $str,int $n):string{if(function_exists('mb_substr'))return mb_substr($str,0,$n,'UTF-8');preg_match('/^.{0,'. $n .'}/us',$str,$m);return $m[0]??'';}
function cleanText($v):string{return is_string($v)?trim($v):'';}
function extractSummary(string $body):string{
 $clean=trim(preg_replace('/\s+/u',' ',strip_tags($body))??'');
 return clipText($clean,120);
}
function normalizeContent(array $a):array{
 $out=[];foreach(['title','author','summary','body','cover','video','tags','source','seo_title','seo_description','rights','request_id'] as $key)$out[$key]=cleanText($a[$key]??'');
 $out['category_id']=filter_var($a['category_id']??null,FILTER_VALIDATE_INT)?:0;
 $out['summary']=$out['summary']?:extractSummary($out['body']);
 $out['seo_title']=$out['seo_title']?:$out['title'];
 $out['seo_description']=$out['seo_description']?:$out['summary'];
 return $out;
}
function validateContent(array $a,bool $publish=false):void{
 if(!q('SELECT id FROM categories WHERE id=?',[$a['category_id']])->fetch())throw new InvalidArgumentException('栏目不存在，请先查询栏目列表');
 foreach(['title','author','summary','body'] as $k)if($a[$k]==='')throw new InvalidArgumentException('缺少必要字段：'.$k);
 foreach(['title'=>255,'author'=>100,'summary'=>4000,'body'=>200000,'cover'=>2000,'video'=>2000,'tags'=>1000,'source'=>2000,'seo_title'=>255,'seo_description'=>1000,'rights'=>2000] as $k=>$limit)if(strlen($a[$k])>$limit)throw new InvalidArgumentException('字段过长：'.$k);
 if(!validUrl($a['cover'])||!validUrl($a['video']))throw new InvalidArgumentException('图片与视频必须使用 HTTP/HTTPS 链接');
 if($publish&&(!$a['source']||!$a['rights']||preg_match('/待核实|待确认|未知|未授权/u',$a['source'].' '.$a['rights'])))throw new InvalidArgumentException('直接发布前必须补充来源与素材授权说明');
}
function metadata(int $id):array{return q('SELECT * FROM content_meta WHERE article_id=?',[$id])->fetch()?:[];}
function saveMeta(int $id,array $a,string $origin):void{
 q('DELETE FROM content_meta WHERE article_id=?',[$id]);
 q('INSERT INTO content_meta(article_id,tags,source,rights,seo_title,seo_description,origin,updated_at) VALUES(?,?,?,?,?,?,?,?)',[$id,$a['tags'],$a['source'],$a['rights'],$a['seo_title'],$a['seo_description'],$origin,date('Y-m-d H:i:s')]);
}
