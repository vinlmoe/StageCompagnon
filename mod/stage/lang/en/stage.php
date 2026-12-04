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
 * English strings for mod_stage.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Internship management';
$string['modulename'] = 'Internship management';
$string['modulenameplural'] = 'Internship managements';
$string['modulename_help'] = 'This module allows students to declare their internships by theme, self-assess them, '
    . 'referent teachers to evaluate them, and the academic office to manage mandatory themes and give the final '
    . 'validation of internships, either in bulk or one by one.';
$string['pluginadministration'] = 'Internship management administration';
$string['stagename'] = 'Activity name';

// Capabilities.
$string['stage:addinstance'] = 'Add a new internship management activity';
$string['stage:view'] = 'View the internship management activity';
$string['stage:submit'] = 'Submit own internships';
$string['stage:evaluateteacher'] = 'Evaluate internships as a referent teacher';
$string['stage:registerstages'] = 'Register student internships';
$string['stage:managethemes'] = 'Manage internship themes';
$string['stage:validatedeve'] = 'Give final validation of internships (academic office)';
$string['stage:viewall'] = 'View all internships of all students';
$string['stage:manageteachers'] = 'Assign referent teachers';

// Navigation / actions.
$string['managethemes'] = 'Manage themes';
$string['administration'] = 'Administration';
$string['importfromcourse'] = 'Import from another course';
$string['importfromcourse_help'] = 'Copy the themes (with the evaluation lists they use), agreement templates, logos, email texts and/or establishment '
    . "information from another instance of the activity (usually in another course) into this one, so you don't "
    . 'have to redo everything for each new course. Only instances where you yourself can manage themes are '
    . 'offered as a source. Imported items are added to what is already here (a theme or template whose name '
    . 'already exists here is not copied again, so re-running the import creates no duplicates; logos, email texts and establishment information already set here are '
    . 'replaced).';
$string['importsource'] = 'Source instance';
$string['importthemes'] = 'Themes';
$string['importtemplates'] = 'Agreement templates';
$string['importlogos'] = 'Logos';
$string['importemails'] = 'Email texts';
$string['importemails_help'] = 'Copies the email subjects and bodies customised in the source instance (the '
    . '"Notifications" page). Each email customised in the source replaces the one in this instance; emails the '
    . 'source has not customised are left as they are here.';
$string['importestablishment'] = 'Educational establishment information';
$string['importnothingselected'] = 'Select at least one item to import.';
$string['noimportsources'] = 'No other instance of the activity where you can manage themes was found.';
$string['importdone'] = 'Import complete: {$a->themes} theme(s), {$a->templates} agreement template(s), '
    . '{$a->logos} logo(s), {$a->emails} email text(s), establishment {$a->establishmenttext}.';
$string['importdoneestablishmentyes'] = 'imported';
$string['importdoneestablishmentno'] = 'not imported';
$string['manageteachers'] = 'Assign referent teachers';
$string['devevalidation'] = 'Academic office validation';
$string['deveactions'] = 'Pending academic office actions';
$string['deveactionsintro'] = 'Every internship of the cohort awaiting an action from the academic office: agreement to follow up, to generate or to mark as signed, failed workplace tutor invitation, internship to validate. They are sorted by priority: first agreements not signed within a week of the internship, then internships starting within the month. Cancelled internships are not listed.';
$string['deveactionall'] = 'All actions';
$string['deveactiondates'] = 'Internship dates';
$string['deveactionopen'] = 'Open the internship';
$string['deveactionrequired'] = 'Required action';
$string['deveaction_conventionreview'] = 'Agreement to generate';
$string['deveaction_conventionsign'] = 'Agreement to mark as signed';
$string['deveaction_tutorrequestfailed'] = 'Workplace tutor invitation failed';
$string['deveaction_validate'] = 'Internship to validate';
$string['deveaction_conventionchase'] = 'Agreement not signed as the internship approaches: follow up';
$string['deveactionopenstudent'] = 'Open the student';
$string['actionpriority'] = 'Priority';
$string['actionpriority_urgent'] = 'Urgent';
$string['actionpriority_soon'] = 'Upcoming';
$string['actionpriority_normal'] = 'To do';
$string['startdelay_started'] = 'Already started';
$string['startdelay_today'] = 'Starts today';
$string['startdelay_tomorrow'] = 'Starts tomorrow';
$string['startdelay_days'] = 'Starts in {$a} days';
$string['pendingaction_conventionrequest'] = 'Agreement request to submit';
$string['pendingaction_conventionvalidate'] = 'Agreement request to approve';
$string['pendingaction_selfeval'] = 'Self-evaluation to complete';
$string['pendingaction_teachereval'] = 'Referent teacher evaluation to complete';
$string['nodeveactions'] = 'No internship is awaiting an action from the academic office.';
$string['teachervalidation'] = 'Teacher validation';
$string['mystages'] = 'My internships';
$string['registerstages'] = 'Register internships';
$string['importcsv'] = 'Import a CSV file';
$string['exportexcel'] = 'Export to Excel';
$string['globalimport'] = 'Restore a global export';
$string['globalimport_help'] = 'Upload the XLSX file produced by “Export to Excel”. A preview is always shown first. Students are matched by email and themes by name. Existing internships are skipped. Attachments, reports, detailed working days and questionnaire answers cannot be recreated because the global export does not contain their full contents.';
$string['globalimportpreviewbutton'] = 'Analyse backup';
$string['globalimportpreview'] = 'Preview: {$a} internship(s) ready to restore';
$string['globalimportconfirm'] = 'Confirm restoration';
$string['globalimportdone'] = '{$a} internship(s) restored.';
$string['globalimportinvalid'] = 'This file does not contain the “Internships” sheet from a compatible global export.';
$string['globalimportexpired'] = 'The preview has expired. Analyse the file again.';
$string['globalimportunknownstudent'] = 'Row {$a->line}: student “{$a->value}” was not found; internship skipped.';
$string['globalimportunknowntheme'] = 'Row {$a->line}: theme “{$a->value}” was not found; internship skipped.';
$string['globalimportduplicate'] = 'Row {$a}: this internship already exists; row skipped.';
$string['globalimportunknownvalue'] = 'Row {$a->line}: “{$a->value}” is not a recognised value of the “{$a->column}” column; the default value is used.';
$string['globalimportunknownperson'] = 'Row {$a->line}: “{$a->value}” (“{$a->column}” column) matches no account, or several: the person is not restored.';
$string['exporttutorrequesttime'] = 'Workplace tutor invitation date';
$string['exportconventionremindertime'] = 'Agreement reminder date';
$string['allstages'] = 'Internships';
$string['promotionreport'] = 'Cohort report';
$string['promotionreportpdf'] = 'Cohort report (PDF)';
$string['promotiongeneratedon'] = 'Generated on {$a}';
$string['promotionsummary'] = '{$a->total} student(s): {$a->failed} failing an elapsed year, {$a->uptodate} up to date.';
$string['promotionfailedheading'] = 'Students not completing an elapsed year';
$string['promotionfailedheading_help'] = 'Ordered from furthest behind to least: first by number of years not completed, then by how old the backlog is.';
$string['promotionuptodateheading'] = 'Students up to date';
$string['promotionnofailed'] = 'None: the whole cohort completes the elapsed years.';
$string['promotionnouptodate'] = 'No student completes all elapsed years yet.';
$string['promotionyeardone'] = 'OK';
$string['promotionyearfailed'] = 'NO';
$string['promotionuptodate'] = 'Up to date';
$string['promotionfailedyears'] = 'Years not completed';
$string['promotioncoldays'] = 'Days retained';
$string['promotioncolthemes'] = 'Themes';
$string['promotionlegend'] = 'OK: year completed. NO: year not completed. -: no objective defined for that student that year. Only the activity current study year and the previous ones are taken into account.';
$string['import'] = 'Import';
$string['importcsv_help'] = 'Import a CSV file (saved from Excel via "Save As > CSV"), with the following columns, '
    . 'separated by semicolons or commas, with an optional header row: '
    . '<code>email;theme;structure;datestart;dateend;duration;studyyear</code>. The <em>email</em> field must match a student '
    . 'enrolled in the course, <em>theme</em> the exact name of an existing theme, the dates in YYYY-MM-DD or DD/MM/YYYY '
    . 'format (optional), <em>duration</em> the declared duration in days, and <em>studyyear</em> the year of study '
    . '(optional, 1 to 6).';
$string['importcsvoverlaps'] = '{$a} line(s) overlap an existing internship or a previous line of the file';
$string['importcsvoverlaps_help'] = 'These lines have not been imported. Tick those that are different internships, then confirm: the others are not imported. A line that matches a cancelled internship creates a new internship; the cancelled one is not reopened.';
$string['importcsvoverlapsconfirm'] = 'Import the ticked lines';
$string['importcsvlinecandidate'] = 'line {$a} of the file';
$string['importcsvexpired'] = 'The preview has expired: upload the file again.';
$string['importresult'] = '{$a} internship(s) successfully imported.';
$string['importerrorupload'] = 'The file could not be uploaded. Check its size and try again.';
$string['importerrorunknownemail'] = 'Line {$a->line}: no enrolled student with email "{$a->email}".';
$string['importerrorsharedemail'] = 'Line {$a->line}: several accounts have the address "{$a->email}"; the line is not imported.';
$string['importerrormissing'] = 'Line {$a}: student email or theme missing, line ignored.';
$string['importerrormissingstudent'] = 'Line {$a}: student email missing, line ignored.';
$string['importerrorduration'] = 'Line {$a->line}: duration "{$a->value}" is not a whole number of days, line ignored.';
$string['importerrorunknowntheme'] = 'Line {$a->line}: theme "{$a->theme}" not found.';
$string['importerrorduplicate'] = 'Line {$a->line}: "{$a->email}" already has an internship on theme "{$a->theme}" '
    . 'with these same dates, line skipped.';
$string['importerrordate'] = 'Line {$a->line}: unreadable date "{$a->value}" (accepted formats: YYYY-MM-DD or DD/MM/YYYY), '
    . 'line skipped.';
$string['importerrorperiodtoolong'] = 'Line {$a->line}: the date range exceeds {$a->max} days, line ignored. Check the year of its dates.';
$string['importerrordaterange'] = 'Line {$a}: the end date is before the start date, line skipped.';
$string['importstagevetcsv'] = 'Import a StageVet export (CSV)';
$string['importstagevetcsv_help'] = 'Import the CSV file exported directly from StageVet (StageVet\'s export '
    . 'menu, unmodified). Columns are recognised by their header ("Nom étudiant", "Prénom étudiant", "Thème", '
    . '"Début (convention)"/"Fin (convention)", host organisation and tutor details, terms, gratuity...), in the '
    . 'order StageVet usually provides them. The student is matched by email if the "Email étudiant" column is '
    . 'filled in, otherwise by first/last name, and failing that by the "Étudiant" column of the StageVet '
    . 'dashboard — the first three come from the PDF agreement and stay empty until it has been parsed. Name '
    . 'matching ignores accents, case and first/last name order, among students enrolled on the '
    . 'course. The internship study year is read from "Année étudiant (convention)", falling back to "Année '
    . 'd\'étude". The export "tuteur" is matched to the Moodle referent teacher, while the "maître de stage" is '
    . 'stored as the host organisation supervisor. The theme name must exactly match a theme already created in '
    . 'this activity: since StageVet does '
    . 'not use the same names by default, first create themes with the same names used in StageVet (e.g. '
    . '"THEME LIBRE / A2, A3, A4, A5"). Each imported internship is registered with agreement status "Signed '
    . '(StageVet)" (already signed outside this plugin): the agreement details available in the export are still '
    . 'saved for reference, without triggering any PDF generation. The start and end dates from the export form the '
    . "imported internship's only date period: a line without usable dates is reported and skipped. No line is "
    . 'ever skipped silently: those whose student cannot be found are listed so you can pick the matching '
    . 'enrolled student yourself. The declared duration is read from "Jours effectifs", "Jours déclarés" or '
    . '"Durée (convention)"; failing that the "Durée" label is used only when expressed in days, a label in '
    . 'weeks falling back to the number of days in the date period. That duration stays indicative: theme '
    . 'requirements are checked against the retained duration set at validation time.';
$string['importstagevetnoheader'] = 'The file does not seem to have a recognisable header row. Check that it is '
    . 'an unmodified StageVet export.';
$string['importstageveterrornotheme'] = 'Line {$a}: no theme provided.';
$string['importstageveterrordates'] = 'Line {$a->line} ({$a->student}): start and end dates missing or inconsistent. These dates form the internship\'s only period: the line is skipped.';
$string['importstagevetunknownstudentsreport'] = '{$a} student(s) not found among those enrolled on the course';
$string['importstagevetunknownthemesreport'] = '{$a} theme(s) not found';
$string['importstagevetreportline'] = '{$a->value} (line(s) {$a->lines})';
$string['importstagevetunnamedstudent'] = 'Line {$a} (no name in the file)';
$string['importstagevetexpired'] = 'The file kept aside for matching is no longer available. Please upload it again.';
$string['importstagevetresolvenone'] = 'No student was selected: nothing was imported.';
$string['importstagevetresolve_help'] = 'These lines could not be matched automatically to a student enrolled on '
    . 'the course, so they were not imported. This typically happens when the PDF agreement has not been parsed in '
    . 'StageVet yet, leaving the export with only the name shown on the dashboard. Pick the matching enrolled '
    . 'student for each label, then run the import again: only the lines you match here will be added, and those '
    . "already imported will not be added twice. Leave \"Do not import\" for labels you do not want to process.";
$string['importstagevetresolvelabel'] = 'Student in the export';
$string['importstagevetresolvelines'] = 'Line(s) concerned';
$string['importstagevetresolvestudent'] = 'Student enrolled on the course';
$string['importstagevetresolveskip'] = 'Do not import';
$string['importstagevetresolveapply'] = 'Import the matched lines';
$string['historicalimport'] = 'Import a legacy Excel tracker';
$string['historicalimport_desc'] = 'Bring validated internships and EP internships over from the legacy tracking '
    . 'workbook after student email addresses have been added.';
$string['historicalimport_help'] = 'Imports validated internships only from the “Stages - validation ER” and '
    . '“Stage EP - validation ER” sheets of the legacy workbook. First add a column named exactly “Email” to row '
    . '2 of both sheets and fill it in for every student. Internships are created as validated by the academic '
    . 'office; the number of days becomes both the declared and retained duration. EP internships are stored as '
    . 'complementary internships under the theme selected below. The academic-credit “EP - saisie DEVE” sheet is '
    . 'not imported. A preview is always shown before records are inserted. Optionally, a “Stage à l’étranger” '
    . '(Oui / Non) column and a “Pays” column in a block mark the internship as completed abroad.';
$string['historicalimportfile'] = 'Legacy workbook (.xlsx)';
$string['historicalimporteptheme'] = 'Moodle theme for EP internships';
$string['historicalimportpreviewbutton'] = 'Analyse and preview';
$string['historicalimportpreview'] = 'Preview: {$a} internship(s) ready to import';
$string['historicalimportconfirm'] = 'Confirm import of these internships';
$string['historicalimportwarnings'] = '{$a} warning(s) to review';
$string['historicalimportdone'] = '{$a} legacy internship(s) imported and validated.';
$string['historicalimportcomment'] = 'Validation carried over from the legacy Excel tracker.';
$string['historicalimportnodates'] = 'Dates not recognised — original text retained';
$string['historicalimportnozip'] = 'The PHP ZIP extension required to read XLSX files is unavailable.';
$string['historicalimportinvalidfile'] = 'The file cannot be read as a valid XLSX workbook.';
$string['historicalimporttoolarge'] = 'The workbook is too large to be read: its part {$a->part} takes {$a->size} once decompressed, beyond the limit of {$a->limit}.';
$string['historicalimportnosheets'] = 'The expected legacy sheets are missing from the workbook.';
$string['historicalimportmissingemail'] = 'Sheet “{$a}”: no “Email” column found in row 2.';
$string['historicalimportrownoemail'] = '{$a->sheet}, row {$a->line} ({$a->student}): missing email; row skipped.';
$string['historicalimportnotheme'] = '{$a->sheet}, row {$a->line}: missing theme name.';
$string['historicalimportdateswarning'] = '{$a->sheet}, row {$a->line}: dates not recognised in “{$a->value}”.';
$string['historicalimportunknownemail'] = '{$a->source}: no enrolled student with email “{$a->email}”.';
$string['historicalimportunknownteacher'] = '{$a->source}: referent teacher “{$a->teacher}” was not recognised; '
    . 'the internship will be imported without a referent.';
$string['historicalimportduplicate'] = '{$a}: internship already present or repeated in the workbook; skipped.';
$string['historicalimportselecteptheme'] = 'Select the Moodle theme into which EP internships will be imported.';
$string['historicalimportexpired'] = 'The preview has expired. Upload and analyse the workbook again.';
$string['historicalimportmapthemes'] = 'Map unrecognised themes';
$string['historicalimportmapthemes_help'] = 'Select a Moodle theme for each Excel column heading. The selection will '
    . 'be applied to every internship originating from that column.';
