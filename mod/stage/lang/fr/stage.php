<?php
// This file is part of Moodle - http://moodle.org/
//
// This program is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * French strings for mod_stage.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Gestion des stages';
$string['modulename'] = 'Gestion des stages';
$string['modulenameplural'] = 'Gestions des stages';
$string['modulename_help'] = "Ce module permet aux étudiants de déclarer leurs stages par thématique, de les auto-évaluer, "
    . "aux enseignants référents de les évaluer, et à la DEVE de gérer les thématiques obligatoires et de valider "
    . "définitivement les stages, en masse ou un par un.";
$string['pluginadministration'] = 'Administration de la gestion des stages';
$string['stagename'] = "Nom de l'activité";

// Capabilities.
$string['stage:addinstance'] = 'Ajouter une activité de gestion des stages';
$string['stage:view'] = "Voir l'activité de gestion des stages";
$string['stage:submit'] = 'Saisir ses propres stages';
$string['stage:evaluateteacher'] = 'Évaluer les stages en tant que référent';
$string['stage:registerstages'] = 'Enregistrer les stages des étudiants';
$string['stage:managethemes'] = 'Gérer les thématiques de stage';
$string['stage:validatedeve'] = 'Valider définitivement les stages (DEVE)';
$string['stage:viewall'] = 'Voir tous les stages de tous les étudiants';
$string['stage:manageteachers'] = 'Attribuer les enseignants référents';

// Navigation / actions.
$string['managethemes'] = 'Gérer les thématiques';
$string['administration'] = 'Administration';
$string['importfromcourse'] = 'Importer depuis un autre cours';
$string['importfromcourse_help'] = "Copiez les thématiques, gabarits de convention, logos, textes de courriels "
    . "et/ou informations d'établissement d'une autre instance de l'activité (généralement dans un autre cours) "
    . "vers celle-ci, pour éviter de tout ressaisir à chaque nouveau cours. Seules les instances sur lesquelles "
    . "vous avez vous-même le droit de gérer les thématiques sont proposées comme source. Les éléments importés "
    . "s'ajoutent à ceux déjà présents ici (une thématique ou un gabarit portant déjà le même nom ici n'est "
    . "pas recopié, si bien que relancer l'import ne crée pas de doublons ; les logos, textes de courriels et informations d'établissement déjà renseignés sont "
    . "remplacés). Les listes d'évaluation choisies par les thématiques copiées sont copiées avec elles.";
$string['importsource'] = 'Instance source';
$string['importthemes'] = 'Thématiques';
$string['importtemplates'] = 'Gabarits de convention';
$string['importlogos'] = 'Logos';
$string['importemails'] = 'Textes des courriels';
$string['importemails_help'] = "Copie les sujets et corps de courriels personnalisés dans l'instance source "
    . "(page « Notifications »). Chaque courriel personnalisé dans la source remplace celui de cette instance ; "
    . "les courriels que la source n'a pas personnalisés sont laissés tels quels ici.";
$string['importestablishment'] = "Informations de l'établissement d'enseignement";
$string['importnothingselected'] = 'Sélectionnez au moins un élément à importer.';
$string['noimportsources'] = "Aucune autre instance de l'activité sur laquelle vous pouvez gérer les "
    . 'thématiques n\'a été trouvée.';
$string['importdone'] = 'Import terminé : {$a->themes} thématique(s), {$a->templates} gabarit(s) de convention, '
    . '{$a->logos} logo(s), {$a->emails} texte(s) de courriel, établissement {$a->establishmenttext}.';
$string['importdoneestablishmentyes'] = 'importé';
$string['importdoneestablishmentno'] = 'non importé';
$string['manageteachers'] = 'Attribuer les enseignants référents';
$string['devevalidation'] = 'Validation DEVE';
$string['deveactions'] = 'Actions DEVE en attente';
$string['deveactionsintro'] = 'Tous les stages de la promotion qui attendent une action de la DEVE : convention à relancer, à générer ou à marquer signée, invitation du maître de stage en échec, stage à valider. Ils sont classés par priorité : d\'abord les conventions non signées à moins d\'une semaine du stage, puis les stages qui commencent dans le mois. Un stage annulé n\'y figure pas.';
$string['deveactionall'] = 'Toutes les actions';
$string['deveactiondates'] = 'Dates du stage';
$string['deveactionopen'] = 'Ouvrir le stage';
$string['deveactionrequired'] = 'Action requise';
$string['deveaction_conventionreview'] = 'Convention à générer';
$string['deveaction_conventionsign'] = 'Convention à marquer signée';
$string['deveaction_tutorrequestfailed'] = 'Invitation du maître de stage en échec';
$string['deveaction_validate'] = 'Stage à valider';
$string['deveaction_conventionchase'] = 'Convention non signée à l\'approche du stage : relancer';
$string['deveactionopenstudent'] = 'Voir l\'étudiant';
$string['actionpriority'] = 'Priorité';
$string['actionpriority_urgent'] = 'Urgent';
$string['actionpriority_soon'] = 'Proche';
$string['actionpriority_normal'] = 'À traiter';
$string['startdelay_started'] = 'Déjà commencé';
$string['startdelay_today'] = 'Commence aujourd\'hui';
$string['startdelay_tomorrow'] = 'Commence demain';
$string['startdelay_days'] = 'Commence dans {$a} jours';
$string['pendingaction_conventionrequest'] = 'Demande de convention à déposer';
$string['pendingaction_conventionvalidate'] = 'Demande de convention à valider';
$string['pendingaction_selfeval'] = 'Auto-évaluation à faire';
$string['pendingaction_teachereval'] = 'Évaluation de l\'enseignant référent à faire';
$string['nodeveactions'] = 'Aucun stage n\'attend d\'action de la DEVE.';
$string['teachervalidation'] = 'Validation enseignant';
$string['mystages'] = 'Mes stages';
$string['registerstages'] = 'Enregistrer des stages';
$string['importcsv'] = 'Importer un fichier CSV';
$string['exportexcel'] = 'Exporter en Excel';
$string['globalimport'] = 'Restaurer un export global';
$string['globalimport_help'] = "Importez ici le fichier XLSX produit par « Exporter en Excel ». Une prévisualisation précède toujours la restauration. Les étudiants sont rapprochés par courriel et les thématiques par leur nom. Les stages déjà présents sont ignorés. Les pièces jointes, rapports, jours effectifs détaillés et réponses aux questionnaires ne peuvent pas être recréés, car l’export global ne contient pas leur contenu complet.";
$string['globalimportpreviewbutton'] = 'Analyser la sauvegarde';
$string['globalimportpreview'] = 'Prévisualisation : {$a} stage(s) prêt(s) à restaurer';
$string['globalimportconfirm'] = 'Confirmer la restauration';
$string['globalimportdone'] = '{$a} stage(s) restauré(s).';
$string['globalimportinvalid'] = 'Ce fichier ne contient pas la feuille « Stages » d’un export global compatible.';
$string['globalimportexpired'] = 'La prévisualisation a expiré. Analysez de nouveau le fichier.';
$string['globalimportunknownstudent'] = 'Ligne {$a->line} : étudiant « {$a->value} » introuvable, stage ignoré.';
$string['globalimportunknowntheme'] = 'Ligne {$a->line} : thématique « {$a->value} » introuvable, stage ignoré.';
$string['globalimportduplicate'] = 'Ligne {$a} : ce stage existe déjà, ligne ignorée.';
$string['globalimportunknownvalue'] = 'Ligne {$a->line} : « {$a->value} » n’est pas une valeur reconnue de la colonne « {$a->column} » ; la valeur par défaut est retenue.';
$string['globalimportunknownperson'] = 'Ligne {$a->line} : « {$a->value} » (colonne « {$a->column} ») ne correspond à aucun compte, ou à plusieurs : la personne n’est pas reprise.';
$string['exporttutorrequesttime'] = 'Date de l’invitation du maître de stage';
$string['exportconventionremindertime'] = 'Date de la relance de convention';
$string['allstages'] = 'Stages';
$string['promotionreport'] = 'Bilan de promotion';
$string['promotionreportpdf'] = 'Bilan de promotion (PDF)';
$string['promotiongeneratedon'] = 'Édité le {$a}';
$string['promotionsummary'] = '{$a->total} étudiant(s) : {$a->failed} en défaut sur une année échue, {$a->uptodate} à jour.';
$string['promotionfailedheading'] = 'Étudiants ne validant pas une année échue';
$string['promotionfailedheading_help'] = "Classés du plus en retard au moins en retard : d'abord par nombre d'années non validées, puis par ancienneté du retard.";
$string['promotionuptodateheading'] = 'Étudiants à jour';
$string['promotionnofailed'] = 'Aucun : toute la promotion valide les années échues.';
$string['promotionnouptodate'] = 'Aucun étudiant ne valide encore toutes les années échues.';
$string['promotionyeardone'] = 'OK';
$string['promotionyearfailed'] = 'NON';
$string['promotionuptodate'] = 'À jour';
$string['promotionfailedyears'] = 'Années non validées';
$string['promotioncoldays'] = 'Jours retenus';
$string['promotioncolthemes'] = 'Thématiques';
$string['promotionlegend'] = "OK : année validée. NON : année non validée. - : aucun objectif défini pour cet étudiant cette année-là. Seules l'année d'étude courante du stage et les précédentes sont prises en compte.";
$string['import'] = 'Importer';
$string['importcsv_help'] = "Importez un fichier CSV (enregistré depuis Excel via « Enregistrer sous > CSV »), avec les "
    . 'colonnes suivantes, séparées par des points-virgules ou des virgules, avec une ligne d\'en-tête facultative : '
    . '<code>email;theme;structure;datestart;dateend;duration;studyyear</code>. Le champ <em>email</em> doit correspondre à un '
    . "étudiant inscrit au cours, <em>theme</em> au nom exact d'une thématique existante, les dates au format "
    . 'AAAA-MM-JJ ou JJ/MM/AAAA (facultatives), <em>duration</em> à la durée déclarée en jours, et <em>studyyear</em> '
    . "à l'année d'étude de rattachement (facultative, de 1 à 6).";
$string['importcsvoverlaps'] = '{$a} ligne(s) recoupent un stage existant ou une ligne précédente du fichier';
$string['importcsvoverlaps_help'] = 'Ces lignes n\'ont pas été importées. Cochez celles qui sont d\'autres stages, puis confirmez : les autres ne sont pas importées. Une ligne qui correspond à un stage annulé crée un nouveau stage ; le stage annulé n\'est pas rouvert.';
$string['importcsvoverlapsconfirm'] = 'Importer les lignes cochées';
$string['importcsvlinecandidate'] = 'ligne {$a} du fichier';
$string['importcsvexpired'] = 'La prévisualisation a expiré : déposez à nouveau le fichier.';
$string['importresult'] = '{$a} stage(s) importé(s) avec succès.';
$string['importerrorupload'] = "Le fichier n'a pas pu être téléversé. Vérifiez sa taille et réessayez.";
$string['importerrorunknownemail'] = 'Ligne {$a->line} : aucun étudiant inscrit avec l\'adresse "{$a->email}".';
$string['importerrorsharedemail'] = 'Ligne {$a->line} : plusieurs comptes ont l\'adresse "{$a->email}" ; la ligne n\'est pas importée.';
$string['importerrormissing'] = 'Ligne {$a} : courriel de l\'étudiant ou thématique manquant, ligne ignorée.';
$string['importerrormissingstudent'] = 'Ligne {$a} : courriel de l\'étudiant manquant, ligne ignorée.';
$string['importerrorduration'] = 'Ligne {$a->line} : la durée « {$a->value} » n\'est pas un nombre entier de jours, ligne ignorée.';
$string['importerrorunknowntheme'] = 'Ligne {$a->line} : thématique "{$a->theme}" introuvable.';
$string['importerrorduplicate'] = 'Ligne {$a->line} : "{$a->email}" a déjà un stage sur la thématique "{$a->theme}" '
    . 'avec ces mêmes dates, ligne ignorée.';
$string['importerrordate'] = 'Ligne {$a->line} : date "{$a->value}" illisible (formats acceptés : AAAA-MM-JJ ou JJ/MM/AAAA), '
    . 'ligne ignorée.';
$string['importerrorperiodtoolong'] = 'Ligne {$a->line} : la plage de dates dépasse {$a->max} jours, ligne ignorée. Vérifiez l\'année de ses dates.';
$string['importerrordaterange'] = 'Ligne {$a} : la date de fin précède la date de début, ligne ignorée.';
$string['importstagevetcsv'] = 'Importer un export StageVet (CSV)';
$string['importstagevetcsv_help'] = "Importez directement le fichier CSV exporté depuis StageVet (menu export de "
    . "StageVet, sans modification). Les colonnes sont reconnues par leur en-tête (« Nom étudiant », "
    . "« Prénom étudiant », « Thème », « Début (convention)/Fin (convention) », coordonnées de l'organisme et du "
    . "tuteur, modalités, gratification...), dans l'ordre où StageVet les fournit habituellement. L'étudiant est "
    . "identifié par courriel si la colonne « Email étudiant » est renseignée, sinon par nom/prénom, et à défaut "
    . "par la colonne « Étudiant » du tableau de bord StageVet — les trois premières sont issues de la convention "
    . "PDF et restent vides tant que celle-ci n'a pas été analysée. La comparaison des noms est insensible aux "
    . "accents, à la casse et à l'ordre nom/prénom, parmi les étudiants inscrits au cours. "
    . "L'année du stage est définie par la colonne « Année étudiant (convention) », ou à défaut par « Année "
    . "d'étude ». Le « tuteur » de l'export est rapproché de l'enseignant référent Moodle, tandis que le « maître "
    . "de stage » est enregistré comme encadrant dans la structure d'accueil. Le nom de thématique doit "
    . "correspondre exactement à une thématique déjà créée dans cette "
    . "activité : StageVet n'utilisant pas les "
    . "mêmes intitulés par défaut, créez au préalable des thématiques portant les mêmes noms que ceux utilisés "
    . "dans StageVet (ex. « THEME LIBRE / A2, A3, A4, A5 »). Chaque stage importé est enregistré avec le statut de "
    . 'convention "Signée (StageVet)" (déjà signée hors de ce plugin) : les coordonnées de convention disponibles '
    . "dans l'export sont tout de même enregistrées à titre de référence, sans déclencher de génération de PDF. "
    . "Les dates de début et de fin de l'export constituent l'unique plage de dates du stage importé : une ligne "
    . "sans dates exploitables est signalée et ignorée. Aucune ligne n'est écartée en silence : celles dont "
    . "l'étudiant reste introuvable vous sont présentées pour que vous désigniez vous-même l'inscrit "
    . "correspondant. La durée déclarée est lue dans « Jours effectifs », « Jours déclarés » ou « Durée "
    . "(convention) » ; à défaut, le libellé « Durée » n'est retenu que s'il est exprimé en jours, un libellé "
    . "en semaines laissant place au nombre de jours de la plage de dates. Cette durée reste indicative : "
    . "c'est la durée retenue, fixée à la validation, qui compte pour les thématiques.";
$string['importstagevetnoheader'] = "Le fichier ne semble pas avoir de ligne d'en-tête reconnaissable. Vérifiez qu'il "
    . "s'agit bien d'un export StageVet non modifié.";
$string['importstageveterrornotheme'] = 'Ligne {$a} : aucune thématique renseignée.';
$string['importstageveterrordates'] = 'Ligne {$a->line} ({$a->student}) : dates de début et de fin absentes ou incohérentes. Ces dates constituent l\'unique plage du stage : la ligne est ignorée.';
$string['importstagevetunknownstudentsreport'] = '{$a} étudiant(s) introuvable(s) parmi les inscrits au cours';
$string['importstagevetunknownthemesreport'] = '{$a} thématique(s) introuvable(s)';
$string['importstagevetreportline'] = '{$a->value} (ligne(s) {$a->lines})';
$string['importstagevetunnamedstudent'] = 'Ligne {$a} (aucun nom dans le fichier)';
$string['importstagevetexpired'] = "Le fichier mis de côté pour le rattachement n'est plus disponible. "
    . 'Téléversez-le à nouveau.';
$string['importstagevetresolvenone'] = "Aucun étudiant n'a été désigné : rien n'a été importé.";
$string['importstagevetresolve_help'] = "Ces lignes n'ont pas pu être rattachées automatiquement à un étudiant "
    . "inscrit au cours : elles n'ont pas été importées. Cela arrive notamment lorsque la convention PDF n'a pas "
    . "encore été analysée dans StageVet, l'export ne portant alors que le nom affiché au tableau de bord. "
    . "Désignez pour chaque libellé l'étudiant inscrit correspondant, puis relancez l'import : seules les lignes "
    . 'que vous rattachez ici seront ajoutées, celles déjà importées ne le seront pas une seconde fois. Laissez '
    . "« Ne pas importer » pour les libellés que vous ne souhaitez pas traiter.";
$string['importstagevetresolvelabel'] = "Étudiant de l'export";
$string['importstagevetresolvelines'] = 'Ligne(s) concernée(s)';
$string['importstagevetresolvestudent'] = 'Étudiant inscrit au cours';
$string['importstagevetresolveskip'] = 'Ne pas importer';
$string['importstagevetresolveapply'] = 'Importer les lignes rattachées';
$string['historicalimport'] = 'Importer un ancien suivi Excel';
$string['historicalimport_desc'] = 'Reprendre les stages et stages EP validés dans l’ancien classeur de suivi, '
    . 'après ajout des adresses de courriel des étudiants.';
$string['historicalimport_help'] = 'Importe uniquement les stages validés des feuilles « Stages - validation ER » '
    . 'et « Stage EP - validation ER » de l’ancien classeur. Ajoutez auparavant une colonne intitulée exactement '
    . '« Email » sur la ligne 2 de chacune de ces deux feuilles et renseignez-la pour chaque étudiant. Les stages '
    . 'sont créés directement au statut validé DEVE ; le nombre de jours devient la durée déclarée et retenue. '
    . 'Les EP sont enregistrées comme stages complémentaires dans la thématique choisie ci-dessous. La feuille '
    . '« EP - saisie DEVE », constituée d’enseignements académiques en crédits, n’est pas importée. Une '
    . 'prévisualisation est toujours affichée avant insertion. Facultatif : une colonne « Stage à l’étranger » '
    . '(Oui / Non) et une colonne « Pays » dans un bloc marquent le stage comme effectué à l’étranger.';
$string['historicalimportfile'] = 'Classeur historique (.xlsx)';
$string['historicalimporteptheme'] = 'Thématique Moodle pour les stages EP';
$string['historicalimportpreviewbutton'] = 'Analyser et prévisualiser';
$string['historicalimportpreview'] = 'Prévisualisation : {$a} stage(s) prêt(s) à importer';
$string['historicalimportconfirm'] = 'Confirmer l’import de ces stages';
$string['historicalimportwarnings'] = '{$a} avertissement(s) à vérifier';
$string['historicalimportdone'] = '{$a} ancien(s) stage(s) importé(s) et validé(s).';
$string['historicalimportcomment'] = 'Validation reprise du suivi Excel historique.';
$string['historicalimportnodates'] = 'Dates non reconnues — texte original conservé';
$string['historicalimportnozip'] = 'L’extension PHP ZIP nécessaire à la lecture des fichiers XLSX est indisponible.';
$string['historicalimportinvalidfile'] = 'Le fichier ne peut pas être lu comme un classeur XLSX valide.';
$string['historicalimporttoolarge'] = 'Le classeur est trop volumineux pour être lu : sa partie {$a->part} occupe {$a->size} une fois décompressée, au-delà de la limite de {$a->limit}.';
$string['historicalimportnosheets'] = 'Les feuilles historiques attendues sont absentes du classeur.';
$string['historicalimportmissingemail'] = 'Feuille « {$a} » : aucune colonne « Email » trouvée sur la ligne 2.';
$string['historicalimportrownoemail'] = '{$a->sheet}, ligne {$a->line} ({$a->student}) : email manquant, ligne ignorée.';
$string['historicalimportnotheme'] = '{$a->sheet}, ligne {$a->line} : intitulé de thématique absent.';
$string['historicalimportdateswarning'] = '{$a->sheet}, ligne {$a->line} : dates non reconnues dans « {$a->value} ».';
$string['historicalimportunknownemail'] = '{$a->source} : aucun étudiant inscrit avec l’adresse « {$a->email} ».';
$string['historicalimportunknownteacher'] = '{$a->source} : enseignant référent « {$a->teacher} » non reconnu ; '
    . 'le stage sera importé sans référent.';
