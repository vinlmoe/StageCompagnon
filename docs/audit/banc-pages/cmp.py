"""Compare le contenu des pages de deux parcours (crawl.py), avant et après une modification.

Usage : python3 cmp.py avant.json apres.json
Seul le contenu principal est comparé, une fois neutralisé ce qui change d'une requête à
l'autre : clés de session, identifiants aléatoires, heure courante des sélecteurs de date.
"""
import difflib
import json
import re
import sys

before, after = json.load(open(sys.argv[1])), json.load(open(sys.argv[2]))


def norm(html):
    m = re.search(r'<div role="main">(.*)<footer', html, re.S)
    html = m.group(1) if m else html
    html = re.sub(r'sesskey=[A-Za-z0-9]+|"sesskey":"[A-Za-z0-9]+"|name="sesskey" (type="hidden" )?value="[^"]+"', 'SK', html)
    html = re.sub(r'[0-9a-f]{13,}', 'H', html)
    html = re.sub(r'<option value="\d+"\s*(selected)?\s*>\d\d</option>', 'OPT', html)
    html = re.sub(r'(single_select|url_select|random|yui_|id_|dropdown-|action-menu-|collapseElement-|html_writer-'
                  r'|form_autocomplete|tooltip|mform\d+_)[A-Za-z0-9_-]*', 'ID', html)
    html = re.sub(r'itemid=\d+|"itemid": ?"?\d+|draft/\d+|draftitemid=\d+|value="\d{6,}"|client_id[=":]+[a-f0-9H]+',
                  'DRAFT', html)
    return html.replace('>', '>\n')


same = different = 0
for x, y in zip(before, after):
    assert x['url'] == y['url']
    if x['html'] is None:
        print('téléchargement', x['url'], x['kb'], '->', y['kb'], 'Ko (non comparé)')
        continue
    a, b = norm(x['html']), norm(y['html'])
    if a == b:
        same += 1
        continue
    different += 1
    lines = [l for l in difflib.unified_diff(a.split('\n'), b.split('\n'), lineterm='', n=0)
             if not l.startswith(('---', '+++', '@@'))]
    print('DIFFÉRENT', x['role'], x['url'], len(lines), 'lignes')
    for line in lines[:8]:
        print('    ', line.strip()[:230])
print('contenu identique :', same, '| différent :', different)
