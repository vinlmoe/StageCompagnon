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
 * Fonctions métier internes pour mod_stagesynthesis.
 *
 * @package   mod_stagesynthesis
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/stagesynthesis/lib.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Rend, pour les utilisateurs qui ont le droit de les modifier, le rappel du nombre d'activités
 * liées et le lien vers leur gestion : affiché identiquement en tête de dashboard.php et
 * entries.php, factorisé ici pour que les deux ne divergent pas.
 *
 * @param stdClass $stagesynthesis
 * @param stdClass $cm
 * @param context $context
 * @return string HTML, ou '' si l'utilisateur n'a pas la capacité de gérer les liens.
 */
function stagesynthesis_render_managelinks_notice(stdClass $stagesynthesis, stdClass $cm, context $context) {
    if (!has_capability('mod/stagesynthesis:managelinks', $context)) {
        return '';
    }

    $links = stagesynthesis_get_links($stagesynthesis->id);
    return html_writer::div(
        get_string('linkedcount', 'mod_stagesynthesis', count($links)) . ' ' .
        html_writer::link(
            new moodle_url('/mod/stagesynthesis/administration.php', ['id' => $cm->id]),
            get_string('managelinks', 'mod_stagesynthesis')
        ),
        'mb-3'
    );
}

/**
 * Liste des course-modules d'activités "Gestion des stages" actuellement liées à une instance de
 * Suivi des stages, dans l'ordre où ils ont été ajoutés.
 *
 * @param int $synthesisid
 * @return array cmid => stdClass{linkid, stagecmid, coursename, stagename, visible}
 */
function stagesynthesis_get_links($synthesisid) {
    global $DB;

    $sql = "SELECT l.id AS linkid, l.stagecmid, cm.visible, s.name AS stagename, c.id AS courseid,
                   c.fullname AS coursename, c.visible AS coursevisible
              FROM {stagesynthesis_link} l
              JOIN {course_modules} cm ON cm.id = l.stagecmid AND cm.deletioninprogress = 0
              JOIN {modules} m ON m.id = cm.module AND m.name = 'stage'
              JOIN {stage} s ON s.id = cm.instance
              JOIN {course} c ON c.id = cm.course
             WHERE l.synthesisid = :synthesisid
          ORDER BY c.fullname ASC, s.name ASC";

    $rows = $DB->get_records_sql($sql, ['synthesisid' => $synthesisid]);

    $links = [];
    foreach ($rows as $row) {
        $links[(int) $row->stagecmid] = $row;
    }
    return $links;
}

/**
 * Liste des activités "Gestion des stages" que l'utilisateur donné a le droit de lier, pour le
 * formulaire d'administration des liens : uniquement celles où il a lui-même un rôle de gestion
 * (mod/stage:manageteachers, déjà requis pour attribuer des référents dans l'activité d'origine),
 * pour ne jamais exposer les noms de cours/activités d'une promotion à laquelle il n'a par
 * ailleurs aucun accès. Inclut les activités masquées et celles dans des cours masqués parmi ces
 * dernières : c'est justement ce qui permet d'exclure explicitement une promotion qui n'est plus
 * suivie plutôt que de devoir supprimer son activité d'origine.
 *
 * @param int $userid
 * @return array cmid => stdClass{stagecmid, coursename, stagename, visible, coursevisible}
 */
function stagesynthesis_get_available_stage_activities($userid) {
    global $DB;

    $sql = "SELECT cm.id AS stagecmid, cm.visible, s.name AS stagename, c.id AS courseid,
                   c.fullname AS coursename, c.visible AS coursevisible
              FROM {course_modules} cm
              JOIN {modules} m ON m.id = cm.module AND m.name = 'stage'
              JOIN {stage} s ON s.id = cm.instance
              JOIN {course} c ON c.id = cm.course
             WHERE cm.deletioninprogress = 0
          ORDER BY c.fullname ASC, s.name ASC";

    $candidates = $DB->get_records_sql($sql);

    $available = [];
    foreach ($candidates as $candidate) {
        $modcontext = context_module::instance($candidate->stagecmid, IGNORE_MISSING);
        if ($modcontext && has_capability('mod/stage:manageteachers', $modcontext, $userid)) {
            $available[(int) $candidate->stagecmid] = $candidate;
        }
    }
    return $available;
}

