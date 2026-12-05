"""Real HTTP/SQLite checks for national stations. Run with PHP=/path/to/php python3 tests/national.py."""
import http.cookiejar
import json
import os
from pathlib import Path
import re
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get('PHP', 'php')
TOKEN = 'national-test-api-token-' + 'a' * 40
PASSWORD = 'Test-national-2026-password'


class Client:
    def __init__(self, base):
        self.base = base
        self.http = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def request(self, path, data=None, api=False, auth=True):
        headers = {}
        if api:
            if auth:
                headers['Authorization'] = 'Bearer ' + TOKEN
            if data is not None:
                headers['Content-Type'] = 'application/json'
                data = json.dumps(data, ensure_ascii=False).encode()
        elif data is not None:
            data = urllib.parse.urlencode(data, doseq=True).encode()
        try:
            with self.http.open(urllib.request.Request(self.base + path, data=data, headers=headers), timeout=8) as response:
                return response.status, response.read().decode()
        except urllib.error.HTTPError as error:
            return error.code, error.read().decode()

    def csrf(self, path='/index.php?page=login'):
        status, body = self.request(path)
        assert status == 200, (status, body[:400])
        return re.search(r'name="csrf" value="([a-f0-9]+)"', body)[1]

    def post(self, action, fields=None, path='/index.php?page=admin&station=cn'):
        fields = {'action': action, 'csrf': self.csrf(), **(fields or {})}
        return self.request(path, fields)

    def login(self, user):
        code, body = self.post('login', {'username': user, 'password': PASSWORD}, '/index.php?page=login')
        assert code == 200 and '账号或密码错误' not in body