$string['historicalimportduplicate'] = '{$a} : stage déjà présent ou répété dans le classeur, ignoré.';
$string['historicalimportselecteptheme'] = 'Choisissez la thématique Moodle dans laquelle importer les stages EP.';
$string['historicalimportexpired'] = 'La prévisualisation a expiré. Téléversez et analysez de nouveau le classeur.';
$string['historicalimportmapthemes'] = 'Associer les thématiques non reconnues';
$string['historicalimportmapthemes_help'] = 'Choisissez une thématique Moodle pour chaque intitulé de colonne Excel. '
    . 'Le choix sera appliqué à tous les stages provenant de cette colonne.';
$string['historicalimportexceltheme'] = 'Intitulé de la colonne Excel';
$string['historicalimportmoodletheme'] = 'Thématique Moodle correspondante';
$string['historicalimportapplymapping'] = 'Appliquer les correspondances';
$string['historicalimportmapallthemes'] = 'Une correspondance doit être choisie pour chaque thématique non reconnue.';
$string['importteacherscsv'] = 'Importer un fichier CSV';
$string['importteacherscsv_help'] = "Importez un fichier CSV (enregistré depuis Excel via « Enregistrer sous > CSV »), avec "
    . 'les colonnes suivantes, séparées par des points-virgules ou des virgules, avec une ligne d\'en-tête facultative : '
    . '<code>studentemail;teacher1email;teacher2email</code>. Le champ <em>studentemail</em> doit correspondre à un '
    . "étudiant inscrit au cours, <em>teacher1email</em> à un enseignant référent potentiel inscrit au cours ; "
    . '<em>teacher2email</em> est facultatif (second référent). Chaque ligne remplace l\'attribution existante de '
    . "l'étudiant ; une ligne dont un référent n'est pas reconnu est ignorée et l'attribution existante conservée.";
$string['importteachersresult'] = '{$a} étudiant(s) mis à jour avec succès.';
$string['importerrorunknownteacher'] = 'Ligne {$a->line} : aucun enseignant référent potentiel avec l\'adresse "{$a->email}".';
$string['erroractivitybusy'] = 'Un autre enregistrement de stages ou d\'enseignants est en cours dans cette activité. Réessayez dans quelques secondes.';
$string['errorduplicateentryown'] = 'Vous avez déjà un stage enregistré sur cette thématique avec ces mêmes dates.';
$string['errorduplicateentry'] = 'Cet étudiant a déjà un stage enregistré sur cette thématique avec ces mêmes dates.';
$string['overlapquestion'] = 'Ce stage recoupe : {$a}. S\'agit-il d\'un autre stage ?';
$string['overlapconfirm'] = 'Oui, il s\'agit d\'un autre stage : l\'enregistrer';
$string['overlapconfirmrequired'] = 'Cochez la case pour confirmer qu\'il s\'agit d\'un autre stage, ou corrigez ses dates.';
$string['overlapchanged'] = 'Un autre stage recoupant celui-ci a été enregistré entre-temps : vérifiez la question et confirmez à nouveau.';
$string['registerstage'] = 'Enregistrer un stage';
$string['editstage'] = 'Modifier un stage';
$string['registerstageandconvention'] = 'Faire une demande de convention (hors StageVet)';
$string['registerstageandconvention_help'] = "Pour un stage non pris en charge par StageVet, enregistrez-le "
    . "vous-même et demandez sa convention en une seule fois. La DEVE traitera ensuite votre demande de "
    . "convention (édition puis signature) ; l'auto-évaluation ne sera possible qu'une fois la convention signée.";
$string['stageandconventionregistered'] = 'Le stage a été enregistré et la demande de convention envoyée à la DEVE.';
$string['bulkregisterstages'] = 'Enregistrer des stages en masse';
$string['bulkregisterselected'] = 'Enregistrer pour les étudiants cochés';
$string['bulkregistersignvethelp'] = "Les stages enregistrés en masse sont considérés comme déjà signés sur "
    . 'StageVet : leur statut de convention passe automatiquement à "Signée (StageVet)", sans passer par le '
    . "circuit de gestion de convention de ce plugin (pas de gabarit ni de PDF à générer ou téléverser). "
    . "L'auto-évaluation de l'étudiant est immédiatement ouverte.";
$string['selectstudents'] = 'Sélectionner les étudiants concernés';
$string['selfeval'] = "Auto-évaluer mon stage";
$string['registeredbydeve'] = "Les stages et conventions avec les vétérinaires français sont générés par StageVet. "
    . "Pour demander une convention pour un autre type de stage, faites la demande ci-dessous. Une fois le stage "
    . "terminé, faites votre auto-évaluation et demandez l'évaluation par l'enseignant. Les demandes de "
    . 'convention doivent être faites au minimum 2 semaines avant le stage, ou 4 semaines pour un stage à '
    . "l'étranger.";
$string['allmystages'] = 'Tous mes stages';
$string['mandatorythemes'] = 'Thématiques obligatoires';
$string['actions'] = 'Actions';

// Fields.
$string['theme'] = 'Thématique';
$string['structure'] = "Structure d'accueil";
$string['datestart'] = 'Date de début';
$string['dateend'] = 'Date de fin';
$string['declaredduration'] = 'Durée déclarée (jours)';
$string['retainedduration'] = 'Durée retenue (jours)';
$string['requiredduration'] = 'Durée requise (jours)';
$string['requiredduration_help'] = "Durée totale requise pour valider cette thématique, quelle que soit l'année d'étude (0 = non utilisé). Alternative à la définition d'une durée par année (page « Durées par année ») : ne renseignez que l'une des deux méthodes, pas les deux. Pour une thématique bornée à une plage d'années (ex : A2 à A4), cette durée est vérifiée à la dernière année de la plage, sur l'ensemble des saisies cumulées de la thématique.";
$string['studyyear'] = "Année d'étude";
$string['studyyear_unspecified'] = 'Non spécifiée (toutes années)';
$string['studyyear_n'] = '{$a}e année';
$string['minstudyyear'] = "Année d'étude minimum";
$string['maxstudyyear'] = "Année d'étude maximum";
$string['studyyearrange_error'] = "L'année minimum doit être inférieure ou égale à l'année maximum.";
$string['currentstudyyear'] = 'Année d\'étude courante des étudiants';
$string['currentstudyyear_help'] = "Année d'étude (N) des étudiants inscrits à ce cours. Sert de référence pour les stages qu'ils peuvent déclarer en convention : année N (normale), N-1 (dette) ou N+1 (anticipation). Laisser sur « Non spécifiée » pour ne pas restreindre le choix.";
$string['abroad'] = "Stage à l'étranger";
$string['requiredabroaddays'] = "Jours de mobilité internationale requis";
$string['requiredabroaddays_help'] = "Nombre de jours de stage à l'étranger que chaque étudiant doit cumuler au total sur l'ensemble de ses stages (0 = aucune obligation). Seuls les stages marqués « Stage à l'étranger » et les stages obligatoires (hors stages complémentaires) comptent dans ce bilan.";
$string['abroadtotal'] = 'Mobilité internationale';
$string['abroadbeforeyear'] = "Année avant laquelle la mobilité est requise";
$string['abroaddaysrequired'] = 'Jours à l\'étranger requis';
$string['abroadrule'] = 'Règle de mobilité internationale (affichée aux étudiants)';
$string['abroadrule_help'] = "Texte libre précisant les conditions de mobilité internationale pour cette thématique (ex : pays éligibles, durée minimale continue, organismes partenaires...). Affiché aux étudiants lors de l'enregistrement d'un stage sur cette thématique et dans leur bilan.";
$string['studymobility'] = "Mobilité d'études";
$string['studymobilityvalidated'] = "L'étudiant a effectué une mobilité d'études (validée par la DEVE)";
$string['studymobilitylocation'] = "Lieu de la mobilité d'études";
$string['studymobilitysummary'] = "Mobilité d'études validée : {\$a}";
$string['studymobilitysaved'] = "La mobilité d'études a été validée.";
$string['studymobilityremoved'] = "La validation de la mobilité d'études a été retirée.";
$string['errorstudymobilitylocationrequired'] = "Indiquez le lieu de la mobilité d'études pour la valider.";
$string['studymobilityimport'] = "Import Excel des mobilités d'études";
$string['studymobilityimport_desc'] = "Valider en une fois les mobilités d'études de plusieurs étudiants depuis un classeur Excel (adresse, lieu).";
$string['studymobilityimport_help'] = "Classeur Excel (.xlsx), lu sur sa première feuille. La première ligne porte les intitulés, reconnus quel que soit leur ordre :<ul><li><strong>Email</strong> (obligatoire) : adresse de l'étudiant, inscrit au cours ;</li><li><strong>Lieu</strong> : lieu de la mobilité d'études, obligatoire pour la valider ;</li><li><strong>Mobilité d'études</strong> (facultative) : « oui » valide la mobilité, « non » retire la validation. Sans cette colonne, toute ligne portant un lieu valide la mobilité.</li></ul>Une ligne sans lieu ni valeur dans « Mobilité d'études » est ignorée ; une ligne avec un lieu mais sans valeur dans « Mobilité d'études » vaut « oui ». Le modèle liste les étudiants inscrits et les mobilités déjà validées.";
$string['studymobilityimporttemplate'] = 'Télécharger le modèle';
$string['studymobilityimporttemplatefile'] = "mobilites_etudes";
$string['studymobilityimportlocationheader'] = 'Lieu';
$string['studymobilityimportresult'] = "Mobilités d'études validées : {\$a->validated} ; validations retirées : {\$a->removed} ; lignes ignorées (vides) : {\$a->skipped}.";
$string['studymobilityimportnoemail'] = "La première ligne du classeur doit contenir une colonne « Email ».";
$string['studymobilityimportunknown'] = "Ligne {\$a->line} : aucun étudiant inscrit n'a l'adresse « {\$a->email} ».";
$string['studymobilityimportduplicate'] = "Ligne {\$a->line} : plusieurs étudiants inscrits ont l'adresse « {\$a->email} ».";
$string['studymobilityimportnolocation'] = "Ligne {\$a->line} ({\$a->email}) : lieu manquant, mobilité d'études non validée.";
$string['studymobilityimportbadvalue'] = "Ligne {\$a->line} ({\$a->email}) : valeur « {\$a->value} » non reconnue dans la colonne « Mobilité d'études » (oui ou non attendu).";
$string['country'] = 'Pays';
$string['workdays'] = 'Jours de stage effectifs';
$string['restdayrule'] = 'Rappel : au moins un jour de repos est requis chaque semaine.';
$string['restdaywarning'] = "Attention : au moins une semaine sélectionnée ne comporte aucun jour de repos.";
$string['periods'] = 'Plages de stage';
$string['stagesummary'] = 'Le stage';
$string['conventionfollowup'] = "Suivi de la convention";
$string['stagestoevaluate'] = 'Stages à évaluer';
$string['adminsectionrequirements'] = "Ce que les étudiants doivent faire";
$string['adminsectionconventions'] = 'Conventions de stage';
$string['adminsectionnotifications'] = 'Notifications';
$string['notifications_desc'] = "Activer l'évaluation par le maître de stage et personnaliser le "
    . "texte des e-mails envoyés par l'activité.";
$string['adminsectionteachers'] = 'Encadrement des étudiants';
$string['adminsectionsetup'] = "Mise en route de l'activité";
$string['adminsectionpage'] = 'Page';
$string['adminsectionpurpose'] = 'À quoi elle sert';
$string['managethemes_desc'] = "Les thématiques de stage proposées aux étudiants : leur nom, leur caractère obligatoire ou non, les années d'étude concernées et la durée requise pour chacune.";
$string['manageyearrequirements_desc'] = "La durée totale de stage exigée pour chaque année d'étude, toutes thématiques confondues, ainsi que l'obligation de mobilité internationale.";
$string['conventiontemplates_desc'] = "Les gabarits PDF proposés aux étudiants au moment de leur demande de convention, les logos et les informations de l'établissement qui figurent en première page.";
$string['manageteachers_desc'] = "L'attribution des enseignants référents aux étudiants : chaque étudiant doit en avoir un pour pouvoir demander sa convention.";
$string['importfromcourse_desc'] = "Récupérer thématiques, gabarits, logos et informations d'établissement depuis une autre instance de l'activité, pour ne pas tout ressaisir à chaque nouveau cours.";
$string['transferstudent'] = 'Transférer un étudiant';
$string['transferstudent_desc'] = "Déplacer un étudiant et tous ses stages vers une autre instance de l'activité (redoublement, changement de promotion, réorientation), pour que son bilan le suive au lieu de rester dans le cours qu'il quitte.";
$string['transferstudent_help'] = "Déplace un étudiant et tous ses stages vers une autre instance de l'activité, généralement dans un autre cours. Les stages sont déplacés et non copiés : ils disparaissent de ce cours-ci. Un récapitulatif de ce qui sera transféré vous sera présenté avant toute modification.";
$string['transfertarget'] = 'Activité de destination';
$string['transfertarget_help'] = "Seules les instances de l'activité sur lesquelles vous avez vous-même le droit d'enregistrer des stages sont proposées. L'étudiant doit déjà être inscrit au cours correspondant.";
$string['transfersource'] = 'Activité de départ';
$string['transferpreview'] = 'Préparer le transfert';
$string['transfersummary'] = 'Transfert à effectuer';
$string['transferentries'] = 'Stages qui seront transférés';
$string['transferentrycount'] = 'Nombre de stages';
$string['transferreportcount'] = 'Documents de rapport de stage transférés';
$string['transferconfirm'] = 'Confirmer le transfert';
$string['transferirreversible'] = "Le transfert n'est pas réversible : pour ramener l'étudiant dans ce cours, il faudra refaire un transfert en sens inverse depuis l'activité de destination.";
$string['transferformerstudent'] = '{$a} (plus inscrit au cours)';
$string['transferdone'] = '{$a->count} stage(s) de {$a->student} transféré(s) vers « {$a->target} ».';
$string['transfernotargets'] = "Aucune autre instance de l'activité sur laquelle vous pouvez enregistrer des stages n'a été trouvée.";
$string['transfernoentries'] = "Cet étudiant n'a aucun stage dans cette activité : il n'y a rien à transférer.";
$string['transfernotenrolled'] = "L'étudiant n'est pas inscrit au cours « {\$a} ». Inscrivez-le d'abord : sans inscription, ses stages n'apparaîtraient dans aucun tableau de bord de la destination.";
$string['transferunmatchedthemes'] = "Ces thématiques n'existent pas dans l'activité de destination : {\$a}. Créez-les-y d'abord (avec exactement le même nom), ou utilisez « Importer depuis un autre cours » : sans elles, les stages concernés perdraient leur rattachement et fausseraient le bilan de l'étudiant.";
$string['transferunmatchedtemplates'] = "Ces gabarits de convention n'existent pas dans l'activité de destination : {\$a}. Les stages concernés seront transférés sans gabarit : leur convention déjà signée reste disponible, mais sa regénération en PDF nécessitera d'en rechoisir un.";
$string['transferdroppedanswers'] = "{\$a} réponse(s) d'évaluation seront supprimées : les questions correspondantes n'existent pas dans les thématiques de destination, ou sont d'un type qui n'accepte pas ces réponses.";
$string['transferreferentteachers'] = "L'attribution des enseignants référents ({\$a}) n'est pas transférée : elle est propre au cours. Pensez à attribuer un enseignant référent à l'étudiant dans le cours de destination.";
$string['rejectstageheading'] = 'Refuser la saisie';
$string['rejectstageheading_help'] = "Renvoie la saisie à l'étudiant pour correction. Le motif ci-dessous lui est transmis : il est obligatoire.";
$string['dates'] = 'Dates';
$string['periodstart'] = 'Début';
$string['periodend'] = 'Fin';
$string['addperiod'] = 'Ajouter une plage';
$string['periods_help'] = "Un stage peut comporter plusieurs plages de dates non contiguës (ex : deux séjours séparés). L'étudiant choisira ses jours de stage effectifs parmi ces plages lors de son auto-évaluation.";
$string['periodsrequired'] = "Renseignez au moins une plage de dates : les dates du stage en sont déduites.";
$string['periodtoolong'] = 'Une plage ne peut pas dépasser {$a} jours : vérifiez l\'année de ses dates.';
$string['periodendbeforestart'] = "La date de fin d'une plage ne peut pas précéder sa date de début.";
$string['periodstartinpast'] = "Une convention ne peut pas être demandée pour un stage déjà commencé : la date "
    . "de début doit être aujourd'hui ou plus tard. Si le stage a déjà commencé, adressez-vous à la DEVE.";
$string['selfevalnotstartedyet'] = "Votre stage n'a pas encore commencé : l'auto-évaluation sera accessible à "
    . 'partir de sa date de début.';
$string['selfevalfrom'] = 'Auto-évaluation à partir du {$a}';
$string['periodsoverlap'] = 'Deux plages de dates se recoupent ({$a->first} et {$a->second}). Les mêmes journées seraient comptées deux fois : corrigez-les pour qu\'elles ne se chevauchent pas.';
$string['conventionsignaturedate'] = 'Date : ............................';
$string['noperiodsdefined'] = "Aucune plage de dates n'a été définie pour ce stage.";
$string['workdayssaved'] = 'Les jours de stage effectifs ont été enregistrés.';
$string['totalrequiredduration'] = 'Durée totale requise (jours)';
$string['durationperyear'] = 'Par année';
$string['manageyearrequirements'] = 'Durées totales requises par année';
$string['yearrequirementssaved'] = 'Durées totales enregistrées.';
$string['yearrequirements_help'] = "Durée totale de stage obligatoire requise pour chaque année d'étude, toutes thématiques confondues. Les stages complémentaires ne comptent pas dans ce bilan.";
$string['yeartotals'] = "Bilan par année d'étude";
$string['validatedyears'] = 'Validées : {$a}';
$string['status'] = 'Statut';
$string['mandatory'] = 'Obligatoire';
$string['sortorder'] = 'Ordre';
$string['studentselfeval'] = "Auto-évaluation de l'étudiant";
$string['teachereval'] = "Évaluation de l'enseignant";
$string['devecomment'] = 'Commentaire DEVE';
$string['student'] = 'Étudiant';
$string['referentteachers'] = 'Enseignants référents';
$string['currentreferentteachers'] = 'Enseignant(s) référent(s) actuel(s)';
$string['noreferentteacher'] = 'Aucun';

// Statuses.
$string['status_enregistre'] = 'Enregistré';
$string['status_evaletudiant'] = 'Évalué par l\'étudiant';
$string['status_evalenseignant'] = "Évalué par l'enseignant";
$string['status_validedeve'] = 'Validé DEVE';
$string['status_nonvalide'] = 'Non validé';
$string['status_annule'] = 'Annulé';
$string['themedone'] = 'Complété';
$string['themetodo'] = 'À compléter';

// Actions / buttons.
$string['addtheme'] = 'Ajouter une thématique';
$string['evalquestions'] = "Questions d'évaluation";
$string['evaltype'] = "Formulaire concerné";
$string['evaltype_student'] = "Auto-évaluation de l'étudiant";
$string['evaltype_teacher'] = "Évaluation de l'enseignant";
$string['qtype'] = 'Type de question';
$string['qtype_checkbox'] = 'Cases à cocher (plusieurs réponses)';
$string['qtype_choice'] = 'Choix multiples (une seule réponse)';
$string['qtype_date'] = 'Date';
$string['qtype_help'] = 'Forme de la réponse attendue :

* **Choix multiples (une seule réponse)** : une option parmi celles saisies ci-dessous, une par ligne ;
* **Cases à cocher (plusieurs réponses)** : une ou plusieurs options parmi celles saisies ci-dessous ;
* **Oui / Non** : l\'une des deux réponses ;
* **Note (de 1 à 5)** : une note, affichée en étoiles ;
* **Nombre** : une valeur numérique (la virgule décimale est acceptée) ;
* **Date** : une date du calendrier ;
* **Texte court (une ligne)** : au plus 255 caractères ;
* **Commentaire libre** : un texte sur plusieurs lignes.

