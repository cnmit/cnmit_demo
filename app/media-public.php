<?php
declare(strict_types=1);

function smEditorialTracks(): array {
    return [
        'culture'=>['地方文化档案','记录手艺、街巷与生活记忆。','从一位讲述者、一件实物或一段地方记忆切入。把口述与档案、照片或现场记录相互印证，保留地域差异与讲述者自己的声音。','提交人物、技艺或地方记忆线索'],
        'matrix'=>['融媒内容与渠道','让同一故事适合不同读者。','以图文交代来龙去脉，用短片保留人物与现场声音，用图集呈现过程。转载和跨平台传播前，核对素材许可、署名和原文链接。','提交图文、短片或声音作品'],
        'mcn'=>['创作者与MCN共创','从作品共创到产业协作。','面向创作者、工作室、高校及内容产业园，征集具备明确选题、团队、交付能力的共创提议。可提出采编训练、短片制作或地方内容共创方向。','提交作品集或共创建议'],
        'government'=>['地方融媒体协作','开放选题共创与授权交流。','欢迎地方融媒体机构提出联合选题、素材互换或作品联展建议。先约定采编分工、授权范围、署名与发布渠道，再由各方各自审核。','提交机构协作建议'],
    ];
}
function smLocalPrompts(array $s): array {
    $specific=[
        'beijing'=>['从一条胡同观察街区生活的变化','记录一位传统技艺从业者如何带徒','跟访一个社区体育或阅读项目'],
        'heilongjiang'=>['冰雪运动怎样走进校园和社区','记录一处工业遗存与一代人的工作记忆','以一份家常食谱讲述东北生活'],
        'guangdong'=>['从一项手艺讲述岭南生活','观察不同代际如何参与社区节庆','用一段口述记录制造业从业者的日常'],
    ];
    $group=[
        '华北'=>['街巷与邻里的日常变化','在地手艺及其学徒故事'],
        '东北'=>['冰雪运动与社区生活','工业记忆与家庭口述'],
        '华东'=>['传统工艺如何进入当代生活','从街区与水岸记录地方生活'],
        '华中'=>['从河流、集市与社区讲述地方生活','传统技艺如何传给下一代'],
        '华南'=>['地方节庆与社区共同记忆','讲述一门手艺的制作与传承'],
        '西南'=>['从乡镇集市记录地方饮食','在地技艺、社区与代际传承'],
        '西北'=>['从一处交通节点讲述人员往来','地方手艺与日常器物'],
        '港澳台'=>['记录街区与家庭的地方记忆','从饮食或民间技艺观察代际传承'],
    ];
    return $specific[$s['code']]??$group[$s['region_group']]??['记录一位亲历者的地方记忆','观察一项社区文化实践'];
}
function smPublic(): void {
    if(($_GET['page']??'home')!=='home'||!(int)nsCurrent()['enabled'])return;
    $s=nsCurrent();$main=$s['code']==='cn';$tracks=smEditorialTracks();
    $view=$_GET['media']??'';$view=is_string($view)&&isset($tracks[$view])?$view:'';
    $link=fn(string $key)=>u('home',$key===''?[]:['media'=>$key]).'#media-center';
    ?>
    <section class="wrap section" id="media-center" aria-labelledby="media-center-title">
      <div class="section-title"><h2 id="media-center-title"><?=e($main?'总站融媒体中心':$s['name'].'分站 · 融媒体中心')?></h2><a href="<?=e($main?u('submit'):u('home',['station'=>'cn']).'#media-center')?>"><?=$main?'投稿与协作':'访问总站融媒体中心'?> →</a></div>
      <p><?=e($main?'从地方线索到全国传播：汇集各地作品，组织跨站选题，为创作者与融媒体机构提供协作入口。':'记录'.$s['name'].'的人物、生活与文化。欢迎在地居民、创作者和机构提供可核实的线索与原创作品。')?></p>
      <nav class="topic-grid" aria-label="融媒体栏目">
        <?php foreach($tracks as $key=>[$name,$tag]):?>
          <a class="card" style="color:inherit;text-decoration:none" href="<?=e($link($key))?>" <?=($view===$key?'aria-current="page"':'')?>><h3><?=e($name)?></h3><p><?=e($tag)?></p><span class="badge">查看栏目 →</span></a>
        <?php endforeach;?>
      </nav>
      <?php if($view!==''):[$title,,$body,$cta]=$tracks[$view];?>
        <article class="card" style="margin-top:1rem"><h3><?=e($title)?></h3><p><?=e($body)?></p>
        <?php if($view==='mcn'||$view==='government'):?><p class="muted">此栏目面向合作建议和作品征集。具体合作单位、园区及活动以正式发布为准。</p><?php endif;?>
        <a class="btn" href="<?=e(u('submit',['media'=>$view]))?>"><?=e($cta)?></a> <a href="<?=e($link(''))?>">返回融媒体中心</a></article>
      <?php elseif($main):?>
        <article class="card" style="margin-top:1rem"><h3>征集专题｜一件物、一门手艺、一座城</h3><p>选择一件承载地方记忆的物品，记录它怎样被制作、使用和传下来。欢迎提交人物采访、图文或短片，并附时间地点、受访者授权与素材来源。</p><a class="btn" href="<?=e(u('submit',['media'=>'culture']))?>">提交专题线索</a></article>
      <?php else:?>
        <article class="card" style="margin-top:1rem"><h3><?=e($s['name'])?>故事征集 · 编采方向</h3><ul><?php foreach(smLocalPrompts($s) as $prompt):?><li><?=e($prompt)?></li><?php endforeach;?></ul><a class="btn" href="<?=e(u('submit',['media'=>'culture']))?>">提交本站故事</a></article>
      <?php endif;
      $rows=q("SELECT a.id,a.title,a.summary,c.name AS category FROM articles a JOIN categories c ON c.id=a.category_id WHERE a.status='published' AND c.name IN ('文化中国','非遗中国','影像中国')".nsPublicWhere('a')." ORDER BY a.id DESC LIMIT 3")->fetchAll();
      if($rows):?>
        <div class="section-title"><h3><?=$main?'融媒选读':'本站作品'?></h3></div>
        <div class="topic-grid"><?php foreach($rows as $row):?><article class="card"><span class="badge"><?=e($row['category'])?></span><h4><a href="<?=e(u('detail',['id'=>$row['id']]))?>"><?=e($row['title'])?></a></h4><p><?=e($row['summary'])?></p></article><?php endforeach;?></div>
      <?php endif;?>
    </section>
    <?php
}
function smSubmissionGuide(): void {
    $key=$_GET['media']??'';$tracks=smEditorialTracks();
    if(!is_string($key)||!isset($tracks[$key]))return;
    echo '<section class="wrap card" aria-label="融媒体投稿说明"><h3>'.e($tracks[$key][0]).'</h3><p>请在标题前标注「'.e($tracks[$key][0]).'」，正文写明所属地区、作品或合作设想、可核实的来源及联系渠道。请勿在正文填写证件号码或私人联系方式。</p><p>'.e($tracks[$key][2]).'，稿件由平台审核后处理。</p></section>';
}
