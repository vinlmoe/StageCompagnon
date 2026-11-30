# Banc d'injection de pannes de mod_stage

Scripts du test décrit dans `../test-de-pannes.tex` : chaque procédure est arrêtée à chacune de ses
écritures en base, puis l'état laissé est comparé à l'état de départ. Ils tournent contre un vrai
Moodle 4.5 (PostgreSQL 16) où `mod/stage` et `mod/stagesynthesis` sont **copiés**, avec les jeux de
données du banc de concurrence (`../concurrence/`).

**Jamais sur un site réel** : le pilote arrête des requêtes en plein milieu, c'est son objet.

## Pilote

`faulty_native_moodle_database.php` étend le pilote PostgreSQL de Moodle. Il compte les écritures
(`INSERT`, `UPDATE`, `DELETE`, hors tables de session, de journal et de configuration), note pour
chacune si une transaction est ouverte, et peut arrêter le processus juste avant la k-ième.

```bash
cp faulty_native_moodle_database.php <moodle>/lib/dml/
# config.php du Moodle de test : $CFG->dbtype = 'faulty';
```

Sans réglage, il se comporte comme le pilote d'origine.

- **Ligne de commande** : variables `FAULT_AT=k`, `FAULT_MODE=kill|exit|throw`,
  `FAULT_TRACE=fichier.jsonl`, ou `faulty_native_moodle_database::arm(k, mode)` dans un script.
  `kill` : `SIGKILL` (processus tué, coupure de courant) ; `exit` : fin du script, fonctions d'arrêt
  de Moodle exécutées (délai d'exécution ou mémoire dépassés) ; `throw` : erreur d'écriture de la
  base, que le code appelant peut attraper.
- **Web** : le fichier `<dataroot>/fault.json`
  (`{"match": "/mod/stage/register.php", "at": 2, "mode": "exit", "post": true}`) est consommé par
  la première requête qui correspond ; il est renommé `fault.json.used`.
- **Trace** : tant que `<dataroot>/fault-trace.on` existe, chaque écriture des pages de `/mod/`
  est ajoutée à `<dataroot>/fault-trace.jsonl` (requête, table, transaction ouverte ou non).

## Carte des écritures

- `analyse_web.py fault-trace.jsonl` : pages dont les écritures dans les tables du module se font en
  plusieurs temps (plusieurs transactions, ou des écritures hors transaction). La trace du rapport
  vient des parcours de `../parcours/` rejoués avec la trace activée.
- `static_scan.php mod/stage mod/stagesynthesis` : fonctions qui font au moins deux écritures sans
  ouvrir de transaction. Ce sont des candidats : il reste à remonter leurs appelants.

## Coupures

Variables : `MOODLE_CONFIG` (chemin de `config.php`) et `MOODLE_DATAROOT`. Les scripts Python
reprennent les sessions et les actions de `../concurrence/actors.py` : copier ici `web.py` et
`actorslib.py`, et écrire dans `cutlib.py` le début de `actors.py`, jusqu'à la ligne
`ACTIONS = [` exclue. Le serveur web est celui du banc de concurrence.

- `stage_cut.py actors-<tag>.json <dataroot>` : les treize actions du circuit du stage
  (auto-évaluation, jours effectifs, avis et refus de l'enseignant, maître de stage, validation,
  refus, contournement, annulation et réinitialisation par la DEVE). Chacune est coupée à sa
  première écriture, puis à la deuxième, etc., chaque fois sur un stage neuf amené à l'état voulu.
  `CUT_MODE=throw` remplace l'arrêt du script par une erreur de la base. Sortie : une ligne par
  coupure, `PARTIEL` quand le stage a changé alors que la procédure n'est pas allée au bout.
- `reg_cut.py actors-<tag>.json` : enregistrement d'un stage par la DEVE (`register.php`, deux
  plages, type « complémentaire », dispense de convention), coupé à chaque écriture, puis renvoi du
  même formulaire.
- `reset_cut.py actors-<tag>.json` : réinitialisation coupée sur un stage à questionnaires, puis ce
  qu'affichent les pages de l'enseignant et de la DEVE.
- `deux_onglets.py site-<tag>.json` : prévisualisation d'un classeur historique, puis d'un second, puis
  « Confirmer » dans le premier onglet et dans le second (à lancer depuis le banc de concurrence, après
  `genhist.php`).
- `reset_cours.php site-<tag>.json <k>` : réinitialisation du cours (`stage_reset_userdata()`) tuée
  à la k-ième écriture ; `state` à la place de `<k>` affiche l'état.
- Imports et lots : `FAULT_AT=k FAULT_MODE=kill php ../concurrence/worker.php site.json <scénario>`
  puis `php ../concurrence/check.php site.json`.

## Journaux

`logs/` garde les sorties des campagnes du rapport : `parcours-trace.jsonl` (écritures des pages de
`mod_stage` pendant les parcours), `circuit-arret.txt` et `circuit-erreur-base.txt` (coupures du
circuit du stage, par arrêt du script puis par erreur de la base), `charge-1200x96.json` et
`charge-1200x96-invariants.json` (vague de `../organismes/load.py` à 1 200 étudiants et 96 clients
sur le code corrigé, et ses invariants).