Dans l\'export Excel (feuille des réponses), la note sur 5, le nombre et le oui/non (1 ou 0) sont aussi écrits dans des colonnes numériques.';
$string['qtype_number'] = 'Nombre';
$string['qtype_rating'] = 'Note (de 1 à 5)';
$string['qtype_rating_scale'] = '1 = très insuffisant, 5 = excellent';
$string['qtype_shorttext'] = 'Texte court (une ligne)';
$string['qtype_text'] = 'Commentaire libre';
$string['qtype_yesno'] = 'Oui / Non';
$string['questionlabel'] = 'Intitulé de la question';
$string['questionlabelen'] = 'Intitulé de la question (anglais, maître de stage)';
$string['choiceoptions'] = 'Options du QCM (une par ligne)';
$string['choiceoptionsen'] = 'Options du QCM en anglais (une par ligne, maître de stage)';
$string['choiceoptionsrequired'] = 'Veuillez saisir au moins une option, une par ligne.';
$string['questionrequired'] = 'Réponse obligatoire';
$string['noanswer'] = 'Non renseigné';
$string['savebulkchanges'] = 'Enregistrer les modifications';
$string['evaluate'] = 'Évaluer';
$string['viewevaluation'] = "Voir l'évaluation";
$string['validate'] = 'Valider';
$string['selectall'] = 'Tout sélectionner';
$string['bulkvalidateselected'] = 'Valider la sélection';
$string['pilotage'] = 'Tableau de pilotage';
$string['viewdetails'] = 'Voir le détail';
$string['pendingstages'] = 'Stages en attente';
$string['totalretainedshort'] = 'Durée totale retenue';
$string['searchstudent'] = "Rechercher un étudiant...";
$string['allthemes'] = 'Toutes les thématiques';
$string['allstatuses'] = 'Toutes les étapes';
$string['resetfilters'] = 'Réinitialiser';
$string['registeredon'] = "Date d'enregistrement";
$string['markinvalid'] = 'Marquer non validé';
$string['rejectcomment'] = 'Motif de non-validation';
$string['entrynoteditable'] = "Cette saisie a déjà été évaluée et n'est plus modifiable. "
    . "Seule la DEVE peut la réinitialiser pour permettre une nouvelle saisie.";
$string['resetstageentries'] = 'Supprimer tous les stages (évaluations, conventions, rapports déposés)';
$string['resetstageteachers'] = 'Supprimer les attributions d\'enseignants référents';
$string['resetentry'] = 'Réinitialiser (autoriser une nouvelle saisie)';
$string['entryreset'] = 'La saisie a été réinitialisée : une nouvelle auto-évaluation est possible.';
$string['confirmresetentry'] = "Réinitialiser cette saisie ? L'étudiant et l'enseignant référent pourront à nouveau la modifier.";
$string['cancelentry'] = 'Annuler ce stage';
$string['confirmcancelentry'] = "Annuler ce stage ? La saisie sera conservée telle quelle, mais son statut passera "
    . 'à "Annulé" de façon définitive. Merci de préciser le motif ci-dessous.';
$string['cancelcomment'] = "Motif de l'annulation";
$string['cancelledby'] = 'Annulé par';
$string['canceltime'] = "Date d'annulation";
$string['stagecancelled'] = 'Le stage a été annulé.';
$string['evaluatedby'] = 'Évalué par';
$string['onlyunassigned'] = 'Étudiants sans référent uniquement';
$string['selfevalnotifsubject'] = 'Auto-évaluation de stage à évaluer - {$a}';
$string['selfevalnotifbody'] = "{\$a->student} vient de s'auto-évaluer pour son stage \"{\$a->stage}\". "
    . "Vous pouvez consulter et évaluer cette saisie ici : {\$a->url}";
$string['generateconvention'] = 'Générer la convention';
$string['viewconvention'] = 'Consulter la convention';
$string['downloadstarting'] = 'Le téléchargement démarre. Vous allez être ramené à la page précédente.';
$string['downloadrestart'] = 'Relancer le téléchargement';
$string['backtolist'] = 'Revenir à la liste';
$string['includesignatureblock'] = "Ajouter un cadre de signatures (stagiaire, maître de stage, "
    . "responsable de l'organisme d'accueil, enseignant.e référent.e, établissement) en bas de la "
    . 'première page, pour une convention imprimée destinée à être signée à la main.';
$string['conventionsignatures'] = 'Signatures';
$string['conventionsignaturestudent'] = 'Le/la stagiaire';
$string['conventionsignaturetutor'] = 'Le maître de stage';
$string['conventionsignaturehostrepresentative'] = "Le/la responsable de l'organisme d'accueil";
$string['conventionsignaturereferentteacher'] = "L'enseignant.e référent.e";
$string['conventionsignatureestablishment'] = "L'établissement d'enseignement";
$string['conventionsignaturename'] = 'Nom : {$a}';
$string['conventionsignaturedelegation'] = 'Par délégation du chef d\'établissement';
$string['conventionsignaturedelegationname'] = 'Par délégation du chef d\'établissement : {$a}';
$string['conventionestablishmentsignatory'] = 'Personne ayant délégation de signature';
$string['conventionestablishmentsignatory_help'] = "Nom de la personne ayant délégation de signature du chef "
    . "d'établissement (à défaut d'une signature par le chef d'établissement lui-même). Préaffiché dans le "
    . "cadre de signatures de la convention imprimée, quand cette option est cochée lors de la génération "
    . 'de la convention.';
$string['conventiontitle'] = 'Convention de stage';
$string['conventionestablishment'] = "Établissement d'enseignement";
$string['conventionestablishmentname'] = 'Nom';
$string['conventionestablishmentaddress'] = 'Adresse';
$string['conventionestablishmentrepresentative'] = 'Représenté par';
$string['conventionestablishmentrepresentativetitle'] = 'Qualité du représentant / de la représentante';
$string['conventionestablishmentphone'] = 'Téléphone';
$string['conventionestablishmentemail'] = 'Courriel';
$string['conventionestablishment_help'] = "Ces informations sont affichées sur la page 1 de toutes les "
    . 'conventions de ce stage. Laissez un champ vide si non applicable ; le nom est "VetAgro Sup" par défaut '
    . 'tant que rien n\'est renseigné ici.';
$string['conventionhoststructure'] = "Structure d'accueil";
$string['conventionhoststructurename'] = 'Structure';
$string['conventionstudent'] = 'Le/la stagiaire';
$string['conventionthemeduration'] = 'Thématique et durée';
$string['conventionsupervision'] = 'Encadrement';
$string['conventiontutor'] = "Tuteur en structure d'accueil";
$string['conventiontemplatemissing'] = "Le fichier PDF du gabarit de convention sélectionné est "
    . 'introuvable. Téléversez-le à nouveau depuis la page des gabarits de convention avant de '
    . 'générer cette convention.';
$string['conventiontemplateunreadable'] = 'Ce PDF ne peut pas être lu pour assembler la convention (table de références compressée, PDF 1.5 ou plus récent, ou fichier chiffré). Réenregistrez-le en PDF 1.4, ou imprimez-le en PDF, puis déposez-le de nouveau.';
$string['conventionlogoinvalid'] = 'Le logo doit être une image PNG.';
$string['conventionfpdimissing'] = "La librairie FPDI nécessaire à la génération des conventions "
    . '(mod/stage/thirdparty/vendor) est introuvable sur ce site. Contactez un administrateur.';

// Conventions : demande, gabarits, logos, workflow DEVE.
$string['conventions'] = 'Conventions de stage';
$string['requestconvention'] = 'Demander la convention';
$string['requestconventionfor'] = 'Demande de convention pour {$a}.';
$string['requestconvention_help'] = "Choisissez le modèle de convention correspondant à votre stage. "
    . "La demande suivra ensuite le circuit de validation, d'édition et de signature ; l'auto-évaluation ne sera "
    . 'possible qu\'une fois la convention signée.';
$string['conventionrequestclosed'] = 'Ce stage est déjà évalué, validé ou annulé : il ne peut plus faire l\'objet d\'une demande de convention.';
$string['conventionalreadyrequested'] = 'La convention de ce stage a déjà été demandée.';
$string['conventionrequested'] = 'La demande de convention a été enregistrée.';
$string['conventionrequestexempt'] = 'Ce stage est dispensé de convention : aucune demande ne peut être créée.';
$string['conventionnotedited'] = "La convention de ce stage n'est pas (ou plus) au statut « éditée » : elle n'est "
    . 'donc pas accessible depuis ce lien.';
$string['conventionnotgeneratable'] = 'La convention de ce stage ne peut pas être générée dans son état actuel : elle doit avoir été éditée dans le circuit des conventions et ne pas être déjà signée.';
$string['conventionnotemplatechosen'] = "Aucun modèle de convention n'a été choisi pour ce stage.";
$string['conventionpaperrequest'] = 'Convention papier (cadre de signatures)';
$string['conventionpaperrequest_help'] = "Cochez si un exemplaire imprimé de la convention, avec un cadre de "
    . "signatures à remplir à la main, est nécessaire (par exemple si l'organisme d'accueil ne peut pas signer "
    . 'électroniquement). Sinon, la convention signée électroniquement suffit.';
$string['conventionpaperrequestedbystudentonly'] = "Convention papier demandée par l'étudiant.";
$string['conventionpaperrequestedbyteacheronly'] = "Convention papier demandée par l'enseignant référent.";
$string['conventionpaperrequestedbyboth'] = "Convention papier demandée par l'étudiant et par l'enseignant référent.";
$string['conventionnotsignedyet'] = "La convention de stage doit être signée par la DEVE avant de pouvoir vous "
    . 'auto-évaluer. Consultez le statut de votre convention sur votre tableau de bord.';
$string['conventionstatus'] = 'Statut de la convention';
$string['conventionstatus_none'] = 'Non demandée';
$string['conventionstatus_requested'] = 'Demandée';
$string['conventionstatus_edited'] = 'Éditée';
$string['conventionstatus_signed'] = 'Signée';
$string['conventionstatus_signvet'] = 'Signée (StageVet)';
$string['conventionstatus_rejected'] = 'Refusée';
$string['conventionmarksigned'] = 'Marquer signée';
$string['conventionmarkedsigned'] = "La convention a été marquée comme signée : l'étudiant et l'enseignant "
    . 'référent peuvent maintenant procéder aux évaluations. Si un PDF signé a été fourni, il est '
    . "téléchargeable par l'étudiant depuis son tableau de bord.";
$string['conventionsignedfile'] = 'Convention signée (PDF)';
$string['conventionsignedfile_help'] = "Facultatif : téléversez le PDF de la convention effectivement signée "
    . "(scan du document papier). S'il est fourni, l'étudiant pourra le télécharger depuis son tableau de bord. "
    . "Dans tous les cas, valider ce formulaire fait passer le stage aux évaluations.";
$string['conventionsignedfilemissing'] = "Le PDF de la convention signée n'a pas été trouvé.";
$string['downloadsignedconvention'] = 'Télécharger la convention signée';
$string['noconventionrequests'] = 'Aucune demande de convention pour le moment.';
$string['conventionreview'] = 'Générer la convention';
$string['conventionreviewfor'] = "Demande de convention de {\$a} : vérifiez et complétez si besoin les "
    . 'informations ci-dessous avant de valider, ou refusez la demande avec un commentaire pour que '
    . "l'étudiant puisse la corriger.";
$string['conventionteachervalidatefor'] = "Demande de convention de {\$a} : vérifiez et corrigez si besoin les "
    . "informations ci-dessous, puis validez pour la transmettre à la DEVE, ou refusez-la avec un commentaire "
    . "pour que l'étudiant puisse la corriger.";
$string['conventionnotrequested'] = "Cette convention n'est pas (ou plus) en attente de revue.";
$string['validateconvention'] = 'Valider';
$string['rejectconvention'] = 'Refuser';
$string['conventionrejectcomment'] = 'Commentaire (envoyé à l\'étudiant en cas de refus)';
$string['conventionrejected'] = "La demande de convention a été refusée. L'étudiant en a été informé par courriel.";
$string['conventionrejectedwithcomment'] = 'Refusée : {$a}';
$string['conventionrejectedby'] = 'Refusée par';
$string['conventionvalidatedby'] = "Validée par l'enseignant.e référent.e";
$string['conventioneditedby'] = 'Éditée par';
$string['conventionsignedby'] = 'Signée par';
// Libellés de colonnes propres à l'export Excel (export.php) : les dates des étapes déjà
// nommées ci-dessus, et les informations qui n'apparaissent nulle part ailleurs sous forme de
// colonne.
$string['conventionteachervalidatedby'] = "Validée par l'enseignant.e référent.e";
$string['conventionrequesttime'] = 'Date de demande de convention';
$string['conventionteachervalidatetime'] = 'Date de validation enseignant.e';
$string['conventionedittime'] = "Date d'édition de la convention";
$string['conventionsigntime'] = 'Date de signature de la convention';
$string['conventionrejecttime'] = 'Date de refus de la convention';
$string['workdayscount'] = 'Nombre de jours effectifs sélectionnés';
$string['teachervalidationtime'] = "Date d'évaluation enseignant.e";
$string['tutorevaltime'] = "Date d'évaluation du maître de stage";
$string['tutorevalbypassedcolumn'] = 'Évaluation du maître de stage ignorée';
$string['reportfilescount'] = 'Nombre de documents déposés';
$string['devevalidatedby'] = 'Validé par la DEVE';
$string['devevalidationtime'] = 'Date de validation DEVE';
$string['timecreated'] = "Date d'enregistrement";
$string['exportanswers'] = 'Réponses aux questionnaires';
$string['exportentryid'] = 'N° de stage';
$string['answer'] = 'Réponse';
$string['conventionrejectedexplain'] = 'Votre demande de convention a été refusée par la DEVE, pour le motif suivant : '
    . '"{$a}". Merci de corriger votre demande ci-dessous et de la soumettre à nouveau.';
$string['conventionrejectednotifsubject'] = 'Convention de stage refusée : {$a}';
$string['conventionrejectednotifbody'] = "Votre demande de convention pour le stage \"{\$a->stage}\" a été refusée "
    . "par la DEVE, pour le motif suivant :\n\n{\$a->comment}\n\n"
    . "Merci de corriger votre demande et de la soumettre à nouveau :\n{\$a->url}";
$string['noreferentteacheryet'] = "Aucun enseignant référent ne vous a encore été attribué pour ce stage. "
    . 'Contactez la DEVE.';
$string['conventionvalidatedpdferror'] = 'La demande a été validée, mais la génération du PDF a échoué : {$a} '
    . 'Vous pourrez retélécharger la convention depuis cette liste une fois le problème résolu.';
$string['conventionstatus_teacherpending'] = 'En attente de validation enseignante';
$string['conventionstatus_exempt'] = 'Sans convention';
$string['exemptfromconvention'] = 'Dispenser de convention';
$string['exemptfromconvention_help'] = "Si coché, ce stage ne nécessite aucune convention : son statut de convention passe directement à « Sans convention » et l'auto-évaluation de l'étudiant est immédiatement ouverte, sans attendre de demande ni de signature.";
$string['conventionrequireteachervalidation'] = "Exiger la validation de l'enseignant.e référent.e avant transmission à la DEVE";
$string['conventionrequireteachervalidation_help'] = "Si activé, une demande de convention soumise par un étudiant "
    . "doit d'abord être validée par l'un de ses enseignants référents avant d'apparaître dans la liste des "
    . "demandes à traiter par la DEVE. L'enseignant peut aussi refuser la demande avec un commentaire, renvoyé "
    . "à l'étudiant pour correction, exactement comme un refus par la DEVE.";
$string['conventionteachervalidation'] = 'Demandes de convention à valider';
$string['conventionteachervalidate'] = 'Valider la demande';
$string['conventionteachervalidated'] = "La demande de convention a été validée et transmise à la DEVE.";
$string['conventionteacherpendingnotifsubject'] = 'Convention de stage à valider : {$a}';
$string['conventionteacherpendingnotifbody'] = 'Un.e étudiant.e que vous encadrez, ou en stage sur une thématique dont vous êtes responsable, a soumis une demande de '
    . "convention pour le stage \"{\$a->stage}\", qui attend votre validation avant transmission à la DEVE :\n"
    . "{\$a->url}";
$string['noconventionteachervalidations'] = "Aucune demande de convention en attente de votre validation.";
$string['generalsettings'] = 'Paramètres généraux';
$string['conventiontemplates'] = 'Gabarits de convention';
$string['addconventiontemplate'] = 'Ajouter un gabarit';
$string['conventionrequestdate'] = 'Date de la demande';
$string['conventiontemplatename'] = 'Nom du gabarit';
$string['conventiontemplatefile'] = 'Fichier PDF (articles, pages 2 à 4)';
$string['conventiontemplatefilerequired'] = 'Veuillez sélectionner un fichier PDF.';
$string['conventiontemplatesaved'] = 'Le gabarit a été enregistré.';
$string['conventiontemplatedeleted'] = 'Le gabarit a été supprimé.';
$string['conventiontemplateinuse'] = 'Impossible de supprimer : ce gabarit est utilisé par au moins une demande de convention.';
$string['confirmdeleteconventiontemplate'] = 'Supprimer ce gabarit de convention ?';
$string['noconventiontemplatesyet'] = "Aucun gabarit de convention n'a encore été créé par la DEVE.";
$string['conventionlogos'] = 'Logos de la convention';
$string['conventionlogos_help'] = "Ces deux logos (PNG) sont affichés en haut de la page 1 de toutes les "
    . 'conventions de ce stage : à gauche et à droite.';
$string['conventionlogoleft'] = 'Logo en haut à gauche';
$string['conventionlogoright'] = 'Logo en haut à droite';
$string['conventionlang'] = 'Langue de la convention';
$string['conventionlang_fr'] = 'Français (standard)';
$string['conventionlang_en'] = 'Anglais';
$string['conventiontemplatelangmismatch'] = "Le gabarit sélectionné ne correspond pas à la langue choisie.";

// Convention : informations complémentaires demandées à l'étudiant.
$string['conventionyearsituation'] = "Situation";
$string['conventionyearsituation_normal'] = 'Année normale';
$string['conventionyearsituation_redoublant'] = 'Redoublant.e';
$string['conventionyearsituation_detteue'] = "Dette d'UE";
$string['conventionstagetype'] = 'Type de stage';
$string['conventionstagetype_obligatoire'] = 'Stage obligatoire';
$string['conventionstagetype_complementaire'] = 'Stage complémentaire (EP)';
$string['conventionreferentteacher'] = 'Enseignant.e référent.e';
$string['conventionreferentteacherstatus'] = 'Statut';
$string['conventionreferentteacherstatusvalue'] = 'Enseignant';
$string['conventionreferentteacheremail'] = 'Courriel';
$string['conventionbirthdate'] = 'Date de naissance';
$string['conventionstudentaddress'] = 'Adresse';
$string['conventionstudentphone'] = 'Téléphone';
$string['conventionhostaddress'] = "Adresse de l'organisme";
$string['conventionhostrepresentative'] = "Représenté par";
$string['conventionhostrepresentativetitle'] = 'Qualité du représentant / de la représentante';
$string['conventionhostservice'] = 'Service dans lequel le stage sera effectué';
$string['conventionhostphone'] = "Téléphone de l'organisme";
$string['conventionhostemail'] = "Courriel de l'organisme";
$string['conventionhostlocation'] = "Lieu du stage (si différent de l'adresse de l'organisme)";
$string['conventionhostlocation_help'] = "À remplir uniquement si le stage se déroule à une adresse différente de celle de l'organisme d'accueil.";
$string['conventiontutorname'] = 'Nom et prénom du tuteur / de la tutrice de stage';
$string['conventiontutorfunction'] = 'Fonction';
$string['conventiontutorphone'] = 'Téléphone';
$string['conventiontutoremail'] = 'Courriel';
$string['conventionmodalities'] = 'Modalités particulières du stage (art. 3.2)';
$string['conventionnightpresence'] = 'Présence de nuit';
$string['conventionsundaypresence'] = 'Présence le dimanche';
$string['conventionholidaypresence'] = 'Présence les jours fériés';
$string['conventionhomebased'] = 'Stage au domicile';
$string['conventionothermodality'] = 'Autre modalité particulière';
$string['conventiongratification'] = 'Montant de la gratification (par mois, en euros)';
$string['conventionleave'] = "Congés et autorisations d'absence (art. 10.1)";
$string['conventionhasleave'] = "Ce stage comporte des congés ou autorisations d'absence";
$string['conventionleavedays'] = 'Nombre de jours de congés';
$string['conventionleavemodalities'] = "Modalités de congés et d'autorisation d'absence";

