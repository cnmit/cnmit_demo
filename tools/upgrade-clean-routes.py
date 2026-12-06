"""Install clean URLs while preserving live templates, credentials and ownership."""
from pathlib import Path
import os, shutil, stat, subprocess, sys, tempfile, time

source=Path(__file__).resolve().parents[1]
root=Path(sys.argv[1]).resolve()
php=sys.argv[2] if len(sys.argv)>2 else '/www/server/php/84/bin/php'
rewrite=Path('/www/server/panel/vhost/rewrite/cn.315credit.org.conf')
nginx='/www/server/nginx/sbin/nginx'
main=Path('/www/server/panel/vhost/nginx/cn.315credit.org.conf').read_text()
old_rule=rewrite.read_text()
if 'STORY_CLEAN_ROUTES' not in old_rule and ('location /' in old_rule or 'location /' in main):
    raise SystemExit('Existing root location needs manual review; no changes made.')
rule=old_rule if 'STORY_CLEAN_ROUTES' in old_rule else old_rule+'\n# STORY_CLEAN_ROUTES\nlocation / {\n    try_files $uri $uri/ /index.php?$query_string;\n}\n'
bootstrap=(root/'app/bootstrap.php').read_text()
old="return 'index.php?'.http_build_query(['page'=>$page]+$args);"
new="return function_exists('storyPath')?storyPath($page,$args):'index.php?'.http_build_query(['page'=>$page]+$args);"
if new not in bootstrap:
    if bootstrap.count(old)!=1:raise SystemExit('URL helper marker mismatch; no changes made.')
    bootstrap=bootstrap.replace(old,new)
load="require_once __DIR__.'/routes.php';"
if load not in bootstrap:bootstrap=bootstrap.replace("date_default_timezone_set",load+"\ndate_default_timezone_set",1)
index=(root/'public/index.php').read_text()
hook="require_once dirname(__DIR__).'/app/routes.php';\nstoryRouteInit();"
if hook not in index:
    if not index.startswith('<?php\n'):raise SystemExit('Entry marker mismatch; no changes made.')
    index=index.replace('<?php\n','<?php\n'+hook+'\n',1)
subprocess.run([php,str(source/'tests/routes.php')],check=True)
backup=Path(tempfile.mkdtemp(prefix='clean-routes-',dir=str(root/'data/upgrade-backups')))
os.chmod(backup,0o700)
changes={root/'app/routes.php':(source/'app/routes.php').read_bytes(),root/'app/bootstrap.php':bootstrap.encode(),root/'public/index.php':index.encode(),rewrite:rule.encode()}
staged=[]; saved={}; applied=[]
try:
    for i,(dest,body) in enumerate(changes.items()):
        meta=(dest if dest.exists() else dest.parent).stat()
        saved[dest]=None
        if dest.exists():
            copy=backup/str(i);shutil.copy2(dest,copy);os.chown(copy,meta.st_uid,meta.st_gid);saved[dest]=copy
        fd,name=tempfile.mkstemp(prefix='.clean-route-',dir=str(dest.parent))
        with os.fdopen(fd,'wb') as f:f.write(body)
        staged.append((Path(name),dest))
        if dest.suffix=='.php':subprocess.run([php,'-l',name],check=True)
        os.chown(name,meta.st_uid,meta.st_gid)
        os.chmod(name,stat.S_IMODE(meta.st_mode) if dest.exists() else 0o644)
    for tmp,dest in staged:os.replace(tmp,dest);applied.append(dest)
    subprocess.run([nginx,'-t'],check=True)
    subprocess.run([nginx,'-s','reload'],check=True)
    checks=[('/', '讲好中国故事网'),('/cn/articles/29/','从传统技艺'),('/beijing/services/organization/','分站站长报名')]
    for path,marker in checks:
        # Nginx reload is asynchronous; allow old workers to drain before checks.
        for attempt in range(5):
            result=subprocess.run(['curl','-fsS','--max-time','15','--resolve','cn.315credit.org:443:127.0.0.1','https://cn.315credit.org'+path],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
            if result.returncode==0:break
            if attempt==4:raise RuntimeError('HTTP verification failed: '+path+' '+result.stderr.decode())
            time.sleep(1)
        response=result.stdout.decode()
        if marker not in response:raise RuntimeError('Page verification failed: '+path)
        if 'href="assets/' in response:raise RuntimeError('Relative asset remained: '+path)
except BaseException:
    for dest in reversed(applied):
        if saved[dest] is None:dest.unlink()
        else:os.replace(saved[dest],dest)
    if applied:
        subprocess.run([nginx,'-t'],check=False)
        subprocess.run([nginx,'-s','reload'],check=False)
    raise
finally:
    for tmp,_ in staged:
        if tmp.exists():tmp.unlink()
print('CLEAN_ROUTES_INSTALLED: tests, PHP syntax, Nginx and three live pages passed.')
