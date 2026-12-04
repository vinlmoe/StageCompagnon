# Gestion des stages (mod_stage)

Module d'activité Moodle pour le suivi des stages étudiants : enregistrement
des stages, génération et suivi des conventions, auto-évaluation par
l'étudiant, évaluation par l'enseignant référent et validation finale par la
scolarité (DEVE).

- **Prérequis** : Moodle 4.3 ou supérieur, PHP 8.0+.
- **Dépendance incluse** : FPDI 2.6.8 (MIT), dans `thirdparty/vendor`, utilisée
  pour l'assemblage des conventions PDF.

## 1. Installation

Copier le dossier `mod/stage` dans `<moodle>/mod/stage`, puis lancer la mise à
jour de la base :

```bash
php admin/cli/upgrade.php
```

Ou, depuis l'interface, se connecter en administrateur : Moodle détecte le
plugin et propose de l'installer. Vérifier ensuite sa présence dans
**Administration du site > Plugins > Activités**.

**Fuseau horaire.** Les dates de stage sont des jours, enregistrés à minuit du
fuseau de la personne qui les saisit. Pour qu'un stage ait les mêmes dates et la
même durée pour tous, réglez *Administration du site > Lieu > Réglages du lieu >
Imposer le fuseau horaire* (`forcetimezone`) sur le fuseau de l'établissement.
Tant que ce réglage laisse chacun choisir son fuseau, la page des réglages du
plugin l'affiche en avertissement.

**Cron.** L'envoi des conventions en signature électronique, les relances,
l'appariement des organismes proposés et les courriels en file dépendent du cron
de Moodle : vérifier qu'il tourne chaque minute.

Si vous reconstruisez le dossier `thirdparty` vous-même :

```bash
cd mod/stage/thirdparty && composer require setasign/fpdi:^2.6
```

Sans cette librairie, toutes les autres fonctions restent utilisables : seule
la génération des conventions affiche un message d'erreur explicite.

## 2. Rôles et capacités

Le module s'appuie sur les archétypes de rôles Moodle standard
(voir `db/access.php`) :

| Rôle Moodle | Rôle fonctionnel | Droits dans l'activité |
|---|---|---|
| Étudiant (`student`) | Étudiant | Consulter ses stages, demander une convention, s'auto-évaluer |
| Enseignant non-éditeur (`teacher`) | Enseignant référent | Évaluer les stages des étudiants qui lui sont attribués |
| Enseignant (`editingteacher`) | Personnel DEVE | Enregistrer les stages et gérer les thématiques, conventions, référents et validations finales |
| Manager (`manager`) | Administration | Tous les droits sur l'activité |

La DEVE correspond directement au rôle Moodle standard « Enseignant »
(`editingteacher`). Les autres enseignants utilisent le rôle « Enseignant non
éditeur » (`teacher`). Aucun rôle Moodle « DEVE » spécifique ne doit être créé.

Capacités définies par le module, et archétypes qui les reçoivent par défaut :

| Capacité | Objet | Archétypes |
|---|---|---|
| `mod/stage:addinstance` | Ajouter l'activité à un cours | `editingteacher`, `manager` |
| `mod/stage:view` | Voir l'activité | `student`, `teacher`, `editingteacher`, `manager` |
| `mod/stage:submit` | Demander une convention, s'auto-évaluer | `student` |
| `mod/stage:evaluateteacher` | Évaluer en référent, valider une demande, suivre une thématique | `teacher`, `editingteacher` |
| `mod/stage:registerstages` | Enregistrer, importer, transférer, supprimer des stages ; traiter les conventions | `editingteacher`, `manager` |
| `mod/stage:managethemes` | Thématiques, listes d'évaluation, gabarits, courriels | `editingteacher`, `manager` |
| `mod/stage:validatedeve` | Validation finale, mobilités, relance du maître de stage | `editingteacher`, `manager` |
| `mod/stage:viewall` | Consulter et exporter tous les stages | `editingteacher`, `manager` |
| `mod/stage:manageteachers` | Attribuer les enseignants référents | `editingteacher`, `manager` |

### Navigation

La DEVE et les enseignants référents arrivent directement sur le **tableau de
pilotage** ; la page « Mes stages » est réservée aux étudiants. Une barre de
liens commune donne accès, selon les capacités, à : Enregistrer des stages,
Conventions, Validation DEVE, Validation enseignant, Pilotage, Export Excel et
**Administration** (thématiques, gabarits de convention, référents, import
depuis un autre cours).

## 3. Mise en place d'un cours

1. Créer un cours dédié (par exemple « Stages – 5<sup>e</sup> année »).
2. Y inscrire les étudiants, les enseignants référents et les personnels DEVE
   avec les rôles du tableau ci-dessus.
3. Ajouter une activité **Gestion des stages**.

Pour un nouveau cours reprenant une configuration existante, utiliser
**Administration > Importer depuis un autre cours** : copie les thématiques
(avec les listes d'évaluation qu'elles utilisent, chacune copiée une seule
fois et toujours choisie par les mêmes thématiques), les gabarits de convention (avec leur PDF), les logos et les informations
d'établissement d'une autre instance du module. Seules les instances où vous
pouvez gérer les thématiques sont proposées comme source. Thématiques et
gabarits s'ajoutent à l'existant ; logos et informations d'établissement le
remplacent.

## 4. Thématiques

Depuis **Administration > Gérer les thématiques** :

- **Ajouter une thématique** pour chaque type de stage possible, avec son
  année d'étude, son caractère obligatoire et sa durée requise.
- Le tableau permet de modifier en masse le caractère obligatoire, la durée et
  l'année d'étude de toutes les lignes en une seule soumission.
- La colonne **Visible** est un interrupteur : une thématique désactivée n'est
  plus proposée à l'enregistrement d'un stage, mais reste visible ici et sur
  les stages déjà enregistrés dessus.
