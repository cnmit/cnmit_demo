from pathlib import Path
import runpy
base=Path(__file__).resolve().parents[1]
mod=runpy.run_path(str(base/'tools/upgrade-wuyun.py'))
for name in mod['targets']:
    body=(base/name).read_text()
    assert mod['edit'](name,body)==body
    try:mod['edit'](name,'unsupported')
    except ValueError:pass
    else:raise AssertionError(name)
print('WUYUN PATCH GUARDS OK')
