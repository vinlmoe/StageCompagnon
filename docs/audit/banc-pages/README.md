# Banc de mesure des pages

Mesure, sur un vrai Moodle, ce que coûte chaque page de `mod_stage` et de `mod_stagesynthesis`
(requêtes SQL, durée, mémoire), et vérifie qu'une modification du code laisse leur contenu
inchangé. Il a servi à la version `2026120900` (lectures de fichiers groupées dans les listes).

Environnement : Moodle 4.5, PHP 8.3, PostgreSQL 16, les deux modules **copiés** dans `mod/`,
`$CFG->noemailever = true`.

## Données

```bash
export MOODLE_CONFIG=/chemin/vers/moodle/config.php
php setup.php 300     # promotion de 300 étudiants, 1 800 stages à tous les états ; écrit site.json
php enrich.php        # conventions signées, rapports, demandes Sign.vet, responsables, questionnaires
```

Comptes créés : `deve<tag>` (`Deve1!xx`), `t<tag>_1..20` (`Ens1!xxx`), `s<tag>_1..N` (`Etud1!xx`).

## Mesure

`journal.php` s'inclut dans `config.php` (voir son en-tête) : chaque page servie ajoute une ligne
à `QLOGFILE`, avec les requêtes répétées, signe d'une lecture ligne par ligne.

```bash
QLOGFILE=$PWD/qlog.jsonl PHP_CLI_SERVER_WORKERS=4 php -d max_input_vars=5000 \
  -d opcache.enable_cli=1 -S localhost:8000 -t /chemin/vers/moodle &
python3 crawl.py site.json avant.json     # 57 pages : DEVE, enseignant référent, étudiant
python3 summ.py qlog.jsonl                # requêtes, durée, mémoire et requêtes répétées par page
```

## Comparaison avant/après

Rejouer le parcours sur le code modifié (autre journal, autre fichier de pages), puis :

```bash
python3 summ.py avant.jsonl apres.jsonl   # pages dont le nombre de requêtes change
python3 cmp.py avant.json apres.json      # contenu principal de chaque page, identique ou non
```

`cmp.py` neutralise ce qui change d'une requête à l'autre (clés de session, identifiants
aléatoires, heure des sélecteurs de date). Les téléchargements (classeur, PDF) ne sont pas
comparés.

## Résultats de la version 2026120900

Promotion de 300 étudiants et 1 800 stages, page de 40 lignes, second passage. Une page Moodle
vide coûte déjà 38 requêtes et 80 ms environ.

| Page | Requêtes avant | Requêtes après |
|---|---|---|
| `conventions.php` | 125 | 46 |
| `register.php` | 103 | 48 |
| `theme_stages.php` | 85 | 46 |
| `teacher.php` | 66 | 51 |
| `stagesynthesis/entries.php` | 65 | 51 |
| `student_register.php` | 54 | 42 |
| `view.php` (étudiant) | 58 | 52 |
| `dashboard.php?studentid=` | 59 | 53 |
| `themes.php` | 49 | 42 |
| `notifications.php` | 48 | 39 |

Contenu identique sur les 53 pages HTML du parcours ; suites PHPUnit : 429 tests pour `mod_stage`
(424 avant, plus `batch_loading_test`), 9 pour `mod_stagesynthesis`.

Ce qui n'a pas été modifié, faute de gain possible dans le module : l'export Excel (2,6 s pour
1 800 stages et 18 000 réponses, pour 49 requêtes), dont 1,1 s passe dans la compression du
classeur par OpenSpout et le reste dans l'écriture des cellules.