/**
 * Remplace la liste des activités "Gestion des stages" liées à une instance de Suivi des stages.
 *
 * @param int $synthesisid
 * @param int[] $stagecmids
 * @return void
 */
function stagesynthesis_set_links($synthesisid, array $stagecmids) {
    global $DB;

    $stagecmids = array_filter(array_unique(array_map('intval', $stagecmids)));

    // Suppression et réinsertion ensemble : une erreur en cours de route laisse les liens
    // précédents en place au lieu de vider la liste.
    $transaction = $DB->start_delegated_transaction();
    $DB->delete_records('stagesynthesis_link', ['synthesisid' => $synthesisid]);

    $now = time();
    foreach ($stagecmids as $stagecmid) {
        $DB->insert_record('stagesynthesis_link', (object) [
            'synthesisid' => $synthesisid,
            'stagecmid' => $stagecmid,
            'timecreated' => $now,
        ]);
    }
    $transaction->allow_commit();
}

/**
 * Détermine, pour l'utilisateur donné, le sous-ensemble des activités liées sur lesquelles il est
 * effectivement enseignant référent d'au moins un étudiant : une activité liée n'entre dans le
 * périmètre que si l'utilisateur a toujours la capacité mod/stage:evaluateteacher sur l'instance
 * d'origine (retrait de rôle, promotion archivée...), qu'il peut toujours y accéder (inscription
 * active, activité visible pour lui) et qu'au moins un étudiant lui est attribué.
 * La synthèse ne fait ainsi que refléter les droits déjà accordés dans chaque cours, elle n'en
 * accorde aucun de plus.
 *
 * @param int $synthesisid
 * @param int $userid
 * @return array stagecmid => stdClass{cm, context, stage, assignedids, coursename, stagename}
 */
function stagesynthesis_get_active_links($synthesisid, $userid) {
    global $DB;

    $active = [];
    foreach (stagesynthesis_get_links($synthesisid) as $stagecmid => $link) {
        if (!$link->visible || !$link->coursevisible) {
            continue;
        }

        try {
            $cm = get_coursemodule_from_id('stage', $stagecmid, 0, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }
            $context = context_module::instance($cm->id);
        } catch (Exception $e) {
            // Lien orphelin (contexte manquant/corrompu...) : ignoré plutôt que de faire échouer
            // toute la synthèse pour les autres activités liées, saines.
            continue;
        }

        if (!has_capability('mod/stage:evaluateteacher', $context, $userid)) {
            continue;
        }
        // La capacité seule ne suffit pas : une inscription suspendue ou expirée garde ses rôles.
        // L'activité doit rester accessible comme elle le serait à la source (require_login()) :
        // accès au cours, puis visibilité de l'activité pour l'utilisateur (restrictions d'accès
        // comprises).
        try {
            $course = get_course($cm->course);
            if (!can_access_course($course, $userid, '', true)) {
                continue;
            }
            $modinfo = get_fast_modinfo($course, $userid);
            if (!$modinfo->get_cm($cm->id)->uservisible) {
                continue;
            }
        } catch (Exception $e) {
            continue;
        }

        $stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);
        $assignedids = array_keys(stage_get_assigned_students($stage->id, $userid));
        if (empty($assignedids)) {
            continue;
        }

        $active[$stagecmid] = (object) [
            'cm' => $cm,
            'context' => $context,
            'stage' => $stage,
            'assignedids' => $assignedids,
            'coursename' => $link->coursename,
            'stagename' => $link->stagename,
            'themes' => stage_get_themes($stage->id),
        ];
    }
    return $active;
}

/**
 * Thématiques proposées dans le filtre, toutes activités actives confondues : chaque thématique
 * est propre à une instance mod_stage, donc identifiée dans le filtre par la paire
 * "stagecmid-themeid" (deux instances peuvent avoir un même id de thématique sans rapport entre
 * elles) et étiquetée avec son cours pour rester compréhensible dans une liste combinée.
 *
 * @param array $activelinks Voir stagesynthesis_get_active_links().
 * @return array "stagecmid-themeid" => libellé
 */
function stagesynthesis_get_theme_options(array $activelinks) {
    $options = [];
    foreach ($activelinks as $stagecmid => $link) {
        foreach ($link->themes as $theme) {
            $options[$stagecmid . '-' . $theme->id] = format_string($link->coursename) . ' – ' . format_string($theme->name);
        }
    }
    return $options;
}

