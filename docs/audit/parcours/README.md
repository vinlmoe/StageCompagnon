# Tests des parcours sur un serveur de test

Tests de bout en bout des processus de `mod_stage`, `mod_stagesynthesis`, `mod_these` et
`mod_thesesynthesis`, joués dans un navigateur (Playwright, Chromium) sur un Moodle de test où les
quatre modules sont installés. Chaque étape agit par l'interface avec le compte du rôle concerné
(connexion, clics, formulaires, dépôts de fichiers) et vérifie un effet visible. Une étape échoue
aussi quand la page affiche un avertissement PHP ou un message de débogage. Le rapport décrit les
résultats : `docs/audit/test-des-parcours.tex`.

## Site de test

Un répertoire, désigné par la variable `E2E_MT`, contient :

- `moodle-e2e/` : Moodle 4.5 sur PostgreSQL (base `mt_e2e`, utilisateur et mot de passe `moodle`),
  avec les quatre modules copiés dans `mod/` (copie, pas lien symbolique) et dans `config.php` :
  `$CFG->wwwroot = 'http://localhost:8080'`, `$CFG->noemailever = true`,
  `$CFG->forcetimezone = 'Europe/Paris'`, `$CFG->debug = E_ALL & ~E_STRICT`,
  `$CFG->debugdisplay = 1`, `$CFG->noreplyaddress = 'noreply@example.com'` ;
- `data-e2e/` : son moodledata ;
- les sauvegardes de l'état initial : `e2e-<état>.dump` (`pg_dump -Fc`) et `e2e-<état>-data.tgz`
  (archive de `data-e2e/`), où `<état>` vaut `main` ou `branch`.

L'état initial est un site neuf (`install_database.php`, `max_input_vars` à 5000) rempli par les
jeux de données des guides : `docs/guides/captures/seed.php` de ThesisManager, puis
`demo_data.php`, `demo_questions.php` et `demo_placement.php` de ce dépôt. L'état `branch` s'obtient
en remplaçant les modules par une version plus récente puis en lançant `admin/cli/upgrade.php`.

## Lancer

```sh
export E2E_MT=/chemin/vers/le/site/de/test
cd docs/audit/parcours
node run.js --reset --state=branch    # remet le site à zéro, puis joue tous les processus
node run.js stage3 these2             # seulement ces processus, sans remise à zéro
sh reset.sh main                      # remise à zéro seule, depuis l'état main
```

Le serveur web est le serveur intégré de PHP, relancé par `reset.sh`. Une exécution complète dure
environ neuf minutes, remise à zéro comprise ; elle comporte une attente volontaire de deux minutes
et demie, le temps que les vœux d'une thématique se ferment avant la tâche d'appariement.

## Organisation

- `run.js` : lanceur, rapport `out/results.md` et `out/results.json`, captures des échecs dans
  `out/shots/` (le répertoire `out/` n'est pas suivi) ;
- `lib.js` : navigateur, comptes, étapes, contrôle des pages, lecture de la base, tâches en ligne
  de commande, PDF de test ; `stagelib.js` et `theselib.js` : actions propres à chaque module
  (signature tracée à la souris, signature sur place, « Mes signatures ») ;
- `processes/` : un fichier par processus. `stage9_corrections.js` et `these10_corrections.js` ne
  concernent que l'état `branch` ; `stage9` suppose joués `stage1`, `stage2`, `stage3` et `stage8` ;
- `fixtures/` : fichiers d'import, régénérés par `python3 -I fixtures/make_fixtures.py`
  (openpyxl) ; `fill_placement_template.py` remplit le modèle Excel des organismes téléchargé
  depuis la page ;
- `explore.js` : petit outil pour afficher les champs et liens d'une page pendant la mise au point.

Les jetons du maître de stage sont lus en base (`stage_entry.tutortoken`) après la tâche qui les
crée. Les jetons de signature des thèses ne sont conservés que hachés : le test en fait générer un
nouveau en ligne de commande par `\mod_these\local\signaturetokens::request_signature()`, la
fonction qu'appelle le bouton « Envoyer le lien ».
