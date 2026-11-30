import json, os, sys, re
sys.argv = [sys.argv[0], sys.argv[1], '1', '1', '1']
from cutlib import *
D = os.environ['MOODLE_DATAROOT']
s = session(f"deve{site['tag']}_1", 'Deve1!xx')
students = psql(f"SELECT u.id FROM mdl_user u WHERE u.username LIKE 's{site['tag']}\\_%' ORDER BY u.id").split()

def form(uid, month):
    r, _, _ = timed(s, 'GET', f'/mod/stage/register.php?id={CM}&mode=single')
    f = mform(r.text, 'structure')
    f.update({'userid': uid, 'studyyear': '3', 'structure': 'Clinique du Parc', 'stagetype': STYPE, 'declaredduration': '10',
              'exemptfromconvention': '1', 'periodrepeats': '2'})
    for i, (a, b) in enumerate([(1, 5), (15, 19)]):
        for side, day in (('perioddatestart', a), ('perioddateend', b)):
            f[f'{side}[{i}][day]'] = str(day); f[f'{side}[{i}][month]'] = str(month); f[f'{side}[{i}][year]'] = '2027'
    return f

def state(uid):
    return psql(f"""SELECT e.id, e.status, to_char(to_timestamp(e.datestart),'DD/MM') || '-' || to_char(to_timestamp(e.dateend),'DD/MM') AS dates,
        e.conventionstatus, (SELECT string_agg(to_char(to_timestamp(p.datestart),'DD') || '-' || to_char(to_timestamp(p.dateend),'DD'), ' ' ORDER BY p.datestart) FROM mdl_stage_entry_period p WHERE p.entryid = e.id) AS plages,
        (SELECT stagetype FROM mdl_stage_convention_detail d WHERE d.entryid = e.id) AS type
        FROM mdl_stage_entry e WHERE e.stageid = {site['stageid']} AND e.userid = {uid} AND e.structure = 'Clinique du Parc'""")

STYPE = sys.argv[5] if len(sys.argv) > 5 else 'obligatoire'
r, _, _ = timed(s, 'GET', f'/mod/stage/register.php?id={CM}&mode=single')
opts = re.findall(r'<option value="([^"]+)"[^>]*>', re.search(r'<select[^>]*name="stagetype".*?</select>', r.text, re.S).group(0))
STYPE = [o for o in opts if o != 'obligatoire'][0]
print('types :', opts, '→', STYPE)
for k in range(1, 9):
    uid = students[k + int(os.environ.get('REG_SKIP', 0))]
    for fl in ('fault.json.used', 'fault-trace.jsonl'):
        if os.path.exists(f'{D}/{fl}'): os.remove(f'{D}/{fl}')
    json.dump({'match': '/mod/stage/register.php', 'at': k, 'mode': 'exit', 'post': True}, open(f'{D}/fault.json', 'w')); os.chmod(f'{D}/fault.json', 0o666)
    timed(s, 'POST', f'/mod/stage/register.php?id={CM}&mode=single', data=form(uid, 3))
    if not os.path.exists(f'{D}/fault.json.used'):
        os.remove(f'{D}/fault.json'); print(k, 'pas de coupure : état complet =', state(uid)); break
    hit = [json.loads(l) for l in open(f'{D}/fault-trace.jsonl')]
    cut = hit[-1]
    print(f"k={k} coupé avant {cut['verb']} {cut['table']} (tx={cut['tx']}) → état : {state(uid) or '(rien)'}")
    r, _, _ = timed(s, 'POST', f'/mod/stage/register.php?id={CM}&mode=single', data=form(uid, 3))
    al = re.findall(r'alert-(?:danger|warning|success|error)[^>]*>(.*?)</div>', r.text, re.S)
    print('     nouvel envoi du même formulaire →', [re.sub(r'<[^>]+>|\s+', ' ', n).strip()[:120] for n in al][:2], '| état :', state(uid))