/**
 * Décompose une valeur de filtre de thématique combiné ("stagecmid-themeid") si elle correspond
 * bien à une des options proposées ; sinon, ignore silencieusement une valeur invalide ou forgée
 * plutôt que de la répercuter dans une requête SQL.
 *
 * @param string $value
 * @param array $themeoptions Voir stagesynthesis_get_theme_options().
 * @return array{0:int,1:int}|null [stagecmid, themeid], ou null si absent/invalide.
 */
function stagesynthesis_parse_theme_filter($value, array $themeoptions) {
    if ($value === '' || !isset($themeoptions[$value])) {
        return null;
    }
    [$stagecmid, $themeid] = explode('-', $value, 2);
    return [(int) $stagecmid, (int) $themeid];
}

/**
 * Rend le formulaire de recherche/filtre au-dessus de la liste combinée : mêmes filtres que
 * stage_render_list_filters() (nom étudiant, thématique, statut), la thématique étant ici une
 * valeur combinée "stagecmid-themeid" (voir stagesynthesis_get_theme_options()).
 *
 * @param moodle_url $baseurl
 * @param array $themeoptions
 * @param string $search
 * @param string $themekey
 * @param string $status
 * @return string
 */
function stagesynthesis_render_list_filters(moodle_url $baseurl, array $themeoptions, $search, $themekey, $status) {
    global $OUTPUT;

    return $OUTPUT->render(new \mod_stage\output\list_filters(
        $baseurl,
        ['search', 'themekey', 'status', 'tsort', 'tdir'],
        $search,
        [
            'themekey' => [
                'options' => ['' => get_string('allthemes', 'mod_stage')] + $themeoptions,
                'selected' => $themekey,
            ],
            'status' => ['options' => stage_status_filter_options(), 'selected' => $status],
        ]
    ));
}

/**
 * Construit la liste combinée des saisies à afficher, toutes activités actives confondues, avec
 * les mêmes filtres que teacher.php (recherche, thématique, statut) et triée globalement selon la
 * même clé/sens que stage_get_filtered_entries(). Chaque saisie est enrichie des informations de
 * son activité d'origine nécessaires à l'affichage (cours, année d'étude courante, thématique...).
 *
 * @param array $activelinks Voir stagesynthesis_get_active_links().
 * @param array $filters ['search' => string, 'themefilter' => [stagecmid, themeid]|null, 'status' => string]
 * @param string $sort
 * @param string $dir
 * @return array Saisies enrichies, triées.
 */
function stagesynthesis_get_filtered_entries(array $activelinks, array $filters, $sort, $dir) {
    global $DB;

    $themefilter = $filters['themefilter'] ?? null;

    $rows = [];
    foreach ($activelinks as $stagecmid => $link) {
        // Une thématique donnée n'existe que dans son instance d'origine : si le filtre en cible
        // une dans une autre activité, celle-ci ne peut rien avoir à proposer.
        if ($themefilter !== null && $themefilter[0] !== $stagecmid) {
            continue;
        }

        $entryfilters = ['search' => $filters['search'], 'status' => $filters['status']];
        if ($themefilter !== null) {
            $entryfilters['themeid'] = $themefilter[1];
        }

        $entries = stage_get_filtered_entries($link->stage->id, $entryfilters, $sort, $dir, $link->assignedids);
        if (empty($entries)) {
            continue;
        }

        $themes = $link->themes;
        $students = stage_get_entry_users($entries);

        foreach ($entries as $entry) {
            $entry->cmid = $link->cm->id;
            $entry->coursename = $link->coursename;
            $entry->currentstudyyear = (int) $link->stage->currentstudyyear;
            $entry->themename = isset($themes[$entry->themeid]) ? format_string($themes[$entry->themeid]->name) : '-';
            $student = $students[$entry->userid] ?? null;
            $entry->studentfullname = $student ? fullname($student) : '-';
            $rows[] = $entry;
        }
    }

    $sortmap = [
        'student' => 'studentfullname',
        'theme' => 'themename',
        'status' => 'status',
        'duration' => 'declaredduration',
        'course' => 'coursename',
        'timecreated' => 'timecreated',
    ];
    $sortfield = $sortmap[$sort] ?? $sortmap['timecreated'];
    $reverse = strtoupper($dir) !== 'ASC';

    usort($rows, function ($a, $b) use ($sortfield, $reverse) {
        $result = $a->$sortfield <=> $b->$sortfield;
        return $reverse ? -$result : $result;
    });

    return $rows;
}

