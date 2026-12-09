# Historique des versions

Une section par version de module, la plus récente en tête. Les dates sont celles du commit
qui a fixé le numéro dans `version.php`. Avant la version 0.5.0, les messages de commit
étaient succincts : les entrées correspondantes sont reconstituées d'après le contenu des
changements. À tenir à jour à chaque modification de `version.php`.

## Non publié

- Banc de mesure des pages (`docs/audit/banc-pages`) : requêtes SQL, durée et mémoire de chaque
  page pour la DEVE, un enseignant référent et un étudiant, et comparaison du HTML entre deux
  versions du code.
- Banc d'essai de la signature électronique (`docs/audit/banc-signvet`) : relecture des demandes
  et signature de tous en même temps, joués dans un navigateur sur un faux service Sign.vet.

### mod_stage
- Version `2026120900` (pas de changement de schéma).
- Performance des listes : les fichiers ne sont plus lus ligne par ligne. La présence de la
  convention signée (listes des stages, des conventions, de l'enseignant référent, synthèse d'un
  étudiant) et les rapports de stage (stages d'une thématique) sont lus en une requête par page ;
  de même les enseignants responsables dans la liste des thématiques, les questionnaires de
  demande du formulaire de l'étudiant, les courriels personnalisés et les demandes de signature
  électronique de la synthèse d'un étudiant. Sur une promotion de 300 étudiants et 1 800 stages,
  une page de 40 lignes passe de 125 à 46 requêtes pour les conventions, de 103 à 48 pour les
  stages, de 85 à 46 pour les stages d'une thématique, dont une quarantaine pour Moodle lui-même ;
  le contenu des pages est identique, comparé avant et après sur 53 pages et trois profils
  (`docs/audit/banc-pages`). Tests `batch_loading_test` : chaque lecture groupée rend ce que
  rendait la lecture stage par stage.
- Signature électronique : nouveau réglage du site « Solliciter tous les signataires en même
  temps ». Coché, l'établissement est joint à la demande des autres parties : une seule demande
  Sign.vet, chacun signe quand il le souhaite, et la convention est marquée signée dès que tous
  ont signé. Décoché (défaut), l'établissement reste sollicité en dernier. Le réglage vaut pour
  les nouveaux envois ; une demande déjà partie garde son circuit. Pages de suivi, rappel à
  l'étudiant et guides adaptés.
- Signature électronique : la tâche planifiée ne relit plus une demande envoyée chez Sign.vet
  qu'une fois par jour, au lieu de toutes les deux heures, pour ne pas surcharger le service.
  En contrepartie, l'état est relu à l'ouverture d'une page de suivi (DEVE, étudiant, enseignant
  référent, maître de stage) s'il ne l'a pas été dans les dix dernières minutes ; le bouton
  « Actualiser » et les notifications de Sign.vet relisent toujours sur-le-champ. Les envois,
  annulations et preuves en échec restent repris au rythme antérieur.

### mod_stagesynthesis
- Version `2026120900`, dépendance portée à `mod_stage` `2026120900`.
- Stages à évaluer : la présence des conventions signées est lue en une requête par activité liée,
  au lieu d'une par ligne.

## mod_stage 0.7.0 et mod_stagesynthesis 0.3.0 — 2026-12-04

Première version publiée avec les organismes proposés, les recoupements de stages, les actions
par priorité et la signature électronique Sign.vet, jusqu'ici sous « Non publié ». Elle corrige
les défauts relevés par l'analyse avant mise en production (`docs/audit/analyse-avant-production.tex`).

### mod_stage
- Version `2026120400`, publication `0.7.0`. Schéma : champ `datahash` de
  `stage_signvet_request` ; un jeton de consultation est donné aux demandes qui n'en avaient pas
  (étape 2), l'index unique sur `viewtoken` n'admettant qu'un nul sur SQL Server.
- Signature électronique, défauts majeurs.
  - Document périmé : après un refus de l'établissement, la convention ne se renvoie plus à lui
    seul si les dates du stage, l'organisme ou le détail de la convention ont changé depuis
    l'envoi (empreinte des données gardée à l'envoi). La page le signale ; un nouvel envoi à tous
    est demandé.
  - Annulation refusée par le service : la demande reste *En cours d'annulation* au lieu d'être
    notée annulée ; seuls « déjà annulée » et « inconnue » (404) valent annulation. La tâche
    planifiée réessaie, la personne qui a envoyé la convention est prévenue une fois, aucun
    nouvel envoi n'est possible entre-temps.
  - Fichier de preuve : s'il manque au rapatriement, il est redemandé par la tâche planifiée
    pendant 30 jours et par le bouton *Redemander la preuve* ; alerte après douze échecs.
  - Mobiles : le zéro des numéros italiens n'est plus retiré (un fixe ne devient plus un mobile) ;
    pour un stage à l'étranger, un mobile confirmé de l'organisme ou du maître de stage doit
    dire son pays.
