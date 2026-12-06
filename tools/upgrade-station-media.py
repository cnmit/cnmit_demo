"""Install station media on an existing nationally upgraded website."""
import json
import os
from pathlib import Path
import shutil
import stat
import subprocess
import sys
import tempfile

source = Path(__file__).resolve().parents[1]
root = Path(sys.argv[1]).resolve()
php = sys.argv[2] if len(sys.argv) > 2 else 'php'
files = ['app/media-services.php', 'app/media-public.php', 'app/station-media.php', 'app/national-views.php', 'app/national.php', 'app/bootstrap.php', 'public/index.php']
old_index = (root / files[-1]).read_text()
anchor = " elseif($tab==='stations'):nsRenderStationsAdmin();"
hook = " elseif($tab==='media'):smWorkspace();"
if 'NATIONAL_STATIONS_V1' not in old_index or old_index.count(anchor) != 1:
    raise SystemExit('Existing national version does not match; no changes made.')
index = old_index if hook in old_index else old_index.replace(anchor, anchor+'\n'+hook)
footer = '<footer class="footer">'
public_media = '<?php smPublic(); ?>'
if index.count(footer) != 1:
    raise SystemExit('Existing footer marker does not match; no changes made.')
if public_media not in index:
    index = index.replace(footer, public_media+footer)
bootstrap = (root / 'app/bootstrap.php').read_text()
old_me = 'function me(): ?array {return isset'
new_me = "function me(): ?array {if(function_exists('msSessionValid')&&!msSessionValid())return null;return isset"
old_login = "$_SESSION['uid']=$a['id'];unset"
new_login = "$_SESSION['uid']=$a['id'];$_SESSION['ms_epoch']=msSessionEpoch((int)$a['id']);unset"
for label, original, before, after in [('bootstrap', bootstrap, old_me, new_me), ('login',index,old_login,new_login)]:
    if after not in original and original.count(before)!=1:
        raise SystemExit(label+' marker did not match; no changes made.')
bootstrap = bootstrap if new_me in bootstrap else bootstrap.replace(old_me,new_me)
index = index if new_login in index else index.replace(old_login,new_login)
data = root / 'data' / 'upgrade-backups'
data.mkdir(parents=True, exist_ok=True)
backup = Path(tempfile.mkdtemp(prefix='station-media-', dir=str(data)))
staged = []
applied = []
try:
    manifest = {}
    for name in files:
        dest = root / name
        existed = dest.is_file()
        manifest[name] = existed
        if existed:
            saved = backup / name
            saved.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(str(dest), str(saved))
            orig = dest.stat()
            os.chown(str(saved), orig.st_uid, orig.st_gid)
        meta = (dest if existed else dest.parent).stat()
        fd, tmp = tempfile.mkstemp(prefix='.station-media-', dir=str(dest.parent))
        staged.append((Path(tmp), dest, name))
        with os.fdopen(fd,'wb') as f:
            f.write(index.encode() if name == files[-1] else bootstrap.encode() if name == 'app/bootstrap.php' else (source / name).read_bytes())
        subprocess.run([php,'-l',tmp],check=True)
        os.chown(tmp,meta.st_uid,meta.st_gid)
        os.chmod(tmp,stat.S_IMODE(meta.st_mode) if existed else 0o644)
    (backup/'manifest.json').write_text(json.dumps(manifest))
    for tmp,dest,name in staged:
        os.replace(str(tmp),str(dest))
        applied.append((dest,name))
except BaseException:
    for dest,name in reversed(applied):
        if manifest[name]:
            os.replace(str(backup/name),str(dest))
        else:
            dest.unlink()
    raise
finally:
    for tmp,_,_ in staged:
        if tmp.exists():
            tmp.unlink()
print('STATION_MEDIA_INSTALLED',backup)