- **Gérer la thématique** (bouton par ligne, ou clic sur son nom) ouvre une
  page unique qui réunit tous les volets de la thématique, modifiables et
  enregistrés en une seule fois, sans navigation entre pages :
  - **Paramètres généraux** : nom, description, années, caractère obligatoire,
    visibilité, évaluation par le maître de stage, rapport de stage ;
  - **Durée requise** : durée unique, ou durée par année d'étude (seules les
    années de la plage choisie sont proposées) ;
  - **Enseignants responsables** : sélection avec recherche ;
  - **Objectifs de stage** : documents et check-list (voir ci-dessous), dont
    les éléments s'éditent directement en ligne ;
  - **Listes d'évaluation** : pour chaque formulaire (auto-évaluation de
    l'étudiant, évaluation de l'enseignant référent, du maître de stage), le
    choix de la liste de questions utilisée, avec un lien « Éditer la liste ».
    Le bouton « Nouvelle liste » enregistre d'abord la thématique (rien de la
    saisie en cours n'est perdu), ouvre la création d'une liste de ce type, puis
    revient à la thématique avec la nouvelle liste déjà choisie. Sans liste, le
    formulaire se réduit à un commentaire libre.

  Un sélecteur en haut de page permet de passer directement à une autre
  thématique, et « Enregistrer et revenir à la liste » ramène au tableau.

### Listes d'évaluation

**Administration > Listes d'évaluation** regroupe les questionnaires de
l'activité. Une liste a un nom et un formulaire de destination (questionnaire de demande
de stage, étudiant, enseignant référent ou maître de stage), fixé à sa
création ; elle s'édite sur
sa propre page : questions à choix multiples ou à commentaire libre, modifiées
directement dans la page (une ligne vide crée une question), version anglaise
pour les questions du maître de stage, et reprise de questions d'autres listes
du même formulaire. Une même liste peut servir à plusieurs thématiques, et une
question peut figurer dans plusieurs listes : sa modification vaut alors pour
toutes, ce que la page signale. Retirer d'une liste une question qui ne figure
dans aucune autre la supprime avec ses réponses ; une liste dont les questions
ont déjà reçu des réponses ne peut pas être supprimée.

Le **questionnaire de demande de stage** est rempli par l'étudiant avec sa
demande de convention, avant le stage : il complète les informations de la
convention par celles que la thématique juge utiles pour accepter le stage
(motivation, activités prévues, encadrement...). Ses réponses obligatoires sont
contrôlées côté serveur ; elles sont présentées à ceux qui valident la demande
(voir § 7), à la DEVE et dans le détail du stage.

À la mise à jour du plugin, les questions déjà rattachées aux thématiques sont
regroupées en listes (une par thématique et par formulaire, partagée entre les
thématiques qui avaient exactement les mêmes questions), sans perte de réponse.

### Objectifs et prérequis de stage

Depuis **Gérer les thématiques > Gérer la thématique**, chaque thématique reçoit
ses objectifs et ses prérequis, en deux volets complémentaires :

- **Documents d'objectifs** : un ou plusieurs fichiers décrivant ce qui est
  attendu du stage. Ils sont téléchargeables par l'étudiant et les enseignants
  depuis la page de synthèse (« Mes stages » pour l'étudiant, situation
  détaillée d'un étudiant pour la DEVE et l'enseignant référent), et par le
  maître de stage depuis la page d'évaluation qu'il ouvre avec son jeton.
- **Check-list des prérequis** : une liste de prérequis que l'étudiant renseigne
  au moment de sa demande de convention. Pour chaque prérequis, il coche la case
  s'il le remplit, ou la laisse décochée et explique
  pourquoi dans le champ libre qui l'accompagne — cette explication est alors
  obligatoire.

La check-list **ne figure pas dans la convention de stage**. Elle reste attachée
au stage : elle est consultable dans le détail de la saisie, et la DEVE comme
l'enseignant référent de l'étudiant peuvent la corriger après coup depuis cette
même page. Les documents et la check-list suivent la thématique lors d'un import
depuis un autre cours, comme lors d'une sauvegarde et restauration.

## 5. Enregistrement des stages

Quatre voies, toutes accessibles depuis **Enregistrer des stages** :

| Méthode | Statut de convention initial |
|---|---|
| Unitaire (un étudiant, un stage) | Non demandée |
| En masse (une thématique, plusieurs étudiants) | Signée (StageVet) |
| Import CSV générique | Non demandée |
| Import d'un export StageVet | Signée (StageVet) |

Un étudiant déjà titulaire d'un stage sur la même thématique avec les mêmes
dates est écarté et signalé, sans créer de doublon.

Le statut **Signée (StageVet)** marque les stages déjà conventionnés hors du
module : ils n'apparaissent pas dans le circuit de gestion des conventions et
l'auto-évaluation est ouverte immédiatement.

### Import CSV générique

Colonnes attendues, séparées par des points-virgules ou des virgules, ligne
d'en-tête facultative :

```
email;theme;structure;datestart;dateend;duration;studyyear
```

`email` doit correspondre à un étudiant inscrit au cours, `theme` au nom exact
d'une thématique existante, les dates sont au format `AAAA-MM-JJ` ou
`JJ/MM/AAAA` (facultatives), `duration` est la durée déclarée en jours et
`studyyear` l'année d'étude de rattachement (facultative). Une date illisible
ou une fin antérieure au début est signalée et la ligne ignorée.

Pour tous les imports CSV, le séparateur est déterminé sur la ligne d'en-tête,
et un fichier enregistré par Excel en Windows-1252 est accepté comme un fichier
UTF-8.

### Import d'un export StageVet

Importe le fichier CSV exporté par StageVet sans retraitement préalable. Les
colonnes sont reconnues par leur en-tête, donc leur ordre est indifférent.
L'étudiant est identifié par courriel si la colonne est renseignée, sinon par
nom et prénom (comparaison insensible aux accents et à la casse).
L'année du stage est tirée de la colonne `Année étudiant (convention)`, avec
`Année d'étude` comme valeur de repli.
Le « tuteur » de l'export est l'enseignant référent de l'école : `Email tuteur`
puis `Nom tuteur` sont rapprochés d'un compte enseignant du cours, et ce compte
devient le référent de la convention. À défaut (tuteur absent de l'export ou
sans compte reconnu), la convention reprend l'enseignant référent attribué à
l'étudiant dans l'activité (le premier par ordre alphabétique s'il en a
plusieurs). Les tuteurs non reconnus ne bloquent pas l'import : le compte rendu
les liste, avec leurs lignes et le référent retenu, et propose pour chacun de
choisir le bon compte enseignant, appliqué aux stages créés et aux lignes encore
à arbitrer. Le `Nom maître de stage` et sa fonction renseignent séparément
l'encadrant de la structure d'accueil.

