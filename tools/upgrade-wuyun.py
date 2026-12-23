"""Deploy a station-aware editorial feature, without changing the database."""
from pathlib import Path
import os, shutil, stat, subprocess, sys, tempfile, re, time
source=Path(__file__).resolve().parents[1]

def edit(name,body):
    def change(old,new):
        nonlocal body
        if body.count(new)==1:return
        if body.count(old)!=1: raise ValueError('Unexpected template '+name+' '+old[:40])
        body=body.replace(old,new,1)
    if name=='public/index.php':
        change("if($page==='detail'&&nsPublicArticle($id))$seo=metadata($id);", """if($page==='detail'&&nsPublicArticle($id))$seo=metadata($id);
if($page==='wuyun')$seo=['seo_title'=>'大地流彩 · 和美中国·舞韵大地 | '.nsLabel(nsCurrent()).' | '.$site,'seo_description'=>'乡村广场舞展演介绍、舞队故事、地方报道与公益传播服务。'];
""")
        change('<link rel="stylesheet" href="/assets/rural.css', '<link rel="stylesheet" href="/assets/wuyun.css?v=1"><link rel="stylesheet" href="/assets/rural.css')
        change("<?php if($page==='home'):?>", "<?php if($page==='wuyun'): wyPage(); elseif($page==='home'):?>")
        change("ruralTeaser();?>","ruralTeaser();?><?php wyTeaser();?>")
        change("if($c)policyWindow", """if(($c && in_array((int)$c['id'],[2,3],true)) || (!$c && preg_match('/大地流彩|舞韵大地|和美中国/u',$kw)))wyTeaser(); if($c)policyWindow""")
        change("if($dest=ruralReturn", """if($dest=wyReturn($_GET['wuyun']??'')){header('Location: '.$dest);exit;}if($dest=ruralReturn""")
        change("<?php if(!$user):?><p>投稿须登录。", """<?php if($page==='submit' && ($_GET['topic']??'')==='wuyun'):?><p>舞韵大地专题投稿 · 请注明舞队、所在地及素材授权。本站投稿不代办展演报名。</p><?php endif;?>
<?php if(!$user && ($_GET['topic']??'')==='wuyun'):?><p>投稿须登录。<a href="<?=e(u('login',['wuyun'=>'submit']))?>">登录后继续投稿</a></p><?php elseif(!$user):?><p>投稿须登录。""")
        change("if($page==='submit' && ($_GET['topic']??'')==='rural' && ruralId())", """if($page==='submit' && ($_GET['topic']??'')==='wuyun'){$a['category_id']=ruralId()?:2;$a['topic_tags']='舞韵大地,乡村振兴';}if($page==='submit' && ($_GET['topic']??'')==='rural' && ruralId())""")
        change("$m['tags']??'','text',false", "$m['tags']??$a['topic_tags']??'','text',false")
    elif name=='app/routes.php':
        change("['search','submit','login'", "['wuyun','search','submit','login'")
    elif name=='app/national.php':
        change("['home','category','search']", "['home','category','search','wuyun']")
    elif name=='app/rural.php':
        change('declare(strict_types=1);', "declare(strict_types=1);\nrequire_once __DIR__.'/wuyun.php';")
        change('<?php if ($stories): ?>','<?php wyTeaser(); if ($stories): ?>')
    elif name=='app/media-services.php':
        change("<?php if(!me()):?><p>请先", """<?php $dance=function_exists('wyRequest') && wyRequest($key);
      if($dance):?><p><strong>舞韵大地专题 · <?=e(nsLabel(nsCurrent()))?></strong>　请注明舞队和活动地点。服务登记不代办展演报名。</p><?php endif;?>
      <?php if(!me() && $dance):?><p>请先<a href="<?=e(u('login',['wuyun'=>$key]))?>">登录后继续办理</a>。</p><?php elseif(!me()):?><p>请先""")
        change('name="request_title" maxlength="150"', '''name="request_title" maxlength="150" placeholder="<?=$dance?'填写舞队名称和具体需求':'填写需求标题'?>"''')
        change("q('INSERT INTO media_service_requests(", """if(function_exists('wyRequest') && wyRequest($key))$detail="【舞韵大地专题】\\n".$detail;
    q('INSERT INTO media_service_requests(""")
        change("||strlen($detail)>5000", "||strlen($detail)+(function_exists('wyRequest') && wyRequest($key)?strlen(\"【舞韵大地专题】\\n\"):0)>5000")
    else:raise ValueError(name)
    return body

