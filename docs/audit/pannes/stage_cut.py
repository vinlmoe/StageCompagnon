"""Coupe chaque action du circuit du stage à sa k-ième écriture (arrêt du script PHP, comme un délai
d'exécution dépassé), puis compare l'état du stage avant et après : toute différence est une écriture
validée par une procédure qui ne s'est pas terminée.
Usage : python3 stage_cut.py actors-<tag>.json <dataroot>"""
import json, os, sys
sys.argv = [sys.argv[0], sys.argv[1], '1', '1', '1', sys.argv[2]]
DATAROOT = sys.argv[5]
from cutlib import *

TABLES = {'stage_entry': 'id', 'stage_answer': 'entryid', 'stage_entry_period': 'entryid', 'stage_entry_workday': 'entryid',
          'stage_convention_detail': 'entryid', 'stage_entry_checklist': 'entryid'}

def snap(e):
    out = {}
    for t, col in TABLES.items():
        rows = psql(f"SELECT COALESCE(json_agg(x ORDER BY x.id), '[]') FROM mdl_{t} x WHERE {col} = {e['id']}")
        rows = json.loads(rows or '[]')
        for r in rows:
            r.pop('timemodified', None)
        out[t] = rows
    return out

def diff(a, b):
    d = []
    for t in TABLES:
        if a[t] == b[t]:
            continue
        if t == 'stage_entry' and a[t] and b[t]:
            d.append('stage_entry: ' + ', '.join(f"{k} {a[t][0][k]!r}→{b[t][0][k]!r}" for k in a[t][0] if a[t][0][k] != b[t][0].get(k)))
        else:
            d.append(f"{t}: {len(a[t])}→{len(b[t])} ligne(s)" + ('' if len(a[t]) != len(b[t]) else ' (contenu modifié)'))
    return d

PRE = {
    'a_student_eval': [], 'a_workdays_student': [], 'a_tutor_eval': [],
    'a_teacher_eval': ['a_student_eval'], 'a_teacher_reject': ['a_student_eval'],
    'a_workdays_teacher': ['a_student_eval'], 'a_workdays_deve': ['a_student_eval'],
    'a_deve_bypass': ['a_student_eval'],
    'a_deve_validate': ['a_student_eval', 'a_tutor_eval', 'a_teacher_eval'],
    'a_deve_reject': ['a_student_eval', 'a_tutor_eval', 'a_teacher_eval'],
    'a_deve_reset': ['a_student_eval', 'a_tutor_eval', 'a_teacher_eval', 'a_deve_validate'],
    'a_deve_cancel': ['a_student_eval', 'a_teacher_eval'],
    'reset_apres_annulation': ['a_student_eval', 'a_tutor_eval', 'a_teacher_eval', 'a_deve_cancel'],
}
SCRIPT = {'a_student_eval': 'entry.php', 'a_workdays_student': 'entry.php', 'a_tutor_eval': 'tutor_eval.php',
          'a_teacher_eval': 'teacher.php', 'a_teacher_reject': 'teacher.php', 'a_workdays_teacher': 'teacher.php',
          'a_workdays_deve': 'deve.php', 'a_deve_bypass': 'deve.php', 'a_deve_validate': 'deve.php',
          'a_deve_reject': 'deve.php', 'a_deve_reset': 'deve.php', 'a_deve_cancel': 'cancel_entry.php',
          'reset_apres_annulation': 'deve.php'}
G = globals()
entries = iter(site['entries'][int(os.environ.get('CUT_SKIP', 0)):])
fault, used, trace = (DATAROOT + '/' + n for n in ('fault.json', 'fault.json.used', 'fault-trace.jsonl'))
results = []
for name, pre in PRE.items():
    fn = G['a_deve_reset' if name == 'reset_apres_annulation' else name]
    for k in range(1, 40):
        e = next(entries)
        for p in pre:
            G[p](e)
        before = snap(e)
        for f in (used, trace):
            if os.path.exists(f):
                os.remove(f)
        json.dump({'match': '/mod/stage/' + SCRIPT[name], 'at': k, 'mode': os.environ.get('CUT_MODE', 'exit'), 'post': True}, open(fault, 'w'))
        os.chmod(fault, 0o666)
        fn(e)
        if not os.path.exists(used):
            os.remove(fault) if os.path.exists(fault) else None
            break
        hit = [json.loads(l) for l in open(trace)] if os.path.exists(trace) else []
        cut = next((h for h in hit if h.get('hit')), None)
        if not cut:
            print(f"{name}: {k - 1} écriture(s), procédure complète au-delà"); break
        d = diff(before, snap(e))
        seq = ' '.join(('[' if h['tx'] else '') + h['verb'] + ' ' + h['table'] + (']' if h['tx'] else '') for h in hit[:-1])
        line = {'action': name, 'k': k, 'avant': f"{cut['verb']} {cut['table']} (tx={cut['tx']})", 'faites': seq, 'diff': d, 'entry': e['id']}
        results.append(line)
        print(('PARTIEL ' if d else 'ok      ') + json.dumps(line, ensure_ascii=False), flush=True)
json.dump(results, open('stage_cut-' + os.environ.get('CUT_MODE', 'exit') + '.json', 'w'), ensure_ascii=False, indent=1)