$string['historicalimportexceltheme'] = 'Excel column heading';
$string['historicalimportmoodletheme'] = 'Matching Moodle theme';
$string['historicalimportapplymapping'] = 'Apply mappings';
$string['historicalimportmapallthemes'] = 'A mapping must be selected for every unrecognised theme.';
$string['importteacherscsv'] = 'Import a CSV file';
$string['importteacherscsv_help'] = 'Import a CSV file (saved from Excel via "Save As > CSV"), with the following '
    . 'columns, separated by semicolons or commas, with an optional header row: '
    . '<code>studentemail;teacher1email;teacher2email</code>. The <em>studentemail</em> field must match a student '
    . 'enrolled on the course, <em>teacher1email</em> a potential referent teacher enrolled on the course; '
    . '<em>teacher2email</em> is optional (second referent). Each line replaces the student\'s existing assignment; '
    . 'a line with an unrecognised teacher is skipped and the existing assignment kept.';
$string['importteachersresult'] = '{$a} student(s) updated successfully.';
$string['importerrorunknownteacher'] = 'Line {$a->line}: no potential referent teacher with email "{$a->email}".';
$string['erroractivitybusy'] = 'Another registration of internships or teachers is in progress for this activity. Please try again in a few seconds.';
$string['errorduplicateentryown'] = 'You already have an internship registered on this theme with these same dates.';
$string['errorduplicateentry'] = 'This student already has an internship registered on this theme with these same dates.';
$string['overlapquestion'] = 'This internship overlaps: {$a}. Is it a different internship?';
$string['overlapconfirm'] = 'Yes, it is a different internship: record it';
$string['overlapconfirmrequired'] = 'Tick the box to confirm that it is a different internship, or correct its dates.';
$string['overlapchanged'] = 'Another overlapping internship was recorded in the meantime: check the question and confirm again.';
$string['registerstage'] = 'Register an internship';
$string['editstage'] = 'Edit an internship';
$string['registerstageandconvention'] = 'Request an agreement (outside StageVet)';
$string['registerstageandconvention_help'] = 'For an internship not handled by StageVet, register it yourself and '
    . 'request its agreement in one go. The DEVE will then process your agreement request (editing then '
    . 'signing); self-assessment will only be possible once the agreement is signed.';
$string['stageandconventionregistered'] = 'The internship has been registered and the agreement request sent to the DEVE.';
$string['bulkregisterstages'] = 'Register internships in bulk';
$string['bulkregisterselected'] = 'Register for checked students';
$string['bulkregistersignvethelp'] = 'Internships registered in bulk are considered already signed on StageVet: '
    . 'their agreement status automatically switches to "Signed (StageVet)", without going through this '
    . "plugin's agreement management workflow (no template or PDF to generate or upload). The student's "
    . 'self-assessment is immediately open.';
$string['selectstudents'] = 'Select the students concerned';
$string['selfeval'] = 'Self-assess my internship';
$string['registeredbydeve'] = 'Internships and agreements with French veterinary practices are generated by '
    . 'StageVet. To request an agreement for another type of internship, submit the request below. Once the '
    . 'internship is over, complete your self-assessment and request the teacher\'s evaluation. Agreement '
    . 'requests must be made at least 2 weeks before the internship, or 4 weeks for an internship abroad.';
$string['allmystages'] = 'All my internships';
$string['mandatorythemes'] = 'Mandatory themes';
$string['actions'] = 'Actions';

// Fields.
$string['theme'] = 'Theme';
$string['structure'] = 'Host structure';
$string['datestart'] = 'Start date';
$string['dateend'] = 'End date';
$string['declaredduration'] = 'Declared duration (days)';
$string['retainedduration'] = 'Retained duration (days)';
$string['requiredduration'] = 'Required duration (days)';
$string['requiredduration_help'] = 'Total duration required to validate this theme, regardless of study year (0 = not used). Alternative to setting a duration per year (the "Durations per year" page): use only one of the two methods, not both. For a theme bound to a range of years (e.g. A2 to A4), this duration is checked at the last year of the range, against the theme\'s cumulative entries.';
$string['studyyear'] = 'Study year';
$string['studyyear_unspecified'] = 'Unspecified (all years)';
$string['studyyear_n'] = 'Year {$a}';
$string['minstudyyear'] = 'Minimum study year';
$string['maxstudyyear'] = 'Maximum study year';
$string['studyyearrange_error'] = 'The minimum year must be less than or equal to the maximum year.';
$string['currentstudyyear'] = 'Students\' current study year';
$string['currentstudyyear_help'] = 'Study year (N) of the students enrolled in this course. Used as the reference for the internships they can declare in a convention: year N (normal), N-1 (debt/resit) or N+1 (anticipation). Leave on "Unspecified" to not restrict the choice.';
$string['abroad'] = 'Internship abroad';
$string['requiredabroaddays'] = 'Required international mobility days';
$string['requiredabroaddays_help'] = 'Total number of days abroad each student must accumulate across all their internships (0 = no requirement). Only internships marked "Internship abroad" and mandatory internships (excluding complementary ones) count towards this total.';
$string['abroadtotal'] = 'International mobility';
$string['abroadbeforeyear'] = 'Study year before which mobility is required';
$string['abroaddaysrequired'] = 'Days abroad required';
$string['abroadrule'] = 'International mobility rule (shown to students)';
$string['abroadrule_help'] = 'Free text describing the international mobility conditions for this theme (e.g. eligible countries, minimum continuous duration, partner organisations...). Shown to students when registering an internship on this theme and in their summary.';
$string['studymobility'] = 'Study mobility';
$string['studymobilityvalidated'] = 'The student completed a study mobility (validated by the DEVE)';
$string['studymobilitylocation'] = 'Study mobility location';
$string['studymobilitysummary'] = 'Study mobility validated: {$a}';
$string['studymobilitysaved'] = 'The study mobility has been validated.';
$string['studymobilityremoved'] = 'The study mobility validation has been removed.';
$string['errorstudymobilitylocationrequired'] = 'Enter the study mobility location to validate it.';
$string['studymobilityimport'] = 'Excel import of study mobilities';
$string['studymobilityimport_desc'] = 'Validate the study mobilities of several students at once from an Excel workbook (email, location).';
$string['studymobilityimport_help'] = 'Excel workbook (.xlsx), read from its first sheet. The first row holds the headers, recognised in any order:<ul><li><strong>Email</strong> (required): the student\'s address, enrolled in the course;</li><li><strong>Location</strong>: location of the study mobility, required to validate it;</li><li><strong>Study mobility</strong> (optional): "yes" validates the mobility, "no" removes the validation. Without this column, any row with a location validates the mobility.</li></ul>A row with neither a location nor a "Study mobility" value is ignored; a row with a location but no "Study mobility" value counts as "yes". The template lists the enrolled students and the mobilities already validated.';
$string['studymobilityimporttemplate'] = 'Download the template';
$string['studymobilityimporttemplatefile'] = 'study_mobilities';
$string['studymobilityimportlocationheader'] = 'Location';
$string['studymobilityimportresult'] = 'Study mobilities validated: {$a->validated}; validations removed: {$a->removed}; rows skipped (empty): {$a->skipped}.';
$string['studymobilityimportnoemail'] = 'The first row of the workbook must contain an "Email" column.';
$string['studymobilityimportunknown'] = 'Row {$a->line}: no enrolled student has the address "{$a->email}".';
$string['studymobilityimportduplicate'] = 'Row {$a->line}: several enrolled students have the address "{$a->email}".';
$string['studymobilityimportnolocation'] = 'Row {$a->line} ({$a->email}): missing location, study mobility not validated.';
$string['studymobilityimportbadvalue'] = 'Row {$a->line} ({$a->email}): value "{$a->value}" not recognised in the "Study mobility" column (yes or no expected).';
$string['country'] = 'Country';
$string['workdays'] = 'Actual internship days';
$string['restdayrule'] = 'Reminder: at least one rest day is required each week.';
$string['restdaywarning'] = 'Warning: at least one selected week has no rest day.';
$string['periods'] = 'Internship periods';
$string['stagesummary'] = 'The internship';
$string['conventionfollowup'] = 'Agreement follow-up';
$string['stagestoevaluate'] = 'Internships to evaluate';
$string['adminsectionrequirements'] = 'What students have to do';
$string['adminsectionconventions'] = 'Internship agreements';
$string['adminsectionnotifications'] = 'Notifications';
$string['notifications_desc'] = 'Enable evaluation by the workplace tutor and customize the text of the '
    . 'emails sent by the activity.';
$string['adminsectionteachers'] = 'Student supervision';
$string['adminsectionsetup'] = 'Setting up the activity';
$string['adminsectionpage'] = 'Page';
$string['adminsectionpurpose'] = 'What it is for';
$string['managethemes_desc'] = 'The internship themes offered to students: their name, whether they are mandatory, the study years concerned and the duration required for each.';
$string['manageyearrequirements_desc'] = 'The total internship duration required for each study year, across all themes, as well as the international mobility requirement.';
$string['conventiontemplates_desc'] = 'The PDF templates offered to students when they request an agreement, the logos and the establishment information shown on the first page.';
$string['manageteachers_desc'] = 'Assigning referent teachers to students: each student needs one before they can request their agreement.';
$string['importfromcourse_desc'] = 'Bring themes, templates, logos and establishment information over from another instance of the activity, so you do not have to re-enter everything for each new course.';
$string['transferstudent'] = 'Transfer a student';
$string['transferstudent_desc'] = 'Move a student and all their internships to another instance of the activity (repeating a year, changing cohort, changing course), so that their record follows them instead of staying in the course they are leaving.';
$string['transferstudent_help'] = 'Moves a student and all their internships to another instance of the activity, usually in another course. Internships are moved, not copied: they disappear from this course. A summary of what will be transferred is shown before anything is changed.';
$string['transfertarget'] = 'Destination activity';
$string['transfertarget_help'] = 'Only instances of the activity where you can register internships yourself are offered. The student must already be enrolled on the corresponding course.';
$string['transfersource'] = 'Source activity';
$string['transferpreview'] = 'Prepare the transfer';
$string['transfersummary'] = 'Transfer to perform';
$string['transferentries'] = 'Internships that will be transferred';
$string['transferentrycount'] = 'Number of internships';
$string['transferreportcount'] = 'Internship report documents transferred';
$string['transferconfirm'] = 'Confirm the transfer';
$string['transferirreversible'] = 'The transfer cannot be undone: to bring the student back to this course, you will have to transfer them back from the destination activity.';
$string['transferformerstudent'] = '{$a} (no longer enrolled in the course)';
$string['transferdone'] = '{$a->count} internship(s) of {$a->student} transferred to "{$a->target}".';
$string['transfernotargets'] = 'No other instance of the activity where you can register internships was found.';
$string['transfernoentries'] = 'This student has no internship in this activity: there is nothing to transfer.';
$string['transfernotenrolled'] = 'The student is not enrolled on course "{$a}". Enrol them first: without an enrolment, their internships would not appear on any dashboard in the destination.';
$string['transferunmatchedthemes'] = 'These themes do not exist in the destination activity: {$a}. Create them there first (with exactly the same name), or use "Import from another course": without them, the internships concerned would lose their theme and distort the student record.';
$string['transferunmatchedtemplates'] = 'These agreement templates do not exist in the destination activity: {$a}. The internships concerned will be transferred without a template: their already signed agreement remains available, but regenerating its PDF will require choosing one again.';
$string['transferdroppedanswers'] = '{$a} evaluation answer(s) will be deleted: the matching questions do not exist in the destination themes, or are of a type that does not accept these answers.';
$string['transferreferentteachers'] = 'The referent teacher assignment ({$a}) is not transferred: it belongs to the course. Remember to assign a referent teacher to the student in the destination course.';
$string['rejectstageheading'] = 'Reject the entry';
$string['rejectstageheading_help'] = 'Sends the entry back to the student for correction. The reason below is passed on to them: it is required.';
$string['dates'] = 'Dates';
$string['periodstart'] = 'Start';
$string['periodend'] = 'End';
$string['addperiod'] = 'Add a period';
$string['periods_help'] = 'An internship can have several non-contiguous date ranges (e.g. two separate stays). The student will pick their actual working days among these ranges during their self-evaluation.';
$string['periodsrequired'] = 'Enter at least one date period: the internship dates are derived from them.';
$string['periodtoolong'] = 'A period cannot last more than {$a} days: check the year of its dates.';
$string['periodendbeforestart'] = 'The end date of a period cannot come before its start date.';
$string['periodstartinpast'] = 'An agreement cannot be requested for an internship that has already started: the '
    . 'start date must be today or later. If the internship has already started, contact the administration office.';
$string['selfevalnotstartedyet'] = 'Your internship has not started yet: self-assessment will be available from '
    . 'its start date.';
$string['selfevalfrom'] = 'Self-assessment from {$a}';
$string['periodsoverlap'] = 'Two date periods overlap ({$a->first} and {$a->second}). The same days would be counted twice: adjust them so they do not overlap.';
$string['conventionsignaturedate'] = 'Date: ............................';
$string['noperiodsdefined'] = 'No date range has been defined for this internship yet.';
$string['workdayssaved'] = 'The actual internship days have been saved.';
$string['totalrequiredduration'] = 'Total required duration (days)';
$string['durationperyear'] = 'Per year';
$string['manageyearrequirements'] = 'Total required durations per year';
$string['yearrequirementssaved'] = 'Total durations saved.';
$string['yearrequirements_help'] = 'Total mandatory internship duration required for each study year, across all themes. Complementary internships do not count towards this total.';
$string['yeartotals'] = 'Study year summary';
$string['validatedyears'] = 'Validated: {$a}';
$string['status'] = 'Status';
$string['mandatory'] = 'Mandatory';
$string['sortorder'] = 'Order';
$string['studentselfeval'] = 'Student self-assessment';
$string['teachereval'] = 'Teacher evaluation';
$string['devecomment'] = 'Academic office comment';
$string['student'] = 'Student';
$string['referentteachers'] = 'Referent teachers';
$string['currentreferentteachers'] = 'Current referent teacher(s)';
$string['noreferentteacher'] = 'None';

// Statuses.
$string['status_enregistre'] = 'Registered';
$string['status_evaletudiant'] = 'Self-assessed by student';
$string['status_evalenseignant'] = 'Evaluated by teacher';
$string['status_validedeve'] = 'Validated';
$string['status_nonvalide'] = 'Not validated';
$string['status_annule'] = 'Cancelled';
$string['themedone'] = 'Completed';
$string['themetodo'] = 'To complete';

// Actions / buttons.
$string['addtheme'] = 'Add a theme';
$string['evalquestions'] = 'Evaluation questions';
$string['evaltype'] = 'Applies to form';
$string['evaltype_student'] = 'Student self-assessment';
$string['evaltype_teacher'] = 'Teacher evaluation';
$string['qtype'] = 'Question type';
$string['qtype_checkbox'] = 'Checkboxes (several answers)';
$string['qtype_choice'] = 'Multiple choice (single answer)';
$string['qtype_date'] = 'Date';
$string['qtype_help'] = 'Expected form of the answer:

* **Multiple choice (single answer)**: one of the options entered below, one per line;
* **Checkboxes (several answers)**: one or more of the options entered below;
* **Yes / No**: one of the two answers;
* **Rating (1 to 5)**: a rating, shown as stars;
* **Number**: a numeric value (a decimal comma is accepted);
* **Date**: a calendar date;
* **Short text (one line)**: at most 255 characters;
* **Free comment**: a text over several lines.

In the Excel export (answers sheet), the rating out of 5, the number and the yes/no answer (1 or 0) are also written to numeric columns.';
$string['qtype_number'] = 'Number';
$string['qtype_rating'] = 'Rating (1 to 5)';
$string['qtype_rating_scale'] = '1 = very poor, 5 = excellent';
$string['qtype_shorttext'] = 'Short text (one line)';
$string['qtype_text'] = 'Free comment';
$string['qtype_yesno'] = 'Yes / No';
$string['questionlabel'] = 'Question label';
$string['questionlabelen'] = 'Question label (English, workplace tutor)';
$string['choiceoptions'] = 'Choice options (one per line)';
$string['choiceoptionsen'] = 'Choice options in English (one per line, workplace tutor)';
$string['choiceoptionsrequired'] = 'Please enter at least one option, one per line.';
$string['questionrequired'] = 'Answer required';
$string['noanswer'] = 'Not answered';
$string['savebulkchanges'] = 'Save changes';
$string['evaluate'] = 'Evaluate';
$string['viewevaluation'] = 'View the evaluation';
$string['validate'] = 'Validate';
$string['selectall'] = 'Select all';
$string['bulkvalidateselected'] = 'Validate selection';
$string['pilotage'] = 'Pilotage dashboard';
$string['viewdetails'] = 'View details';
$string['pendingstages'] = 'Pending stages';
$string['totalretainedshort'] = 'Total retained duration';
$string['searchstudent'] = 'Search a student...';
$string['allthemes'] = 'All themes';
$string['allstatuses'] = 'All steps';
$string['resetfilters'] = 'Reset';
$string['registeredon'] = 'Registered on';
$string['markinvalid'] = 'Mark as not validated';
$string['rejectcomment'] = 'Reason for non-validation';
$string['entrynoteditable'] = 'This entry has already been evaluated and can no longer be edited. '
    . 'Only the DEVE can reset it to allow a new submission.';