// Messages.
$string['stagesaved'] = 'Le stage a été enregistré.';
$string['themesaved'] = 'La thématique a été enregistrée.';
$string['themedeleted'] = 'La thématique a été supprimée.';
$string['themevisibilitytoggled'] = "L'activation de la thématique a été mise à jour.";
$string['themevisible_help'] = "Cliquez sur Oui/Non dans la colonne « Visible » pour activer ou désactiver une "
    . "thématique pour ce cours. Une thématique désactivée n'est plus proposée à l'enregistrement d'un stage "
    . "(par la DEVE ou par l'étudiant), mais reste affichée ici et sur les stages déjà enregistrés dessus.";
$string['themenametaken'] = 'Une autre thématique de cette activité porte déjà ce nom.';
$string['themeinuse'] = 'Impossible de supprimer : des stages utilisent cette thématique.';
$string['bulkthemessaved'] = 'Les thématiques ont été mises à jour.';
$string['teachersassigned'] = 'Les enseignants référents ont été mis à jour.';
$string['evalsaved'] = "L'évaluation a été enregistrée.";
$string['bulkvalidated'] = '{$a} stage(s) ont été validés.';
$string['bulkregisterinvalidtheme'] = 'Choisissez une thématique active de cette activité : aucun stage n\'a été enregistré.';
$string['bulkregisterinvalidvalues'] = 'Année d\'étude, mobilité ou durée invalide : aucun stage n\'a été enregistré.';
$string['bulkregistered'] = '{$a} stage(s) ont été enregistrés.';
$string['bulkduplicatesskipped'] = 'Déjà enregistrés sur cette thématique avec ces mêmes dates, ignorés : {$a}';
$string['bulkoverlapintro'] = 'Les étudiants suivants ont déjà un stage qui recoupe ces dates : ils n\'ont pas été enregistrés. Cochez ceux pour qui il s\'agit d\'un autre stage.';
$string['bulkoverlapconfirm'] = 'Enregistrer les étudiants cochés';
$string['nothemesyet'] = "Aucune thématique n'a encore été créée.";
$string['nomandatorythemes'] = 'Aucune thématique obligatoire pour le moment.';
$string['nostages'] = "Aucun stage n'a été déclaré.";
$string['nostudents'] = "Aucun étudiant inscrit à ce cours.";
$string['noteachers'] = "Aucun enseignant référent potentiel n'est inscrit à ce cours.";
$string['noassignedstudents'] = "Aucun étudiant ne vous est attribué pour l'instant.";
$string['nopendingstages'] = 'Aucun stage en attente de validation.';
$string['confirmdeletetheme'] = 'Supprimer cette thématique ?';
$string['totalretained'] = 'Durée totale retenue : {$a} jours';
$string['complementarystages'] = 'Stages complémentaires (EP)';
$string['summary'] = 'Synthèse';
$string['summaryitem'] = 'Indicateur';
$string['summaryvalue'] = 'Valeur';
$string['summarytotaldays'] = 'Durée totale retenue';
$string['summaryyearsdone'] = 'Années validées';
$string['summarythemesdone'] = 'Thématiques obligatoires validées';
$string['summaryabroaddays'] = "Mobilité internationale";
$string['summarycomplementarydays'] = 'Dont stages complémentaires (EP, hors décompte)';
$string['progressofdays'] = '{$a->retained} / {$a->required} jours';
$string['retaineddaysonly'] = '{$a} jours';
$string['remainingduration'] = 'Reste à faire (jours)';
$string['objective'] = 'Objectif';
$string['yeartotalobjective'] = "Durée totale de l'année";
$string['completebyyear'] = 'À compléter au plus tard en';
$string['numstages'] = '{$a} stage(s) déclaré(s)';

// Headings.
$string['evaluatestage'] = 'Évaluer le stage de {$a}';
$string['validatestage'] = 'Valider le stage de {$a}';

// Évaluation du maître de stage et personnalisation des e-mails.
$string['tutorevaluationenabled'] = 'Activer l\'évaluation par le maître de stage';
$string['tutorevaluationenabled_help'] = "Si activé, le maître de stage (encadrant en entreprise, sans compte "
    . "Moodle) reçoit par courriel un lien à jeton unique lui permettant de répondre au questionnaire "
    . "d'évaluation défini pour la thématique du stage, dès que l'étudiant s'auto-évalue. Sa réponse est "
    . "ensuite affichée à l'enseignant référent et à la DEVE au moment de leur propre évaluation.";
$string['emailkeyselfeval'] = "Notification d'auto-évaluation (à l'enseignant référent)";
$string['emailkeyteacherpending'] = 'Notification de convention à valider (aux enseignants qui valident)';
$string['emailkeystudentrejected'] = "Notification de convention refusée (à l'étudiant)";
$string['emailkeyconventionready'] = "Notification de convention prête à télécharger (à l'étudiant)";
$string['conventionreadynotifsubject'] = 'Votre convention de stage est disponible : {$a}';
$string['conventionreadynotifbody'] = "Bonjour {\$a->student},\n\nVotre convention de stage pour la thématique "
    . "\"{\$a->theme}\" a été éditée par la scolarité : elle est désormais téléchargeable depuis votre espace "
    . "de suivi des stages.\n{\$a->url}\n\nMerci de l'imprimer, de la faire signer par toutes les parties, "
    . 'puis de la retourner à la scolarité.';
$string['conventionreadynotified'] = "L'étudiant a été informé par courriel que sa convention est téléchargeable.";
$string['conventionreadynotifyfailed'] = "Le courriel informant l'étudiant que sa convention est téléchargeable "
    . "n'a pas pu être envoyé.";
$string['emailkeytutorrequest'] = "Invitation à évaluer le stage (au maître de stage)";
$string['tutorevalnotifsubject'] = 'Évaluation du stage de {$a}';
$string['tutorevalnotifbody'] = "Vous encadrez actuellement {\$a->student} dans le cadre de son stage "
    . "\"{\$a->stage}\". Merci de bien vouloir évaluer ce stage en suivant ce lien, qui ne nécessite pas de "
    . "compte :\n{\$a->url}";
$string['emailkeyconventionreminder'] = "Rappel de convention non signée (à l'étudiant)";
$string['conventionremindernotifsubject'] = 'Convention de stage non signée : {$a}';
$string['conventionremindernotifbody'] = "Bonjour {\$a->student},\n\nVotre stage \"{\$a->theme}\" commence le "
    . "{\$a->datestart}, soit dans moins de {\$a->days} jours, et sa convention n'est toujours pas signée. Sans "
    . "convention signée, le stage ne peut pas débuter.\n\n{\$a->situation}\n\n{\$a->url}";
$string['taskconventionreminders'] = 'Relance des conventions de stage non signées';
$string['tutoremailinvalid'] = "Cette adresse du maître de stage n'est pas valide : l'invitation à évaluer le stage ne peut pas partir. Corrigez-la dans les informations de la convention, puis relancez l'invitation.";
$string['tutoremailisstudent'] = 'L\'adresse du maître de stage est celle de l\'étudiant : l\'invitation à évaluer le stage lui serait envoyée. Vérifiez-la avant de valider.';
$string['tutoremailiscourseuser'] = 'L\'adresse du maître de stage est celle de {$a}, inscrit à ce cours : vérifiez que cette personne est bien le maître de stage avant de valider.';
$string['tutorrequestfailed'] = "L'invitation automatique à évaluer le stage n'a pas pu partir le {\$a}. Elle ne sera pas retentée automatiquement : relancez-la à la main.";
$string['tasktutorevaluationrequests'] = 'Envoi des invitations à évaluer le stage aux maîtres de stage';
$string['reportmode'] = 'Rapport de stage';
$string['reportmode_help'] = "Dépôt de documents demandé à l'étudiant lors de son auto-évaluation, sur le "
    . "modèle d'un devoir. Les documents déposés sont consultables par la DEVE, par l'enseignant référent de "
    . "l'étudiant et par les enseignants responsables de la thématique. « Obligatoire » empêche l'étudiant de "
    . "soumettre son auto-évaluation tant qu'il n'a déposé aucun document.";
$string['reportmode_none'] = 'Aucun';
$string['reportmode_optional'] = 'Facultatif';
$string['reportmode_required'] = 'Obligatoire';
$string['reportfiles'] = 'Rapport de stage';
$string['reportfiles_help'] = "Déposez ici votre rapport de stage et les éventuelles pièces jointes. Vous "
    . "pouvez y revenir tant que vous n'avez pas soumis votre auto-évaluation.";
$string['savereportfiles'] = 'Enregistrer les documents';
$string['reportfilessaved'] = 'Les documents de votre rapport de stage ont été enregistrés.';
$string['noreportfiles'] = 'Aucun document déposé.';
$string['reportfilemissing'] = "Ce document n'existe pas ou n'est plus disponible.";
$string['reportrequirednotice'] = "Le dépôt d'au moins un document est nécessaire pour pouvoir soumettre "
    . 'votre auto-évaluation.';
$string['reportrequiredmissing'] = "Votre auto-évaluation n'a pas été soumise : le dépôt d'au moins un "
    . "document est exigé pour cette thématique. Déposez votre rapport de stage ci-dessous, puis soumettez à "
    . 'nouveau votre auto-évaluation.';
$string['downloadallreports'] = 'Télécharger tous les rapports (.zip)';
$string['reportszipname'] = 'rapports-de-stage-{$a}';
$string['noreportstozip'] = "Aucun document n'a été déposé pour cette thématique.";
$string['reportszipfailed'] = "L'archive des rapports de stage n'a pas pu être construite.";
$string['themeteachers'] = 'Enseignants responsables';
$string['themeteachers_help'] = "Les enseignants responsables d'une thématique accèdent à tous les stages "
    . "faits sur cette thématique (onglet « Stages par thématique ») et aux rapports qui y sont déposés, quels "
    . "que soient les enseignants référents des étudiants concernés. Ils n'évaluent pas les stages : "
    . "l'évaluation reste le rôle de l'enseignant référent de chaque étudiant.";
$string['themeteacherscount'] = '{$a} enseignant(s)';
$string['mythemestages'] = 'Stages par thématique';
$string['nostagesfortheme'] = 'Aucun stage ne correspond à cette thématique.';
$string['evaltype_tutor'] = 'Maître de stage';
$string['tutorevaluationenabledtheme'] = 'Évaluation par le maître de stage pour cette thématique';
$string['tutorevaluationenabledtheme_help'] = "N'a d'effet que si l'évaluation par le maître de stage est "
    . 'aussi activée globalement pour cette activité (page « Notifications »). Permet, une fois cette option '
    . "globale activée, de ne la proposer que pour certaines thématiques plutôt que pour toutes.";
$string['tutorevalcommentrequired'] = 'Merci de rédiger votre évaluation avant de l\'envoyer.';
$string['tutorevalheading'] = 'Évaluation du maître de stage';
$string['notutoreval'] = "Le maître de stage n'a pas encore répondu à son questionnaire d'évaluation.";
$string['tutorevallink'] = "Lien d'évaluation à transmettre au maître de stage";
$string['tutorevalresend'] = "Relancer le maître de stage par courriel";
$string['tutorevalresent'] = 'Le courriel de relance a été envoyé au maître de stage.';
$string['tutorevalresentfailed'] = "Le courriel n'a pas pu être envoyé : les coordonnées du maître de stage sont inconnues.";
$string['tutorevalbypass'] = "Ignorer cette évaluation (ne plus bloquer la validation)";
$string['confirmtutorevalbypass'] = "Ignorer l'évaluation du maître de stage pour ce stage ? "
    . "La validation par la DEVE ne sera plus bloquée par son absence de réponse.";
$string['tutorevalbypassed'] = "L'évaluation du maître de stage a été ignorée pour ce stage.";
$string['tutorevalbypassednotice'] = "L'évaluation du maître de stage a été ignorée par la DEVE et ne "
    . 'bloque plus la validation de ce stage.';
$string['tutorevalpagetitle'] = 'Évaluation du stage';
$string['tutorevalinvalidtoken'] = "Ce lien d'évaluation n'est plus valide.";
$string['tutorevalalreadysubmitted'] = 'Votre évaluation a bien été enregistrée, merci.';
$string['tutorevalclosed'] = 'Le dossier de ce stage est clos : l\'évaluation du maître de stage n\'est plus attendue. Merci.';
$string['tutorevalsubmit'] = 'Envoyer mon évaluation';
$string['tutorevalintro'] = "Vous encadrez {\$a->student} dans le cadre de son stage \"{\$a->stage}\". "
    . "Merci de bien vouloir répondre au questionnaire d'évaluation ci-dessous.";
$string['tutorevalstudentlabel'] = 'Étudiant';
$string['tutorevaldateslabel'] = 'Dates du stage';
$string['notifications'] = 'Notifications et e-mails';
$string['notificationssettings'] = 'Personnalisation des e-mails envoyés';
$string['notificationssettings_help'] = "Pour chaque e-mail envoyé par l'activité, vous pouvez remplacer le "
    . "sujet et le corps par un texte personnalisé. Laissez les deux champs vides pour revenir au texte par "
    . "défaut. Le texte personnalisé n'est pas une chaîne de langue : utilisez la syntaxe {{variable}} (double "
    . "accolades) pour insérer les variables disponibles, listées sous chaque e-mail.";
$string['emailsubject'] = 'Sujet';
$string['emailbody'] = 'Corps du message';
$string['emailavailablevars'] = 'Variables disponibles : {$a}';
$string['emailresettodefault'] = 'Laissez les deux champs vides pour utiliser le texte par défaut.';

// Confidentialité (RGPD).
$string['supervisedstages'] = 'Stages suivis ou traités';
$string['answers'] = 'Réponses';
$string['conventiondetails'] = 'Détail de la convention';
// Objectifs de stage (documents et check-list par thématique).
$string['themeobjectives'] = 'Objectifs de stage';
$string['viewthemeobjectives'] = 'Objectifs';
$string['transferunmatchedchecklist'] = '{$a} réponse(s) à la check-list ne peuvent pas être transférées : ajoutez dans la thématique cible des prérequis correspondants avec des noms uniques.';
$string['transferblocked'] = 'Le transfert est bloqué. Vérifiez les correspondances dans la promotion cible.';
$string['nothemeobjectivefiles'] = "Aucun document d'objectifs n'a encore été déposé pour cette thématique.";
$string['themeobjectivespreviewintro'] = 'Voici les prérequis de cette thématique. Vous renseignerez cette check-list lors de votre demande de convention.';
$string['themeobjectivefiles'] = "Documents d'objectifs";
$string['themeobjectivefiles_help'] = "Déposez ici les documents qui définissent les objectifs de "
    . "stage de cette thématique. Ils sont téléchargeables par les étudiants et les enseignants depuis la page "
    . 'de synthèse, et par le maître de stage depuis la page d\'évaluation qu\'il reçoit par courriel.';
$string['themeobjectivefilemissing'] = "Ce document n'existe pas ou n'est plus disponible.";
$string['themechecklist'] = 'Check-list des prérequis';
$string['themechecklist_help'] = "Les éléments définis ici sont présentés à l'étudiant lors de sa demande "
    . "de convention : il coche ceux qu'il remplit et justifie dans un champ libre ceux "
    . "qu'il laisse décochés. La check-list ne figure pas dans la convention ; elle reste attachée au stage, "
    . "consultable dans son détail et modifiable par la DEVE et l'enseignant référent.";
$string['themechecklistintro'] = 'Cochez les prérequis que vous remplissez. Pour chaque prérequis '
    . 'laissé décoché, expliquez pourquoi dans le champ prévu à cet effet.';
$string['nochecklistitemsyet'] = "Aucun prérequis n'est défini pour cette thématique.";
$string['checklistitem'] = 'Prérequis';
$string['checklistitemdescription'] = 'Précision';
$string['checklistchecked'] = 'Rempli';
$string['checklistcomment'] = 'Si non rempli, pourquoi ?';
$string['checklistcommentrequired'] = "Expliquez pourquoi ce prérequis n'est pas rempli.";
$string['checklistnotanswered'] = 'Non renseigné';
$string['checklistsaved'] = 'La check-list des prérequis a été enregistrée.';
$string['editchecklist'] = "Modifier la check-list";

