"""List every translatable UI string (__('...')) in the Laravel app.

Usage: python3 tools/extract_strings.py [--missing hi]
Prints the strings (one per line) or, with --missing <locale>, those not yet in lang/<locale>.json.
"""
import json, re, sys
from pathlib import Path

APP = Path(__file__).resolve().parent.parent / 'baaz-platform'
PAT = re.compile(r"""__\(\s*'((?:[^'\\]|\\.)*)'""")


def strings():
    found = set()
    for p in list((APP / 'resources/views').rglob('*.blade.php')) + list((APP / 'app').rglob('*.php')):
        for m in PAT.finditer(p.read_text()):
            s = m.group(1).replace("\\'", "'")
            if s and not s.startswith(('validation.', 'passwords.', 'auth.', 'pagination.')):
                found.add(s)
    # captions and labels stored in the settings seeder are translated through __() at render time
    seed = (APP / 'database/seeders/CompanySeeder.php').read_text()
    for m in re.finditer(r"'(?:kicker|title|body|label)' => '((?:[^'\\]|\\.)*)'", seed):
        if m.group(1):
            found.add(m.group(1).replace("\\'", "'"))
    return sorted(found)


if __name__ == '__main__':
    all_ = strings()
    if len(sys.argv) > 2 and sys.argv[1] == '--missing':
        f = APP / f'lang/{sys.argv[2]}.json'
        have = json.loads(f.read_text()) if f.exists() else {}
        all_ = [s for s in all_ if s not in have]
    print('\n'.join(all_))
    print(f'# {len(all_)} strings', file=sys.stderr)