$string['resetstageentries'] = 'Delete all internships (evaluations, agreements, uploaded reports)';
$string['resetstageteachers'] = 'Delete referent teacher assignments';
$string['resetentry'] = 'Reset (allow a new submission)';
$string['entryreset'] = 'The entry has been reset: a new self-assessment is now possible.';
$string['confirmresetentry'] = 'Reset this entry? The student and the referent teacher will be able to edit it again.';
$string['cancelentry'] = 'Cancel this internship';
$string['confirmcancelentry'] = 'Cancel this internship? The entry will be kept as-is, but its status will '
    . 'permanently change to "Cancelled". Please give a reason below.';
$string['cancelcomment'] = 'Reason for cancellation';
$string['cancelledby'] = 'Cancelled by';
$string['canceltime'] = 'Cancellation date';
$string['stagecancelled'] = 'The internship has been cancelled.';
$string['evaluatedby'] = 'Evaluated by';
$string['onlyunassigned'] = 'Students without a referent only';
$string['selfevalnotifsubject'] = 'Internship self-assessment ready for review - {$a}';
$string['selfevalnotifbody'] = '{$a->student} has just self-assessed their internship "{$a->stage}". '
    . 'You can view and evaluate this entry here: {$a->url}';
$string['generateconvention'] = 'Generate the convention';
$string['viewconvention'] = 'View the convention';
$string['downloadstarting'] = 'The download is starting. You will be taken back to the previous page.';
$string['downloadrestart'] = 'Restart the download';
$string['backtolist'] = 'Back to the list';
$string['includesignatureblock'] = 'Add a signature block (student, workplace supervisor, host '
    . 'organisation representative, referent teacher, establishment) at the bottom of the first '
    . 'page, for a printed convention to be signed by hand.';
$string['conventionsignatures'] = 'Signatures';
$string['conventionsignaturestudent'] = 'The student';
$string['conventionsignaturetutor'] = 'The workplace supervisor';
$string['conventionsignaturehostrepresentative'] = 'The host organisation representative';
$string['conventionsignaturereferentteacher'] = 'The referent teacher';
$string['conventionsignatureestablishment'] = 'The educational establishment';
$string['conventionsignaturename'] = 'Name: {$a}';
$string['conventionsignaturedelegation'] = 'By delegation of the head of establishment';
$string['conventionsignaturedelegationname'] = 'By delegation of the head of establishment: {$a}';
$string['conventionestablishmentsignatory'] = 'Person with signing delegation';
$string['conventionestablishmentsignatory_help'] = 'Name of the person holding a signing delegation from the '
    . 'head of establishment (in place of a signature by the head of establishment themselves). Pre-filled in '
    . 'the signature block of the printed convention, when that option is ticked when generating the convention.';
$string['conventiontitle'] = 'Internship agreement';
$string['conventionestablishment'] = 'Educational establishment';
$string['conventionestablishmentname'] = 'Name';
$string['conventionestablishmentaddress'] = 'Address';
$string['conventionestablishmentrepresentative'] = 'Represented by';
$string['conventionestablishmentrepresentativetitle'] = "Representative's title";
$string['conventionestablishmentphone'] = 'Phone';
$string['conventionestablishmentemail'] = 'Email';
$string['conventionestablishment_help'] = 'This information is displayed on page 1 of every agreement for this '
    . 'internship. Leave a field empty if not applicable; the name defaults to "VetAgro Sup" until set here.';
$string['conventionhoststructure'] = 'Host organisation';
$string['conventionhoststructurename'] = 'Organisation';
$string['conventionstudent'] = 'The intern';
$string['conventionthemeduration'] = 'Theme and duration';
$string['conventionsupervision'] = 'Supervision';
$string['conventiontutor'] = 'Host organisation supervisor';
$string['conventiontemplatemissing'] = 'The PDF file of the selected agreement template is missing. '
    . 'Upload it again from the agreement templates page before generating this agreement.';
$string['conventiontemplateunreadable'] = 'This PDF cannot be read to assemble the agreement (compressed cross-reference table, PDF 1.5 or later, or encrypted file). Save it again as PDF 1.4, or print it to PDF, then upload it again.';
$string['conventionlogoinvalid'] = 'The logo must be a PNG image.';
$string['conventionfpdimissing'] = 'The FPDI library required to generate conventions '
    . '(mod/stage/thirdparty/vendor) could not be found on this site. Contact an administrator.';

// Conventions: request, templates, logos, DEVE workflow.
$string['conventions'] = 'Internship agreements';
$string['requestconvention'] = 'Request the agreement';
$string['requestconventionfor'] = 'Agreement request for {$a}.';
$string['requestconvention_help'] = 'Choose the agreement template matching your internship. '
    . 'The request will then follow the approval, editing and signature workflow; self-assessment will only '
    . 'be possible once the agreement has been signed.';
$string['conventionrequestclosed'] = 'This internship has already been evaluated, validated or cancelled: an agreement can no longer be requested for it.';
$string['conventionalreadyrequested'] = 'The agreement for this internship has already been requested.';
$string['conventionrequested'] = 'The agreement request has been saved.';
$string['conventionrequestexempt'] = 'This internship is exempt from an agreement, so no request can be created.';
$string['conventionnotedited'] = 'The agreement for this internship is not (or no longer) in the "edited" status, '
    . 'so it is not accessible from this link.';
$string['conventionnotgeneratable'] = 'The agreement for this internship cannot be generated in its current status: it must have been edited through the agreement workflow and not be signed yet.';
$string['conventionnotemplatechosen'] = 'No agreement template has been chosen for this internship.';
$string['conventionpaperrequest'] = 'Paper agreement (signature block)';
$string['conventionpaperrequest_help'] = 'Tick if a printed copy of the agreement, with a signature block to fill '
    . 'in by hand, is needed (for example if the host organisation cannot sign electronically). Otherwise, the '
    . 'electronically signed agreement is enough.';
$string['conventionpaperrequestedbystudentonly'] = 'Paper agreement requested by the student.';
$string['conventionpaperrequestedbyteacheronly'] = 'Paper agreement requested by the referent teacher.';
$string['conventionpaperrequestedbyboth'] = 'Paper agreement requested by both the student and the referent teacher.';
$string['conventionnotsignedyet'] = 'The internship agreement must be signed by the DEVE before you can '
    . 'self-assess. Check your agreement status on your dashboard.';
$string['conventionstatus'] = 'Agreement status';
$string['conventionstatus_none'] = 'Not requested';
$string['conventionstatus_requested'] = 'Requested';
$string['conventionstatus_edited'] = 'Edited';
$string['conventionstatus_signed'] = 'Signed';
$string['conventionstatus_signvet'] = 'Signed (StageVet)';
$string['conventionstatus_rejected'] = 'Rejected';
$string['conventionmarksigned'] = 'Mark as signed';
$string['conventionmarkedsigned'] = 'The agreement has been marked as signed: the student and the referent '
    . 'teacher can now proceed with the evaluations. If a signed PDF was provided, it can be downloaded by the '
    . 'student from their dashboard.';
$string['conventionsignedfile'] = 'Signed agreement (PDF)';
$string['conventionsignedfile_help'] = 'Optional: upload the PDF of the actually signed agreement (a scan of the '
    . 'paper document). If provided, the student will be able to download it from their dashboard. Either way, '
    . 'submitting this form moves the internship on to the evaluations.';
$string['conventionsignedfilemissing'] = 'The PDF of the signed agreement was not found.';
$string['downloadsignedconvention'] = 'Download the signed agreement';
$string['noconventionrequests'] = 'No agreement requests yet.';
$string['conventionreview'] = 'Generate the agreement';
$string['conventionreviewfor'] = 'Agreement request from {$a}: check and complete the information below if '
    . 'needed before validating, or reject the request with a comment so the student can correct it.';
$string['conventionteachervalidatefor'] = 'Agreement request from {$a}: check and correct the information below '
    . 'if needed, then validate to send it to the DEVE, or reject it with a comment so the student can correct it.';
$string['conventionnotrequested'] = 'This agreement is not (or no longer) awaiting review.';
$string['validateconvention'] = 'Validate';
$string['rejectconvention'] = 'Reject';
$string['conventionrejectcomment'] = 'Comment (sent to the student if rejected)';
$string['conventionrejected'] = 'The agreement request has been rejected. The student has been notified by email.';
$string['conventionrejectedwithcomment'] = 'Rejected: {$a}';
$string['conventionrejectedby'] = 'Rejected by';
$string['conventionvalidatedby'] = 'Validated by the referent teacher';
$string['conventioneditedby'] = 'Edited by';
$string['conventionsignedby'] = 'Signed by';
// Column labels specific to the Excel export (export.php): the dates of the steps already named
// above, and the information that appears nowhere else as a column.
$string['conventionteachervalidatedby'] = 'Validated by the referent teacher';
$string['conventionrequesttime'] = 'Agreement request date';
$string['conventionteachervalidatetime'] = 'Referent teacher validation date';
$string['conventionedittime'] = 'Agreement editing date';
$string['conventionsigntime'] = 'Agreement signature date';
$string['conventionrejecttime'] = 'Agreement rejection date';
$string['workdayscount'] = 'Number of selected working days';
$string['teachervalidationtime'] = 'Teacher evaluation date';
$string['tutorevaltime'] = 'Workplace tutor evaluation date';
$string['tutorevalbypassedcolumn'] = 'Workplace tutor evaluation skipped';
$string['reportfilescount'] = 'Number of submitted documents';
$string['devevalidatedby'] = 'Validated by the administration office';
$string['devevalidationtime'] = 'Administration office validation date';
$string['timecreated'] = 'Registration date';
$string['exportanswers'] = 'Questionnaire answers';
$string['exportentryid'] = 'Internship ID';
$string['answer'] = 'Answer';
$string['conventionrejectedexplain'] = 'Your agreement request was rejected by the DEVE, for the following '
    . 'reason: "{$a}". Please correct your request below and submit it again.';
$string['conventionrejectednotifsubject'] = 'Internship agreement rejected: {$a}';
$string['conventionrejectednotifbody'] = "Your agreement request for the internship \"{\$a->stage}\" was rejected "
    . "by the DEVE, for the following reason:\n\n{\$a->comment}\n\n"
    . "Please correct your request and submit it again:\n{\$a->url}";
$string['noreferentteacheryet'] = 'No referent teacher has been assigned to you yet for this internship. '
    . 'Please contact the DEVE.';
$string['conventionvalidatedpdferror'] = 'The request was validated, but PDF generation failed: {$a} You will be '
    . 'able to re-download the agreement from this list once the issue is resolved.';
$string['conventionstatus_teacherpending'] = 'Awaiting teacher validation';
$string['conventionstatus_exempt'] = 'No convention';
$string['exemptfromconvention'] = 'Exempt from convention';
$string['exemptfromconvention_help'] = 'If checked, this internship does not require any convention: its convention status is set directly to "No convention" and the student\'s self-evaluation is immediately opened, without waiting for a request or a signature.';
$string['conventionrequireteachervalidation'] = 'Require referent teacher validation before sending to the DEVE';
$string['conventionrequireteachervalidation_help'] = 'If enabled, an agreement request submitted by a student '
    . 'must first be validated by one of their referent teachers before it appears in the list of requests to '
    . 'process for the DEVE. The teacher can also reject the request with a comment, sent back to the student '
    . 'for correction, exactly like a rejection by the DEVE.';
$string['conventionteachervalidation'] = 'Agreement requests to validate';
$string['conventionteachervalidate'] = 'Validate the request';
$string['conventionteachervalidated'] = 'The agreement request has been validated and sent to the DEVE.';
$string['conventionteacherpendingnotifsubject'] = 'Internship agreement to validate: {$a}';
$string['conventionteacherpendingnotifbody'] = 'A student you supervise, or doing an internship in a theme you are in charge of, has submitted an agreement request for '
    . "the internship \"{\$a->stage}\", awaiting your validation before it is sent to the DEVE:\n{\$a->url}";
$string['noconventionteachervalidations'] = 'No agreement requests awaiting your validation.';
$string['generalsettings'] = 'General settings';
$string['conventiontemplates'] = 'Agreement templates';
$string['addconventiontemplate'] = 'Add a template';
$string['conventionrequestdate'] = 'Request date';
$string['conventiontemplatename'] = 'Template name';
$string['conventiontemplatefile'] = 'PDF file (articles, pages 2 to 4)';
$string['conventiontemplatefilerequired'] = 'Please select a PDF file.';
$string['conventiontemplatesaved'] = 'The template has been saved.';
$string['conventiontemplatedeleted'] = 'The template has been deleted.';
$string['conventiontemplateinuse'] = 'Cannot delete: this template is used by at least one agreement request.';
$string['confirmdeleteconventiontemplate'] = 'Delete this agreement template?';
$string['noconventiontemplatesyet'] = 'No agreement template has been created by the DEVE yet.';
$string['conventionlogos'] = 'Agreement logos';
$string['conventionlogos_help'] = 'These two logos (PNG) are displayed at the top of page 1 of every '
    . 'agreement for this internship activity: one on the left, one on the right.';
$string['conventionlogoleft'] = 'Top-left logo';
$string['conventionlogoright'] = 'Top-right logo';
$string['conventionlang'] = 'Agreement language';
$string['conventionlang_fr'] = 'French (standard)';
$string['conventionlang_en'] = 'English';
$string['conventiontemplatelangmismatch'] = 'The selected template does not match the chosen language.';

// Convention: additional information requested from the student.
$string['conventionyearsituation'] = 'Situation';
$string['conventionyearsituation_normal'] = 'Normal year';
$string['conventionyearsituation_redoublant'] = 'Repeating year';
$string['conventionyearsituation_detteue'] = 'Outstanding credit (dette d\'UE)';
$string['conventionstagetype'] = 'Internship type';
$string['conventionstagetype_obligatoire'] = 'Mandatory internship';
$string['conventionstagetype_complementaire'] = 'Additional internship (EP)';
$string['conventionreferentteacher'] = 'Referent teacher';
$string['conventionreferentteacherstatus'] = 'Status';
$string['conventionreferentteacherstatusvalue'] = 'Teacher';
$string['conventionreferentteacheremail'] = 'Email';
$string['conventionbirthdate'] = 'Date of birth';
$string['conventionstudentaddress'] = 'Address';
$string['conventionstudentphone'] = 'Phone';
$string['conventionhostaddress'] = 'Host organisation address';
$string['conventionhostrepresentative'] = 'Represented by';
$string['conventionhostrepresentativetitle'] = "Representative's title";
$string['conventionhostservice'] = 'Department where the internship will take place';
$string['conventionhostphone'] = 'Host organisation phone';
$string['conventionhostemail'] = 'Host organisation email';
$string['conventionhostlocation'] = 'Internship location (if different from the host organisation address)';
$string['conventionhostlocation_help'] = 'Fill this in only if the internship takes place at an address different from the host organisation\'s.';
$string['conventiontutorname'] = 'Name of the host organisation supervisor';
$string['conventiontutorfunction'] = 'Role';
$string['conventiontutorphone'] = 'Phone';
$string['conventiontutoremail'] = 'Email';
$string['conventionmodalities'] = 'Specific internship arrangements (art. 3.2)';
$string['conventionnightpresence'] = 'Night presence';
$string['conventionsundaypresence'] = 'Sunday presence';
$string['conventionholidaypresence'] = 'Public holiday presence';
$string['conventionhomebased'] = 'Home-based internship';
$string['conventionothermodality'] = 'Other specific arrangement';
$string['conventiongratification'] = 'Monthly allowance amount (in euros)';
$string['conventionleave'] = 'Leave and absence authorisations (art. 10.1)';
$string['conventionhasleave'] = 'This internship includes leave or absence authorisations';
$string['conventionleavedays'] = 'Number of leave days';
$string['conventionleavemodalities'] = 'Leave and absence authorisation arrangements';

// Messages.
$string['stagesaved'] = 'Internship saved.';
$string['themesaved'] = 'Theme saved.';
$string['themedeleted'] = 'Theme deleted.';
$string['themevisibilitytoggled'] = "The theme's activation has been updated.";
$string['themevisible_help'] = 'Click Yes/No in the "Visible" column to activate or deactivate a theme for this '
    . 'course. A deactivated theme is no longer offered when registering an internship (by the DEVE or the '
    . 'student), but stays listed here and on internships already registered on it.';
