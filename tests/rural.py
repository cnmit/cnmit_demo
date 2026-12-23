from pathlib import Path
import runpy
base=Path(__file__).resolve().parents[1]
m=runpy.run_path(str(base/'tools/upgrade-rural.py'))
for key,name in [('index_page','public/index.php'),('service_page','app/media-services.php')]:
    fn=m[key]
    original=(base/name).read_text()
    result=fn(original)
    assert result==fn(result)
    try:fn('incorrect template')
    except ValueError:pass
    else:raise AssertionError('must fail closed')
    if key=='index_page':
        for marker in ['ruralPage(', 'ruralWindow();', 'ruralTeaser();','ruralLogin(', 'ruralReturn(']:
            assert result.count(marker)==1
print('Incremental patch guards and repeatability passed')
