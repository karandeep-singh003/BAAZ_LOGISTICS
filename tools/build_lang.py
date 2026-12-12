"""Build lang/pa.json, lang/mr.json, lang/gu.json from lang/source/regional.json.

regional.json maps each English UI string to [Punjabi, Marathi, Gujarati]. Strings not listed fall back
to English at runtime (Laravel returns the key). Usage: python3 tools/build_lang.py
"""
import json
from pathlib import Path

LANG = Path(__file__).resolve().parent.parent / 'baaz-platform/lang'
src = json.loads((LANG / 'source/regional.json').read_text())
src.pop('_about', None)
for i, loc in enumerate(['pa', 'mr', 'gu']):
    out = {k.strip(): v[i] for k, v in src.items() if isinstance(v, list) and len(v) == 3 and v[i]}
    (LANG / f'{loc}.json').write_text(json.dumps(dict(sorted(out.items(), key=lambda kv: kv[0].lower())), ensure_ascii=False, indent=4) + '\n')
    print(loc, len(out), 'strings')
