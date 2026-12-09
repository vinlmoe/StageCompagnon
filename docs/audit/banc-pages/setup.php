<?php
// Jeu de données de mesure : une promotion complète (thématiques obligatoires avec durées,
// stages à tous les états, conventions, questionnaires, référents) et un suivi des référents.
define('CLI_SCRIPT', true);
require(getenv('MOODLE_CONFIG'));
require_once($CFG->libdir . "/testing/generator/lib.php");
require_once($CFG->libdir . "/testing/classes/util.php");
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/tests/generator/lib.php');
\core\session\manager::set_user(get_admin());
$n = (int) ($argv[1] ?? 300);
$nt = 20;
$gen = new testing_data_generator();
$now = time();
$course = $gen->create_course(['fullname' => 'Promotion mesure', 'shortname' => 'MES' . $now]);
$stage = $gen->create_module('stage', ['course' => $course->id, 'name' => 'Stages mesure']);
$DB->set_field('stage', 'tutorevaluationenabled', 1, ['id' => $stage->id]);
$cmid = $stage->cmid;
$stage = $DB->get_record('stage', ['id' => $stage->id]);
$stage->cmid = $cmid;
$sg = $gen->get_plugin_generator('mod_stage');
$themes = [];
foreach (['Canine', 'Équine', 'Rurale', 'Industrie', 'Laboratoire', 'Santé publique'] as $i => $name) {
    $themes[] = $t = $sg->create_theme($stage, ['name' => $name, 'sortorder' => $i, 'mandatory' => 1,
        'requiredduration' => 20, 'tutorevaluationenabled' => 1]);
    foreach ([1, 2, 3, 4, 5] as $year) {
        $DB->insert_record('stage_theme_duration', (object) ['themeid' => $t->id, 'studyyear' => $year,
            'requiredduration' => 5, 'timecreated' => $now, 'timemodified' => $now]);
    }
    for ($k = 1; $k <= 3; $k++) {
        $sg->create_checklist_item($t, ['sortorder' => $k]);
    }
}
foreach (['Faune sauvage', 'Recherche', 'NAC', 'Autre'] as $i => $name) {
    $themes[] = $sg->create_theme($stage, ['name' => $name, 'sortorder' => 10 + $i, 'mandatory' => 0]);
}
foreach ([1, 2, 3, 4, 5] as $year) {
    $DB->insert_record('stage_year_requirement', (object) ['stageid' => $stage->id, 'studyyear' => $year,
        'requiredduration' => 30, 'timecreated' => $now, 'timemodified' => $now]);
}
$questions = [];
foreach (['student', 'teacher', 'tutor'] as $type) {
    $qids = [];
    for ($q = 1; $q <= 5; $q++) {
        $qids[] = $DB->insert_record('stage_question', (object) ['stageid' => $stage->id, 'themeid' => 0,
            'evaltype' => $type, 'qtype' => 'text', 'name' => "Q$q $type", 'required' => 1, 'sortorder' => $q,
            'timecreated' => $now, 'timemodified' => $now]);
    }
    $questions[$type] = $qids;
    $sg->create_evallist($stage, $type, $qids, $themes, "Liste $type");
}
$template = $sg->create_convention_template($stage);
$tag = $course->id;
$roles = $DB->get_records_menu('role', null, '', 'shortname, id');
$teachers = [];
for ($i = 1; $i <= $nt; $i++) {
    $teachers[$i] = $gen->create_user(['username' => "t{$tag}_$i", 'password' => 'Ens1!xxx',
        'email' => "t{$tag}_$i@example.test", 'firstname' => "Ens$i", 'lastname' => "PROF$i"]);
    $gen->enrol_user($teachers[$i]->id, $course->id, $roles['editingteacher']);
}
$deve = $gen->create_user(['username' => "deve{$tag}", 'password' => 'Deve1!xx', 'email' => "deve{$tag}@example.test"]);
$gen->enrol_user($deve->id, $course->id, $roles['manager']);

// Suivi des référents.
$cref = $gen->create_course(['fullname' => 'Suivi mesure', 'shortname' => 'SUIVI' . $now]);
$synth = $gen->create_module('stagesynthesis', ['course' => $cref->id, 'name' => 'Suivi mesure']);
$DB->insert_record('stagesynthesis_link', (object) ['synthesisid' => $synth->id, 'stagecmid' => $cmid, 'timecreated' => $now]);
foreach ($teachers as $t) {
    $gen->enrol_user($t->id, $cref->id, $roles['teacher']);
}
$gen->enrol_user($deve->id, $cref->id, $roles['manager']);

