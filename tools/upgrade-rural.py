"""Incremental upgrade. Preserve site-specific home, artwork, accounts and footer."""
from pathlib import Path
import os, shutil, stat, subprocess, sys, tempfile, json, re, time

source=Path(__file__).resolve().parents[1]
def patch(body, before, after):
    if body.count(after)==1: return body
    if body.count(before)!=1: raise ValueError('Missing or ambiguous template marker: '+before[:58])
    return body.replace(before,after,1)

def index_page(body):
    body=body.replace('href="/assets/rural.css?v=1"', 'href="/assets/rural.css?v=2"')
    for before,after in [
        ("$cats=categories();","require_once dirname(__DIR__).'/app/rural.php';\n$cats=categories();"),
        ('</head>', '<link rel="stylesheet" href="/assets/rural.css?v=2"></head>'),
        ('<h3>专题栏目</h3></div>', '<h3>专题栏目</h3></div><?php ruralTeaser();?>'),
        ("<?php elseif($page==='category'||$page==='search'):",
         "<?php elseif($page==='category' && $id>0 && $id===ruralId() && ruralCategory()): ruralPage(ruralCategory());?>\n<?php elseif($page==='category'||$page==='search'):"),
        ("policyWindow((int)$a['category_id']);","if((int)$a['category_id']===ruralId())ruralWindow();else policyWindow((int)$a['category_id']);"),
        ('articleFields($a);',"if($page==='submit' && ($_GET['topic']??'')==='rural' && ruralId())$a['category_id']=ruralId();articleFields($a);"),
        ("投稿须登录。<a href=\"<?=u('login')?>", "投稿须登录。<a href=\"<?=e(($_GET['topic']??'')==='rural'?ruralLogin('submit'):u('login'))?>"),
        ("go(nsIsEditor()?'admin':'account');\n }elseif($action==='register')",
         "if($dest=ruralReturn($_GET['rural']??'')){header('Location: '.$dest);exit;}go(nsIsEditor()?'admin':'account');\n }elseif($action==='register')"),
        ("$seo=[];","$seo=[];if($page==='category' && $id>0 && $id===ruralId() && ($rc=ruralCategory()))$seo=['seo_title'=>$rc['name'].' · '.nsLabel(nsCurrent()).' | '.$site,'seo_description'=>$rc['description']];"),
    ]: body=patch(body,before,after)
    return body

def service_page(body):
    return patch(body,"请先<a href=\"<?=e(u('login'))?>\">登录</a>，再进入服务中心",
        "请先<a href=\"<?=e(($_GET['policy']??'')==='rural' && function_exists('ruralLogin')?ruralLogin($key):u('login'))?>\">登录</a>，再进入服务中心")

def check_live(i):
    base='https://cn.315credit.org'
    def check(path,*expected):
        html=subprocess.check_output(['curl','--max-time','12','-fsS','--resolve','cn.315credit.org:443:127.0.0.1',base+path]).decode()
        if not all(x in html for x in expected):raise RuntimeError('Missing page marker on '+path)
        return html
    check('/assets/rural.css','.fn-hero')
    check('/','fn-teaser','/cn/categories/%d/'%i,'京ICP备17005500号-1')
    for s in ('cn','beijing'):
        page=check('/%s/categories/%d/'%(s,i),'乡村振兴服务窗口','本期征集','/'+s+'/submit/filter/topic/rural/', 'www.sport.gov.cn','www.forestry.gov.cn')
        for mode in ('policy','policybiz'):
            path='/'+s+'/services/apply/filter/service/'+mode+'/policy/rural/'
            if path not in page:raise RuntimeError('Missing CTA')
            check(path,'/'+s+'/login/filter/rural/'+mode+'/')
        check('/'+s+'/submit/filter/topic/rural/','/'+s+'/login/filter/rural/submit/')
    for k in range(1,7):check('/cn/categories/%d/'%k,'政策与公益产业服务')
    print('HOME, CSS, ORIGINAL SIX, NATIONAL + BEIJING, SUBMIT, PUBLIC + INDUSTRY OK')

def main():
    root=Path(sys.argv[1]).resolve()
    if root != Path('/www/wwwroot/cn.315credit.org') or source==root:raise SystemExit('Use a separate source directory and the cn site only')
    php='/www/server/php/84/bin/php'
    changes={k:(source/k).read_bytes() for k in ['app/rural.php','public/assets/rural.css','tools/rural-category.php']}
    for k,fn in [('app/media-services.php',service_page),('public/index.php',index_page)]:
        changes[k]=fn((root/k).read_text()).encode()
    backup=Path(tempfile.mkdtemp(prefix='rural-',dir=str(root/'data/upgrade-backups')))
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
            fd,tmp=tempfile.mkstemp(dir=str(dest.parent),prefix='.rural-',suffix=dest.suffix)
            staged[dest]=Path(tmp)
            with os.fdopen(fd,'wb') as f:f.write(data)
            if name.endswith('.php'):subprocess.run([php,'-l',tmp],check=True,stdout=subprocess.PIPE)
            os.chown(tmp,meta.st_uid,meta.st_gid)
            os.chmod(tmp,stat.S_IMODE(meta.st_mode) if dest.exists() else 0o644)
        for dest,tmp in staged.items():
            os.replace(tmp,dest);applied.append(dest)
        def migrate():
            return json.loads(subprocess.check_output([php,str(root/'tools/rural-category.php')],cwd=root))
        result=migrate()
        print('CATEGORY',result,flush=True)
        if migrate()['id']!=result['id']:raise RuntimeError('Category not stable')
        for retry in range(4):
            try:check_live(result['id']);break
            except (RuntimeError,subprocess.CalledProcessError):
                if retry==3:raise
                time.sleep(2)
    except BaseException:
        for dest in reversed(applied):
            if old[dest]:os.replace(old[dest],dest)
            else:dest.unlink()
        print('Restored templates. Any created category and submissions retained for retry.')
        raise
    finally:
        for tmp in staged.values():
            if tmp.exists():tmp.unlink()

if __name__=='__main__':main()