$string['privacy:metadata:core_files'] = 'Fichiers rattachés à un stage : la convention signée et le rapport de stage.';
$string['privacy:metadata:stage_entry'] = "Un enregistrement par stage déclaré par ou pour un étudiant, avec ses évaluations et l'état de sa convention.";
$string['privacy:metadata:stage_entry:userid'] = "L'étudiant à qui le stage appartient.";
$string['privacy:metadata:stage_entry:themeid'] = 'La thématique du stage.';
$string['privacy:metadata:stage_entry:studyyear'] = "L'année d'étude au titre de laquelle le stage compte.";
$string['privacy:metadata:stage_entry:structure'] = "La structure d'accueil.";
$string['privacy:metadata:stage_entry:country'] = "Le pays, pour un stage à l'étranger.";
$string['privacy:metadata:stage_entry:datestart'] = 'La date de début du stage.';
$string['privacy:metadata:stage_entry:dateend'] = 'La date de fin du stage.';
$string['privacy:metadata:stage_entry:status'] = "L'avancement du stage dans le circuit de validation.";
$string['privacy:metadata:stage_entry:studentselfeval'] = "L'auto-évaluation rédigée par l'étudiant.";
$string['privacy:metadata:stage_entry:teacherid'] = "L'enseignant référent attribué au stage.";
$string['privacy:metadata:stage_entry:teachereval'] = "L'évaluation rédigée par l'enseignant référent.";
$string['privacy:metadata:stage_entry:tutoreval'] = "L'évaluation rédigée par le maître de stage.";
$string['privacy:metadata:stage_entry:deveuserid'] = 'Le membre de la DEVE ayant validé le stage.';
$string['privacy:metadata:stage_entry:devecomment'] = 'Le commentaire rédigé par la DEVE.';
$string['privacy:metadata:stage_entry:conventionstatus'] = "L'état de la convention de stage.";
$string['privacy:metadata:stage_entry:cancelcomment'] = "Le motif indiqué lors de l'annulation du stage.";
$string['privacy:metadata:stage_entry:timecreated'] = "La date d'enregistrement du stage.";
$string['privacy:metadata:stage_entry:conventionrejectedby'] = 'L\'utilisateur qui a refusé la demande de convention.';
$string['privacy:metadata:stage_entry:conventionrejectcomment'] = 'Le motif du refus de la demande de convention.';
$string['privacy:metadata:stage_entry:conventionteachervalidatedby'] = 'L\'enseignant référent qui a validé la demande de convention.';
$string['privacy:metadata:stage_entry:conventioneditedby'] = 'Le membre de la DEVE qui a édité la convention.';
$string['privacy:metadata:stage_entry:conventionsignedby'] = 'Le membre de la DEVE qui a marqué la convention comme signée.';
$string['privacy:metadata:stage_entry:cancelledby'] = 'Le membre de la DEVE qui a annulé le stage.';
$string['privacy:metadata:stage_entry:tutortoken'] = 'La clé d\'accès envoyée au maître de stage pour qu\'il évalue le stage sans compte.';
$string['privacy:metadata:stage_entry:abroad'] = 'Si le stage a lieu à l\'étranger.';
$string['privacy:metadata:stage_entry:declaredduration'] = 'La durée déclarée du stage, en jours.';
$string['privacy:metadata:stage_entry:retainedduration'] = 'La durée retenue par la DEVE, en jours.';
$string['privacy:metadata:stage_entry:teachertime'] = 'La date de l\'évaluation de l\'enseignant référent.';
$string['privacy:metadata:stage_entry:tutortime'] = 'La date de l\'évaluation du maître de stage.';
$string['privacy:metadata:stage_entry:tutorbypassed'] = 'Si la DEVE a passé outre l\'évaluation du maître de stage.';
$string['privacy:metadata:stage_entry:devetime'] = 'La date de la validation par la DEVE.';
$string['privacy:metadata:stage_entry:conventionrequesttime'] = 'La date de la demande de convention.';
$string['privacy:metadata:stage_entry:conventionrejecttime'] = 'La date du refus de la demande de convention.';
$string['privacy:metadata:stage_entry:conventionteachervalidatetime'] = 'La date de la validation de la demande de convention par l\'enseignant référent.';
$string['privacy:metadata:stage_entry:conventionthemevalidatetime'] = 'La date de la validation de la demande de convention par l\'enseignant responsable de la thématique.';
$string['privacy:metadata:stage_entry:conventionedittime'] = 'La date de l\'édition de la convention.';
$string['privacy:metadata:stage_entry:conventionsigntime'] = 'La date à laquelle la convention a été marquée signée.';
$string['privacy:metadata:stage_entry:conventionremindertime'] = 'La date de la relance de l\'étudiant pour une convention non signée.';
$string['privacy:metadata:stage_entry:canceltime'] = 'La date de l\'annulation du stage.';
$string['privacy:metadata:stage_entry:timemodified'] = 'La date de la dernière modification du stage.';
$string['privacy:metadata:stage_convention_detail:hostrepresentative'] = 'Le nom du représentant de l\'organisme d\'accueil qui signe la convention.';
$string['privacy:metadata:stage_convention_detail:hostrepresentativetitle'] = 'La fonction du représentant de l\'organisme d\'accueil.';
$string['privacy:metadata:stage_convention_detail:hostphone'] = 'Le téléphone de l\'organisme d\'accueil.';
$string['privacy:metadata:stage_convention_detail:hostemail'] = 'L\'adresse électronique de l\'organisme d\'accueil.';
$string['privacy:metadata:stage_convention_detail:hostaddress'] = 'L\'adresse postale de l\'organisme d\'accueil.';
$string['privacy:metadata:tutor_email'] = 'Le maître de stage, qui n\'a pas de compte Moodle, est invité par courriel à évaluer le stage.';
$string['privacy:metadata:tutor_email:fullname'] = 'Le nom complet de l\'étudiant, donné dans l\'invitation.';
$string['privacy:metadata:tutor_email:tutoremail'] = 'L\'adresse électronique du maître de stage.';
$string['privacy:metadata:tutor_email:url'] = 'Le lien d\'évaluation, qui porte la clé d\'accès.';
$string['privacy:metadata:stage_convention_detail'] = 'Les informations recueillies pour établir la convention de stage.';
$string['privacy:metadata:stage_convention_detail:studentbirthdate'] = "La date de naissance de l'étudiant.";
$string['privacy:metadata:stage_convention_detail:studentaddress'] = "L'adresse postale de l'étudiant.";
$string['privacy:metadata:stage_convention_detail:studentphone'] = "Le numéro de téléphone de l'étudiant.";
$string['privacy:metadata:stage_convention_detail:referentteacherid'] = "L'enseignant référent nommé dans la convention.";
$string['privacy:metadata:stage_convention_detail:tutorname'] = 'Le nom du maître de stage.';
$string['privacy:metadata:stage_convention_detail:tutorfunction'] = 'La fonction du maître de stage.';
$string['privacy:metadata:stage_convention_detail:tutorphone'] = 'Le numéro de téléphone du maître de stage.';
$string['privacy:metadata:stage_convention_detail:tutoremail'] = "L'adresse de courriel du maître de stage.";
$string['privacy:metadata:stage_convention_detail:gratificationamount'] = "Le montant de la gratification versée à l'étudiant.";
$string['privacy:metadata:stage_entry_period'] = "Les périodes composant un stage réparti sur plusieurs dates.";
$string['privacy:metadata:stage_entry_period:datestart'] = 'La date de début de la période.';
$string['privacy:metadata:stage_entry_period:dateend'] = 'La date de fin de la période.';
$string['privacy:metadata:stage_entry_workday'] = 'Les jours travaillés, pour les stages comptés jour par jour.';
$string['privacy:metadata:stage_entry_workday:workdate'] = 'Un jour travaillé.';
$string['privacy:metadata:stage_answer'] = 'Les réponses apportées aux questionnaires de stage.';
$string['privacy:metadata:stage_answer:questionid'] = 'La question à laquelle il est répondu.';
$string['privacy:metadata:stage_answer:answertext'] = 'La réponse apportée.';
$string['privacy:metadata:stage_entry_teacher'] = 'Le rattachement de chaque étudiant à son enseignant référent.';
$string['privacy:metadata:stage_entry_teacher:studentid'] = "L'étudiant suivi.";
$string['privacy:metadata:stage_entry_teacher:teacherid'] = "L'enseignant référent.";
$string['privacy:metadata:stage_study_mobility'] = "Mobilité d'études validée par la DEVE pour un étudiant.";
$string['privacy:metadata:stage_study_mobility:userid'] = "Étudiant ayant effectué la mobilité d'études.";
$string['privacy:metadata:stage_study_mobility:location'] = "Lieu de la mobilité d'études.";
$string['privacy:metadata:stage_study_mobility:validatedby'] = "Membre de la DEVE ayant validé la mobilité d'études.";
$string['privacy:metadata:stage_study_mobility:timemodified'] = "Date de la validation de la mobilité d'études.";
$string['privacy:metadata:stage_theme_teacher'] = 'Les enseignants responsables de chaque thématique de stage.';
$string['privacy:metadata:stage_theme_teacher:themeid'] = 'La thématique de stage.';
$string['privacy:metadata:stage_theme_teacher:teacherid'] = 'L\'enseignant responsable de la thématique.';
$string['privacy:metadata:stage_entry_checklist'] = "Les réponses de l'étudiant à la check-list des prérequis de sa thématique de stage.";
$string['privacy:metadata:stage_entry_checklist:itemid'] = 'Le prérequis auquel il est répondu.';
$string['privacy:metadata:stage_entry_checklist:checked'] = 'Si le prérequis est déclaré rempli.';
$string['privacy:metadata:stage_entry_checklist:explanation'] = "La justification apportée lorsque le prérequis n'est pas coché.";
$string['errorrejectreasonrequired'] = 'Indiquez le motif de la non-validation : il est communiqué à l\'étudiant.';
$string['errorvalidatecancelled'] = 'Réinitialisez le stage annulé avant de le valider.';
$string['conventionentrycancelled'] = 'Ce stage est annulé : sa convention ne peut plus être traitée. Il doit d\'abord être réinitialisé par la DEVE.';
$string['errorentrychanged'] = 'Ce stage a changé entre-temps (évalué, validé, refusé ou annulé par un autre intervenant) : votre saisie n\'a pas été enregistrée. Vérifiez son état avant de recommencer.';
$string['errornegativeduration'] = 'La durée ne peut pas être négative.';
$string['errorrequiredanswer'] = 'Une réponse est obligatoire pour la question : {$a}';
$string['errorinvalidanswer'] = 'Réponse non valide pour la question : {$a} (choisissez une réponse proposée, ou saisissez un nombre, une date ou un texte court selon la question).';
$string['privacy:metadata:stage_entry:tutorrequestfailtime'] = "La date de l'échec de l'invitation automatique du maître de stage.";
$string['privacy:metadata:stage_entry:tutorrequesttime'] = "La date du dernier envoi de l'invitation au maître de stage.";

// Page unique de gestion d'une thématique (theme_edit.php).
$string['managetheme'] = 'Gérer la thématique';
$string['backtothemelist'] = 'Retour à la liste des thématiques';
$string['switchtheme'] = 'Aller à une autre thématique';
$string['viewthemestages'] = 'Voir les stages de cette thématique';
$string['savethemeandreturn'] = 'Enregistrer et revenir à la liste';
$string['themegeneral'] = 'Paramètres généraux';
$string['themedurationssection'] = 'Durée requise';
$string['requireddurationforyear'] = 'Durée requise - {$a}';
$string['deletechecklistrow'] = 'Supprimer ce prérequis (et les réponses des étudiants)';
$string['addchecklistrows'] = 'Ajouter {no} prérequis';
$string['newquestionrow'] = 'Nouvelle question (laisser vide pour ignorer)';
$string['addquestionrows'] = 'Ajouter {no} question(s)';
$string['attachquestions'] = "Réutiliser des questions d'autres thématiques";
$string['attachquestions_help'] = "Les questions choisies sont associées à cette thématique à l'enregistrement, "
    . "sans être dupliquées : toute modification ultérieure s'applique à toutes les thématiques qui les utilisent.";

// Attribution des enseignants référents directement dans le tableau (teachers.php).
$string['withoutreferent'] = 'Sans référent';
$string['bulkteacherassign'] = 'Action en masse';
$string['bulkteacherassign_help'] = "Cochez des étudiants dans le tableau, ou la case « tous les étudiants du filtre » "
    . "pour agir au-delà de cette page. Les modifications faites dans le tableau sont enregistrées en même temps.";
$string['bulkteacher'] = 'Enseignant';
$string['bulkteachermode_add'] = 'Ajouter';
$string['bulkteachermode_replace'] = 'Remplacer les référents actuels par';
$string['bulkteachermode_remove'] = 'Retirer';
$string['bulkallfiltered'] = 'tous les étudiants du filtre ({$a})';
$string['bulkteacherapply'] = 'Appliquer';
$string['bulkteachermissing'] = "Choisissez l'enseignant concerné par l'action en masse. Rien n'a été enregistré.";

// Pages uniques des notifications et des conventions.
$string['emailcustomized'] = 'personnalisé';
$string['conventiontemplateusedby'] = 'Utilisé par {$a} demande(s) de convention : ce gabarit ne peut pas être supprimé.';

// Import StageVet : évaluations de l'étudiant et du maître de stage, mise à jour des stages existants.
$string['importstagevetevalhelp'] = "Évaluations : les colonnes « Évaluation par le maître de stage » et "
    . "« Évaluation par l’étudiant » (facultatives, intitulés reconnus sans tenir compte des accents, de la casse "
    . "ni du type d'apostrophe) complètent l'évaluation de chaque stage. Un stage déjà présent (même étudiant, même "
    . "thématique, plage de dates qui se recoupe) n'est pas recréé : il est mis à jour avec ces évaluations. Une "
    . "cellule vide ne supprime jamais une évaluation déjà enregistrée. Dès que l'évaluation de l'étudiant et celle "
    . "du maître de stage sont toutes deux disponibles, l'enseignant référent reçoit un courriel lui demandant "
    . "d'évaluer le stage. Les notes « x/5 » sont affichées en étoiles.";
$string['importstagevetupdated'] = '{$a} stage(s) déjà présent(s) mis à jour.';
$string['importstagevetunchanged'] = '{$a} stage(s) déjà présent(s), sans nouvelle information : inchangé(s).';
$string['importstagevetevaluations'] = '{$a} évaluation(s) importée(s).';
$string['importstagevetnotified'] = "{\$a} stage(s) dont les deux évaluations sont désormais disponibles : "
    . "l'enseignant référent va être invité par courriel à évaluer (envoi au prochain passage du cron).";
$string['importstagevetreferentfallback'] = "{\$a} stage(s) sans tuteur reconnu dans l'export : la convention reprend l'enseignant référent attribué à l'étudiant.";
$string['importstagevetunknownreferentsreport'] = '{$a} tuteur(s) de l\'export sans compte enseignant reconnu';
$string['importstagevetreferents_help'] = "Dans l'export StageVet, le « tuteur » est l'enseignant référent de l'école. Ces noms ne correspondent à aucun compte enseignant du cours, ni par l'adresse ni par le nom. Les stages ont été créés avec l'enseignant référent attribué à l'étudiant ; choisissez un compte pour le remplacer dans la convention de ces stages. Le choix vaut aussi pour les lignes encore à arbitrer.";
$string['importstagevetreferentlabel'] = "Tuteur dans l'export";
$string['importstagevetreferentretained'] = 'Référent retenu';
$string['importstagevetreferentaccount'] = 'Compte enseignant';
$string['importstagevetreferentdefault'] = "Garder l'enseignant référent de l'étudiant";
$string['importstagevetreferentnone'] = 'Aucun (pas de référent attribué)';
$string['importstagevetreferentapply'] = 'Appliquer ces comptes';
$string['importstagevetreferentsapplied'] = '{$a} convention(s) mise(s) à jour avec le compte enseignant choisi.';
$string['importstagevetnoreferent'] = "Évaluations complètes, mais aucun enseignant référent n'est attribué à : {\$a}. "
    . "Attribuez-en un pour qu'il puisse évaluer le stage.";
$string['importstageveterrorambiguous'] = 'Ligne {$a->line} ({$a->student}, {$a->theme}) : plusieurs stages déjà '
    . 'enregistrés correspondent à ces dates ; la ligne est ignorée pour ne pas mettre à jour le mauvais stage.';
$string['importstagevetevalkept'] = 'Ligne {$a->line} ({$a->student}) : « {$a->evaluation} » déjà saisie dans '
    . "l'activité, conservée telle quelle.";
$string['emailkeyteacherevalrequest'] = "Demande d'évaluation après import des évaluations (à l'enseignant référent)";
$string['teacherevalrequestnotifsubject'] = 'Stage à évaluer - {$a}';
$string['teacherevalrequestnotifbody'] = "Les évaluations de l'étudiant et du maître de stage sont disponibles pour "
    . "le stage de {\$a->student} (thématique « {\$a->theme} », {\$a->stage}). Merci de procéder à votre évaluation : "
    . "{\$a->url}";
$string['ratingoutoffive'] = 'Note : {$a}';
$string['ratingnotprovided'] = 'Non renseigné';

// Durées par année : toutes les années modifiables, champ vide = valeur « toutes années ».
$string['themedurationsintro'] = "Renseignez soit une durée unique pour toute la thématique, soit des durées par "
    . "année ci-dessous (la durée unique, si elle n'est pas nulle, prime). La durée « toutes années » s'applique à "
    . "toute année laissée vide ; une année renseignée, même à 0, utilise sa propre valeur. Toutes les années sont "
    . "modifiables : celles de la plage choisie dans les paramètres généraux sont mises en avant, les autres servent "
    . "aux stages enregistrés sur une autre année d'étude.";
$string['durationusesdefault'] = 'défaut';
$string['durationinvalid'] = 'Saisissez un nombre entier de jours, ou laissez vide.';

// Listes d'évaluation nommées (evallists.php, evallist_edit.php).
$string['evallist'] = "Liste d'évaluation";
$string['evallists'] = "Listes d'évaluation";
$string['evallists_desc'] = "Les questionnaires d'évaluation (étudiant, enseignant référent, maître de stage), "
    . "chacun sous forme d'une liste de questions nommée, que les thématiques choisissent.";
$string['evallists_help'] = "Une liste d'évaluation regroupe les questions d'un formulaire (auto-évaluation de "
    . "l'étudiant, évaluation de l'enseignant référent ou du maître de stage). Chaque thématique choisit, dans sa "
    . "page de gestion, la liste utilisée pour chacun de ses formulaires ; une même liste peut servir à plusieurs "
    . "thématiques. Sans liste, le formulaire se réduit à un commentaire libre.";
$string['evallistname'] = 'Nom de la liste';
$string['evallisttype'] = 'Formulaire concerné';
$string['evallisttype_help'] = "Le formulaire auquel la liste est destinée. Il est fixé à la création : une "
    . "thématique choisit une liste par formulaire.";
$string['evallistsaveandreturn'] = 'Enregistrer et revenir';
$string['evallistquestionsintro'] = "Modifiez les questions directement ci-dessous ; remplissez une ligne vide pour "
    . "en créer une. Une question qui figure aussi dans d'autres listes est modifiée pour toutes.";
$string['removequestionrow'] = 'Retirer cette question de la liste';
$string['removequestionrow_help'] = "La question est retirée de cette liste seulement. Si elle ne figure dans aucune "
    . "autre liste, elle est supprimée avec les réponses déjà enregistrées.";
$string['questionsharedwithlists'] = 'Figure aussi dans : {$a}';
$string['evallistquestionhasanswers'] = 'Cette question a déjà des réponses : elle ne peut pas être retirée de la liste.';
$string['evallistqtypeblocked'] = 'Rien n\'a été enregistré : ces questions ont déjà des réponses, que leur nouveau type rendrait illisibles : {$a}. Seuls les passages du choix unique aux cases à cocher, du texte court au commentaire libre et de la note au nombre sont permis ; sinon, créez une nouvelle question.';
$string['evallistquestionsblocked'] = 'Rien n\'a été enregistré : ces questions ont déjà des réponses et ne peuvent pas être retirées de la liste : {$a}. Les réponses des stages déjà évalués seraient perdues.';
$string['evallistsaved'] = "La liste d'évaluation a été enregistrée.";
$string['evallistadd'] = "Créer une liste d'évaluation";
$string['evallistsmanage'] = 'Gérer toutes les listes';
$string['evallistusedby'] = 'Utilisée par les thématiques : {$a}';
$string['evallistunused'] = "Cette liste n'est encore choisie par aucune thématique.";
$string['evallistunusedshort'] = 'Aucune';
$string['evallistthemes'] = 'Thématiques';
$string['evallistinuse'] = "Des réponses ont déjà été enregistrées pour les questions de cette liste : elle ne peut "
    . "pas être supprimée. Vous pouvez la retirer des thématiques qui l'utilisent.";
$string['evallistdeleted'] = "La liste d'évaluation a été supprimée.";
$string['noevallistsyet'] = "Aucune liste d'évaluation n'a encore été créée.";
$string['confirmdeleteevallist'] = "Supprimer cette liste ? Les thématiques qui l'utilisent passeront au commentaire "
    . "libre, et ses questions qui ne figurent dans aucune autre liste seront supprimées.";
$string['evallistnone'] = 'Aucune liste (commentaire libre)';
$string['evallistedit'] = 'Éditer la liste';
$string['themeevallistsintro'] = "Choisissez la liste de questions utilisée pour chaque formulaire d'évaluation de "
    . "cette thématique. Les listes s'éditent sur leur propre page ; une même liste peut servir à plusieurs "
    . "thématiques.";

// Gabarits de convention listés, édités sur leur propre page (convention_template.php).
$string['conventiontemplate'] = 'Gabarit de convention';
$string['conventiontemplatelist'] = 'Gabarits';
$string['conventiontemplateusage'] = 'Demandes de convention';
$string['conventiontemplatenofile'] = 'Aucun PDF';
$string['periodremove'] = 'Supprimer cette plage';
$string['evallistnew'] = 'Nouvelle liste';
$string['evallistfortheme'] = 'À son enregistrement, cette liste sera choisie pour la thématique « {$a} ».';

// Doublons probables entre imports (StageVet, suivi historique).
$string['importstagevetnotifyskipped'] = "{\$a} stage(s) aux évaluations complètes n'ont pas donné lieu à une "
    . "demande d'évaluation : l'étudiant a déjà un stage validé qui désigne probablement le même.";
$string['importstagevetduplicatesreport'] = '{$a} ligne(s) ressemblent à un stage déjà enregistré';
$string['importstagevetduplicates_help'] = "Aucun stage de la même thématique ne correspond à ces lignes, mais "
    . "l'étudiant a déjà un stage qui pourrait être le même : dates qui se recoupent sous une autre thématique, "
    . "ou stage sans dates (par exemple repris d'un ancien suivi). Pour chaque ligne, rattachez-la à ce stage "
    . "(ses évaluations y sont reportées, sans toucher à sa validation), créez un nouveau stage, ou ne l'importez "
    . "pas. Le fichier n'a pas besoin d'être téléversé à nouveau.";
$string['importstagevetduplicatefile'] = "Stage dans l'export";
$string['importstagevetduplicatedecision'] = 'Décision';
$string['importstagevetduplicateattach'] = 'Rattacher à : {$a}';
$string['importstagevetduplicatenew'] = 'Créer un nouveau stage';
$string['importstagevetduplicateapply'] = 'Appliquer ces décisions';
$string['historicalimportduplicatecolumn'] = 'Doublon probable';
$string['historicalimportprobableduplicate'] = 'Doublon probable de :';
$string['historicalimportforce'] = 'Importer quand même';
$string['historicalimportduplicateswarning'] = "{\$a} ligne(s) ressemblent à un stage déjà enregistré (mêmes dates, "
    . "ou même thématique sans dates). Elles ne seront importées que si vous cochez « Importer quand même ».";
$string['historicalimportduplicatesskipped'] = '{$a} doublon(s) probable(s) non importé(s).';
$string['importcancelledmatch'] = 'correspond à un stage annulé le {$a->date} : {$a->entry}';
$string['importduplicatessincepreview'] = '{$a} stage(s) enregistré(s) entre-temps, depuis la prévisualisation, non importé(s) : relancez la prévisualisation pour les arbitrer.';
$string['exportnumericvalue'] = 'Valeur numérique';
$string['exportratingoutoffive'] = 'Note (sur 5)';
$string['entryquestionnaire'] = 'Questionnaire';
$string['entryquestionnaireanswer'] = 'Réponse';
$string['entryquestionnairecomment'] = 'Commentaire libre';
$string['entryquestionnairequestion'] = 'Question';
$string['entryquestionnairerespondent'] = 'Répondant';
$string['entryquestionnairesexport'] = 'Exporter les questionnaires du stage';
$string['entryquestionnairesexportexcel'] = 'Questionnaires en Excel';
$string['entryquestionnairesexportpdf'] = 'Questionnaires en PDF';
$string['entryquestionnairesfilename'] = 'questionnaires_{$a->student}_stage_{$a->entryid}';
$string['entryquestionnairesgeneratedon'] = 'Document généré le {$a}';
$string['entryquestionnairesnone'] = "Aucun questionnaire n'a été proposé ni rempli pour ce stage.";
$string['entryquestionnairestitle'] = 'Questionnaires du stage - {$a}';

