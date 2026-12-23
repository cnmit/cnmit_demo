<?php
declare(strict_types=1);

function wySubmit(): string { return u('submit',['topic'=>'wuyun']); }
function wyService(string $service): string {
    return u('home',['services'=>'apply','service'=>$service,'topic'=>'wuyun']).'#services';
}
function wyReturn(string $intent): ?string {
    return match ($intent) {
        'submit'=>wySubmit(),
        'impact','campaign'=>wyService($intent),
        default=>null,
    };
}
function wyRequest(string $key): bool {
    return ($_GET['topic']??'')==='wuyun' && in_array($key,['impact','campaign'],true);
}
function wyTeaser(): void { ?>
<a class="wy-entry" href="<?=e(u('wuyun'))?>">
    <img src="/assets/wuyun.webp" width="1536" height="1024" alt="丰收时节扇舞主题插画" loading="lazy">
    <span><small>大地流彩　/　乡村文体专题</small><strong>和美中国·舞韵大地</strong><span>从村里的第一支舞，到群众文体展演。读舞队故事，记录家乡的节拍。</span></span>
    <b>进入专题 →</b>
</a>
<?php }
function wyPage(): void {
    $station=nsCurrent();
    $feed=articles("AND (a.title LIKE ? OR EXISTS (SELECT 1 FROM content_meta w WHERE w.article_id=a.id AND w.tags LIKE ?))",['%舞韵大地%','%舞韵大地%']);
    ?>
    <main class="wrap section wy" id="wuyun">
      <section class="wy-lead">
        <div>
          <span class="wy-kicker">大地流彩　/　<?=e(nsLabel($station))?></span>
          <h2>和美中国·舞韵大地</h2>
          <strong>群众文体展演（广场舞）专题</strong>
          <p>一把扇子打开，第一拍落在哪里？从秧歌的脚步到丰收的手势，听领舞人和队友讲述一支舞怎样长出家乡的模样。</p>
          <div class="wy-actions"><a href="#wy-join">讲述舞队故事 ↓</a><a href="#wy-about">了解展演 ↓</a></div>
        </div>
        <figure><img width="1536" height="1024" src="/assets/wuyun.webp" alt="秋收时节，三位村民在晒谷场上挥扇起舞"><figcaption>AI 主题插画</figcaption></figure>
      </section>
      <section id="wy-about">
        <h3>从乡村文化行动到群众舞台</h3>
        <div class="wy-grid">
          <article>
            <small>行动背景　·　2024 年 3 月</small>
            <h4>“大地流彩”把舞台留给乡亲</h4>
            <p>农业农村部、中国文联联合开展“大地流彩——全国乡村文化振兴在行动”。工作方案鼓励农民自己参与文化创作，让农耕技艺、乡土习俗和村庄记忆在今天的生活里延续。</p>
            <a href="https://shsys.moa.gov.cn/zcjd/202403/t20240321_6451984.htm" target="_blank" rel="noopener noreferrer">农业农村部工作方案 · 农办社〔2024〕2号 ↗</a>
          </article>
          <article>
            <small>展演介绍　·　2026 年 2 月 26 日</small>
            <h4>一支广场舞怎样走向更大的舞台</h4>
            <p>据农视网介绍，中国农业电影电视中心主办“和美中国·舞韵大地”群众文体展演（广场舞）。活动设计了乡镇展演、市县海选、省级晋级和全国总展演四个层次，并计划通过直播、短视频和纪实短片呈现舞队风采。</p>
            <a href="https://www.ntv.cn/content/1/649/991649464.html" target="_blank" rel="noopener noreferrer">农视网展演介绍 ↗</a>
          </article>
        </div>
        <article class="wy-report">
          <small>地方回望　/　河北　·　2025 年 3 月 2 日</small>
          <h4>舞步之外，还能听见家乡的鼓点</h4>
          <p>在河北省老干部活动中心举行的河北站启动仪式上，汇年华艺术团带来舞蹈《花开中国》，赤鲟建陵战鼓队演奏常山战鼓。把这两段表演放在一起看，有一个值得追问的细节：台下的乡亲，是从哪一声鼓、哪一个动作认出家乡的？</p>
          <a href="https://www.hbxyjjw.com/xxdt/3217.html" target="_blank" rel="noopener noreferrer">河北省县域经济网 · 查看现场图文 ↗</a>
        </article>
      </section>
      <?php if($feed): ?><section><h3><?=e(nsLabel($station))?> · 舞队故事</h3><?php cards($feed);?></section><?php endif;?>
      <section id="wy-join">
        <h3>把你们的舞队写进家乡故事</h3>
        <p>欢迎舞队成员、文化站工作人员和影像创作者向<?=e(nsLabel($station))?>投稿。可以从一次排练、一段乡音或一个人物开始。</p>
        <details open><summary>舞队口述　／　第一位队员是谁？</summary><p>写下村镇、队名、组队年份和第一次排练的地点。请一位老队员和一位新队员各讲一个难忘的瞬间，注明采访时间和可公开的姓名。</p></details>
        <details><summary>作品札记　／　哪一步最像家乡？</summary><p>从一段农事动作、一个节庆习俗或一支地方曲调出发，写清节目名称、编创人员、动作来源，以及排练中做过的改动。</p></details>
        <details><summary>影像记录　／　镜头从哪里开始？</summary><p>先用全景交代村庄和场地，再跟拍一组脚步，最后录下队员原声。附上可访问的图片或视频链接，注明拍摄者、音乐来源和肖像使用授权。联系方式只填在专用栏。</p></details>
        <div class="wy-actions"><a href="<?=e(wySubmit())?>">投递图文或视频 →</a><a href="<?=e(u('account'))?>">查看我的投稿</a></div>
        <p class="wy-note">本站征集报道素材，投稿由编辑核实后择优刊发。投稿和服务申请均不代办展演报名，也不产生参演资格。场次、报名时间和选拔规则请以主办方或属地正式通知为准。</p>
      </section>
      <section>
        <h3>分站交流与传播服务</h3>
        <div class="wy-grid">
          <article><h4>公益传播</h4><p>村镇舞队、志愿者和公益组织可申请人物采访、活动记录或作品展示支持。请说明服务对象、现有素材和希望解决的问题，免费登记后由分站评估。</p><a href="<?=e(wyService('impact'))?>">申请公益传播 →</a></article>
          <article><h4>产业服务</h4><p>文化机构和活动团队可洽谈排练纪实、演出拍摄、短片剪辑和素材整理。请注明地点、日期和交付需求，费用、授权与验收另行约定。</p><a href="<?=e(wyService('campaign'))?>">咨询影像制作 →</a></article>
        </div>
        <div class="wy-actions"><a href="<?=e(u('category',['id'=>ruralId()]))?>">返回乡村振兴</a><a href="<?=e(u('home',['services'=>'mine']))?>#services">查看服务进度</a></div>
      </section>
    </main>
<?php }
