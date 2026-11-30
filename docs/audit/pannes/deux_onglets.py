"""Deux onglets : prévisualisation du classeur A, puis du classeur B, puis « Confirmer » dans le premier."""
import openpyxl, json, re, sys, subprocess
from flows import *
site = json.load(open(sys.argv[1])); tag = site['tag']; d = f'files-{tag}'
wb = openpyxl.load_workbook(f'{d}/historical.xlsx'); ws = wb.active
ws.delete_rows(ws.max_row // 2, ws.max_row); wb.save(f'{d}/historical_B.xlsx')
s = login(f'deve{tag}_1', 'Deve1!xx'); url = f"/mod/stage/import_historical.php?id={site['cmid']}"
ep = theme_id(site['stageid'], 'NAC')
count = lambda: int(subprocess.run(['psql', '-h', 'localhost', '-U', 'moodle', '-d', 'moodle', '-tAc',
    f"select count(*) from mdl_stage_entry where stageid={site['stageid']}"], capture_output=True, text=True).stdout.strip())
def preview(path):
    with open(path, 'rb') as f:
        r, dt, errs = page_post(s, url, {'previewimport': 1, 'epthemeid': ep}, files={'xlsxfile': f})
    n = re.findall(r'(\d+) (?:stage|internship)', re.sub(r'<[^>]+>|\s+', ' ', r.text))
    return r, (n[0] if n else '?')
ra, na = preview(f'{d}/historical.xlsx'); print('onglet 1, classeur A :', na, 'stages annoncés')
rb, nb = preview(f'{d}/historical_B.xlsx'); print('onglet 2, classeur B :', nb, 'stages annoncés')
def confirm(r, label):
    before = count()
    r2, dt, errs = page_post(s, url, {'confirmimport': 1, 'previewid': preview_id(r.text)})
    al = re.findall(r'class="alert[^"]*"[^>]*>(.*?)</div>', r2.text, re.S)
    print(label, ':', count() - before, 'stages créés ;', [re.sub(r'<[^>]+>|\s+', ' ', a).strip()[:110] for a in al][:1], errs)
confirm(ra, 'onglet 1, « Confirmer »')
confirm(rb, 'onglet 2, « Confirmer »')