// Événements (journaux Moodle).
$string['evententrycreated'] = 'Stage enregistré';
$string['evententryedited'] = 'Stage modifié';
$string['evententrytutorbypassed'] = 'Évaluation du maître de stage contournée';
$string['evententrystudentevaluated'] = 'Auto-évaluation soumise';
$string['evententryteacherevaluated'] = "Stage évalué par l'enseignant référent";
$string['evententrytutorevaluated'] = 'Stage évalué par le maître de stage';
$string['evententryvalidated'] = 'Stage validé par la DEVE';
$string['evententryrejected'] = 'Stage non validé';
$string['evententryreset'] = 'Stage réinitialisé';
$string['evententrycancelled'] = 'Stage annulé';
$string['evententrydeleted'] = 'Stage supprimé';
$string['eventconventionrequested'] = 'Convention demandée';
$string['eventconventionteachervalidated'] = "Demande de convention validée par l'enseignant référent";
$string['eventconventionedited'] = 'Convention éditée';
$string['eventconventionsigned'] = 'Convention signée';
$string['eventconventionrejected'] = 'Demande de convention refusée';
$string['eventconventionexemptionchanged'] = 'Dispense de convention modifiée';

// Suppression en lot de stages par la DEVE (delete_entries.php).
$string['deleteentries'] = 'Supprimer des stages';
$string['deleteentries_help'] = "Supprime définitivement des stages, par exemple pour défaire un import erroné. Cochez les stages à supprimer, ou supprimez d’un coup tous ceux qui répondent aux filtres ; le filtre « Enregistrés le » retrouve les stages créés un jour donné, donc par un même import. Un écran d’avertissement récapitule ensuite les stages concernés et demande une double confirmation. Pour simplement arrêter un stage, utilisez plutôt « Annuler ce stage », qui le conserve.";
$string['deleteentriesalldays'] = "Toutes les dates d'enregistrement";
$string['deleteentriesday'] = 'Enregistrés le {$a->date} ({$a->count})';
$string['deleteentriesselected'] = 'Supprimer les stages cochés';
$string['deleteentriesallfiltered'] = 'Supprimer les {$a} stages filtrés';
$string['deleteentriesnone'] = "Aucun stage de cette activité n'a été sélectionné.";
$string['deleteentrieswarning'] = 'Attention : {$a} stage(s) vont être supprimés définitivement. Cette action ne peut pas être annulée.';
$string['deleteentrieswarning_details'] = 'Sont supprimés avec eux : leurs plages de dates et jours effectifs, les données de convention, les évaluations et réponses aux questionnaires, les check-lists, les conventions signées et les rapports déposés. Les bilans des étudiants concernés sont recalculés sans ces stages.';
$string['deleteentrieswarning_validated'] = 'Parmi eux, {$a} stage(s) sont validés par la DEVE : leurs durées ne compteront plus dans la progression des étudiants.';
$string['deleteentrieswarning_export'] = 'Par précaution, <a href="{$a->url}">exportez d\'abord les stages en Excel</a> : ce fichier permettra de les restaurer en cas d\'erreur.';
$string['deleteentriescount'] = 'Nombre de stages';
$string['deleteentrieslist'] = 'Voir les {$a} stages concernés';
$string['deleteentriesunderstood'] = 'Je comprends que ces stages seront supprimés définitivement.';
$string['deleteentriestypecount'] = 'Pour confirmer, saisissez le nombre de stages à supprimer ({$a}) :';
$string['deleteentriesfinal'] = 'Supprimer définitivement les {$a} stages';
$string['deleteentriesconfirmmismatch'] = 'Suppression non effectuée : cochez la case de confirmation et saisissez exactement le nombre de stages à supprimer ({$a}).';
$string['deleteentriesdone'] = '{$a} stage(s) supprimé(s).';

// Questionnaire de demande de stage, SIRET et validation de la demande (0.6.0).
$string['evaltype_request'] = 'Questionnaire de demande de stage';
$string['conventionvalidator'] = 'Qui valide la demande';
$string['conventionvalidator_help'] = 'Qui valide une demande de convention avant qu\'elle n\'arrive à la DEVE : l\'enseignant référent de l\'étudiant, un enseignant responsable de la thématique du stage, ou les deux. La décision se fonde sur les informations de la convention et sur les réponses au questionnaire de demande de la thématique. Une thématique sans responsable est validée par le référent.';
$string['conventionvalidator_referent'] = 'Enseignant référent';
$string['conventionvalidator_themeteacher'] = 'Enseignant responsable de la thématique';
$string['conventionvalidator_both'] = 'Enseignant référent et enseignant responsable de la thématique';
$string['conventionsiret'] = 'Numéro SIRET de l\'organisme d\'accueil';
$string['conventionsiret_help'] = 'Facultatif. Le numéro SIRET à 14 chiffres de l\'établissement d\'accueil, tel qu\'il figure sur ses documents ; les espaces sont acceptés.';
$string['conventionsiretinvalid'] = 'Ce numéro SIRET n\'est pas valide : 14 chiffres sont attendus, avec une clé de contrôle juste.';
$string['requestanswersexport'] = 'Exporter les réponses au questionnaire de demande (pré-stage)';
$string['requestanswersfilename'] = 'questionnaire_demande_{$a}';
$string['requestquestionnaire'] = 'Questionnaire de demande de stage';
$string['requestquestionnaireintro'] = 'Vos réponses accompagnent la demande de convention : elles servent aux enseignants qui la valident.';
$string['conventionvalidationalreadygiven'] = 'Vous avez déjà validé cette demande ; elle attend l\'autre validation.';
$string['conventionvalidationpending'] = 'Votre validation est enregistrée. La demande attend l\'autre validation avant d\'être transmise à la DEVE.';
$string['conventionvalidationby_referent'] = 'Enseignant référent';
$string['conventionvalidationby_themeteacher'] = 'Enseignant responsable de la thématique';
$string['conventionvalidationdone'] = 'validée par {$a}';
$string['conventionvalidationwaiting'] = 'attendue';
$string['conventionvalidationline'] = '{$a->role} : {$a->state}';
$string['privacy:metadata:stage_entry:conventionthemevalidatedby'] = 'L\'enseignant responsable de la thématique qui a validé la demande de convention.';
$string['privacy:metadata:stage_convention_detail:siret'] = 'Le numéro SIRET de l\'organisme d\'accueil.';
$string['privacy:metadata:stage_convention_detail:yearsituation'] = 'La situation de l\'étudiant dans son année d\'étude (normale, redoublant, dette d\'UE).';
$string['privacy:metadata:stage_convention_detail:stagetype'] = 'Le type de stage (obligatoire ou complémentaire).';
$string['privacy:metadata:stage_convention_detail:hostservice'] = 'Le service de l\'organisme d\'accueil.';
$string['privacy:metadata:stage_convention_detail:hostlocation'] = 'Le lieu où se déroule le stage.';
$string['privacy:metadata:stage_convention_detail:nightpresence'] = 'Si l\'étudiant est présent la nuit.';
$string['privacy:metadata:stage_convention_detail:sundaypresence'] = 'Si l\'étudiant est présent le dimanche.';
$string['privacy:metadata:stage_convention_detail:holidaypresence'] = 'Si l\'étudiant est présent les jours fériés.';
$string['privacy:metadata:stage_convention_detail:homebased'] = 'Si l\'étudiant travaille à domicile.';
$string['privacy:metadata:stage_convention_detail:othermodality'] = 'Les autres modalités du stage.';
$string['privacy:metadata:stage_convention_detail:hasleave'] = 'Si l\'étudiant a des congés pendant le stage.';
$string['privacy:metadata:stage_convention_detail:leavedays'] = 'Le nombre de jours de congé.';
$string['privacy:metadata:stage_convention_detail:leavemodalities'] = 'Les modalités des congés.';
$string['privacy:metadata:stage_convention_detail:paperrequestedbystudent'] = 'Si l\'étudiant a demandé une convention papier.';
$string['privacy:metadata:stage_convention_detail:paperrequestedbyteacher'] = 'Si l\'enseignant référent a demandé une convention papier.';
$string['stageandconventionpending'] = 'Le stage est enregistré. La demande de convention attend la validation de vos enseignants avant d\'arriver à la DEVE.';
$string['conventionthemevalidatedby'] = 'Validée par l\'enseignant.e responsable de la thématique';
$string['conventionthemevalidatetime'] = 'Date de validation du responsable de thématique';