$string['themenametaken'] = 'Another theme of this activity already has this name.';
$string['themeinuse'] = 'Cannot delete: internships use this theme.';
$string['bulkthemessaved'] = 'Themes updated.';
$string['teachersassigned'] = 'Referent teachers updated.';
$string['evalsaved'] = 'Evaluation saved.';
$string['bulkvalidated'] = '{$a} internship(s) validated.';
$string['bulkregisterinvalidtheme'] = 'Choose an active theme of this activity: no internship was registered.';
$string['bulkregisterinvalidvalues'] = 'Invalid year of study, mobility or duration: no internship was registered.';
$string['bulkregistered'] = '{$a} internship(s) registered.';
$string['bulkduplicatesskipped'] = 'Already registered on this theme with these same dates, skipped: {$a}';
$string['bulkoverlapintro'] = 'The following students already have an internship that overlaps these dates: they have not been registered. Tick those for whom it is a different internship.';
$string['bulkoverlapconfirm'] = 'Register the ticked students';
$string['nothemesyet'] = 'No theme has been created yet.';
$string['nomandatorythemes'] = 'No mandatory theme for now.';
$string['nostages'] = 'No internship declared.';
$string['nostudents'] = 'No student enrolled in this course.';
$string['noteachers'] = 'No potential referent teacher enrolled in this course.';
$string['noassignedstudents'] = 'No student assigned to you yet.';
$string['nopendingstages'] = 'No internship pending validation.';
$string['confirmdeletetheme'] = 'Delete this theme?';
$string['totalretained'] = 'Total retained duration: {$a} days';
$string['complementarystages'] = 'Complementary internships (EP)';
$string['summary'] = 'Summary';
$string['summaryitem'] = 'Indicator';
$string['summaryvalue'] = 'Value';
$string['summarytotaldays'] = 'Total duration retained';
$string['summaryyearsdone'] = 'Years completed';
$string['summarythemesdone'] = 'Mandatory themes completed';
$string['summaryabroaddays'] = 'International mobility';
$string['summarycomplementarydays'] = 'Including complementary internships (EP, not counted)';
$string['progressofdays'] = '{$a->retained} / {$a->required} days';
$string['retaineddaysonly'] = '{$a} days';
$string['remainingduration'] = 'Remaining (days)';
$string['objective'] = 'Objective';
$string['yeartotalobjective'] = 'Total duration for the year';
$string['completebyyear'] = 'To be completed by';
$string['numstages'] = '{$a} internship(s) declared';

// Headings.
$string['evaluatestage'] = 'Evaluate the internship of {$a}';
$string['validatestage'] = 'Validate the internship of {$a}';

// Workplace tutor evaluation and email customization.
$string['tutorevaluationenabled'] = 'Enable evaluation by the workplace tutor';
$string['tutorevaluationenabled_help'] = "If enabled, the workplace tutor (the student's supervisor in the "
    . "host organisation, who has no Moodle account) receives an email with a unique token link letting them "
    . "answer the evaluation questionnaire defined for the internship's theme, as soon as the student "
    . "self-assesses. Their answer is then displayed to the referent teacher and to the administration "
    . "office when they carry out their own evaluation.";
$string['emailkeyselfeval'] = 'Self-assessment notification (to the referent teacher)';
$string['emailkeyteacherpending'] = 'Agreement pending validation notification (to the validating teachers)';
$string['emailkeystudentrejected'] = 'Agreement rejected notification (to the student)';
$string['emailkeyconventionready'] = 'Agreement ready to download notification (to the student)';
$string['conventionreadynotifsubject'] = 'Your internship agreement is available: {$a}';
$string['conventionreadynotifbody'] = "Hello {\$a->student},\n\nYour internship agreement for the theme "
    . "\"{\$a->theme}\" has been issued by the administration office: you can now download it from your "
    . "internship dashboard.\n{\$a->url}\n\nPlease print it, have it signed by all parties, then return it "
    . 'to the administration office.';
$string['conventionreadynotified'] = 'The student has been informed by email that their agreement is ready to '
    . 'download.';
$string['conventionreadynotifyfailed'] = 'The email informing the student that their agreement is ready to '
    . 'download could not be sent.';
$string['emailkeytutorrequest'] = 'Invitation to evaluate the internship (to the workplace tutor)';
$string['tutorevalnotifsubject'] = 'Evaluation of {$a}\'s internship';
$string['tutorevalnotifbody'] = 'You are currently supervising {$a->student} during their internship '
    . '"{$a->stage}". Please evaluate this internship by following this link, which does not require an '
    . "account:\n{\$a->url}";
$string['emailkeyconventionreminder'] = 'Unsigned agreement reminder (to the student)';
$string['conventionremindernotifsubject'] = 'Internship agreement not signed: {$a}';
$string['conventionremindernotifbody'] = "Hello {\$a->student},\n\nYour internship \"{\$a->theme}\" starts on "
    . "{\$a->datestart}, in less than {\$a->days} days, and its agreement is still not signed. Without a signed "
    . "agreement, the internship cannot start.\n\n{\$a->situation}\n\n{\$a->url}";
$string['taskconventionreminders'] = 'Send unsigned internship agreement reminders';
$string['tutoremailinvalid'] = 'This tutor email address is invalid: the evaluation invitation cannot be sent. Correct it in the agreement details, then resend the invitation.';
$string['tutoremailisstudent'] = 'The tutor email address is the student\'s own address: the evaluation invitation would be sent to the student. Check it before validating.';
$string['tutoremailiscourseuser'] = 'The tutor email address belongs to {$a}, who is enrolled in this course: check that this person really is the tutor before validating.';
$string['tutorrequestfailed'] = 'The automatic evaluation invitation could not be sent on {$a}. It will not be retried automatically: resend it manually.';
$string['tasktutorevaluationrequests'] = 'Send workplace tutor evaluation invitations';
$string['reportmode'] = 'Internship report';
$string['reportmode_help'] = 'Document submission requested from the student during their self-assessment, '
    . 'like an assignment. Submitted documents can be viewed by the administration office, by the student\'s '
    . 'referent teacher and by the teachers responsible for the theme. "Required" prevents the student from '
    . 'submitting their self-assessment until they have submitted at least one document.';
$string['reportmode_none'] = 'None';
$string['reportmode_optional'] = 'Optional';
$string['reportmode_required'] = 'Required';
$string['reportfiles'] = 'Internship report';
$string['reportfiles_help'] = 'Submit your internship report and any supporting documents here. You can come '
    . 'back to them until you submit your self-assessment.';
$string['savereportfiles'] = 'Save documents';
$string['reportfilessaved'] = 'The documents of your internship report have been saved.';
$string['noreportfiles'] = 'No document submitted.';
$string['reportfilemissing'] = 'This document does not exist or is no longer available.';
$string['reportrequirednotice'] = 'At least one document must be submitted before you can submit your '
    . 'self-assessment.';
$string['reportrequiredmissing'] = 'Your self-assessment was not submitted: at least one document is required '
    . 'for this theme. Submit your internship report below, then submit your self-assessment again.';
$string['downloadallreports'] = 'Download all reports (.zip)';
$string['reportszipname'] = 'internship-reports-{$a}';
$string['noreportstozip'] = 'No document has been submitted for this theme.';
$string['reportszipfailed'] = 'The archive of internship reports could not be built.';
$string['themeteachers'] = 'Responsible teachers';
$string['themeteachers_help'] = 'Teachers responsible for a theme have access to every internship carried out '
    . 'on that theme (the "Internships by theme" tab) and to the reports submitted for them, whoever the '
    . 'students\' referent teachers are. They do not evaluate the internships: evaluation remains the role of '
    . 'each student\'s referent teacher.';
$string['themeteacherscount'] = '{$a} teacher(s)';
$string['mythemestages'] = 'Internships by theme';
$string['nostagesfortheme'] = 'No internship matches this theme.';
$string['evaltype_tutor'] = 'Workplace tutor';
$string['tutorevaluationenabledtheme'] = 'Workplace tutor evaluation for this theme';
$string['tutorevaluationenabledtheme_help'] = 'Only takes effect if workplace tutor evaluation is also enabled '
    . 'globally for this activity (the "Notifications" page). Once that global option is enabled, this lets '
    . 'you offer it for only some themes rather than all of them.';
$string['tutorevalcommentrequired'] = 'Please write your evaluation before sending it.';
$string['tutorevalheading'] = 'Workplace tutor evaluation';
$string['notutoreval'] = 'The workplace tutor has not yet answered their evaluation questionnaire.';
$string['tutorevallink'] = 'Evaluation link to send to the workplace tutor';
$string['tutorevalresend'] = 'Resend the invitation email to the workplace tutor';
$string['tutorevalresent'] = 'The reminder email was sent to the workplace tutor.';
$string['tutorevalresentfailed'] = 'The email could not be sent: the workplace tutor\'s contact details are unknown.';
$string['tutorevalbypass'] = 'Skip this evaluation (stop blocking validation)';
$string['confirmtutorevalbypass'] = 'Skip the workplace tutor evaluation for this internship? '
    . 'The DEVE validation will no longer be blocked by the lack of a response.';
$string['tutorevalbypassed'] = 'The workplace tutor evaluation has been skipped for this internship.';
$string['tutorevalbypassednotice'] = 'The workplace tutor evaluation was skipped by the administration office '
    . 'and no longer blocks validation of this internship.';
$string['tutorevalpagetitle'] = 'Internship evaluation';
$string['tutorevalinvalidtoken'] = 'This evaluation link is no longer valid.';
$string['tutorevalalreadysubmitted'] = 'Your evaluation has been recorded, thank you.';
$string['tutorevalclosed'] = 'This internship\'s file is closed: the evaluation by the internship supervisor is no longer expected. Thank you.';
$string['tutorevalsubmit'] = 'Submit my evaluation';
$string['tutorevalintro'] = 'You are supervising {$a->student} during their internship "{$a->stage}". '
    . 'Please answer the evaluation questionnaire below.';
$string['tutorevalstudentlabel'] = 'Student';
$string['tutorevaldateslabel'] = 'Internship dates';
$string['notifications'] = 'Notifications and emails';
$string['notificationssettings'] = 'Customize the emails sent';
$string['notificationssettings_help'] = "For each email sent by the activity, you can replace the subject "
    . "and body with custom text. Leave both fields empty to use the default text. Custom text is not a "
    . "language string: use the {{variable}} syntax (double curly braces) to insert the available variables, "
    . "listed under each email.";
$string['emailsubject'] = 'Subject';
$string['emailbody'] = 'Message body';
$string['emailavailablevars'] = 'Available variables: {$a}';
$string['emailresettodefault'] = 'Leave both fields empty to use the default text.';

// Confidentialité (RGPD).
$string['supervisedstages'] = 'Internships supervised or processed';
$string['answers'] = 'Answers';
$string['conventiondetails'] = 'Agreement details';
// Internship objectives (documents and checklist per theme).
$string['themeobjectives'] = 'Internship objectives';
$string['themeobjectivefiles'] = 'Objective documents';
$string['themeobjectivefiles_help'] = 'Upload here the documents defining the internship objectives for '
    . 'this theme. Students and teachers can download them from the summary page, and the internship '
    . 'supervisor from the evaluation page they receive by email.';
$string['themeobjectivefilemissing'] = 'This document does not exist or is no longer available.';
$string['themechecklist'] = 'Prerequisites checklist';
$string['themechecklist_help'] = 'The items defined here are shown to the student when they request their '
    . 'agreement: they tick the ones they meet and explain, in a free text '
    . 'field, each item left unticked. The checklist is not part of the agreement; it stays attached to the '
    . 'internship, visible in its details and editable by the registrar and the supervising teacher.';
$string['themechecklistintro'] = 'Tick the prerequisites you meet. For each prerequisite left unticked, '
    . 'explain why in the field provided.';
$string['nochecklistitemsyet'] = 'No prerequisite is defined for this theme.';
$string['checklistitem'] = 'Prerequisite';
$string['checklistitemdescription'] = 'Details';
$string['checklistchecked'] = 'Met';
$string['checklistcomment'] = 'If not met, why?';
$string['checklistcommentrequired'] = 'Explain why this prerequisite is not met.';
$string['checklistnotanswered'] = 'Not answered';
$string['checklistsaved'] = 'The prerequisites checklist has been saved.';
$string['editchecklist'] = 'Edit the checklist';

