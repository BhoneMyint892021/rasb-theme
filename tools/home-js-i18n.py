"""Homepage bike cards: words from the page's translated word list (#rasb-i18n),
cards marked "do not translate" (languages step 11, client 16 Dec 2026).

Used by tools/board-to-theme.py after it writes assets/js/rasb-home.js, and can
be run on its own: python3 tools/home-js-i18n.py (safe to run twice).
"""
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def apply(js):
    if 'function T(k,d)' in js:
        return js
    anchor = "var state={cat:'scooter',p:'day'};"
    assert anchor in js
    js = js.replace(anchor, anchor + "\n/* Words from the page's translated word list (#rasb-i18n, inc/assets.php); the cards are not translated live (data-no-translation). */\nfunction T(k,d){var e=document.querySelector('#rasb-i18n [data-i18n=\"'+k+'\"]');var t=e?e.textContent.trim():'';return t||d;}\n['tabs','bikes'].forEach(function(i){var e=document.getElementById(i);if(e){e.setAttribute('data-no-translation','');}});", 1)
    for key, word in (('scooter', 'Automatic scooters'), ('big', 'Big scooters'), ('city', 'Manual bikes'), ('touring', 'Touring bikes'), ('all', 'All 22 models')):
        old = "['%s','%s']" % (key, word)
        assert old in js, old
        js = js.replace(old, "['%s',T('cat-%s','%s')]" % (key, key, word), 1)
    for key, word in (('scooter', 'Automatic scooter'), ('big', 'Big scooter'), ('city', 'Manual bike'), ('touring', 'Touring bike')):
        old = "%s:'%s'" % (key, word)
        assert old in js, old
        js = js.replace(old, "%s:T('one-%s','%s')" % (key, key, word), 1)
    for p in ('day', 'week', 'month'):
        js = js.replace("unit='/ %s'" % p, "unit=T('per-%s','/ %s')" % (p, p))
    js, n = re.subn(r"save='Save '\+(Math\.round\([^;]+?\))\+'%';", r"save=T('save-pct','Save %s%').replace('%s',\1);", js)
    assert n == 2, n
    old = ">Deposit '+fmt(b[6])+' · 2 helmets free<"
    assert old in js
    js = js.replace(old, ">'+T('deposit-helmets','Deposit %s · 2 helmets free').replace('%s',fmt(b[6]))+'<", 1)
    for word in ('Book', 'Details'):
        old = ">%s</a>" % word
        assert old in js, old
        js = js.replace(old, ">'+T('%s','%s')+'</a>" % (word.lower(), word), 1)
    # Bike name and photo never translated (also when T() is not found).
    js = js.replace('<a class="bike-photo" href=', '<a class="bike-photo" data-no-translation href=', 1)
    js = js.replace('<h3 class="h" style="font-size:26px">', '<h3 class="h" style="font-size:26px" data-no-translation>', 1)
    return js


if __name__ == '__main__':
    path = os.path.join(ROOT, 'assets/js/rasb-home.js')
    src = open(path, encoding='utf-8').read()
    out = apply(src)
    open(path, 'w', encoding='utf-8').write(out)
    print('changed' if out != src else 'already done')