// Thématiques à organismes proposés : vœux des étudiants et appariement.
$string['placementoffers'] = 'Organismes proposés';
$string['placementintro'] = 'Pour cette thématique, l\'établissement propose une liste d\'organismes d\'accueil. Chaque étudiant classe ses vœux jusqu\'à la date de clôture ; l\'appariement l\'affecte alors à l\'un de ses vœux, dans la limite des places, et sa demande de convention est préremplie avec les coordonnées de l\'organisme.';
$string['placementenabled'] = 'Proposer des organismes aux étudiants (vœux et appariement)';
$string['placementenabled_help'] = 'Si cette case est cochée, les étudiants classent leurs vœux parmi les organismes proposés pour cette thématique, puis sont affectés à l\'un d\'eux. La liste des organismes se gère avec le bouton « Gérer les organismes proposés », une fois la thématique enregistrée.';
$string['placementchoices'] = 'Nombre de vœux à classer';
$string['placementchoices_help'] = 'Nombre d\'organismes que chaque étudiant doit classer par ordre de préférence. S\'il y a moins d\'organismes proposés que ce nombre, l\'étudiant les classe tous.';
$string['placementchoicesinvalid'] = 'Indiquez un nombre de vœux supérieur ou égal à 1.';
$string['placementdeadline'] = 'Clôture des vœux et appariement';
$string['placementdeadline_help'] = 'Jusqu\'à cette date, les étudiants enregistrent et modifient leurs vœux. À cette date, les vœux sont clos et l\'appariement est lancé automatiquement, dans l\'heure qui suit ; chaque étudiant reçoit le résultat par courriel. Sans date, les vœux restent ouverts jusqu\'à ce que la DEVE lance l\'appariement depuis la page « Vœux et appariement ».';
$string['placementofflist'] = 'Autoriser les demandes de convention hors des organismes proposés';
$string['placementofflist_help'] = 'Si cette case est cochée, un étudiant peut tout de même demander une convention pour cette thématique avec un organisme qui n\'est pas dans la liste. Le numéro SIRET de l\'organisme est alors obligatoire, sauf pour un stage à l\'étranger. Si elle est décochée, seul l\'étudiant affecté à un organisme proposé peut déposer une demande ; la DEVE garde la possibilité d\'enregistrer elle-même un stage.';
$string['placementreopen'] = 'Rouvrir les vœux (l\'appariement a déjà eu lieu)';
$string['placementreopen_help'] = 'L\'appariement a déjà été fait pour cette thématique. Cochez cette case et fixez une nouvelle date de clôture pour rouvrir les vœux : les affectations déjà faites sont conservées, et seuls les étudiants sans affectation seront appariés à la nouvelle date, sur les places restantes.';
$string['placementmanageoffers'] = 'Gérer les organismes proposés ({$a})';
$string['placementsavefirst'] = 'Enregistrez la thématique pour pouvoir ajouter ses organismes proposés.';
$string['backtotheme'] = 'Retour à la thématique';
$string['placementdisabledwarning'] = 'Les organismes proposés ne sont pas activés pour cette thématique : les étudiants ne voient pas cette liste. Activez-les dans les paramètres de la thématique.';
$string['placementoffer'] = 'Organisme proposé';
$string['placementaddoffer'] = 'Ajouter un organisme';
$string['placementeditoffer'] = 'Modifier l\'organisme';
$string['placementoffersaved'] = 'Organisme enregistré.';
$string['placementofferdeleted'] = 'Organisme supprimé.';
$string['placementofferdeleteconfirm'] = 'Supprimer « {$a} » des organismes proposés ? Les vœux qui le citent seront retirés.';
$string['placementofferinuse'] = 'Cet organisme ne peut pas être supprimé : des étudiants y sont affectés. Retirez ou déplacez d\'abord leurs affectations.';
$string['placementplaces'] = 'Places';
$string['placementplaces_help'] = 'Nombre d\'étudiants que l\'organisme peut accueillir. L\'appariement n\'y affecte jamais plus d\'étudiants.';
$string['placementplacesinvalid'] = 'Indiquez au moins une place.';
$string['placementofferdescription'] = 'Précisions';
$string['placementofferdescription_help'] = 'Texte montré aux étudiants dans la liste des organismes : activité, période d\'accueil, conditions particulières.';
$string['placementofferprefill'] = 'Ces coordonnées préremplissent la demande de convention de l\'étudiant affecté à l\'organisme. Aucune n\'est obligatoire : ce qui manque sera saisi par l\'étudiant.';
$string['placementoffercountry'] = 'Pays (organisme à l\'étranger)';
$string['placementoffercountry_help'] = 'À renseigner uniquement pour un organisme situé hors de France : le stage de l\'étudiant affecté sera alors enregistré comme stage à l\'étranger.';
$string['placementofferplace'] = 'Lieu';
$string['placementwishcount'] = 'Vœux reçus';
$string['placementfirstwishcount'] = 'Dont premier vœu';
$string['placementassignedcount'] = 'Étudiants affectés';
$string['placementofferssummary'] = '{$a->offers} organisme(s) proposé(s), {$a->places} place(s) au total. {$a->students} étudiant(s) ont enregistré des vœux ; chacun classe {$a->choices} organisme(s).';
$string['placementnooffers'] = 'Aucun organisme n\'est encore proposé pour cette thématique. Ajoutez-en un à la main, importez un classeur Excel ou reprenez les organismes de stages précédents.';
$string['placementimport'] = 'Importer des organismes (Excel)';
$string['placementimport_help'] = 'Importez un classeur Excel (.xlsx) dont la première ligne porte les intitulés des colonnes. Seule la colonne « Organisme » est obligatoire ; l\'ordre des colonnes est libre et le nombre de places vaut 1 par défaut. Un organisme déjà proposé (même SIRET, ou à défaut même nom) est mis à jour par les cellules renseignées de sa ligne, les autres sont ajoutés. Le modèle téléchargeable reprend les organismes déjà proposés.';
$string['placementimporttemplate'] = 'Télécharger le modèle Excel';
$string['placementimporttemplatefile'] = 'organismes_proposes';
$string['placementimportresult'] = '{$a->added} organisme(s) ajouté(s), {$a->updated} mis à jour.';
$string['placementimportnoname'] = 'Colonne « Organisme » introuvable : la première ligne du classeur doit porter les intitulés des colonnes.';
$string['placementimportnonameline'] = 'Ligne {$a->line} : nom de l\'organisme manquant.';
$string['placementimportbadplaces'] = 'Ligne {$a->line} ({$a->name}) : nombre de places illisible (« {$a->value} »).';
$string['placementimportbadsiret'] = 'Ligne {$a->line} ({$a->name}) : numéro SIRET invalide (« {$a->value} »).';
$string['placementimportbademail'] = 'Ligne {$a->line} ({$a->name}) : courriel du tuteur invalide (« {$a->value} »).';
$string['placementcolname'] = 'Organisme';
$string['placementcolplaces'] = 'Places';
$string['placementcoldescription'] = 'Précisions';
$string['placementcoladdress'] = 'Adresse';
$string['placementcolrepresentative'] = 'Représentant';
$string['placementcolrepresentativetitle'] = 'Qualité du représentant';
$string['placementcolservice'] = 'Service';
$string['placementcolphone'] = 'Téléphone';
$string['placementcolemail'] = 'Courriel';
$string['placementcolsiret'] = 'SIRET';
$string['placementcollocation'] = 'Lieu du stage';
$string['placementcolcountry'] = 'Pays';
$string['placementcoltutorname'] = 'Tuteur';
$string['placementcoltutorfunction'] = 'Fonction du tuteur';
$string['placementcoltutorphone'] = 'Téléphone du tuteur';
$string['placementcoltutoremail'] = 'Courriel du tuteur';
$string['placementpick'] = 'Reprendre des stages précédents';
$string['placementpick_help'] = 'Choisissez l\'activité dont reprendre les organismes d\'accueil (cette promotion ou une autre promotion que vous gérez), puis cochez les organismes à proposer. Chaque organisme est repris avec les coordonnées de son stage le plus récent ; vous pourrez ensuite les corriger et ajuster le nombre de places.';
$string['placementpicksource'] = 'Stages de';
$string['placementpickcurrent'] = 'Cette activité';
$string['placementpickallthemes'] = 'Toutes les thématiques';
$string['placementpickshow'] = 'Afficher';
$string['placementpicknone'] = 'Aucun stage enregistré ne correspond à cette sélection.';
$string['placementpickselect'] = 'Proposer';
$string['placementpickselectname'] = 'Proposer {$a}';
$string['placementpickalready'] = 'Déjà proposé';
$string['placementpickcount'] = 'Stages';
$string['placementpicklast'] = 'Dernier stage';
$string['placementpickadd'] = 'Ajouter les organismes cochés';
$string['placementpickresult'] = '{$a->added} organisme(s) ajouté(s), {$a->skipped} déjà proposé(s).';
$string['placementmatching'] = 'Vœux et appariement';
$string['placementstateopen'] = 'Vœux ouverts, sans date de clôture : l\'appariement est à lancer depuis cette page.';
$string['placementstateopenuntil'] = 'Vœux ouverts jusqu\'au {$a} ; l\'appariement sera lancé automatiquement à cette date.';
$string['placementstateclosed'] = 'Vœux clos depuis le {$a} : l\'appariement sera fait au prochain passage de la tâche planifiée, dans l\'heure.';
$string['placementstatematched'] = 'Appariement fait le {$a}.';
$string['placementmatchingsummary'] = '{$a->students} étudiant(s) inscrit(s), dont {$a->withwishes} avec des vœux et {$a->assigned} affecté(s). {$a->places} place(s) proposée(s), {$a->free} libre(s).';
$string['placementmatchexplain'] = '{$a} étudiant(s) ont des vœux et pas encore d\'affectation. L\'appariement les tire au sort ; dans cet ordre, chacun reçoit le mieux classé de ses vœux où il reste une place. Les affectations déjà faites ne sont pas modifiées.';
$string['placementmatchnow'] = 'Lancer l\'appariement maintenant';
$string['placementmatchagain'] = 'Lancer un tour complémentaire';
$string['placementmatchnotify'] = 'Prévenir les étudiants par courriel (envoi dans les minutes qui suivent)';
$string['placementmatchconfirm'] = 'Lancer l\'appariement ? Les vœux seront clos et les étudiants affectés aux organismes.';
$string['placementmatchingdone'] = 'Appariement fait : {$a->assigned} étudiant(s) affecté(s), {$a->unassigned} sans affectation.';
$string['placementmatchingstale'] = 'L\'appariement n\'a pas été lancé : un autre tour a été enregistré depuis l\'affichage de cette page (double clic, ou autre onglet). Vérifiez le résultat ci-dessous avant de lancer un tour complémentaire.';
$string['placementexport'] = 'Exporter les vœux et les affectations';
$string['placementexportfilename'] = 'affectations_{$a}';
$string['placementwishes'] = 'Vœux';
$string['placementassignment'] = 'Organisme attribué';
$string['placementassignmentof'] = 'Organisme attribué à {$a}';
$string['placementsatisfiedwish'] = 'Vœu satisfait';
$string['placementnoassignment'] = 'Aucune affectation';
$string['placementnowishesyet'] = 'Aucun vœu';
$string['placementfreeplaces'] = '{$a->free} place(s) libre(s) sur {$a->places}';
$string['placementsaveassignments'] = 'Enregistrer les affectations';
$string['placementassignmentssaved'] = '{$a} affectation(s) modifiée(s).';
$string['placementofferfull'] = 'cet organisme n\'a plus de place libre.';
$string['placementwishrank'] = 'Vœu n° {$a}';
$string['placementoutsidewishes'] = 'Hors vœux';
$string['placementnotavailable'] = 'Cette thématique ne propose pas d\'organismes.';
$string['placementopen'] = 'Les vœux sont ouverts.';
$string['placementopenuntil'] = 'Les vœux sont ouverts jusqu\'au {$a}.';
$string['placementmatchingrule'] = 'À la clôture, les étudiants sont tirés au sort ; dans cet ordre, chacun reçoit le mieux classé de ses vœux où il reste une place. Classez donc vos vœux selon vos préférences réelles : vous n\'avez rien à gagner à les ordonner autrement.';
$string['placementclosedwaiting'] = 'Les vœux sont clos : l\'appariement est en cours, vous recevrez le résultat par courriel.';
$string['placementassignedto'] = 'Vous êtes affecté(e) à : <strong>{$a->name}</strong> ({$a->rank}).';
$string['placementcompleterequest'] = 'Compléter ma demande de convention';
$string['placementrequestdone'] = 'Demande de convention déposée.';
$string['placementviewoffers'] = 'Voir les organismes proposés';
$string['placementmakewishes'] = 'Classer mes vœux';
$string['placementeditwishes'] = 'Modifier mes vœux';
$string['placementwishessaved'] = '{$a} vœu(x) enregistré(s).';
$string['placementnowishes'] = 'Vous n\'avez pas encore enregistré de vœux.';
$string['placementofflistinfo'] = 'Vous pouvez aussi demander une convention pour cette thématique avec un organisme hors de cette liste : son numéro SIRET est alors obligatoire, sauf pour un stage à l\'étranger.';
$string['placementresultnone'] = 'Aucun organisme ne vous a été attribué : tous vos vœux étaient complets, ou vous n\'en aviez pas enregistré. Contactez la DEVE.';
$string['placementresultnoneofflist'] = 'Aucun organisme ne vous a été attribué : tous vos vœux étaient complets, ou vous n\'en aviez pas enregistré. Vous pouvez demander une convention avec un organisme hors de la liste (numéro SIRET obligatoire, sauf stage à l\'étranger), ou contacter la DEVE.';
$string['placementresultassigned'] = 'Vous êtes affecté(e) à : {$a}.';
$string['placementmywishes'] = 'Mes vœux';
$string['placementwishesexplain'] = 'Classez {$a} organisme(s) différent(s) par ordre de préférence. Vous pouvez modifier vos vœux jusqu\'à leur clôture.';
$string['placementsavewishes'] = 'Enregistrer mes vœux';
$string['placementwithdrawwishes'] = 'Retirer mes vœux';
$string['placementwithdrawconfirm'] = 'Retirer tous vos vœux pour cette thématique ?';
$string['placementwishesrecorded'] = 'Vos vœux sont enregistrés.';
$string['placementwisheswithdrawn'] = 'Vos vœux sont retirés.';
$string['placementwishesclosed'] = 'Les vœux sont clos pour cette thématique.';
$string['placementalreadyassigned'] = 'Vous êtes déjà affecté(e) à un organisme pour cette thématique.';
$string['placementwishesduplicate'] = 'Chaque organisme ne peut figurer qu\'une fois dans vos vœux.';
$string['placementwishesunknown'] = 'Un des organismes choisis n\'est pas proposé pour cette thématique.';
$string['placementwishesincomplete'] = 'Classez le nombre de vœux demandé, sans laisser de rang vide.';
$string['placementofferslist'] = 'Organismes proposés pour cette thématique';
$string['placementnooffersyet'] = 'Aucun organisme n\'est encore proposé pour cette thématique.';
$string['placementnotusable'] = 'Vous n\'avez pas d\'affectation à utiliser pour cette thématique, ou votre demande de convention a déjà été déposée.';
$string['placementprefilled'] = 'Votre demande est préremplie avec les coordonnées de l\'organisme auquel vous êtes affecté(e) : {$a}. Vérifiez-les et complétez le reste du formulaire.';
$string['placementrequired'] = 'Cette thématique passe par les organismes proposés par l\'établissement : la demande de convention se dépose à partir de votre affectation, dans l\'encart « Organismes proposés » de la page de l\'activité.';
$string['placementsiretrequired'] = 'Le numéro SIRET de l\'organisme est obligatoire pour une demande hors des organismes proposés, sauf pour un stage à l\'étranger.';
$string['emailkeyplacementresult'] = 'Résultat de l\'appariement aux organismes proposés (à l\'étudiant)';
$string['placementresultnotifsubject'] = 'Organismes proposés, résultat de votre affectation : {$a}';
$string['placementresultnotifbody'] = "Bonjour {\$a->student},\n\nL'appariement des vœux de la thématique \"{\$a->theme}\" a eu lieu.\n\n{\$a->result}\n\nConsultez le résultat et déposez votre demande de convention :\n{\$a->url}";
$string['taskplacementmatching'] = 'Organismes proposés : relance avant la clôture et appariement des vœux';
$string['privacy:metadata:stage_placement_wish'] = 'Vœux d\'un étudiant parmi les organismes proposés d\'une thématique.';
$string['privacy:metadata:stage_placement_wish:userid'] = 'L\'étudiant qui a émis le vœu.';
$string['privacy:metadata:stage_placement_wish:offerid'] = 'L\'organisme proposé choisi.';
$string['privacy:metadata:stage_placement_wish:wishrank'] = 'Le rang de préférence du vœu.';
$string['privacy:metadata:stage_placement_assign'] = 'Affectation d\'un étudiant à un organisme proposé d\'une thématique.';
$string['privacy:metadata:stage_placement_assign:userid'] = 'L\'étudiant affecté.';
$string['privacy:metadata:stage_placement_assign:offerid'] = 'L\'organisme auquel l\'étudiant est affecté.';
$string['privacy:metadata:stage_placement_assign:wishrank'] = 'Le rang du vœu satisfait.';
$string['privacy:metadata:stage_placement_assign:assignedby'] = 'Le membre de la DEVE qui a décidé l\'affectation, le cas échéant.';
$string['placementassignany'] = 'Affecter hors vœux';
$string['placementassignanybutton'] = 'Affecter';
$string['placementassignmentused'] = 'la demande de convention de l\'étudiant est déjà déposée à partir de cette affectation ; annulez d\'abord le stage.';
$string['placementassignmentsrefused'] = 'Aucune affectation n\'a été modifiée.';
$string['placementstructuremismatch'] = 'Cette demande part de votre affectation : elle doit porter sur l\'organisme qui vous a été attribué, « {$a} ». Pour un autre organisme, déposez une demande ordinaire, si la thématique l\'autorise.';
$string['placementsiretmismatch'] = 'Le numéro SIRET ne correspond pas à celui de l\'organisme qui vous a été attribué ({$a}).';
$string['placementcountryrequired'] = 'Indiquez le pays du stage (hors de France) : sans pays, le numéro SIRET de l\'organisme est obligatoire.';
$string['placementdeadlinepast'] = 'Cette date est déjà passée : l\'appariement serait lancé dans l\'heure, sans vœux. Choisissez une date à venir, ou désactivez la date pour lancer l\'appariement à la main.';
$string['placementplacesbelowassigned'] = '{$a} étudiant(s) sont déjà affectés à cet organisme : indiquez au moins autant de places, ou retirez d\'abord des affectations.';
$string['placementmode'] = 'Règle d\'appariement';
$string['placementmode_help'] = "« Tirage au sort » : les étudiants sont tirés au sort ; dans cet ordre, chacun reçoit le mieux classé de ses vœux où il reste une place. Personne n'a intérêt à classer ses vœux autrement que selon ses préférences, mais un étudiant peut rester sans affectation alors qu'un autre ordre l'aurait placé.\n\n« Le plus d'étudiants placés » : l'appariement retient, parmi toutes les affectations possibles, celle qui place le plus d'étudiants, puis celle qui les place sur leurs meilleurs vœux ; à égalité, le tirage au sort départage. Plus d'étudiants sont placés, mais un étudiant peut avoir intérêt à classer ses vœux de façon stratégique.";
$string['placementmodedraw'] = 'Tirage au sort';
$string['placementmodemaxplaced'] = 'Le plus d\'étudiants placés';
$string['placementmodecurrent'] = 'Règle d\'appariement : {$a}.';
$string['placementmatchingrulemaxplaced'] = 'À la clôture, l\'appariement place le plus d\'étudiants possible, en donnant à chacun le meilleur de ses vœux compatible avec les autres ; le tirage au sort départage les égalités.';
$string['placementcomplementaryround'] = 'Tour complémentaire : seuls les organismes qui ont encore une place libre sont proposés.';
$string['placementwishesmissing'] = 'Vos vœux sont incomplets : la liste des organismes a changé depuis leur enregistrement, ou certains des organismes classés n\'ont plus de place. Classez-en {$a} de plus, sinon l\'appariement ne retiendra que ceux que vous avez déjà classés.';
$string['placementincompletecount'] = '{$a} étudiant(s) ont des vœux incomplets : des organismes ont été ajoutés ou supprimés depuis leur enregistrement, ou ceux qu\'ils ont classés n\'ont plus de place. Ils seront relancés avant la clôture.';
$string['placementofflistdone'] = 'Vous avez déposé une demande de convention pour cette thématique hors des organismes proposés : vous ne participez pas à l\'appariement.';
$string['placementrenounce'] = 'Renoncer à cette affectation';
$string['placementrenounceconfirm'] = 'Renoncer à « {$a} » ? La place sera libérée pour un autre étudiant et vos vœux seront retirés. Ce choix est définitif.';
$string['placementrenounceexplain'] = 'Si vous ne ferez pas ce stage, renoncez à votre affectation : la place sera libérée pour un autre étudiant. Cette thématique n\'admet pas de demande hors des organismes proposés.';
$string['placementrenounceexplainofflist'] = 'Vous avez trouvé un stage ailleurs ? Renoncez d\'abord à votre affectation, puis déposez une demande hors des organismes proposés (numéro SIRET obligatoire, sauf stage à l\'étranger).';
$string['placementrenounced'] = 'Vous avez renoncé à votre affectation ; la place est libérée.';
$string['placementrenouncefirst'] = 'Vous êtes affecté(e) à « {$a} » pour cette thématique. Déposez votre demande à partir de cette affectation, ou renoncez-y d\'abord depuis la page des organismes proposés.';
$string['placementrequestalreadydone'] = 'Votre demande de convention est déjà déposée à partir de cette affectation : vous ne pouvez plus y renoncer. Adressez-vous à la DEVE.';
$string['placementofferstart'] = 'Début de la période d\'accueil';
$string['placementofferstart_help'] = 'Si l\'organisme accueille sur une période imposée, indiquez son début et sa fin : ils sont montrés aux étudiants et préremplissent les dates de la demande de convention de l\'étudiant affecté, qui peut les modifier.';
$string['placementofferend'] = 'Fin de la période d\'accueil';
$string['placementofferperiod'] = 'Période d\'accueil';
$string['placementofferperiodvalue'] = 'du {$a->start} au {$a->end}';
$string['placementofferperiodinvalid'] = 'Indiquez le début et la fin, la fin ne précédant pas le début.';
$string['placementcoldatestart'] = 'Début';
$string['placementcoldateend'] = 'Fin';
$string['placementimportbaddate'] = 'Ligne {$a->line} ({$a->name}) : date illisible (« {$a->value} ») ; écrivez-la jj/mm/aaaa.';
$string['placementimportbadperiod'] = 'Ligne {$a->line} ({$a->name}) : indiquez le début et la fin de la période d\'accueil, la fin ne précédant pas le début.';
$string['placementimportplacesbelow'] = 'Ligne {$a->line} ({$a->name}) : {$a->value} étudiant(s) sont déjà affectés à cet organisme ; indiquez au moins autant de places.';
$string['placementorigin'] = 'Origine de la demande';
$string['placementoriginassigned'] = 'Organisme proposé, attribué à l\'étudiant';
$string['placementoriginmatching'] = 'par l\'appariement';
$string['placementorigindeve'] = 'par la DEVE';
$string['placementoriginofflist'] = 'Hors des organismes proposés (la thématique l\'autorise)';
$string['placementoriginofflistdeve'] = 'Hors des organismes proposés : stage enregistré par la DEVE';
$string['placementoriginnosiret'] = 'non renseigné';
$string['placementoriginabroad'] = 'sans objet, stage à l\'étranger';
$string['placementrounds'] = 'Tours d\'appariement';
$string['placementrounds_help'] = 'Chaque tour est consigné : règle appliquée, graine du tirage au sort, ordre de passage, vœux de chaque étudiant à ce moment, places disponibles et résultat. « Vérifier » rejoue le tour à partir de cette trace et compare le résultat à celui qui a été enregistré ; « Exporter » en donne le détail, pour répondre à un étudiant qui conteste son affectation.';
$string['placementroundrunby'] = 'Lancé par';
$string['placementroundtask'] = 'Tâche planifiée (clôture des vœux)';
$string['placementroundresult'] = 'Résultat';
$string['placementroundcounts'] = '{$a->assigned} affecté(s) sur {$a->candidates}';
$string['placementroundverify'] = 'Vérifier';
$string['placementroundexport'] = 'Exporter';
$string['placementroundfilename'] = 'tirage_{$a}';
$string['placementroundposition'] = 'Rang de passage';
$string['placementroundseed'] = 'Tour du {$a->date}, règle {$a->mode}, graine {$a->seed}';
$string['placementreplayidentical'] = 'Tour du {$a->date} rejoué à partir de sa trace : résultat identique à celui qui a été enregistré.';
$string['placementreplaydifferent'] = 'Tour du {$a->date} rejoué à partir de sa trace : {$a->count} résultat(s) diffèrent de ceux qui ont été enregistrés.';
$string['emailkeyplacementreminder'] = 'Relance avant la clôture des vœux (à l\'étudiant sans vœux complets)';
$string['placementremindernotifsubject'] = 'Organismes proposés : vos vœux sont attendus ({$a})';
$string['placementremindernotifbody'] = "Bonjour {\$a->student},\n\nLes vœux de la thématique \"{\$a->theme}\" seront clos le {\$a->deadline}. Vous n'avez pas encore classé tous vos vœux : sans vœux, l'appariement ne pourra pas vous attribuer d'organisme.\n\nClassez vos vœux ici :\n{\$a->url}";
$string['eventplacementwishessaved'] = 'Vœux enregistrés (organismes proposés)';
$string['eventplacementmatchingrun'] = 'Tour d\'appariement';
$string['eventplacementassignmentchanged'] = 'Affectation modifiée par la DEVE';
$string['eventplacementassignmentrenounced'] = 'Renoncement à une affectation';
$string['eventplacementwishesreopened'] = 'Vœux rouverts';
$string['privacy:metadata:stage_placement_draw'] = 'Place d\'un étudiant dans un tour d\'appariement.';
$string['privacy:metadata:stage_placement_draw:userid'] = 'L\'étudiant.';
$string['privacy:metadata:stage_placement_draw:position'] = 'Son rang de passage tiré au sort.';
$string['privacy:metadata:stage_placement_draw:wishes'] = 'Ses vœux au moment du tour.';
$string['privacy:metadata:stage_placement_draw:offerid'] = 'L\'organisme qui lui a été attribué.';
$string['privacy:metadata:stage_placement_round'] = 'Tour d\'appariement d\'une thématique.';
$string['privacy:metadata:stage_placement_round:runby'] = 'Le membre de la DEVE qui a lancé le tour.';
$string['privacy:metadata:stage_placement_round:timecreated'] = 'La date du tour.';
$string['privacy:metadata:stage_placement_offer'] = 'Un organisme proposé pour une thématique, avec ses coordonnées pour la convention. Il contient des données personnelles de tiers sans compte Moodle (représentant, maître de stage), pas d\'utilisateurs.';
$string['privacy:metadata:stage_placement_offer:representative'] = 'Le nom du représentant de l\'organisme.';
$string['privacy:metadata:stage_placement_offer:representativetitle'] = 'La fonction du représentant de l\'organisme.';
$string['privacy:metadata:stage_placement_offer:phone'] = 'Le téléphone de l\'organisme.';
$string['privacy:metadata:stage_placement_offer:email'] = 'Le courriel de l\'organisme.';
$string['privacy:metadata:stage_placement_offer:address'] = 'L\'adresse postale de l\'organisme.';
$string['privacy:metadata:stage_placement_offer:tutorname'] = 'Le nom du maître de stage.';
$string['privacy:metadata:stage_placement_offer:tutorfunction'] = 'La fonction du maître de stage.';
$string['privacy:metadata:stage_placement_offer:tutorphone'] = 'Le téléphone du maître de stage.';
$string['privacy:metadata:stage_placement_offer:tutoremail'] = 'Le courriel du maître de stage.';

// Signature électronique des conventions par Sign.vet.
$string['conventionestablishmentsignatoryemail'] = 'Courriel de la personne ayant délégation de signature';
$string['conventionestablishmentsignatoryemail_help'] = "Adresse à laquelle la demande de signature électronique de l'établissement est envoyée. Cette "
    . "personne signe en dernier, une fois que toutes les autres parties ont signé, ou en même temps qu'elles si "
    . "le site est réglé ainsi. Obligatoire si les "
    . "conventions sont signées par Sign.vet.";
$string['conventionsignmode'] = 'Signature des conventions';
$string['conventionsignmode_help'] = "« Papier » : la convention est imprimée, signée à la main, puis la DEVE la marque signée en joignant "
    . "éventuellement le scan. « Sign.vet » : la DEVE envoie la convention en signature électronique ; "
    . "chaque partie reçoit une invitation par courriel, l'établissement signe en dernier (ou en même temps "
    . "que les autres, selon le "
    . "réglage du site), et la convention "
    . "signée est récupérée automatiquement avec son fichier de preuve. Le circuit papier reste possible "
    . "convention par convention.";
$string['conventionsignmode_paper'] = 'Papier';
$string['conventionsignmode_signvet'] = 'Signature électronique (Sign.vet)';
$string['conventionsignmodemissingsignatory'] = "La signature électronique demande le nom et le courriel de la personne ayant délégation de signature "
    . "pour l'établissement.";
$string['privacy:metadata:signvet'] = "Si l'établissement a activé la signature électronique des conventions, la convention et les "
    . "coordonnées de ses signataires sont transmises au prestataire Sign.vet.";
$string['privacy:metadata:signvet:document'] = "La convention de stage (PDF), avec les données personnelles qu'elle contient.";
$string['privacy:metadata:signvet:email'] = "L'adresse de courriel de chaque signataire.";
$string['privacy:metadata:signvet:fullname'] = 'Le prénom et le nom de chaque signataire.';
$string['privacy:metadata:signvet:mobile'] = "Le numéro de téléphone du signataire, s'il est connu et au format international.";
$string['privacy:metadata:stage_signvet_request'] = 'Demandes de signature électronique des conventions envoyées à Sign.vet.';
$string['privacy:metadata:stage_signvet_request:createdby'] = 'Le membre de la DEVE qui a envoyé la convention en signature.';
$string['privacy:metadata:stage_signvet_request:entryid'] = 'Le stage dont la convention est signée.';
$string['privacy:metadata:stage_signvet_request:recipients'] = 'Les signataires sollicités : nom, courriel, téléphone, état et motif de refus éventuel.';
$string['privacy:metadata:stage_signvet_request:state'] = "L'état de la demande.";
$string['privacy:metadata:stage_signvet_request:timecreated'] = "La date d'envoi en signature.";
$string['signvetalreadyactive'] = 'Une demande de signature électronique est déjà en cours pour cette convention.';
$string['signvetalreadysigned'] = 'Ce signataire a déjà répondu.';
$string['signvetbadge'] = 'Signature électronique en cours';
$string['signvetbusy'] = 'Cette demande est en cours de traitement. Réessayez dans un instant.';
$string['signvetcancel'] = 'Annuler la demande de signature';
$string['signvetcancelconfirm'] = 'Annuler la demande de signature ? Les signatures déjà apposées sur cette demande sont perdues et les '
    . 'documents sont supprimés chez Sign.vet. Les signataires ne sont pas prévenus.';
$string['signvetcancelled'] = 'La demande de signature a été annulée.';
$string['signveteditblocked'] = "La convention de ce stage est en cours de signature électronique : annulez d'abord la demande de "
    . "signature pour modifier le stage.";
$string['signvetenabled'] = 'Activer la signature électronique Sign.vet';
$string['signvetenabled_desc'] = 'Propose aux activités de faire signer leurs conventions de stage par Sign.vet. Chaque activité '
    . 'choisit ensuite son mode de signature dans le paramétrage de ses conventions.';