def run():
    with tempfile.TemporaryDirectory(prefix='national-stations-') as directory:
        directory = Path(directory)
        db_path = directory / 'test.sqlite'
        env = dict(os.environ, DB_DSN='sqlite:' + str(db_path), CONTENT_API_TOKEN=TOKEN,
                   CONTENT_API_ALLOW_PUBLISH='0', PUBLIC_BASE_URL='https://test.example')
        seed = "require $argv[1].'/app/bootstrap.php'; foreach(['admin'=>'admin','beijing_editor'=>'user','contributor'=>'user'] as $name=>$role)q('INSERT INTO users(username,password,role) VALUES(?,?,?)',[$name,password_hash($argv[2],PASSWORD_DEFAULT),$role]); q(\"UPDATE articles SET title='NATIONAL_ORIGINAL',views=42 WHERE id=1\");"
        php_command = [PHP, '-d', 'session.save_path=' + str(directory)]
        subprocess.run([*php_command, '-r', seed, str(ROOT), PASSWORD], env=env, check=True, capture_output=True)
        db = sqlite3.connect(db_path)
        assert db.execute('SELECT COUNT(*) FROM site_stations').fetchone()[0] == 35
        assert db.execute('SELECT COUNT(*) FROM articles').fetchone()[0] == 9
        assert db.execute('SELECT COUNT(*) FROM article_stations').fetchone()[0] == 0
        beijing = db.execute("SELECT id FROM site_stations WHERE code='beijing'").fetchone()[0]
        tianjin = db.execute("SELECT id FROM site_stations WHERE code='tianjin'").fetchone()[0]
        editor_id = db.execute("SELECT id FROM users WHERE username='beijing_editor'").fetchone()[0]
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            port = sock.getsockname()[1]
        base = f'http://127.0.0.1:{port}'
        log = open(directory / 'server.log', 'w+')
        server = subprocess.Popen([*php_command, '-S', f'127.0.0.1:{port}', '-t', str(ROOT / 'public')], env=env, stdout=log, stderr=log)
        public = Client(base)
        try:
            for _ in range(80):
                try:
                    if public.request('/')[0] == 200:
                        break
                except OSError:
                    time.sleep(0.05)
            else:
                raise AssertionError('PHP HTTP server failed to start')
            admin = Client(base)
            admin.login('admin')
            editor = Client(base)
            editor.login('beijing_editor')
            contributor = Client(base)
            contributor.login('contributor')

            # Existing data stays at the main station; local pages show an honest empty state.
            code, body = public.request('/index.php?station=beijing')
            assert code == 200 and '北京分站' in body and '总站精选' in body and '0</strong>' in body
            assert '本分站内容正在征集中' in body and 'station=beijing' in body
            invalid = public.request('/index.php?station=no-such-place')
            assert invalid[0] == 404, invalid
            assert public.request('/index.php?station%5B%5D=beijing')[0] == 404
            assert public.request('/index.php?page=admin')[0] == 403
            code, body = public.request('/index.php?page=category&id=1&station=beijing')
            assert code == 200 and 'NATIONAL_ORIGINAL' not in body
            assert 'station=tianjin&amp;id=1' in body

            # Only central admin may assign editors and move existing articles.
            assert editor.request('/index.php?page=admin')[0] == 403
            admin.post('station_member', {'member_user_id': editor_id, 'member_station_id': beijing})
            code, body = editor.request('/index.php?page=admin&station=tianjin')
            assert code == 200 and '北京分站 · 内容工作台' in body and '仅显示您负责的分站' in body
            for tab in ['settings', 'stations', 'chatgpt', 'audit', 'footer', 'categories']:
                assert editor.request('/index.php?page=admin&tab=' + tab)[0] == 403
            assert editor.request('/index.php?page=edit&id=1')[0] == 403
            assert editor.post('review', {'id': 1, 'status': 'draft'})[0] == 403
            assert editor.post('station_assign', {'article_ids[]': [1], 'assign_station_id': beijing})[0] == 403
            assert admin.request('/index.php?page=admin', {'action': 'station_assign', 'article_ids[]': [1], 'assign_station_id': beijing})[0] == 403
            admin.post('station_assign', {'article_ids[]': [1, 2], 'assign_station_id': beijing})
            assert db.execute('SELECT COUNT(*) FROM article_stations WHERE station_id=?', (beijing,)).fetchone()[0] == 2
            assert db.execute('SELECT views FROM articles WHERE id=1').fetchone()[0] == 42
            assert 'NATIONAL_ORIGINAL' in public.request('/index.php?page=category&id=1&station=beijing')[1]
            assert 'NATIONAL_ORIGINAL' not in public.request('/index.php?page=category&id=1&station=tianjin')[1]
            assert 'NATIONAL_ORIGINAL' in public.request('/index.php?page=category&id=1&station=cn')[1]

            content = dict(category_id=1, title='BEIJING_EDITOR_DRAFT', author='测试编辑', summary='有来源的地方内容摘要',
                           body='这是测试正文。' * 30, contact='', cover='', video='', source='测试来源', rights='测试授权', station_id=beijing)
            editor.post('save', dict(content, status='published', edit=0))
            row = db.execute("SELECT id,status FROM articles WHERE title='BEIJING_EDITOR_DRAFT'").fetchone()
            assert row and row[1] == 'pending', row
            assert db.execute('SELECT station_id FROM article_stations WHERE article_id=?', (row[0],)).fetchone()[0] == beijing
            editor.post('save', dict(content, status='draft', edit=row[0]))
            assert db.execute('SELECT status FROM articles WHERE id=?', (row[0],)).fetchone()[0] == 'draft'
            before = db.execute('SELECT COUNT(*) FROM articles').fetchone()[0]
            editor.post('save', dict(content, station_id=tianjin, edit=0))
            assert db.execute('SELECT COUNT(*) FROM articles').fetchone()[0] == before
            contributor.post('save', dict(content, title='CONTRIBUTOR_PENDING', station_id=tianjin, status='published'), '/index.php?page=submit&station=tianjin')
            assert db.execute("SELECT status FROM articles WHERE title='CONTRIBUTOR_PENDING'").fetchone()[0] == 'pending'

            # Authenticated machine client can target a station but remains draft by default.
            assert public.request('/api/stations.php', api=True, auth=False)[0] == 401
            code, result = public.request('/api/stations.php', api=True)
            assert code == 200 and len(json.loads(result)['stations']) == 35
            payload = dict(request_id='national_api_001', category_id=1, title='API_BEIJING_DRAFT', author='测试', body='这是具有完整来源的测试正文。' * 20,
                           station_code='beijing', source='测试来源', rights='测试授权')
            code, result = public.request('/api/create.php', payload, api=True)
            data = json.loads(result)
            assert code == 201 and data['status'] == 'draft' and data['station_code'] == 'beijing', (code, data)
            assert data['public_url'] is None and data['editor_url'].endswith('station=beijing')
            api_id = data['id']
            assert public.request('/index.php?page=detail&id=' + str(api_id))[0] == 404
            code, result = public.request('/api/create.php', payload, api=True)
            assert code == 200 and json.loads(result)['replayed']
            assert public.request('/api/create.php', dict(payload, station_code='tianjin'), api=True)[0] == 409
            assert public.request('/api/create.php', dict(payload, request_id='invalid_station_01', station_code='invalid'), api=True)[0] == 422
            assert public.request('/api/create.php', dict(payload, request_id='invalid_station_02', station_id=tianjin), api=True)[0] == 422
            assert public.request('/api/create.php', dict(payload, request_id='publish_denied_01', mode='published', confirm_publish=True), api=True)[0] == 403
            legacy = dict(payload, request_id='legacy_api_001')
            del legacy['station_code']
            code, result = public.request('/api/create.php', legacy, api=True)
            assert code == 201 and json.loads(result)['station_code'] == 'cn'
            legacy_id = json.loads(result)['id']
            db.execute('DELETE FROM article_stations WHERE article_id=?', (legacy_id,))
            db.commit()
            assert public.request('/api/create.php', legacy, api=True)[0] == 200
            assert json.loads(public.request('/api/status.php?request_id=national_api_001', api=True)[1])['station_code'] == 'beijing'
            admin.post('review', {'id': api_id, 'status': 'published'})
            assert public.request('/index.php?page=detail&id=' + str(api_id))[0] == 200

            # Station settings, escaping, disabling and re-enabling do not alter article data.
            settings = dict(station_edit_id=beijing, station_name='北京', region_group='华北', enabled=1,
                            station_intro='<script>alert(1)</script>', station_slogan='北京故事新标语', station_contact='公开联系方式', sort_order=10)
            admin.post('station_save', settings)
            html = public.request('/index.php?station=beijing')[1]
            assert '&lt;script&gt;alert(1)&lt;/script&gt;' in html and '<script>alert(1)</script>' not in html
            assert '北京故事新标语' in html and '公开联系方式' in html
            admin.post('station_save', dict(settings, enabled=0))
            assert public.request('/index.php?station=beijing')[0] == 404
            assert public.request('/index.php?page=detail&id=1')[0] == 404
            assert 'NATIONAL_ORIGINAL' not in public.request('/index.php?page=category&id=1')[1]
            assert editor.request('/index.php?page=admin')[0] == 403
            assert public.request('/api/create.php', dict(payload, request_id='disabled_station_01'), api=True)[0] == 422
            assert len(json.loads(public.request('/api/stations.php', api=True)[1])['stations']) == 34
            admin.post('station_save', dict(settings, enabled=1))
            assert public.request('/index.php?page=detail&id=1')[0] == 200
            main = db.execute("SELECT id FROM site_stations WHERE code='cn'").fetchone()[0]
            admin.post('station_save', dict(settings, station_edit_id=main, station_name='全国总站', region_group='全国', enabled=0))
            assert db.execute('SELECT enabled FROM site_stations WHERE id=?', (main,)).fetchone()[0] == 1
            admin.post('station_save', dict(settings, station_edit_id=0, code='beijing-dongcheng', station_name='东城'))
            assert public.request('/index.php?station=beijing-dongcheng')[0] == 200
            admin.post('station_member', {'member_user_id': editor_id, 'member_station_id': 0})
            assert editor.request('/index.php?page=admin')[0] == 403
            # No duplicate article copies across station migrations.
            assert db.execute("SELECT COUNT(*) FROM articles WHERE title='NATIONAL_ORIGINAL'").fetchone()[0] == 1
            assert db.execute('SELECT COUNT(*) FROM site_stations').fetchone()[0] == 36
            print('PASS: real PHP HTTP checks — migration, 35 stations, switching, local/central scope, CSRF, editor permissions, batch assignment, settings, disable/re-enable, API drafts and replay, legacy requests')
        except Exception:
            log.flush()
            print((directory / 'server.log').read_text()[-7000:])
            raise
        finally:
            server.terminate()
            server.wait(timeout=8)
            log.close()
            db.close()


if __name__ == '__main__':
    run()
