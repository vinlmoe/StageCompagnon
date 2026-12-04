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
 * Privacy provider for mod_stage.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_stage\privacy;

use context;
use context_module;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Fournisseur de données personnelles de mod_stage.
 *
 * Un utilisateur apparaît ici sous deux rôles bien distincts, qui n'appellent pas le même
 * traitement à la suppression :
 *
 * - **l'étudiant**, propriétaire de la saisie (stage_entry.userid) : toutes ses données de stage
 *   lui sont rattachées, et la suppression les efface intégralement (stages, auto-évaluation,
 *   évaluations enseignant et maître de stage, détail de convention, périodes, jours ouvrés,
 *   réponses aux questionnaires et à la check-list des prérequis, convention signée et rapport de
 *   stage) ;
 * - **le personnel** (enseignant référent, responsable de thématique, DEVE), simplement *cité*
 *   dans la saisie d'un étudiant : sa suppression ne doit pas emporter le stage de l'étudiant,
 *   qui ne lui appartient pas. Seules les références à son compte sont dissociées : son
 *   appréciation, ses commentaires, les dates de validation et de signature, les motifs de refus
 *   et d'annulation et ses réponses au questionnaire de l'enseignant font partie du dossier de
 *   l'étudiant et y restent, sans plus désigner son compte.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Décrit les données personnelles stockées par le plugin.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('stage_entry', [
            'userid' => 'privacy:metadata:stage_entry:userid',
            'themeid' => 'privacy:metadata:stage_entry:themeid',
            'studyyear' => 'privacy:metadata:stage_entry:studyyear',
            'structure' => 'privacy:metadata:stage_entry:structure',
            'country' => 'privacy:metadata:stage_entry:country',
            'datestart' => 'privacy:metadata:stage_entry:datestart',
            'dateend' => 'privacy:metadata:stage_entry:dateend',
            'status' => 'privacy:metadata:stage_entry:status',
            'studentselfeval' => 'privacy:metadata:stage_entry:studentselfeval',
            'teacherid' => 'privacy:metadata:stage_entry:teacherid',
            'teachereval' => 'privacy:metadata:stage_entry:teachereval',
            'tutoreval' => 'privacy:metadata:stage_entry:tutoreval',
            'tutorrequesttime' => 'privacy:metadata:stage_entry:tutorrequesttime',
            'tutorrequestfailtime' => 'privacy:metadata:stage_entry:tutorrequestfailtime',
            'deveuserid' => 'privacy:metadata:stage_entry:deveuserid',
            'devecomment' => 'privacy:metadata:stage_entry:devecomment',
            'conventionstatus' => 'privacy:metadata:stage_entry:conventionstatus',
            'cancelcomment' => 'privacy:metadata:stage_entry:cancelcomment',
            'conventionrejectedby' => 'privacy:metadata:stage_entry:conventionrejectedby',
            'conventionrejectcomment' => 'privacy:metadata:stage_entry:conventionrejectcomment',
            'conventionteachervalidatedby' => 'privacy:metadata:stage_entry:conventionteachervalidatedby',
            'conventionthemevalidatedby' => 'privacy:metadata:stage_entry:conventionthemevalidatedby',
            'conventioneditedby' => 'privacy:metadata:stage_entry:conventioneditedby',
            'conventionsignedby' => 'privacy:metadata:stage_entry:conventionsignedby',
            'cancelledby' => 'privacy:metadata:stage_entry:cancelledby',
            'tutortoken' => 'privacy:metadata:stage_entry:tutortoken',
            'timecreated' => 'privacy:metadata:stage_entry:timecreated',
            'abroad' => 'privacy:metadata:stage_entry:abroad',
            'declaredduration' => 'privacy:metadata:stage_entry:declaredduration',
            'retainedduration' => 'privacy:metadata:stage_entry:retainedduration',
            'teachertime' => 'privacy:metadata:stage_entry:teachertime',
            'tutortime' => 'privacy:metadata:stage_entry:tutortime',
            'tutorbypassed' => 'privacy:metadata:stage_entry:tutorbypassed',
            'devetime' => 'privacy:metadata:stage_entry:devetime',
            'conventionrequesttime' => 'privacy:metadata:stage_entry:conventionrequesttime',
            'conventionrejecttime' => 'privacy:metadata:stage_entry:conventionrejecttime',
            'conventionteachervalidatetime' => 'privacy:metadata:stage_entry:conventionteachervalidatetime',
            'conventionthemevalidatetime' => 'privacy:metadata:stage_entry:conventionthemevalidatetime',
            'conventionedittime' => 'privacy:metadata:stage_entry:conventionedittime',
            'conventionsigntime' => 'privacy:metadata:stage_entry:conventionsigntime',
            'conventionremindertime' => 'privacy:metadata:stage_entry:conventionremindertime',
            'canceltime' => 'privacy:metadata:stage_entry:canceltime',
            'timemodified' => 'privacy:metadata:stage_entry:timemodified',
        ], 'privacy:metadata:stage_entry');

        $collection->add_database_table('stage_convention_detail', [
            'studentbirthdate' => 'privacy:metadata:stage_convention_detail:studentbirthdate',
            'studentaddress' => 'privacy:metadata:stage_convention_detail:studentaddress',
            'studentphone' => 'privacy:metadata:stage_convention_detail:studentphone',
            'referentteacherid' => 'privacy:metadata:stage_convention_detail:referentteacherid',
            'tutorname' => 'privacy:metadata:stage_convention_detail:tutorname',
            'tutorfunction' => 'privacy:metadata:stage_convention_detail:tutorfunction',
            'tutorphone' => 'privacy:metadata:stage_convention_detail:tutorphone',
            'tutoremail' => 'privacy:metadata:stage_convention_detail:tutoremail',
            'gratificationamount' => 'privacy:metadata:stage_convention_detail:gratificationamount',
            'hostrepresentative' => 'privacy:metadata:stage_convention_detail:hostrepresentative',
            'hostrepresentativetitle' => 'privacy:metadata:stage_convention_detail:hostrepresentativetitle',
            'hostphone' => 'privacy:metadata:stage_convention_detail:hostphone',
            'hostemail' => 'privacy:metadata:stage_convention_detail:hostemail',
            'hostaddress' => 'privacy:metadata:stage_convention_detail:hostaddress',
            'siret' => 'privacy:metadata:stage_convention_detail:siret',
            'yearsituation' => 'privacy:metadata:stage_convention_detail:yearsituation',
            'stagetype' => 'privacy:metadata:stage_convention_detail:stagetype',
            'hostservice' => 'privacy:metadata:stage_convention_detail:hostservice',
            'hostlocation' => 'privacy:metadata:stage_convention_detail:hostlocation',
            'nightpresence' => 'privacy:metadata:stage_convention_detail:nightpresence',
            'sundaypresence' => 'privacy:metadata:stage_convention_detail:sundaypresence',
            'holidaypresence' => 'privacy:metadata:stage_convention_detail:holidaypresence',
            'homebased' => 'privacy:metadata:stage_convention_detail:homebased',
            'othermodality' => 'privacy:metadata:stage_convention_detail:othermodality',
            'hasleave' => 'privacy:metadata:stage_convention_detail:hasleave',
            'leavedays' => 'privacy:metadata:stage_convention_detail:leavedays',
            'leavemodalities' => 'privacy:metadata:stage_convention_detail:leavemodalities',
            'paperrequestedbystudent' => 'privacy:metadata:stage_convention_detail:paperrequestedbystudent',
            'paperrequestedbyteacher' => 'privacy:metadata:stage_convention_detail:paperrequestedbyteacher',
        ], 'privacy:metadata:stage_convention_detail');

        // Organismes proposés : leurs coordonnées (représentant, maître de stage) sont celles de
        // tiers sans compte Moodle. Aucune ne se rattache à un utilisateur : rien à exporter ni à
        // effacer pour un utilisateur, la table est déclarée pour le registre.
        $collection->add_database_table('stage_placement_offer', [
            'representative' => 'privacy:metadata:stage_placement_offer:representative',
            'representativetitle' => 'privacy:metadata:stage_placement_offer:representativetitle',
            'phone' => 'privacy:metadata:stage_placement_offer:phone',
            'email' => 'privacy:metadata:stage_placement_offer:email',
            'address' => 'privacy:metadata:stage_placement_offer:address',
            'tutorname' => 'privacy:metadata:stage_placement_offer:tutorname',
            'tutorfunction' => 'privacy:metadata:stage_placement_offer:tutorfunction',
            'tutorphone' => 'privacy:metadata:stage_placement_offer:tutorphone',
            'tutoremail' => 'privacy:metadata:stage_placement_offer:tutoremail',
        ], 'privacy:metadata:stage_placement_offer');

        $collection->add_database_table('stage_entry_period', [
            'datestart' => 'privacy:metadata:stage_entry_period:datestart',
            'dateend' => 'privacy:metadata:stage_entry_period:dateend',
        ], 'privacy:metadata:stage_entry_period');

        $collection->add_database_table('stage_entry_workday', [
            'workdate' => 'privacy:metadata:stage_entry_workday:workdate',
        ], 'privacy:metadata:stage_entry_workday');

        $collection->add_database_table('stage_answer', [
            'questionid' => 'privacy:metadata:stage_answer:questionid',
            'answertext' => 'privacy:metadata:stage_answer:answertext',
        ], 'privacy:metadata:stage_answer');

        $collection->add_database_table('stage_entry_checklist', [
            'itemid' => 'privacy:metadata:stage_entry_checklist:itemid',
            'checked' => 'privacy:metadata:stage_entry_checklist:checked',
            'explanation' => 'privacy:metadata:stage_entry_checklist:explanation',
        ], 'privacy:metadata:stage_entry_checklist');

        $collection->add_database_table('stage_entry_teacher', [
            'studentid' => 'privacy:metadata:stage_entry_teacher:studentid',
            'teacherid' => 'privacy:metadata:stage_entry_teacher:teacherid',
        ], 'privacy:metadata:stage_entry_teacher');

        $collection->add_database_table('stage_placement_wish', [
            'userid' => 'privacy:metadata:stage_placement_wish:userid',
            'offerid' => 'privacy:metadata:stage_placement_wish:offerid',
            'wishrank' => 'privacy:metadata:stage_placement_wish:wishrank',
        ], 'privacy:metadata:stage_placement_wish');

        $collection->add_database_table('stage_placement_assign', [
            'userid' => 'privacy:metadata:stage_placement_assign:userid',
            'offerid' => 'privacy:metadata:stage_placement_assign:offerid',
            'wishrank' => 'privacy:metadata:stage_placement_assign:wishrank',
            'assignedby' => 'privacy:metadata:stage_placement_assign:assignedby',
        ], 'privacy:metadata:stage_placement_assign');

        $collection->add_database_table('stage_placement_draw', [
            'userid' => 'privacy:metadata:stage_placement_draw:userid',
            'position' => 'privacy:metadata:stage_placement_draw:position',
            'wishes' => 'privacy:metadata:stage_placement_draw:wishes',
            'offerid' => 'privacy:metadata:stage_placement_draw:offerid',
        ], 'privacy:metadata:stage_placement_draw');

        $collection->add_database_table('stage_placement_round', [
            'runby' => 'privacy:metadata:stage_placement_round:runby',
            'timecreated' => 'privacy:metadata:stage_placement_round:timecreated',
        ], 'privacy:metadata:stage_placement_round');

        $collection->add_database_table('stage_study_mobility', [
            'userid' => 'privacy:metadata:stage_study_mobility:userid',
            'location' => 'privacy:metadata:stage_study_mobility:location',
            'validatedby' => 'privacy:metadata:stage_study_mobility:validatedby',
            'timemodified' => 'privacy:metadata:stage_study_mobility:timemodified',
        ], 'privacy:metadata:stage_study_mobility');

        $collection->add_database_table('stage_theme_teacher', [
            'themeid' => 'privacy:metadata:stage_theme_teacher:themeid',
            'teacherid' => 'privacy:metadata:stage_theme_teacher:teacherid',
        ], 'privacy:metadata:stage_theme_teacher');

        $collection->add_database_table('stage_signvet_request', [
            'entryid' => 'privacy:metadata:stage_signvet_request:entryid',
            'recipients' => 'privacy:metadata:stage_signvet_request:recipients',
            'state' => 'privacy:metadata:stage_signvet_request:state',
            'lasterror' => 'privacy:metadata:stage_signvet_request:lasterror',
            'createdby' => 'privacy:metadata:stage_signvet_request:createdby',
            'timecreated' => 'privacy:metadata:stage_signvet_request:timecreated',
        ], 'privacy:metadata:stage_signvet_request');

        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');

        // Signature électronique des conventions, si l'établissement l'a activée : la convention
        // et les coordonnées de ses signataires sont transmises au prestataire Sign.vet.
        $collection->add_external_location_link('signvet', [
            'document' => 'privacy:metadata:signvet:document',
            'fullname' => 'privacy:metadata:signvet:fullname',
            'email' => 'privacy:metadata:signvet:email',
            'mobile' => 'privacy:metadata:signvet:mobile',
        ], 'privacy:metadata:signvet');

        // Invitation du maître de stage, qui n'a pas de compte : son adresse, le nom de l'étudiant et
        // le lien à jeton partent hors de Moodle, par courriel.
        $collection->add_external_location_link('tutor_email', [
            'fullname' => 'privacy:metadata:tutor_email:fullname',
            'tutoremail' => 'privacy:metadata:tutor_email:tutoremail',
            'url' => 'privacy:metadata:tutor_email:url',
        ], 'privacy:metadata:tutor_email');

        return $collection;
    }

    /**
     * Contextes dans lesquels l'utilisateur donné a des données.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $params = [
            'modname' => 'stage',
            'contextlevel' => CONTEXT_MODULE,
            'studentid' => $userid,
            'teacherid' => $userid,
            'deveuserid' => $userid,
            'validatedby' => $userid,
            'themevalidatedby' => $userid,
            'editedby' => $userid,
            'signedby' => $userid,
            'rejectedby' => $userid,
            'cancelledby' => $userid,
        ];

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {stage} s ON s.id = cm.instance
                  JOIN {stage_entry} e ON e.stageid = s.id
                 WHERE e.userid = :studentid
                    OR e.teacherid = :teacherid
                    OR e.deveuserid = :deveuserid
                    OR e.conventionteachervalidatedby = :validatedby
                    OR e.conventionthemevalidatedby = :themevalidatedby
                    OR e.conventioneditedby = :editedby
                    OR e.conventionsignedby = :signedby
                    OR e.conventionrejectedby = :rejectedby
                    OR e.cancelledby = :cancelledby";
        $contextlist->add_from_sql($sql, $params);

        // Attributions de référent et responsabilités de thématique : elles existent même sans
        // aucune saisie de stage, et doivent donc être cherchées séparément.
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {stage} s ON s.id = cm.instance
                  JOIN {stage_entry_teacher} et ON et.stageid = s.id
                 WHERE et.studentid = :studentid OR et.teacherid = :teacherid";
        $contextlist->add_from_sql($sql, [
            'modname' => 'stage',
            'contextlevel' => CONTEXT_MODULE,
            'studentid' => $userid,
            'teacherid' => $userid,
        ]);

        // Membre de la DEVE qui a envoyé une convention en signature électronique.
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {stage_entry} e ON e.stageid = cm.instance
                  JOIN {stage_signvet_request} sr ON sr.entryid = e.id
                 WHERE sr.createdby = :createdby";
        $contextlist->add_from_sql($sql, ['modname' => 'stage', 'contextlevel' => CONTEXT_MODULE, 'createdby' => $userid]);

        // Mobilité d'études validée par la DEVE, qui peut exister sans aucune saisie de stage.
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {stage} s ON s.id = cm.instance
                  JOIN {stage_study_mobility} sm ON sm.stageid = s.id
                 WHERE sm.userid = :studentid OR sm.validatedby = :validatedby";
        $contextlist->add_from_sql($sql, [
            'modname' => 'stage',
            'contextlevel' => CONTEXT_MODULE,
            'studentid' => $userid,
            'validatedby' => $userid,
        ]);

        // Vœux et affectation à un organisme proposé : ils existent avant toute saisie de stage. Le
        // membre de la DEVE qui a décidé une affectation y est cité.
        $placementtables = [
            'stage_placement_wish' => 'pl.userid = :studentid',
            'stage_placement_assign' => 'pl.userid = :studentid OR pl.assignedby = :assignedby',
        ];
        foreach ($placementtables as $table => $where) {
            $sql = "SELECT ctx.id
                      FROM {context} ctx
                      JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                      JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                      JOIN {stage} s ON s.id = cm.instance
                      JOIN {stage_theme} t ON t.stageid = s.id
                      JOIN {{$table}} pl ON pl.themeid = t.id
                     WHERE $where";
            $contextlist->add_from_sql($sql, [
                'modname' => 'stage',
                'contextlevel' => CONTEXT_MODULE,
                'studentid' => $userid,
            ] + ($table === 'stage_placement_assign' ? ['assignedby' => $userid] : []));
        }

        // Place de l'étudiant dans la trace d'un tour d'appariement, et membre de la DEVE qui a lancé
        // le tour.
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {stage} s ON s.id = cm.instance
                  JOIN {stage_theme} t ON t.stageid = s.id
                  JOIN {stage_placement_round} r ON r.themeid = t.id
             LEFT JOIN {stage_placement_draw} d ON d.roundid = r.id AND d.userid = :studentid
                 WHERE d.id IS NOT NULL OR r.runby = :runby";
        $contextlist->add_from_sql($sql, [
            'modname' => 'stage',
            'contextlevel' => CONTEXT_MODULE,
            'studentid' => $userid,
            'runby' => $userid,
        ]);

        // Enseignant nommé référent sur une convention : il peut n'avoir ni attribution ni
        // évaluation dans l'activité, et doit pourtant y être retrouvé.
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {stage} s ON s.id = cm.instance
                  JOIN {stage_entry} e ON e.stageid = s.id
                  JOIN {stage_convention_detail} d ON d.entryid = e.id
                 WHERE d.referentteacherid = :referentid";
        $contextlist->add_from_sql($sql, [
            'modname' => 'stage',
            'contextlevel' => CONTEXT_MODULE,
            'referentid' => $userid,
        ]);

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {stage} s ON s.id = cm.instance
                  JOIN {stage_theme} t ON t.stageid = s.id
                  JOIN {stage_theme_teacher} tt ON tt.themeid = t.id
                 WHERE tt.teacherid = :teacherid";
        $contextlist->add_from_sql($sql, [
            'modname' => 'stage',
            'contextlevel' => CONTEXT_MODULE,
            'teacherid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Utilisateurs ayant des données dans le contexte donné.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof context_module) {
            return;
        }

        $params = ['instanceid' => $context->instanceid, 'modname' => 'stage'];

        foreach (
            ['userid', 'teacherid', 'deveuserid', 'conventionteachervalidatedby', 'conventionthemevalidatedby',
                'conventioneditedby', 'conventionsignedby', 'conventionrejectedby', 'cancelledby'] as $field
        ) {
            $userlist->add_from_sql($field, "SELECT e.$field
                                               FROM {course_modules} cm
                                               JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                                               JOIN {stage} s ON s.id = cm.instance
                                               JOIN {stage_entry} e ON e.stageid = s.id
                                              WHERE cm.id = :instanceid", $params);
        }

        $userlist->add_from_sql('createdby', "SELECT sr.createdby
                                                FROM {course_modules} cm
                                                JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                                                JOIN {stage_entry} e ON e.stageid = cm.instance
                                                JOIN {stage_signvet_request} sr ON sr.entryid = e.id
                                               WHERE cm.id = :instanceid", $params);

        foreach (['studentid', 'teacherid'] as $field) {
            $userlist->add_from_sql($field, "SELECT et.$field
                                               FROM {course_modules} cm
                                               JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                                               JOIN {stage} s ON s.id = cm.instance
                                               JOIN {stage_entry_teacher} et ON et.stageid = s.id
                                              WHERE cm.id = :instanceid", $params);
        }

        foreach (['userid', 'validatedby'] as $field) {
            $userlist->add_from_sql($field, "SELECT sm.$field
                                               FROM {course_modules} cm
                                               JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                                               JOIN {stage} s ON s.id = cm.instance
                                               JOIN {stage_study_mobility} sm ON sm.stageid = s.id
                                              WHERE cm.id = :instanceid", $params);
        }

        $placementfields = ['stage_placement_wish' => ['userid'], 'stage_placement_assign' => ['userid', 'assignedby']];
        foreach ($placementfields as $table => $fields) {
            foreach ($fields as $field) {
                $userlist->add_from_sql($field, "SELECT pl.$field
                                                   FROM {course_modules} cm
                                                   JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                                                   JOIN {stage} s ON s.id = cm.instance
                                                   JOIN {stage_theme} t ON t.stageid = s.id
                                                   JOIN {{$table}} pl ON pl.themeid = t.id
                                                  WHERE cm.id = :instanceid", $params);
            }
        }
        $roundsql = "FROM {course_modules} cm
                     JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                     JOIN {stage} s ON s.id = cm.instance
                     JOIN {stage_theme} t ON t.stageid = s.id
                     JOIN {stage_placement_round} r ON r.themeid = t.id";
        $userlist->add_from_sql('userid', "SELECT d.userid $roundsql
                                             JOIN {stage_placement_draw} d ON d.roundid = r.id
                                            WHERE cm.id = :instanceid", $params);
        $userlist->add_from_sql('runby', "SELECT r.runby $roundsql WHERE cm.id = :instanceid", $params);

        $userlist->add_from_sql('referentteacherid', "SELECT d.referentteacherid
                                                       FROM {course_modules} cm
                                                       JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                                                       JOIN {stage} s ON s.id = cm.instance
                                                       JOIN {stage_entry} e ON e.stageid = s.id
                                                       JOIN {stage_convention_detail} d ON d.entryid = e.id
                                                      WHERE cm.id = :instanceid", $params);

        $userlist->add_from_sql('teacherid', "SELECT tt.teacherid
                                                FROM {course_modules} cm
                                                JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                                                JOIN {stage} s ON s.id = cm.instance
                                                JOIN {stage_theme} t ON t.stageid = s.id
                                                JOIN {stage_theme_teacher} tt ON tt.themeid = t.id
                                               WHERE cm.id = :instanceid", $params);
    }

    /**
     * Exporte les données de l'utilisateur pour les contextes approuvés.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('stage', $context->instanceid, 0, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }

            $entries = $DB->get_records(
                'stage_entry',
                ['stageid' => $cm->instance, 'userid' => $user->id],
                'datestart ASC'
            );
            foreach ($entries as $entry) {
                $subcontext = [get_string('mystages', 'mod_stage'), (string) $entry->id];

                $data = (object) [
                    'studyyear' => $entry->studyyear,
                    'structure' => $entry->structure,
                    'country' => $entry->country,
                    'datestart' => $entry->datestart ? transform::datetime($entry->datestart) : null,
                    'dateend' => $entry->dateend ? transform::datetime($entry->dateend) : null,
                    'declaredduration' => $entry->declaredduration,
                    'retainedduration' => $entry->retainedduration,
                    'status' => stage_status_label($entry->status),
                    'studentselfeval' => $entry->studentselfeval,
                    'teachereval' => $entry->teachereval,
                    'tutoreval' => $entry->tutoreval,
                    'tutorrequesttime' => $entry->tutorrequesttime ? transform::datetime($entry->tutorrequesttime) : null,
                    'tutorrequestfailtime' => $entry->tutorrequestfailtime
                        ? transform::datetime($entry->tutorrequestfailtime) : null,
                    'devecomment' => $entry->devecomment,
                    'conventionstatus' => stage_convention_status_label($entry->conventionstatus),
                    'conventionrejectcomment' => $entry->conventionrejectcomment,
                    'conventionrequesttime' => $entry->conventionrequesttime
                        ? transform::datetime($entry->conventionrequesttime) : null,
                    'conventionsigntime' => $entry->conventionsigntime ? transform::datetime($entry->conventionsigntime) : null,
                    'abroad' => transform::yesno($entry->abroad),
                    'teachertime' => $entry->teachertime ? transform::datetime($entry->teachertime) : null,
                    'tutortime' => $entry->tutortime ? transform::datetime($entry->tutortime) : null,
                    'tutorbypassed' => transform::yesno($entry->tutorbypassed),
                    'devetime' => $entry->devetime ? transform::datetime($entry->devetime) : null,
                    'cancelcomment' => $entry->cancelcomment,
                    'conventionrejecttime' => $entry->conventionrejecttime
                        ? transform::datetime($entry->conventionrejecttime) : null,
                    'conventionteachervalidatetime' => $entry->conventionteachervalidatetime
                        ? transform::datetime($entry->conventionteachervalidatetime) : null,
                    'conventionthemevalidatetime' => $entry->conventionthemevalidatetime
                        ? transform::datetime($entry->conventionthemevalidatetime) : null,
                    'conventionedittime' => $entry->conventionedittime ? transform::datetime($entry->conventionedittime) : null,
                    'conventionremindertime' => $entry->conventionremindertime
                        ? transform::datetime($entry->conventionremindertime) : null,
                    'canceltime' => $entry->canceltime ? transform::datetime($entry->canceltime) : null,
                    'timecreated' => transform::datetime($entry->timecreated),
                    'timemodified' => $entry->timemodified ? transform::datetime($entry->timemodified) : null,
                ];
                writer::with_context($context)->export_data($subcontext, $data);

                $detail = $DB->get_record('stage_convention_detail', ['entryid' => $entry->id]);
                if ($detail) {
                    unset($detail->id, $detail->entryid);
                    // Un tiers : son nom, pas son identifiant interne.
                    if (!empty($detail->referentteacherid)) {
                        $referent = \core_user::get_user($detail->referentteacherid);
                        $detail->referentteacher = $referent ? fullname($referent) : '';
                    }
                    unset($detail->referentteacherid);
                    // Dates lisibles, pas des horodatages bruts.
                    $detail->studentbirthdate = $detail->studentbirthdate ? transform::date($detail->studentbirthdate) : null;
                    $detail->timecreated = $detail->timecreated ? transform::datetime($detail->timecreated) : null;
                    $detail->timemodified = $detail->timemodified ? transform::datetime($detail->timemodified) : null;
                    writer::with_context($context)->export_data(
                        array_merge($subcontext, [get_string('conventiondetails', 'mod_stage')]),
                        $detail
                    );
                }

                $periods = $DB->get_records('stage_entry_period', ['entryid' => $entry->id], 'datestart ASC');
                if ($periods) {
                    $rows = array_map(function ($period) {
                        return (object) [
                            'datestart' => transform::datetime($period->datestart),
                            'dateend' => transform::datetime($period->dateend),
                        ];
                    }, array_values($periods));
                    writer::with_context($context)->export_data(
                        array_merge($subcontext, [get_string('periods', 'mod_stage')]),
                        (object) ['periods' => $rows]
                    );
                }

                $workdays = stage_get_entry_workdays($entry->id);
                if ($workdays) {
                    writer::with_context($context)->export_data(
                        array_merge($subcontext, [get_string('workdays', 'mod_stage')]),
                        (object) ['workdays' => array_map(fn($day) => transform::date($day), $workdays)]
                    );
                }

                $answers = $DB->get_records('stage_answer', ['entryid' => $entry->id]);
                if ($answers) {
                    $rows = [];
                    foreach ($answers as $answer) {
                        $question = $DB->get_record('stage_question', ['id' => $answer->questionid]);
                        $rows[] = (object) [
                            'question' => $question ? $question->name : '',
                            'answer' => $question ? stage_format_answer($question, $answer->answertext) : $answer->answertext,
                        ];
                    }
                    writer::with_context($context)->export_data(
                        array_merge($subcontext, [get_string('answers', 'mod_stage')]),
                        (object) ['answers' => $rows]
                    );
                }

                $checklist = stage_get_entry_checklist($entry->id);
                if ($checklist) {
                    $rows = [];
                    foreach ($checklist as $itemid => $answer) {
                        $item = $DB->get_record('stage_theme_checklist', ['id' => $itemid]);
                        $rows[] = (object) [
                            'objective' => $item ? $item->name : '',
                            'checked' => transform::yesno($answer->checked),
                            'explanation' => $answer->explanation,
                        ];
                    }
                    writer::with_context($context)->export_data(
                        array_merge($subcontext, [get_string('themechecklist', 'mod_stage')]),
                        (object) ['checklist' => $rows]
                    );
                }

                // Signature électronique : les demandes et l'avancement de chaque signataire, comme sur
                // la page de suivi de l'étudiant (ni adresse, ni téléphone des autres signataires).
                $signrequests = [];
                foreach (\mod_stage\local\signvet\manager::requests((int) $entry->id) as $signrequest) {
                    $signers = [];
                    foreach (\mod_stage\local\signvet\manager::recipients($signrequest) as $recipient) {
                        $signers[] = (object) [
                            'roles' => implode(', ', array_map(
                                fn($role) => get_string('signvetrole_' . $role, 'mod_stage'),
                                $recipient['roles']
                            )),
                            'name' => trim($recipient['firstname'] . ' ' . $recipient['lastname']),
                            'status' => $recipient['status'],
                            'statustime' => !empty($recipient['statustime']) ? transform::datetime($recipient['statustime']) : null,
                        ];
                    }
                    $signrequests[] = (object) [
                        'phase' => get_string('signvetphase_' . (int) $signrequest->phase, 'mod_stage'),
                        'state' => get_string('signvetstate_' . $signrequest->state, 'mod_stage'),
                        'timecreated' => transform::datetime($signrequest->timecreated),
                        'timecompleted' => $signrequest->timecompleted ? transform::datetime($signrequest->timecompleted) : null,
                        'signers' => $signers,
                    ];
                }
                if ($signrequests) {
                    writer::with_context($context)->export_data(
                        array_merge($subcontext, [get_string('signvetpagetitle', 'mod_stage')]),
                        (object) ['requests' => $signrequests]
                    );
                }

                // Le fichier de preuve de Sign.vet n'est pas exporté : il décrit aussi les autres
                // signataires (adresse, téléphone, trace de leur signature), et les pages du module
                // le réservent à la DEVE.
                $entryareas = ['signedconvention', STAGE_REPORT_FILEAREA, STAGE_SIGNVET_DOCUMENT_FILEAREA];
                foreach ($entryareas as $filearea) {
                    writer::with_context($context)->export_area_files($subcontext, 'mod_stage', $filearea, $entry->id);
                }
            }

            $studymobility = $DB->get_record('stage_study_mobility', ['stageid' => $cm->instance, 'userid' => $user->id]);
            if ($studymobility) {
                writer::with_context($context)->export_data([get_string('studymobility', 'mod_stage')], (object) [
                    'location' => $studymobility->location,
                    'timemodified' => transform::datetime($studymobility->timemodified),
                ]);
            }

            // Vœux et affectation à un organisme proposé, par thématique.
            $placements = [];
            foreach (stage_get_themes($cm->instance) as $theme) {
                $offers = stage_placement_get_offers($theme->id);
                $offername = fn($offerid) => isset($offers[$offerid]) ? stage_plain_string($offers[$offerid]->name) : '';
                $wishes = array_map($offername, stage_placement_get_wishes($theme->id, $user->id));
                $assignment = stage_placement_get_assignment($theme->id, $user->id);
                if ($wishes || $assignment) {
                    $placements[] = [
                        'theme' => stage_plain_string($theme->name),
                        'wishes' => $wishes,
                        'assignment' => $assignment ? $offername($assignment->offerid) : '',
                        'wishrank' => $assignment ? (int) $assignment->wishrank : null,
                    ];
                }
            }
            if ($placements) {
                writer::with_context($context)->export_data([get_string('placementoffers', 'mod_stage')], (object) [
                    'placements' => $placements,
                ]);
            }

            // Place de l'étudiant dans chaque tour d'appariement : rang de passage, vœux à ce moment,
            // organisme attribué.
            $draws = $DB->get_records_sql(
                "SELECT d.id, t.name AS theme, r.mode, r.timecreated, d.position, d.wishes, o.name AS offer, d.wishrank
                   FROM {stage_placement_draw} d
                   JOIN {stage_placement_round} r ON r.id = d.roundid
                   JOIN {stage_theme} t ON t.id = r.themeid
              LEFT JOIN {stage_placement_offer} o ON o.id = d.offerid
                  WHERE t.stageid = :stageid AND d.userid = :userid
               ORDER BY r.timecreated, d.id",
                ['stageid' => $cm->instance, 'userid' => $user->id]
            );
            if ($draws) {
                writer::with_context($context)->export_data([get_string('placementrounds', 'mod_stage')], (object) [
                    'rounds' => array_values(array_map(fn($row) => [
                        'theme' => stage_plain_string($row->theme),
                        'mode' => $row->mode,
                        'date' => transform::datetime($row->timecreated),
                        'position' => (int) $row->position,
                        'wishes' => (string) $row->wishes,
                        'assignment' => $row->offer !== null ? stage_plain_string($row->offer) : '',
                        'wishrank' => (int) $row->wishrank,
                    ], $draws)),
                ]);
            }

            // Affectations décidées par l'utilisateur en tant que membre de la DEVE : sa décision lui
            // appartient, pas l'identité de l'étudiant affecté.
            $decided = $DB->get_records_sql(
                "SELECT a.id, t.name AS theme, o.name AS offer, a.timemodified
                   FROM {stage_placement_assign} a
                   JOIN {stage_theme} t ON t.id = a.themeid
                   JOIN {stage_placement_offer} o ON o.id = a.offerid
                  WHERE t.stageid = :stageid AND a.assignedby = :userid
               ORDER BY a.timemodified, a.id",
                ['stageid' => $cm->instance, 'userid' => $user->id]
            );
            if ($decided) {
                writer::with_context($context)->export_data([get_string('placementassignment', 'mod_stage')], (object) [
                    'decidedassignments' => array_values(array_map(fn($row) => [
                        'theme' => stage_plain_string($row->theme),
                        'offer' => stage_plain_string($row->offer),
                        'timemodified' => transform::datetime($row->timemodified),
                    ], $decided)),
                ]);
            }

            // Enseignants référents attribués à l'étudiant.
            $teachers = stage_get_student_teachers($cm->instance, $user->id);
            if ($teachers) {
                writer::with_context($context)->export_data([get_string('referentteachers', 'mod_stage')], (object) [
                    'teachers' => array_values(array_map('fullname', $teachers)),
                ]);
            }

            // Stages d'autres étudiants dans lesquels l'utilisateur intervient comme personnel :
            // les données exportées sont les siennes (ce qu'il a rédigé, ce qu'il a validé), pas
            // le dossier de l'étudiant, qui relève de l'export de ce dernier.
            self::export_staff_data($context, $cm, $user->id);
        }
    }

    /**
     * Exporte, pour un membre du personnel, sa propre intervention dans les stages d'autrui :
     * l'appréciation qu'il a rédigée et les étapes du circuit qu'il a franchies.
     *
     * @param context_module $context
     * @param stdClass $cm
     * @param int $userid
     * @return void
     */
    protected static function export_staff_data(context_module $context, $cm, int $userid) {
        global $DB;

        $sql = "SELECT *
                  FROM {stage_entry}
                 WHERE stageid = :stageid
                   AND userid <> :self
                   AND (teacherid = :teacherid
                        OR deveuserid = :deveuserid
                        OR conventionteachervalidatedby = :validatedby
                        OR conventionthemevalidatedby = :themevalidatedby
                        OR conventioneditedby = :editedby
                        OR conventionsignedby = :signedby
                        OR conventionrejectedby = :rejectedby
                        OR cancelledby = :cancelledby
                        OR id IN (SELECT d.entryid
                                    FROM {stage_convention_detail} d
                                   WHERE d.referentteacherid = :referentid))
              ORDER BY datestart ASC";
        $entries = $DB->get_records_sql($sql, [
            'stageid' => $cm->instance,
            'self' => $userid,
            'teacherid' => $userid,
            'deveuserid' => $userid,
            'validatedby' => $userid,
            'themevalidatedby' => $userid,
            'editedby' => $userid,
            'signedby' => $userid,
            'rejectedby' => $userid,
            'cancelledby' => $userid,
            'referentid' => $userid,
        ]);
        $referententryids = [];
        if ($entries) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_keys($entries), SQL_PARAMS_NAMED);
            $referententryids = array_flip($DB->get_fieldset_select(
                'stage_convention_detail',
                'entryid',
                "referentteacherid = :referentid AND entryid $insql",
                array_merge(['referentid' => $userid], $inparams)
            ));
        }

        foreach ($entries as $entry) {
            // L'étudiant a pu être supprimé entre-temps : get_user() renvoie alors false, que
            // fullname() n'accepte pas.
            $student = \core_user::get_user($entry->userid);
            $data = (object) [
                'student' => $student ? fullname($student) : '',
                'datestart' => $entry->datestart ? transform::datetime($entry->datestart) : null,
                'dateend' => $entry->dateend ? transform::datetime($entry->dateend) : null,
                'issupervisingteacher' => transform::yesno((int) $entry->teacherid === $userid),
                'isconventionreferent' => transform::yesno(isset($referententryids[$entry->id])),
                'teachereval' => ((int) $entry->teacherid === $userid) ? $entry->teachereval : null,
                'devecomment' => ((int) $entry->deveuserid === $userid) ? $entry->devecomment : null,
                'conventionrejectcomment' => ((int) $entry->conventionrejectedby === $userid)
                    ? $entry->conventionrejectcomment : null,
                'cancelcomment' => ((int) $entry->cancelledby === $userid) ? $entry->cancelcomment : null,
            ];
            writer::with_context($context)->export_data(
                [get_string('supervisedstages', 'mod_stage'), (string) $entry->id],
                $data
            );
        }

        // Étudiants dont il est l'enseignant référent, thématiques dont il est responsable et
        // mobilités d'études qu'il a validées.
        $students = $DB->get_records_sql(
            "SELECT u.*
               FROM {stage_entry_teacher} et
               JOIN {user} u ON u.id = et.studentid
              WHERE et.stageid = :stageid AND et.teacherid = :teacherid
           ORDER BY u.lastname, u.firstname",
            ['stageid' => $cm->instance, 'teacherid' => $userid]
        );
        $themes = $DB->get_records_sql(
            "SELECT t.id, t.name
               FROM {stage_theme_teacher} tt
               JOIN {stage_theme} t ON t.id = tt.themeid
              WHERE t.stageid = :stageid AND tt.teacherid = :teacherid
           ORDER BY t.name",
            ['stageid' => $cm->instance, 'teacherid' => $userid]
        );
        $mobilities = $DB->get_records_select(
            'stage_study_mobility',
            'stageid = :stageid AND validatedby = :validatedby AND userid <> :self',
            ['stageid' => $cm->instance, 'validatedby' => $userid, 'self' => $userid],
            'id',
            'id, userid, location'
        );
        if ($students || $themes || $mobilities) {
            writer::with_context($context)->export_data([get_string('supervisedstages', 'mod_stage')], (object) [
                'assignedstudents' => array_values(array_map('fullname', $students)),
                'themesinchargeof' => array_values(array_map(fn($theme) => format_string($theme->name), $themes)),
                'validatedstudymobilities' => array_values(array_map(function ($mobility) {
                    $student = \core_user::get_user($mobility->userid);
                    return (object) ['student' => $student ? fullname($student) : '', 'location' => $mobility->location];
                }, $mobilities)),
            ]);
        }
    }

    /**
     * Supprime les données de tous les utilisateurs du contexte donné.
     *
     * @param context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        global $DB;

        if (!$context instanceof context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('stage', $context->instanceid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return;
        }

        stage_delete_entries($DB->get_fieldset_select('stage_entry', 'id', 'stageid = ?', [$cm->instance]), $context);
        $DB->delete_records('stage_entry_teacher', ['stageid' => $cm->instance]);
        $DB->delete_records('stage_study_mobility', ['stageid' => $cm->instance]);
        // Vœux et affectations de tous les étudiants ; les organismes proposés, eux, restent.
        stage_placement_reset_userdata($cm->instance);

        $themeids = $DB->get_fieldset_select('stage_theme', 'id', 'stageid = ?', [$cm->instance]);
        if ($themeids) {
            [$insql, $inparams] = $DB->get_in_or_equal($themeids);
            $DB->delete_records_select('stage_theme_teacher', "themeid $insql", $inparams);
        }
    }

    /**
     * Supprime les données d'un utilisateur dans les contextes approuvés.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_module) {
                self::delete_data_for_users_in_context($context, [$userid]);
            }
        }
    }

    /**
     * Supprime les données des utilisateurs listés dans un contexte.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof context_module) {
            self::delete_data_for_users_in_context($context, $userlist->get_userids());
        }
    }

    /**
     * Traitement commun aux deux suppressions ciblées.
     *
     * Les utilisateurs sont traités selon le rôle sous lequel ils apparaissent, et un même
     * utilisateur peut relever des deux : ses propres stages sont supprimés en tant qu'étudiant,
     * et il est par ailleurs dissocié des stages d'autrui où il n'est que cité.
     *
     * @param context_module $context
     * @param int[] $userids
     * @return void
     */
    protected static function delete_data_for_users_in_context(context_module $context, array $userids) {
        global $DB;

        $userids = array_values(array_filter(array_unique(array_map('intval', $userids))));
        if (empty($userids)) {
            return;
        }
        // Par paquets : une suppression approuvée pour tout un cours passe toute la promotion, et
        // la même liste figure deux fois dans une requête (voir plus bas), au-delà de la limite de
        // paramètres de MSSQL et d'Oracle.
        if (count($userids) > STAGE_SQL_CHUNK / 2) {
            foreach (array_chunk($userids, STAGE_SQL_CHUNK / 2) as $chunk) {
                self::delete_data_for_users_in_context($context, $chunk);
            }
            return;
        }
        $cm = get_coursemodule_from_id('stage', $context->instanceid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return;
        }

        [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
        // Un paramètre nommé ne peut pas apparaître deux fois dans une même requête : la clause
        // sur stage_entry_teacher, qui teste la même liste sur deux colonnes, a besoin d'un second
        // jeu de paramètres portant un autre préfixe.
        [$usersql2, $userparams2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u2');
        $params = array_merge(['stageid' => $cm->instance], $userparams);

        // 1. En tant qu'étudiant : suppression intégrale des stages et de tout ce qui en dépend
        // (évaluations, détail de convention, périodes, jours ouvrés, réponses, fichiers).
        $entryids = $DB->get_fieldset_select(
            'stage_entry',
            'id',
            "stageid = :stageid AND userid $usersql",
            $params
        );
        stage_delete_entries($entryids, $context);

        // Attributions de référent, que l'utilisateur y figure comme étudiant ou comme référent.
        $DB->delete_records_select(
            'stage_entry_teacher',
            "stageid = :stageid AND (studentid $usersql OR teacherid $usersql2)",
            array_merge(['stageid' => $cm->instance], $userparams, $userparams2)
        );

        // Mobilité d'études de l'étudiant ; la DEVE qui l'a validée en est seulement dissociée.
        $DB->delete_records_select('stage_study_mobility', "stageid = :stageid AND userid $usersql", $params);
        $DB->set_field_select('stage_study_mobility', 'validatedby', null, "stageid = :stageid AND validatedby $usersql", $params);

        // Vœux et affectation à un organisme proposé de l'étudiant ; le membre de la DEVE qui a décidé
        // l'affectation d'un autre étudiant en est seulement dissocié.
        stage_placement_delete_users_data($cm->instance, $userids);
        $DB->set_field_select(
            'stage_placement_assign',
            'assignedby',
            null,
            "themeid IN (SELECT id FROM {stage_theme} WHERE stageid = :stageid) AND assignedby $usersql",
            $params
        );
        $DB->set_field_select(
            'stage_placement_round',
            'runby',
            null,
            "themeid IN (SELECT id FROM {stage_theme} WHERE stageid = :stageid) AND runby $usersql",
            $params
        );

        // 2. En tant que personnel cité dans le stage d'un autre étudiant : le stage appartient à
        // cet étudiant et doit survivre, seule la référence au compte supprimé saute. Appréciation,
        // commentaires, dates de validation et de signature, motifs de refus et d'annulation, et
        // réponses au questionnaire de l'enseignant restent au dossier de l'étudiant : les effacer
        // retirerait une partie de son parcours (un stage « validé par la DEVE » sans date ni
        // évaluation). Les colonnes de référence sont toutes nullable, la dissociation est propre.
        $staffcolumns = [
            'teacherid', 'deveuserid', 'conventionteachervalidatedby', 'conventionthemevalidatedby',
            'conventioneditedby', 'conventionsignedby', 'conventionrejectedby', 'cancelledby',
        ];
        foreach ($staffcolumns as $column) {
            $DB->execute(
                "UPDATE {stage_entry} SET $column = NULL, timemodified = :now WHERE stageid = :stageid AND $column $usersql",
                array_merge($params, ['now' => time()])
            );
        }

        // Demandes de signature électronique des stages d'autrui. Le membre de la DEVE qui a envoyé
        // la convention est dissocié (la colonne n'admet pas la valeur nulle : 0, « personne »).
        // L'enseignant référent y figure aussi comme signataire, par son nom et son adresse : ils
        // sont effacés, sa qualité et la date de sa signature restant au dossier de l'étudiant.
        $emails = array_map(
            fn($email) => \core_text::strtolower(trim((string) $email)),
            $DB->get_fieldset_select('user', 'email', "id $usersql", $userparams)
        );
        $signrequests = $DB->get_records_sql(
            "SELECT sr.id, sr.recipients, sr.createdby, e.userid
               FROM {stage_signvet_request} sr
               JOIN {stage_entry} e ON e.id = sr.entryid
              WHERE e.stageid = :stageid",
            ['stageid' => $cm->instance]
        );
        foreach ($signrequests as $signrequest) {
            if (in_array((int) $signrequest->userid, $userids, true)) {
                // Stage d'un utilisateur effacé : supprimé avec ses demandes, plus haut.
                continue;
            }
            $update = [];
            if (in_array((int) $signrequest->createdby, $userids, true)) {
                $update['createdby'] = 0;
            }
            $recipients = json_decode((string) $signrequest->recipients, true);
            $changed = false;
            foreach (is_array($recipients) ? $recipients : [] as $index => $recipient) {
                if (
                    in_array('referent', $recipient['roles'] ?? [], true)
                        && in_array(\core_text::strtolower(trim((string) ($recipient['email'] ?? ''))), $emails, true)
                ) {
                    $recipients[$index] = array_merge($recipient, [
                        'firstname' => '', 'lastname' => '', 'email' => '', 'mobile' => '', 'refusal' => '',
                    ]);
                    $changed = true;
                }
            }
            if ($changed) {
                $update['recipients'] = json_encode($recipients);
            }
            if ($update) {
                $DB->update_record('stage_signvet_request', (object) (['id' => $signrequest->id] + $update));
            }
        }

        // Référent nommé dans le détail de convention : même raisonnement.
        $sql = "UPDATE {stage_convention_detail}
                   SET referentteacherid = NULL
                 WHERE referentteacherid $usersql
                   AND entryid IN (SELECT id FROM {stage_entry} WHERE stageid = :stageid)";
        $DB->execute($sql, $params);

        // Responsabilité de thématique : un simple rattachement, supprimé.
        $themeids = $DB->get_fieldset_select('stage_theme', 'id', 'stageid = ?', [$cm->instance]);
        if ($themeids) {
            [$themesql, $themeparams] = $DB->get_in_or_equal($themeids, SQL_PARAMS_NAMED, 'th');
            $DB->delete_records_select(
                'stage_theme_teacher',
                "themeid $themesql AND teacherid $usersql",
                array_merge($themeparams, $userparams)
            );
        }
    }
}