$string['privacy:metadata:core_files'] = 'Files attached to an internship: the signed agreement and the internship report.';
$string['privacy:metadata:stage_entry'] = 'One record per internship declared by or for a student, with its evaluations and the state of its agreement.';
$string['privacy:metadata:stage_entry:userid'] = 'The student the internship belongs to.';
$string['privacy:metadata:stage_entry:themeid'] = 'The internship theme.';
$string['privacy:metadata:stage_entry:studyyear'] = 'The study year the internship counts towards.';
$string['privacy:metadata:stage_entry:structure'] = 'The host organisation.';
$string['privacy:metadata:stage_entry:country'] = 'The country, for an internship abroad.';
$string['privacy:metadata:stage_entry:datestart'] = 'The internship start date.';
$string['privacy:metadata:stage_entry:dateend'] = 'The internship end date.';
$string['privacy:metadata:stage_entry:status'] = 'How far the internship has progressed through validation.';
$string['privacy:metadata:stage_entry:studentselfeval'] = 'The self-evaluation written by the student.';
$string['privacy:metadata:stage_entry:teacherid'] = 'The supervising teacher assigned to the internship.';
$string['privacy:metadata:stage_entry:teachereval'] = 'The evaluation written by the supervising teacher.';
$string['privacy:metadata:stage_entry:tutoreval'] = 'The evaluation written by the workplace tutor.';
$string['privacy:metadata:stage_entry:deveuserid'] = 'The academic office member who validated the internship.';
$string['privacy:metadata:stage_entry:devecomment'] = 'The comment written by the academic office.';
$string['privacy:metadata:stage_entry:conventionstatus'] = 'The state of the internship agreement.';
$string['privacy:metadata:stage_entry:cancelcomment'] = 'The reason given when the internship was cancelled.';
$string['privacy:metadata:stage_entry:timecreated'] = 'When the internship was recorded.';
$string['privacy:metadata:stage_entry:conventionrejectedby'] = 'The user who rejected the agreement request.';
$string['privacy:metadata:stage_entry:conventionrejectcomment'] = 'The reason given for rejecting the agreement request.';
$string['privacy:metadata:stage_entry:conventionteachervalidatedby'] = 'The referent teacher who validated the agreement request.';
$string['privacy:metadata:stage_entry:conventioneditedby'] = 'The academic office member who edited the agreement.';
$string['privacy:metadata:stage_entry:conventionsignedby'] = 'The academic office member who marked the agreement as signed.';
$string['privacy:metadata:stage_entry:cancelledby'] = 'The academic office member who cancelled the internship.';
$string['privacy:metadata:stage_entry:tutortoken'] = 'The access key sent to the tutor so that they can evaluate the internship without an account.';
$string['privacy:metadata:stage_entry:abroad'] = 'Whether the internship takes place abroad.';
$string['privacy:metadata:stage_entry:declaredduration'] = 'The duration declared for the internship, in days.';
$string['privacy:metadata:stage_entry:retainedduration'] = 'The duration retained by the academic office, in days.';
$string['privacy:metadata:stage_entry:teachertime'] = 'The date of the supervising teacher evaluation.';
$string['privacy:metadata:stage_entry:tutortime'] = 'The date of the workplace tutor evaluation.';
$string['privacy:metadata:stage_entry:tutorbypassed'] = 'Whether the academic office waived the workplace tutor evaluation.';
$string['privacy:metadata:stage_entry:devetime'] = 'The date of the validation by the academic office.';
$string['privacy:metadata:stage_entry:conventionrequesttime'] = 'The date the agreement was requested.';
$string['privacy:metadata:stage_entry:conventionrejecttime'] = 'The date the agreement request was rejected.';
$string['privacy:metadata:stage_entry:conventionteachervalidatetime'] = 'The date the referent teacher validated the agreement request.';
$string['privacy:metadata:stage_entry:conventionthemevalidatetime'] = 'The date the teacher in charge of the theme validated the agreement request.';
$string['privacy:metadata:stage_entry:conventionedittime'] = 'The date the agreement was edited.';
$string['privacy:metadata:stage_entry:conventionsigntime'] = 'The date the agreement was marked as signed.';
$string['privacy:metadata:stage_entry:conventionremindertime'] = 'The date the student was reminded that the agreement was not signed.';
$string['privacy:metadata:stage_entry:canceltime'] = 'The date the internship was cancelled.';
$string['privacy:metadata:stage_entry:timemodified'] = 'When the internship was last modified.';
$string['privacy:metadata:stage_convention_detail:hostrepresentative'] = 'The name of the host organisation representative who signs the agreement.';
$string['privacy:metadata:stage_convention_detail:hostrepresentativetitle'] = 'The position of the host organisation representative.';
$string['privacy:metadata:stage_convention_detail:hostphone'] = 'The phone number of the host organisation.';
$string['privacy:metadata:stage_convention_detail:hostemail'] = 'The email address of the host organisation.';
$string['privacy:metadata:stage_convention_detail:hostaddress'] = 'The postal address of the host organisation.';
$string['privacy:metadata:tutor_email'] = 'The tutor, who has no Moodle account, is invited by email to evaluate the internship.';
$string['privacy:metadata:tutor_email:fullname'] = 'The full name of the student, given in the invitation.';
$string['privacy:metadata:tutor_email:tutoremail'] = 'The email address of the tutor.';
$string['privacy:metadata:tutor_email:url'] = 'The evaluation link, which carries the access key.';
$string['privacy:metadata:stage_convention_detail'] = 'The details gathered to produce the internship agreement.';
$string['privacy:metadata:stage_convention_detail:studentbirthdate'] = 'The student date of birth.';
$string['privacy:metadata:stage_convention_detail:studentaddress'] = 'The student postal address.';
$string['privacy:metadata:stage_convention_detail:studentphone'] = 'The student phone number.';
$string['privacy:metadata:stage_convention_detail:referentteacherid'] = 'The supervising teacher named in the agreement.';
$string['privacy:metadata:stage_convention_detail:tutorname'] = 'The workplace tutor name.';
$string['privacy:metadata:stage_convention_detail:tutorfunction'] = 'The workplace tutor role.';
$string['privacy:metadata:stage_convention_detail:tutorphone'] = 'The workplace tutor phone number.';
$string['privacy:metadata:stage_convention_detail:tutoremail'] = 'The workplace tutor email address.';
$string['privacy:metadata:stage_convention_detail:gratificationamount'] = 'The allowance paid to the student.';
$string['privacy:metadata:stage_entry_period'] = 'The individual periods making up an internship split over several dates.';
$string['privacy:metadata:stage_entry_period:datestart'] = 'The period start date.';
$string['privacy:metadata:stage_entry_period:dateend'] = 'The period end date.';
$string['privacy:metadata:stage_entry_workday'] = 'The individual days worked, for internships counted day by day.';
$string['privacy:metadata:stage_entry_workday:workdate'] = 'A day worked.';
$string['privacy:metadata:stage_answer'] = 'The answers given to the internship questionnaires.';
$string['privacy:metadata:stage_answer:questionid'] = 'The question answered.';
$string['privacy:metadata:stage_answer:answertext'] = 'The answer given.';
$string['privacy:metadata:stage_entry_teacher'] = 'Which supervising teacher is assigned to which student.';
$string['privacy:metadata:stage_entry_teacher:studentid'] = 'The supervised student.';
$string['privacy:metadata:stage_entry_teacher:teacherid'] = 'The supervising teacher.';
$string['privacy:metadata:stage_study_mobility'] = 'Study mobility validated by the DEVE for a student.';
$string['privacy:metadata:stage_study_mobility:userid'] = 'Student who completed the study mobility.';
$string['privacy:metadata:stage_study_mobility:location'] = 'Location of the study mobility.';
$string['privacy:metadata:stage_study_mobility:validatedby'] = 'DEVE member who validated the study mobility.';
$string['privacy:metadata:stage_study_mobility:timemodified'] = 'Date the study mobility was validated.';
$string['privacy:metadata:stage_theme_teacher'] = 'Which teachers are responsible for which internship themes.';
$string['privacy:metadata:stage_theme_teacher:themeid'] = 'The internship theme.';
$string['privacy:metadata:stage_theme_teacher:teacherid'] = 'The teacher responsible for the theme.';
$string['privacy:metadata:stage_entry_checklist'] = 'The answers given by the student to the prerequisites checklist of their internship theme.';
$string['privacy:metadata:stage_entry_checklist:itemid'] = 'The prerequisite being answered.';
$string['privacy:metadata:stage_entry_checklist:checked'] = 'Whether the prerequisite is reported as met.';
$string['privacy:metadata:stage_entry_checklist:explanation'] = 'The explanation given when the prerequisite is not ticked.';
$string['errorrejectreasonrequired'] = 'Give the reason why the internship is not validated: it is passed on to the student.';
$string['errorvalidatecancelled'] = 'Reset the cancelled internship before validating it.';
$string['conventionentrycancelled'] = 'This internship is cancelled: its agreement can no longer be processed. The administration office must reset it first.';
$string['errorentrychanged'] = 'This internship was changed in the meantime (evaluated, validated, rejected or cancelled by someone else): your input was not saved. Check its current state before trying again.';
$string['errornegativeduration'] = 'The duration cannot be negative.';
$string['errorrequiredanswer'] = 'An answer is required for this question: {$a}';
$string['errorinvalidanswer'] = 'Invalid answer for this question: {$a} (select one of the available answers, or enter a number, a date or a short text as the question requires).';
$string['privacy:metadata:stage_entry:tutorrequestfailtime'] = 'The date the automatic tutor evaluation invitation failed.';
$string['privacy:metadata:stage_entry:tutorrequesttime'] = 'The date the tutor evaluation invitation was last sent.';
$string['viewthemeobjectives'] = 'Objectives';
$string['transferunmatchedchecklist'] = '{$a} checklist answer(s) cannot be transferred: add matching prerequisites with unique names to the target theme.';
$string['transferblocked'] = 'The transfer is blocked. Check the mappings in the target activity.';
$string['nothemeobjectivefiles'] = 'No objectives documents have been uploaded for this theme yet.';
$string['themeobjectivespreviewintro'] = 'These are the prerequisites for this theme. You will complete this checklist when requesting your internship agreement.';

// Single theme management page (theme_edit.php).
$string['managetheme'] = 'Manage theme';
$string['backtothemelist'] = 'Back to the theme list';
$string['switchtheme'] = 'Go to another theme';
$string['viewthemestages'] = 'View the internships of this theme';
$string['savethemeandreturn'] = 'Save and return to the list';
$string['themegeneral'] = 'General settings';
$string['themedurationssection'] = 'Required duration';
$string['requireddurationforyear'] = 'Required duration - {$a}';
$string['deletechecklistrow'] = 'Delete this prerequisite (and the students\' answers)';
$string['addchecklistrows'] = 'Add {no} prerequisite(s)';
$string['newquestionrow'] = 'New question (leave empty to ignore)';
$string['addquestionrows'] = 'Add {no} question(s)';
$string['attachquestions'] = 'Reuse questions from other themes';
$string['attachquestions_help'] = 'The selected questions are attached to this theme on save, without being '
    . 'duplicated: any later change applies to every theme using them.';

// Assigning referent teachers directly in the table (teachers.php).
$string['withoutreferent'] = 'No referent';
$string['bulkteacherassign'] = 'Bulk action';
$string['bulkteacherassign_help'] = 'Tick students in the table, or the "all students matching the filter" box to act '
    . 'beyond this page. Changes made in the table are saved at the same time.';
$string['bulkteacher'] = 'Teacher';
$string['bulkteachermode_add'] = 'Add';
$string['bulkteachermode_replace'] = 'Replace current referents with';
$string['bulkteachermode_remove'] = 'Remove';
$string['bulkallfiltered'] = 'all students matching the filter ({$a})';
$string['bulkteacherapply'] = 'Apply';
$string['bulkteachermissing'] = 'Choose the teacher the bulk action applies to. Nothing was saved.';

// Single notifications and conventions pages.
$string['emailcustomized'] = 'customised';
$string['conventiontemplateusedby'] = 'Used by {$a} convention request(s): this template cannot be deleted.';

// StageVet import: student and workplace tutor evaluations, update of existing internships.
$string['importstagevetevalhelp'] = 'Evaluations: the "Évaluation par le maître de stage" and "Évaluation par '
    . 'l’étudiant" columns (optional; headers matched regardless of accents, case or apostrophe style) complete '
    . 'the evaluation of each internship. An internship already present (same student, same theme, overlapping '
    . 'dates) is not created again: it is updated with these evaluations. An empty cell never deletes an '
    . 'evaluation already recorded. As soon as both the student and workplace tutor evaluations are available, the '
    . 'referent teacher receives an email asking them to evaluate the internship. "x/5" ratings are shown as stars.';
$string['importstagevetupdated'] = '{$a} existing internship(s) updated.';
$string['importstagevetunchanged'] = '{$a} existing internship(s) with no new information: unchanged.';
$string['importstagevetevaluations'] = '{$a} evaluation(s) imported.';
$string['importstagevetnotified'] = '{$a} internship(s) now have both evaluations: the referent teacher will be '
    . 'asked by email to evaluate (sent at the next cron run).';
$string['importstagevetreferentfallback'] = '{$a} internship(s) without a recognised tutor in the export: the agreement uses the referent teacher assigned to the student.';
$string['importstagevetunknownreferentsreport'] = '{$a} tutor(s) in the export without a recognised teacher account';
$string['importstagevetreferents_help'] = 'In the StageVet export, the "tutor" is the school\'s referent teacher. These names match no teacher account in the course, by email or by name. The internships were created with the referent teacher assigned to the student; choose an account to replace it in these internships\' agreements. The choice also applies to lines still awaiting a decision.';
$string['importstagevetreferentlabel'] = 'Tutor in the export';
$string['importstagevetreferentretained'] = 'Referent used';
$string['importstagevetreferentaccount'] = 'Teacher account';
$string['importstagevetreferentdefault'] = 'Keep the student\'s referent teacher';
$string['importstagevetreferentnone'] = 'None (no referent assigned)';
$string['importstagevetreferentapply'] = 'Apply these accounts';
$string['importstagevetreferentsapplied'] = '{$a} agreement(s) updated with the chosen teacher account.';
$string['importstagevetnoreferent'] = 'Evaluations complete, but no referent teacher is assigned to: {$a}. '
    . 'Assign one so the internship can be evaluated.';
$string['importstageveterrorambiguous'] = 'Line {$a->line} ({$a->student}, {$a->theme}): several recorded '
    . 'internships match these dates; the line is skipped so as not to update the wrong one.';
$string['importstagevetevalkept'] = 'Line {$a->line} ({$a->student}): "{$a->evaluation}" already entered in the '
    . 'activity, kept as is.';
$string['emailkeyteacherevalrequest'] = 'Evaluation request after evaluations import (to the referent teacher)';
$string['teacherevalrequestnotifsubject'] = 'Internship to evaluate - {$a}';
$string['teacherevalrequestnotifbody'] = 'The student and workplace tutor evaluations are available for the '
    . 'internship of {$a->student} (theme "{$a->theme}", {$a->stage}). Please complete your evaluation: {$a->url}';
$string['ratingoutoffive'] = 'Rating: {$a}';
$string['ratingnotprovided'] = 'Not provided';

// Durations per year: every year editable, empty field = "all years" value.
$string['themedurationsintro'] = 'Enter either a single duration for the whole theme, or durations per year below '
    . '(the single duration, when not zero, takes precedence). The "all years" duration applies to any year left '
    . 'empty; a year filled in, even with 0, uses its own value. Every year can be edited: those in the range chosen '
    . 'in the general settings are highlighted, the others apply to internships recorded in another study year.';
$string['durationusesdefault'] = 'default';
$string['durationinvalid'] = 'Enter a whole number of days, or leave empty.';

// Named evaluation lists (evallists.php, evallist_edit.php).
$string['evallist'] = 'Evaluation list';
$string['evallists'] = 'Evaluation lists';
$string['evallists_desc'] = 'The evaluation questionnaires (student, referent teacher, workplace tutor), each as a '
    . 'named list of questions that themes choose from.';
$string['evallists_help'] = 'An evaluation list groups the questions of one form (student self-assessment, referent '
    . 'teacher or workplace tutor evaluation). Each theme chooses, on its management page, the list used for each of '
    . 'its forms; the same list can serve several themes. Without a list, the form is a free comment.';
$string['evallistname'] = 'List name';
$string['evallisttype'] = 'Applies to form';
$string['evallisttype_help'] = 'The form this list is for. It is fixed on creation: a theme chooses one list per form.';
$string['evallistsaveandreturn'] = 'Save and return';
$string['evallistquestionsintro'] = 'Edit the questions directly below; fill in a blank row to create one. A question '
    . 'that also belongs to other lists is changed for all of them.';
$string['removequestionrow'] = 'Remove this question from the list';
$string['removequestionrow_help'] = 'The question is removed from this list only. If it belongs to no other list, it '
    . 'is deleted together with the answers already recorded.';
$string['questionsharedwithlists'] = 'Also in: {$a}';
$string['evallistquestionhasanswers'] = 'This question already has answers: it cannot be removed from the list.';
$string['evallistqtypeblocked'] = 'Nothing was saved: these questions already have answers that their new type would make unreadable: {$a}. Only changes from single choice to checkboxes, from short text to free comment and from rating to number are allowed; otherwise, create a new question.';
$string['evallistquestionsblocked'] = 'Nothing was saved: these questions already have answers and cannot be removed from the list: {$a}. The answers of internships already evaluated would be lost.';
$string['evallistsaved'] = 'Evaluation list saved.';
$string['evallistadd'] = 'Create an evaluation list';
$string['evallistsmanage'] = 'Manage all lists';
$string['evallistusedby'] = 'Used by themes: {$a}';
$string['evallistunused'] = 'No theme uses this list yet.';
$string['evallistunusedshort'] = 'None';
$string['evallistthemes'] = 'Themes';
$string['evallistinuse'] = 'Answers have already been recorded for the questions of this list: it cannot be deleted. '
    . 'You can remove it from the themes that use it.';
$string['evallistdeleted'] = 'Evaluation list deleted.';
$string['noevallistsyet'] = 'No evaluation list has been created yet.';
$string['confirmdeleteevallist'] = 'Delete this list? Themes using it will fall back to a free comment, and its '
    . 'questions that belong to no other list will be deleted.';
$string['evallistnone'] = 'No list (free comment)';
$string['evallistedit'] = 'Edit the list';
$string['themeevallistsintro'] = 'Choose the list of questions used for each evaluation form of this theme. Lists are '
    . 'edited on their own page; the same list can serve several themes.';

// Convention templates listed, edited on their own page (convention_template.php).
$string['conventiontemplate'] = 'Agreement template';
$string['conventiontemplatelist'] = 'Templates';
$string['conventiontemplateusage'] = 'Agreement requests';
$string['conventiontemplatenofile'] = 'No PDF';
$string['periodremove'] = 'Remove this period';
$string['evallistnew'] = 'New list';
$string['evallistfortheme'] = 'When saved, this list will be chosen for the theme "{$a}".';

// Probable duplicates between imports (StageVet, historical tracking).
$string['importstagevetnotifyskipped'] = '{$a} internship(s) with complete evaluations did not trigger an evaluation '
    . 'request: the student already has a validated internship that is probably the same one.';
$string['importstagevetduplicatesreport'] = '{$a} line(s) look like an internship already recorded';
$string['importstagevetduplicates_help'] = 'No internship of the same theme matches these lines, but the student '
    . 'already has an internship that could be the same one: overlapping dates under another theme, or an '
    . 'internship without dates (for instance taken from an old tracking file). For each line, attach it to that '
    . 'internship (its evaluations are added, its validation untouched), create a new internship, or do not import '
    . 'it. The file does not need to be uploaded again.';
$string['importstagevetduplicatefile'] = 'Internship in the export';
$string['importstagevetduplicatedecision'] = 'Decision';
$string['importstagevetduplicateattach'] = 'Attach to: {$a}';
$string['importstagevetduplicatenew'] = 'Create a new internship';
$string['importstagevetduplicateapply'] = 'Apply these decisions';
$string['historicalimportduplicatecolumn'] = 'Probable duplicate';
$string['historicalimportprobableduplicate'] = 'Probable duplicate of:';
$string['historicalimportforce'] = 'Import anyway';
$string['historicalimportduplicateswarning'] = '{$a} line(s) look like an internship already recorded (same dates, '
    . 'or same theme without dates). They will only be imported if you tick "Import anyway".';
$string['historicalimportduplicatesskipped'] = '{$a} probable duplicate(s) not imported.';
$string['importcancelledmatch'] = 'matches an internship cancelled on {$a->date}: {$a->entry}';
$string['importduplicatessincepreview'] = '{$a} internship(s) recorded in the meantime, since the preview, not imported: preview the file again to review them.';
$string['exportnumericvalue'] = 'Numeric value';
$string['exportratingoutoffive'] = 'Rating (out of 5)';
$string['entryquestionnaire'] = 'Questionnaire';
$string['entryquestionnaireanswer'] = 'Answer';
$string['entryquestionnairecomment'] = 'Free comment';
$string['entryquestionnairequestion'] = 'Question';
$string['entryquestionnairerespondent'] = 'Respondent';
$string['entryquestionnairesexport'] = 'Export the internship questionnaires';
$string['entryquestionnairesexportexcel'] = 'Questionnaires as Excel';
$string['entryquestionnairesexportpdf'] = 'Questionnaires as PDF';
$string['entryquestionnairesfilename'] = 'questionnaires_{$a->student}_internship_{$a->entryid}';
$string['entryquestionnairesgeneratedon'] = 'Document generated on {$a}';
$string['entryquestionnairesnone'] = 'No questionnaire was offered or filled in for this internship.';
$string['entryquestionnairestitle'] = 'Internship questionnaires - {$a}';

