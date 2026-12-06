<?php
declare(strict_types=1);
function msCatalog(): array {
    return [
      'story'=>['公益','地方故事与非遗线索','居民、传承人、文化志愿者','提交人物、技艺或地方记忆。选题通过后，由编辑沟通采访和授权。','地点、人物、可核对的来源；可附已有素材链接。'],
      'impact'=>['公益','公益项目传播支持','公益组织、社区与志愿团队','申请案例梳理、公益传播策划建议或作品展示。根据项目资料、授权及编辑资源评估。','项目面向谁、已开展什么、有哪些可公开成果及素材。'],
      'creator'=>['公益','青年创作与志愿共创','青年创作者、高校社团及志愿者','登记创作方向，提交作品或参与地方故事征集的意向。具体活动以发布通知为准。','擅长的形式、希望参与的选题和可公开的作品链接。'],
      'production'=>['产业','专题策划与内容制作','机构、园区、文旅或品牌团队','可委托选题策划、采访、图文专题、短片或素材整理，按交付范围协商。','目标受众、题材、所需形式、交付日期和预算区间（可选）。'],
      'campaign'=>['产业','活动记录与传播执行','赛事、文化活动及机构主办方','可委托现场记录、活动图文、短视频剪辑和传播素材交付。','日期、地点、活动性质、授权情况、需要的制作和交付项目。'],
      'mcn'=>['产业','创作者培育与园区共创','园区、高校、工作室和机构','接收培训、内容生产和联合制作需求，协商课程、作品成果及后续合作方式。','团队情况、参与人数、场地与制作条件和预期成果。'],
    ];
}
function msStates(): array {return ['received'=>'已提交','reviewing'=>'评估中','contacting'=>'待对接','closed'=>'已结案'];}
function msSchema(): void {
    global $db,$mysql;
    if(setting('media_service_schema','')==='1')return;
    $id=$mysql?'INT AUTO_INCREMENT PRIMARY KEY':'INTEGER PRIMARY KEY AUTOINCREMENT';
    $db->exec("CREATE TABLE IF NOT EXISTS media_service_requests(id $id, station_id INT NOT NULL,user_id INT NOT NULL,service_code VARCHAR(20) NOT NULL,request_title VARCHAR(150) NOT NULL,contact VARCHAR(180) NOT NULL,detail TEXT NOT NULL,status VARCHAR(20) NOT NULL,created_at VARCHAR(25) NOT NULL)");
    q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO settings(name,value) VALUES(?,?)',['media_service_schema','1']);
}
function msCanManage(): bool {return admin()||(nsIsEditor()&&(int)(smOfficer()['station_id']??0)===(int)nsCurrent()['id']);}
function msAction(string $action): bool {
    if(!in_array($action,['ms_apply','ms_status'],true))return false;
    $sid=(int)nsCurrent()['id'];$user=me();
    if(!$user||(!(int)nsCurrent()['enabled']&&!admin())){http_response_code(403);exit('当前无法办理');}
    msSchema();
    if($action==='ms_status'){
        if(!msCanManage()){http_response_code(403);exit('无权办理');}
        $id=(int)post('request_id');$status=post('request_status');
        if(!isset(msStates()[$status])||!q('SELECT id FROM media_service_requests WHERE id=? AND station_id=?',[$id,$sid])->fetch())throw new InvalidArgumentException('申请不存在或状态无效');
        q('UPDATE media_service_requests SET status=? WHERE id=? AND station_id=?',[$status,$id,$sid]);logAction('更新服务申请状态',"$sid/$id/$status");
        go('home',['services'=>'desk']);
    }
    $key=post('service_code');$title=post('request_title');$contact=post('request_contact');$detail=post('request_detail');
    if(!isset(msCatalog()[$key])||!$title||!$contact||!$detail||strlen($title)>450||strlen($contact)>180||strlen($detail)>5000)throw new InvalidArgumentException('请选择服务并填写有效的需求与联系方式');
    q('INSERT INTO media_service_requests(station_id,user_id,service_code,request_title,contact,detail,status,created_at) VALUES(?,?,?,?,?,?,?,?)',[$sid,$user['id'],$key,$title,$contact,$detail,'received',date('Y-m-d H:i:s')]);
    flash('服务申请已提交，可在我的申请查看进度');go('home',['services'=>'mine']);
}
function msRender(): void {
    if(($_GET['page']??'home')!=='home')return;
    $mode=$_GET['services']??'';$key=$_GET['service']??'';$catalog=msCatalog();
    $url=fn(array $args=[])=>u('home',$args).'#services';
    ?>
    <section class="wrap section" id="services" aria-labelledby="services-title">
    <div class="section-title"><h2 id="services-title"><?=e(nsLabel(nsCurrent()))?> · 服务中心</h2></div>
    <p>提交地方故事、申请公益传播支持，或咨询内容制作与产业合作。申请按所选分站受理；未确定地区可选择全国总站。</p>
    <p><a href="<?=e($url())?>">服务目录</a> · <a href="<?=e($url(['services'=>'mine']))?>">我的申请</a><?php if(msCanManage()):?> · <a href="<?=e($url(['services'=>'desk']))?>">受理工作台</a><?php endif;?></p>
    <?php if($mode==='mine'||$mode==='desk'):
        $desk=$mode==='desk';$user=me();
        if(!$user||($desk&&!msCanManage())):?>
          <p>请使用有权限的账号<a href="<?=e(u('login'))?>">登录</a>后查看。</p>
        <?php else:
            msSchema();
            $rows=$desk?q('SELECT * FROM media_service_requests WHERE station_id=? ORDER BY id DESC LIMIT 100',[nsCurrent()['id']])->fetchAll():q('SELECT id,service_code,request_title,status,created_at FROM media_service_requests WHERE user_id=? ORDER BY id DESC LIMIT 100',[$user['id']])->fetchAll();
            if(!$rows)echo '<p>暂无服务申请。</p>';
            foreach($rows as $row):?>
              <article class="card"><h3><?=e($row['request_title'])?></h3><p><?=e($catalog[$row['service_code']][1]??'服务')?> · <?=e(msStates()[$row['status']]??'')?> · 编号 <?=(int)$row['id']?></p>
              <?php if($desk):?><p><?=nl2br(e($row['detail']))?></p><p>联系方式：<?=e($row['contact'])?></p>
              <form method="post"><?=csrf()?><input type="hidden" name="action" value="ms_status"><input type="hidden" name="request_id" value="<?=(int)$row['id']?>"><label>受理状态 <select name="request_status"><?php foreach(msStates() as $k=>$v):?><option value="<?=e($k)?>" <?=$k===$row['status']?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label> <button class="btn">保存状态</button></form><?php endif;?></article>
            <?php endforeach;
        endif;
    elseif($mode==='apply'&&is_string($key)&&isset($catalog[$key])):[$type,$title,$audience,$offer,$requirements]=$catalog[$key];?>
      <article class="card"><h3><?=e($title)?></h3><p><?=e($requirements)?></p><p>联系方式供受理人员用于本次对接，不在网站公开展示。请勿提交证件号码或敏感附件。</p>
      <?php if(!me()):?><p>请先<a href="<?=e(u('login'))?>">登录</a>，再进入服务中心提交申请。</p><?php else:?><form class="form" method="post"><?=csrf()?><input type="hidden" name="action" value="ms_apply"><input type="hidden" name="service_code" value="<?=e($key)?>">
        <div class="field"><label>需求标题<input name="request_title" maxlength="150" required></label></div>
        <div class="field"><label>联系方式<input name="request_contact" maxlength="180" required></label></div>
        <div class="field"><label>需求说明<textarea name="request_detail" maxlength="1800" required></textarea></label></div><button class="btn">提交服务申请</button>
      </form><?php endif;?></article>
    <?php else: foreach(['公益'=>'公益服务','产业'=>'产业服务'] as $type=>$heading):?>
      <h3><?=e($heading)?></h3><p><?=$type==='公益'?'公益入口不收申请费；是否承接按资料、资源与项目适配度评估。':'面向机构、园区和制作团队提供可委托的内容策划、制作与创作者共创服务。需求提交后先评估，确认交付、署名、使用权、费用和验收条件后另行签约。'?></p><div class="topic-grid">
      <?php foreach($catalog as $code=>[$kind,$title,$audience,$offer]):if($kind!==$type)continue;?>
        <article class="card"><h4><?=e($title)?></h4><p><strong>适合：</strong><?=e($audience)?></p><p><?=e($offer)?></p><a class="btn" href="<?=e($url(['services'=>'apply','service'=>$code]))?>">提交需求</a></article>
      <?php endforeach;?></div>
    <?php endforeach; endif;?>
    </section>
    <?php
}
