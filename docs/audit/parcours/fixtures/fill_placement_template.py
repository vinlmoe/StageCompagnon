#!/usr/bin/env python3
"""Complète le modèle Excel téléchargé depuis « Importer des organismes (Excel) » :
python3 -I fill_placement_template.py modele.xlsx sortie.xlsx

Ajoute un organisme (nom, places, SIRET, période) en reprenant les intitulés du modèle, et modifie
le nombre de places du premier organisme déjà proposé. Affiche les intitulés trouvés.
"""
import sys
import openpyxl

src, dst = sys.argv[1], sys.argv[2]
wb = openpyxl.load_workbook(src)
ws = wb.worksheets[0]
headers = [str(c.value or '').strip() for c in ws[1]]
print('INTITULES=' + ' | '.join(headers))


def col(*names):
    for i, h in enumerate(headers):
        if h.lower() in [n.lower() for n in names]:
            return i
    return None


row = [None] * len(headers)
values = {
    ('Organisme', 'Structure d\'accueil', 'Nom'): 'Import E2E Clinique du modèle',
    ('Places', 'Nombre de places'): 2,
    ('SIRET', 'Numéro SIRET'): '73282932000074',
    ('Lieu', 'Lieu du stage'): 'Villefranche-sur-Saône',
    ('Début', 'Date de début'): '01/03/2027',
    ('Fin', 'Date de fin'): '12/03/2027',
}
for names, value in values.items():
    i = col(*names)
    if i is not None:
        row[i] = value
# Le SIRET de l'exemple est déjà celui du GAEC des Monts : il ferait correspondre la ligne à cet
# organisme. Le nouvel organisme garde un SIRET vide.
si = col('SIRET', 'Numéro SIRET')
if si is not None:
    row[si] = None
ws.append(row)
# Organisme existant : une place de plus sur la première ligne de données.
pl = col('Places', 'Nombre de places')
if ws.max_row >= 3 and pl is not None:
    cell = ws.cell(row=2, column=pl + 1)
    try:
        cell.value = int(cell.value or 0) + 1
    except ValueError:
        pass
    print('MODIFIE=' + str(ws.cell(row=2, column=(col('Organisme', 'Structure d\'accueil', 'Nom') or 0) + 1).value) + ';' + str(cell.value))
wb.save(dst)
