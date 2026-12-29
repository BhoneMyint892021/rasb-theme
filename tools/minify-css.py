"""Makes assets/css/main.min.css from assets/css/main.css.

Same rules as tools/minify-css.php (use either one before each commit that
changes main.css):

    python tools/minify-css.py

The theme loads main.min.css only while its first line holds the md5 of the
current main.css (LF line ends), else main.css (inc/assets.php).
"""
import hashlib
import os
import re

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
src = os.path.join(root, 'assets', 'css', 'main.css')
out = os.path.join(root, 'assets', 'css', 'main.min.css')

with open(src, encoding='utf-8', newline='') as f:
    css = f.read().replace('\r\n', '\n')
digest = hashlib.md5(css.encode('utf-8')).hexdigest()

# 1. One pass, left to right: comments go, quoted strings are put aside
# (an apostrophe in a comment never starts a string).
strings = []


def keep(m):
    if m.group(0).startswith('/*'):
        return ' '
    strings.append(m.group(0))
    return '\x01%d\x01' % (len(strings) - 1)


css = re.sub(r'/\*.*?\*/|"(?:\\.|[^"\\])*"|\'(?:\\.|[^\'\\])*\'', keep, css, flags=re.S)
# 2. Whitespace, spaces around { } ; , > and after ":".
css = re.sub(r'\s+', ' ', css)
css = re.sub(r'\s*([{};,>])\s*', r'\1', css)
css = re.sub(r':\s+', ':', css)
css = css.strip().replace(';}', '}')
# 3. Strings back.
css = re.sub('\x01(\\d+)\x01', lambda m: strings[int(m.group(1))], css)

with open(out, 'w', encoding='utf-8', newline='\n') as f:
    f.write('/* rasb-min source:%s (made by tools/minify-css from main.css, do not edit) */\n%s\n' % (digest, css))
print('main.min.css: %d bytes (main.css %d bytes)' % (os.path.getsize(out), os.path.getsize(src)))
