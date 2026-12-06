<?php
declare(strict_types=1);
function policyRecords(): array {
    static $records;
    return $records??=json_decode(file_get_contents(__DIR__.'/../data/policies/national.json'),true,512,JSON_THROW_ON_ERROR);
}
function policyFind(string $key): ?array {foreach(policyRecords() as $p)if($p['key']===$key)return $p;return null;}
function policyWindow(int $category=0): void {
    $records=array_filter(policyRecords(),fn($p)=>!$category||in_array($category,$p['categories'],true));
    ?>
    <section class="policy-window" aria-label="政策与公益产业服务" style="margin:2rem 0">
    <style>.policy-window *{box-sizing:border-box}.policy-grid{display:grid;gap:18px}.policy-grid{grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr))}.policy-card{min-width:0;overflow-wrap:anywhere}.policy-card h4{font-size:1.12rem;margin:12px 0}.policy-card summary{cursor:pointer;font-weight:600;padding:12px 0;color:#8d2330}.policy-meta{font-size:.85rem;color:#746b60}.policy-actions{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:18px}.policy-card dt{font-weight:600;margin-top:12px}.policy-card dd{margin:5px 0 12px;line-height:1.8}.policy-card li{margin:6px 0}.policy-intro{max-width:900px;line-height:1.9}</style>
    <div class="section-title"><h3>政策与公益产业服务</h3><a href="<?=e(u('home',['services'=>'policy']))?>#services">查看全部政策方向 →</a></div>
    <p class="policy-intro">从国家政策方向找到适合自己的参与方式。面向社区、学校、公益组织、传承人、企业及园区，提供公益项目梳理、内容传播与产业协作需求登记。当前地区：<?=e(nsLabel(nsCurrent()))?>。</p>
    <p class="policy-meta">首批精选 8 项依据 · 来源核对：2026-12-07 · 政策方向参考，不代表正在开放申报。地方配套、申报时间和资格由主管部门确认。</p>
    <div class="policy-grid">
    <?php foreach($records as $p):?>
      <article class="card policy-card" data-policy="<?=e($p['key'])?>">
      <span class="badge"><?=e($p['sector'])?></span><h4><?=e($p['name'])?></h4>
      <p class="policy-meta"><?=e($p['issuer'])?> · <?=e($p['date'])?> · <?=e($p['number'])?></p>
      <p><strong>政策着力点：</strong><?=e($p['summary'])?></p>
      <p><strong>适用对象：</strong><?=e($p['audience'])?></p>
      <p><strong>可参与方向：</strong><?=e($p['opportunity'])?></p>
      <details><summary>了解服务、材料与办理路径</summary><dl>
      <dt>公益服务建议</dt><dd><?=e($p['public'])?></dd>
      <dt>产业协作建议</dt><dd><?=e($p['industry'])?></dd>
      <dt>评估后可约定的交付</dt><dd><?=e($p['delivery'])?></dd>
      <dt>建议准备</dt><dd><?=e($p['materials'])?></dd>
      <dt>官方办理路径</dt><dd><?=e($p['channel'])?></dd>
      <dt>适用条件与边界</dt><dd><?=e($p['boundary'])?></dd>
      </dl></details>
      <div class="policy-actions"><a class="btn" href="<?=e(u('home',['services'=>'apply','service'=>'policy','policy'=>$p['key']]))?>#services">咨询此政策方向</a><a href="<?=e($p['url'])?>" target="_blank" rel="noopener noreferrer">官方原文 ↗</a></div>
      </article>
    <?php endforeach;?></div>
    <article class="card" style="margin-top:18px"><h4>基金会公益资源与产业服务如何衔接</h4><p>先登记地区、主体和项目需求 → 分站核对资料 → 总站按基金会章程、项目规则与实际资源评估 → 确定公益支持或产业委托范围 → 另行确认交付与验收。国家政策是项目设计依据，不是基金会的行政授权或资金承诺。</p><p>基础政策咨询与公益需求登记不收申请费；尚未核实或落实的资金、合作和服务不作承诺。涉及基金会立项、捐赠或公开募捐，须由基金会依法另行办理；本窗口不直接收款。产业委托须核实承接主体与资质，另行签约、明示费用及验收标准，不能以捐赠换取审批、补贴或采购中标。</p></article>
    </section>
    <?php
}
function policyApplyFields(): void {
    $key=is_string($_GET['policy']??null)?$_GET['policy']:'';
    ?>
    <div class="field"><label>政策方向<select name="policy_key" required><?php foreach(policyRecords() as $p):?><option value="<?=e($p['key'])?>" <?=$key===$p['key']?'selected':''?>><?=e($p['name'])?></option><?php endforeach;?></select></label></div>
    <div class="field"><label>希望获得的服务<select name="policy_mode" required><option value="public" <?=($_GET['service']??'')!=='policybiz'?'selected':''?>>公益需求评估与政策信息指引（免费登记）</option><option value="industry" <?=($_GET['service']??'')==='policybiz'?'selected':''?>>产业协作需求评估（如承接，另行签约）</option></select></label></div>
    <p>需求说明请写：单位或团队类型、所在地区、所属行业、服务对象、现有条件、预期成果和计划时间。无需填写证件号码；不接收内部文件。</p>
    <?php
}
