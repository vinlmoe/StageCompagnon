# Banc d'essai de la signature électronique

Vérifie, dans un navigateur et sur un Moodle de banc, les deux dispositifs ajoutés après la
version 0.7.0 :

- le rythme de relecture des demandes chez Sign.vet : une fois par jour par la tâche planifiée, à
  l'ouverture d'une page de suivi si la demande n'a pas été lue depuis dix minutes, sur-le-champ
  par le bouton « Actualiser » ;
- le réglage du site « Solliciter tous les signataires en même temps ».

Aucun appel n'est fait au service réel. Le faux service des tests du module
(`mod/stage/tests/fixtures/fake_signvet_client.php`) tient lieu de Sign.vet ; `service.php` garde
son état dans le dossier de données de Moodle, pour que les pages web, la tâche planifiée et les
commandes du banc voient le même service. Le banc compte les lectures d'état reçues par ce
service : c'est ce qui prouve qu'une page ou une tâche l'a interrogé, ou non.

Ne jamais monter ce banc sur un site de production : `service.php` y remplacerait Sign.vet.

## Monter le banc

1. Un Moodle 4.5 vide sur PostgreSQL, adresse `http://localhost:8080`, compte `admin` au mot de
   passe `Demo-2026!`, avec `mod/stage` et `mod/stagesynthesis` copiés dans `mod/`.
2. Le jeu de démonstration des guides (voir `docs/guides/captures/README.md`), paquet de langue
   français compris :

   ```sh
   php docs/guides/captures/demo_data.php /chemin/vers/moodle/config.php
   ```

3. Dans le `config.php` du site, avant l'inclusion de `lib/setup.php` :

   ```php
   $CFG->noemailever = true;
   $CFG->noreplyaddress = 'noreply@example.com';
   $CFG->debug = E_ALL;
   $CFG->debugdisplay = 1;
   ```

   et après elle, à la fin du fichier :

   ```php
   if (!defined('ABORT_AFTER_CONFIG')) {
       require_once('/chemin/vers/le/depot/docs/audit/banc-signvet/service.php');
   }
   ```

4. Sign.vet activé sur le site et dans la promotion 2030, puis le serveur web intégré de PHP :

   ```sh
   php docs/audit/banc-signvet/ctl.php /chemin/vers/moodle/config.php setup
   cd /chemin/vers/moodle && php -d max_input_vars=5000 -S localhost:8080
   ```

## Jouer le banc

Playwright et Chromium doivent être installés.

```sh
cd docs/audit/banc-signvet
node run.js /chemin/vers/moodle/config.php
```

Le banc est rejouable : il remet lui-même la convention d'essai (Camille Leroy, Clinique
vétérinaire du Parc) à l'état « éditée » avant chaque série. Il dure environ une minute, écrit son
compte rendu dans `out/results.md` et deux captures dans `out/` (répertoire non suivi), et rend un
code de sortie non nul si une vérification échoue. Une page qui affiche un avertissement PHP ou un
message de débogage est un échec.

## Ce qui est vérifié

Série A, relecture (réglage décoché) :

- la tâche planifiée ne lit pas une demande lue à l'instant, il y a 3 heures ou il y a 23 heures,
  et la lit quand la dernière lecture a 25 heures ;
- les pages de suivi de la DEVE, de l'étudiant, de l'enseignant référent et du maître de stage
  (jeton, sans compte) lisent la demande à l'ouverture si elle n'a pas été lue depuis dix minutes,
  et pas au rechargement qui suit ; la signature apparaît dès ce chargement ;
- « Actualiser » lit toujours ; un autre étudiant ou un jeton inconnu ne déclenchent aucune
  lecture ; service en panne, la page s'affiche avec l'état connu ;
- la dernière signature des parties, vue à l'ouverture de la page, fait partir l'étape 2 ; la
  signature de l'établissement marque la convention signée.

Série B, tous les signataires en même temps :

- la case se coche dans les réglages du module ; la page d'envoi annonce le circuit ;
- l'envoi crée une seule demande à cinq signataires, établissement compris, qui peut signer le
  premier ; la convention est signée quand tous ont signé, sans étape 2, même si le réglage a été
  décoché entre-temps ;
- établissement et enseignant référent à la même adresse ne font qu'un signataire ;
- après un refus, seul un nouvel envoi à tous est proposé ; réglage décoché, l'envoi suivant
  reprend le circuit en deux étapes ;
- le rappel à l'étudiant ne dit « l'établissement signe en dernier » que dans le circuit en deux
  étapes.

`ctl.php` sert aussi à la main (signer, refuser, vieillir la dernière lecture, provoquer une panne,
lancer la tâche) : ses commandes sont décrites en tête du fichier.