// Events (Moodle logs).
$string['evententrycreated'] = 'Internship registered';
$string['evententryedited'] = 'Internship edited';
$string['evententrytutorbypassed'] = 'Tutor evaluation bypassed';
$string['evententrystudentevaluated'] = 'Self-evaluation submitted';
$string['evententryteacherevaluated'] = 'Internship evaluated by referent teacher';
$string['evententrytutorevaluated'] = 'Internship evaluated by tutor';
$string['evententryvalidated'] = 'Internship validated by academic office';
$string['evententryrejected'] = 'Internship not validated';
$string['evententryreset'] = 'Internship reset';
$string['evententrycancelled'] = 'Internship cancelled';
$string['evententrydeleted'] = 'Internship deleted';
$string['eventconventionrequested'] = 'Agreement requested';
$string['eventconventionteachervalidated'] = 'Agreement request validated by referent teacher';
$string['eventconventionedited'] = 'Agreement edited';
$string['eventconventionsigned'] = 'Agreement signed';
$string['eventconventionrejected'] = 'Agreement request rejected';
$string['eventconventionexemptionchanged'] = 'Agreement exemption changed';

// Bulk deletion of internships by the academic office (delete_entries.php).
$string['deleteentries'] = 'Delete internships';
$string['deleteentries_help'] = 'Permanently deletes internships, for example to undo a wrong import. Tick the internships to delete, or delete at once all those matching the filters; the “Registered on” filter finds the internships created on a given day, hence by the same import. A warning screen then summarises the internships concerned and asks for a double confirmation. To merely stop an internship, use “Cancel this internship” instead, which keeps it.';
$string['deleteentriesalldays'] = 'All registration dates';
$string['deleteentriesday'] = 'Registered on {$a->date} ({$a->count})';
$string['deleteentriesselected'] = 'Delete ticked internships';
$string['deleteentriesallfiltered'] = 'Delete the {$a} filtered internships';
$string['deleteentriesnone'] = 'No internship of this activity was selected.';
$string['deleteentrieswarning'] = 'Warning: {$a} internship(s) will be permanently deleted. This cannot be undone.';
$string['deleteentrieswarning_details'] = 'Also deleted: their date ranges and working days, agreement data, evaluations and questionnaire answers, checklists, signed agreements and uploaded reports. The progress of the students concerned is recalculated without these internships.';
$string['deleteentrieswarning_validated'] = 'Among them, {$a} internship(s) are validated by the academic office: their durations will no longer count towards the students\' progress.';
$string['deleteentrieswarning_export'] = 'As a precaution, <a href="{$a->url}">export the internships to Excel first</a>: that file will allow restoring them if needed.';
$string['deleteentriescount'] = 'Number of internships';
$string['deleteentrieslist'] = 'Show the {$a} internships concerned';
$string['deleteentriesunderstood'] = 'I understand that these internships will be permanently deleted.';
$string['deleteentriestypecount'] = 'To confirm, type the number of internships to delete ({$a}):';
$string['deleteentriesfinal'] = 'Permanently delete the {$a} internships';
$string['deleteentriesconfirmmismatch'] = 'Nothing was deleted: tick the confirmation box and type exactly the number of internships to delete ({$a}).';
$string['deleteentriesdone'] = '{$a} internship(s) deleted.';

// Questionnaire de demande de stage, SIRET et validation de la demande (0.6.0).
$string['evaltype_request'] = 'Internship request questionnaire';
$string['conventionvalidator'] = 'Who validates the request';
$string['conventionvalidator_help'] = 'Who validates an agreement request before it reaches the academic office: the student\'s referent teacher, a teacher in charge of the internship theme, or both. They decide on the basis of the agreement information and of the answers to the theme\'s request questionnaire. A theme with no teacher in charge is validated by the referent.';
$string['conventionvalidator_referent'] = 'Referent teacher';
$string['conventionvalidator_themeteacher'] = 'Teacher in charge of the theme';
$string['conventionvalidator_both'] = 'Referent teacher and teacher in charge of the theme';
$string['conventionsiret'] = 'SIRET number of the host organisation';
$string['conventionsiret_help'] = 'Optional. The 14-digit SIRET number of the host organisation establishment, as shown on its documents; spaces are allowed.';
$string['conventionsiretinvalid'] = 'This SIRET number is not valid: 14 digits are expected, with a correct check digit.';
$string['requestanswersexport'] = 'Export the answers to the internship request questionnaire';
$string['requestanswersfilename'] = 'request_questionnaire_{$a}';
$string['requestquestionnaire'] = 'Internship request questionnaire';
$string['requestquestionnaireintro'] = 'Your answers are sent with the agreement request: they help the teachers who validate the request.';
$string['conventionvalidationalreadygiven'] = 'You have already validated this request; it is waiting for the other validation.';
$string['conventionvalidationpending'] = 'Your validation has been recorded. The request is waiting for the other validation before being sent to the academic office.';
$string['conventionvalidationby_referent'] = 'Referent teacher';
$string['conventionvalidationby_themeteacher'] = 'Teacher in charge of the theme';
$string['conventionvalidationdone'] = 'validated by {$a}';
$string['conventionvalidationwaiting'] = 'awaited';
$string['conventionvalidationline'] = '{$a->role}: {$a->state}';
$string['privacy:metadata:stage_entry:conventionthemevalidatedby'] = 'The teacher in charge of the theme who validated the agreement request.';
$string['privacy:metadata:stage_convention_detail:siret'] = 'The SIRET number of the host organisation.';
$string['privacy:metadata:stage_convention_detail:yearsituation'] = 'The student situation in their study year (normal, repeating the year, outstanding course units).';
$string['privacy:metadata:stage_convention_detail:stagetype'] = 'The type of internship (mandatory or complementary).';
$string['privacy:metadata:stage_convention_detail:hostservice'] = 'The department of the host organisation.';
$string['privacy:metadata:stage_convention_detail:hostlocation'] = 'The place where the internship takes place.';
$string['privacy:metadata:stage_convention_detail:nightpresence'] = 'Whether the student is present at night.';
$string['privacy:metadata:stage_convention_detail:sundaypresence'] = 'Whether the student is present on Sundays.';
$string['privacy:metadata:stage_convention_detail:holidaypresence'] = 'Whether the student is present on public holidays.';
$string['privacy:metadata:stage_convention_detail:homebased'] = 'Whether the student works from home.';
$string['privacy:metadata:stage_convention_detail:othermodality'] = 'Other working arrangements of the internship.';
$string['privacy:metadata:stage_convention_detail:hasleave'] = 'Whether the student has leave during the internship.';
$string['privacy:metadata:stage_convention_detail:leavedays'] = 'The number of days of leave.';
$string['privacy:metadata:stage_convention_detail:leavemodalities'] = 'The arrangements for the leave.';
$string['privacy:metadata:stage_convention_detail:paperrequestedbystudent'] = 'Whether the student asked for a paper agreement.';
$string['privacy:metadata:stage_convention_detail:paperrequestedbyteacher'] = 'Whether the referent teacher asked for a paper agreement.';
$string['stageandconventionpending'] = 'The internship has been registered. The agreement request is waiting for your teachers\' validation before reaching the DEVE.';
$string['conventionthemevalidatedby'] = 'Validated by the teacher in charge of the theme';
$string['conventionthemevalidatetime'] = 'Theme teacher validation date';