- Signature électronique, défauts mineurs.
  - Message du service échappé à l'affichage après *Relancer*.
  - Lien de suivi du maître de stage : il ne vaut que pour la demande en vigueur, plus pour une
    demande annulée ou remplacée.
  - Envoi appliqué mais réponse perdue : l'annulation ou la suppression du stage est transmise
    à Sign.vet ; une demande abandonnée après l'étape d'envoi est annulée chez le service.
  - Annulation d'un stage pendant une lecture du service : reprise par une tâche au lieu d'être
    abandonnée quand le verrou est pris.
  - Tâche de suivi : une demande en erreur n'arrête plus le passage pour les suivantes ; les
    demandes restent suivies si l'option est désactivée sur le site après des envois.
  - Relance automatique : une demande trop récente au moment du rappel à sept jours est relancée
    une fois, dès qu'elle a 24 heures.
  - Transfert entre promotions bloqué tant qu'une convention de l'étudiant est en signature.
  - Dépôt d'une convention signée : l'avertissement d'annulation de la demande en cours s'affiche
    aussi dans une activité repassée à la signature manuscrite.
  - Données personnelles : les demandes de signature entrent dans la recherche, l'export (suivi
    des signatures, sans le fichier de preuve) et la dissociation (auteur de l'envoi, enseignant
    référent signataire des stages d'autrui).
  - Sauvegarde : les demandes signées sont sauvegardées et restaurées avec leurs PDF et leurs
    preuves ; les fichiers des autres demandes ne sont plus restaurés sans elles.
  - Secret des notifications : 24 caractères au moins.
- Import CSV : le fichier gardé pour la confirmation des recoupements est converti en UTF-8 ; une
  ligne confirmée d'un fichier Windows-1252 ne perd plus ses accents.
- Import StageVet : les arbitrages ne s'appliquent qu'au fichier affiché (identifiant de
  prévisualisation, comme les autres imports) ; deux homonymes du fichier se distinguent par
  leur adresse ; les invitations des enseignants partent par paquets de 20, une invitation en
  échec ne fait plus rejouer le paquet.
- Fuseau horaire : avertissement dans les réglages du plugin tant que le site n'impose pas le
  fuseau (`forcetimezone`), et consigne dans `INSTALL.md`. Le stockage des dates est inchangé.
- Convention papier marquée signée sans son scan : action *Déposer la convention signée* pour le
  joindre après coup.
- Organismes proposés : une thématique en échec n'entraîne plus l'annulation silencieuse des
  suivantes (transaction refermée) ; les annonces et relances refusées à l'envoi sont reprises
  toutes les heures, quatre fois au plus, pour les seuls étudiants non joints.
- Demande, relecture et validation de convention : la question de recoupement est posée quand la
  période est modifiée.
- Auto-évaluation : l'avertissement « stage non terminé » vaut jusqu'à la fin du dernier jour.
- Rapport de stage : types de fichier limités aux documents, tableaux, présentations, images et
  archives.
- Mise à niveau `2026100200` rejouable après une interruption.
- Tests `signvet_corrections_test` et `production_corrections_test`.
- Version `2026120209` : réunion des deux séries de changements ci-dessous, numérotées `2026120207`
  et `2026120208` sur leurs branches respectives.
- Signature électronique : quand la scolarité relance un signataire depuis le suivi des
  signatures, l'étudiant en est prévenu par courriel (qui a été relancé, lien vers le suivi),
  sauf si c'est lui qui est relancé. Nouveau courriel personnalisable *Signataire relancé par la
  scolarité (à l'étudiant)*, variables `student`, `stage`, `theme`, `signer`, `url`. Version
  `2026120208`, sans changement de schéma.
- Circuit des conventions, relecture d'ergonomie. Version `2026120207`, sans changement de schéma.
  - Validation DEVE dans une activité Sign.vet : la case *Ajouter un cadre de signatures*, dont
    l'état décoché par défaut envoyait la convention aux signataires, est remplacée par deux
    boutons, *Valider et envoyer en signature électronique* et *Valider en convention papier*.
    Dans une activité papier, la case et le bouton *Valider* sont inchangés.
  - Demande de convention dans une activité Sign.vet : la case *Convention papier* devient
    *Convention papier (un signataire ne peut pas signer en ligne)*, avec une aide qui présente
    la signature en ligne comme la règle.
  - Liste des stages de l'étudiant : étiquette *Signature électronique en cours* à côté du statut
    *Éditée* (elle n'existait que dans la liste des conventions de la DEVE) ; pour une demande
    refusée, motif affiché sous le statut et action *Corriger la demande de convention*. Le
    motif est aussi rappelé en tête du formulaire de l'étudiant, qui ne l'affichait pas.
  - Rappel de convention non signée (7 jours avant le stage) : le courriel dit ce que la
    convention attend (demande à déposer ou à corriger, validation de l'enseignant, édition par
    la scolarité, signature, avec les signataires en retard en signature électronique) au lieu
    de demander à l'étudiant de « régulariser ». Nouvelle variable `{{situation}}` ; un texte
    personnalisé qui ne l'emploie pas est envoyé tel quel. Le même passage relance chez Sign.vet
    les signataires qui n'ont pas signé (`manager::relaunch_pending()`), sauf demande envoyée
    depuis moins de 24 heures ; jusqu'ici, seule la DEVE pouvait relancer, à la main.
  - Auto-évaluation : avertissement que l'envoi est définitif, plus appuyé tant que le stage
    n'est pas terminé (date de fin rappelée) ; bouton *Envoyer mon auto-évaluation* au lieu
    d'*Enregistrer*, avec confirmation. L'ouverture dès le premier jour est inchangée.
  - À l'ouverture de l'activité, la DEVE arrive sur *Actions DEVE en attente*, placé en tête de
    la barre de navigation, au lieu du tableau de pilotage. Les enseignants référents arrivent
    toujours sur le tableau de pilotage.
  - La constante `STAGE_CONVENTION_SIGNVET`, qui désigne une convention signée sur StageVet et
    non par Sign.vet, s'appelle `STAGE_CONVENTION_STAGEVET` ; « SignVet » est corrigé en
    « StageVet » dans les commentaires et le README. La valeur enregistrée et la clé de langue
    `conventionstatus_signvet` ne changent pas.
  - Tests `circuit_ergonomics_test`. Guides de paramétrage (1.14) et étudiant (1.8) mis à jour.
- Barre de navigation : pour la DEVE, *Actions DEVE en attente* devient le premier bouton.
- Suivi des signatures électroniques : nouvelle voie de secours *Générer la convention avec cadre
  de signatures*, à côté de *Déposer la convention signée*. Elle télécharge la convention à
  imprimer et faire signer à la main, sans prévenir l'étudiant ni annuler la demande en cours.
  Version `2026120208`, sans changement de schéma.
- Encadré d'alerte *Signature manquante* retiré (actions DEVE, tableau de pilotage, page de
  synthèse) : le classement par priorité suffit, les conventions non signées à moins d'une semaine
  du stage restant en tête de liste, en *Urgent*, sur fond rouge. Version `2026120207`, sans
  changement de schéma.
- Signature électronique : l'envoi d'une convention en signature rend la main tout de suite. La
  demande est enregistrée, puis créée chez Sign.vet hors de la requête : la page de suivi déclenche
  ce traitement et affiche un bandeau *Envoi en signature en cours* qui en suit les étapes
  (création de la demande, enregistrement des signataires, dépôt de la convention, envoi des
  invitations), puis dit ce qu'il en est advenu. On peut quitter la page : une tâche fait le même
  travail. Auparavant, la page attendait la dizaine d'appels au service avant de répondre.
  `manager::send()` ne fait plus d'appel au service ; `manager::outcome()` et
  `manager::progress()` rendent le résultat et l'avancement. Version `2026120206`, sans
  changement de schéma.
- Signature électronique : les appels à Sign.vet d'un même passage (envoi d'une convention,
  actualisation, rapatriement des fichiers signés, tâche planifiée) réutilisent la même connexion
  au lieu d'en ouvrir une par appel, ce qui raccourcit l'envoi en signature, fait d'une dizaine
  d'appels. La page de suivi ne cherche plus qu'une fois l'étape à renvoyer à l'établissement.
  Sans changement de schéma ni de comportement.
- *Générer la convention* n'est plus proposé une fois la convention signée (tableau de pilotage,
  liste des conventions, enregistrement des stages), et `convention.php` le refuse : seule la
  convention signée fait alors foi. Dans la liste des conventions, le bouton n'apparaît plus non
  plus pour une convention SignVet, en attente de l'enseignant ou dispensée (comparaison `>=`
  sur des constantes non ordonnées). Version `2026120205`, sans changement de schéma.
- Alerte *Signature manquante* : un stage passé n'y figure plus. Un stage sans date de fin (stages
  importés notamment) n'est signalé que tant qu'il n'a pas commencé ; il restait jusqu'ici en
  alerte indéfiniment une fois commencé. Version `2026120204`, sans changement de schéma.
- *Actions DEVE en attente* (`deve_actions.php`) classées par priorité : *Urgent* pour une
  convention ni signée ni dispensée alors que le stage commence dans 7 jours au plus ou a commencé
  sans être terminé, *Proche* pour un stage qui commence dans les 30 jours, *À traiter* pour le
  reste ; à priorité égale, la date de début la plus proche passe devant. Nouvelle colonne
  *Priorité* (délai avant le début du stage), tri par dates, lignes urgentes surlignées.
  - Alerte *Signature manquante* en tête de page : les stages à moins d'une semaine de leur début
    sans convention signée, quels que soient les filtres, avec ce qu'attend la convention
    (étudiant, enseignant, DEVE, signataires). Reprise sur le tableau de pilotage, pour toute la
    promotion (DEVE) ou, pour un enseignant référent, limitée aux demandes de convention de ses
    étudiants qu'il a lui-même à valider.
  - Nouvelle action DEVE *Convention non signée à l'approche du stage : relancer*, quand la
    convention d'un stage imminent attend encore l'étudiant ou l'enseignant ; elle mène à la
    situation de l'étudiant.
  - Tests `action_priority_test`. Version `2026120203`, sans changement de schéma.
- Signature électronique : le téléphone d'un signataire n'est transmis à Sign.vet, pour l'envoi
  du code par SMS, que s'il est reconnu comme un mobile, avec son indicatif de pays : mobile
  français (06, 07, outre-mer compris) ou mobile étranger saisi avec son indicatif, contrôlé
  selon le pays. Sans téléphone, avec une ligne fixe ou un numéro non reconnu, le signataire
  signe par courriel seul. Auparavant, toute ligne française à dix chiffres, fixe comprise,
  était transmise comme mobile. Dans une activité en signature électronique, la demande de
  convention (étudiant, enseignant validateur, DEVE) affiche un avertissement et, sous chaque
  téléphone (stagiaire, organisme d'accueil, tuteur), une liste *Indicatif du pays* (France par
  défaut ; un numéro étranger saisi sans indicatif est enregistré avec celui du pays choisi,
  « 0470 12 34 56 » en Belgique devenant « +32 470 12 34 56 ») et une case *Ce numéro est un
  mobile* : sans
  cette confirmation, le numéro n'est pas transmis et la personne signe par courriel seul ; une
  case cochée sur un numéro qui n'a pas la forme d'un mobile est refusée à l'enregistrement. Les
  conventions déjà saisies n'ont aucune confirmation : leurs signataires signent par courriel
  seul tant que la case n'est pas cochée. La page de suivi indique pour chaque signataire le
  mobile retenu ou « Courriel seul ». Les formes de mobiles reconnues (France et outre-mer,
  Belgique, Suisse, Luxembourg, Allemagne, Espagne, Italie, Royaume-Uni, Irlande, Pays-Bas,
  Portugal, Autriche) sont celles de la base libphonenumber, à laquelle elles ont été
  confrontées. Les numéros d'Amérique du Nord (États-Unis, Canada), où mobiles et fixes ne se
  distinguent pas, sont enregistrés avec leur indicatif et figurent sur la convention, mais ne
  sont pas transmis à Sign.vet : courriel seul, comme pour les pays absents de la liste. Version `2026120202` : trois colonnes
  (`studentphonemobile`, `hostphonemobile`, `tutorphonemobile`) dans `stage_convention_detail`.
- *Enregistrer des stages* : le formulaire d'un stage (création ou modification par la DEVE) a un
  second bouton, *Enregistrer et demander la convention*, qui enregistre le stage puis ouvre
  aussitôt sa demande de convention, déposée au nom de l'étudiant. Sans effet si la convention ne
  peut pas être demandée (stage dispensé ou annulé, convention déjà en cours) : le stage est
  enregistré et la liste revient. Version `2026120201`, sans changement de schéma.