/**
 * Demandes de convention en attente de validation par l'enseignant référent (voir
 * stage_get_teacher_pending_convention_entries()), agrégées sur toutes les activités actives.
 *
 * @param array $activelinks Voir stagesynthesis_get_active_links().
 * @param int $userid
 * @return array Saisies enrichies (cmid, coursename, themename, studentfullname).
 */
function stagesynthesis_get_pending_convention_entries(array $activelinks, $userid) {
    $rows = [];
    foreach ($activelinks as $stagecmid => $link) {
        $entries = stage_get_teacher_pending_convention_entries($link->stage->id, $userid);
        if (empty($entries)) {
            continue;
        }

        $themes = $link->themes;
        $students = stage_get_entry_users($entries);

        foreach ($entries as $entry) {
            $entry->cmid = $link->cm->id;
            $entry->coursename = $link->coursename;
            $entry->themename = isset($themes[$entry->themeid]) ? format_string($themes[$entry->themeid]->name) : '-';
            $student = $students[$entry->userid] ?? null;
            $entry->studentfullname = $student ? fullname($student) : '-';
            $rows[] = $entry;
        }
    }

    usort($rows, function ($a, $b) {
        return $a->conventionrequesttime <=> $b->conventionrequesttime;
    });

    return $rows;
}

/**
 * Construit la vue d'ensemble par étudiant (voir stage_get_pilotage_overview()), agrégée sur
 * toutes les activités actives : une ligne par étudiant attribué, enrichie de son activité
 * d'origine (cmid, cours, année d'étude courante) pour permettre le lien vers son détail.
 *
 * @param array $activelinks Voir stagesynthesis_get_active_links().
 * @return array Lignes enrichies, non triées (le tri se fait à l'affichage, comme dashboard.php).
 */