// Themes with offered organisations: student wishes and matching.
$string['placementoffers'] = 'Offered organisations';
$string['placementintro'] = 'For this theme, the institution offers a list of host organisations. Each student ranks their wishes until the closing date; the matching then assigns them to one of their wishes, within the available places, and their agreement request is prefilled with the organisation\'s details.';
$string['placementenabled'] = 'Offer organisations to students (wishes and matching)';
$string['placementenabled_help'] = 'When ticked, students rank their wishes among the organisations offered for this theme, then are assigned to one of them. The list of organisations is managed with the "Manage offered organisations" button, once the theme is saved.';
$string['placementchoices'] = 'Number of wishes to rank';
$string['placementchoices_help'] = 'Number of organisations each student must rank in order of preference. If fewer organisations are offered, the student ranks all of them.';
$string['placementchoicesinvalid'] = 'Enter a number of wishes of at least 1.';
$string['placementdeadline'] = 'Wishes closing date and matching';
$string['placementdeadline_help'] = 'Until this date, students record and change their wishes. On this date, wishes are closed and the matching runs automatically within the hour; each student receives the result by email. Without a date, wishes stay open until the matching is started from the "Wishes and matching" page.';
$string['placementofflist'] = 'Allow agreement requests outside the offered organisations';
$string['placementofflist_help'] = 'When ticked, a student may still request an agreement for this theme with an organisation that is not on the list. The organisation\'s SIRET number is then required, except for an internship abroad. When unticked, only a student assigned to an offered organisation can submit a request; the DEVE can still register an internship itself.';
$string['placementreopen'] = 'Reopen wishes (the matching has already run)';
$string['placementreopen_help'] = 'The matching has already run for this theme. Tick this box and set a new closing date to reopen wishes: existing assignments are kept, and only students without an assignment will be matched on the new date, on the remaining places.';
$string['placementmanageoffers'] = 'Manage offered organisations ({$a})';
$string['placementsavefirst'] = 'Save the theme to be able to add its offered organisations.';
$string['backtotheme'] = 'Back to the theme';
$string['placementdisabledwarning'] = 'Offered organisations are not enabled for this theme: students do not see this list. Enable them in the theme settings.';
$string['placementoffer'] = 'Offered organisation';
$string['placementaddoffer'] = 'Add an organisation';
$string['placementeditoffer'] = 'Edit the organisation';
$string['placementoffersaved'] = 'Organisation saved.';
$string['placementofferdeleted'] = 'Organisation deleted.';
$string['placementofferdeleteconfirm'] = 'Remove "{$a}" from the offered organisations? Wishes naming it will be removed.';
$string['placementofferinuse'] = 'This organisation cannot be deleted: students are assigned to it. Remove or move their assignments first.';
$string['placementplaces'] = 'Places';
$string['placementplaces_help'] = 'Number of students the organisation can host. The matching never assigns more students to it.';
$string['placementplacesinvalid'] = 'Enter at least one place.';
$string['placementofferdescription'] = 'Details';
$string['placementofferdescription_help'] = 'Text shown to students in the list of organisations: activity, hosting period, special conditions.';
$string['placementofferprefill'] = 'These details prefill the agreement request of the student assigned to the organisation. None is required: the student will enter whatever is missing.';
$string['placementoffercountry'] = 'Country (organisation abroad)';
$string['placementoffercountry_help'] = 'Fill in only for an organisation located outside France: the assigned student\'s internship will then be registered as an internship abroad.';
$string['placementofferplace'] = 'Location';
$string['placementwishcount'] = 'Wishes received';
$string['placementfirstwishcount'] = 'As first wish';
$string['placementassignedcount'] = 'Students assigned';
$string['placementofferssummary'] = '{$a->offers} organisation(s) offered, {$a->places} place(s) in total. {$a->students} student(s) have recorded wishes; each ranks {$a->choices} organisation(s).';
$string['placementnooffers'] = 'No organisation is offered for this theme yet. Add one by hand, import an Excel workbook or pick organisations from previous internships.';
$string['placementimport'] = 'Import organisations (Excel)';
$string['placementimport_help'] = 'Import an Excel workbook (.xlsx) whose first row holds the column headings. Only the "Organisation" column is required; columns may come in any order and the number of places defaults to 1. An organisation already offered (same SIRET, or otherwise same name) is updated from the filled cells of its row, the others are added. The downloadable template lists the organisations already offered.';
$string['placementimporttemplate'] = 'Download the Excel template';
$string['placementimporttemplatefile'] = 'offered_organisations';
$string['placementimportresult'] = '{$a->added} organisation(s) added, {$a->updated} updated.';
$string['placementimportnoname'] = '"Organisation" column not found: the first row of the workbook must hold the column headings.';
$string['placementimportnonameline'] = 'Row {$a->line}: organisation name missing.';
$string['placementimportbadplaces'] = 'Row {$a->line} ({$a->name}): unreadable number of places ("{$a->value}").';
$string['placementimportbadsiret'] = 'Row {$a->line} ({$a->name}): invalid SIRET number ("{$a->value}").';
$string['placementimportbademail'] = 'Row {$a->line} ({$a->name}): invalid supervisor email ("{$a->value}").';
$string['placementcolname'] = 'Organisation';
$string['placementcolplaces'] = 'Places';
$string['placementcoldescription'] = 'Details';
$string['placementcoladdress'] = 'Address';
$string['placementcolrepresentative'] = 'Representative';
$string['placementcolrepresentativetitle'] = 'Representative\'s title';
$string['placementcolservice'] = 'Department';
$string['placementcolphone'] = 'Phone';
$string['placementcolemail'] = 'Email';
$string['placementcolsiret'] = 'SIRET';
$string['placementcollocation'] = 'Internship location';
$string['placementcolcountry'] = 'Country';
$string['placementcoltutorname'] = 'Supervisor';
$string['placementcoltutorfunction'] = 'Supervisor\'s role';
$string['placementcoltutorphone'] = 'Supervisor\'s phone';
$string['placementcoltutoremail'] = 'Supervisor\'s email';
$string['placementpick'] = 'Pick from previous internships';
$string['placementpick_help'] = 'Choose the activity whose host organisations to reuse (this cohort or another cohort you manage), then tick the organisations to offer. Each organisation is taken with the details of its most recent internship; you can then correct them and adjust the number of places.';
$string['placementpicksource'] = 'Internships of';
$string['placementpickcurrent'] = 'This activity';
$string['placementpickallthemes'] = 'All themes';
$string['placementpickshow'] = 'Show';
$string['placementpicknone'] = 'No registered internship matches this selection.';
$string['placementpickselect'] = 'Offer';
$string['placementpickselectname'] = 'Offer {$a}';
$string['placementpickalready'] = 'Already offered';
$string['placementpickcount'] = 'Internships';
$string['placementpicklast'] = 'Last internship';
$string['placementpickadd'] = 'Add the ticked organisations';
$string['placementpickresult'] = '{$a->added} organisation(s) added, {$a->skipped} already offered.';
$string['placementmatching'] = 'Wishes and matching';
$string['placementstateopen'] = 'Wishes are open, with no closing date: the matching is to be started from this page.';
$string['placementstateopenuntil'] = 'Wishes are open until {$a}; the matching will run automatically on that date.';
$string['placementstateclosed'] = 'Wishes closed since {$a}: the matching will run at the next scheduled task run, within the hour.';
$string['placementstatematched'] = 'Matching run on {$a}.';
$string['placementmatchingsummary'] = '{$a->students} student(s) enrolled, {$a->withwishes} with wishes and {$a->assigned} assigned. {$a->places} place(s) offered, {$a->free} free.';
$string['placementmatchexplain'] = '{$a} student(s) have wishes and no assignment yet. The matching draws them in random order; in that order, each receives the highest-ranked of their wishes that still has a place. Existing assignments are not changed.';
$string['placementmatchnow'] = 'Run the matching now';
$string['placementmatchagain'] = 'Run a complementary round';
$string['placementmatchnotify'] = 'Notify students by email (sent within the next few minutes)';
$string['placementmatchconfirm'] = 'Run the matching? Wishes will be closed and students assigned to organisations.';
$string['placementmatchingdone'] = 'Matching done: {$a->assigned} student(s) assigned, {$a->unassigned} without assignment.';
$string['placementmatchingstale'] = 'The matching was not run: another round has been recorded since this page was displayed (double click, or another tab). Check the result below before running a complementary round.';
$string['placementexport'] = 'Export wishes and assignments';
$string['placementexportfilename'] = 'assignments_{$a}';
$string['placementwishes'] = 'Wishes';
$string['placementassignment'] = 'Assigned organisation';
$string['placementassignmentof'] = 'Organisation assigned to {$a}';
$string['placementsatisfiedwish'] = 'Wish granted';
$string['placementnoassignment'] = 'No assignment';
$string['placementnowishesyet'] = 'No wishes';
$string['placementfreeplaces'] = '{$a->free} of {$a->places} place(s) free';
$string['placementsaveassignments'] = 'Save assignments';
$string['placementassignmentssaved'] = '{$a} assignment(s) changed.';
$string['placementofferfull'] = 'this organisation has no free place left.';
$string['placementwishrank'] = 'Wish no. {$a}';
$string['placementoutsidewishes'] = 'Outside wishes';
$string['placementnotavailable'] = 'This theme does not offer organisations.';
$string['placementopen'] = 'Wishes are open.';
$string['placementopenuntil'] = 'Wishes are open until {$a}.';
$string['placementmatchingrule'] = 'At closing, students are drawn in random order; in that order, each receives the highest-ranked of their wishes that still has a place. So rank your wishes by your true preferences: you have nothing to gain by ordering them otherwise.';
$string['placementclosedwaiting'] = 'Wishes are closed: the matching is in progress, you will receive the result by email.';
$string['placementassignedto'] = 'You are assigned to: <strong>{$a->name}</strong> ({$a->rank}).';
$string['placementcompleterequest'] = 'Complete my agreement request';
$string['placementrequestdone'] = 'Agreement request submitted.';
$string['placementviewoffers'] = 'View offered organisations';
$string['placementmakewishes'] = 'Rank my wishes';
$string['placementeditwishes'] = 'Change my wishes';
$string['placementwishessaved'] = '{$a} wish(es) recorded.';
$string['placementnowishes'] = 'You have not recorded any wishes yet.';
$string['placementofflistinfo'] = 'You may also request an agreement for this theme with an organisation outside this list: its SIRET number is then required, except for an internship abroad.';
$string['placementresultnone'] = 'No organisation has been assigned to you: all your wishes were full, or you had not recorded any. Contact the DEVE.';
$string['placementresultnoneofflist'] = 'No organisation has been assigned to you: all your wishes were full, or you had not recorded any. You may request an agreement with an organisation outside the list (SIRET number required, except for an internship abroad), or contact the DEVE.';
$string['placementresultassigned'] = 'You are assigned to: {$a}.';
$string['placementmywishes'] = 'My wishes';
$string['placementwishesexplain'] = 'Rank {$a} different organisation(s) in order of preference. You can change your wishes until they close.';
$string['placementsavewishes'] = 'Save my wishes';
$string['placementwithdrawwishes'] = 'Withdraw my wishes';
$string['placementwithdrawconfirm'] = 'Withdraw all your wishes for this theme?';
$string['placementwishesrecorded'] = 'Your wishes are recorded.';
$string['placementwisheswithdrawn'] = 'Your wishes are withdrawn.';
$string['placementwishesclosed'] = 'Wishes are closed for this theme.';
$string['placementalreadyassigned'] = 'You are already assigned to an organisation for this theme.';
$string['placementwishesduplicate'] = 'Each organisation may appear only once in your wishes.';
$string['placementwishesunknown'] = 'One of the chosen organisations is not offered for this theme.';
$string['placementwishesincomplete'] = 'Rank the requested number of wishes, leaving no rank empty.';
$string['placementofferslist'] = 'Organisations offered for this theme';
$string['placementnooffersyet'] = 'No organisation is offered for this theme yet.';
$string['placementnotusable'] = 'You have no assignment to use for this theme, or your agreement request has already been submitted.';
$string['placementprefilled'] = 'Your request is prefilled with the details of the organisation you are assigned to: {$a}. Check them and complete the rest of the form.';
$string['placementrequired'] = 'This theme goes through the organisations offered by the institution: the agreement request is submitted from your assignment, in the "Offered organisations" box of the activity page.';
$string['placementsiretrequired'] = 'The organisation\'s SIRET number is required for a request outside the offered organisations, except for an internship abroad.';
$string['emailkeyplacementresult'] = 'Result of the matching to offered organisations (to the student)';
$string['placementresultnotifsubject'] = 'Offered organisations, result of your assignment: {$a}';
$string['placementresultnotifbody'] = "Hello {\$a->student},\n\nThe wishes for the theme \"{\$a->theme}\" have been matched.\n\n{\$a->result}\n\nSee the result and submit your agreement request:\n{\$a->url}";
$string['taskplacementmatching'] = 'Offered organisations: reminders before closing and matching of wishes';
$string['privacy:metadata:stage_placement_wish'] = 'A student\'s wishes among the organisations offered for a theme.';
$string['privacy:metadata:stage_placement_wish:userid'] = 'The student who made the wish.';
$string['privacy:metadata:stage_placement_wish:offerid'] = 'The offered organisation chosen.';
$string['privacy:metadata:stage_placement_wish:wishrank'] = 'The preference rank of the wish.';
$string['privacy:metadata:stage_placement_assign'] = 'A student\'s assignment to an organisation offered for a theme.';
$string['privacy:metadata:stage_placement_assign:userid'] = 'The assigned student.';
$string['privacy:metadata:stage_placement_assign:offerid'] = 'The organisation the student is assigned to.';
$string['privacy:metadata:stage_placement_assign:wishrank'] = 'The rank of the wish granted.';
$string['privacy:metadata:stage_placement_assign:assignedby'] = 'The DEVE member who decided the assignment, if any.';
$string['placementassignany'] = 'Assign outside wishes';
$string['placementassignanybutton'] = 'Assign';
$string['placementassignmentused'] = 'the student\'s agreement request has already been submitted from this assignment; cancel the internship first.';
$string['placementassignmentsrefused'] = 'No assignment was changed.';
$string['placementstructuremismatch'] = 'This request starts from your assignment: it must be for the organisation assigned to you, "{$a}". For another organisation, submit an ordinary request, if the theme allows it.';
$string['placementsiretmismatch'] = 'The SIRET number does not match that of the organisation assigned to you ({$a}).';
$string['placementcountryrequired'] = 'Enter the country of the internship (outside France): without a country, the organisation\'s SIRET number is required.';
$string['placementdeadlinepast'] = 'This date is already past: the matching would run within the hour, with no wishes. Choose a future date, or disable the date to run the matching by hand.';
$string['placementplacesbelowassigned'] = '{$a} student(s) are already assigned to this organisation: enter at least as many places, or remove assignments first.';
$string['placementmode'] = 'Matching rule';
$string['placementmode_help'] = "\"Random draw\": students are drawn in random order; in that order, each receives the highest-ranked of their wishes that still has a place. Nobody gains by ranking wishes other than by true preference, but a student may stay unassigned although another order would have placed them.\n\n\"Most students placed\": among all possible assignments, the matching keeps the one that places the most students, then the one that places them on their best wishes; ties are broken by the random draw. More students are placed, but a student may gain by ranking wishes strategically.";
$string['placementmodedraw'] = 'Random draw';
$string['placementmodemaxplaced'] = 'Most students placed';
$string['placementmodecurrent'] = 'Matching rule: {$a}.';
$string['placementmatchingrulemaxplaced'] = 'At closing, the matching places as many students as possible, giving each the best of their wishes compatible with the others; a random draw breaks ties.';
$string['placementcomplementaryround'] = 'Complementary round: only organisations that still have a free place are offered.';
$string['placementwishesmissing'] = 'Your wishes are incomplete: the list of organisations has changed since you recorded them, or some of the organisations you ranked have no place left. Rank {$a} more, otherwise the matching will only use those you have already ranked.';
$string['placementincompletecount'] = '{$a} student(s) have incomplete wishes: organisations were added or removed since they recorded them, or the ones they ranked have no place left. They will be reminded before closing.';
$string['placementofflistdone'] = 'You have submitted an agreement request for this theme outside the offered organisations: you do not take part in the matching.';
$string['placementrenounce'] = 'Give up this assignment';
$string['placementrenounceconfirm'] = 'Give up "{$a}"? The place will be freed for another student and your wishes withdrawn. This cannot be undone.';
$string['placementrenounceexplain'] = 'If you will not do this internship, give up your assignment: the place will be freed for another student. This theme does not accept requests outside the offered organisations.';
$string['placementrenounceexplainofflist'] = 'Found an internship elsewhere? First give up your assignment, then submit a request outside the offered organisations (SIRET number required, except for an internship abroad).';
$string['placementrenounced'] = 'You have given up your assignment; the place is freed.';
$string['placementrenouncefirst'] = 'You are assigned to "{$a}" for this theme. Submit your request from this assignment, or first give it up from the offered organisations page.';
$string['placementrequestalreadydone'] = 'Your agreement request has already been submitted from this assignment: you can no longer give it up. Contact the DEVE.';
$string['placementofferstart'] = 'Start of the hosting period';
$string['placementofferstart_help'] = 'If the organisation hosts over a fixed period, enter its start and end: they are shown to students and prefill the dates of the assigned student\'s agreement request, who can change them.';
$string['placementofferend'] = 'End of the hosting period';
$string['placementofferperiod'] = 'Hosting period';
$string['placementofferperiodvalue'] = 'from {$a->start} to {$a->end}';
$string['placementofferperiodinvalid'] = 'Enter both start and end, the end not before the start.';
$string['placementcoldatestart'] = 'Start';
$string['placementcoldateend'] = 'End';
$string['placementimportbaddate'] = 'Row {$a->line} ({$a->name}): unreadable date ("{$a->value}"); write it dd/mm/yyyy.';
$string['placementimportbadperiod'] = 'Row {$a->line} ({$a->name}): enter both start and end of the hosting period, the end not before the start.';
$string['placementimportplacesbelow'] = 'Row {$a->line} ({$a->name}): {$a->value} student(s) are already assigned to this organisation; enter at least as many places.';
$string['placementorigin'] = 'Origin of the request';
$string['placementoriginassigned'] = 'Offered organisation, assigned to the student';
$string['placementoriginmatching'] = 'by the matching';
$string['placementorigindeve'] = 'by the DEVE';
$string['placementoriginofflist'] = 'Outside the offered organisations (the theme allows it)';
$string['placementoriginofflistdeve'] = 'Outside the offered organisations: internship registered by the DEVE';
$string['placementoriginnosiret'] = 'not given';
$string['placementoriginabroad'] = 'not applicable, internship abroad';
$string['placementrounds'] = 'Matching rounds';
$string['placementrounds_help'] = 'Each round is recorded: rule applied, random seed, order of the draw, each student\'s wishes at that moment, available places and result. "Verify" replays the round from this record and compares the result with the one that was saved; "Export" gives the details, to answer a student who disputes their assignment.';
$string['placementroundrunby'] = 'Run by';
$string['placementroundtask'] = 'Scheduled task (wishes closing)';
$string['placementroundresult'] = 'Result';
$string['placementroundcounts'] = '{$a->assigned} of {$a->candidates} assigned';
$string['placementroundverify'] = 'Verify';
$string['placementroundexport'] = 'Export';
$string['placementroundfilename'] = 'draw_{$a}';
$string['placementroundposition'] = 'Draw position';
$string['placementroundseed'] = 'Round of {$a->date}, rule {$a->mode}, seed {$a->seed}';
$string['placementreplayidentical'] = 'Round of {$a->date} replayed from its record: same result as the one saved.';
$string['placementreplaydifferent'] = 'Round of {$a->date} replayed from its record: {$a->count} result(s) differ from those saved.';
$string['emailkeyplacementreminder'] = 'Reminder before wishes close (to the student without complete wishes)';
$string['placementremindernotifsubject'] = 'Offered organisations: your wishes are expected ({$a})';
$string['placementremindernotifbody'] = "Hello {\$a->student},\n\nThe wishes for the theme \"{\$a->theme}\" will close on {\$a->deadline}. You have not yet ranked all your wishes: without wishes, the matching cannot assign you an organisation.\n\nRank your wishes here:\n{\$a->url}";
$string['eventplacementwishessaved'] = 'Wishes recorded (offered organisations)';
$string['eventplacementmatchingrun'] = 'Matching round';
$string['eventplacementassignmentchanged'] = 'Assignment changed by the DEVE';
$string['eventplacementassignmentrenounced'] = 'Assignment given up';
$string['eventplacementwishesreopened'] = 'Wishes reopened';
$string['privacy:metadata:stage_placement_draw'] = 'A student\'s place in a matching round.';
$string['privacy:metadata:stage_placement_draw:userid'] = 'The student.';
$string['privacy:metadata:stage_placement_draw:position'] = 'Their randomly drawn position.';
$string['privacy:metadata:stage_placement_draw:wishes'] = 'Their wishes at the time of the round.';
$string['privacy:metadata:stage_placement_draw:offerid'] = 'The organisation assigned to them.';
$string['privacy:metadata:stage_placement_round'] = 'A theme\'s matching round.';
$string['privacy:metadata:stage_placement_round:runby'] = 'The DEVE member who ran the round.';
$string['privacy:metadata:stage_placement_round:timecreated'] = 'The date of the round.';
$string['privacy:metadata:stage_placement_offer'] = 'An organisation offered for a theme, with its contact details for the agreement. It holds personal data of third parties without a Moodle account (representative, workplace tutor), not of users.';
$string['privacy:metadata:stage_placement_offer:representative'] = 'The name of the representative of the organisation.';
$string['privacy:metadata:stage_placement_offer:representativetitle'] = 'The position of the representative of the organisation.';
$string['privacy:metadata:stage_placement_offer:phone'] = 'The phone number of the organisation.';
$string['privacy:metadata:stage_placement_offer:email'] = 'The email address of the organisation.';
$string['privacy:metadata:stage_placement_offer:address'] = 'The postal address of the organisation.';
$string['privacy:metadata:stage_placement_offer:tutorname'] = 'The name of the workplace tutor.';
$string['privacy:metadata:stage_placement_offer:tutorfunction'] = 'The role of the workplace tutor.';
$string['privacy:metadata:stage_placement_offer:tutorphone'] = 'The phone number of the workplace tutor.';
$string['privacy:metadata:stage_placement_offer:tutoremail'] = 'The email address of the workplace tutor.';

// Signature électronique des conventions par Sign.vet.
$string['conventionestablishmentsignatoryemail'] = 'Email of the person with signing delegation';
$string['conventionestablishmentsignatoryemail_help'] = "Address the institution's electronic signature request is sent to. This person signs last, once "
    . "every other party has signed, or at the same time as them if the site is set that way. "
    . "Required when agreements are signed through Sign.vet.";
$string['conventionsignmode'] = 'Agreement signature';
$string['conventionsignmode_help'] = '"Paper": the agreement is printed and signed by hand, then the registrar marks it as signed, '
    . 'optionally attaching the scan. "Sign.vet": the registrar sends the agreement for electronic '
    . 'signature; each party is invited by email, the institution signs last (or at the same time as the '
    . 'others, depending on the site setting), and the signed agreement is '
    . 'retrieved automatically with its proof file. The paper process remains available for individual '
    . 'agreements.';
$string['conventionsignmode_paper'] = 'Paper';
$string['conventionsignmode_signvet'] = 'Electronic signature (Sign.vet)';
$string['conventionsignmodemissingsignatory'] = 'Electronic signature requires the name and email of the person with signing delegation for the '
    . 'institution.';
$string['privacy:metadata:signvet'] = "If the institution has enabled electronic signature of agreements, the agreement and its "
    . "signatories' contact details are sent to the provider Sign.vet.";
$string['privacy:metadata:signvet:document'] = 'The internship agreement (PDF), with the personal data it contains.';
$string['privacy:metadata:signvet:email'] = 'The email address of each signatory.';
$string['privacy:metadata:signvet:fullname'] = 'The first name and last name of each signatory.';
$string['privacy:metadata:signvet:mobile'] = "The signatory's phone number, when known and in international format.";
$string['privacy:metadata:stage_signvet_request'] = 'Electronic signature requests for agreements sent to Sign.vet.';
$string['privacy:metadata:stage_signvet_request:createdby'] = 'The registrar who sent the agreement for signature.';
$string['privacy:metadata:stage_signvet_request:entryid'] = 'The internship whose agreement is signed.';
$string['privacy:metadata:stage_signvet_request:recipients'] = 'The signatories: name, email, phone, status and refusal reason if any.';
$string['privacy:metadata:stage_signvet_request:state'] = 'The status of the request.';
$string['privacy:metadata:stage_signvet_request:timecreated'] = 'The date the agreement was sent for signature.';
$string['signvetalreadyactive'] = 'An electronic signature request is already in progress for this agreement.';
$string['signvetalreadysigned'] = 'This signatory has already answered.';
$string['signvetbadge'] = 'Electronic signature in progress';
$string['signvetbusy'] = 'This request is being processed. Try again in a moment.';
$string['signvetcancel'] = 'Cancel the signature request';
$string['signvetcancelconfirm'] = 'Cancel the signature request? Signatures already made on this request are lost and the documents are '
    . 'deleted at Sign.vet. Signatories are not notified.';
$string['signvetcancelled'] = 'The signature request has been cancelled.';
$string['signveteditblocked'] = "This internship's agreement is being signed electronically: cancel the signature request before "
    . "editing the internship.";
$string['signvetenabled'] = 'Enable Sign.vet electronic signature';
$string['signvetenabled_desc'] = 'Lets activities have their internship agreements signed through Sign.vet. Each activity then chooses '
    . 'its signature mode in its agreement settings.';