Les noms de thématiques doivent correspondre exactement aux intitulés StageVet
(par exemple `THEME LIBRE / A2, A3, A4, A5`) : créez-les au préalable. Le
rapport d'import liste, groupés par valeur et avec leurs numéros de ligne, les
étudiants et les thématiques introuvables.

#### Évaluations de l'étudiant et du maître de stage

Les colonnes `Évaluation par le maître de stage` et `Évaluation par l’étudiant`
(export StageVet à 60 colonnes) sont facultatives : un export plus ancien
s'importe comme avant. Leurs intitulés sont reconnus sans tenir compte des
accents, de la casse, du type d'apostrophe ni du BOM, et des variantes comme
`Evaluation maitre de stage` sont acceptées.

- **Stage déjà présent** : une ligne dont l'étudiant et la thématique
  correspondent à un stage existant, avec une plage de dates qui se recoupe, met
  ce stage à jour au lieu d'en créer un second. Réimporter le même fichier ne crée
  donc pas de doublon. Si plusieurs stages correspondent, la ligne est signalée
  et ignorée.
- **Politique de mise à jour** : une cellule vide (ou « Aucune évaluation »)
  n'efface jamais une évaluation enregistrée. Un stage importé de StageVet
  reçoit la version la plus récente de l'export ; pour un stage créé autrement,
  une évaluation déjà saisie dans l'activité est conservée et signalée.
- **Effets** : l'évaluation de l'étudiant fait passer un stage enregistré au
  statut « Auto-évalué par l'étudiant » ; celle du maître de stage est
  enregistrée comme son évaluation, et l'activité ne lui envoie alors plus
  d'invitation.
