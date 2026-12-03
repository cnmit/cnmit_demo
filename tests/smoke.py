"""Static SQLite schema and seed check; no PHP runtime required."""
import pathlib, re, sqlite3
root=pathlib.Path(__file__).resolve().parents[1]
src=(root/'app/bootstrap.php').read_text()
db=sqlite3.connect(':memory:')
for sql in re.findall(r'\$db->exec\("(CREATE TABLE.*?)"\);',src):
    db.execute(sql.replace('$idType','INTEGER PRIMARY KEY AUTOINCREMENT'))
assert len(db.execute("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'").fetchall())==9
categories=re.findall(r"\['([^']+中国)','([^']+)'\]",src)
for name,desc in categories:
    db.execute('INSERT INTO categories(name,description) VALUES(?,?)',(name,desc))
seed=re.findall(r"\[(\d+),'([^']+)','([^']+)'\]",src)
for cat,title,summary in seed:
    db.execute('INSERT INTO articles(category_id,title,author,summary,body,contact,cover,video,status,owner_id,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',(int(cat),title,'演示编辑部',summary,'【示例内容，非实际新闻报道】\n'+summary,'','','','published',0,'2026-12-04 00:00:00'))
assert len(categories)==6 and len(seed)==9
assert db.execute("SELECT COUNT(*) FROM articles a JOIN categories c ON a.category_id=c.id WHERE a.status='published'").fetchone()[0]==9
assert db.execute("SELECT COUNT(*) FROM articles WHERE title LIKE ?",('%茶%',)).fetchone()[0]==1
db.execute("UPDATE articles SET status='draft' WHERE id=1")
assert db.execute("SELECT COUNT(*) FROM articles WHERE status='published'").fetchone()[0]==8
print('PASS: 9 tables, 6 categories, 9 sample articles, join/search/status SQL')