targets=['app/routes.php','app/national.php','app/rural.php','app/media-services.php','public/index.php']
def check_live():
    base='https://cn.315credit.org'
    def fetch(path):
        return subprocess.check_output(['curl','--max-time','12','-fsS','--resolve','cn.315credit.org:443:127.0.0.1',base+path])
    def check(path,*expected):
        html=fetch(path).decode()
        if not all(x in html for x in expected):raise RuntimeError('Missing page marker on '+path)
        return html
    check('/assets/wuyun.css','.wy-lead')
    if fetch('/assets/wuyun.webp')!=(source/'public/assets/wuyun.webp').read_bytes():raise RuntimeError('Art mismatch')
    check('/','fn-teaser','/cn/wuyun/','京ICP备17005500号-1')
    for k in [2,3,7]:check('/cn/categories/%d/'%k,'/cn/wuyun/')
    page=check('/cn/wuyun/','农办社','ntv.cn','www.hbxyjjw.com','/assets/wuyun.webp')
    paths=set(re.findall(r'href="(/[a-z-]+/wuyun/)"',page))
    if not {'/cn/wuyun/','/beijing/wuyun/'}.issubset(paths):raise RuntimeError('Station switching')
    for path in sorted(paths):
        prefix=path[:-len('wuyun/')]
        check(path,'舞韵大地',prefix+'submit/filter/topic/wuyun/',*[prefix+'services/apply/filter/service/'+k+'/topic/wuyun/' for k in ['impact','campaign']])
    for s in ('cn','beijing'):
        for key in ('campaign','impact','submit'):
            path='/'+s+('/submit/filter/topic/wuyun/' if key=='submit' else '/services/apply/filter/service/'+key+'/topic/wuyun/')
            check(path,'/'+s+'/login/filter/wuyun/'+key+'/')
        check('/'+s+'/submit/filter/topic/rural/','/'+s+'/login/filter/rural/submit/')
    print('WUYUN OK: image, home, 3 categories, sign-in links, station pages:',len(paths))
 
def main():
    root=Path(sys.argv[1]).resolve()
    if root != Path('/www/wwwroot/cn.315credit.org') or source==root:raise SystemExit('Use a separate source directory and the cn site only')
    php='/www/server/php/84/bin/php'
    changes={k:(source/k).read_bytes() for k in ['app/wuyun.php','public/assets/wuyun.webp','public/assets/wuyun.css']}
    for name in targets:changes[name]=edit(name,(root/name).read_text()).encode()
    backup=Path(tempfile.mkdtemp(prefix='wuyun-',dir=str(root/'data/upgrade-backups')))
    print('Backup',backup.name,flush=True)
    staged={};applied=[];old={}
    try:
        for name,data in changes.items():
            dest=root/name
            if dest.is_symlink():raise ValueError(name)
            if not dest.parent.exists():dest.parent.mkdir(mode=0o755)
            meta=(dest if dest.exists() else dest.parent).stat()
            old[dest]=None
            if dest.exists():
                old[dest]=backup/name
                old[dest].parent.mkdir(parents=True,exist_ok=True)
                shutil.copy2(dest,old[dest]);os.chown(old[dest],meta.st_uid,meta.st_gid)
            fd,tmp=tempfile.mkstemp(dir=str(dest.parent),prefix='.wuyun-',suffix=dest.suffix)
            staged[dest]=Path(tmp)
            with os.fdopen(fd,'wb') as f:f.write(data)
            if name.endswith('.php'):subprocess.run([php,'-l',tmp],check=True,stdout=subprocess.PIPE)
            os.chown(tmp,meta.st_uid,meta.st_gid)
            os.chmod(tmp,stat.S_IMODE(meta.st_mode) if dest.exists() else 0o644)
        for dest,tmp in staged.items():
            os.replace(tmp,dest);applied.append(dest)
        for retry in range(4):
            try:check_live();break
            except (RuntimeError,subprocess.CalledProcessError):
                if retry==3:raise
                time.sleep(2)
    except BaseException:
        for dest in reversed(applied):
            if old[dest]:os.replace(old[dest],dest)
            else:dest.unlink()
        print('Restored original templates.')
        raise
    finally:
        for tmp in staged.values():
            if tmp.exists():tmp.unlink()

if __name__=='__main__':main()
