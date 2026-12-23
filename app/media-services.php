<?php
declare(strict_types=1);
require_once __DIR__.'/policy-services.php';
function msCatalog(): array {
    return [
      'joinchief'=>['报名','分站站长报名','有地方项目统筹与公共文化服务经验的申请人','负责本站运营、协调及交付复核。由总站核实、面谈、试岗后决定任免。','填写所在地区、相关经历、可核实案例、拟投入时间和首月计划；说明可能的利益冲突。'],
      'joinmedia'=>['报名','融媒体中心主任报名','有采编制作、版权审核或编辑管理经验的申请人','负责选题、采编、素材授权和内容生产。由总站核实、面谈、试岗后决定任免。','提供代表作品、本人职责、来源及授权管理经历，以及一个本地选题方案。'],
      'linkcreator'=>['协作','本地创作者与自媒体协作','本地自媒体、工作室和创作者','登记选题共创、联合制作或渠道资源意向。','填写公开账号链接、地区、拟合作事项和可使用的素材范围。'],
      'linkmedia'=>['协作','地方媒体与融媒体机构协作','地方报刊、广播电视、新闻网站和融媒体机构','登记联合采编、作品交流或授权转载意向。','填写机构全称、公开官网、经办身份、审核分工和拟发布渠道。'],
      'linkgov'=>['协作','地方宣传与公共文化联络','地方宣传部门及相关公共文化单位授权经办人','登记公共文化选题、活动信息资源或联络需求。','填写单位全称、公开机构链接、对接事项和可公开范围；不要上传内部文件。'],
      'policy'=>['公益','政策指引与公益项目咨询','社区、学校、公益组织及项目发起人','免费登记政策适配与公益服务需求，按实际资源评估；不承诺立项、拨款或行政审批。','说明地区、主体类型、所属行业、服务对象、已有条件和希望解决的问题。'],
      'policybiz'=>['产业','政策方向产业协作咨询','企业、园区和具备条件的服务机构','登记内容制作、项目策划与产业协作需求；如承接，另行核实主体、费用、交付与验收。','说明主体、地区、项目背景、已有条件、交付需求和计划时间。'],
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
    if(setting('media_response_schema','')!=='1'){
        $db->exec('CREATE TABLE IF NOT EXISTS media_service_responses(request_id INT PRIMARY KEY, operator_id INT NOT NULL, responded_at VARCHAR(25) NOT NULL)');
        q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO settings(name,value) VALUES(?,?)',['media_response_schema','1']);
    }
    if(setting('media_delivery_schema','')!=='1'){
        $db->exec('CREATE TABLE IF NOT EXISTS media_service_deliveries(request_id INT PRIMARY KEY, due_date VARCHAR(10) NULL, acceptance_date VARCHAR(10) NULL, result VARCHAR(20) NOT NULL, operator_id INT NOT NULL, updated_at VARCHAR(25) NOT NULL)');
        q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO settings(name,value) VALUES(?,?)',['media_delivery_schema','1']);
    }
    if(setting('media_service_schema','')==='1')return;
    $id=$mysql?'INT AUTO_INCREMENT PRIMARY KEY':'INTEGER PRIMARY KEY AUTOINCREMENT';
    $db->exec("CREATE TABLE IF NOT EXISTS media_service_requests(id $id, station_id INT NOT NULL,user_id INT NOT NULL,service_code VARCHAR(20) NOT NULL,request_title VARCHAR(150) NOT NULL,contact VARCHAR(180) NOT NULL,detail TEXT NOT NULL,status VARCHAR(20) NOT NULL,created_at VARCHAR(25) NOT NULL)");
    q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO settings(name,value) VALUES(?,?)',['media_service_schema','1']);
}
function msCanManage(): bool {return admin()||(nsIsEditor()&&(int)(smOfficer()['station_id']??0)===(int)nsCurrent()['id']);}
function msAction(string $action): bool {
    if(!in_array($action,['ms_apply','ms_status','ms_export','ms_response','ms_delivery','ms_org_review'],true))return false;
    $sid=(int)nsCurrent()['id'];$user=me();
    if(!$user||(!(int)nsCurrent()['enabled']&&!admin())){http_response_code(403);exit('当前无法办理');}
    msSchema();
    if($action==='ms_org_review')msOrgSave($sid,(int)$user['id']);
    if($action==='ms_export'){
        if(!msCanManage()){http_response_code(403);exit('无权导出');}
        $month=msReportMonth();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="service-report-'.$month.'.csv"');
        echo "\xEF\xBB\xBF";
        $file=fopen('php://output','w');
        foreach(msMonthlyRows($month) as $row)fputcsv($file,array_map('msCsvCell',$row),',','"','');
        fputcsv($file,[],',','"','');
        foreach(msDeliveryMonthlyRows($month) as $row)fputcsv($file,array_map('msCsvCell',$row),',','"','');
        fclose($file);exit;
    }
    if($action==='ms_delivery'){
        if(!msCanManage()){http_response_code(403);exit('无权办理');}
        $id=(int)post('request_id');
        if(!q("SELECT id FROM media_service_requests WHERE id=? AND station_id=? AND service_code NOT IN ('joinchief','joinmedia','linkcreator','linkmedia','linkgov')",[$id,$sid])->fetch())throw new InvalidArgumentException('服务申请不存在');
        $due=msDeliveryDate(post('due_date'));$actual=msDeliveryDate(post('acceptance_date'));$result=post('acceptance_result');
        if(!isset(msDeliveryResults()[$result])||($result==='pending'&&$actual!==null)||($result!=='pending'&&($due===null||$actual===null||$actual>date('Y-m-d'))))throw new InvalidArgumentException('已有验收结论时，请填写约定交付日和不晚于今天的实际验收日；待验收时实际验收日应留空');
        global $db;
        $db->beginTransaction();
        q('DELETE FROM media_service_deliveries WHERE request_id=?',[$id]);
        q('INSERT INTO media_service_deliveries(request_id,due_date,acceptance_date,result,operator_id,updated_at) VALUES(?,?,?,?,?,?)',[$id,$due,$actual,$result,$user['id'],date('Y-m-d H:i:s')]);
        logAction('更新交付验收',"$sid/$id/$result/".($due??'-').'/'.($actual??'-'));
        $db->commit();
        flash('交付与验收记录已保存');go('home',['services'=>'desk']);
    }
    if($action==='ms_response'){
        if(!msCanManage()){http_response_code(403);exit('无权办理');}
        $id=(int)post('request_id');
        if(!q('SELECT id FROM media_service_requests WHERE id=? AND station_id=?',[$id,$sid])->fetch())throw new InvalidArgumentException('申请不存在');
        global $mysql;
        $saved=q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO media_service_responses(request_id,operator_id,responded_at) VALUES(?,?,?)',[$id,$user['id'],date('Y-m-d H:i:s')]);
        if($saved->rowCount())logAction('登记首次人工响应',"$sid/$id");
        go('home',['services'=>'desk']);
    }
    if($action==='ms_status'){
        if(!msCanManage()){http_response_code(403);exit('无权办理');}
        $id=(int)post('request_id');$status=post('request_status');
        if(!isset(msStates()[$status])||!q('SELECT id FROM media_service_requests WHERE id=? AND station_id=?',[$id,$sid])->fetch())throw new InvalidArgumentException('申请不存在或状态无效');
        q('UPDATE media_service_requests SET status=? WHERE id=? AND station_id=?',[$status,$id,$sid]);logAction('更新服务申请状态',"$sid/$id/$status");
        go('home',['services'=>'desk']);
    }
    $key=post('service_code');$title=post('request_title');$contact=post('request_contact');$detail=post('request_detail');
    if(in_array($key,['policy','policybiz'],true)){
        $policy=policyFind(post('policy_key'));$mode=post('policy_mode');
        if(!$policy||!in_array($mode,['public','industry'],true))throw new InvalidArgumentException('请选择有效的政策方向和服务类型');
        $key=$mode==='industry'?'policybiz':'policy';
        $detail='【政策方向】'.$policy['name']."\n【服务类型】".($mode==='industry'?'产业协作需求评估':'公益需求评估与政策信息指引')."\n【来源】".$policy['url']."\n".$detail;
    }
    if(in_array($key,['joinchief','joinmedia'],true)&&$sid===nsMainId())throw new InvalidArgumentException('请先切换到拟报名的地方分站');
    if(!isset(msCatalog()[$key])||!$title||!$contact||!$detail||strlen($title)>450||strlen($contact)>180||strlen($detail)+(function_exists('wyRequest') && wyRequest($key)?strlen("【舞韵大地专题】\n"):0)>5000)throw new InvalidArgumentException('请选择服务并填写有效的需求与联系方式');
    if(function_exists('wyRequest') && wyRequest($key))$detail="【舞韵大地专题】\n".$detail;
    q('INSERT INTO media_service_requests(station_id,user_id,service_code,request_title,contact,detail,status,created_at) VALUES(?,?,?,?,?,?,?,?)',[$sid,$user['id'],$key,$title,$contact,$detail,'received',date('Y-m-d H:i:s')]);
    flash('服务申请已提交，可在我的申请查看进度');go('home',['services'=>'mine']);
}
function msRender(): void {
    if(($_GET['page']??'home')!=='home')return;
    $mode=$_GET['services']??'';$key=$_GET['service']??'';$catalog=msCatalog();
    $url=fn(array $args=[])=>u('home',$args).'#services';
    msDeskStyles();
    ?>
    <section class="wrap section" id="services" aria-labelledby="services-title">
    <div class="section-title"><h2 id="services-title"><?=e(nsLabel(nsCurrent()))?> · 服务中心</h2></div>
    <p>提交地方故事、申请公益传播支持，或咨询内容制作与产业合作。申请按所选分站受理；未确定地区可选择全国总站。</p>
    <nav class="ms-tabs" aria-label="服务中心导航"><?php
    $tabs=[''=>'服务目录','policy'=>'政策与项目服务','organization'=>'组织架构与报名','mine'=>'我的申请'];
    if(msCanManage())$tabs+=['desk'=>'受理工作台','report'=>'月度统计'];
    foreach($tabs as $tab=>$label):?><a class="<?=($mode===$tab?'is-active':'')?>" <?=($mode===$tab?'aria-current="page"':'')?> href="<?=e($url($tab===''?[]:['services'=>$tab]))?>"><?=e($label)?></a><?php endforeach;?></nav>
    <?php if($mode==='policy'): policyWindow();
    elseif($mode==='organization'): msOrganization($url);
    elseif($mode==='report'): msRenderReport();
    elseif($mode==='mine'||$mode==='desk'):
        $desk=$mode==='desk';$user=me();
        if(!$user||($desk&&!msCanManage())):?>
          <p>请使用有权限的账号<a href="<?=e(u('login'))?>">登录</a>后查看。</p>
        <?php else:
            msSchema();
            $filter=$_GET['service']??'';
            $filter=is_string($filter)&&isset($catalog[$filter])?$filter:'';
            $status=$_GET['status']??'';$status=is_string($status)&&isset(msStates()[$status])?$status:'';
            $args=[nsCurrent()['id']];if($filter!=='')$args[]=$filter;if($status!=='')$args[]=$status;
            if($desk){msOrgSchema();msPartnerMatrix($url);msOrgFilters($filter,$status);}

            $rows=$desk?q('SELECT r.*,f.responded_at,d.due_date,d.acceptance_date,d.result AS acceptance_result FROM media_service_requests r LEFT JOIN media_service_responses f ON f.request_id=r.id LEFT JOIN media_service_deliveries d ON d.request_id=r.id WHERE r.station_id=?'.($filter!==''?' AND r.service_code=?':'').($status!==''?' AND r.status=?':'').' ORDER BY r.id DESC LIMIT 100',$args)->fetchAll():q('SELECT id,service_code,request_title,status,created_at FROM media_service_requests WHERE user_id=? ORDER BY id DESC LIMIT 100',[$user['id']])->fetchAll();
            if(!$rows)echo '<div class="ms-empty"><strong>当前筛选下暂无申请</strong><p>新申请提交后会进入对应分站，您可在这里核验资料并记录跟进。</p></div>';
            foreach($rows as $row):?>
              <article class="card"><h3><?=e($row['request_title'])?></h3><p><?=e($catalog[$row['service_code']][1]??'服务')?> · <?=e(msStates()[$row['status']]??'')?> · 编号 <?=(int)$row['id']?></p>
              <?php if($desk):?><p><?=nl2br(e($row['detail']))?></p><p>联系方式：<?=e($row['contact'])?></p>
              <?php if(msOrgType($row['service_code'])): msOrgReviewForm($row); else:?>
              <form method="post" class="form" aria-label="交付与验收"><?=csrf()?><input type="hidden" name="action" value="ms_delivery"><input type="hidden" name="request_id" value="<?=(int)$row['id']?>">
                <h4>交付与验收</h4><label>约定交付日 <input type="date" name="due_date" value="<?=e($row['due_date']??'')?>"></label>
                <label>实际验收日 <input type="date" name="acceptance_date" max="<?=e(date('Y-m-d'))?>" value="<?=e($row['acceptance_date']??'')?>"></label>
                <label>验收结论 <select name="acceptance_result"><?php foreach(msDeliveryResults() as $code=>$label):?><option value="<?=e($code)?>" <?=($row['acceptance_result']??'pending')===$code?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></label>
                <button class="btn">保存交付与验收</button>
              </form><?php endif;?>
              <p>首次人工响应：<?=e($row['responded_at']??'未登记')?></p>
              <?php if(!$row['responded_at']):?><form method="post"><?=csrf()?><input type="hidden" name="action" value="ms_response"><input type="hidden" name="request_id" value="<?=(int)$row['id']?>"><button class="btn">已联系申请人，登记首次响应</button></form><?php endif;?>
              <form method="post"><?=csrf()?><input type="hidden" name="action" value="ms_status"><input type="hidden" name="request_id" value="<?=(int)$row['id']?>"><label>受理状态 <select name="request_status"><?php foreach(msStates() as $k=>$v):?><option value="<?=e($k)?>" <?=$k===$row['status']?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label> <button class="btn">保存状态</button></form><?php endif;?></article>
            <?php endforeach;
        endif;
    elseif($mode==='apply'&&is_string($key)&&isset($catalog[$key])):[$type,$title,$audience,$offer,$requirements]=$catalog[$key];?>
      <article class="card"><h3><?=e($title)?></h3><p><?=e($requirements)?></p><p>联系方式供受理人员用于本次对接，不在网站公开展示。请勿提交证件号码或敏感附件。</p>
      <?php $dance=function_exists('wyRequest') && wyRequest($key);
      if($dance):?><p><strong>舞韵大地专题 · <?=e(nsLabel(nsCurrent()))?></strong>　请注明舞队和活动地点。服务登记不代办展演报名。</p><?php endif;?>
      <?php if(!me() && $dance):?><p>请先<a href="<?=e(u('login',['wuyun'=>$key]))?>">登录后继续办理</a>。</p><?php elseif(!me()):?><p>请先<a href="<?=e(($_GET['policy']??'')==='rural' && function_exists('ruralLogin')?ruralLogin($key):u('login'))?>">登录</a>，再进入服务中心提交申请。</p><?php else:?><form class="form" method="post"><?=csrf()?><input type="hidden" name="action" value="ms_apply"><input type="hidden" name="service_code" value="<?=e($key)?>">
        <?php if(in_array($key,['policy','policybiz'],true))policyApplyFields();?>
        <div class="field"><label>需求标题<input name="request_title" maxlength="150" placeholder="<?=$dance?'填写舞队名称和具体需求':'填写需求标题'?>" required></label></div>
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

function msReportMonth(): string {
    $month=$_GET['month']??'';
    return is_string($month)&&preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month)?$month:date('Y-m');
}
function msCsvCell($value) {
    return is_string($value)&&preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/',$value)?"'".$value:$value;
}
function msMonthlyRows(string $month): array {
    $sid=(int)nsCurrent()['id'];$national=admin()&&$sid===nsMainId();
    $from=$month.'-01 00:00:00';
    $until=(new DateTimeImmutable($from))->modify('+1 month')->format('Y-m-d H:i:s');
    $args=[$from,$until];
    if(!$national)$args[]=$sid;
    $data=q('SELECT r.station_id,s.name,r.service_code,r.status,COUNT(*) total,COUNT(f.request_id) responded FROM media_service_requests r LEFT JOIN media_service_responses f ON f.request_id=r.id JOIN site_stations s ON s.id=r.station_id WHERE r.created_at>=? AND r.created_at<?'.($national?'':' AND r.station_id=?').' GROUP BY r.station_id,s.name,r.service_code,r.status ORDER BY r.station_id',$args)->fetchAll();
    $summary=[];$breakdown=[];$states=msStates();$catalog=msCatalog();
    foreach(['公益','产业','未分类'] as $type)$summary[$type]=array_fill_keys(array_keys($states),0)+['other'=>0,'responded'=>0];
    foreach($data as $r){
        $type=$catalog[$r['service_code']][0]??'未分类';if(in_array($type,['报名','协作'],true))continue;$state=isset($states[$r['status']])?$r['status']:'other';
        $key=$r['station_id'].'/'.$type;
        if(!isset($breakdown[$key]))$breakdown[$key]=[$r['name'],$type,array_fill_keys(array_keys($summary[$type]),0)];
        $summary[$type][$state]+=(int)$r['total'];$breakdown[$key][2][$state]+=(int)$r['total'];
        $summary[$type]['responded']+=(int)$r['responded'];$breakdown[$key][2]['responded']+=(int)$r['responded'];
    }
    $rows=[['月份','范围','服务类型','申请总量',...array_values($states),'其他状态','已登记首次响应']];
    foreach($summary as $type=>$counts)if($type!=='未分类'||(array_sum($counts)-$counts['responded']))$rows[]=[$month,$national?'全国汇总':nsLabel(nsCurrent()),$type,(array_sum($counts)-$counts['responded']),...array_values($counts)];
    if($national)foreach($breakdown as [$station,$type,$counts])$rows[]=[$month,$station,$type,(array_sum($counts)-$counts['responded']),...array_values($counts)];
    return $rows;
}
function msRenderReport(): void {
    if(!msCanManage()){echo '<p>月度统计仅向授权受理人员开放。</p>';return;}
    msSchema();
    $month=msReportMonth();$rows=msMonthlyRows($month);
    $url=u('home',['services'=>'report','month'=>$month]).'#services';
    ?>
    <h3>服务申请月度统计</h3>
    <form method="get" action="index.php#services"><input type="hidden" name="page" value="home"><input type="hidden" name="services" value="report"><input type="hidden" name="station" value="<?=e(nsCurrent()['code'])?>"><label>统计月份 <input type="month" name="month" value="<?=e($month)?>" required></label> <button class="btn">查询</button></form>
    <p>按北京时间的申请提交月份统计，状态为查询时的最新状态。「已结案」不等于完成交付或验收。首次响应以受理人实际联系后登记为准；未登记不等于未联系，本表暂不计算及时率。</p>
    <div class="table-scroll"><table><thead><tr><?php foreach(array_shift($rows) as $label):?><th scope="col"><?=e($label)?></th><?php endforeach;?></tr></thead><tbody>
    <?php foreach($rows as $row):?><tr><?php foreach($row as $value):?><td><?=e((string)$value)?></td><?php endforeach;?></tr><?php endforeach;?>
    </tbody></table></div>
    <h3>交付与验收月报</h3>
    <p>按约定交付日所属月份归集。分母为截至今天已到期的项目，分子为在约定交付日当日或之前通过验收的项目。未到期单列；无到期项目时显示「不适用」。采用台账最新结论，历史月份会随补录和复验更新。</p>
    <?php $deliveryRows=msDeliveryMonthlyRows($month);?>
    <div class="table-scroll"><table><thead><tr><?php foreach(array_shift($deliveryRows) as $label):?><th scope="col"><?=e($label)?></th><?php endforeach;?></tr></thead><tbody>
    <?php foreach($deliveryRows as $row):?><tr><?php foreach($row as $value):?><td><?=e((string)$value)?></td><?php endforeach;?></tr><?php endforeach;?>
    </tbody></table></div>
    <form method="post" action="<?=e($url)?>"><?=csrf()?><input type="hidden" name="action" value="ms_export"><button class="btn">导出统计 CSV</button></form>
    <p>公益成果、实际回款、跨站协作及整改数据：本表暂不统计。单笔交付与验收记录可在受理工作台维护。</p>
    <?php
}

function msDeliveryResults(): array {return ['pending'=>'待验收','passed'=>'通过','rework'=>'需返工','failed'=>'未通过'];}
function msDeliveryDate(string $value): ?string {
    if($value==='')return null;
    if(!preg_match('/^20[0-9]{2}-[0-9]{2}-[0-9]{2}$/D',$value))throw new InvalidArgumentException('日期格式应为 YYYY-MM-DD');
    [$y,$m,$d]=array_map('intval',explode('-',$value));
    if(!checkdate($m,$d,$y))throw new InvalidArgumentException('日期无效');
    return $value;
}

function msDeliveryMonthlyRows(string $month): array {
    $sid=(int)nsCurrent()['id'];$national=admin()&&$sid===nsMainId();
    $from=$month.'-01';
    $until=(new DateTimeImmutable($from))->modify('+1 month')->format('Y-m-d');
    $args=[$from,$until];if(!$national)$args[]=$sid;
    $data=q('SELECT r.station_id,s.name,r.service_code,d.due_date,d.acceptance_date,d.result,COUNT(*) AS total FROM media_service_deliveries d JOIN media_service_requests r ON r.id=d.request_id JOIN site_stations s ON s.id=r.station_id WHERE d.due_date>=? AND d.due_date<?'.($national?'':' AND r.station_id=?').' GROUP BY r.station_id,s.name,r.service_code,d.due_date,d.acceptance_date,d.result ORDER BY r.station_id',$args)->fetchAll();
    $empty=['scheduled'=>0,'future'=>0,'ontime'=>0,'late'=>0,'pending'=>0,'rework'=>0,'failed'=>0];
    $totals=['公益'=>$empty,'产业'=>$empty];$stations=[];$catalog=msCatalog();$today=date('Y-m-d');
    foreach($data as $d){
        $type=$catalog[$d['service_code']][0]??'未分类';if(in_array($type,['报名','协作'],true))continue;$key=$d['station_id'].'/'.$type;
        if(!isset($totals[$type]))$totals[$type]=$empty;
        if(!isset($stations[$key]))$stations[$key]=[$d['name'],$type,$empty];
        $bucket=$d['due_date']>$today?'future':match($d['result']){
            'passed'=>$d['acceptance_date']&&$d['acceptance_date']<=$d['due_date']?'ontime':'late',
            'rework'=>'rework','failed'=>'failed',default=>'pending',
        };
        $count=(int)$d['total'];
        $totals[$type]['scheduled']+=$count;$totals[$type][$bucket]+=$count;
        $stations[$key][2]['scheduled']+=$count;$stations[$key][2][$bucket]+=$count;
    }
    $rows=[['交付月份','范围','服务类型','约定交付数','未到期','已到期','按期通过','逾期通过','到期待验收','到期需返工','到期未通过','按期验收率']];
    $append=function(string $scope,string $type,array $c)use(&$rows,$month):void{
        $due=$c['scheduled']-$c['future'];
        $rows[]=[$month,$scope,$type,$c['scheduled'],$c['future'],$due,$c['ontime'],$c['late'],$c['pending'],$c['rework'],$c['failed'],$due?number_format(100*$c['ontime']/$due,1,'.','').'%':'不适用'];
    };
    foreach($totals as $type=>$c)$append($national?'全国汇总':nsLabel(nsCurrent()),$type,$c);
    if($national)foreach($stations as [$station,$type,$c])$append($station,$type,$c);
    return $rows;
}

function msOrganization(callable $url): void {
    $main=nsCurrent()['code']==='cn';
    $roles=[
        ['01','总站统筹','组织建设与内容终审','统筹岗位任免、跨站项目、内容终审和运营复盘。'],
        ['02','分站站长','地方运营与资源协调','负责公共文化联络、项目组织、资源协调和交付检查。'],
        ['03','融媒体中心主任','采编制作与传播协作','负责选题、制作、素材授权及创作者联络，按项目组织编辑、摄制与志愿者。'],
    ];
    ?>
    <div class="ms-org">
      <header class="ms-org-intro"><div><span class="ms-eyebrow">地方共建 · 人才与合作</span><h3>融媒体组织架构与负责人报名</h3><p>连接地方文化与内容人才，携手记录真实故事。</p></div><span class="ms-org-scope"><?=e(nsLabel(nsCurrent()))?></span></header>
      <div class="ms-org-roles"><?php foreach($roles as [$number,$name,$tag,$body]):?>
        <article class="ms-org-card"><span class="ms-org-number"><?=e($number)?></span><span class="ms-org-tag"><?=e($tag)?></span><h4><?=e($name)?></h4><p><?=e($body)?></p></article>
      <?php endforeach;?></div>
      <section class="ms-panel ms-org-section"><header class="ms-panel-heading"><div><span class="ms-eyebrow">申请指引</span><h3>选拔与任免流程</h3><p>从个人申请到岗位交接，每一步都有明确依据。</p></div></header>
        <ol class="ms-org-steps"><?php foreach([
          ['提交申请','选择拟任地区，提交经历、作品或案例。无需填写证件号码。'],
          ['核实与评估','总站核实材料并安排面谈。站长准备运营方案，主任准备在地选题。'],
          ['试岗与任命','根据职责、试岗和任期安排决定任命；授权以正式通知为准。'],
          ['复核与交接','期满或离任时复核续任、暂停或撤销，并移交项目、作品与授权记录。'],
        ] as $i=>[$title,$body]):?><li><span class="ms-step-no"><?=$i+1?></span><h4><?=e($title)?></h4><p><?=e($body)?></p></li><?php endforeach;?></ol>
      </section>
      <?php if($main):$groups=[];foreach(nsStations() as $station)if($station['code']!=='cn')$groups[$station['region_group']][]=$station;?>
      <section class="ms-panel ms-org-section"><header class="ms-panel-heading"><div><span class="ms-eyebrow">地区入口</span><h3>选择拟任分站</h3><p>进入地方分站后选择岗位，申请将归入该站受理清单。</p></div></header>
        <div class="ms-region-groups"><?php foreach($groups as $group=>$stations):?><div class="ms-region-row"><h4><?=e($group)?></h4><div><?php foreach($stations as $station):?><a href="<?=e(u('home',['station'=>$station['code'],'services'=>'organization']).'#services')?>"><?=e($station['name'])?></a><?php endforeach;?></div></div><?php endforeach;?></div>
      </section>
      <?php else:?>
      <section class="ms-org-section"><div class="ms-org-section-title"><h3><?=e(nsCurrent()['name'])?>分站 · 岗位申请</h3><p>请选择与个人经验相匹配的岗位。</p></div><div class="ms-org-applications">
        <?php foreach(['joinchief','joinmedia'] as $key):[$type,$title,$audience,$offer,$requirements]=msCatalog()[$key];?>
        <article class="ms-org-card"><span class="ms-org-tag">地方负责人</span><h4><?=e($title)?></h4><p><?=e($audience)?></p><p class="ms-org-requirements"><?=e($requirements)?></p><a class="btn" href="<?=e($url(['services'=>'apply','service'=>$key]))?>">申请该岗位 <span aria-hidden="true">→</span></a></article>
        <?php endforeach;?></div>
      </section><?php endif;?>
      <section class="ms-org-section"><div class="ms-org-section-title"><h3>地方合作矩阵</h3><p>按地区和机构类型登记，分站跟进、总站统筹。正式合作与署名须经双方确认。</p></div>
        <div class="ms-org-partners"><?php foreach(['linkcreator'=>['创作者共创','作品制作与渠道协作'],'linkmedia'=>['媒体机构协作','联合采编与授权交流'],'linkgov'=>['公共文化联络','在地选题与文化资源']] as $key=>[$label,$tag]):[$type,$title,$audience,$offer,$requirements]=msCatalog()[$key];?>
        <article class="ms-org-card"><span class="ms-org-tag"><?=e($tag)?></span><h4><?=e($label)?></h4><p><?=e($audience)?></p><p><?=e($offer)?></p><a class="ms-org-link" href="<?=e($url(['services'=>'apply','service'=>$key]))?>">登记合作意向 <span aria-hidden="true">→</span></a></article>
        <?php endforeach;?></div>
      </section>
    </div>
    <?php
}

function msPartnerMatrix(callable $url): void {
    $sid=(int)nsCurrent()['id'];
    $types=array_fill_keys(['joinchief','joinmedia','linkcreator','linkmedia','linkgov'],[]);
    $catalog=msCatalog();$states=msStates();$total=0;$pending=0;
    foreach(q("SELECT service_code,status,COUNT(*) total FROM media_service_requests WHERE station_id=? AND service_code IN ('joinchief','joinmedia','linkcreator','linkmedia','linkgov') GROUP BY service_code,status",[$sid])->fetchAll() as $r){
        $types[$r['service_code']][$r['status']]=(int)$r['total'];$total+=(int)$r['total'];
        if($r['status']!=='closed')$pending+=(int)$r['total'];
    }
    $recruit=array_sum($types['joinchief'])+array_sum($types['joinmedia']);
    $cards=['登记总量'=>$total,'岗位报名'=>$recruit,'合作意向'=>$total-$recruit,'待跟进'=>$pending];
    echo '<div class="ms-overview">';
    foreach($cards as $label=>$number)echo '<div class="ms-metric"><span>'.e($label).'</span><strong>'.$number.'</strong><small>本站报名与合作登记</small></div>';
    echo '</div><section class="ms-panel"><header class="ms-panel-heading"><div><span class="ms-eyebrow">岗位与协作</span><h3>报名与合作意向矩阵</h3><p>按来源查看处理进度，点击数字即可筛选对应记录。</p></div><a class="ms-text-link" href="'.e($url(['services'=>'desk'])).'">全部申请 →</a></header>';
    echo '<div class="ms-table-wrap"><table class="ms-matrix"><thead><tr><th scope="col">申请来源</th>';
    foreach($states as $state=>$label)echo '<th scope="col"><span class="ms-state ms-state-'.e($state).'">'.e($label).'</span></th>';
    echo '</tr></thead><tbody>';
    $i=0;foreach($types as $key=>$counts){
        echo '<tr><th scope="row"><span class="ms-row-index">'.str_pad((string)++$i,2,'0',STR_PAD_LEFT).'</span><a href="'.e($url(['services'=>'desk','service'=>$key])).'">'.e($catalog[$key][1]).'</a></th>';
        foreach($states as $status=>$label){
            $count=$counts[$status]??0;
            echo '<td><a class="ms-count'.($count?' has-value':'').'" aria-label="'.e($catalog[$key][1].'，'.$label.'，'.$count.'条').'" href="'.e($url(['services'=>'desk','service'=>$key,'status'=>$status])).'">'.$count.'</a></td>';
        }echo '</tr>';
    }
    echo '</tbody></table></div><div class="ms-panel-note">受理结案仅表示线索处理结束。岗位任命及正式合作以总站确认记录为准。</div></section>';
}
function msSessionSchema(): void {
    global $db,$mysql;
    if(setting('media_session_schema','')==='1')return;
    $db->exec('CREATE TABLE IF NOT EXISTS media_session_epochs(user_id INT PRIMARY KEY, epoch VARCHAR(64) NOT NULL)');
    q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO settings(name,value) VALUES(?,?)',['media_session_schema','1']);
}
function msRotateSessionEpoch(int $uid): void {
    if(!$uid)return;
    q('DELETE FROM media_session_epochs WHERE user_id=?',[$uid]);
    q('INSERT INTO media_session_epochs(user_id,epoch) VALUES(?,?)',[$uid,bin2hex(random_bytes(32))]);
}
function msSessionEpoch(int $uid): string {
    msSessionSchema();
    return (string)q('SELECT epoch FROM media_session_epochs WHERE user_id=?',[$uid])->fetchColumn();
}
function msSessionValid(): bool {
    if(!isset($_SESSION['uid']))return false;
    $uid=(int)$_SESSION['uid'];
    $current=msSessionEpoch($uid);
    if(!hash_equals($current,(string)($_SESSION['ms_epoch']??''))){
        $_SESSION=[];
        session_regenerate_id(true);
        return false;
    }
    return true;
}
function msOrgType(string $code): string {
    $type=msCatalog()[$code][0]??'';
    return in_array($type,['报名','协作'],true)?$type:'';
}
function msOrgSchema(): void {
    global $db,$mysql;
    if(setting('media_org_schema','')==='1')return;
    $id=$mysql?'INT AUTO_INCREMENT PRIMARY KEY':'INTEGER PRIMARY KEY AUTOINCREMENT';
    $db->exec("CREATE TABLE IF NOT EXISTS media_org_reviews(id $id, request_id INT NOT NULL, stage VARCHAR(24) NOT NULL, note TEXT NOT NULL, next_step TEXT NOT NULL, operator_id INT NOT NULL, created_at VARCHAR(25) NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS station_officer_history(id $id, station_id INT NOT NULL, position VARCHAR(16) NOT NULL, old_user_id INT NOT NULL,new_user_id INT NOT NULL, operator_id INT NOT NULL,reason TEXT NOT NULL,created_at VARCHAR(25) NOT NULL)");
    q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO settings(name,value) VALUES(?,?)',['media_org_schema','1']);
}
function msOrgStages(string $type): array {
    return $type==='报名'?['initial'=>'初审','supplement'=>'待补件','interview'=>'面谈','trial'=>'试岗','recommended'=>'建议任用','approved'=>'总站审核通过','declined'=>'总站不予录用']
        :['initial'=>'核验主体','supplement'=>'待补件','contacting'=>'对接中','proposed'=>'提请确认','confirmed'=>'总站确认合作','declined'=>'总站终止对接'];
}
function msOrgSave(int $sid,int $uid): never {
    if(!msCanManage()){http_response_code(403);exit('无权审核');}
    msOrgSchema();
    $id=(int)post('request_id');$row=q('SELECT service_code FROM media_service_requests WHERE id=? AND station_id=?',[$id,$sid])->fetch();
    $type=$row?msOrgType($row['service_code']):'';
    $stage=post('review_stage');$note=post('review_note');$next=post('review_next');
    if($type===''||!isset(msOrgStages($type)[$stage])||$note===''||strlen($note)>3000||strlen($next)>1800)throw new InvalidArgumentException('请选择审核阶段并填写意见或依据');
    global $db,$mysql;
    $db->beginTransaction();
    q('SELECT id FROM media_service_requests WHERE id=? AND station_id=?'.($mysql?' FOR UPDATE':''),[$id,$sid])->fetch();
    $last=q('SELECT stage FROM media_org_reviews WHERE request_id=? ORDER BY id DESC LIMIT 1',[$id])->fetchColumn();
    if(!admin()&&(in_array($stage,['approved','confirmed','declined'],true)||in_array($last,['approved','confirmed','declined'],true))){$db->rollBack();http_response_code(403);exit('总站终审阶段仅由总站处理');}
    q('INSERT INTO media_org_reviews(request_id,stage,note,next_step,operator_id,created_at) VALUES(?,?,?,?,?,?)',[$id,$stage,$note,$next,$uid,date('Y-m-d H:i:s')]);
    $db->commit();
    flash('审核记录已保存');go('home',['services'=>'desk','service'=>$row['service_code']]);
}
function msOrgReviewForm(array $row): void {
    $stages=msOrgStages(msOrgType($row['service_code']));
    $history=q('SELECT r.*,u.username FROM media_org_reviews r LEFT JOIN users u ON u.id=r.operator_id WHERE r.request_id=? ORDER BY r.id DESC LIMIT 20',[$row['id']])->fetchAll();
    echo '<h4>审核与跟进台账</h4>';
    foreach($history as $event)echo '<p>'.e($event['created_at'].' · '.($stages[$event['stage']]??$event['stage']).' · '.($event['username']??'原账号').' · '.$event['note'].' · 下一步：'.$event['next_step']).'</p>';
    if(!admin()&&in_array($history[0]['stage']??'', ['approved','confirmed','declined'],true))return;
    echo '<form method="post" class="form">'.csrf().'<input type="hidden" name="action" value="ms_org_review"><input type="hidden" name="request_id" value="'.(int)$row['id'].'"><label>阶段 <select name="review_stage">';
    foreach($stages as $code=>$label)if(admin()||!in_array($code,['approved','confirmed','declined'],true))echo '<option value="'.e($code).'">'.e($label).'</option>';
    echo '</select></label><label>审核意见、确认依据或文件编号<textarea name="review_note" maxlength="1000" required></textarea></label><label>下一步行动<input name="review_next" maxlength="600"></label><button class="btn">追加审核记录</button></form>';
}
function msOrgFilters(string $filter,string $status): void {
    echo '<form class="ms-filters" method="get" action="index.php#services"><input type="hidden" name="page" value="home"><input type="hidden" name="services" value="desk"><input type="hidden" name="station" value="'.e(nsCurrent()['code']).'"><label>类型 <select name="service"><option value="">全部</option>';
    foreach(msCatalog() as $key=>$item)echo '<option value="'.e($key).'"'.($key===$filter?' selected':'').'>'.e($item[1]).'</option>';
    echo '</select></label> <label>受理状态 <select name="status"><option value="">全部</option>';
    foreach(msStates() as $key=>$label)echo '<option value="'.e($key).'"'.($key===$status?' selected':'').'>'.e($label).'</option>';
    echo '</select></label> <button class="btn">筛选台账</button></form>';
}

function msDeskStyles(): void {
    ?>
    <style>
    #services{--ms-red:#8f202b;--ms-gold:#bda26d;--ms-line:#e9e3db;--ms-muted:#81766b;padding-top:32px;padding-bottom:40px}
    #services .section-title h2{font-size:25px;letter-spacing:.5px;margin:0}
    #services>.section-title+p{font-size:14px;line-height:1.9;color:var(--ms-muted);max-width:900px;margin-bottom:22px}
    #services a:focus-visible,#services button:focus-visible,#services select:focus-visible{outline:3px solid #bd9555;outline-offset:3px}
    #services .ms-tabs{display:flex;gap:7px;flex-wrap:wrap;border-bottom:1px solid var(--ms-line);padding-bottom:12px;margin-bottom:26px}
    #services .ms-tabs a{padding:11px 18px;border-radius:6px;text-decoration:none;color:#65594d;font-size:14px;font-weight:600;transition:background .15s}
    #services .ms-tabs a:hover{background:#f3ece2;color:var(--ms-red)}
    #services .ms-tabs a.is-active{background:var(--ms-red);color:white;box-shadow:0 3px 9px #8f202b20}
    #services .ms-overview{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin:0 0 24px}
    #services .ms-metric{border:1px solid var(--ms-line);background:#fffdf9;border-radius:10px;padding:20px 22px;position:relative;overflow:hidden}
    #services .ms-metric:before{content:"";position:absolute;top:0;left:0;right:0;height:3px;background:var(--ms-gold)}
    #services .ms-metric span{font-size:13px;color:#75695d;display:block}
    #services .ms-metric strong{display:block;color:var(--ms-red);font-size:32px;line-height:1.7;font-variant-numeric:tabular-nums;font-weight:650}
    #services .ms-metric small{color:#9a8c7d;font-size:11px}
    #services .ms-panel{border:1px solid var(--ms-line);border-radius:12px;background:#fff;overflow:hidden;box-shadow:0 5px 24px #47362206}
    #services .ms-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:24px 26px;background:linear-gradient(105deg,#fffcf7,#fff);border-bottom:1px solid var(--ms-line)}
    #services .ms-eyebrow{font-size:11px;color:#a18759;letter-spacing:2px}
    #services .ms-panel-heading h3{margin:7px 0;font-size:20px;color:#352f29}
    #services .ms-panel-heading p{margin:0;font-size:12px;color:var(--ms-muted);line-height:1.8}
    #services .ms-text-link{color:var(--ms-red);font-size:13px;text-decoration:none;white-space:nowrap}
    #services .ms-table-wrap{overflow-x:auto}
    #services .ms-matrix{border-radius:0;min-width:660px;table-layout:fixed}
    #services .ms-matrix th:first-child{width:42%}
    #services .ms-matrix thead th{font-size:12px;font-weight:500;background:#fcfaf6;padding:16px 22px;text-align:center;border-color:var(--ms-line)}
    #services .ms-matrix thead th:first-child{text-align:left;padding-left:26px;color:#857460}
    #services .ms-matrix tbody th{font-size:14px;font-weight:500;padding:21px 26px;background:#fff;border-color:#f1ece5}
    #services .ms-matrix tbody td{text-align:center;padding:14px;border-color:#f1ece5}
    #services .ms-matrix tbody tr:hover th,#services .ms-matrix tbody tr:hover td{background:#fffcf6}
    #services .ms-matrix tbody th a{color:#4d4034;text-decoration:none}
    #services .ms-matrix tbody th a:hover{color:var(--ms-red);text-decoration:underline}
    #services .ms-row-index{display:inline-block;margin-right:15px;color:#bbaa94;font-size:11px}
    #services .ms-count{display:inline-flex;align-items:center;justify-content:center;min-width:36px;min-height:32px;border-radius:5px;color:#b2aaa0;text-decoration:none;font-size:15px;font-variant-numeric:tabular-nums}
    #services .ms-count:hover{background:#f7ebde;color:var(--ms-red)}
    #services .ms-count.has-value{color:var(--ms-red);font-weight:700;background:#fbefec}
    #services .ms-state{display:inline-block;padding:5px 10px;border-radius:4px}
    #services .ms-state-received{background:#edf1f6;color:#52637a}
    #services .ms-state-reviewing{background:#fff2da;color:#93702d}
    #services .ms-state-contacting{background:#f5e9e7;color:#914e45}
    #services .ms-state-closed{background:#edf3ee;color:#5b7862}
    #services .ms-panel-note{padding:13px 26px;background:#fcfaf7;font-size:12px;color:#938572;line-height:1.7}
    #services .ms-filters{display:flex;align-items:end;flex-wrap:wrap;gap:16px;padding:20px 24px;margin:22px 0;border:1px solid var(--ms-line);border-radius:10px;background:#fff}
    #services .ms-filters label{display:flex;flex-direction:column;gap:9px;font-size:12px;color:#7c6c59;min-width:150px}
    #services .ms-filters select{font:inherit;font-size:14px;color:#4a4036;padding:10px 32px 10px 12px;min-height:42px;border:1px solid #dfd4c6;border-radius:5px;background:#fffdf9;max-width:100%}
    #services .ms-filters button{min-height:42px;border-radius:5px;padding:10px 24px}
    #services .ms-empty{border:1px dashed #ded3c4;border-radius:10px;text-align:center;padding:35px 20px;background:#fffcf7}
    #services .ms-empty strong{font-size:15px;color:#73614d;font-weight:500}
    #services .ms-empty p{font-size:12px;color:#9a8a75;line-height:1.8}
    @media(max-width:700px){#services .ms-overview{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}#services .ms-metric{padding:15px}#services .ms-panel-heading{padding:18px;align-items:start}#services .ms-panel-heading h3{font-size:18px}#services .ms-tabs{gap:3px}#services .ms-tabs a{padding:9px 11px;font-size:12px}#services .ms-filters{padding:16px;gap:12px}#services .ms-filters label{min-width:0;flex:1 1 150px}}
    #services .ms-org{margin-top:8px}
    #services .ms-org-intro{display:flex;justify-content:space-between;gap:20px;align-items:center;margin-bottom:24px;padding:10px 0}
    #services .ms-org-intro h3{font-size:25px;line-height:1.5;margin:8px 0;color:#3b3028;letter-spacing:.5px}
    #services .ms-org-intro p,#services .ms-org-section-title p{margin:6px 0 0;color:#8c7c6c;font-size:13px;line-height:1.9}
    #services .ms-org-scope{border:1px solid #d9c6a5;background:#fbf5e9;color:#8c7045;border-radius:30px;padding:8px 16px;font-size:12px;white-space:nowrap}
    #services .ms-org-roles,#services .ms-org-partners{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
    #services .ms-org-applications{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
    #services .ms-org-card{position:relative;background:#fff;border:1px solid var(--ms-line);border-radius:12px;padding:27px;min-width:0;display:flex;flex-direction:column}
    #services .ms-org-card h4{font-size:19px;color:#4b3028;margin:12px 0 6px;line-height:1.6}
    #services .ms-org-card p{font-size:13px;color:#807063;line-height:1.95;margin:7px 0}
    #services .ms-org-tag{font-size:11px;color:#aa8754;letter-spacing:.5px;padding-right:26px}
    #services .ms-org-number{position:absolute;right:20px;top:23px;font-size:25px;color:#e7d9c2;font-family:Georgia,serif}
    #services .ms-org-section{margin-top:28px}
    #services .ms-org-section-title{margin:0 0 18px}
    #services .ms-org-section-title h3{font-size:21px;margin:0;color:#483a2e}
    #services .ms-org-steps{list-style:none;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:24px;padding:28px;margin:0}
    #services .ms-org-steps li{position:relative;padding:0;margin:0;min-width:0}
    #services .ms-step-no{display:flex;align-items:center;justify-content:center;width:33px;height:33px;border-radius:50%;background:#f6ebdf;color:var(--ms-red);border:1px solid #e7d1b6;font-size:13px}
    #services .ms-org-steps h4{font-size:15px;margin:15px 0 8px;color:#614735}
    #services .ms-org-steps p{font-size:12px;line-height:1.9;color:#8c7b68;margin:0}
    #services .ms-region-groups{padding:10px 26px 18px}
    #services .ms-region-row{display:grid;grid-template-columns:60px minmax(0,1fr);gap:15px;padding:16px 0;border-bottom:1px solid #f0e8df;align-items:start}
    #services .ms-region-row:last-child{border-bottom:0}
    #services .ms-region-row h4{font-size:12px;color:#9a7e58;margin:10px 0}
    #services .ms-region-row>div{display:flex;flex-wrap:wrap;gap:8px}
    #services .ms-region-row a{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:8px 16px;min-width:66px;font-size:13px;border:1px solid #e8ded0;border-radius:6px;background:#fffdf9;color:#695644;text-decoration:none;transition:background .15s}
    #services .ms-region-row a:hover{background:#8f202b;color:#fff;border-color:#8f202b}
    #services .ms-org-card .ms-org-requirements{padding-top:12px;border-top:1px solid #eee4d8}
    #services .ms-org-card .btn{align-self:start;margin-top:18px;font-size:13px;padding:11px 18px}
    #services .ms-org-link{margin-top:auto;padding-top:18px;color:var(--ms-red);font-size:13px;text-decoration:none;line-height:1.8}
    #services .ms-org-link:hover{text-decoration:underline}
    @media(max-width:850px){#services .ms-org-roles,#services .ms-org-partners{grid-template-columns:1fr}#services .ms-org-steps{grid-template-columns:repeat(2,minmax(0,1fr));gap:24px}#services .ms-org-intro{align-items:start}#services .ms-org-intro h3{font-size:22px}}
    @media(max-width:520px){#services .ms-org-applications{grid-template-columns:1fr}#services .ms-org-intro{flex-direction:column;gap:10px}#services .ms-org-card{padding:22px}#services .ms-org-steps{grid-template-columns:1fr;padding:22px}#services .ms-org-steps li{padding-left:46px}#services .ms-step-no{position:absolute;left:0;top:0}#services .ms-org-steps h4{margin-top:5px}#services .ms-region-groups{padding:5px 18px 12px}#services .ms-region-row{grid-template-columns:34px minmax(0,1fr);gap:8px}#services .ms-region-row a{padding:8px 12px;min-width:60px}#services .ms-org-scope{font-size:11px}}
    </style>
    <?php
}
