"""Validate lang/<locale>.json files: JSON syntax, duplicate keys, stray whitespace keys, placeholder parity.

Usage: python3 tools/check_lang.py [--fix] hi pa mr gu
--fix drops keys with leading/trailing spaces and rewrites the file sorted.
"""
import json, re, sys
from pathlib import Path

LANG = Path(__file__).resolve().parent.parent / 'baaz-platform/lang'
fix = '--fix' in sys.argv
ok = True
for loc in [a for a in sys.argv[1:] if not a.startswith('--')]:
    path = LANG / f'{loc}.json'
    pairs = json.loads(path.read_text(), object_pairs_hook=lambda p: p)
    keys = [k for k, _ in pairs]
    dups = {k for k in keys if keys.count(k) > 1}
    stray = [k for k in keys if k != k.strip()]
    bad_ph = [k for k, v in pairs if sorted(re.findall(r':[a-z]+', k)) != sorted(re.findall(r':[a-z]+', v))]
    print(f'{loc}: {len(keys)} keys, {len(dups)} duplicates, {len(stray)} stray-space keys, {len(bad_ph)} placeholder mismatches')
    for k in bad_ph:
        print('   placeholder mismatch:', k)
    if dups or stray or bad_ph:
        ok = False
    if fix:
        clean = {k: v for k, v in pairs if k == k.strip()}
        path.write_text(json.dumps(dict(sorted(clean.items(), key=lambda kv: kv[0].lower())), ensure_ascii=False, indent=4) + '\n')
        print(f'   rewrote {path.name} with {len(clean)} keys')
sys.exit(0 if ok or fix else 1)
