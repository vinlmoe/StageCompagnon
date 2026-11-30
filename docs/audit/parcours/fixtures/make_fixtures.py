#!/usr/bin/env python3
"""Fichiers de test des imports (CSV, XLSX, JSON), régénérables : python3 -I fixtures/make_fixtures.py

Les adresses et noms sont ceux des jeux de données des guides (demo_data.php côté stages,
seed.php côté thèses). Les classeurs XLSX sont écrits avec openpyxl.
"""
import os
import openpyxl

HERE = os.path.dirname(os.path.abspath(__file__))
S = os.path.join(HERE, 'stage')
T = os.path.join(HERE, 'these')
os.makedirs(S, exist_ok=True)
os.makedirs(T, exist_ok=True)


def write(path, text):
    with open(path, 'w', encoding='utf-8', newline='') as f:
        f.write(text)


def xlsx(path, sheets):
    wb = openpyxl.Workbook()
    wb.remove(wb.active)
    for name, rows in sheets.items():
        ws = wb.create_sheet(name)
        for r in rows:
            ws.append(r)
    wb.save(path)


# ------------------------------------------------------------------ mod_stage
# import.php : email;theme;structure;datestart;dateend;duration;studyyear
write(os.path.join(S, 'stages_ok.csv'),
      'email;theme;structure;datestart;dateend;duration;studyyear\n'
      'hroux@env-demo.example.com;Thème libre;Import E2E Refuge du Pilat;2027-04-05;2027-04-09;5;5\n'
      'mbonnet@env-demo.example.com;Thème libre;Import E2E Ferme pédagogique;12/04/2027;16/04/2027;5;5\n')
write(os.path.join(S, 'stages_erreurs.csv'),
      'email;theme;structure;datestart;dateend;duration;studyyear\n'
      'lgirard@env-demo.example.com;Thème libre;Import E2E Ligne valide;2027-05-03;2027-05-07;5;5\n'
      'inconnu@example.com;Thème libre;Import E2E Adresse inconnue;2027-05-03;2027-05-07;5;5\n'
      'nlambert@env-demo.example.com;Thème libre;Import E2E Date invalide;2027-02-31;2027-13-07;5;5\n')

# Version corrigée (recoupements, stages annulés) : lignes correspondant à un stage annulé et lignes
# qui se recoupent dans le même fichier.
write(os.path.join(S, 'stages_annule.csv'),
      'email;theme;structure;datestart;dateend;duration;studyyear\n'
      'efournier@env-demo.example.com;Thème libre;Ferme E2E annulée;2027-07-05;2027-07-09;5;5\n')
write(os.path.join(S, 'stages_recoupement.csv'),
      'email;theme;structure;datestart;dateend;duration;studyyear\n'
      'nlambert@env-demo.example.com;Thème libre;Recoupement E2E Organisme A;2027-06-07;2027-06-11;5;5\n'
      'nlambert@env-demo.example.com;Thème libre;Recoupement E2E Organisme B;2027-06-09;2027-06-15;5;5\n')
write(os.path.join(S, 'stagevet_annule.csv'),
      'Email étudiant;Thème;Organisme;Début stage;Fin stage;Jours effectifs\n'
      'mbonnet@env-demo.example.com;Animaux de production;GAEC des Trois Vallons;02/02/2026;13/02/2026;10\n')

# import_stagevet.php : en-têtes de l'export StageVet.
write(os.path.join(S, 'stagevet_ok.csv'),
      'Email étudiant;Thème;Organisme;Début stage;Fin stage;Jours effectifs\n'
      'tpetit@env-demo.example.com;Thème libre;StageVet E2E Clinique du Mont;01/06/2027;12/06/2027;10\n')
write(os.path.join(S, 'stagevet_erreurs.csv'),
      'Email étudiant;Thème;Organisme;Début stage;Fin stage;Jours effectifs\n'
      'cleroy@env-demo.example.com;Thème libre;StageVet E2E Ligne valide;07/06/2027;11/06/2027;5\n'
      'cleroy@env-demo.example.com;Thème libre;StageVet E2E Sans dates;pas de date;;5\n'
      'efournier@env-demo.example.com;Thématique inexistante;StageVet E2E Thème inconnu;07/06/2027;11/06/2027;5\n')