$string['signvetenvironment'] = 'Environnement';
$string['signvetenvironment_desc'] = "La préproduction sert aux essais ; les signatures n'y ont pas de valeur.";
$string['signvetenvironment_preprod'] = 'Préproduction (beta-api.sign.vet)';
$string['signvetenvironment_prod'] = 'Production (api.sign.vet)';
$string['signveterrorapi'] = 'Sign.vet a répondu par une erreur ({$a->code}) : {$a->detail}';
$string['signveterrorarchived'] = 'La demande a été signée, mais le délai de 30 jours est dépassé : Sign.vet a supprimé le document '
    . 'signé. Seul le fichier de preuve y reste disponible.';
$string['signveterroremail'] = 'Courriel absent ou invalide : {$a}.';
$string['signveterrorentrychanged'] = "La convention signée a été récupérée, mais la convention n'était plus « éditée » ou le stage était "
    . "annulé : elle n'a pas été marquée signée.";
$string['signveterrorentrygone'] = "Le stage de cette demande n'existe plus.";
$string['signveterrorname'] = 'Nom absent : {$a}.';
$string['signveterrornotpdf'] = "Le document signé rendu par Sign.vet n'est pas un PDF.";
$string['signveterrorproof'] = 'Fichier de preuve non récupéré : {$a}';
$string['signveterrorsigners'] = 'La convention ne peut pas être envoyée en signature : {$a}';
$string['signveterrorsourcemissing'] = 'Le PDF à envoyer est introuvable ou a été modifié.';
$string['signveterrortoobig'] = 'La convention dépasse la taille de 10 Mo acceptée par Sign.vet.';
$string['signvetestablishmentlast'] = 'Signera en dernier';
$string['signvetestablishmentwaiting'] = 'En attente des autres signatures';
$string['signvetfile_envoi'] = 'PDF envoyé';
$string['signvetfile_preuve'] = 'Fichier de preuve';
$string['signvetfile_signe'] = 'PDF signé';
$string['signvetfilemissing'] = "Ce fichier n'est pas disponible.";
$string['signvethistory'] = 'Demandes de signature';
$string['signvetlasterror'] = 'Dernier échec : {$a} — une nouvelle tentative est faite automatiquement.';
$string['signvetnotenabled'] = "La signature électronique des conventions n'est pas activée pour cette activité.";
$string['signvetnothingtoresume'] = "Aucune convention signée par les autres parties n'est en attente de la signature de l'établissement.";
$string['signvetnotifybody'] = "La demande de signature électronique de la convention de {\$a->student} s'est arrêtée.\n\nÉtat : "
    . "{\$a->state}\nMotif : {\$a->reason}\n\nSuivi de la convention : {\$a->url}";
$string['signvetnotifysubject'] = 'Convention de {$a->student} : signature électronique {$a->state}';
$string['signvetnotsent'] = "Cette demande n'est pas en cours chez Sign.vet.";
$string['signvetorderinfo'] = "L'établissement est sollicité en dernier : sa demande de signature part automatiquement quand toutes "
    . "les autres parties ont signé.";
$string['signvetorderinfo_together'] = "Toutes les parties, établissement compris, sont sollicitées en même temps et signent "
    . "dans l'ordre où elles le souhaitent.";
$string['signvetphase'] = 'Étape';
$string['signvetphase_1'] = '1. Parties';
$string['signvetphase_2'] = '2. Établissement';
$string['signvetprogress_done'] = 'Traitement terminé, la page se met à jour…';
$string['signvetprogress_step0'] = 'Création de la demande chez Sign.vet…';
$string['signvetprogress_step1'] = 'Enregistrement des signataires ({$a->done} sur {$a->total})…';
$string['signvetprogress_step2'] = 'Dépôt de la convention à signer…';
$string['signvetprogress_step3'] = 'Envoi des invitations aux signataires…';
$string['signvetprogressinfo'] = "L'opération prend quelques secondes. Vous pouvez quitter cette page : l'envoi se poursuit sans vous, "
    . 'et vous retrouverez ici où il en est.';
$string['signvetprogressnojs'] = "Cette page ne se met pas à jour toute seule dans votre navigateur : utilisez « Actualiser » dans "
    . 'un instant pour voir où en est l\'envoi.';
$string['signvetprogressslow'] = "L'envoi prend plus de temps que prévu. Il se poursuit en arrière-plan : revenez sur cette page "
    . 'dans quelques minutes, ou utilisez « Actualiser ».';
$string['signvetprogresstitle'] = 'Envoi en signature en cours';
$string['signvetpurge'] = 'Supprimer le document chez Sign.vet après récupération';
$string['signvetpurge_desc'] = 'Une fois la convention signée enregistrée dans Moodle, elle est supprimée chez Sign.vet sans '
    . 'attendre les 30 jours de sa suppression automatique. Le fichier de preuve y reste disponible.';
$string['signvetreason'] = 'Motif ou erreur';
$string['signvetsimultaneous'] = 'Solliciter tous les signataires en même temps';
$string['signvetsimultaneous_desc'] = "Si la case est cochée, l'établissement reçoit sa demande de signature en même temps que "
    . "les autres parties, dans une seule demande, et chacun signe quand il le souhaite. Sinon, l'établissement "
    . "n'est sollicité qu'en dernier, une fois toutes les autres signatures réunies. Le réglage vaut pour les "
    . "nouveaux envois ; les demandes déjà parties suivent le circuit avec lequel elles ont été envoyées.";
$string['signvetrecipientstatus_completed'] = 'A signé';
$string['signvetrecipientstatus_created'] = 'À solliciter';
$string['signvetrecipientstatus_in_progress'] = 'Signature en cours';
$string['signvetrecipientstatus_none'] = 'À solliciter';
$string['signvetrecipientstatus_refused'] = 'A refusé';
$string['signvetrecipientstatus_requested'] = "Sollicité, n'a pas encore signé";
$string['signvetrefresh'] = 'Actualiser';
$string['signvetrefreshed'] = "L'état de la demande a été relu chez Sign.vet.";
$string['signvetrelaunch'] = 'Relancer';
$string['signvetrelaunched'] = 'Le signataire a été relancé.';
$string['signvetrelaunchedon'] = 'Relancé le {$a}';
$string['signvetrelaunchtoosoon'] = 'Ce signataire a été relancé il y a moins de 24 heures.';
$string['signvetrole'] = 'Qualité';
$string['signvetrole_establishment'] = 'Établissement (par délégation)';
$string['signvetrole_host'] = "Représentant de l'organisme d'accueil";
$string['signvetrole_referent'] = 'Enseignant référent';
$string['signvetrole_student'] = 'Stagiaire';
$string['signvetrole_tutor'] = 'Maître de stage';
$string['signvetsend'] = 'Envoyer en signature';
$string['signvetsendagain'] = 'Recommencer avec tous les signataires';
$string['signvetsendestablishment'] = "Renvoyer à l'établissement seulement";
$string['signvetsendfailed'] = "L'envoi en signature a échoué : {\$a}";
$string['signvetsendpending'] = "Sign.vet n'a pas pu être joint ({\$a}). L'envoi sera repris automatiquement.";
$string['signvetsent'] = 'La convention a été envoyée en signature : les signataires reçoivent leur invitation par courriel.';
$string['signvetsettings'] = 'Signature électronique des conventions (Sign.vet)';
$string['signvetsettings_desc'] = "Option facultative. Les conventions éditées sont envoyées à Sign.vet, signées par chaque partie "
    . "puis, en dernier, par l'établissement (ou par tous en même temps, selon le réglage ci-dessous) ; "
    . "la convention signée et son fichier de preuve sont récupérés "
    . "et conservés dans Moodle. L'identifiant et le jeton sont fournis par Sign.vet.";
$string['signvetshortcut'] = "Identifiant de l'éditeur (shortcut)";
$string['signvetshortcut_desc'] = "Identifiant fourni par Sign.vet, placé dans l'adresse de chaque appel.";
$string['signvetsignaturetype'] = 'Mode de signature';
$string['signvetsignaturetype_desc'] = 'Mode de signature proposé à chaque signataire.';
$string['signvetsignaturetype_remote'] = 'À distance, par courriel';
$string['signvetsignaturetype_remoteaes'] = "À distance, avec vérification d'identité";
$string['signvetsigners'] = 'Signataires';
$string['signvetstate_cancelled'] = 'annulée';
$string['signvetstate_cancelling'] = 'annulation en cours';
$string['signvetstate_completed'] = 'signée';
$string['signvetstate_expired'] = 'expirée (30 jours sans signature)';
$string['signvetstate_failed'] = 'en erreur';
$string['signvetstate_pending'] = 'envoi en cours';
$string['signvetstate_refused'] = 'refusée';
$string['signvetstate_sent'] = 'envoyée aux signataires';
$string['signvettoken'] = "Jeton d'accès";
$string['signvettoken_desc'] = "Jeton fourni par Sign.vet. Il n'expire pas : en cas de perte ou de divulgation, en demander un "
    . "nouveau.";
$string['signvettransactionname'] = 'Convention de stage - {$a}';
$string['signvetunknownrecipient'] = 'Signataire inconnu de cette demande.';
$string['signvetwebhooksecret'] = 'Secret des notifications';
$string['signvetwebhooksecret_desc'] = "Facultatif. S'il est renseigné, Sign.vet prévient Moodle à chaque signature, à l'adresse {\$a}, en "
    . "présentant ce secret ; le domaine du site doit avoir été communiqué au support de Sign.vet. Sans "
    . "secret, ou si le site n'est pas joignable depuis Internet, l'état des demandes est relu par la tâche "
    . "planifiée.";
$string['tasksignvetsync'] = 'Suivi des conventions en signature chez Sign.vet';
$string['signvetdeposit'] = 'Déposer la convention signée';
$string['signvetgeneratepaper'] = 'Générer la convention avec cadre de signatures';
$string['signvetgeneratepaperinfo'] = 'En cas de difficulté avec la signature électronique, la convention se télécharge avec son '
    . 'cadre de signatures pour être imprimée et signée à la main, sans prévenir l\'étudiant ; la demande en cours n\'est pas '
    . 'annulée.';
$string['signvetdeposit_help'] = 'Voie de secours si la signature électronique ne peut pas aboutir (service indisponible, signataire '
    . 'sans courriel, convention signée sur papier) : déposez le PDF de la convention signée par toutes les '
    . 'parties. La convention est alors considérée comme signée, et ce PDF devient la convention signée du '
    . 'stage.';
$string['signvetdepositcancels'] = "Une demande de signature électronique est en cours pour cette convention : le dépôt l'annulera, et "
    . "les signataires ne pourront plus signer en ligne.";
$string['signvetdepositfile'] = 'Convention signée (PDF)';
$string['signvetdepositfile_help'] = "PDF de la convention signée par toutes les parties. Obligatoire : c'est ce fichier qui vaut "
    . "convention signée.";
$string['signvetdepositinfo'] = 'En cas de difficulté avec la signature électronique : le PDF déposé vaut convention signée, et '
    . 'annule la demande en cours.';
$string['signvetfollow'] = 'Suivre les signatures';
$string['signvetpagetitle'] = 'Suivi des signatures de la convention';
$string['signvetchoiceinfo'] = "Cette activité signe ses conventions par Sign.vet : le bouton de validation choisit le circuit de "
    . "cette convention. « Valider et envoyer en signature électronique » envoie aussitôt la convention aux "
    . "signataires (stagiaire, maître de stage, organisme d'accueil, enseignant référent, puis établissement). "
    . "« Valider en convention papier » n'envoie rien : le PDF se télécharge avec son cadre de signatures, à "
    . "imprimer et faire signer à la main.";
$string['signvetinvalidtoken'] = "Ce lien de suivi n'est pas valide ou n'est plus actif.";
$string['signvetnorequest'] = "Cette convention n'a pas été envoyée en signature électronique.";
$string['signvetstatusfor'] = "Convention de stage de {\$a->student} - {\$a->structure}";
$string['signvetstatushelp'] = "Chaque signataire signe depuis l'invitation que Sign.vet lui a envoyée par courriel. Cette page ne "
    . "fait qu'indiquer où en sont les signatures.";
$string['signvetsummary_running'] = "La convention est en cours de signature.";
$string['signvetsummary_signed'] = "La convention est signée par toutes les parties.";
$string['signvetsummary_stopped'] = "La signature électronique de cette convention s'est arrêtée (demande {\$a}). La scolarité reprend le "
    . "dossier.";
$string['signvettutorbody'] = "Bonjour,\n\nLa convention de stage de {\$a->student} ({\$a->stage}) vient d'être envoyée en "
    . "signature électronique. Vous recevez par ailleurs, du service Sign.vet, un courriel vous invitant à "
    . "la signer.\n\nVous pouvez suivre où en sont les signatures de toutes les parties à cette adresse "
    . ":\n{\$a->url}\n\nCette page est en consultation seule.";
$string['signvettutorsubject'] = "Convention de stage de {\$a->student} : suivi des signatures";
$string['saveandrequestconvention'] = 'Enregistrer et demander la convention';
$string['signvetmobile'] = "Mobile (SMS)";
$string['signvetmobileinfo'] = "Le code de signature n'est envoyé par SMS qu'à un numéro confirmé comme mobile dans la demande de "
    . "convention (case « Ce numéro est un mobile ») et de forme reconnue : mobile français (06, 07, "
    . "outre-mer compris) ou mobile étranger saisi avec son indicatif (+32..., 0041...). Sans téléphone, "
    . "sans confirmation ou avec une ligne fixe, le signataire signe par courriel seul ; corrigez la "
    . "demande de convention avant l'envoi si besoin.";
$string['signvetnomobile'] = "Courriel seul";
$string['phonecountry'] = "Indicatif du pays";
$string['phonecountryemailonly'] = " : signature par courriel seul";
$string['phonecountryfrance'] = "France (+33), ou indicatif saisi dans le numéro";
$string['phoneismobile'] = "Ce numéro est un mobile";
$string['phonemobileinfo'] = "Signature électronique : le code de signature est envoyé par SMS. Pour chaque téléphone ci-dessous, "
    . "choisissez l'indicatif du pays et cochez « Ce numéro est un mobile » seulement s'il s'agit bien d'un "
    . "mobile. Sans cette confirmation (pas de mobile, ligne fixe), la personne signera par courriel seul.";
$string['phonenotmobile'] = "Ce numéro n'est pas reconnu comme un mobile du pays indiqué. Vérifiez le numéro et l'indicatif "
    . "du pays (le numéro peut aussi être saisi avec son indicatif : +32..., 0041...) ou décochez la "
    . "case : la personne signera alors par courriel seul.";
$string['signvetvalidatesend'] = 'Valider et envoyer en signature électronique';
$string['signvetvalidatepaper'] = 'Valider en convention papier';
$string['conventionpaperrequestsignvet'] = 'Convention papier (un signataire ne peut pas signer en ligne)';
$string['conventionpaperrequestsignvet_help'] = "Par défaut, la convention se signe en ligne : chaque signataire reçoit de "
    . "Sign.vet une invitation par courriel. Ne cochez que si l'un d'eux ne peut pas signer en ligne : la scolarité "
    . "éditera alors un exemplaire à imprimer, avec un cadre de signatures à remplir à la main.";
$string['conventionrejectreason'] = 'Motif du refus : {$a}';
$string['conventionfixrequest'] = 'Corriger la demande de convention';
$string['conventionremindersituation_none'] = "Vous n'avez pas encore déposé votre demande de convention : faites-le au "
    . "plus vite, depuis le lien ci-dessous.";
$string['conventionremindersituation_rejected'] = "Votre demande de convention a été refusée : corrigez-la et déposez-la "
    . "de nouveau au plus vite, depuis le lien ci-dessous.";
$string['conventionremindersituation_teacherpending'] = "Votre demande attend la validation de votre enseignant : "
    . "relancez-le, ou prévenez la scolarité.";
$string['conventionremindersituation_requested'] = "Votre demande est entre les mains de la scolarité, qui doit éditer la "
    . "convention : contactez-la.";
$string['conventionremindersituation_edited'] = "Votre convention est éditée et reste à signer : si vous l'avez reçue à "
    . "faire signer, rapportez-la signée à la scolarité ; sinon, contactez la scolarité.";
$string['conventionremindersituation_sending'] = "Votre convention est en cours d'envoi en signature électronique : "
    . "surveillez votre messagerie, et contactez la scolarité si l'invitation à signer ne vous parvient pas.";
$string['conventionremindersituation_signing'] = "Votre convention est en signature électronique et n'a pas encore été "
    . "signée par : {\$a}. Signez-la si vous ne l'avez pas fait (courriel de Sign.vet), et prévenez les autres "
    . "signataires : ils viennent d'être relancés par courriel. L'établissement signe en dernier, une fois les "
    . "autres signatures réunies.";
$string['conventionremindersituation_signingtogether'] = "Votre convention est en signature électronique et n'a pas encore "
    . "été signée par : {\$a}. Signez-la si vous ne l'avez pas fait (courriel de Sign.vet), et prévenez les autres "
    . "signataires : ils viennent d'être relancés par courriel.";
$string['selfevalquestionnaire'] = 'Auto-évaluation';
$string['selfevalfinal'] = "L'envoi de l'auto-évaluation est définitif : vous ne pourrez plus la modifier, ni les jours "
    . "effectifs. En cas d'erreur, seule la scolarité peut rouvrir la saisie.";
$string['selfevalfinalnotended'] = "Votre stage se termine le {\$a}. Vous pouvez dès maintenant enregistrer vos jours "
    . "effectifs, mais n'envoyez l'auto-évaluation qu'une fois le stage terminé : l'envoi est définitif, vous ne "
    . "pourrez plus la modifier, ni les jours effectifs.";
$string['selfevalsubmit'] = 'Envoyer mon auto-évaluation';
$string['selfevalsubmitconfirm'] = "Envoyer l'auto-évaluation ? Elle ne sera plus modifiable.";
$string['emailkeysignerrelaunched'] = "Signataire relancé par la scolarité (à l'étudiant)";
$string['signerrelaunchednotifsubject'] = 'Convention de stage : un signataire a été relancé - {$a}';
$string['signerrelaunchednotifbody'] = "Bonjour {\$a->student},\n\nLa convention de votre stage \"{\$a->theme}\" attend "
    . "encore une signature. La scolarité vient de relancer par courriel : {\$a->signer}.\n\nVous pouvez appuyer "
    . "cette relance auprès de la personne concernée, et suivre les signatures ici :\n{\$a->url}";
$string['signvetrelaunchedstudenttold'] = "Le signataire a été relancé, et l'étudiant en a été prévenu par courriel.";
$string['phoneneedscountry'] = "Stage à l'étranger : indiquez le pays de ce numéro dans la liste, ou saisissez-le avec son "
    . "indicatif (+41..., +31...). Sans cela, il serait lu comme un numéro français.";
$string['privacy:metadata:stage_signvet_request:lasterror'] = "Le motif de l'arrêt d'une demande, dont le motif de refus donné par un signataire.";
$string['signvetcancelqueued'] = "La demande est en cours de lecture chez Sign.vet : son annulation est enregistrée et sera faite dans "
    . "quelques instants.";
$string['signvetfetchproof'] = 'Redemander la preuve';
$string['signvetparentstale'] = "Le stage a été modifié depuis que les autres parties ont signé : leur signature porte sur l'ancienne "
    . "convention, qui ne peut plus être soumise à l'établissement. Renvoyez la convention à tous les signataires.";
$string['signvetwebhooksecrettooshort'] = 'Le secret doit compter au moins {$a} caractères, choisis au hasard.';
$string['transfersignvetactive'] = '{$a} stage(s) de cet étudiant ont une convention en cours de signature électronique. Attendez la fin des signatures ou annulez la demande avant le transfert.';
$string['conventionsigneddeposited'] = 'La convention signée a été déposée.';
$string['timezonewarning'] = "Fuseau horaire des utilisateurs";
$string['timezonewarning_desc'] = "Le fuseau horaire n'est pas imposé sur ce site. Les dates de stage sont enregistrées à minuit du fuseau de la personne qui les saisit : un étudiant ou un agent dont le compte est réglé sur un autre fuseau peut voir un stage commencer ou finir un jour plus tôt ou plus tard, et les durées changer d'un jour. Réglez « Imposer le fuseau horaire » (Administration du site > Lieu > Réglages du lieu) sur le fuseau de l'établissement.";