function stagesynthesis_get_pilotage_rows(array $activelinks) {
    $rows = [];
    foreach ($activelinks as $stagecmid => $link) {
        $overview = stage_get_pilotage_overview($link->stage->id, $link->context, $link->assignedids);
        foreach ($overview as $row) {
            $row->cmid = $link->cm->id;
            $row->coursename = $link->coursename;
            $row->currentstudyyear = (int) $link->stage->currentstudyyear;
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Stages des étudiants attribués à l'enseignant qui attendent encore une action, toutes activités
 * actives confondues et quel qu'en soit l'acteur (voir stage_get_entry_pending_actions()), classés
 * par priorité (voir stage_compare_action_entries()). Les actions de l'enseignant lui-même
 * (évaluation de son étudiant, validation d'une demande de convention qu'il peut donner) portent
 * l'acteur « me » ; celles d'un autre enseignant (responsable de thématique) l'acteur « teacher ».
 *
 * @param array $activelinks Voir stagesynthesis_get_active_links().
 * @param int $userid Enseignant connecté.
 * @return array Saisies enrichies (cmid, coursename, themename, studentfullname, pendingactions,
 *               priority, conventionalert), triées.
 */
function stagesynthesis_get_action_rows(array $activelinks, $userid) {
    global $DB;

    $rows = [];
    foreach ($activelinks as $link) {
        [$usersql, $params] = $DB->get_in_or_equal($link->assignedids, SQL_PARAMS_NAMED, 'u');
        $params += [
            'stageid' => $link->stage->id,
            'registered' => STAGE_STATUS_ENREGISTRE,
            'validated' => STAGE_STATUS_VALIDE_DEVE,
        ];
        $entries = $DB->get_records_select(
            'stage_entry',
            "stageid = :stageid AND userid $usersql AND status >= :registered AND status < :validated",
            $params
        );
        if (empty($entries)) {
            continue;
        }

        $students = stage_get_entry_users($entries);
        foreach ($entries as $entry) {
            $theme = $link->themes[$entry->themeid] ?? null;
            $actions = [];
            foreach (stage_get_entry_pending_actions($link->stage, $entry, $theme) as $action) {
                if ($action['actor'] === 'teacher') {
                    $mine = $action['key'] === 'teachereval'
                        || stage_convention_user_validations($link->stage, $entry, $link->context, $userid) !== [];
                    $action['actor'] = $mine ? 'me' : 'teacher';
                }
                $actions[] = $action;
            }
            if (empty($actions)) {
                continue;
            }

            $entry->cmid = $link->cm->id;
            $entry->coursename = $link->coursename;
            $entry->themename = $theme ? format_string($theme->name) : '-';
            $student = $students[$entry->userid] ?? null;
            $entry->studentfullname = $student ? fullname($student) : '-';
            $entry->pendingactions = $actions;
            $entry->conventionalert = stage_entry_has_convention_alert($entry);
            $entry->priority = stage_entry_action_priority($entry);
            $rows[] = $entry;
        }
    }

    usort($rows, 'stage_compare_action_entries');
    return $rows;
}

/**
 * Acteurs des actions à mener, dans l'ordre du filtre de la page de synthèse.
 *
 * @return array clé => libellé
 */
function stagesynthesis_action_actors() {
    $actors = [];
    foreach (['me', 'student', 'teacher', 'deve'] as $key) {
        $actors[$key] = get_string('actor_' . $key, 'mod_stagesynthesis');
    }
    return $actors;
}

/**
 * Encadré d'alerte des conventions non signées à moins d'une semaine du stage (voir
 * stage_render_convention_alerts()), pour les étudiants attribués à l'enseignant dans toutes les
 * activités actives.
 *
 * @param array $activelinks Voir stagesynthesis_get_active_links().
 * @param stdClass $cm Course-module de la synthèse.
 * @return string HTML, vide s'il n'y a rien à signaler.
 */
function stagesynthesis_render_convention_alerts(array $activelinks, stdClass $cm) {
    $items = [];
    foreach ($activelinks as $link) {
        $entries = stage_get_convention_alert_entries($link->stage->id, $link->assignedids);
        if (empty($entries)) {
            continue;
        }
        $students = stage_get_entry_users($entries);
        foreach ($entries as $entry) {
            $student = $students[$entry->userid] ?? null;
            $items[] = (object) [
                'entry' => $entry,
                'coursename' => $link->coursename,
                'student' => $student ? html_writer::link(
                    new moodle_url(
                        '/mod/stagesynthesis/dashboard.php',
                        ['id' => $cm->id, 'studentid' => $student->id, 'cmid' => $link->cm->id]
                    ),
                    fullname($student)
                ) : '-',
                'themename' => isset($link->themes[$entry->themeid]) ? format_string($link->themes[$entry->themeid]->name) : '-',
            ];
        }
    }

    usort($items, fn($a, $b) => ((int) $a->entry->datestart <=> (int) $b->entry->datestart)
        ?: ((int) $a->entry->id <=> (int) $b->entry->id));
    return stage_render_convention_alerts($items);
}

/**
 * Rend la liste des actions à mener sur les stages des étudiants de l'enseignant (voir
 * stagesynthesis_get_action_rows()) : décompte par acteur, servant de filtre, puis tableau classé
 * par priorité avec, pour les actions de l'enseignant lui-même, le bouton qui mène à l'action.
 *
 * @param array $rows Voir stagesynthesis_get_action_rows().
 * @param stdClass $cm Course-module de la synthèse.
 * @param moodle_url $listurl Url de la page telle qu'affichée (filtres compris).
 * @param string $actor Filtre d'acteur (clé de stagesynthesis_action_actors()), vide pour tous.
 * @param int $page Page de la liste (paramètre apage).
 * @return string HTML
 */
function stagesynthesis_render_actions(array $rows, stdClass $cm, moodle_url $listurl, $actor, $page) {
    global $OUTPUT;

    $html = $OUTPUT->heading(get_string('actionsheading', 'mod_stagesynthesis'), 3);
    $html .= html_writer::div(get_string('actionsintro', 'mod_stagesynthesis'), 'mb-2');

    if (empty($rows)) {
        return $html . $OUTPUT->notification(get_string('noactions', 'mod_stagesynthesis'), 'info');
    }

    $actors = stagesynthesis_action_actors();
    $counts = array_fill_keys(array_keys($actors), 0);
    foreach ($rows as $row) {
        foreach (array_unique(array_column($row->pendingactions, 'actor')) as $key) {
            $counts[$key]++;
        }
    }

    // Décompte par acteur, chaque badge filtrant la liste ; le premier les réaffiche tous.
    $badges = [html_writer::link(
        new moodle_url($listurl, ['actor' => '', 'apage' => 0]),
        html_writer::span(get_string('actorall', 'mod_stagesynthesis') . ' : ' . count($rows), 'badge badge-'
            . ($actor === '' ? 'primary' : 'light') . ' mr-1')
    )];
    foreach ($counts as $key => $count) {
        if ($count > 0) {
            $badges[] = html_writer::link(
                new moodle_url($listurl, ['actor' => $key, 'apage' => 0]),
                html_writer::span($actors[$key] . ' : ' . $count, 'badge badge-'
                    . ($actor === $key ? 'primary' : ($key === 'me' ? 'warning' : 'light')) . ' mr-1')
            );
        }
    }
    $html .= html_writer::div(implode(' ', $badges), 'mb-2');

    if ($actor !== '') {
        $rows = array_values(array_filter(
            $rows,
            fn($row) => in_array($actor, array_column($row->pendingactions, 'actor'), true)
        ));
    }
    if (empty($rows)) {
        return $html . $OUTPUT->notification(get_string('noactions', 'mod_stagesynthesis'), 'info');
    }

    $perpage = STAGE_LIST_PERPAGE;
    $total = count($rows);
    $page = max(0, min((int) $page, (int) floor(($total - 1) / $perpage)));
    $returnurl = (new moodle_url($listurl, ['actor' => $actor, 'apage' => $page]))->out_as_local_url(false);

    $table = new html_table();
    $table->head = [
        get_string('actionpriority', 'mod_stage'),
        get_string('course'),
        get_string('student', 'mod_stage'),
        get_string('theme', 'mod_stage'),
        get_string('deveactiondates', 'mod_stage'),
        get_string('conventionstatus', 'mod_stage'),
        get_string('deveactionrequired', 'mod_stage'),
    ];
    foreach (array_slice($rows, $page * $perpage, $perpage) as $row) {
        $dates = [];
        foreach (['datestart', 'dateend'] as $field) {
            if (!empty($row->$field)) {
                $dates[] = userdate($row->$field, get_string('strftimedate'));
            }
        }

        $entryparams = ['id' => $row->cmid, 'entryid' => $row->id, 'returnurl' => $returnurl];
        $targets = [
            'teachereval' => [get_string('evaluate', 'mod_stage'), '/mod/stage/teacher.php'],
            'conventionvalidate' => [
                get_string('conventionteachervalidate', 'mod_stage'),
                '/mod/stage/convention_teacher_validate.php',
            ],
        ];
        $lines = [];
        $links = [];
        foreach ($row->pendingactions as $action) {
            $actorclass = $action['actor'] === 'me' ? 'font-weight-bold' : 'text-muted';
            $lines[] = html_writer::div(
                stage_pending_action_label($action['key']) . ' '
                    . html_writer::span('(' . $actors[$action['actor']] . ')', $actorclass),
                'small'
            );
            if ($action['actor'] === 'me' && isset($targets[$action['key']])) {
                [$label, $path] = $targets[$action['key']];
                $links[$label] = new moodle_url($path, $entryparams);
            }
        }

        $table->rowclasses[] = $row->priority === STAGE_ACTION_PRIORITY_URGENT ? 'table-danger' : '';
        $table->data[] = [
            stage_render_action_priority($row),
            format_string($row->coursename),
            html_writer::link(
                new moodle_url(
                    '/mod/stagesynthesis/dashboard.php',
                    ['id' => $cm->id, 'studentid' => $row->userid, 'cmid' => $row->cmid]
                ),
                s($row->studentfullname)
            ),
            $row->themename,
            $dates ? implode(' – ', $dates) : '-',
            html_writer::span(
                stage_convention_status_label($row->conventionstatus),
                'badge ' . stage_convention_status_badgeclass($row->conventionstatus)
            ),
            implode('', $lines) . ($links ? stage_render_actions($links, 'btn btn-sm btn-primary mr-1 mb-1 mt-1') : ''),
        ];
    }
    $html .= html_writer::table($table);
    if ($total > $perpage) {
        $html .= $OUTPUT->render(new paging_bar($total, $page, $perpage, new moodle_url($listurl, ['actor' => $actor]), 'apage'));
    }
    return $html;
}
