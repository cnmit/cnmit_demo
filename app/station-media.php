<?php
declare(strict_types=1);

function smRoles(): array { return ['chief'=>'分站站长','media'=>'融媒体中心主任']; }
function smTracks(): array { return ['culture'=>'地方文化与特色选题','matrix'=>'本地媒体矩阵','mcn'=>'MCN产业园与创作者培育','government'=>'地方政府融媒体协作']; }
function smStatuses(): array { return ['planned'=>'拟议','contacting'=>'对接中','confirmed'=>'已确认','active'=>'执行中','done'=>'已完成']; }
function smSchema(): void {
    global $db,$mysql;
    if(setting('station_media_schema','')==='1')return;
    $id=$mysql?'INT AUTO_INCREMENT PRIMARY KEY':'INTEGER PRIMARY KEY AUTOINCREMENT';
    $db->exec("CREATE TABLE IF NOT EXISTS station_officers (station_id INT NOT NULL, position VARCHAR(16) NOT NULL, user_id INT NOT NULL UNIQUE, PRIMARY KEY(station_id,position))");
    $db->exec("CREATE TABLE IF NOT EXISTS station_media_projects (id $id, station_id INT NOT NULL, track VARCHAR(20) NOT NULL, title VARCHAR(150) NOT NULL, partner VARCHAR(150) NOT NULL, status VARCHAR(20) NOT NULL, notes TEXT NOT NULL, evidence TEXT NOT NULL, next_step TEXT NOT NULL, updated_at VARCHAR(25) NOT NULL)");
    q(($mysql?'INSERT IGNORE':'INSERT OR IGNORE').' INTO settings(name,value) VALUES(?,?)',['station_media_schema','1']);
}
function smOfficer(): ?array {
    $user=me();
    return $user?q('SELECT station_id,position FROM station_officers WHERE user_id=?',[$user['id']])->fetch()?:null:null;
}
function smAction(string $action): bool {
    if(msAction($action))return true;
    if(!in_array($action,['sm_officer','sm_project'],true))return false;
    global $db;
    if($action==='sm_officer'){
        requireAdmin();
        $sid=(int)post('officer_station');$uid=(int)post('officer_user');$role=post('position');
        $station=nsStation($sid);
        if(!$station||$station['code']==='cn'||!isset(smRoles()[$role]))throw new InvalidArgumentException('请选择地区分站和有效岗位');
        if($uid){
            $user=q('SELECT role FROM users WHERE id=?',[$uid])->fetch();
            if(!$user||$user['role']==='admin')throw new InvalidArgumentException('请选择现有普通注册账号');
            $other=q('SELECT station_id,position FROM station_officers WHERE user_id=?',[$uid])->fetch();
            if($other&&((int)$other['station_id']!==$sid||$other['position']!==$role))throw new InvalidArgumentException('该账号已担任另一岗位，请先解除原任命');
            $member=(int)q('SELECT station_id FROM station_memberships WHERE user_id=?',[$uid])->fetchColumn();
            if($member&&$member!==$sid)throw new InvalidArgumentException('该账号属于另一分站，请先调整编辑分工');
        }
        msOrgSchema();msSessionSchema();
        $reason=post('officer_reason');if($reason===''||strlen($reason)>1500)throw new InvalidArgumentException('请填写任免依据或交接说明');
        $db->beginTransaction();
        global $mysql;
        q('SELECT id FROM site_stations WHERE id=?'.($mysql?' FOR UPDATE':''),[$sid])->fetch();
        $prior=(int)q('SELECT user_id FROM station_officers WHERE station_id=? AND position=?',[$sid,$role])->fetchColumn();
        if($prior===$uid){$db->rollBack();flash('岗位没有变动');go('admin',['tab'=>'stations','station'=>'cn','station_edit'=>$sid]);}
        q('DELETE FROM station_officers WHERE station_id=? AND position=?',[$sid,$role]);
        if($uid){
            q('INSERT INTO station_officers(station_id,position,user_id) VALUES(?,?,?)',[$sid,$role,$uid]);
            q('DELETE FROM station_memberships WHERE user_id=? AND station_id=?',[$uid,$sid]);
        }
        q('INSERT INTO station_officer_history(station_id,position,old_user_id,new_user_id,operator_id,reason,created_at) VALUES(?,?,?,?,?,?,?)',[$sid,$role,$prior,$uid,me()['id'],$reason,date('Y-m-d H:i:s')]);
        foreach(array_unique([$prior,$uid]) as $affected)msRotateSessionEpoch($affected);
        logAction('分站岗位任命',"$sid $role $uid");$db->commit();
        flash('分站岗位已更新');go('admin',['tab'=>'stations','station'=>'cn','station_edit'=>$sid]);
    }
    $sid=(int)nsCurrent()['id'];
    if($sid===nsMainId()||(!admin()&&(!nsIsEditor()||(int)(smOfficer()['station_id']??0)!==$sid))){http_response_code(403);exit('仅总站管理员及本站负责人可管理');}
    $id=(int)post('project_id');$track=post('track');$title=post('project_title');$partner=post('project_partner');$status=post('project_status');$notes=post('project_notes');$evidence=post('project_evidence');$next=post('project_next');
    if(!isset(smTracks()[$track],smStatuses()[$status])||$title===''||strlen($title)>450||strlen($partner)>450||max(strlen($notes),strlen($evidence),strlen($next))>8000)throw new InvalidArgumentException('项目字段无效或过长');
    if(in_array($track,['matrix','government'],true)&&in_array($status,['confirmed','active','done'],true)&&!admin())throw new InvalidArgumentException('媒体及政府协作的正式确认由总站办理');
    if(in_array($status,['confirmed','active','done'],true)&&$evidence==='')throw new InvalidArgumentException('请补充确认依据、文件编号或成果记录');
    if($id&&!q('SELECT id FROM station_media_projects WHERE id=? AND station_id=?',[$id,$sid])->fetch())throw new InvalidArgumentException('无法编辑该项目');
    $args=[$track,$title,$partner,$status,$notes,$evidence,$next,date('Y-m-d H:i:s')];
    if($id)q('UPDATE station_media_projects SET track=?,title=?,partner=?,status=?,notes=?,evidence=?,next_step=?,updated_at=? WHERE id=? AND station_id=?',[...$args,$id,$sid]);
    else q('INSERT INTO station_media_projects(track,title,partner,status,notes,evidence,next_step,updated_at,station_id) VALUES(?,?,?,?,?,?,?,?,?)',[...$args,$sid]);
    logAction('融媒体项目更新',$sid.' '.$title);flash('项目已保存');go('admin',['tab'=>'media']);
}
function smOfficerForm(array $station): void {
    if(!(int)$station['id']||$station['code']==='cn')return;
    msOrgSchema();
    $people=q("SELECT id,username FROM users WHERE role<>'admin' ORDER BY username")->fetchAll();
    echo '<h3>分站负责人配置</h3><p>由两位负责人各自注册并使用自己的账号登录。总站管理员在这里任命，空缺岗位不对外展示姓名。</p>';
    foreach(smRoles() as $role=>$label){
        $uid=(int)q('SELECT user_id FROM station_officers WHERE station_id=? AND position=?',[$station['id'],$role])->fetchColumn();
        echo '<form class="form" method="post">'.csrf().'<input type="hidden" name="action" value="sm_officer"><input type="hidden" name="officer_station" value="'.(int)$station['id'].'"><input type="hidden" name="position" value="'.e($role).'"><label>'.e($label).' <select name="officer_user"><option value="0">空缺 / 解除任命</option>';
        foreach($people as $person)echo '<option value="'.(int)$person['id'].'"'.((int)$person['id']===$uid?' selected':'').'>'.e($person['username']).'</option>';
        echo '</select></label> <label>任免依据或交接说明 <input name="officer_reason" required maxlength="500"></label> <button class="btn">保存任命</button></form>';
    }
    echo '<h4>任免履历</h4>';
    foreach(q('SELECT h.*, ou.username AS old_name, nu.username AS new_name, op.username AS operator FROM station_officer_history h LEFT JOIN users ou ON ou.id=h.old_user_id LEFT JOIN users nu ON nu.id=h.new_user_id LEFT JOIN users op ON op.id=h.operator_id WHERE h.station_id=? ORDER BY h.id DESC LIMIT 50',[$station['id']])->fetchAll() as $row)echo '<p>'.e($row['created_at'].' · '.smRoles()[$row['position']].' · '.($row['old_name']??'空缺').' → '.($row['new_name']??'空缺').' · 经办：'.($row['operator']??'原账号已移除').' · '.$row['reason']).'</p>';
}
function smWorkspace(): void {
    $sid=(int)nsCurrent()['id'];
    echo '<h3>融媒体中心工作台</h3><p>内部项目记录。地方政府融媒体中心的合作进展按实际凭据记录。</p>';
    if($sid===nsMainId()){
        echo '<p>请选择一个分站：</p>';
        foreach(nsStations(true) as $s)if($s['code']!=='cn')echo '<a class="badge" href="'.e(u('admin',['tab'=>'media','station'=>$s['code']])).'">'.e(nsLabel($s)).'</a> ';
        return;
    }
    $officer=smOfficer();
    if(!admin()&&(!$officer||(int)$officer['station_id']!==$sid))return;
    echo '<h4>本站组织架构</h4><ul>';
    foreach(smRoles() as $position=>$label){
        $name=q('SELECT u.username FROM station_officers o JOIN users u ON u.id=o.user_id WHERE o.station_id=? AND o.position=?',[$sid,$position])->fetchColumn();
        echo '<li>'.e($label).'：'.e($name?:'空缺').'</li>';
    }
    echo '</ul><p>站长统筹运营与交付，主任负责采编、素材授权和合作跟进；制作与志愿人员按项目分工。</p><p><a href="'.e(u('home',['services'=>'desk']).'#services').'">打开报名与合作运营台账</a></p>';
    if($officer&&!admin())echo '<p>当前岗位：'.e(smRoles()[$officer['position']]).'</p>';
    $id=max(0,(int)($_GET['project_edit']??0));
    $item=$id?q('SELECT * FROM station_media_projects WHERE id=? AND station_id=?',[$id,$sid])->fetch():[];
    if($id&&!$item){echo '<p>该项目不存在或不属于本站。</p>';return;}
    echo '<div class="table-scroll"><table><thead><tr><th>方向</th><th>项目</th><th>对接单位</th><th>进度</th><th>下一步</th></tr></thead><tbody>';
    foreach(q('SELECT * FROM station_media_projects WHERE station_id=? ORDER BY id DESC',[$sid])->fetchAll() as $row){
        echo '<tr><td>'.e(smTracks()[$row['track']]).'</td><td><a href="'.e(u('admin',['tab'=>'media','project_edit'=>$row['id']])).'">'.e($row['title']).'</a></td><td>'.e($row['partner']).'</td><td>'.e(smStatuses()[$row['status']]).'</td><td>'.e($row['next_step']).'</td></tr>';
    }
    echo '</tbody></table></div><form class="form" method="post">'.csrf().'<input type="hidden" name="action" value="sm_project"><input type="hidden" name="project_id" value="'.$id.'"><h3>'.($id?'编辑项目':'新建项目').'</h3>';
    foreach(['track'=>['工作方向',smTracks()],'status'=>['项目进度',smStatuses()]] as $key=>[$label,$options]){
        echo '<div class="field"><label>'.e($label).'<select name="'.($key==='status'?'project_status':'track').'">';
        foreach($options as $k=>$v)echo '<option value="'.e($k).'"'.(($item[$key]??'')===$k?' selected':'').'>'.e($v).'</option>';
        echo '</select></label></div>';
    }
    nsStationInput('项目名称','project_title',$item['title']??'','text',true);
    nsStationInput('对接单位（可选）','project_partner',$item['partner']??'');
    foreach(['notes'=>'项目说明或地方线索','evidence'=>'确认依据或成果记录','next_step'=>'下一步行动'] as $key=>$label)echo '<div class="field"><label>'.e($label).'<textarea name="project_'.($key==='next_step'?'next':$key).'">'.e($item[$key]??'').'</textarea></label></div>';
    echo '<button class="btn">保存项目</button> <a href="'.e(u('admin',['tab'=>'media'])).'">新建项目</a></form>';
}
require_once __DIR__.'/media-services.php';
require_once __DIR__.'/media-public.php';