- Signature électronique des conventions par Sign.vet, en option (`classes/local/signvet/`,
  `convention_signvet.php`). L'administrateur du site paramètre le service (nouvelle page de
  réglages du module : activation, environnement, identifiant, jeton, mode de signature, secret
  des notifications) ; chaque activité choisit ensuite *Signature des conventions : Sign.vet*
  dans le paramétrage de ses conventions, avec le courriel de la personne ayant délégation de
  signature. Le circuit papier est inchangé et reste disponible convention par convention.
  - *Marquer signée* ouvre la page *Signature électronique de la convention* : la DEVE y voit
    les signataires, envoie la convention, suit l'état de chacun, relance (une fois par 24 heures
    au plus) et annule. Une adresse absente ou invalide empêche l'envoi ; deux qualités portées
    par la même adresse ne donnent qu'une signature.
  - L'établissement signe en dernier : la convention part d'abord au stagiaire, au maître de
    stage, à l'organisme d'accueil et à l'enseignant référent ; une fois leurs signatures
    réunies, le PDF signé est récupéré et envoyé au seul signataire de l'établissement.
  - À la dernière signature, le PDF final devient la convention signée du stage, qui passe à
    *Signée*. Les PDF envoyés et signés et le fichier de preuve de chaque étape sont conservés
    (zones `signvetdocument` et `signvetproof`), avec leur empreinte SHA-256 dans la nouvelle
    table `stage_signvet_request`. Ils suivent la sauvegarde, le transfert et l'export RGPD.
  - Suivi par notification du service (`signvet_webhook.php`, protégé par un secret) et par une
    tâche planifiée deux fois par heure, qui reprend aussi un envoi interrompu sans rien envoyer
    en double. Refus et expiration sont signalés par courriel à la DEVE ; après un refus de
    l'établissement, la convention se renvoie à lui seul.
  - Tant qu'une demande est en cours, le stage ne se modifie pas et la convention ne se marque
    pas signée à la main. Annuler ou supprimer le stage annule la demande chez Sign.vet.
  - Sign.vet est déclaré comme destinataire externe de données personnelles.
  - Dans une activité qui signe par Sign.vet, l'action *Marquer signée* s'appelle *Suivre les
    signatures* : la convention passe à *Signée* d'elle-même. Voie de secours : *Déposer la
    convention signée* reste proposé sur la page de suivi, même pendant une demande ; le PDF
    déposé, obligatoire, vaut convention signée et annule la demande en cours. Version
    `2026120101`, sans changement de schéma.
  - À la validation d'une demande par la DEVE, la case du cadre de signatures décide du circuit
    de la convention : cochée, c'est une convention papier et rien n'est envoyé à Sign.vet ;
    décochée, la convention part en signature électronique dès la validation et la DEVE arrive
    sur le suivi des signatures. Le PDF envoyé à Sign.vet ne porte plus le cadre de signatures.
    La génération du PDF reste proposée dans les deux cas.
  - Suivi des signatures en consultation seule pour l'étudiant et son enseignant référent
    (*Suivre les signatures* sur la ligne du stage) : signataires et état de chacun, sans adresse
    ni fichier, sans relance ni annulation. Le maître de stage, qui n'a pas de compte, reçoit à
    l'envoi un courriel avec un lien à jeton vers la même vue (`signvet_status.php`).
  - Version `2026120200`. Schéma : champ `stage_signvet_request.viewtoken` (jeton de consultation
    du maître de stage).
  - Guides de paramétrage (1.13), étudiant (1.7) et enseignant référent (1.5) : signature
    électronique, avec captures (`docs/guides/captures/demo_signvet.php`,
    `plan_signvet*.json`).
  - Version `2026120100`. Schéma : table `stage_signvet_request`, champs
    `stage.conventionsignmode` et `stage.establishmentsignatoryemail`.
  - L'intégration suit la documentation de l'API v1.2.3 et n'a pas été essayée contre le service
    réel : à valider en préproduction avant mise en service.