$string['signvetenvironment'] = 'Environment';
$string['signvetenvironment_desc'] = 'Pre-production is for testing; signatures made there have no value.';
$string['signvetenvironment_preprod'] = 'Pre-production (beta-api.sign.vet)';
$string['signvetenvironment_prod'] = 'Production (api.sign.vet)';
$string['signveterrorapi'] = 'Sign.vet answered with an error ({$a->code}): {$a->detail}';
$string['signveterrorarchived'] = 'The request was signed, but the 30-day period has passed: Sign.vet has deleted the signed document. '
    . 'Only the proof file remains available there.';
$string['signveterroremail'] = 'Missing or invalid email: {$a}.';
$string['signveterrorentrychanged'] = 'The signed agreement was retrieved, but the agreement was no longer "issued" or the internship was '
    . 'cancelled: it was not marked as signed.';
$string['signveterrorentrygone'] = 'The internship of this request no longer exists.';
$string['signveterrorname'] = 'Missing name: {$a}.';
$string['signveterrornotpdf'] = 'The signed document returned by Sign.vet is not a PDF.';
$string['signveterrorproof'] = 'Proof file not retrieved: {$a}';
$string['signveterrorsigners'] = 'The agreement cannot be sent for signature: {$a}';
$string['signveterrorsourcemissing'] = 'The PDF to send is missing or has been modified.';
$string['signveterrortoobig'] = 'The agreement exceeds the 10 MB size accepted by Sign.vet.';
$string['signvetestablishmentlast'] = 'Will sign last';
$string['signvetestablishmentwaiting'] = 'Waiting for the other signatures';
$string['signvetfile_envoi'] = 'PDF sent';
$string['signvetfile_preuve'] = 'Proof file';
$string['signvetfile_signe'] = 'Signed PDF';
$string['signvetfilemissing'] = 'This file is not available.';
$string['signvethistory'] = 'Signature requests';
$string['signvetlasterror'] = 'Last failure: {$a} — a new attempt is made automatically.';
$string['signvetnotenabled'] = 'Electronic signature of agreements is not enabled for this activity.';
$string['signvetnothingtoresume'] = "No agreement signed by the other parties is waiting for the institution's signature.";
$string['signvetnotifybody'] = "The electronic signature request for the agreement of {\$a->student} has stopped.\n\nStatus: "
    . "{\$a->state}\nReason: {\$a->reason}\n\nAgreement follow-up: {\$a->url}";
$string['signvetnotifysubject'] = 'Agreement of {$a->student}: electronic signature {$a->state}';
$string['signvetnotsent'] = 'This request is not in progress at Sign.vet.';
$string['signvetorderinfo'] = 'The institution is asked last: its signature request is sent automatically once every other party '
    . 'has signed.';
$string['signvetorderinfo_together'] = 'All parties, the institution included, are asked at the same time and sign in whatever '
    . 'order they wish.';
$string['signvetphase'] = 'Step';
$string['signvetphase_1'] = '1. Parties';
$string['signvetphase_2'] = '2. Institution';
$string['signvetprogress_done'] = 'Processing complete, the page is updating…';
$string['signvetprogress_step0'] = 'Creating the request at Sign.vet…';
$string['signvetprogress_step1'] = 'Registering signatories ({$a->done} of {$a->total})…';
$string['signvetprogress_step2'] = 'Uploading the agreement to sign…';
$string['signvetprogress_step3'] = 'Sending invitations to signatories…';
$string['signvetprogressinfo'] = 'This takes a few seconds. You may leave this page: sending carries on without you, '
    . 'and you will find its progress here.';
$string['signvetprogressnojs'] = 'This page does not update by itself in your browser: use "Refresh" in a moment to see '
    . 'how sending is going.';
$string['signvetprogressslow'] = 'Sending is taking longer than expected. It carries on in the background: come back to this page '
    . 'in a few minutes, or use "Refresh".';
$string['signvetprogresstitle'] = 'Sending for signature in progress';
$string['signvetpurge'] = 'Delete the document at Sign.vet after retrieval';
$string['signvetpurge_desc'] = 'Once the signed agreement is stored in Moodle, it is deleted at Sign.vet without waiting for its '
    . 'automatic deletion after 30 days. The proof file remains available there.';
$string['signvetsimultaneous'] = 'Ask all signatories at the same time';
$string['signvetsimultaneous_desc'] = 'When ticked, the institution receives its signature request at the same time as the '
    . 'other parties, in a single request, and everyone signs whenever they wish. Otherwise the institution is '
    . 'only asked last, once every other signature is in. The setting applies to new requests; requests already '
    . 'sent keep the process they were sent with.';
$string['signvetreason'] = 'Reason or error';
$string['signvetrecipientstatus_completed'] = 'Has signed';
$string['signvetrecipientstatus_created'] = 'To be asked';
$string['signvetrecipientstatus_in_progress'] = 'Signing in progress';
$string['signvetrecipientstatus_none'] = 'To be asked';
$string['signvetrecipientstatus_refused'] = 'Has refused';
$string['signvetrecipientstatus_requested'] = 'Asked, has not signed yet';
$string['signvetrefresh'] = 'Refresh';
$string['signvetrefreshed'] = 'The status of the request has been read again from Sign.vet.';
$string['signvetrelaunch'] = 'Remind';
$string['signvetrelaunched'] = 'The signatory has been reminded.';
$string['signvetrelaunchedon'] = 'Reminded on {$a}';
$string['signvetrelaunchtoosoon'] = 'This signatory was reminded less than 24 hours ago.';
$string['signvetrole'] = 'Capacity';
$string['signvetrole_establishment'] = 'Institution (by delegation)';
$string['signvetrole_host'] = 'Host organisation representative';
$string['signvetrole_referent'] = 'Referent teacher';
$string['signvetrole_student'] = 'Intern';
$string['signvetrole_tutor'] = 'Internship supervisor';
$string['signvetsend'] = 'Send for signature';
$string['signvetsendagain'] = 'Start again with all signatories';
$string['signvetsendestablishment'] = 'Send to the institution only';
$string['signvetsendfailed'] = 'Sending for signature failed: {$a}';
$string['signvetsendpending'] = 'Sign.vet could not be reached ({$a}). Sending will be resumed automatically.';
$string['signvetsent'] = 'The agreement has been sent for signature: signatories receive their invitation by email.';
$string['signvetsettings'] = 'Electronic signature of agreements (Sign.vet)';
$string['signvetsettings_desc'] = 'Optional. Issued agreements are sent to Sign.vet, signed by each party and, last, by the '
    . 'institution (or by everyone at once, depending on the setting below); '
    . 'the signed agreement and its proof file are retrieved and stored in Moodle. The '
    . 'identifier and token are provided by Sign.vet.';
$string['signvetshortcut'] = 'Publisher identifier (shortcut)';
$string['signvetshortcut_desc'] = 'Identifier provided by Sign.vet, placed in the address of every call.';
$string['signvetsignaturetype'] = 'Signature mode';
$string['signvetsignaturetype_desc'] = 'Signature mode offered to each signatory.';
$string['signvetsignaturetype_remote'] = 'Remote, by email';
$string['signvetsignaturetype_remoteaes'] = 'Remote, with identity verification';
$string['signvetsigners'] = 'Signatories';
$string['signvetstate_cancelled'] = 'cancelled';
$string['signvetstate_cancelling'] = 'being cancelled';
$string['signvetstate_completed'] = 'signed';
$string['signvetstate_expired'] = 'expired (30 days without signature)';
$string['signvetstate_failed'] = 'in error';
$string['signvetstate_pending'] = 'being sent';
$string['signvetstate_refused'] = 'refused';
$string['signvetstate_sent'] = 'sent to signatories';
$string['signvettoken'] = 'Access token';
$string['signvettoken_desc'] = 'Token provided by Sign.vet. It does not expire: if lost or disclosed, request a new one.';
$string['signvettransactionname'] = 'Internship agreement - {$a}';
$string['signvetunknownrecipient'] = 'Signatory unknown for this request.';
$string['signvetwebhooksecret'] = 'Notification secret';
$string['signvetwebhooksecret_desc'] = "Optional. When set, Sign.vet notifies Moodle of each signature, at {\$a}, presenting this secret; "
    . "the site's domain must have been given to Sign.vet support. Without a secret, or if the site cannot "
    . "be reached from the Internet, request statuses are read by the scheduled task.";
$string['tasksignvetsync'] = 'Follow-up of agreements being signed at Sign.vet';
$string['signvetdeposit'] = 'Upload the signed agreement';
$string['signvetgeneratepaper'] = 'Generate the agreement with signature block';
$string['signvetgeneratepaperinfo'] = 'If electronic signature runs into trouble, the agreement can be downloaded with its '
    . 'signature block to be printed and signed by hand, without notifying the student; the request in progress is not '
    . 'cancelled.';
$string['signvetdeposit_help'] = "Fallback when electronic signature cannot complete (service unavailable, signatory without email, "
    . "agreement signed on paper): upload the PDF of the agreement signed by every party. The agreement is "
    . "then considered signed, and this PDF becomes the internship's signed agreement.";
$string['signvetdepositcancels'] = 'An electronic signature request is in progress for this agreement: uploading will cancel it, and '
    . 'signatories will no longer be able to sign online.';
$string['signvetdepositfile'] = 'Signed agreement (PDF)';
$string['signvetdepositfile_help'] = 'PDF of the agreement signed by every party. Required: this file stands as the signed agreement.';
$string['signvetdepositinfo'] = 'If electronic signature runs into trouble: the uploaded PDF stands as the signed agreement and '
    . 'cancels the request in progress.';
$string['signvetfollow'] = 'Follow signatures';
$string['signvetpagetitle'] = 'Agreement signature follow-up';
$string['signvetchoiceinfo'] = "This activity signs its agreements through Sign.vet: the validation button chooses the circuit "
    . "of this agreement. \"Validate and send for electronic signature\" sends the agreement to the signatories at "
    . "once (student, workplace supervisor, host organisation, referent teacher, then the institution). "
    . "\"Validate as a paper agreement\" sends nothing: the PDF is downloaded with its signature block, to print "
    . "and sign by hand.";
$string['signvetinvalidtoken'] = "This follow-up link is not valid or is no longer active.";
$string['signvetnorequest'] = "This agreement has not been sent for electronic signature.";
$string['signvetstatusfor'] = "Internship agreement of {\$a->student} - {\$a->structure}";
$string['signvetstatushelp'] = "Each signatory signs from the invitation Sign.vet sent them by email. This page only shows where "
    . "signatures stand.";
$string['signvetsummary_running'] = "The agreement is being signed.";
$string['signvetsummary_signed'] = "The agreement is signed by every party.";
$string['signvetsummary_stopped'] = "Electronic signature of this agreement has stopped (request {\$a}). The registrar is handling it.";
$string['signvettutorbody'] = "Hello,\n\nThe internship agreement of {\$a->student} ({\$a->stage}) has just been sent for "
    . "electronic signature. You will also receive an email from the Sign.vet service inviting you to sign "
    . "it.\n\nYou can follow where every party's signature stands at this address:\n{\$a->url}\n\nThis page "
    . "is read-only.";
$string['signvettutorsubject'] = "Internship agreement of {\$a->student}: signature follow-up";
$string['saveandrequestconvention'] = 'Save and request the agreement';
$string['signvetmobile'] = "Mobile (SMS)";
$string['signvetmobileinfo'] = "The signing code is sent by SMS only to a number confirmed as a mobile in the agreement request "
    . "(\"This number is a mobile\" box) and of a recognised form: French mobile (06, 07, overseas "
    . "departments included) or foreign mobile entered with its country code (+32..., 0041...). With no "
    . "phone, no confirmation or a landline, the signatory signs by email only; correct the agreement "
    . "request before sending if needed.";
$string['signvetnomobile'] = "Email only";
$string['phonecountry'] = "Country code";
$string['phonecountryemailonly'] = ": signs by email only";
$string['phonecountryfrance'] = "France (+33), or country code typed in the number";
$string['phoneismobile'] = "This number is a mobile";
$string['phonemobileinfo'] = "Electronic signature: the signing code is sent by SMS. For each phone below, choose the country "
    . "code and tick \"This number is a mobile\" only if it really is one. Without this confirmation (no mobile, landline), the person will "
    . "sign by email only.";
$string['phonenotmobile'] = "This number is not recognised as a mobile of the given country. Check the number and the country "
    . "code (the number may also be entered with its country code: +32..., 0041...) or untick the box: the "
    . "person will then sign by email only.";
$string['signvetvalidatesend'] = 'Validate and send for electronic signature';
$string['signvetvalidatepaper'] = 'Validate as a paper agreement';
$string['conventionpaperrequestsignvet'] = 'Paper agreement (a signatory cannot sign online)';
$string['conventionpaperrequestsignvet_help'] = "By default, the agreement is signed online: each signatory receives an "
    . "email invitation from Sign.vet. Only tick if one of them cannot sign online: the registrar will then issue a "
    . "copy to print, with a signature block to fill in by hand.";
$string['conventionrejectreason'] = 'Reason for the refusal: {$a}';
$string['conventionfixrequest'] = 'Correct the agreement request';
$string['conventionremindersituation_none'] = "You have not submitted your agreement request yet: please do so as soon as "
    . "possible, from the link below.";
$string['conventionremindersituation_rejected'] = "Your agreement request was refused: correct it and submit it again as "
    . "soon as possible, from the link below.";
$string['conventionremindersituation_teacherpending'] = "Your request is waiting for your teacher's validation: remind "
    . "them, or tell the registrar.";
$string['conventionremindersituation_requested'] = "Your request is with the registrar, who has to issue the agreement: "
    . "contact them.";
$string['conventionremindersituation_edited'] = "Your agreement has been issued and still has to be signed: if you were "
    . "given it to get signed, bring it back signed to the registrar; otherwise, contact the registrar.";
$string['conventionremindersituation_sending'] = "Your agreement is being sent for electronic signature: watch your "
    . "mailbox, and contact the registrar if the invitation to sign does not reach you.";
$string['conventionremindersituation_signing'] = "Your agreement is out for electronic signature and has not yet been "
    . "signed by: {\$a}. Sign it if you have not done so (email from Sign.vet), and tell the other signatories: "
    . "they have just been reminded by email. The institution signs last, once the other signatures are in.";
$string['conventionremindersituation_signingtogether'] = "Your agreement is out for electronic signature and has not yet "
    . "been signed by: {\$a}. Sign it if you have not done so (email from Sign.vet), and tell the other signatories: "
    . "they have just been reminded by email.";
$string['selfevalquestionnaire'] = 'Self-assessment';
$string['selfevalfinal'] = "Sending the self-assessment is final: you will no longer be able to change it, nor the "
    . "actual days. In case of a mistake, only the registrar can reopen the entry.";
$string['selfevalfinalnotended'] = "Your internship ends on {\$a}. You can already save your actual days, but only send "
    . "the self-assessment once the internship is over: sending is final, you will no longer be able to change it, "
    . "nor the actual days.";
$string['selfevalsubmit'] = 'Send my self-assessment';
$string['selfevalsubmitconfirm'] = 'Send the self-assessment? It will no longer be editable.';
$string['emailkeysignerrelaunched'] = 'Signatory reminded by the registrar (to the student)';
$string['signerrelaunchednotifsubject'] = 'Internship agreement: a signatory has been reminded - {$a}';
$string['signerrelaunchednotifbody'] = "Hello {\$a->student},\n\nThe agreement for your internship \"{\$a->theme}\" is still "
    . "waiting for a signature. The registrar has just sent an email reminder to: {\$a->signer}.\n\nYou can "
    . "back up this reminder with the person concerned, and follow the signatures here:\n{\$a->url}";
$string['signvetrelaunchedstudenttold'] = 'The signatory has been reminded, and the student has been told by email.';
$string['phoneneedscountry'] = "Internship abroad: choose the country of this number in the list, or enter it with its country "
    . "code (+41..., +31...). Otherwise it would be read as a French number.";
$string['privacy:metadata:stage_signvet_request:lasterror'] = 'The reason a request stopped, including the refusal reason given by a signatory.';
$string['signvetcancelqueued'] = 'The request is being read at Sign.vet: its cancellation is recorded and will be carried out in a moment.';
$string['signvetfetchproof'] = 'Request the proof again';
$string['signvetparentstale'] = "The internship has been changed since the other parties signed: their signature covers the previous "
    . "agreement, which can no longer be submitted to the institution. Send the agreement to all signatories again.";
$string['signvetwebhooksecrettooshort'] = 'The secret must be at least {$a} random characters long.';
$string['transfersignvetactive'] = '{$a} placement(s) of this student have an agreement currently out for electronic signature. Wait for the signatures or cancel the request before the transfer.';
$string['conventionsigneddeposited'] = 'The signed agreement has been uploaded.';
$string['timezonewarning'] = "User time zone";
$string['timezonewarning_desc'] = "The time zone is not forced on this site. Placement dates are stored at midnight in the time zone of the person who enters them: a student or staff member whose account uses another time zone may see a placement start or end one day earlier or later, and durations change by one day. Set \"Force time zone\" (Site administration > Location > Location settings) to the institution's time zone.";
