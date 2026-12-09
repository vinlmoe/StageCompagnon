"""Résume le journal des requêtes (journal.php) : une ligne par page, second passage seul.

Usage : python3 summ.py qlog.jsonl [autre.jsonl]
Avec deux journaux du même parcours, n'affiche que les pages dont le nombre de requêtes diffère
de plus d'une (une requête d'écart tient aux caches de Moodle).
"""
import json
import sys


def load(path):
    rows = [json.loads(line) for line in open(path)]
    out, i = [], 0
    while i < len(rows):
        pair = i + 1 < len(rows) and rows[i + 1]['uri'] == rows[i]['uri']
        out.append(rows[i + 1] if pair else rows[i])
        i += 2 if pair else 1
    return out


first = load(sys.argv[1])
if len(sys.argv) == 2:
    for r in first:
        print(f"{r['q']:5d} req. {r['ms']:5d} ms {r['mem']:6.1f} Mo  répétées={sum(r['rep'].values()):4d}  {r['uri']}")
        for sql, count in r['rep'].items():
            print(f'        {count:3d} x {sql[:150]}')
else:
    second = load(sys.argv[2])
    assert [r['uri'] for r in first] == [r['uri'] for r in second]
    for a, b in zip(first, second):
        if abs(a['q'] - b['q']) > 1:
            print(f"{a['q']:4d} -> {b['q']:4d} req.  {a['ms']:5d} -> {b['ms']:5d} ms  {a['uri']}")
