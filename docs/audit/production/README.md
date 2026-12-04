# Analyse et tests avant mise en production

Outils du rapport `docs/audit/analyse-avant-production.tex` (version `2026120209`). Ils se jouent
sur un Moodle de test (4.5, PostgreSQL), jamais sur la production.

- `production_review_repro_test.php` : reproductions des défauts majeurs S1 à S4 et I1 du rapport.
  **Un test qui réussit atteste que le défaut est présent** ; une fois le défaut corrigé, le test
  correspondant échoue et doit être retiré ou retourné en test de non-régression. Le fichier ne
  fait pas partie de la suite du module :

  ```sh
  cp docs/audit/production/production_review_repro_test.php <moodle>/mod/stage/tests/
  cd <moodle> && vendor/bin/phpunit --testdox mod/stage/tests/production_review_repro_test.php
  ```

- `upgrade_paths.sh` : installe les modules dans d'anciennes versions sur un Moodle nu, les peuple
  avec le jeu de démonstration quand le commit le fournit, les met à niveau vers la version
  courante et compare colonnes et index à ceux d'une installation neuve. L'origine `HEAD`, à
  donner en premier, produit le schéma de référence.

  ```sh
  docs/audit/production/upgrade_paths.sh "$PWD" <moodle nu> <base modèle> <moodledata modèle> <sortie> \
      HEAD 2630fb6 29b2f6f 10f5c78 05e0e1f cd17424 b6c4d4a 81c546f 373e3ed c397779 7d3d362
  ```

  Le Moodle nu est installé sans les deux modules ; son `config.php` désigne la base modèle et le
  dossier de données modèle, que le script copie pour chaque origine (PostgreSQL local, compte
  `postgres` sans mot de passe).

- `signvet_pages.js` : ouvre dans Chromium les pages de la signature électronique avec chaque
  rôle, sur le site de test des parcours (`docs/audit/parcours/README.md`) complété par
  `php docs/guides/captures/demo_signvet.php <config.php> parties`.

Les parcours eux-mêmes sont ceux de `docs/audit/parcours` (`node run.js --reset --state=branch
stage`). Sans les modules de thèse, créer deux activités quelconques avant `demo_data.php` : les
scripts attendent les activités de stage aux identifiants 3, 4 et 6, et la synthèse au 5.
