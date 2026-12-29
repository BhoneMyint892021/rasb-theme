#!/usr/bin/env python3
"""Other-languages list for client (format of 8 Dec 2026): each removed
TranslatePress language and each Polylang copy group, with its live URLs and
its Google clicks (Search Console, last 3 months).

Usage: python3 tools/other-languages.py <Pages.csv from the Search Console export> <out dir>
Live URLs: docs/live-paths-11-dec.txt (every published page, post, bike page
and brand page read on the live site, 11 Dec 2026, with their hreflang links).
Read-only: nothing is sent anywhere.
"""
import csv, sys, os, re, urllib.parse
from collections import defaultdict

TP = {'es': 'Spanish', 'fr': 'French', 'de': 'German', 'it': 'Italian',
      'my': 'Myanmar', 'hi': 'Hindi', 'ja': 'Japanese', 'ar': 'Arabic'}
# Product / category bases translated by TranslatePress on live (hreflang, 11 Dec 2026).
BASES = {'es': ('producto', 'categoria-producto'), 'fr': ('produit', 'categorie-produit'),
         'de': ('produkt', 'produktkategorie'), 'it': ('prodotto', 'categoria-prodotto')}
POLY = {'fr': 'French copies (-fr)', 'jp': 'Japanese copies (-jp / -ja)', 'ru': 'Russian copies (-ru)'}

here = os.path.dirname(os.path.abspath(__file__))
paths = []
for line in open(os.path.join(here, '..', 'docs', 'live-paths-11-dec.txt'), encoding='utf-8'):
    t, p = line.split()
    paths.append((t, p))
poly_posts = {p for t, p in paths if re.match(r'^/(fr|ja|ru)/', p)}  # Polylang posts with a language folder.


def poly_group(p):
    if p.startswith('/product/'):
        return ''  # Bike pages are not Polylang copies (/product/yamaha-tricity-fr/ is the English Tricity page).
    if p in poly_posts:
        return {'fr': 'fr', 'ja': 'jp', 'ru': 'ru'}[p.split('/')[1]]
    slug = p.rstrip('/').split('/')[-1]
    m = re.search(r'-(fr|jp|ja|ru)(?:-\d+)?$', slug)
    if p in ('/q/', '/q-2/'):
        return 'jp' if p == '/q/' else 'fr'
    if slug in ('commande', 'mon-compte', 'boutique', 'non-classifiee'):
        return 'fr'
    if slug in ('без-категории',):
        return 'ru'
    if slug in ('カテゴリーなし',):
        return 'jp'
    if m:
        return {'fr': 'fr', 'jp': 'jp', 'ja': 'jp', 'ru': 'ru'}[m.group(1)]
    return ''


def tp_url(lang, t, p):
    if p in poly_posts:
        return '/' + lang + p[3:] if p.startswith('/' + lang + '/') else '/' + lang + p
    if lang in BASES and t == 'product':
        return '/' + lang + p.replace('/product/', '/' + BASES[lang][0] + '/', 1)
    if lang in BASES and t == 'cat':
        return '/' + lang + p.replace('/product-category/', '/' + BASES[lang][1] + '/', 1)
    return '/' + lang + p


def norm(u):
    u = urllib.parse.urlsplit(u.strip())
    path = urllib.parse.unquote(u.path or '/')
    if not path.endswith('/'):
        path += '/'
    return path.lower()


clicks, impr = defaultdict(int), defaultdict(int)
with open(sys.argv[1], encoding='utf-8-sig') as f:
    rows = list(csv.reader(f))
head = [h.lower() for h in rows[0]]
ci = next(i for i, h in enumerate(head) if 'click' in h)
ii = next(i for i, h in enumerate(head) if 'impression' in h)
for r in rows[1:]:
    if not r or not r[0].startswith('http'):
        continue
    clicks[norm(r[0])] += int(float(r[ci] or 0))
    impr[norm(r[0])] += int(float(r[ii] or 0))

out = sys.argv[2]
os.makedirs(out, exist_ok=True)
lines = []
csv_rows = [['System', 'Language / group', 'Live URL', 'Google clicks (3 months)', 'Impressions']]
seen = set()
lines.append('## TranslatePress languages removed on staging (live URLs: /<code>/ + every page)\n')
lines.append('| Language | Live URLs | Google clicks | URLs with clicks |')
lines.append('|---|---|---|---|')
detail = []
for lang, name in TP.items():
    urls = [tp_url(lang, t, p) for t, p in paths if tp_url(lang, t, p) != p]  # A Polylang post's own /fr/ or /ja/ URL is Polylang, not TranslatePress.
    found = [(u, clicks.get(u.lower(), 0), impr.get(u.lower(), 0)) for u in urls]
    # Search Console URLs under /<lang>/ not in the list (old pages, other paths).
    extra = [(u, c, impr[u]) for u, c in clicks.items() if u.startswith('/' + lang + '/') and u not in {x.lower() for x in urls} and u.rstrip('/') not in {p.lower().rstrip('/') for p in poly_posts}]
    allu = found + extra
    total = sum(c for _, c, _ in allu)
    withc = sorted([x for x in allu if x[1] > 0], key=lambda x: -x[1])
    lines.append(f'| {name} `/{lang}/` | {len(urls)} | {total} | {len(withc)} |')
    detail.append(f'\n### {name} (`/{lang}/`): {total} clicks\n')
    detail += [f'- `{u}`: {c}' for u, c, _ in withc] or ['- no URL with a click']
    for u, c, i in allu:
        csv_rows.append(['TranslatePress', name, 'https://rentascooterbangkok.com' + u, c, i])
        seen.add(u.lower())
lines += detail
lines.append('\n## Polylang copies (-fr, -jp, -ru): English URL of each copy\n')
groups = defaultdict(list)
for t, p in paths:
    g = poly_group(p)
    if g:
        groups[g].append(p)
lines.append('| Group | Copies | Google clicks |')
lines.append('|---|---|---|')
pdetail = []
for g, name in POLY.items():
    ps = groups[g]
    tot = sum(clicks.get(p.lower(), 0) for p in ps)
    lines.append(f'| {name} | {len(ps)} | {tot} |')
    pdetail.append(f'\n### {name}: {tot} clicks\n')
    for p in sorted(ps, key=lambda p: -clicks.get(p.lower(), 0)):
        pdetail.append(f'- `{p}`: {clicks.get(p.lower(), 0)}')
        csv_rows.append(['Polylang', name, 'https://rentascooterbangkok.com' + p, clicks.get(p.lower(), 0), impr.get(p.lower(), 0)])
lines += pdetail
en_total = sum(c for u, c in clicks.items() if not re.match(r'^/(th|es|fr|de|it|my|hi|ja|ar)/', u) and not poly_group(u))
th_total = sum(c for u, c in clicks.items() if u.startswith('/th/'))
lines.insert(0, f'All clicks in the export: {sum(clicks.values())} (English pages {en_total}, Thai /th/ {th_total}).\n')
open(os.path.join(out, 'other-languages.md'), 'w', encoding='utf-8').write('\n'.join(lines) + '\n')
with open(os.path.join(out, 'other-languages.csv'), 'w', encoding='utf-8-sig', newline='') as f:
    csv.writer(f).writerows(csv_rows)
print('\n'.join(lines[:30]))