- Thématiques à organismes proposés (`placementlib.php`). Une thématique peut désormais proposer
  aux étudiants une liste d'organismes d'accueil, qu'ils classent par ordre de préférence avant
  d'y être affectés. L'option se règle dans la fiche de la thématique, volet *Organismes
  proposés* : activation, nombre de vœux à classer, date de clôture des vœux, et autorisation
  des demandes hors liste.
  - *Organismes* (`placement_offers.php`) : chaque organisme a un nombre de places, des précisions
    montrées aux étudiants et les coordonnées de la convention (adresse, représentant, service,
    téléphone, courriel, SIRET, lieu, pays, tuteur). Ils s'ajoutent à la main, par import d'un
    classeur Excel (`placement_import.php`, modèle téléchargeable, organisme existant mis à jour
    au réimport) ou par reprise des organismes de stages précédents de cette promotion ou d'une
    autre (`placement_pick.php`, coordonnées du stage le plus récent).
  - *Vœux* (`placement.php`) : l'étudiant classe le nombre d'organismes demandé, les modifie ou
    les retire jusqu'à la clôture. Un encart *Organismes proposés* de la page *Mes stages* indique
    où il en est et l'action à faire.
  - *Appariement* (`placement_matching.php`) : à la date de clôture, une tâche planifiée horaire
    apparie les étudiants et leur annonce le résultat par courriel (nouveau modèle
    personnalisable *Résultat de l'appariement*). Les étudiants sont tirés au sort ; dans cet
    ordre, chacun reçoit le mieux classé de ses vœux où il reste une place. La DEVE peut lancer
    l'appariement sans attendre, le rejouer en tour complémentaire (seuls les étudiants sans
    affectation y passent), affecter ou réaffecter un étudiant à la main (parmi ses vœux depuis
    le tableau, à n'importe quel organisme depuis le formulaire *Affecter hors vœux*), rouvrir les
    vœux et exporter vœux et affectations.
  - *Demande de convention* : l'étudiant affecté ouvre sa demande depuis son affectation ; la
    thématique y est fixée et les coordonnées de l'organisme préremplies, corrigeables. Le stage
    reste rattaché à l'affectation, qui redevient utilisable s'il est annulé ou supprimé.
  - *Hors liste* : selon le réglage de la thématique, une demande de convention avec un organisme
    hors de la liste est refusée, ou admise avec le numéro SIRET de l'organisme obligatoire, sauf
    pour un stage à l'étranger. La règle ne s'applique pas aux demandes déposées par la DEVE.
  - Trois tables (`stage_placement_offer`, `stage_placement_wish`, `stage_placement_assign`) et
    cinq champs de `stage_theme`. Sauvegarde et restauration, import de thématiques (réglage et
    organismes, sans la date de clôture), réinitialisation du cours (vœux et affectations
    supprimés, vœux rouverts), transfert d'un étudiant et données personnelles en tiennent compte.
  - Améliorations après l'audit (version `2026111701`) :
    - *Règle d'appariement* au choix par thématique : le tirage au sort, ou « le plus d'étudiants
      placés » (flot de coût minimal : le plus d'étudiants placés, puis la plus petite somme des
      rangs, le tirage départageant les égalités). L'algorithme est isolé dans
      `classes/local/placement_matcher.php`, sans accès à la base.
    - *Trace des tours* (`stage_placement_round`, `stage_placement_draw`) : graine du tirage, ordre
      de passage, places de départ, vœux de chacun à ce moment et résultat. La page *Vœux et
      appariement* liste les tours, les rejoue pour vérifier le résultat et les exporte.
    - *Renoncement* : l'étudiant affecté peut renoncer à son organisme tant que sa demande n'est
      pas déposée ; la place est libérée et ses vœux retirés. Un étudiant affecté ne peut déposer
      de demande hors liste qu'après y avoir renoncé, et une demande hors liste retire ses vœux.
    - L'appariement ne place plus un étudiant qui a déjà un stage en cours sur la thématique. Un
      tour complémentaire ne propose que les organismes qui ont encore une place libre.
    - *Vœux incomplets* (organismes ajoutés ou supprimés depuis la saisie) signalés à l'étudiant et à
      la DEVE ; vœux renumérotés à la suppression d'un organisme.
    - *Relance* des étudiants sans vœux complets trois jours avant la clôture, une fois par
      campagne, par la tâche horaire (nouveau modèle de courriel personnalisable).
    - *Période d'accueil* des organismes : montrée aux étudiants, reprise comme dates de la demande,
      importable (colonnes « Début » et « Fin »).
    - *Origine de la demande* (organisme attribué ou hors liste, avec le SIRET) affichée dans le
      détail du stage et sur les pages de validation.
    - *Journalisation* : cinq événements (vœux enregistrés, tour d'appariement, affectation modifiée
      par la DEVE, renoncement, vœux rouverts).
    - *Import Excel* : cellules telles que les tableurs les enregistrent (nombres décimaux ou en
      notation scientifique, téléphone privé de son 0, dates du tableur) ; refus de ramener un
      organisme sous le nombre d'étudiants affectés. Vérifié sur un classeur enregistré par
      LibreOffice Calc, joint aux tests.
    - Affichage et exports sortis de `placementlib.php` (`classes/output/placement_view.php`,
      `classes/local/placement_export.php`), courriels dans `classes/local/placement_notifier.php`.
    - Vérifications : suites PHPUnit sur PostgreSQL 16, MariaDB 10.11 et Moodle 4.3 sous PHP 8.0
      (où un test utilisait une assertion absente de PHPUnit 9.5) ; scénarios Behat ;
      courriels envoyés par le vrai cron à un serveur SMTP local.
  - Audit du code (`docs/audit/audit-organismes-proposes.tex`) : aucun défaut critique ni faille
    de sécurité ; trois défauts majeurs et seize mineurs corrigés. La dispense de SIRET à
    l'étranger exige un pays, qui ne soit pas la France. La réinitialisation du cours efface aussi
    la date de clôture des vœux. La demande ouverte à partir d'une affectation doit porter sur
    l'organisme attribué. Une affectation dont la demande est déposée ne se déplace plus ; les
    affectations du tableau s'appliquent en un lot, ce qui permet un échange. Deux organismes de
    même nom et de SIRET différents ne sont plus confondus. Une date de clôture passée est refusée.
    Les courriels d'un appariement lancé par la DEVE partent par une tâche ponctuelle. Un pays
    « France » ne fait plus un organisme étranger.
  - Scénarios Behat (`tests/behat/placement.feature`) : vœux, appariement et demande préremplie ;
    demande hors liste refusée, puis admise avec SIRET ou pays ; gestion des organismes et
    affectation à la main par la DEVE. Générateurs Behat pour les organismes, les vœux et les
    affectations. Le menu d'affectation de chaque étudiant a un vrai libellé, masqué à l'écran.
  - Les suites PHPUnit passent sur MariaDB 10.11 comme sur PostgreSQL 16, et une vague du test de
    charge (400 étudiants, 32 simultanés) a été jouée sur MariaDB : aucune erreur, neuf invariants
    respectés.
  - Test de charge avec utilisateurs simulés (`docs/audit/organismes/`, rapport
    `docs/audit/test-de-charge-organismes.tex`) : quatre vagues, jusqu'à 1 000 étudiants et 64
    utilisateurs simultanés, 15 959 requêtes sans erreur et neuf invariants respectés (places
    jamais dépassées, une affectation et un stage par étudiant, aucun organisme en double). Les
    vagues comprennent l'import Excel : modèle réimporté, ajouts et mises à jour, deux imports
    simultanés du même classeur, réimports pendant la saisie des vœux, lignes en erreur, classeur
    de 2 000 lignes, fichiers refusés. Le test a fait alléger la page
    *Vœux et appariement*, qui pesait 11 Mo pour 1 000 étudiants : le menu de chaque ligne se
    limite aux vœux de l'étudiant (1,2 Mo).
- Nouvelle page *Actions DEVE en attente* (`deve_actions.php`), réservée à la DEVE et
  accessible depuis la barre de navigation : tous les stages de la promotion qui attendent une
  action de sa part (convention à générer, convention à marquer signée, invitation du maître de
  stage en échec, stage à valider), avec un décompte par type d'action, un filtre par thématique
  et par action, et pour chaque stage le bouton qui mène à l'action. Les stages annulés n'y
  figurent pas.
- Export de tous les questionnaires d'un stage (demande, auto-évaluation, évaluation de
  l'enseignant référent, évaluation du maître de stage) en Excel ou en PDF, depuis la page de
  détail du stage (`entry_questionnaires_export.php`). Ouvert à la DEVE, à l'enseignant référent
  de l'étudiant et à l'enseignant responsable de la thématique. L'Excel reprend les notes et les
  nombres en colonnes numériques ; le PDF présente un tableau question / réponse par
  questionnaire.
- Listes d'évaluation : cinq nouveaux types de question, en plus des choix multiples, des notes
  de 1 à 5 et des commentaires libres. *Cases à cocher* (plusieurs options parmi celles saisies,
  enregistrées une par ligne), *Oui / Non*, *Nombre* (virgule décimale acceptée), *Date*
  (enregistrée au format AAAA-MM-JJ) et *Texte court* (une ligne, 255 caractères au plus). Ils
  sont proposés dans tous les questionnaires (étudiant, enseignant, maître de stage, demande de
  stage), contrôlés côté serveur et affichés en clair en lecture seule. Le type « Choix
  multiples » est rebaptisé « Choix multiples (une seule réponse) » et une aide décrit chaque
  type. Les options ne sont demandées que pour les choix et les cases à cocher.
- Export Excel, feuille des réponses : la réponse est écrite en clair (« Oui »/« Non », date mise
  en forme, cases cochées séparées par « ; ») ; deux colonnes sont ajoutées en fin de ligne,
  *Valeur numérique* (le nombre, ou 1/0 pour un oui/non) et *Type de question*. Les colonnes
  existantes gardent leur place. L'export des données personnelles écrit lui aussi les réponses
  en clair.
- Questionnaire de demande (pré-stage) : nouvel export par thématique, depuis la liste des
  stages de la thématique (`theme_stages.php`), au format choisi (Excel, CSV, ODS…). Une ligne
  par stage ayant répondu, une colonne par question (y compris celles retirées depuis de la
  liste), précédées du n° de stage, de l'étudiant, de son courriel, des dates et des statuts du
  stage et de la convention ; notes et nombres en valeur numérique. L'export suit les filtres de
  la liste (recherche, statut) et est ouvert à la DEVE et aux responsables de la thématique
  (`request_answers_export.php`).
- Export Excel général (`export.php`) : le classeur est écrit en flux par OpenSpout au lieu d'être
  construit en mémoire par la bibliothèque Excel de Moodle. Pour 3 000 stages, l'export passe de
  78 s à 7,6 s et son pic de mémoire de 554 Mo à 69 Mo ; pour 8 000 stages, de 166 s à 15 s et de
  1 089 Mo à 116 Mo. Feuilles, colonnes, ordre et valeurs sont inchangés (comparaison cellule par
  cellule). Les dates s'affichent désormais au format jj/mm/aaaa, que l'ancien export demandait
  sans l'obtenir (elles apparaissaient avec l'heure), et les textes sur plusieurs lignes sont
  renvoyés à la ligne dans leur cellule.
- Listes d'évaluation : réenregistrer une liste ne retire plus les balises de ses options
  (« <b>Urgences</b> » devenait « Urgences », et les réponses déjà données ne correspondaient plus
  à aucune option) ; les options sont échappées dans les listes déroulantes du questionnaire de
  demande.
- Questionnaire de demande : les réponses texte sont de nouveau débarrassées des espaces en début
  et en fin, comme avant l'arrivée des types de question.
- Services web `get_my_stages` et `register_entries` : classes `core_external` au lieu de
  `lib/externallib.php`.
- Check-list de la demande de convention (pré-stage) : elle parle désormais de *prérequis* et
  non plus d'*objectifs* (« Check-list des prérequis », colonnes « Prérequis » et « Rempli »,
  justification « Si non rempli, pourquoi ? »), en français et en anglais, ainsi que dans les
  guides et la documentation. Les documents déposés par thématique restent des documents
  d'objectifs.
- Audit de ces ajouts (`docs/audit/audit-types-de-question.tex`), relecture et tests dans un Moodle
  réel (68 scénarios, montée en charge de 16 à 64 clients, 20 700 demandes). Corrections :
  - les réponses à liste fermée ou à format strict ne sont plus nettoyées par `PARAM_TEXT` : une
    option contenant une balise ou « < » redevient choisissable ;
  - une question déjà répondue ne change de type que vers un type compatible (choix unique vers
    cases à cocher, texte court vers commentaire, note vers nombre) ;
  - le transfert entre promotions ne rattache plus une réponse à une question de type incompatible ;
  - export pré-stage : Excel écrit en flux, cellules typées (nombres numériques, textes jamais
    lus comme formules), 20 700 lignes en 3,5 s au lieu d'une erreur mémoire ; stages lus par
    paquets ; courriel réservé à la DEVE ; dates au format AAAA-MM-JJ ; valeurs échappées en
    HTML et PDF ; formules neutralisées sous Moodle 4.3 ; format inconnu refusé ;
  - nombre infini refusé, tableau falsifié signalé comme réponse invalide, oui/non dans la langue
    de l'utilisateur et sur sa propre ligne, date du formulaire de demande grégorienne, texte
    court borné côté navigateur.
- Guides : captures des nouveautés (`demo_questions.php`, `plan_questions.json`) et texte sur
  les types de question, l'export pré-stage et la check-list des prérequis.
- Demande de convention (`convention_request.php`) et enregistrement de stage par l'étudiant
  (`student_register.php`) : une valeur absente d'une liste déroulante (formulaire falsifié)
  est refusée par la validation, sur son champ, au lieu de disparaître des données et de faire
  échouer l'enregistrement sur la contrainte NOT NULL de `stage_convention_detail`
  (`stage_validate_select_fields()`, test `select_validation_test`).