- **Demande d'évaluation à l'enseignant** : dès que les deux évaluations d'un
  stage sont réunies (à la création ou lors d'un import ultérieur), ses
  enseignants référents reçoivent un courriel les invitant à l'évaluer, une seule
  fois. Le texte est personnalisable dans **Notifications** (« Demande
  d'évaluation après import des évaluations »). Le rapport d'import liste les
  étudiants sans référent.
- **Affichage** : chaque ligne `libellé : N/5` devient une note en étoiles,
  groupée sous sa rubrique, quel que soit l'item (un item nouveau dans
  StageVet est pris en compte sans modification). `Non renseigné` reste une
  absence de note, distincte de `0/5`. Les commentaires sont affichés en texte
  échappé, retours à la ligne conservés.

#### Doublons entre imports

Les trois imports qui créent des stages (export StageVet, ancien suivi Excel,
restauration d'un export global) vérifient avant de créer un stage que
l'étudiant n'en a pas déjà un qui pourrait être le même : dates qui se
recoupent, **quelle que soit la thématique** (les sources ne nomment pas les
thématiques de la même façon), ou, si l'un des deux n'a pas de dates, même
thématique et même année d'étude.

- **Import StageVet** : la ligne n'est pas créée. Une étape supplémentaire
  propose, pour chacune, de la **rattacher** au stage existant (ses évaluations
  y sont reportées, sans toucher à sa validation ni à sa durée retenue), de
  **créer** malgré tout un nouveau stage, ou de **ne pas l'importer**.
- **Ancien suivi Excel** et **restauration d'un export global** : la
  prévisualisation signale ces lignes (« Doublon probable »), qui ne sont
  importées que si « Importer quand même » est coché.
- Aucune demande d'évaluation n'est envoyée à l'enseignant pour un stage dont
  l'étudiant a déjà un stage validé qui désigne probablement le même.

Aucun de ces imports ne modifie la validation d'un stage existant.

### Import de l'ancien suivi Excel

La page **Importer un ancien suivi Excel** reprend les stages validés des
feuilles `Stages - validation ER` et `Stage EP - validation ER`. Une colonne
`Email` doit être ajoutée sur la ligne 2 de chacune de ces feuilles. Les EP sont
importées comme stages complémentaires dans une thématique choisie au moment de
l'import. La feuille des EP académiques en crédits n'est pas importée. Une
prévisualisation signale les courriels, thématiques ou dates non reconnus avant
la confirmation. Pour chaque intitulé de colonne non reconnu, la DEVE peut
choisir la thématique Moodle correspondante ; ce choix s'applique à toute la
colonne.

### Auto-enregistrement par l'étudiant

Les stages chez les vétérinaires français sont conventionnés par StageVet.
Pour les autres, l'étudiant dispose sur son tableau de bord d'un bouton
**Faire une demande de convention (hors StageVet)** qui enregistre le stage et
soumet la demande de convention en un seul formulaire. Il doit avoir au moins
un enseignant référent attribué et un gabarit de convention disponible.

## 6. Enseignants référents

**Administration > Attribuer les enseignants référents** : une ligne par
étudiant, avec recherche par nom et filtre sur les étudiants sans référent. Les
référents se choisissent directement dans le tableau (sélecteur avec
recherche sur chaque ligne) et toute la page s'enregistre en une fois.

L'**action en masse** ajoute un enseignant, le met à la place des référents
actuels, ou le retire, pour les étudiants cochés ou pour tous les étudiants
retenus par le filtre, toutes pages confondues (par exemple : attribuer un
référent à tous les étudiants qui n'en ont pas).

L'import CSV de cette page attend :

```
studentemail;teacher1email;teacher2email
```

Chaque ligne remplace l'attribution existante de l'étudiant ; le second
référent est facultatif. Une ligne dont un référent n'est pas reconnu est
ignorée : l'attribution existante est conservée.

## 7. Conventions de stage

Circuit complet, de la demande étudiante au document signé. **L'auto-évaluation
n'est ouverte qu'une fois la convention signée.**

### Configuration (Administration > Gabarits de convention)

La page présente d'abord la **liste des gabarits** (nom, langue, PDF, nombre
de demandes qui l'utilisent), avec un lien d'édition et d'ajout vers une page
dédiée, puis un formulaire unique, enregistré en une fois, pour le reste :

- **Paramètres généraux** : option « Exiger la validation de l'enseignant
  référent avant transmission à la DEVE ».
- **Gabarits** (page dédiée) : nom, langue (français ou anglais) et PDF des
  articles juridiques, obligatoire à la création. Plusieurs gabarits peuvent
  coexister ; l'étudiant en choisit un. Un gabarit utilisé par une demande ne
  peut plus être supprimé.
- **Établissement d'enseignement** : nom, adresse, représentant et sa qualité,
  téléphone et courriel, affichés en tête de toutes les conventions.
- **Logos** : deux images PNG placées en haut de la première page.

### Demande par l'étudiant ou la DEVE

L'étudiant peut déposer sa demande depuis « Mes stages ». La DEVE peut également
la déposer en son nom depuis la liste des stages ou le tableau de pilotage, sauf
si le stage est dispensé de convention. Quand elle enregistre ou modifie un
stage, le bouton **Enregistrer et demander la convention** l'amène directement
sur cette demande. Une demande déposée par la DEVE passe
directement à l'étape de traitement DEVE, sans validation préalable de
l'enseignant référent, même lorsque cette validation est exigée pour les
demandes étudiantes. Le même formulaire couvre :
langue et gabarit, enseignant référent (choisi parmi ceux qui lui sont
attribués — son courriel est repris automatiquement de son compte), situation
et type de stage, coordonnées de l'étudiant, organisme d'accueil, tuteur,
modalités particulières, gratification et congés, ainsi que le numéro SIRET de
l'organisme d'accueil (facultatif ; 14 chiffres, espaces acceptés, clé de
contrôle vérifiée). Si la thématique a un questionnaire de demande (voir § 4),
il fait partie du formulaire. Si la thématique retenue a une
check-list des prérequis (voir § 4), elle est présentée en fin de formulaire :
chaque élément laissé décoché doit être justifié dans son champ libre.

Tous les champs sont obligatoires à l'exception du lieu du stage, à renseigner
uniquement s'il diffère de l'adresse de l'organisme. Un rappel indique que la
demande doit être déposée au moins deux semaines avant le stage, quatre pour un
stage à l'étranger.

### Validation par l'enseignant référent ou le responsable de la thématique (optionnelle)

Si l'option est activée, la demande passe d'abord au statut **En attente de
validation enseignante** et n'est pas encore visible par la DEVE. Le paramètre
**Qui valide la demande** fixe qui doit l'accepter : l'enseignant référent de
l'étudiant (par défaut), un enseignant responsable de la thématique, ou les
deux. Une thématique sans responsable désigné est validée par le référent.

Les enseignants concernés reçoivent un courriel et retrouvent la demande en tête
de leur page de validation, y compris un responsable de thématique qui n'a aucun
étudiant attribué. Ils disposent du formulaire complet de la convention,
éditable, et des réponses au questionnaire de demande de la thématique : c'est
sur ces deux bases qu'ils décident. Chacun peut valider ou refuser avec un motif
renvoyé à l'étudiant. Quand les deux validations sont exigées, la première est
enregistrée et la demande attend la seconde ; la page indique laquelle est déjà
donnée. La demande passe à la DEVE quand toutes les validations exigées sont
réunies ; un refus, lui, l'arrête aussitôt.

### Traitement par la DEVE

La page **Conventions** liste les demandes en cours, avec recherche par nom,
tri par colonne et affichage des plus récentes en premier.

1. **Générer la convention** ouvre la demande, entièrement éditable.
   - *Valider* enregistre les corrections, passe la convention au statut
     **Éditée** et télécharge immédiatement le PDF.
   - *Refuser* (motif obligatoire) la renvoie à l'étudiant pour correction.
2. **Marquer signée**, une fois le document signé retourné. Le PDF signé peut
   être joint à cette étape — facultatif, mais s'il est fourni il devient
   téléchargeable par l'étudiant, son enseignant référent et la DEVE. Cette
   étape ouvre l'auto-évaluation et l'évaluation. Une convention marquée
   signée sans son PDF garde une action *Déposer la convention signée*, pour
   le joindre après coup.

Le PDF produit reprend la première page générée à partir des données du stage,
suivie des pages du gabarit choisi.

À la génération, la DEVE choisit d'ajouter ou non un **cadre de signatures** en
bas de la première page — l'exemplaire destiné à être imprimé et signé à la
main. Sur l'écran de validation d'une demande, la case est précochée lorsque
l'étudiant ou l'enseignant référent a signalé qu'une convention papier serait
nécessaire ; lors d'une regénération ultérieure, elle est décochée par défaut.

**Générer avec le cadre de signatures envoie à l'étudiant un courriel
l'informant que sa convention est désormais téléchargeable**, avec un lien vers
son espace de suivi des stages ; la page de génération confirme l'envoi, ou
signale son échec. Le texte de ce courriel est personnalisable comme les autres
(voir §8). Une nouvelle génération avec cadre de signatures renvoie le
courriel : c'est voulu, une convention régénérée remplaçant la précédente. En
revanche, ni le bouton « Relancer le téléchargement », ni le téléchargement par
l'étudiant ou son enseignant référent n'envoient quoi que ce soit.

La convention se régénère tant qu'elle n'est pas signée. Une fois **dûment
signée**, « Générer la convention » n'est plus proposé (ni accepté par une URL
directe) : c'est la convention signée, téléchargeable depuis le stage, qui fait
foi.

### Signature électronique par Sign.vet (optionnelle)

Les conventions peuvent être signées électroniquement par le service
[Sign.vet](https://sign.vet), à la place du circuit papier. L'option est
facultative et se règle à deux niveaux.

**Sur le site** (*Administration du site > Plugins > Modules d'activité >
Stage*), l'administrateur active l'option et saisit ce que Sign.vet lui a
fourni :

| Réglage | Rôle |
|---|---|
| Activer la signature électronique Sign.vet | Propose l'option aux activités. |
| Environnement | Préproduction (essais, signatures sans valeur) ou production. |
| Identifiant de l'éditeur (*shortcut*) et jeton d'accès | Authentifient chaque appel. Le jeton n'expire pas. |
| Mode de signature | À distance par courriel, ou à distance avec vérification d'identité. |
| Solliciter tous les signataires en même temps | Décoché (défaut) : l'établissement signe en dernier, dans une seconde demande. Coché : l'établissement est joint à la demande des autres parties et chacun signe quand il le souhaite. Vaut pour les nouveaux envois. |
| Secret des notifications | Facultatif ; au moins 24 caractères, aléatoires. S'il est renseigné, Sign.vet prévient Moodle à chaque signature (`signvet_webhook.php`) ; le domaine du site doit avoir été communiqué au support de Sign.vet. Sans secret, ou si le site n'est pas joignable depuis Internet, l'état de chaque demande est relu par la tâche planifiée une fois par jour, et à l'ouverture de son suivi (à dix minutes d'intervalle au moins). |
| Supprimer le document chez Sign.vet après récupération | Ne laisse pas la convention signée 30 jours chez le prestataire. |

**Dans l'activité** (*Administration > Gabarits de convention*, paramètres
généraux), la DEVE choisit *Signature des conventions : Sign.vet* et renseigne
le nom et le **courriel de la personne ayant délégation de signature** pour
l'établissement.

**Circuit.** Sur une convention éditée, l'action de la DEVE s'appelle alors
*Suivre les signatures* (et non plus *Marquer signée* : la convention passe à
« Signée » d'elle-même). Elle ouvre la page *Suivi des signatures de la
convention* :

1. La page liste les signataires : stagiaire, maître de stage, représentant de
   l'organisme d'accueil (à l'adresse de l'organisme), enseignant référent, puis
   l'établissement. Une adresse absente ou invalide empêche l'envoi et est
   signalée. Deux qualités portées par la même adresse (maître de stage qui
   représente aussi l'organisme) ne donnent qu'une seule signature. La page
   indique aussi, pour chacun, le mobile qui recevra le code de signature par
   SMS, ou « Courriel seul » : un téléphone n'est transmis à Sign.vet que s'il
   est confirmé comme mobile dans la demande de convention (case *Ce numéro est
   un mobile*, sous chaque téléphone) et s'il a la forme d'un mobile du pays
   choisi dans la liste *Indicatif du pays* (France par défaut, outre-mer
   compris ; l'indicatif peut aussi être saisi dans le numéro). Les numéros
   des États-Unis et du Canada sont enregistrés avec leur indicatif mais ne
   sont jamais transmis, comme ceux des pays absents de la liste.
   Sans confirmation, une ligne fixe ou un numéro non reconnu n'est pas
   transmis : la personne signe par courriel seul.
2. **À la validation de la demande par la DEVE**, le bouton choisi décide du
   circuit. *Valider et envoyer en signature électronique* : la convention
   part aussitôt chez Sign.vet et la DEVE arrive sur la page de suivi.
   *Valider en convention papier* : le PDF se télécharge avec son cadre de
   signatures et rien n'est envoyé à Sign.vet. *Envoyer en signature*, sur cette page, fait la même
   chose à la main (convention validée en papier puis finalement signée en
   ligne, nouvel envoi après un refus). L'envoi fige le PDF de la convention,
   sans cadre de signatures. La demande est ensuite créée chez Sign.vet en
   quelques secondes : la page de suivi affiche un bandeau *Envoi en
   signature en cours* qui en suit les étapes, et l'on peut la quitter sans
   interrompre l'envoi (une tâche le termine au passage suivant du cron). Chaque
   signataire reçoit de Sign.vet une invitation par courriel et a 30 jours pour
   signer.
3. **L'établissement signe en dernier**, sauf si le site sollicite tous les
   signataires en même temps (il figure alors dans la même demande que les
   autres, et la signature de tous vaut convention signée). Il n'est sollicité
   qu'une fois toutes les autres signatures apposées : le module récupère alors le PDF signé et
   l'envoie au seul signataire de l'établissement, dans une seconde demande.
4. Après sa signature, le module récupère le PDF final, qui devient la
   convention signée du stage, et marque la convention **Signée**. Les PDF
   envoyés et signés, ainsi que le fichier de preuve de chacune des deux
   demandes, restent téléchargeables depuis cette page, avec leur empreinte
   SHA-256 en base (`stage_signvet_request`).

La DEVE peut à tout moment actualiser l'état, relancer un signataire (une fois
par 24 heures au plus) ou annuler la demande. En cas de refus ou d'expiration,
elle est prévenue par courriel et la convention reste *Éditée*. Si c'est
l'établissement qui n'a pas signé, la convention se renvoie à lui seul, sans
redemander les signatures déjà obtenues — **tant que le stage n'a pas changé**.
Si ses dates, son organisme ou le détail de sa convention ont été corrigés
depuis l'envoi, le PDF signé par les parties ne le décrit plus : la page le
signale, ne propose plus l'envoi à l'établissement seul, et un nouvel envoi à
tous les signataires est nécessaire.

Tant qu'une demande est en cours, le stage ne se modifie pas et l'étudiant ne
se transfère pas vers une autre promotion : il faut d'abord annuler la demande.
Annuler ou supprimer le stage annule la demande chez Sign.vet.

**Annulation.** Une demande n'est notée *Annulée* qu'une fois annulée chez
Sign.vet. Si le service refuse l'annulation (jeton révoqué, panne), elle reste
*En cours d'annulation* : la personne qui l'a envoyée est prévenue par courriel,
la tâche planifiée réessaie toutes les deux heures, et aucun nouvel envoi n'est
possible d'ici là, pour que les signataires ne reçoivent pas deux invitations.

**Fichier de preuve.** Il est rapatrié avec le PDF signé. S'il n'est pas encore
disponible, la convention est marquée signée sans attendre et la tâche
planifiée le redemande pendant 30 jours ; la page de suivi propose aussi
*Redemander la preuve*. Après douze échecs, la personne qui a envoyé la
convention est prévenue.

**Mobiles.** Pour un stage à l'étranger, un numéro confirmé comme mobile pour
l'organisme ou le maître de stage doit dire son pays (liste *Indicatif du pays*
ou indicatif saisi) : un numéro national laissé sur « France » est refusé à
l'enregistrement, plutôt que d'envoyer le code de signature à un numéro
français. Les numéros italiens sont transmis avec leur zéro initial.

**Option retirée.** Si l'option est désactivée sur le site après des envois,
les demandes en cours restent suivies tant que l'identifiant et le jeton sont
renseignés. Une activité repassée à la signature manuscrite laisse ses demandes
aller à leur terme ; le dépôt d'une convention signée les annule.

**Qui voit le suivi.** L'étudiant et son enseignant référent consultent le
suivi depuis la ligne du stage (*Suivre les signatures*) : signataires et état
de chacun, sans adresse ni fichier, et sans pouvoir relancer ni annuler. Le
maître de stage, qui n'a pas de compte, reçoit à l'envoi un courriel de Moodle
avec un lien à jeton vers la même vue (`signvet_status.php`) ; l'invitation à
signer, elle, lui vient de Sign.vet. Ce lien ne vaut que pour la demande en
vigueur : il cesse de fonctionner si elle est annulée ou remplacée par un nouvel
envoi.

**Voie de secours.** Pour assurer la continuité du service si la signature
électronique ne peut pas aboutir (service indisponible, signataire sans
courriel, convention signée sur papier), la page de suivi propose, tant que la
convention est éditée, qu'une demande soit en cours ou non :

- *Générer la convention avec cadre de signatures* : télécharge la convention
  à imprimer et faire signer à la main. L'étudiant n'est pas prévenu et la
  demande en cours n'est pas annulée ;
- *Déposer la convention signée* : le PDF déposé, obligatoire, vaut convention
  signée. La convention passe à **Signée**, et la demande de signature
  électronique en cours est annulée.

> L'intégration suit la documentation de l'API Sign.vet v1.2.3 et est couverte
> par des tests contre un faux service ; elle doit être essayée en
> préproduction avant toute mise en service. Le statut « Signée (StageVet) » des
> conventions importées est sans rapport avec cette option.

### Annulation

Depuis **Enregistrer des stages**, la DEVE peut annuler un stage à tout moment,
avec un motif obligatoire. La saisie est conservée en l'état ; seul le statut
passe définitivement à **Annulé**.

## 8. Évaluation par le maître de stage et personnalisation des e-mails

Depuis **Administration > Notifications**, sur une seule page enregistrée en
une fois (les e-mails déjà personnalisés sont signalés et ouverts) :

- **Évaluation par le maître de stage** (case à cocher) : une fois activée,
  le maître de stage (l'encadrant en entreprise, qui n'a pas de compte Moodle)
  reçoit un courriel contenant un lien à jeton unique vers un questionnaire
  d'évaluation. L'envoi ne dépend pas de l'auto-évaluation de l'étudiant : la
  tâche planifiée « Envoi des invitations à évaluer le stage aux maîtres de
  stage » (chaque jour à 6 h 45 ; une autre tâche relance, chaque jour à 6 h 30,
  les étudiants dont le stage commence dans quelques jours sans convention
  signée, une seule fois par stage) l'envoie une seule fois, à partir du premier
  jour du stage, si la convention est signée (ici ou sur StageVet) ou le stage
  dispensé, si la thématique autorise l'évaluation par le maître de stage, si
  son courriel figure dans la demande de convention et si le stage n'est encore
  ni évalué par l'enseignant, ni validé, ni annulé. La DEVE peut renvoyer
  l'invitation depuis la validation DEVE ou le détail de la saisie. Ce questionnaire
  suit les mêmes règles que ceux de l'étudiant et de l'enseignant référent
  (voir §4, **Listes d'évaluation**, formulaire « Maître de stage ») : liste
  choisie par la thématique, ou à défaut simple commentaire libre. Le lien ne
  nécessite aucune authentification et n'est utilisable qu'une fois ; la
  réponse du maître de stage est ensuite affichée, en lecture seule, à
  l'enseignant référent et à la DEVE au moment de leur propre évaluation, ainsi
  que dans le détail de la saisie.
- **Personnalisation des e-mails** : une section par e-mail envoyé par
  l'activité (auto-évaluation soumise, convention en attente de validation par
  l'enseignant, convention refusée par la DEVE, convention prête à télécharger,
  invitation du maître de stage, relance de convention non signée), permettant
  de remplacer le sujet et le corps par un texte propre à l'activité. Les variables disponibles pour chaque e-mail sont rappelées
  sous son formulaire, à insérer avec la syntaxe `{{variable}}` ; laisser les
  deux champs vides restaure le texte par défaut.

## 9. Suivi et validation

- **Étudiant** : avancement des thématiques obligatoires par année d'étude et
  liste de ses stages, avec le statut de convention et l'accès à
  l'auto-évaluation. Une auto-évaluation soumise n'est plus modifiable, sauf
  réinitialisation par la DEVE.
- **Enseignant référent** : liste restreinte à ses étudiants (recherche, filtres,
  tri, pagination). Il valide l'évaluation ou la marque non validée avec un
  motif. Si l'évaluation du maître de stage est activée, sa réponse est
  affichée au-dessus de l'auto-évaluation de l'étudiant.
- **DEVE** : validation unitaire (durée retenue et commentaire) ou en masse,
  possibilité de marquer non validé, et **Réinitialiser** pour rouvrir une
  saisie déjà évaluée. Le tableau de pilotage donne la vue d'ensemble de tous
  les étudiants avec accès au détail de chacun.

## 10. Exports et API

**Exporter en Excel** produit un `.xlsx` de tous les stages de l'activité :
étudiant, thématique, structure d'accueil, dates, durées déclarée et retenue,
statut, référents et commentaires.

Deux fonctions de service web sont regroupées dans le service prédéfini
« Gestion des stages (mod_stage) » :

| Fonction | Capacité | Description |
|---|---|---|
| `mod_stage_register_entries` | `mod/stage:registerstages` | Enregistre un ou plusieurs stages. Paramètres : `cmid` et `entries[]` (`userid`, `themeid`, `structure`, `datestart`, `dateend`, `declaredduration`). |
| `mod_stage_get_my_stages` | `mod/stage:submit` | Renvoie les stages de l'utilisateur authentifié pour l'activité. |

Pour les utiliser : activer les web services et le protocole REST
(**Administration du site > Serveur web**), activer le service « Gestion des
stages (mod_stage) », y ajouter un compte de service et générer un jeton.

```
POST https://votre-moodle/webservice/rest/server.php
     ?wstoken=JETON&wsfunction=mod_stage_register_entries&moodlewsrestformat=json
```

## 11. Données personnelles (RGPD)

Le plugin implémente le fournisseur de confidentialité Moodle
(`classes/privacy/provider.php`) : il apparaît dans **Administration du site >
Utilisateurs > Confidentialité et politiques**, et répond aux demandes d'export
et de suppression de données.

**Ce qui est déclaré** : les stages (`stage_entry`) et leurs évaluations, le
détail de convention (date de naissance, adresse et téléphone de l'étudiant,
coordonnées du maître de stage), les périodes et jours ouvrés, les réponses aux
questionnaires et à la check-list des prérequis, les attributions de référent, les
responsabilités de thématique, et les fichiers joints (convention signée,
rapport de stage, PDF et fichiers de preuve de la signature électronique). Si
la signature électronique est activée, la convention et les coordonnées de ses
signataires (nom, courriel, téléphone) sont transmises à Sign.vet, déclaré
comme destinataire externe : un contrat de sous-traitance est à conclure avec
le prestataire. Les documents d'objectifs, rattachés à une thématique et non
à une personne, ne contiennent aucune donnée personnelle et ne sont donc pas
concernés.

**Règle de suppression**, différente selon le rôle sous lequel la personne
apparaît :

| Personne supprimée | Effet |
|---|---|
| Étudiant (propriétaire de la saisie) | Suppression intégrale de ses stages et de tout ce qui en dépend : auto-évaluation, évaluations du référent et du maître de stage, détail de convention, périodes, jours ouvrés, réponses aux questionnaires et à la check-list des prérequis, attributions de référent, convention signée et rapport. |
| Personnel (référent, responsable de thématique, DEVE) | Le stage appartient à l'étudiant et **survit**. Seules les références à la personne supprimée sont dissociées, et les textes dont elle est l'auteur (appréciation, commentaire DEVE, motif de refus ou d'annulation) effacés avec elles. |

Une même personne relevant des deux rôles subit les deux traitements : ses
propres stages sont supprimés, et elle est par ailleurs dissociée des stages
d'autrui.

**Export** : le dossier complet pour l'étudiant ; pour un membre du personnel,
uniquement sa propre intervention (ce qu'il a rédigé, les étapes qu'il a
franchies), sans le dossier de l'étudiant, qui relève de l'export de ce dernier.

> **Conservation des conventions.** La suppression d'un étudiant emporte aussi
> les PDF de conventions signées le concernant. Si votre établissement est tenu
> de les conserver au titre d'une obligation contractuelle ou d'archivage,
> extrayez-les avant de traiter la demande de suppression.

## 12. Sauvegarde et restauration

Le plugin fournit une implémentation `backup/moodle2/` et déclare donc
`FEATURE_BACKUP_MOODLE2` à `true` : l'activité entre dans les sauvegardes et les
restaurations de cours Moodle, ainsi que dans la duplication d'activité et
l'import depuis un autre cours.

**Toujours sauvegardé** (paramétrage de l'activité) : les thématiques et leurs
durées par année, leurs objectifs (documents déposés et check-list), les
enseignants responsables de thématique, les exigences annuelles, les gabarits de
convention et leurs PDF, les questions d'évaluation et leurs rattachements, les
modèles de courriels, les logos de convention.

**Sauvegardé seulement si les données utilisateur sont demandées** : les stages
et tout ce qui s'y rattache (plages de dates, jours retenus, complément de
convention, réponses aux questions et à la check-list des prérequis), les
attributions d'enseignant référent, les conventions signées et les rapports
déposés, ainsi que les demandes de signature électronique **signées**, avec
leurs PDF et leurs fichiers de preuve. Les demandes en cours, annulées ou
refusées ne sont pas reprises : elles n'ont de sens que sur le site qui les a
envoyées.

Trois points à connaître :

- le **jeton d'accès du maître de stage** (`tutortoken`) n'est pas recopié. C'est
  un secret d'accès sans compte, soumis à un index unique : la copie restaurée en
  régénère un à la demande, et les réponses déjà données sont conservées ;
- les **dates de stage ne sont pas décalées** par le décalage de dates proposé à
  la restauration : elles constatent une période réellement effectuée, et non une
  échéance du cours à replacer dans le calendrier ;
- **corbeille** : supprimer une activité annule chez Sign.vet ses demandes de
  signature en cours, même si elle est ensuite restaurée depuis la corbeille. La
  convention restaurée est à renvoyer en signature.

Une restauration sur un autre site écarte les lignes dont le compte
d'utilisateur n'a pas été inclus dans l'archive (enseignant responsable de
thématique, enseignant référent) plutôt que de les rattacher à un compte
arbitraire.

Cela ne dispense pas, pour la conservation des données du site :

- d'une sauvegarde de la base de données (tables `mdl_stage*`) ;
- d'une sauvegarde du `moodledata` pour les fichiers (conventions signées,
  rapports, gabarits, logos, documents d'objectifs).

Pour déplacer les stages d'un étudiant d'une instance à une autre à
l'intérieur du même site, utiliser **Administration > Transférer un étudiant**,
qui est prévu pour cela (voir `tests/transfer_test.php`).

## Tests unitaires

Le plugin embarque une suite PHPUnit (`mod/stage/tests/`), au format standard
des tests Moodle : elle s'exécute avec l'environnement PHPUnit de Moodle, pas
seule.

**Mise en place (une fois par site de développement)**, depuis la racine de
l'installation Moodle :

```bash
php admin/tool/phpunit/cli/init.php
```

Cette commande crée la base de données de test et initialise l'environnement
PHPUnit ; à relancer après toute modification du schéma du plugin
(`db/install.xml`, `db/upgrade.php`).

**Exécution** de la suite complète du plugin :

```bash
vendor/bin/phpunit --testsuite mod_stage_testsuite
```

Ou un seul fichier :

```bash
vendor/bin/phpunit mod/stage/tests/periods_test.php
```

**Contenu de la suite** :

| Fichier | Couvre |
|---|---|
| `periods_test.php` | Cohérence des plages de dates (`stage_validate_periods`) et leur statut de source unique des dates du stage (`stage_save_entry_periods`, `stage_register_entry`). |
| `year_progress_test.php` | Bilan annuel d'un étudiant : thématique bornée à une plage d'années (vérifiée cumulativement à sa dernière année), mobilité internationale intégrée à l'année où elle est due (stage à l'étranger ou mobilité d'études validée par la DEVE), stages complémentaires exclus du décompte. |
| `study_mobility_importer_test.php` | Import Excel des mobilités d'études : intitulés reconnus dans n'importe quel ordre (accents, alias), seule la première feuille lue, validation et retrait (oui/non), lignes vides du modèle ignorées, erreurs ligne par ligne (adresse inconnue ou non inscrite, lieu manquant, valeur illisible), classeur sans colonne Email ou fichier invalide refusés. |
| `student_progress_test.php` | Bilan global d'un étudiant, en particulier la durée requise d'une thématique à durée globale unique plutôt que par année. |
| `promotion_test.php` | Bilan de promotion : années échues uniquement, classement des étudiants en défaut par sévérité puis ancienneté du retard. |
| `transfer_test.php` | Transfert d'un étudiant vers une autre instance : blocages (aucun stage, non-inscrit, thématique sans correspondance), rapprochement tolérant des noms, effets réels du transfert. |
| `teacher_list_test.php` | Liste « Stages à évaluer » : sans filtre, seuls les stages réellement en attente d'évaluation apparaissent. |
| `convention_access_test.php` | Accès aux conventions : demande par la DEVE sauf dispense, lien « Générer » pour la DEVE et lien « Consulter » distinct pour le référent entre l'édition et la signature. |
| `convention_paper_request_test.php` | Message rappelé à la DEVE selon qui, de l'étudiant ou du référent, a demandé une convention papier. |
| `deve_entry_form_test.php` | Régression : la DEVE doit pouvoir modifier une saisie sans changer ses dates, sans être rejetée comme doublon d'elle-même. |
| `entry_actions_returnurl_test.php` | Les liens d'action transmettent la page appelante en `returnurl`, pour revenir là d'où l'on vient. |
| `historical_importer_test.php` | Transformation du suivi Excel historique en une ligne par stage. |
| `privacy_provider_test.php` | Règles de suppression RGPD (voir §11) : effacement intégral pour l'étudiant (mobilité d'études comprise), dissociation seule pour le personnel. |
| `helpers_test.php` | Petites fonctions utilitaires pures (libellés, normalisation de nom, rendu d'actions/badges). |
| `backup_restore_test.php` | Aller-retour sauvegarde/restauration de cours : le paramétrage, les stages et les fichiers suivent, et la copie désigne ses propres thématiques, questions et gabarits. |
| `theme_objectives_test.php` | Objectifs de stage : ordre et portée de la check-list, justification exigée pour un objectif décoché, purge des réponses devenues sans objet, droits de correction, copie des objectifs à l'import. |
| `signvet_test.php` | Signature électronique par Sign.vet, contre un faux service : l'établissement n'est sollicité qu'après toutes les autres signatures et reçoit le PDF qu'elles ont signé, récupération de la convention signée et des preuves, même adresse pour deux qualités, adresse invalide, reprise après une panne sans envoi en double, refus et renvoi à l'établissement seul, annulation, suppression du stage, relance limitée à une par 24 heures. |
| `convention_ready_notification_test.php` | Courriel « convention téléchargeable » : présence dans les e-mails personnalisables, contenu par défaut, prise en compte d'un texte personnalisé. |
| `theme_edit_test.php` | Page unique de gestion d'une thématique : années proposées pour les durées par année, pré-remplissage des lignes répétées (check-list, questions) sans que les valeurs par défaut écrasent les valeurs enregistrées. |
| `admin_forms_test.php` | Pages des conventions et des notifications : formulaire des conventions sans les gabarits, PDF exigé à la création d'un gabarit seulement, une section par e-mail. |
| `stagevet_evaluations_test.php` | Import StageVet des évaluations : export actuel à 60 colonnes (BOM, cellules multilignes, guillemets), mise à jour d'un stage existant sans doublon ni effacement, évaluation saisie dans l'activité conservée, en-têtes tolérants, courriel unique à l'enseignant référent, notes en étoiles (item nouveau, zéro distinct de « Non renseigné »). |
| `evallists_test.php` | Listes d'évaluation : questions d'une thématique tirées de la liste choisie pour chaque formulaire, question partagée entre listes conservée à son retrait, question isolée supprimée avec ses réponses, suppression d'une liste. Copie des listes avec les thématiques importées d'un autre cours. |
| `import_duplicates_test.php` | Doublons entre imports : stage historique sans dates ou d'une autre thématique signalé au lieu d'être doublé, rattachement sans toucher à la validation, création ou abandon sur décision de la DEVE, pas de demande d'évaluation pour un stage déjà validé, règles de rapprochement. |
| `action_priority_test.php` | Actions à mener classées par priorité : urgence des conventions ni signées ni dispensées à moins d'une semaine du stage (ou stage commencé), action DEVE de relance, ordre urgent / proche / à traiter puis par date de début, actions de chaque acteur pour la page de synthèse. |

`tests/generator/lib.php` fournit un générateur de données de test
(`mod_stage_generator`), utilisable comme n'importe quel générateur Moodle :

```php
$generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
$theme = $generator->create_theme($stage, ['name' => 'Thématique', 'mandatory' => 1]);
$item = $generator->create_checklist_item($theme, ['name' => 'Objectif']);
$entry = $generator->create_entry($stage, $userid, $theme);
```

Cette suite couvre la logique métier la plus récemment modifiée et la plus
sensible aux régressions silencieuses (dates dérivées des plages, bilans de
validation, transfert inter-cours) ; elle n'est pas exhaustive sur l'ensemble
du plugin. Étendre `tests/` au même format à mesure que de nouvelles règles
métier sont ajoutées.

## Licence

GNU GPL v3 ou ultérieure, comme Moodle.
