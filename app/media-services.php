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
    if(!in_array($action,['ms_apply','ms_status','ms_export','ms_response','ms_delivery'],true))return false;
    $sid=(int)nsCurrent()['id'];$user=me();
    if(!$user||(!(int)nsCurrent()['enabled']&&!admin())){http_response_code(403);exit('当前无法办理');}
    msSchema();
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
        if(!q('SELECT id FROM media_service_requests WHERE id=? AND station_id=?',[$id,$sid])->fetch())throw new InvalidArgumentException('申请不存在');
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
    <p><a href="<?=e($url())?>">服务目录</a> · <a href="<?=e($url(['services'=>'mine']))?>">我的申请</a><?php if(msCanManage()):?> · <a href="<?=e($url(['services'=>'desk']))?>">受理工作台</a> · <a href="<?=e($url(['services'=>'report']))?>">月度统计</a><?php endif;?></p>
    <?php if($mode==='report'): msRenderReport();
    elseif($mode==='mine'||$mode==='desk'):
        $desk=$mode==='desk';$user=me();
        if(!$user||($desk&&!msCanManage())):?>
          <p>请使用有权限的账号<a href="<?=e(u('login'))?>">登录</a>后查看。</p>
        <?php else:
            msSchema();
            $rows=$desk?q('SELECT r.*,f.responded_at,d.due_date,d.acceptance_date,d.result AS acceptance_result FROM media_service_requests r LEFT JOIN media_service_responses f ON f.request_id=r.id LEFT JOIN media_service_deliveries d ON d.request_id=r.id WHERE r.station_id=? ORDER BY r.id DESC LIMIT 100',[nsCurrent()['id']])->fetchAll():q('SELECT id,service_code,request_title,status,created_at FROM media_service_requests WHERE user_id=? ORDER BY id DESC LIMIT 100',[$user['id']])->fetchAll();
            if(!$rows)echo '<p>暂无服务申请。</p>';
            foreach($rows as $row):?>
              <article class="card"><h3><?=e($row['request_title'])?></h3><p><?=e($catalog[$row['service_code']][1]??'服务')?> · <?=e(msStates()[$row['status']]??'')?> · 编号 <?=(int)$row['id']?></p>
              <?php if($desk):?><p><?=nl2br(e($row['detail']))?></p><p>联系方式：<?=e($row['contact'])?></p>
              <form method="post" class="form" aria-label="交付与验收"><?=csrf()?><input type="hidden" name="action" value="ms_delivery"><input type="hidden" name="request_id" value="<?=(int)$row['id']?>">
                <h4>交付与验收</h4><label>约定交付日 <input type="date" name="due_date" value="<?=e($row['due_date']??'')?>"></label>
                <label>实际验收日 <input type="date" name="acceptance_date" max="<?=e(date('Y-m-d'))?>" value="<?=e($row['acceptance_date']??'')?>"></label>
                <label>验收结论 <select name="acceptance_result"><?php foreach(msDeliveryResults() as $code=>$label):?><option value="<?=e($code)?>" <?=($row['acceptance_result']??'pending')===$code?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></label>
                <button class="btn">保存交付与验收</button>
              </form>
              <p>首次人工响应：<?=e($row['responded_at']??'未登记')?></p>
              <?php if(!$row['responded_at']):?><form method="post"><?=csrf()?><input type="hidden" name="action" value="ms_response"><input type="hidden" name="request_id" value="<?=(int)$row['id']?>"><button class="btn">已联系申请人，登记首次响应</button></form><?php endif;?>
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
        $type=$catalog[$r['service_code']][0]??'未分类';$state=isset($states[$r['status']])?$r['status']:'other';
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
        $type=$catalog[$d['service_code']][0]??'未分类';$key=$d['station_id'].'/'.$type;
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
