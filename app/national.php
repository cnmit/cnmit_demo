<?php
declare(strict_types=1);

/** National station service. No credentials, public claims or article copies are seeded. */
function nsEnsureSchema(): void
{
    global $db, $mysql;
    smSchema();
    $idType = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $db->exec("CREATE TABLE IF NOT EXISTS site_stations (
        id $idType, code VARCHAR(60) UNIQUE NOT NULL, name VARCHAR(100) NOT NULL,
        region_group VARCHAR(40) NOT NULL, intro TEXT NOT NULL, slogan TEXT NOT NULL,
        contact TEXT NOT NULL, enabled INT NOT NULL DEFAULT 1, sort_order INT NOT NULL DEFAULT 100,
        created_at VARCHAR(25) NOT NULL, updated_at VARCHAR(25) NOT NULL)");
    $db->exec('CREATE TABLE IF NOT EXISTS article_stations (article_id INT PRIMARY KEY, station_id INT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS station_memberships (user_id INT PRIMARY KEY, station_id INT NOT NULL)');
    if (q('SELECT value FROM settings WHERE name=?', ['national_schema_version'])->fetchColumn() === '1') return;
    $regions = [
        ['cn','全国总站','全国'],
        ['beijing','北京','华北'],['tianjin','天津','华北'],['hebei','河北','华北'],['shanxi','山西','华北'],['neimenggu','内蒙古','华北'],
        ['liaoning','辽宁','东北'],['jilin','吉林','东北'],['heilongjiang','黑龙江','东北'],
        ['shanghai','上海','华东'],['jiangsu','江苏','华东'],['zhejiang','浙江','华东'],['anhui','安徽','华东'],['fujian','福建','华东'],['jiangxi','江西','华东'],['shandong','山东','华东'],
        ['henan','河南','华中'],['hubei','湖北','华中'],['hunan','湖南','华中'],
        ['guangdong','广东','华南'],['guangxi','广西','华南'],['hainan','海南','华南'],
        ['chongqing','重庆','西南'],['sichuan','四川','西南'],['guizhou','贵州','西南'],['yunnan','云南','西南'],['xizang','西藏','西南'],
        ['shaanxi','陕西','西北'],['gansu','甘肃','西北'],['qinghai','青海','西北'],['ningxia','宁夏','西北'],['xinjiang','新疆','西北'],
        ['hongkong','香港','港澳台'],['macao','澳门','港澳台'],['taiwan','台湾','港澳台'],
    ];
    $insert = $mysql ? 'INSERT IGNORE' : 'INSERT OR IGNORE';
    $db->beginTransaction();
    try {
        foreach ($regions as $i => [$code, $name, $group]) {
            q("$insert INTO site_stations(code,name,region_group,intro,slogan,contact,enabled,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)", [
                $code, $name, $group,
                $code === 'cn' ? '汇聚全国故事、文化、体育、公益、影像与非遗内容。' : $name.'地区内容频道，地方原创内容持续征集中。',
                $code === 'cn' ? '传播中国声音　展现中国形象' : '记录'.$name.'故事 · 连接文化体育公益',
                '', 1, $i * 10, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'),
            ]);
        }
        q("$insert INTO settings(name,value) VALUES(?,?)", ['national_schema_version','1']);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function nsMainId(): int { return (int)q('SELECT id FROM site_stations WHERE code=?', ['cn'])->fetchColumn(); }
function nsStation(int $id): ?array { return q('SELECT * FROM site_stations WHERE id=?', [$id])->fetch() ?: null; }
function nsStations(bool $includeDisabled = false): array
{
    return q('SELECT * FROM site_stations'.($includeDisabled ? '' : ' WHERE enabled=1').' ORDER BY sort_order,id')->fetchAll();
}
function nsLabel(array $station): string { return $station['code'] === 'cn' ? $station['name'] : $station['name'].'分站'; }
function nsMemberStation(): int
{
    $officer=smOfficer();
    if($officer)return (int)$officer['station_id'];
    $user = me();
    return $user ? (int)q('SELECT station_id FROM station_memberships WHERE user_id=?', [$user['id']])->fetchColumn() : 0;
}
function nsIsEditor(): bool
{
    if (admin()) return true;
    $station = nsStation(nsMemberStation());
    return $station !== null && (int)$station['enabled'] === 1;
}
function nsCurrent(): array { return $GLOBALS['ns_current'] ?? nsStation(nsMainId()); }
function nsUrlArgs(string $page, array $args): array
{
    if (!array_key_exists('station', $args)) $args['station'] = ($GLOBALS['ns_current']['code'] ?? 'cn');
    return $args;
}
function nsSwitchUrl(array $station): string
{
    $page = in_array($_GET['page'] ?? '', ['home','category','search','wuyun'], true) ? $_GET['page'] : 'home';
    $args = ['station'=>$station['code']];
    if ($page === 'category') $args['id'] = max(0, (int)($_GET['id'] ?? 0));
    if ($page === 'search') $args['q'] = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
    return u($page, $args);
}
function nsPageInit(string $page): void
{
    $code = $_GET['station'] ?? 'cn';
    if (!is_string($code) || !preg_match('/^[a-z][a-z0-9-]{1,59}$/D', $code)) {
        http_response_code(404); exit('分站地址无效');
    }
    $station = q('SELECT * FROM site_stations WHERE code=?', [$code])->fetch();
    if (!$station || (!(int)$station['enabled'] && !admin())) {
        http_response_code(404); exit('分站暂未开放，请返回全国总站');
    }
    if (in_array($page, ['admin','edit'], true)) {
        if (!nsIsEditor()) { http_response_code(403); exit('请使用总站管理员或已分配分站编辑的账号登录'); }
        if (!admin()) {
            $station = nsStation(nsMemberStation());
            $tab = $_GET['tab'] ?? 'content';
            if ($page === 'admin' && !in_array($tab, array_merge(['overview','content','pending','video'],smOfficer()?['media']:[]), true)) {
                http_response_code(403); exit('该设置仅由总站管理员管理');
            }
            if ($page === 'edit' && (int)($_GET['id'] ?? 0) && !nsCanEditArticle((int)$_GET['id'])) {
                http_response_code(403); exit('不能编辑其他分站的内容');
            }
        }
    }
    $GLOBALS['ns_current'] = $station;
    if ($page === 'detail' && !nsPublicArticle(max(0,(int)($_GET['id']??0)))) http_response_code(404);
}
function nsArticleStationId(int $id): int
{
    return (int)(q('SELECT station_id FROM article_stations WHERE article_id=?', [$id])->fetchColumn() ?: nsMainId());
}
function nsCanEditArticle(int $id): bool
{
    if (!q('SELECT id FROM articles WHERE id=?', [$id])->fetch()) return false;
    return admin() || (nsIsEditor() && nsArticleStationId($id) === nsMemberStation());
}
function nsTargetStation(array $input, int $articleId = 0, bool $api = false): int
{
    if (!$api && !admin() && nsIsEditor()) {
        $own = nsMemberStation();
        if ($articleId && !nsCanEditArticle($articleId)) throw new InvalidArgumentException('不能编辑其他分站的内容');
        if (isset($input['station_id']) && (string)$input['station_id'] !== (string)$own) throw new InvalidArgumentException('不能向其他分站投递内容');
        return $own;
    }
    if (isset($input['station_code'])) {
        if (!is_string($input['station_code'])) throw new InvalidArgumentException('分站代码格式无效');
        $station = q('SELECT * FROM site_stations WHERE code=?', [$input['station_code']])->fetch();
    } elseif (isset($input['station_id'])) {
        $stationId = filter_var($input['station_id'], FILTER_VALIDATE_INT);
        $station = $stationId ? nsStation($stationId) : null;
    } else {
        $station = nsStation($articleId ? nsArticleStationId($articleId) : ($api ? nsMainId() : (int)nsCurrent()['id']));
    }
    if (!$station || (!(int)$station['enabled'] && ($api || !admin()))) throw new InvalidArgumentException('分站不存在或已停用');
    if (isset($input['station_id'], $input['station_code']) && (string)$input['station_id'] !== (string)$station['id']) throw new InvalidArgumentException('分站编号与代码不一致');
    return (int)$station['id'];
}
function nsSetArticleStation(int $articleId, int $stationId): void
{
    q('DELETE FROM article_stations WHERE article_id=?', [$articleId]);
    q('INSERT INTO article_stations(article_id,station_id) VALUES(?,?)', [$articleId, $stationId]);
}
function nsPublicWhere(string $alias = 'a', ?int $stationId = null): string
{
    $stationId = $stationId ?? (int)nsCurrent()['id'];
    $main = nsMainId();
    $sub = "COALESCE((SELECT ns_as.station_id FROM article_stations ns_as WHERE ns_as.article_id=$alias.id),$main)";
    if ($stationId !== $main) return " AND $sub=".(int)$stationId." AND EXISTS(SELECT 1 FROM site_stations ns_s WHERE ns_s.id=$sub AND ns_s.enabled=1)";
    return " AND EXISTS(SELECT 1 FROM site_stations ns_s WHERE ns_s.id=$sub AND ns_s.enabled=1)";
}
function nsPublicArticle(int $id): array|false
{
    return q("SELECT a.*,c.name category FROM articles a JOIN categories c ON c.id=a.category_id WHERE a.id=? AND a.status='published'".nsPublicWhere('a', nsMainId()), [$id])->fetch();
}
function nsNationalSelections(): array
{
    return q("SELECT a.*,c.name category FROM articles a JOIN categories c ON c.id=a.category_id WHERE a.status='published' AND COALESCE((SELECT station_id FROM article_stations n WHERE n.article_id=a.id),?)=? ORDER BY a.id DESC LIMIT 3", [nsMainId(), nsMainId()])->fetchAll();
}
function nsPublicCount(int $stationId): int
{
    return countRows("SELECT COUNT(*) FROM articles a WHERE a.status='published'".nsPublicWhere('a', $stationId));
}
function nsAdminScope(): int { return admin() ? ((int)nsCurrent()['id'] === nsMainId() ? 0 : (int)nsCurrent()['id']) : nsMemberStation(); }
function nsAdminRows(): array
{
    $where = []; $args = []; $scope = nsAdminScope();
    if ($scope) { $where[]='COALESCE(n.station_id,?)=?'; $args[] = nsMainId(); $args[]=$scope; }
    $tab = $_GET['tab'] ?? 'content';
    if ($tab === 'pending') $where[]="a.status='pending'";
    if ($tab === 'video') $where[]="(a.category_id=5 OR a.video<>'')";
    $kw = is_string($_GET['keyword'] ?? null) ? trim($_GET['keyword']) : '';
    if ($kw !== '') { $where[]='a.title LIKE ?'; $args[]='%'.$kw.'%'; }
    $status = $_GET['status_filter'] ?? '';
    if (in_array($status, ['draft','pending','published','rejected'],true)) { $where[]='a.status=?'; $args[]=$status; }
    return q('SELECT a.*,c.name category,COALESCE(n.station_id,?) station_id,s.name station_name,s.code station_code FROM articles a JOIN categories c ON c.id=a.category_id LEFT JOIN article_stations n ON n.article_id=a.id LEFT JOIN site_stations s ON s.id=COALESCE(n.station_id,?)'.($where ? ' WHERE '.implode(' AND ', $where) : '').' ORDER BY a.id DESC', [nsMainId(), nsMainId(), ...$args])->fetchAll();
}
function nsAdminMetric(string $kind): int
{
    $scope = nsAdminScope(); $args=[];
    $sql='SELECT COUNT(*) FROM articles a WHERE 1=1';
    if ($scope) { $sql.=' AND COALESCE((SELECT station_id FROM article_stations n WHERE n.article_id=a.id),?)=?'; $args=[nsMainId(), $scope]; }
    if ($kind==='pending') $sql.=" AND a.status='pending'";
    if ($kind==='video') $sql.=" AND (a.category_id=5 OR a.video<>'')";
    if ($kind==='published') $sql.=" AND a.status='published'";
    return countRows($sql, $args);
}

/** Called only inside the existing verified-CSRF POST try/catch. */
function nsAdminAction(string $action): bool
{
    global $db;
    if(smAction($action))return true;
    if (!in_array($action, ['station_save','station_member','station_assign'], true)) return false;
    requireAdmin();
    if ($action === 'station_save') {
        $id = (int)post('station_edit_id'); $existing=$id ? nsStation($id) : null;
        if ($id && !$existing) throw new InvalidArgumentException('分站不存在');
        $code = $existing ? $existing['code'] : post('code');
        if (!preg_match('/^[a-z][a-z0-9-]{1,59}$/D',$code)) throw new InvalidArgumentException('分站代码应为2至60位小写字母、数字或短横线');
        $name=post('station_name'); $group=post('region_group'); $enabled=post('enabled')==='1' ? 1 : 0;
        if ($name==='' || strlen($name)>100 || !in_array($group,['全国','华北','东北','华东','华中','华南','西南','西北','港澳台','其他'],true)) throw new InvalidArgumentException('分站名称或所属区域无效');
        if ($code==='cn' && !$enabled) throw new InvalidArgumentException('全国总站不能停用');
        foreach(['station_intro','station_slogan','station_contact'] as $field) if(strlen(post($field))>8000) throw new InvalidArgumentException('分站介绍或联系方式过长');
        if (!$existing && q('SELECT id FROM site_stations WHERE code=?',[$code])->fetch()) throw new InvalidArgumentException('分站代码已存在');
        $data=[$name,$group,post('station_intro'),post('station_slogan'),post('station_contact'),$enabled,max(0,min(99999,(int)post('sort_order'))),date('Y-m-d H:i:s')];
        if ($existing) q('UPDATE site_stations SET name=?,region_group=?,intro=?,slogan=?,contact=?,enabled=?,sort_order=?,updated_at=? WHERE id=?',[...$data,$id]);
        else q('INSERT INTO site_stations(name,region_group,intro,slogan,contact,enabled,sort_order,updated_at,code,created_at) VALUES(?,?,?,?,?,?,?,?,?,?)',[...$data,$code,date('Y-m-d H:i:s')]);
        logAction('分站管理',$code.' '.$name.' '.($enabled?'启用':'停用')); flash('分站设置已保存');
        go('admin',['tab'=>'stations','station'=>'cn']);
    }
    if ($action === 'station_member') {
        $uid=(int)post('member_user_id');$sid=(int)post('member_station_id');
        $user=q('SELECT id,role FROM users WHERE id=?',[$uid])->fetch();
        if (!$user || $user['role']==='admin') throw new InvalidArgumentException('请选择普通注册账号，总站管理员无需另行分配');
        if(q('SELECT user_id FROM station_officers WHERE user_id=?',[$uid])->fetch())throw new InvalidArgumentException('请在分站负责人配置中管理该账号');
        if ($sid && (!nsStation($sid) || $sid===nsMainId())) throw new InvalidArgumentException('请选择地区分站');
        $db->beginTransaction();
        q('DELETE FROM station_memberships WHERE user_id=?',[$uid]);
        if($sid)q('INSERT INTO station_memberships(user_id,station_id) VALUES(?,?)',[$uid,$sid]);
        logAction('分站编辑授权','用户 '.$uid.' 分站 '.$sid);$db->commit();flash('分站编辑分工已保存');
        go('admin',['tab'=>'stations','station'=>'cn']);
    }
    if ($action === 'station_assign') {
        $ids=$_POST['article_ids']??[];
        if(!is_array($ids)||count($ids)<1||count($ids)>100)throw new InvalidArgumentException('请勾选1至100篇文章');
        $ids=array_unique(array_map('intval',$ids));$sid=nsTargetStation(['station_id'=>post('assign_station_id')]);
        foreach($ids as $id)if($id<=0||!q('SELECT id FROM articles WHERE id=?',[$id])->fetch())throw new InvalidArgumentException('所选文章不存在');
        $db->beginTransaction();foreach($ids as $id)nsSetArticleStation($id,$sid);
        logAction('批量分站归属','分站 '.$sid.' 文章 '.implode(',',$ids));$db->commit();flash('文章分站归属已更新，原发布状态与内容保留');
        go('admin',['tab'=>'content']);
    }
    return true;
}

require_once __DIR__.'/national-views.php';
require_once __DIR__.'/station-media.php';
