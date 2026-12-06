<?php
declare(strict_types=1);

function nsSelector(string $name, int $selected, bool $all = false, string $id = ''): void
{
    $rows = ($all || admin()) ? nsStations(true) : nsStations();
    if (!admin() && nsIsEditor()) $rows = [nsStation(nsMemberStation())];
    echo '<select name="'.e($name).'"'.($id!==''?' id="'.e($id).'"':'').'>';
    foreach ($rows as $row) echo '<option value="'.(int)$row['id'].'"'.((int)$row['id']===$selected?' selected':'').'>'.e(nsLabel($row)).(!(int)$row['enabled']?'（停用）':'').'</option>';
    echo '</select>';
}
function nsArticleField(array $article): void
{
    $id=isset($article['id']) ? nsArticleStationId((int)$article['id']) : (int)nsCurrent()['id'];
    if(!admin()&&nsIsEditor())$id=nsMemberStation();
    echo '<div class="field"><label for="article-station">所属分站</label>';
    nsSelector('station_id',$id,false,'article-station');
    echo '<p class="muted">编辑稿件时选择归属地区；普通投稿与分站编辑提交的内容仍需总站审核。</p></div>';
}
function nsArticleBadge(int $id): string
{
    $row=nsStation(nsArticleStationId($id));
    return $row ? '<a class="ns-article-station" href="'.e(u('home',['station'=>$row['code']])).'">'.e(nsLabel($row)).'</a>' : '';
}
function nsHeroTitle(): string
{
    $s=nsCurrent();return $s['code']==='cn'?'讲好中国故事':'讲好'.$s['name'].'故事';
}
function nsHeroSlogan(): string
{
    $s=nsCurrent();return $s['code']==='cn'?setting('slogan','传播中国声音　展现中国形象'):$s['slogan'];
}
function nsStationHeader(): void
{
    $current=nsCurrent(); $groups=[];
    foreach(nsStations() as $s)$groups[$s['region_group']][]=$s;
    ?>
    <section class="ns-network" aria-label="全国分站导航">
      <div class="wrap ns-network-row">
        <div class="ns-current"><span class="ns-dot" aria-hidden="true"></span><strong><?=e(nsLabel($current))?></strong><span class="ns-network-note">全国分站 · 地方故事</span></div>
        <a class="ns-manage-link" href="<?=e(u('home'))?>#services">服务中心</a>
        <details class="ns-switcher">
          <summary>切换分站 <span aria-hidden="true">⌄</span></summary>
          <div class="ns-switch-panel">
            <div class="ns-switch-title"><strong>选择地区分站</strong><a href="<?=e(u('home',['station'=>'cn']))?>">返回全国总站</a></div>
            <label for="ns-station-search" class="ns-sr-only">搜索省份或分站</label><input id="ns-station-search" type="search" placeholder="搜索省份 / 地区 / 分站" autocomplete="off">
            <div class="ns-switch-groups"><?php foreach($groups as $group=>$stations):?>
              <div class="ns-station-group"><h3><?=e($group)?></h3><div><?php foreach($stations as $s):?><a class="ns-station-link <?=((int)$s['id']===(int)$current['id'])?'is-current':''?>" data-search="<?=e($s['name'].' '.$s['code'])?>" href="<?=e(nsSwitchUrl($s))?>" <?=((int)$s['id']===(int)$current['id'])?'aria-current="true"':''?>><?=e($s['code']==='cn'?$s['name']:$s['name'])?></a><?php endforeach;?></div></div>
            <?php endforeach;?></div>
            <p class="ns-switch-foot">分站为地区内容频道；联系与运营信息以各站实际配置为准。</p>
          </div>
        </details>
        <?php if(nsIsEditor()):?><a class="ns-manage-link" href="<?=e(u('admin',['tab'=>admin()?'stations':'content']))?>">分站管理 →</a><?php endif;?>
      </div>
    </section>
    <?php if($current['code']!=='cn'):?>
      <section class="ns-local-intro wrap" aria-label="分站介绍"><div><span class="badge"><?=e(nsLabel($current))?></span><p><?=e($current['intro'])?></p><?php if($current['contact']!==''):?><p class="muted">分站联系：<?=e($current['contact'])?></p><?php endif;?></div><div class="ns-local-count"><strong><?=nsPublicCount((int)$current['id'])?></strong><span>本地已发布文章</span></div></section>
    <?php endif; if(($_GET['page']??'')==='submit')smSubmissionGuide();
}
function nsEmptyState(): void
{
    echo '<div class="ns-empty"><strong>本分站内容正在征集中</strong><p>当前没有符合条件的本地文章，欢迎分享有来源、可核实的地方故事。</p><a class="btn" href="'.e(u('submit')).'">向本分站投稿</a> <a href="'.e(u('home',['station'=>'cn'])).'">浏览全国总站</a></div>';
}
function nsNationalFeed(): void
{
    if(nsCurrent()['code']==='cn')return;
    $rows=nsNationalSelections();if(!$rows)return;
    echo '<section class="section ns-national-feed"><div class="section-title"><h3>总站精选</h3><a href="'.e(u('home',['station'=>'cn'])).'">浏览全国内容 →</a></div><p class="muted">以下为全国总站内容，未计入本分站本地文章。</p>';
    cards($rows);echo '</section>';
}
function nsAdminNav(): array
{
    if(!admin())return ['overview'=>'分站概览','content'=>'本地内容','pending'=>'待审稿件','video'=>'影像内容']+(smOfficer()?['media'=>'融媒体中心']:[]);
    $nav=['overview'=>'数据概览','content'=>'内容管理','pending'=>'投稿审核','stations'=>'全国分站','media'=>'融媒体中心','categories'=>'栏目管理','video'=>'视频管理','institutions'=>'机构认证','settings'=>'系统设置'];
    if(function_exists('footerValue'))$nav['footer']='页脚设置';
    return $nav+['audit'=>'操作日志','chatgpt'=>'ChatGPT 内容接口'];
}
function nsAdminMetrics(): array
{
    return ['文章总量'=>nsAdminMetric('all'),'待审稿件'=>nsAdminMetric('pending'),'影像作品'=>nsAdminMetric('video'),'已发布内容'=>nsAdminMetric('published')];
}
function nsAdminFilter(): void
{
    ?>
    <form class="ns-admin-filter" method="get" action="index.php">
      <input type="hidden" name="page" value="admin"><input type="hidden" name="tab" value="<?=e($_GET['tab']??'content')?>">
      <label>分站<select name="station"><?php foreach(admin()?nsStations(true):[nsCurrent()] as $s):?><option value="<?=e($s['code'])?>" <?=((int)$s['id']===(int)nsCurrent()['id'])?'selected':''?>><?=e($s['code']==='cn'?'全国全部（含总站）':nsLabel($s))?></option><?php endforeach;?></select></label>
      <label>标题<input name="keyword" value="<?=e(is_string($_GET['keyword']??null)?$_GET['keyword']:'')?>" placeholder="搜索稿件标题"></label>
      <label>状态<select name="status_filter"><option value="">全部状态</option><?php foreach(['draft'=>'草稿','pending'=>'待审核','published'=>'已发布','rejected'=>'退回'] as $k=>$v):?><option value="<?=$k?>" <?=($_GET['status_filter']??'')===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select></label>
      <button class="btn">筛选</button>
    </form>
    <?php
}
function nsRenderAdminContent(): void
{
    $rows=nsAdminRows();$page=max(1,(int)($_GET['list_page']??1));$pages=max(1,(int)ceil(count($rows)/30));$page=min($page,$pages);$visible=array_slice($rows,($page-1)*30,30);
    $statusNames=['draft'=>'草稿','pending'=>'待审核','published'=>'已发布','rejected'=>'退回'];
    ?>
    <div class="section-title"><h3><?=e(nsLabel(nsCurrent()))?> · 内容工作台</h3><a class="btn" href="<?=e(u('edit'))?>">新增本地内容</a></div>
    <?php nsAdminFilter();?>
    <p class="muted">共 <?=count($rows)?> 篇。<?=admin()?'可审核发布，也可勾选文章批量调整分站归属。':'仅显示您负责的分站内容；公开发布由总站审核。'?></p>
    <?php if(admin()):?><form id="ns-batch-assign" class="ns-batch" method="post"><?=csrf()?><input type="hidden" name="action" value="station_assign"><label>将勾选文章归属到 <?php nsSelector('assign_station_id',(int)nsCurrent()['id'],true);?></label><button class="btn">保存分站归属</button></form><?php endif;?>
    <div class="table-scroll"><table><thead><tr><?php if(admin()):?><th>选择</th><?php endif;?><th>标题</th><th>栏目 / 分站</th><th>作者</th><th>状态</th><th>阅读</th><th>操作</th></tr></thead><tbody>
    <?php foreach($visible as $a):?><tr>
      <?php if(admin()):?><td><input aria-label="选择文章 <?=e($a['title'])?>" type="checkbox" name="article_ids[]" value="<?=(int)$a['id']?>" form="ns-batch-assign"></td><?php endif;?>
      <td><?=e($a['title'])?></td><td><?=e($a['category'])?><br><span class="badge"><?=e($a['station_code']==='cn'?$a['station_name']:$a['station_name'].'分站')?></span></td><td><?=e($a['author'])?></td><td><?=e($statusNames[$a['status']]??$a['status'])?></td><td><?=(int)$a['views']?></td>
      <td><a href="<?=e(u('edit',['id'=>$a['id']]))?>">编辑 / 审阅</a><?php if(admin()):?><form method="post"><?=csrf()?><input type="hidden" name="action" value="review"><input type="hidden" name="id" value="<?=(int)$a['id']?>"><select name="status"><option value="published">发布</option><option value="pending">待审</option><option value="rejected">退回</option><option value="draft">下架</option></select><button>确认</button></form><?php endif;?></td>
    </tr><?php endforeach;?><tr><?php if(!$visible):?><td colspan="7">当前分站暂无符合条件的稿件。</td><?php endif;?></tr></tbody></table></div>
    <?php if($pages>1):?><nav class="ns-pagination" aria-label="内容分页"><?php for($i=1;$i<=$pages;$i++):?><a class="<?=$page===$i?'is-current':''?>" href="<?=e(u('admin',['tab'=>$_GET['tab']??'content','list_page'=>$i,'keyword'=>$_GET['keyword']??'','status_filter'=>$_GET['status_filter']??'']))?>"><?=$i?></a><?php endfor;?></nav><?php endif;
}
function nsStationInput(string $label, string $name, string $value, string $type='text', bool $required=false): void
{
    $id='ns-field-'.$name;
    echo '<div class="field"><label for="'.e($id).'">'.e($label).'</label><input id="'.e($id).'" name="'.e($name).'" type="'.e($type).'" value="'.e($value).'"'.($required?' required':'').'></div>';
}
function nsRenderStationsAdmin(): void
{
    requireAdmin();$stations=nsStations(true);$edit=(int)($_GET['station_edit']??0);$s=$edit?nsStation($edit):null;
    if($edit&&!$s){echo '<p>分站不存在。</p>';return;}
    $s=$s?:['id'=>0,'code'=>'','name'=>'','region_group'=>'其他','intro'=>'','slogan'=>'','contact'=>'','enabled'=>1,'sort_order'=>500];
    ?>
    <div class="section-title"><h3>全国分站管理</h3><a href="<?=e(u('home',['station'=>'cn']))?>">前台切换分站 →</a></div>
    <p>已配置 <?=count($stations)-1?> 个地区分站。可修改名称、介绍、标语、联系方式、排序及开放状态；现有文章默认归全国总站。</p>
    <p class="muted">分站为内容管理频道。未配置的地方运营信息不代表已建立实体机构或合作关系。</p>
    <div class="table-scroll"><table><thead><tr><th>分站</th><th>区域</th><th>开放状态</th><th>本地已发布</th><th>操作</th></tr></thead><tbody>
    <?php foreach($stations as $row):$local=countRows("SELECT COUNT(*) FROM articles a WHERE a.status='published' AND COALESCE((SELECT station_id FROM article_stations n WHERE n.article_id=a.id),?)=?",[nsMainId(),$row['id']]);?><tr><td><strong><?=e(nsLabel($row))?></strong><br><small><?=e($row['code'])?></small></td><td><?=e($row['region_group'])?></td><td><?=((int)$row['enabled'])?'开放':'停用'?></td><td><?=$local?></td><td><a href="<?=e(u('admin',['tab'=>'stations','station'=>'cn','station_edit'=>$row['id']]))?>">设置</a> · <a href="<?=e(u('admin',['tab'=>'content','station'=>$row['code']]))?>">管理内容</a> · <a href="<?=e(u('home',['station'=>$row['code']]))?>">浏览</a></td></tr><?php endforeach;?>
    </tbody></table></div>
    <form method="post" class="form ns-station-editor"><?=csrf()?><input type="hidden" name="action" value="station_save"><input type="hidden" name="station_edit_id" value="<?=(int)$s['id']?>"><h3><?=$edit?'编辑分站':'新增地区 / 城市分站'?></h3>
      <?php if(!$edit)nsStationInput('分站代码（英文小写，创建后固定）','code',$s['code'],'text',true);else echo '<p>分站代码：'.e($s['code']).'</p>';?>
      <?php nsStationInput('地区名称 / 总站名称','station_name',$s['name'],'text',true);?>
      <div class="field"><label for="ns-group">所属区域</label><select id="ns-group" name="region_group"><?php foreach(['全国','华北','东北','华东','华中','华南','西南','西北','港澳台','其他'] as $group):?><option <?=$group===$s['region_group']?'selected':''?>><?=e($group)?></option><?php endforeach;?></select></div>
      <div class="field"><label for="ns-intro">分站介绍</label><textarea id="ns-intro" name="station_intro"><?=e($s['intro'])?></textarea></div>
      <?php nsStationInput('分站标语','station_slogan',$s['slogan']);nsStationInput('分站公开联系方式','station_contact',$s['contact']);nsStationInput('排序（小数字优先）','sort_order',(string)$s['sort_order'],'number');?>
      <div class="field"><label for="ns-enabled">开放状态</label><select id="ns-enabled" name="enabled"><option value="1" <?=(int)$s['enabled']===1?'selected':''?>>开放</option><option value="0" <?=(int)$s['enabled']===0?'selected':''?>>停用</option></select></div><button class="btn">保存分站设置</button> <a href="<?=e(u('admin',['tab'=>'stations','station'=>'cn']))?>">新增分站</a>
    </form>
    <?php smOfficerForm($s);?>
    <form method="post" class="form"><?=csrf()?><input type="hidden" name="action" value="station_member"><h3>分配现有账号为分站编辑</h3><p class="muted">分站编辑仅管理本分站稿件，可保存草稿或提交总站审核；不能访问系统设置、分站授权或发布其他分站文章。</p>
      <div class="field"><label for="ns-user">注册账号</label><select id="ns-user" name="member_user_id" required><option value="">选择账号</option><?php foreach(q("SELECT id,username FROM users WHERE role<>'admin' ORDER BY id")->fetchAll() as $u):?><option value="<?=(int)$u['id']?>"><?=e($u['username'])?></option><?php endforeach;?></select></div>
      <div class="field"><label for="ns-member-station">负责分站</label><select id="ns-member-station" name="member_station_id"><option value="0">撤销分站编辑分工</option><?php foreach($stations as $row):if($row['code']==='cn')continue;?><option value="<?=(int)$row['id']?>"><?=e(nsLabel($row))?></option><?php endforeach;?></select></div><button class="btn">保存编辑分工</button>
    </form>
    <div class="table-scroll"><table><tr><th>账号</th><th>负责分站</th></tr><?php foreach(q('SELECT u.username,s.name FROM station_memberships m JOIN users u ON u.id=m.user_id JOIN site_stations s ON s.id=m.station_id ORDER BY s.sort_order,u.id')->fetchAll() as $m):?><tr><td><?=e($m['username'])?></td><td><?=e($m['name'])?>分站</td></tr><?php endforeach;?></table></div>
    <?php
}
