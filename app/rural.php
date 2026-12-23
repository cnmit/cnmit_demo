<?php
declare(strict_types=1);
require_once __DIR__.'/wuyun.php';

// Keep the binding stable across renames and sites with custom category IDs.
function ruralId(): int {
    static $id;
    return $id ??= (int)setting('rural_category_id', '0');
}
function ruralCategory(): ?array {
    foreach ($GLOBALS['cats'] as $category) {
        if ((int)$category['id'] === ruralId()) return $category;
    }
    return null;
}
function ruralService(string $mode): string {
    return u('home',['services'=>'apply','service'=>$mode,'policy'=>'rural']).'#services';
}
function ruralSubmit(): string { return u('submit',['topic'=>'rural']); }
function ruralReturn(string $intent): ?string {
    return match($intent) {
        'submit'=>ruralSubmit(),
        'policy','policybiz'=>ruralService($intent),
        default=>null,
    };
}
function ruralLogin(string $intent): string {
    return u('login',ruralReturn($intent) ? ['rural'=>$intent] : []);
}
function ruralTeaser(): void {
    $c=ruralCategory();
    if (!$c) return;
    ?>
    <a class="fieldnotes fn-teaser" href="<?=e(u('category',['id'=>$c['id']]))?>">
        <strong><?=e($c['name'])?></strong><span>走进村庄，听种植户、返乡青年和手艺人讲述家乡的变化。</span>
        <b>读故事 · 找服务 →</b>
    </a>
    <?php
}
function ruralStories(int $station): array {
    // Cross-list relevant public work without moving or duplicating any article.
    return q("SELECT a.*, c.name category FROM articles a JOIN categories c ON c.id=a.category_id
        WHERE a.status='published'".nsPublicWhere('a',$station)."
        AND (a.category_id=? OR a.title LIKE ? OR EXISTS (
            SELECT 1 FROM content_meta rm WHERE rm.article_id=a.id AND rm.tags LIKE ?
        )) ORDER BY a.id DESC LIMIT 100",[ruralId(),'%乡村振兴%','%乡村振兴%'])->fetchAll();
}
function ruralWindow(): void {
    $p=policyFind('rural');
    ?>
    <section id="rural-service" class="fieldnotes fn-services" aria-label="乡村振兴服务窗口">
        <header><h3>乡村振兴服务窗口</h3><span><?=e(nsLabel(nsCurrent()))?> · <a href="<?=e(u('home',['services'=>'mine']))?>#services">查询申请进度 →</a></span></header>
        <div class="fn-pair">
            <article><h4>公益服务</h4>
                <p>村集体、学校、社会组织和志愿团队可以提出阅读陪伴、乡村体育、老手艺记录等需求。请写清服务对象、村里已有的条件和目前缺少的支持。</p>
                <p>免费登记。经评估，可协商梳理需求清单、采写人物故事或记录公益项目成果。</p>
                <a href="<?=e(ruralService('policy'))?>">登记公益需求 →</a>
            </article>
            <article><h4>产业服务</h4>
                <p>合作社、家庭农场、乡村文旅团队和企业可以提出产地探访、农产品品牌故事、文旅路线或短片制作需求。请注明产季、受众和计划交付时间。</p>
                <p>先评估需求。承接前另行约定制作费用、作品数量、使用权和验收标准。</p>
                <a href="<?=e(ruralService('policybiz'))?>">洽谈产业合作 →</a>
            </article>
        </div>
        <h4>政策原文与参与方向</h4>
        <p><a target="_blank" rel="noopener noreferrer" href="<?=e($p['url'])?>">《<?=e($p['name'])?>》 ↗</a>　<?=e($p['issuer'])?></p>
        <p>可以从本地特色产业、村民参与、乡土文化传承和公共服务入手，说明项目如何惠及村民，怎样持续运营。</p>
        <p><a target="_blank" rel="noopener noreferrer" href="https://www.sport.gov.cn/qts/n4986/c25730051/content.html">《关于推进体育助力乡村振兴工作的指导意见》 ↗</a>　体育总局等十二部门</p>
        <p>村级球赛、农趣运动会和健身志愿服务，可从场地开放、参与人群、指导人员和活动组织四方面梳理需求。</p>
        <small>本站受理咨询与协作需求，不收取申报费，不承诺立项、拨款或采购。具体申报条件和时间请查阅当地主管部门公告。基金会项目须另行履行立项程序。</small>
    </section>
    <?php
}
function ruralPage(array $category): void {
    $station=nsCurrent();
    $stories=ruralStories((int)$station['id']);
    $national=(!$stories && $station['code']!=='cn');
    if ($national) $stories=array_slice(ruralStories(nsMainId()),0,2);
    ?>
    <main class="wrap section fieldnotes" id="rural">
        <section class="fn-hero">
            <div><span><?=e(nsLabel($station))?>　/　田野手记</span>
                <h2><?=e($category['name'])?></h2>
                <p><?=e($category['description'])?></p>
                <div class="fn-cta"><a href="<?=e(ruralSubmit())?>">我要投稿</a><a href="#rural-service">公益与产业服务 ↓</a></div>
            </div>
            <aside><strong>本期征集</strong><h3>一件土特产，怎样走出村子？</h3>
                <p>从收获当天写起。跟着一筐果子走过分拣、包装和运输，问问农户，哪一步最费心？哪一处改变让大家真正受益？</p>
            </aside>
        </section>
        <?php wyTeaser(); if ($stories): ?>
        <header><h3><?=$national?'全国选读':'乡村故事'?></h3>
            <?php if ($national): ?><a href="<?=e(u('category',['station'=>'cn','id'=>$category['id']]))?>">全国总站 →</a><?php endif;?>
        </header>
        <div class="fn-pair">
            <?php foreach($stories as $a): ?>
            <article class="fn-story">
                <a href="<?=e(u('detail',['id'=>$a['id']]))?>">
                    <?php if ($a['cover']): ?><img src="<?=e($a['cover'])?>" alt="" loading="lazy"><?php endif;?>
                    <h4><?=e($a['title'])?></h4>
                </a>
                <p><?=e($a['summary'])?></p>
                <small><?=nsArticleBadge((int)$a['id'])?> · <?=e(substr($a['created_at'],0,10))?></small>
            </article>
            <?php endforeach;?>
        </div>
        <?php endif;?>
        <header><h3>从哪里开始写</h3><a href="<?=e(ruralSubmit())?>">投递家乡故事 →</a></header>
        <section class="fn-guide" aria-label="乡村选题征集">
        <?php foreach([
            '产业兴村 · 一笔看得懂的账'=>'从一张订单追到田间，记录品种选择、加工、物流和分配。涉及价格或收益，请注明时间、数量、成本和数据来源。',
            '乡土人才 · 回村后的第一年'=>'请一位返乡青年和一位本地搭档分别讲述同一件事。留下来的关键是工作、家庭还是伙伴？也写下仍然没有解决的困难。',
            '文化传承 · 谁还在跟师傅学'=>'跟拍一堂村里的手艺课，记录师徒如何选料、纠错、完成作品。写清当地叫法、传习方式和影像授权范围。',
            '生态宜居 · 一条河的四季'=>'从村民常走的一段河岸出发，用同一地点不同时期的照片呈现变化。区分个人感受与实测数据，注明观察时间和地点。',
            '乡村治理 · 一块球场大家用'=>'采访村民、志愿者和管理人员，记录场地如何排期、费用如何分摊、意见怎样落实。也欢迎农家书屋和公益课堂的故事。'
        ] as $title=>$hint):?>
            <details><summary><?=e($title)?></summary><p><?=e($hint)?></p></details>
        <?php endforeach;?>
        <p>投稿请附村镇、时间、人物、事实来源及图片授权说明。联系方式请填在专用栏，正文请勿附个人证件或未获授权的隐私信息。稿件由编辑核实后择优刊发。</p>
        </section>
        <?php ruralWindow();?>
    </main>
    <?php
}
