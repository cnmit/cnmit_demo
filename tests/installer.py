"""Exercise incremental install/rollback against an existing V3/V4 baseline.

python3 tests/installer.py --php /path/to/php --baseline /path/to/private/backup
Run as root with --owner www to check replacement of www-owned 0600 PHP files.
No database or live project files are modified.
"""
import argparse
import json
import os
from pathlib import Path
import pwd
import shutil
import stat
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[1]
EXISTING = ['app/bootstrap.php', 'public/index.php', 'public/api/content.php',
            'public/assets/editor.js', 'public/api/openapi.json']
ADDED = ['app/national.php', 'app/national-views.php', 'public/assets/national.css',
         'public/assets/national.js', 'public/api/stations.php']


def run():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--php', default='php')
    parser.add_argument('--baseline', type=Path, required=True)
    parser.add_argument('--owner', help='Optional existing OS user; requires root when different from caller')
    args = parser.parse_args()
    owner = pwd.getpwnam(args.owner) if args.owner else None
    with tempfile.TemporaryDirectory(prefix='national-installer-') as directory:
        site = Path(directory) / 'site'
        for name in EXISTING:
            target = site / name
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(args.baseline / name, target)
            target.chmod(0o600)
        (site / 'data').mkdir()
        (site / 'app/runtime.php').write_text('<?php /* PRIVATE_CONFIG_SENTINEL */')
        (site / 'data/keep.txt').write_text('DATA_SENTINEL')
        index = site / 'public/index.php'
        index.write_text(index.read_text().replace('</body>', '<!-- ORIGINAL_FOOTER_SENTINEL --></body>'))
        schema_file = site / 'public/api/openapi.json'
        schema = json.loads(schema_file.read_text())
        schema['servers'][0]['url'] = 'https://cn.315credit.org'
        schema_file.write_text(json.dumps(schema, ensure_ascii=False))
        if owner:
            for path in [site, *site.rglob('*')]:
                os.chown(path, owner.pw_uid, owner.pw_gid)
        before = {name: ((site / name).read_bytes(), (site / name).stat().st_uid,
                         (site / name).stat().st_gid, stat.S_IMODE((site / name).stat().st_mode)) for name in EXISTING}
        command = [args.php, str(ROOT / 'tools/upgrade-national.php'), str(site)]
        result = subprocess.run(command, stdout=subprocess.PIPE, stderr=subprocess.PIPE, universal_newlines=True)
        assert result.returncode == 0, result.stdout + result.stderr
        assert 'NATIONAL_INSTALLED' in result.stdout
        for name, (_, uid, gid, mode) in before.items():
            st = (site / name).stat()
            assert (st.st_uid, st.st_gid, stat.S_IMODE(st.st_mode)) == (uid, gid, mode), name
        for name in ADDED:
            path = site / name
            assert path.stat().st_uid == path.parent.stat().st_uid, name
            assert path.stat().st_gid == path.parent.stat().st_gid, name
        assert '<!-- ORIGINAL_FOOTER_SENTINEL -->' in index.read_text()
        assert (site / 'app/runtime.php').read_text() == '<?php /* PRIVATE_CONFIG_SENTINEL */'
        assert (site / 'data/keep.txt').read_text() == 'DATA_SENTINEL'
        assert json.loads(schema_file.read_text())['servers'][0]['url'] == 'https://cn.315credit.org'
        assert 'NATIONAL_ALREADY_APPLIED' in subprocess.run(command, stdout=subprocess.PIPE, stderr=subprocess.PIPE, universal_newlines=True, check=True).stdout
        backup = next((site / 'data/upgrade-backups').glob('national-*'))
        metadata = json.loads((backup / 'metadata.json').read_text())
        assert metadata['app/bootstrap.php']['uid'] == before['app/bootstrap.php'][1]
        subprocess.run([args.php, str(ROOT / 'tools/rollback-national.php'), str(site), str(backup)], stdout=subprocess.PIPE, stderr=subprocess.PIPE, check=True)
        for name, (content, uid, gid, mode) in before.items():
            path = site / name
            st = path.stat()
            assert path.read_bytes() == content, name
            assert (st.st_uid, st.st_gid, stat.S_IMODE(st.st_mode)) == (uid, gid, mode), name
        assert all(not (site / name).exists() for name in ADDED)
        index.write_text(index.read_text().replace('function articleFields', 'function incompatibleArticleFields'))
        guarded = {name: (site / name).read_bytes() for name in EXISTING}
        assert subprocess.run(command, stdout=subprocess.PIPE, stderr=subprocess.PIPE).returncode != 0
        assert all((site / name).read_bytes() == content for name, content in guarded.items())
        assert all(not (site / name).exists() for name in ADDED)
        print('PASS installer: owner/group/0600 modes, footer/private config/data preserved, idempotence, byte-for-byte rollback and incompatible-source guard')


if __name__ == '__main__':
    run()
