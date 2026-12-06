<?php
require __DIR__.'/../app/routes.php';
function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
$cases=[
 ['home',[], '/'],
 ['home',['station'=>'beijing'],'/beijing/'],
 ['detail',['id'=>29,'station'=>'cn'],'/cn/articles/29/'],
 ['home',['station'=>'beijing','services'=>'organization'],'/beijing/services/organization/'],
 ['search',['station'=>'cn','q'=>'中国 / 茶?&'],'/cn/search/filter/q/'.rawurlencode('中国 / 茶?&').'/'],
 ['home',['services'=>'desk','service'=>'linkmedia','status'=>'reviewing'],'/cn/services/desk/filter/service/linkmedia/status/reviewing/'],
 ['admin',['tab'=>'stations','station'=>'beijing'],'/beijing/admin/filter/tab/stations/'],
];
foreach($cases as [$page,$args,$expected]){
 $path=storyPath($page,$args);check($path===$expected,'generate '.$page);
 $decoded=storyDecodePath($path);check($decoded!==null,'decode '.$page);
 check(storyPath($decoded['page']??'home',array_diff_key($decoded,['page'=>true]))===$path,'round trip '.$path);
}
check(storyDecodePath('/cn/unknown/')===null,'unknown route');
check(storyDecodePath('/cn/admin/filter/station/beijing/')===null,'reserved parameter');
$html=storyRewriteHtml('<link href="assets/style.css"><a href="index.php?page=detail&amp;id=29&amp;station=cn">文章</a><form method="get"><input name="q"></form><form method="post"></form><img src="https://example.org/photo.jpg">');
check(str_contains($html,'href="/assets/style.css"'),'asset root');
check(str_contains($html,'href="/cn/articles/29/"'),'legacy link');
check(str_contains($html,'method="get" action="/index.php"'),'GET form destination');
check(str_contains($html,'<form method="post">'),'POST keeps current route');
check(str_contains($html,'src="https://example.org/photo.jpg"'),'external asset unchanged');
echo "ROUTES_TESTS_PASSED\n";