# import_historical.php : feuille « Stages - validation ER », colonne Email ajoutée ligne 2.
head1 = [None, None, None, None, None, 'Thème libre', None, None, None]
head2 = ['NOM', 'Prénom', 'Email', 'NOM', 'Prénom', 'Lieu et date', 'Validation par l’ER', 'Durée (en jours)', 'Année d’études']
xlsx(os.path.join(S, 'historique_ok.xlsx'), {'Stages - validation ER': [
    head1, head2,
    ['MOREAU', 'Léa', 'lmoreau@env-demo.example.com', 'DURAND', 'Paul', '10 au 14/04/2023 Historique E2E Clinique A', 1, 5, 2],
    ['PETIT', 'Thomas', 'tpetit@env-demo.example.com', 'DURAND', 'Paul', '03/07/2023 - 07/07/2023 Historique E2E Ferme B', 'oui', 5, 2],
]})
xlsx(os.path.join(S, 'historique_erreurs.xlsx'), {'Stages - validation ER': [
    head1, head2,
    ['ROUX', 'Hugo', 'hroux@env-demo.example.com', 'DURAND', 'Paul', '10 au 14/04/2023 Historique E2E Ligne valide', 1, 5, 2],
    ['INCONNU', 'Jean', 'inconnu@example.com', '', '', '10 au 14/04/2023 Historique E2E Adresse inconnue', 1, 5, 2],
    ['BONNET', 'Manon', 'mbonnet@env-demo.example.com', '', '', 'Historique E2E sans date lisible', 1, 5, 2],
]})

# study_mobility_import.php : Email, Lieu, Mobilité d'études.
xlsx(os.path.join(S, 'mobilites_ok.xlsx'), {'Mobilités': [
    ['Email', 'Lieu', "Mobilité d'études"],
    ['cleroy@env-demo.example.com', 'Université de Liège (Belgique)', 'oui'],
    ['tpetit@env-demo.example.com', 'Universidad de Zaragoza (Espagne)', 'oui'],
]})
xlsx(os.path.join(S, 'mobilites_erreurs.xlsx'), {'Mobilités': [
    ['Email', 'Lieu', "Mobilité d'études"],
    ['lmoreau@env-demo.example.com', 'Université de Gand (Belgique)', 'oui'],
    ['inconnu@example.com', 'Université inconnue', 'oui'],
    ['hroux@env-demo.example.com', '', 'oui'],
    ['nlambert@env-demo.example.com', 'Université de Berne', 'peut-être'],
]})

# teachers_import.php : studentemail;teacher1email;teacher2email
write(os.path.join(S, 'referents_ok.csv'),
      'studentemail;teacher1email;teacher2email\n'
      'efournier@env-demo.example.com;jbernard@env-demo.example.com;\n'
      'nlambert@env-demo.example.com;pdurand@env-demo.example.com;jbernard@env-demo.example.com\n')
write(os.path.join(S, 'referents_erreurs.csv'),
      'studentemail;teacher1email;teacher2email\n'
      'mbonnet@env-demo.example.com;pdurand@env-demo.example.com;\n'
      'lgirard@env-demo.example.com;inconnu@example.com;\n'
      'personne@example.com;jbernard@env-demo.example.com;\n')

# placement_import.php : le classeur valide est construit à partir du modèle téléchargé (voir
# fill_placement_template.py) ; celui-ci est le classeur en erreur, aux intitulés du modèle.
xlsx(os.path.join(S, 'organismes_erreurs.xlsx'), {'Organismes': [
    ['Organisme', 'Places', 'SIRET', 'Courriel du tuteur', 'Début', 'Fin'],
    ['Import E2E Organisme valide', 2, '', '', '', ''],
    ['Import E2E SIRET faux', 1, '12345', '', '', ''],
    ['Import E2E Courriel faux', 1, '', 'pas-une-adresse', '', ''],
    ['Import E2E Dates fausses', 1, '', '', '31/02/2027', '12/01/2027'],
    ['', 3, '', '', '', ''],
]})