$past = make_timestamp(2026, 3, 2);
$entries = [];
for ($i = 1; $i <= $n; $i++) {
    $u = $gen->create_user(['username' => "s{$tag}_$i", 'password' => 'Etud1!xx', 'email' => "s{$tag}_$i@example.test",
        'firstname' => "Prénom$i", 'lastname' => "NOM$i"]);
    $gen->enrol_user($u->id, $course->id, $roles['student']);
    $teacher = $teachers[1 + $i % $nt];
    stage_set_student_teachers($stage->id, $u->id, [$teacher->id]);
    for ($k = 0; $k < 6; $k++) {
        $theme = $themes[($i + $k) % count($themes)];
        $future = ($k == 0 || $k == 1);
        $start = $future ? $now + (20 + 20 * $k) * DAYSECS : $past + $k * 21 * DAYSECS;
        $start = usergetmidnight($start);
        $e = $sg->create_entry($stage, $u->id, $theme, ['datestart' => $start, 'dateend' => $start + 9 * DAYSECS,
            'declaredduration' => 8, 'studyyear' => 1 + $k % 5, 'structure' => "Clinique $i-$k"]);
        $DB->insert_record('stage_convention_detail', (object) ['entryid' => $e->id, 'referentteacherid' => $teacher->id,
            'yearsituation' => 'N', 'stagetype' => 'obligatoire', 'studentaddress' => '1 rue A', 'hostaddress' => '2 rue B',
            'hostrepresentative' => 'Dr X', 'hostlocation' => 'Lyon', 'tutorname' => "MS $i",
            'tutoremail' => "ms{$tag}_{$i}_$k@example.test", 'gratificationamount' => '0',
            'timecreated' => $now, 'timemodified' => $now]);
        $upd = ['id' => $e->id];
        $answer = function (string $type) use ($DB, $questions, $e, $now) {
            foreach ($questions[$type] as $qid) {
                $DB->insert_record('stage_answer', (object) ['entryid' => $e->id, 'questionid' => $qid,
                    'answertext' => 'Réponse de test assez longue pour ressembler à une vraie.',
                    'timecreated' => $now, 'timemodified' => $now]);
            }
        };
        switch ($k) {
            case 0: // Enregistré, pas de convention.
                break;
            case 1: // Convention demandée, en attente DEVE.
                $upd += ['conventionstatus' => STAGE_CONVENTION_REQUESTED, 'conventiontemplateid' => $template->id,
                    'conventionrequesttime' => $now];
                break;
            case 2: // Convention signée, stage passé, auto-évaluation attendue.
                $upd += ['conventionstatus' => STAGE_CONVENTION_SIGNED, 'conventiontemplateid' => $template->id,
                    'conventionsigntime' => $now, 'conventionsignedby' => $deve->id];
                break;
            case 3: // Auto-évaluation faite, avis de l'enseignant attendu.
                $upd += ['conventionstatus' => STAGE_CONVENTION_SIGNED, 'status' => STAGE_STATUS_EVAL_ETUDIANT,
                    'studentselfeval' => 'Bilan étudiant'];
                $answer('student');
                break;
            case 4: // Avis de l'enseignant donné, validation DEVE attendue.
                $upd += ['conventionstatus' => STAGE_CONVENTION_SIGNED, 'status' => STAGE_STATUS_EVAL_ENSEIGNANT,
                    'studentselfeval' => 'Bilan étudiant', 'teacherid' => $teacher->id, 'teachereval' => 'Avis',
                    'teachertime' => $now];
                $answer('student');
                $answer('teacher');
                break;
            case 5: // Validé.
                $upd += ['conventionstatus' => STAGE_CONVENTION_SIGNED, 'status' => STAGE_STATUS_VALIDE_DEVE,
                    'studentselfeval' => 'Bilan étudiant', 'teacherid' => $teacher->id, 'teachereval' => 'Avis',
                    'teachertime' => $now, 'deveuserid' => $deve->id, 'devetime' => $now, 'retainedduration' => 8];
                $answer('student');
                $answer('teacher');
                $answer('tutor');
                break;
        }
        if (count($upd) > 1) {
            $DB->update_record('stage_entry', (object) $upd);
        }
        if ($i <= 3) {
            $entries[] = ['id' => (int) $e->id, 'k' => $k, 'theme' => (int) $theme->id, 'user' => (int) $u->id];
        }
    }
}
\mod_stage\local\progress_cache::clear();
$info = ['courseid' => $course->id, 'stageid' => $stage->id, 'cmid' => $cmid, 'tag' => $tag, 'n' => $n,
    'synthcmid' => $synth->cmid, 'themes' => array_map(fn($t) => (int) $t->id, $themes), 'entries' => $entries,
    'student' => "s{$tag}_1", 'studentid' => (int) $DB->get_field('user', 'id', ['username' => "s{$tag}_1"]),
    'teacher' => "t{$tag}_2", 'deve' => "deve{$tag}"];
file_put_contents(__DIR__ . "/site.json", json_encode($info, JSON_PRETTY_PRINT));
echo json_encode($info), "\n";
