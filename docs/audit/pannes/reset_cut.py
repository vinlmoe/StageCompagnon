import json, os, sys
sys.argv = [sys.argv[0], sys.argv[1], '1', '1', '1']
from cutlib import *
D = os.environ['MOODLE_DATAROOT']
e = [x for x in site['entries'] if x['theme'] == 'Thème B'][-1]
for a in (a_student_eval, a_tutor_eval, a_teacher_eval, a_deve_validate):
    a(e)
q = lambda: psql(f"""SELECT 'statut=' || e.status || ' avis enseignant=' || COALESCE(e.teachertime::text, 'aucun') || ' réponses enseignant=' ||
    (SELECT COUNT(*) FROM mdl_stage_answer a JOIN mdl_stage_question q ON q.id = a.questionid WHERE a.entryid = e.id AND q.evaltype = 'teacher')
    FROM mdl_stage_entry e WHERE e.id = {e['id']}""")
print('stage', e['id'], 'validé :', q())
json.dump({'match': '/mod/stage/deve.php', 'at': 2, 'mode': 'exit', 'post': True}, open(f'{D}/fault.json', 'w')); os.chmod(f'{D}/fault.json', 0o666)
a_deve_reset(e)
print('réinitialisation coupée avant la 2e écriture :', q())
s = session(e['teacher'], 'Ens1!xxx')
r, _, _ = timed(s, 'GET', f"/mod/stage/teacher.php?id={CM}&entryid={e['id']}")
import re
print('page de l\'enseignant : anciennes réponses préremplies =', len(re.findall(r'Réponse teacher', r.text)))
a_student_eval(e)
r, _, _ = timed(s, 'GET', f"/mod/stage/teacher.php?id={CM}&entryid={e['id']}")
print('après nouvelle auto-évaluation, page de l\'enseignant : anciennes réponses =', len(re.findall(r'Réponse teacher', r.text)))
r, _, _ = timed(deve(e), 'GET', f"/mod/stage/deve.php?id={CM}&entryid={e['id']}")
print('page DEVE : réponses de l\'enseignant affichées =', len(re.findall(r'Réponse teacher', r.text)))