# ------------------------------------------------------------------ mod_these
# Comptes supplémentaires (Thèses 7, pagination) : outil d'import d'utilisateurs de Moodle (CLI).
rows = ['username,password,firstname,lastname,email,course1,role1']
for i in range(1, 41):
    rows.append(f'e2epag{i:02d},Test1234!,Étudiant{i:02d},Pagination,e2epag{i:02d}@example.org,THESES,student')
write(os.path.join(T, 'utilisateurs_pagination.csv'), '\n'.join(rows) + '\n')

# import.php : dossiers (student, title...). 40 dossiers dont le titre contient une parenthèse.
rows = ['student;title;keywords;director;status']
for i in range(1, 41):
    rows.append(f'e2epag{i:02d};Étude (pilote) de pagination n° {i:02d};e2e, pagination;hdurand;active')
write(os.path.join(T, 'dossiers_pagination.csv'), '\n'.join(rows) + '\n')
# Comptes sans dossier pour l'import de dossiers (processus « Imports » des thèses).
write(os.path.join(T, 'utilisateurs_import.csv'),
      'username,password,firstname,lastname,email,course1,role1\n'
      'e2eimp1,Test1234!,Iris,Importée,e2eimp1@example.org,THESES,student\n'
      'e2eimp2,Test1234!,Ivan,Importé,e2eimp2@example.org,THESES,student\n'
      'e2eimp3,Test1234!,Inès,Importée,e2eimp3@example.org,THESES,student\n')
write(os.path.join(T, 'dossiers_ok.csv'),
      'student;title;titleen;summary;keywords;director;devenumber;status;defensedate;defenselocation;mention\n'
      'e2eimp1;Import E2E : soutenue avec corrections;Imported thesis;Résumé importé.;import, e2e;mleroy;2025-901;corrections;12/06/2025 10:30;Amphithéâtre Bourgelat;très honorable\n')
write(os.path.join(T, 'dossiers_erreurs.csv'),
      'student;title;director;status;defensedate;mention\n'
      'lucas;Import E2E : déjà un dossier;hdurand;active;;\n'
      'personne;Import E2E : étudiant inconnu;hdurand;active;;\n'
      'e2eimp2;;hdurand;active;;\n'
      'e2eimp2;Import E2E : date illisible;hdurand;closed;32/13/2025;\n'
      'e2eimp3;Import E2E : mention inconnue;hdurand;closed;12/06/2025;passable\n')

# a6import.php : etudiant, date, ecole, defv, ecole defv.
write(os.path.join(T, 'a6_ok.csv'),
      'etudiant;date;ecole;defv;ecole defv\n'
      'zoe;03/07/2026;Lyon;01/07/2026;Lyon\n'
      'ines@example.org;non;;02/07/2026;Alfort\n')
write(os.path.join(T, 'a6_erreurs.csv'),
      'etudiant;date;ecole;defv;ecole defv\n'
      'jules;04/07/2026;Lyon;;\n'
      'personne;03/07/2026;Lyon;;\n'
      'hugo;31/02/2026;Lyon;;\n'
      'nathan;03/07/2026;Paris;;\n')

# Annuaire du jury (jurors.php) : title, lastname, firstname, email, status, institution, discipline.
write(os.path.join(T, 'jury_ok.csv'),
      'title;lastname;firstname;email;status;institution;discipline\n'
      'Pr;MARTINEAU;Claire;cmartineau@example.org;pr;VetAgro Sup;Parasitologie\n'
      'Dr;CURIE;Marie;curie@example.org;mcfhdr;Oniris Nantes;Imagerie\n')
write(os.path.join(T, 'jury_erreurs.csv'),
      'title;lastname;firstname;email;status;institution\n'
      'Dr;VALIDE;Paul;pvalide@example.org;mcf;VetAgro Sup\n'
      'Mme;TITRE;Faux;titre@example.org;mcf;VetAgro Sup\n'
      'Dr;STATUT;Faux;statut@example.org;doyen;VetAgro Sup\n'
      'Dr;ADRESSE;Fausse;pas-une-adresse;mcf;VetAgro Sup\n')

# Transfert des paramètres : fichier JSON invalide (le valide est exporté par le test).
write(os.path.join(T, 'parametres_invalide.json'), '{"format": "pas un export de parametres", "groups": [}\n')
print('fixtures écrites dans', HERE)
