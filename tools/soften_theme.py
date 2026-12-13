"""Soft theme: warm off-white page, cards a touch lighter (never pure white), softer text and borders.

Usage: python3 tools/soften_theme.py baaz-platform/resources/scss/app.scss
"""
import re
import sys
from pathlib import Path

p = Path(sys.argv[1])
s = p.read_text()

tokens = {
    r'\$paper: #f4f2ee;': '$paper: #efebe3;',
    r'\$paper-2: #ebe7df;': '$paper-2: #e6e1d6;',
    r'\$amber: #ffb547;': '$amber: #f3ae4b;',
    r'\$steel: #5b6b82;': '$steel: #637189;',
    r'\$line: #dcd7cc;': '$line: #e0dacd;',
    r'\$body-color: #1c2638;': '$body-color: #2a3446;',
    r'\$body-bg: #fff;': (
        '$body-bg: #f5f2ec;\n'
        '$surface: #fbf9f5;          // cards / panels: a touch lighter than the page, never pure white\n'
        '$surface-input: #fffdf9;\n'
        '$card-bg: $surface;\n'
        '$dropdown-bg: $surface;\n'
        '$modal-content-bg: $surface;\n'
        '$input-bg: $surface-input;\n'
        '$list-group-bg: $surface;\n'
        '$accordion-bg: $surface;\n'
        '$table-bg: transparent;'
    ),
}
for old, new in tokens.items():
    s, n = re.subn(old, new, s)
    assert n == 1, f'token not found once: {old}'

s = s.replace('background: #fff;', 'background: $surface;')
s = s.replace('.form-control, .form-select { background-color: #fff; }', '.form-control, .form-select { background-color: $surface-input; }')
s = s.replace('background: rgba(255, 255, 255, .96); backdrop-filter', 'background: rgba(245, 242, 236, .94); backdrop-filter')
s = s.replace('color: #3a465b; }', 'color: #4a566c; }')
s = s.replace('.portal-body { background: #f6f5f1; }', '.portal-body { background: #f1eee7; }')
s = s.replace('background: #faf9f6;', 'background: #f3f0ea;')
p.write_text(s)
print('surfaces now use $surface:', s.count('background: $surface;'))
