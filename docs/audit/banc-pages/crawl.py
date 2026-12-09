"""Parcourt les pages du module avec trois profils et enregistre leur HTML.

Usage : MOODLE_URL=http://localhost:8000 python3 crawl.py site.json pages.json
Chaque page est demandée deux fois (caches chauds au second passage, seul conservé).
"""
import hashlib
import json
import os
import re
import sys
import time

import requests

BASE = os.environ.get('MOODLE_URL', 'http://localhost:8000')
site = json.load(open(sys.argv[1]))
cm, scm, th, sid = site['cmid'], site['synthcmid'], site['themes'][0], site['studentid']
E = {e['k']: e['id'] for e in site['entries'][:6]}


def login(user, password):
    s = requests.Session()
    r = s.get(BASE + '/login/index.php')
    token = re.search(r'name="logintoken" value="([^"]+)"', r.text).group(1)
    r = s.post(BASE + '/login/index.php', data={'username': user, 'password': password, 'logintoken': token})
    assert '/login/index.php' not in r.url, user
    return s


deve = [
    f'view.php?id={cm}', f'register.php?id={cm}', f'register.php?id={cm}&search=NOM1',
    f'register.php?id={cm}&entryid={E[0]}', f'deve.php?id={cm}', f'deve.php?id={cm}&entryid={E[4]}',
    f'deve_actions.php?id={cm}', f'conventions.php?id={cm}', f'convention_review.php?id={cm}&entryid={E[1]}',
    f'teachers.php?id={cm}', f'themes.php?id={cm}', f'theme_stages.php?id={cm}',
    f'theme_stages.php?id={cm}&themeid={th}', f'dashboard.php?id={cm}', f'dashboard.php?id={cm}&studentid={sid}',
    f'entrydetail.php?id={cm}&entryid={E[5]}', f'entrydetail.php?id={cm}&entryid={E[1]}', f'export.php?id={cm}',
    f'export_pdf.php?id={cm}', f'administration.php?id={cm}', f'evallists.php?id={cm}',
    f'questions.php?id={cm}&themeid={th}', f'notifications.php?id={cm}', f'delete_entries.php?id={cm}',
    f'year_requirements.php?id={cm}', f'theme_durations.php?id={cm}&themeid={th}',
    f'convention_templates.php?id={cm}', f'theme_teachers.php?id={cm}&themeid={th}',
    f'theme_edit.php?id={cm}&themeid={th}', f'transfer.php?id={cm}', f'teacher_assign.php?id={cm}&studentid={sid}',
    f'study_mobility.php?id={cm}&studentid={sid}', f'theme_objectives.php?id={cm}&themeid={th}',
    f'import.php?id={cm}', f'import_global.php?id={cm}', f'import_stagevet.php?id={cm}',
    f'import_historical.php?id={cm}', f'entry_questionnaires_export.php?id={cm}&entryid={E[5]}',
    f'request_answers_export.php?id={cm}&themeid={th}', f'index.php?id={site["courseid"]}',
    f'../stagesynthesis/view.php?id={scm}', f'../stagesynthesis/administration.php?id={scm}',
]
teacher = [
    f'view.php?id={cm}', f'teacher.php?id={cm}', f'dashboard.php?id={cm}', f'../stagesynthesis/view.php?id={scm}',
    f'../stagesynthesis/dashboard.php?id={scm}', f'../stagesynthesis/entries.php?id={scm}',
]
student = [
    f'view.php?id={cm}', f'student_register.php?id={cm}', f'student_register.php?id={cm}&entryid={E[0]}',
    f'entry.php?id={cm}&entryid={E[2]}', f'entry.php?id={cm}&entryid={E[5]}',
    f'convention_request.php?id={cm}&entryid={E[0]}', f'theme_objectives_view.php?id={cm}&themeid={th}',
    f'entrydetail.php?id={cm}&entryid={E[5]}', f'dashboard.php?id={cm}',
]
pages = []
for role, user, password, urls in [
    ('deve', site['deve'], 'Deve1!xx', deve),
    ('teacher', site['teacher'], 'Ens1!xxx', teacher),
    ('student', site['student'], 'Etud1!xx', student),
]:
    session = login(user, password)
    for url in urls:
        for _ in range(2):
            start = time.time()
            r = session.get(BASE + '/mod/stage/' + url, timeout=600)
            duration = time.time() - start
        html = 'text/html' in r.headers.get('content-type', '')
        pages.append({'role': role, 'url': url, 'status': r.status_code, 'kb': len(r.content) // 1024,
                      's': round(duration, 3), 'html': r.text if html else None,
                      'sha': hashlib.sha1(r.content).hexdigest()})
        print(role, url, r.status_code, len(r.content) // 1024, 'Ko', round(duration, 2), 's', flush=True)
json.dump(pages, open(sys.argv[2], 'w'))