- Corrections de la relecture avant mise en production
  (`docs/audit/relecture-avant-production.tex`), version `2026112900` (étape de mise à jour :
  `stage_placement_draw.wishes` passe en texte) ; maturité `MATURITY_STABLE` :
  - *Convention* : la case A imprime l'année d'étude que l'étudiant a choisie pour son stage
    (`stage_entry.studyyear`), et non l'année minimale de la thématique ; celle-ci ne sert plus
    que pour un stage sans année (`stage_convention_entry_year()`).
  - *Validation DEVE groupée* : un stage déjà validé par la DEVE n'est plus revalidé ; sa durée
    retenue, son commentaire, l'auteur et la date de sa validation restent ceux de la validation
    unitaire, et il n'entre plus dans le nombre de stages validés annoncé. Chaque ligne est
    verrouillée avant d'en relire le statut.
  - *Appariement automatique* : l'annonce des résultats part par la tâche ponctuelle
    `notify_placement_results`, mise en file dans la transaction du tour, comme pour un
    appariement lancé par la DEVE ; un envoi en échec n'est plus perdu. Une relance en échec ne
    prive plus les thématiques suivantes de la leur.
  - *Campagne rouverte* : un vœu qui porte sur un organisme qui n'est plus proposable (complet au
    tour précédent) ne compte plus comme vœu valide. L'étudiant est relancé, averti sur sa page et
    compté parmi les vœux incomplets de la page *Vœux et appariement*.
  - *Double clic sur « Lancer l'appariement »* : le formulaire transmet le dernier tour connu,
    recontrôlé sous le verrou ; un second envoi depuis une page périmée est refusé avec un
    message, un tour complémentaire lancé depuis la page rechargée reste possible.
  - *Inscriptions suspendues* : l'appariement, les relances de vœux et la page *Vœux et
    appariement* ne retiennent que les inscriptions actives (`stage_get_enrolled_students()`
    prend un paramètre `$onlyactive`, faux par défaut pour les autres listes).
  - *Trace du tirage* : les vœux de chaque étudiant sont gardés en entier (champ texte au lieu de
    255 caractères) ; la vérification d'un tour ne compare plus de listes tronquées.
  - *Évaluation du maître de stage* : refusée sur un stage validé par la DEVE ou dont
    l'évaluation a été contournée ; le lien affiche alors que le dossier est clos.
  - *Bouton « Générer la convention »* : proposé seulement pour une convention éditée ou signée
    (`stage_convention_can_be_generated()`, les constantes n'étant pas ordonnées), et contrôlé
    côté serveur dans `convention.php`, courriel « convention prête » compris.
  - *Import de classeurs XLSX* : une partie du classeur de plus de 128 Mo une fois décompressée
    est refusée avant lecture, avec un message.
  - *Capacités* : risques déclarés (`RISK_PERSONAL`, `RISK_DATALOSS`, `RISK_SPAM`) ; les rôles par
    défaut ne changent pas.
  - *Export de l'appariement* : même garde contre les formules que l'export du questionnaire de
    demande (`stage_dataformat_escaper()`, partagé).
  - *Relances de convention* : rien ne part pour une activité masquée.
  - *Détail de convention* : la ligne du stage est verrouillée avant de chercher le détail
    existant ; une double soumission ne crée plus deux lignes.
  - *Import CSV des stages et des référents* : une adresse portée par plusieurs comptes met la
    ligne en erreur au lieu de l'attribuer au dernier compte lu.
  - *Données personnelles* : l'effacement des données d'un personnel (enseignant, DEVE) cité dans
    le stage d'un autre étudiant ne fait plus que dissocier son compte ; son appréciation, ses
    commentaires, les dates de validation et de signature, les motifs de refus et d'annulation et
    ses réponses au questionnaire de l'enseignant restent au dossier de l'étudiant (décision de
    l'auteur). Registre complété (`stage_placement_offer`, coordonnées de tiers, et les champs
    manquants de `stage_entry` et `stage_convention_detail`) ; l'export ajoute les dates du
    circuit de convention, d'annulation et de modification, et rend lisibles celles du détail.
  - Commentaire de la règle « le plus d'étudiants placés » corrigé : nombre d'affectés et somme
    des rangs sont optimaux, l'ordre tiré ne garantit pas la répartition des rangs à coût égal.
  - Test `prerelease_corrections_test` (une vérification par correction).
- Stages dont les périodes se recoupent (demande de l'auteur) :
  - *Saisie de l'étudiant* (`student_register.php`), *enregistrement par la DEVE* (`register.php`,
    un stage ou en masse) : une période qui recoupe celle d'un autre stage non annulé de l'étudiant,
    quels que soient sa thématique et son organisme (un même organisme peut être écrit de deux
    façons), n'est enregistrée qu'après confirmation. Le formulaire affiche « Ce stage recoupe :
    … S'agit-il d'un autre stage ? » et une case à cocher, qui n'apparaissent qu'en cas de
    recoupement ; en modification, le stage lui-même est exclu. Le recoupement est recalculé sous
    le verrou de l'activité à l'envoi : la confirmation ne vaut que pour les stages présentés (jeton
    lié à la session), une case forgée ne suffit pas, et la question est reposée si un stage
    recoupant est apparu entre-temps (`classes/form/overlap_confirmation.php`). Le doublon exact
    (même thématique, mêmes dates) reste refusé.
  - *Import CSV simple* (`import.php`) : les lignes qui recoupent un stage existant ou une ligne
    précédente du fichier ne sont pas importées ; elles sont présentées comme doublons probables et
    importées seulement si la DEVE les coche, avec la prévisualisation partagée des autres imports
    (`import_preview`).
  - Une seule définition du recoupement (`stage_entry_overlaps_dates()`), utilisée aussi par
    `stage_find_probable_duplicate_entries()` ; `stage_find_overlapping_entries()` en est la variante
    restreinte aux dates.
  - *Stages annulés* : une nouvelle saisie aux dates d'un stage annulé passe sans question ni refus
    de doublon (formulaires de l'étudiant et de la DEVE, enregistrement en masse). À l'import (CSV,
    StageVet, ancien suivi, export global), une ligne qui correspond à un stage annulé n'est plus ni
    recréée ni écartée en silence : elle est signalée (« correspond à un stage annulé le … »), non
    importée par défaut, et importée comme nouveau stage si la DEVE le demande. Avant : refusée
    comme doublon (CSV, même thématique et mêmes dates), évaluations reportées sur le stage annulé
    (StageVet, même thématique), écartée comme identique (ancien suivi) ou recréée en silence (CSV
    et StageVet sur une autre thématique, export global). Un stage annulé n'est jamais rouvert.
  - Guides de l'étudiant et de paramétrage mis à jour (sans nouvelles captures) ; test
    `overlap_duplicates_test`.
- *Validation DEVE* (`deve.php`) : le filtre de statut ne propose plus « Validé DEVE ». La page ne
  liste que les stages pas encore validés, ce choix n'affichait donc jamais rien ; une valeur
  au-delà, venue d'un ancien lien, est ignorée. Défaut relevé par les tests de parcours sur le
  serveur de test.
- Procédures interrompues en cours de route (`docs/audit/test-de-pannes.tex`) :
  - *Imports à prévisualisation* (suivi historique, restauration d'un export global, import CSV
    avec recoupements) : la confirmation porte l'identifiant de la prévisualisation affichée. Un
    autre fichier analysé entre-temps dans un second onglet n'est plus importé à la place de celui
    relu ; la page répond que la prévisualisation a expiré, et l'autre reste confirmable dans son
    onglet. Avant : « Confirmer » importait le dernier fichier analysé, quel que soit l'écran.
  - *Enregistrement d'un stage par la DEVE* (`register.php`) : le stage, ses plages, sa dispense de
    convention et son type sont écrits dans une transaction. Une requête interrompue laissait un
    stage sans plage, ou avec une seule plage couvrant l'intervalle entre deux périodes, ou sans
    son type ; le renvoi du formulaire proposait alors un doublon.
  - *Réinitialisation d'un stage* (`stage_reset_entry()`) : l'avis de l'enseignant référent et ses
    réponses au questionnaire sont effacés dans une transaction. Interrompue, la réinitialisation
    laissait les réponses de l'ancien circuit affichées sur un stage redevenu « Enregistré ».
  - *Suppression de stages* (`stage_delete_entries()`) : une seule transaction, y compris depuis la
    réinitialisation du cours, l'effacement de données personnelles et la suppression de
    l'activité, qui pouvaient laisser des stages vidés de leur demande de convention ou de leurs
    plages.
  - *Relance avant la clôture des vœux* : la relance est notée et les envois sont mis en file dans
    une même transaction, par paquets de cinquante étudiants (nouvelle tâche ponctuelle
    `send_placement_reminders`). Avant, les courriels partaient dans la foulée, relance déjà
    notée : un passage interrompu ne relançait jamais les étudiants restants.
  - *Annonce du résultat de l'appariement* : répartie en tâches de cinquante étudiants. Une tâche en
    échec, reprise par le cron, ne renvoie plus l'annonce à toute la promotion ; un étudiant dont
    l'envoi échoue n'arrête plus les suivants.
  - *Invitations des maîtres de stage et relances de convention* (tâches planifiées) : une saisie
    qui lève une exception est tracée et n'arrête plus le passage pour les saisies suivantes.
  - Tests `interrupted_procedures_test` et `import_preview_test` ; une base de données de test qui
    échoue à sa k-ième écriture (`tests/fixtures/failing_database.php`) vérifie qu'une procédure
    interrompue ne laisse rien.
  - Version `2026113000` (nouvelle classe de tâche : la montée de version rafraîchit le cache des
    classes). Pas de changement de schéma.

### mod_stagesynthesis
- Version `2026120400`, publication `0.3.0`, dépendance portée à `mod_stage` `2026120400` : le
  numéro n'avait pas suivi les trois derniers changements du module, dont les chaînes n'étaient
  donc pas rechargées sur un site déjà à jour.
- Encadré d'alerte retiré de la page de synthèse : les actions à mener, classées par priorité,
  suffisent.
- Page de synthèse : l'alerte *Signature manquante* et les *Actions à mener* de la page DEVE y sont
  reprises pour les étudiants de l'enseignant, toutes promotions confondues, limitées à ce qu'il
  peut réaliser lui-même : évaluation et validation d'une demande de convention, chacune avec son
  bouton ; l'alerte ne signale que les demandes de convention qu'il a à valider. Tests `action_rows_test`.
  Version `2026120200`, dépendance portée à `mod_stage` `2026120203`.
- Version `2026112900`, maturité `MATURITY_STABLE`. Dépendance portée à `mod_stage` `2026112900` :
  les pages appellent des fonctions arrivées avec les versions `2026100301` à `2026102600`.
- Les liens vers les activités « Gestion des stages » sont remplacés dans une transaction : une
  erreur en cours de route ne vide plus la liste.

### Dépôt
- Fichier compilé de Python (`docs/audit/questions/__pycache__`) retiré du suivi et ignoré.
- Banc d'injection de pannes (`docs/audit/pannes/`) : pilote de base de données qui arrête une
  procédure à sa k-ième écriture, trace des écritures de chaque page, scripts de coupure. Rapport :
  `docs/audit/test-de-pannes.tex`. Les scénarios du banc de concurrence envoient l'identifiant de
  la prévisualisation avec la confirmation d'un import, et celui des organismes proposés
  (`docs/audit/organismes/load.py`) le dernier tour connu avec le lancement de l'appariement, que
  la page exige depuis la correction du double appariement.

## mod_stage 0.6.0 et mod_stagesynthesis 0.2.2 — 2026-11-07

Version technique `2026110700` pour `mod_stage` (étape de mise à jour : quatre champs) et
`2026110700` pour `mod_stagesynthesis`. Les entrées accumulées depuis la 0.5.1 sous la mention
« Non publié » sont rattachées à cette version.

### Dépôt
- Ajout du texte de la licence (`LICENSE`, GNU GPL v3), de cet historique et de `.editorconfig`.
- `.DS_Store` retiré du suivi Git.
- Moodle 4.3 minimum (`requires = 2023100900`) pour les deux modules, et donc PHP 8.0 : avant
  Moodle 4.3, les noms de champs sont limités à 30 caractères, et
  `establishmentrepresentativetitle` (32) et `conventionrequireteachervalidation` (34) les
  dépassent ; le module ne s'installait pas sur Moodle 4.0 à 4.2.
- CI : JIT désactivé (`opcache.jit=disable`) ; son avertissement au démarrage de PHP faisait
  échouer l'installation de Moodle par `moodle-plugin-ci`.
- CI : les gabarits Mustache sont vérifiés sur leurs copies installées dans `moodle/` ; le
  vérificateur de Moodle refuse les fichiers situés hors de son dossier.
- CI : le job Moodle tourne désormais sur deux combinaisons, Moodle 4.3 avec PHP 8.0 et
  Moodle 4.5 avec PHP 8.2 ; le contrôle PHPDoc est bloquant ; le workflow peut être lancé à la
  main (`workflow_dispatch`). La couverture de code est mesurée (pcov) sur la combinaison la plus
  récente, résumée dans le journal du job et publiée en artefact Clover.
- Tests : cas tabulaires portés en `dataProvider` (filtre de statut, chevauchements de plages).
- CI : la suite PHPUnit tourne aussi sur MariaDB (Moodle 4.5, PHP 8.2), pour le SQL écrit par le
  module lui-même.
- CI : scénarios Behat joués sans JavaScript (serveur web intégré de PHP, profil `default`) sur
  la combinaison Moodle 4.5 / PHP 8.2.

### Les deux modules
- Nouvelle icône : mallette dont l'empreinte de patte est évidée, donc visible quelle que soit la
  couleur que Moodle applique au pictogramme ; l'ancienne, à pastille blanche, perdait l'empreinte.
  Les activités passent de la finalité « administration » (rose dans Moodle 4.4 et 4.5) à
  « communication » (orange, la couleur d'origine du module).

### mod_stage
- Questionnaire de demande de stage par thématique : une liste d'évaluation de type
  « Questionnaire de demande de stage », choisie par la thématique, est remplie par l'étudiant
  avec sa demande de convention (et lors de l'enregistrement du stage par l'étudiant). Réponses
  obligatoires contrôlées côté serveur ; réponses présentées aux validateurs, à la DEVE et dans le
  détail du stage ; celles d'une thématique abandonnée sont retirées.
- Numéro SIRET de l'organisme d'accueil, facultatif, dans la demande, la revue et la convention
  PDF : espaces acceptés, 14 chiffres et clé de Luhn vérifiés (exception de La Poste). Exporté et
  restauré avec l'export global.
- Validation de la demande de convention avant la DEVE par l'enseignant référent, un enseignant
  responsable de la thématique, ou les deux (paramètre « Qui valide la demande »). Chaque
  validation est enregistrée à part ; la demande passe à la DEVE quand toutes sont réunies. Un
  responsable de thématique sans étudiant attribué voit les demandes à valider. Courriel aux
  validateurs concernés ; événement Moodle précisant le titre de la validation.
- Corrections de l'audit du code (`docs/audit/audit-du-module.tex`) :
  - sécurité : structure et pays nettoyés et bornés à l'enregistrement, quelle qu'en soit la
    source, et échappés à l'affichage ; comptes rendus d'import échappés ; envois de fichiers
    d'import analysés par l'antivirus de Moodle ; suppressions et transfert en POST seulement ;
    relance du maître de stage réservée à la DEVE ; coordonnées de l'étudiant masquées au
    responsable de thématique ; lien du maître de stage réduit à une confirmation après
    évaluation ; alerte quand l'adresse du maître de stage est celle de l'étudiant ou d'un
    inscrit ; suivi multi-promotions réservé aux inscriptions actives ;
  - circuit : la réinitialisation efface l'avis de l'enseignant ; la validation en masse écarte
    les stages refusés et retient les jours cochés ; le transfert emporte la mobilité d'études ;
    jours effectifs dans le fuseau du site ; durées par année d'une thématique bornée calculées
    comme au tableau de bord ; contournement du maître de stage gardé et tracé ; nouvelle demande
    de convention sans les décisions de la précédente ; dispense conservée sur un stage évalué ;
    relance de convention rejouée après report ; champs bornés à la taille de leurs colonnes ;
  - imports : en-tête du CSV facultative, lignes incomplètes et durées non entières signalées ;
    évaluateur conservé à l'import historique ; évaluations saisies dans l'activité préservées au
    réimport StageVet ; classeurs invalides refusés proprement ;
  - conventions : gabarit et logos vérifiés à l'envoi et avant génération, message clair pour un
    PDF illisible, fichiers temporaires toujours supprimés ; noms sans entités HTML dans les PDF,
    classeurs, courriels et noms de fichiers ; courriels dans la langue du destinataire ;
  - RGPD et sauvegarde : registre complété, jours effectifs, référents et responsabilités
    exportés, réponses de l'enseignant effacées avec son compte ; responsables de thématique
    conservés à la duplication d'une activité ;
  - événements : édition d'un stage et contournement du maître de stage journalisés ;
    descriptions en anglais ; 40 chaînes de langue inutilisées supprimées.
- Accès simultanés (test de concurrence, `docs/audit/test-de-concurrence.tex`) :
  - circuit du stage : l'auto-évaluation, l'avis ou le refus de l'enseignant référent et
    l'évaluation du maître de stage ne sont plus écrits que si le stage est toujours dans l'état
    lu à l'ouverture de la page. Une validation, un refus ou une annulation enregistrés
    entre-temps par la DEVE ne sont donc plus effacés : un stage annulé ne repasse plus en
    « évalué par l'étudiant », et le maître de stage ne peut plus évaluer un stage annulé, ni
    évaluer deux fois. Les réponses au questionnaire ne sont enregistrées qu'avec l'étape
    elle-même. Une seconde annulation simultanée ne remplace plus l'auteur ni le motif de la
    première ;
  - conventions : la validation ou le refus de la demande par un enseignant référent, la revue et
    la signature par la DEVE sont écrits à la même condition. Les deux référents d'un étudiant ne
    peuvent plus prendre chacun une décision sur la même demande. Un stage annulé n'avance plus
    dans le circuit de sa convention : les pages de validation, de revue et de signature le
    refusent, et ses demandes en cours sortent des files de l'enseignant et de la DEVE ;
  - l'utilisateur dont la saisie n'a pas été enregistrée est prévenu (« Ce stage a changé
    entre-temps »). Valider ou refuser un stage annulé donne un message sur la page du stage au
    lieu d'une page d'erreur ;
  - jours effectifs : enregistrés en même temps par l'étudiant, l'enseignant et la DEVE, ils
    faisaient échouer l'un des enregistrements sur l'index unique ;
  - import du suivi historique et restauration d'un export global : sous le verrou de l'activité,
    les doublons sont relus à la confirmation. Deux prévisualisations du même fichier
    confirmées l'une après l'autre (ou par deux membres de la DEVE) créaient tous les stages en
    double ; ceux enregistrés depuis la prévisualisation sont écartés et signalés ;
  - import des mobilités d'études : sous le verrou de l'activité et en une transaction, comme la
    validation unitaire. Deux imports simultanés s'arrêtaient sur l'index unique au milieu du
    fichier ;
  - import depuis une autre activité : sous le verrou de l'activité cible. Trois imports
    simultanés copiaient trois fois les thématiques ;
  - import StageVet : un stage supprimé pendant l'import ne fait plus finir l'import, déjà
    enregistré, sur une erreur ; le passage d'un stage existant à « évalué par l'étudiant »
    n'efface plus une validation DEVE simultanée.
- Restauration d'un export global : la prévisualisation est gardée dans un fichier temporaire, comme
  celle de l'import historique, et non plus dans la session. Pour un export de 30 000 stages, elle
  pesait 57 Mo, et chaque page suivante de l'utilisateur épuisait sa mémoire. Les limites de
  mémoire et de durée sont levées pour la lecture du classeur, qui échouait au-delà d'environ
  20 000 stages.
- Restauration d'un export global :
  - l'export se relit quelle que soit la langue de la session : intitulés de colonnes et valeurs
    (statuts, statut de convention, année d'étude, type de stage, situation dans l'année) sont
    reconnus en français comme en anglais ; une valeur non reconnue est signalée au lieu d'être
    remplacée en silence par la valeur par défaut ;
  - les intervenants (validateur DEVE, évaluateur, référent, signataire...) non inscrits au cours
    sont retrouvés parmi tous les comptes du site, par leur nom, si un seul compte correspond ;
    sinon, ils sont signalés ;
  - les dates d'invitation du maître de stage et de relance de convention sont exportées et
    restaurées, pour que la tâche planifiée ne les renvoie pas ; un export antérieur les tient pour
    envoyées dès que leur moment est passé ;
  - la date de dernière modification des stages est conservée.
- Restauration d'un export global : le téléphone du maître de stage reprenait celui de
  l'étudiant, les deux colonnes portant le même intitulé (« Téléphone », « Phone ») ; chaque
  colonne ne renseigne plus qu'un champ, dans l'ordre de la feuille.
- Restauration d'un export global : les stages d'une thématique masquée ou dont le nom contient
  « & » (écrit « &amp; » dans l'export) sont de nouveau restaurés ; l'apostrophe qu'ajoute
  l'export devant un texte commençant par = + - ou @ (téléphone « +33… », commentaire « - … »)
  n'est plus restaurée avec lui.
- Import StageVet : un export enregistré par Excel (Windows-1252) reste lisible après un
  arbitrage (étudiant à rapprocher, doublon probable) ; il n'importait plus rien à la seconde
  passe.
- Imports CSV et StageVet : une structure d'accueil de plus de 255 caractères est tronquée au
  lieu de faire échouer l'import de tout le fichier.
- Listes d'évaluation : nouveau type de question « Note (de 1 à 5) », saisie par boutons radio,
  affichée en étoiles et reprise dans la colonne numérique de l'export Excel des évaluations.
  Scénarios Behat (`tests/behat/evaluation_rating.feature`) : création d'une question notée,
  notation par l'étudiant lue par l'enseignant référent, réinitialisation d'un stage validé.
  Générateur Behat de questions d'évaluation et page « Evaluation lists ».
- Réinitialisation d'un stage : la décision de la DEVE (validation ou non-validation, auteur,
  date, commentaire, durée retenue) est annulée avec elle ; la fiche et les exports ne la
  présentent plus comme acquise.
- Demande de convention : les formulaires signalent une valeur trop longue pour la base
  (gratification : 20 caractères, téléphones : 30, autres champs : 255) au lieu de faire échouer
  l'enregistrement ; le stage, sa demande, ses informations de convention, ses plages et sa
  check-list sont enregistrés ensemble, un échec ne laissant plus de stage à la demande vide ;
  les imports StageVet et la restauration tronquent ces valeurs. Scénario Behat
  (`tests/behat/student_register.feature`) : enregistrement d'un stage avec demande de convention
  par l'étudiant, gratification trop longue refusée sans rien enregistrer, puis corrigée ;
  générateur Behat de gabarits de convention.
- Convention en PDF : les dates (naissance, début et fin, plages) sont écrites dans la langue du
  gabarit, et non plus dans celle de la DEVE qui génère la convention ; le format de date était
  demandé par un appel à get_string() invalide, dont l'avertissement empêchait la génération en
  mode débogage.
- Événements Moodle : consultation de l'activité et chaque transition du circuit (stage
  enregistré, auto-évaluation, évaluations de l'enseignant et du maître de stage, validation,
  non-validation, réinitialisation, annulation ; convention demandée, validée par l'enseignant,
  éditée, signée, refusée, dispense modifiée) laissent désormais une trace dans les journaux,
  rattachée au module, à la saisie et à l'étudiant, avec les statuts résultants.
- Tableaux de pilotage de `mod_stage` et `mod_stagesynthesis` rendus par des fonctions communes
  (formulaire de recherche, tri, colonnes, tableau paginé) au lieu de deux copies du même code.
  Au passage, la recherche courante n'est plus doublement échappée dans le champ de recherche.
- Premiers gabarits Mustache (`templates/`) et classes de sortie (`classes/output/`) : filtres
  des listes, tableau de pilotage, badges de statut, boutons d'action. Les fonctions de rendu
  existantes y délèguent ; le contrôle Mustache de la CI porte désormais sur de vrais gabarits.
- Scénarios Behat du circuit (`tests/behat/circuit.feature`) : auto-évaluation de l'étudiant,
  évaluation et non-validation par l'enseignant référent, validation DEVE avec durée retenue,
  tableau de pilotage, validation d'une demande de convention par l'enseignant référent. Générateur Behat (thématiques, saisies, attributions) et navigation vers
  les pages de gestion.
- Paramètres de requête lus avec leur type exact au lieu de `PARAM_RAW` : filtres de statut
  (nouvelle fonction `stage_optional_status_param`, qui conserve la distinction entre
  « tous les statuts » et le statut 0), boutons d'action et commentaires en texte brut.
- Suppression de stages en lot par la DEVE (`delete_entries.php`, bouton « Supprimer des
  stages » de la liste des stages), pour défaire un import erroné : sélection par cases à cocher
  ou par filtres, dont un filtre par jour d'enregistrement qui retrouve les stages d'un même
  import ; écran d'avertissement récapitulatif, puis double confirmation (case à cocher et nombre
  exact de stages à saisir). Chaque stage supprimé laisse un événement `entry_deleted` dans les
  journaux.
- Import historique : colonnes facultatives « Stage à l'étranger » et « Pays » dans chaque bloc,
  pour que les stages à l'étranger comptent dans l'obligation de mobilité internationale.
- `VERSION` de `db/install.xml` aligné sur le dernier point de sauvegarde.
- Mobilité d'études : dans le volet d'un étudiant (tableau de pilotage), la DEVE peut cocher
  « L'étudiant a effectué une mobilité d'études » et en indiquer le lieu (obligatoire). Une
  mobilité d'études validée remplit l'obligation de mobilité internationale sans jour de stage
  à l'étranger ; elle est affichée avec son lieu dans le bilan de l'étudiant et dans l'export
  Excel du bilan de promotion. Nouvelle table `stage_study_mobility` (version 2026102600),
  sauvegardée avec les données utilisateur et prise en charge par le fournisseur RGPD.
- Import Excel des mobilités d'études (`study_mobility_import.php`, lien dans l'administration
  de l'activité) : classeur XLSX à colonnes Email, Lieu et, facultativement, Mobilité d'études
  (oui/non), reconnues par leur intitulé ; modèle téléchargeable listant les étudiants inscrits ;
  erreurs signalées ligne par ligne sans bloquer les autres.
- Pilotage : après une action lancée depuis le volet d'un étudiant, retour sur ce volet et non
  plus sur la liste.
- Test de charge (`docs/audit/`) et corrections qui en découlent :
  - Export Excel : la colonne « Évalué par » était toujours vide (variable non définie) ; plages
    de dates, référents et enseignants responsables lus en une requête chacun au lieu d'une par
    stage, étudiant ou thématique ; limites de temps et de mémoire relevées.
  - Invitations des maîtres de stage : une seule tentative automatique. Plus d'invitation
    au-delà de 60 jours après la fin du stage (après son début s'il n'a pas de date de fin) ;
    activer l'évaluation sur une promotion qui a un historique invitait d'un coup tous les
    anciens stages. Un échec (adresse invalide, envoi refusé) est enregistré
    (`tutorrequestfailtime`, version 2026103101, sauvegardé avec le cours et exporté au titre
    du RGPD) et n'est plus jamais retenté par la tâche planifiée : la DEVE en est avertie sur le
    détail du stage et relance à la main, un envoi réussi effaçant l'échec. 200 tentatives au
    plus par passage. Adresse contrôlée dans les formulaires de convention, et envoyée sans les
    espaces qui l'entourent.
  - Listes (enregistrement, validation DEVE, enseignant référent, thématique, conventions,
    suppression) paginées en SQL au lieu de charger toute la promotion.
  - Volet de suivi de l'étudiant : données chargées une fois (cache du bilan de promotion) au
    lieu de plusieurs centaines de requêtes ; documents d'objectifs repérés en une requête.
  - Suppression des stages (réinitialisation, suppression de l'activité, RGPD), téléchargement
    groupé des rapports et lectures par identifiants faits par paquets : plus de liste `IN`
    dépassant les limites de MSSQL et d'Oracle, une requête de fichiers par paquet au lieu
    d'une par stage.
  - Verrou par activité sur les écritures en lot : création de stages (formulaires, création en
    masse, service web, imports CSV, StageVet et historique, doublons relus sous le verrou) et
    attribution des enseignants (référents, responsables, import historique). Attributions
    écrites par différences. Validation et rejet DEVE conditionnés au statut « non annulé »
    dans la requête même, en une transaction avec le commentaire et l'événement. Le jeton du
    maître de stage n'est plus remplacé quand l'affichage et la tâche planifiée le créent en
    même temps.
  - Plages de dates limitées à 366 jours (formulaires, service web, imports CSV et StageVet) ;
    une plage existante inchangée reste acceptée dans les formulaires de la DEVE et de
    l'enseignant. Import StageVet : mises à jour et créations en une transaction, doublons
    probables cherchés sans relire la base à chaque ligne. Événements : saisie et module de
    cours lus en une requête. Index sur la date de début des stages.
  - Listes : le tri à rebours par étudiant s'applique au nom comme au prénom (seul le prénom
    était trié à rebours). Message de doublon propre à l'étudiant.
  - Import historique : la prévisualisation est conservée dans un fichier temporaire propre à
    l'utilisateur et à l'activité (valable un jour) au lieu de la session, qu'un gros classeur
    alourdissait.
  - Import StageVet : les invitations des enseignants référents partent par une tâche ad hoc
    (`send_teacher_eval_requests`) au lieu de la requête web ; le compte rendu de l'import dit
    toujours qui sera invité et qui n'a pas de référent.
  - Import CSV des référents sous le verrou de l'activité, en une transaction.
- Import StageVet : le référent de la convention est le tuteur de l'export (enseignant référent
  de l'école) reconnu par son adresse ou son nom ; à défaut, l'enseignant référent attribué à
  l'étudiant. Les tuteurs sans compte reconnu ne bloquent plus rien et ne sont plus ignorés en
  silence : le compte rendu les liste avec le référent retenu et propose de choisir le bon
  compte enseignant, appliqué aux stages créés et aux lignes encore à arbitrer. Les étapes de
  l'import sont conservées dans un fichier temporaire au lieu de la session.

### mod_stagesynthesis
- Une activité liée n'entre dans le périmètre d'un enseignant que s'il peut toujours y accéder :
  inscription active et activité visible pour lui. Une inscription suspendue ou expirée gardait
  la vue sur ses anciens étudiants.
- Événement Moodle de consultation de l'activité.
- La clé du filtre de thématique combiné s'écrit `stagecmid-themeid` (au lieu de `:`) et est
  lue en `PARAM_ALPHANUMEXT`. Seuls les liens de filtre mis en favori avant ce changement sont
  concernés : ils reviennent à « toutes les thématiques ».

## Documentation — 2026-10-25
- Captures d'écran des trois guides refaites (guide de paramétrage 1.4, guides étudiant et
  enseignant référent 1.1) sur un site de démonstration reconstitué par script, après le passage
  des listes et tableaux aux gabarits Mustache. Outils rejouables dans `docs/guides/captures/` :
  jeu de données, plan de captures et pilote de navigateur.

