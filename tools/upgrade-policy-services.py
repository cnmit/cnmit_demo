"""Add sourced policy windows and intake without replacing live templates."""
from pathlib import Path
import os, shutil, stat, subprocess, sys, tempfile
source=Path(__file__).resolve().parents[1]
root=Path(sys.argv[1]).resolve()
php=sys.argv[2] if len(sys.argv)>2 else '/www/server/php/84/bin/php'
subprocess.run([php,str(source/'tests/policy-services.php')],check=True)
index=(root/'public/index.php').read_text()
patches=[('<?php cards($c?articles',"<?php if($c)policyWindow((int)$c['id']); cards($c?articles"),('</article></main><?php }?>',"</article><?php policyWindow((int)$a['category_id']);?></main><?php }?>")]
for old,new in patches:
    if new in index:continue
    if index.count(old)!=1:raise SystemExit('Template marker mismatch; no changes made.')
    index=index.replace(old,new,1)
paths=['app/policy-services.php','app/media-services.php','data/policies/national.json']
changes={root/p:(source/p).read_bytes() for p in paths}
changes[root/'public/index.php']=index.encode()
backup=Path(tempfile.mkdtemp(prefix='policy-services-',dir=str(root/'data/upgrade-backups')))
os.chmod(backup,0o700)
staged=[];saved={};applied=[]
try:
    for i,(dest,body) in enumerate(changes.items()):
        if not dest.parent.exists():
            dest.parent.mkdir();meta=dest.parent.parent.stat();os.chown(dest.parent,meta.st_uid,meta.st_gid)
        meta=(dest if dest.exists() else dest.parent).stat();saved[dest]=None
        if dest.exists():
            saved[dest]=backup/str(i);shutil.copy2(dest,saved[dest]);os.chown(saved[dest],meta.st_uid,meta.st_gid)
        fd,tmp=tempfile.mkstemp(prefix='.policy-services-',dir=str(dest.parent))
        with os.fdopen(fd,'wb') as f:f.write(body)
        staged.append((Path(tmp),dest))
        if dest.suffix=='.php':subprocess.run([php,'-l',tmp],check=True)
        os.chown(tmp,meta.st_uid,meta.st_gid);os.chmod(tmp,stat.S_IMODE(meta.st_mode) if dest.exists() else 0o644)
    for tmp,dest in staged:os.replace(tmp,dest);applied.append(dest)
    for path in ['/cn/categories/'+str(i)+'/' for i in range(1,7)]+['/beijing/services/policy/','/cn/articles/29/']:
        html=subprocess.check_output(['curl','-fsS','--max-time','15','--resolve','cn.315credit.org:443:127.0.0.1','https://cn.315credit.org'+path]).decode()
        if '政策与公益产业服务' not in html or '咨询此政策方向' not in html:raise RuntimeError('Window missing: '+path)
except BaseException:
    for dest in reversed(applied):
        if saved[dest] is None:dest.unlink()
        else:os.replace(saved[dest],dest)
    raise
finally:
    for tmp,_ in staged:
        if tmp.exists():tmp.unlink()
print('POLICY_SERVICES_INSTALLED: six categories, local policy hub and article window passed.')