## Documentation — 2026-10-16
- Guide de paramétrage illustré (LaTeX et PDF), versions 1.0 à 1.3 : mise en place d'une
  promotion, circuit des stages, fin d'année et diplomation, redoublement, rentrée, courriels.
- Guides étudiant et enseignant référent (version 1.0), mise en page commune `guide-commun.sty`.
- Correction de la documentation sur le moment réel de l'invitation du maître de stage
  (tâche planifiée quotidienne à partir du premier jour du stage).

## mod_stage 0.5.1 — 2026-10-03
- Correction d'une régression du courriel « convention prête » et de dates écrasées lors du
  dernier passage de l'audit.
- Pilotage : le bilan d'une promotion est calculé en une dizaine de requêtes grâce au cache de
  lecture `mod_stage\local\progress_cache` (plus de 16 000 requêtes auparavant pour
  180 étudiants). Bénéficie aussi au pilotage de `mod_stagesynthesis` et à l'export PDF.

## mod_stage 0.5.0 et mod_stagesynthesis 0.2.1 — 2026-10-02
- Thématiques : une seule page pour tous les volets d'une thématique ; toutes les années
  modifiables dans les durées par année.
- Enseignants référents : attribution directement dans le tableau, actions en masse.
- Notifications et conventions : une seule page, un seul enregistrement ; gabarits de
  conventions listés, édités et ajoutés sur une page dédiée.
- Listes d'évaluation nommées, éditées à part et choisies par la thématique ; création depuis
  la thématique et copie à l'import ; version anglaise des questions préservée.
- Plages de stage : suppression de la case « Activer », dates réelles à l'édition, dernière
  plage non supprimable.
- Import StageVet : évaluations de l'étudiant et du maître de stage ; doublons probables
  signalés ; restauration d'export réparée.
- Export Excel : évaluations lisibles et notes importées détaillées.
- Corrections issues de l'audit : imports, transfert et copie entre cours, circuit des stages.
- `mod_stagesynthesis` dépend de `mod_stage` 2026090300 ou plus (cohérence des retours
  depuis `convention_teacher_validate.php`).

## mod_stage 0.4.0 — 2026-09-19 au 2026-09-22
- Objectifs de stage par thématique : documents à télécharger et check-list renseignée lors
  de la demande de convention.
- L'étudiant est prévenu quand sa convention est prête à télécharger.
- Création du lien d'évaluation du maître de stage et envoi de l'invitation suivis séparément
  (version technique 2026092000) : consulter le lien ne bloque plus le cron, un échec d'envoi
  reste éligible à une nouvelle tentative.
- Import StageVet : aucune ligne n'est plus ignorée en silence, la DEVE rattache l'étudiant ;
  durée déclarée renseignée sans convention PDF analysée.
- Première suite de tests unitaires, annotations PHPDoc clarifiées.

## mod_stage 0.3.0 et mod_stagesynthesis 0.2.0 — 2026-09-11
- Sauvegarde et restauration Moodle (`backup/moodle2/`) pour les deux modules.
- Génération de la convention par la DEVE.
- Mise en place de l'intégration continue (`.github/workflows/ci.yml`).

## mod_stage 0.2.6 et mod_stagesynthesis 0.1.5 — 2026-09-06
- Premier module `mod_stagesynthesis` : vue transversale des étudiants d'un enseignant
  référent sur plusieurs promotions.
- Fournisseur de confidentialité (RGPD) de `mod_stage` et premiers tests PHPUnit (accès aux
  conventions, demande de convention papier, import historique, confidentialité).
- Validation DEVE : durée retenue modifiable (2026-08-30).

## mod_stage 0.2.1 — 2026-08-25
- Première publication du dépôt : enregistrement des stages par promotion, thématiques,
  conventions, évaluations, validation par la scolarité, README et logo.
