<?php
require_once('../../config.php');
require_once($CFG->libdir.'/adminlib.php');

global $USER, $DB;

// Setup and permissions
require_login();
$context = context_system::instance();
$isadmin = has_capability('moodle/site:config', $context);
$isteacher = false;
$teachercourses = [];

// Get courses the user teaches
$courses = enrol_get_users_courses($USER->id);
foreach ($courses as $course) {
    $coursecontext = context_course::instance($course->id);
    if (has_capability('moodle/course:view', $coursecontext) &&
        has_capability('moodle/course:viewparticipants', $coursecontext)) {
        $isteacher = true;
        $teachercourses[] = $course->id;
    }
}

if (!$isadmin && !$isteacher) {
    throw new moodle_exception('nopermissions', 'error', '', 'view student list');
}

// Parameters
$page = optional_param('page', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_RAW);
$perpage = 10;
$sort = optional_param('sort', 'id', PARAM_ALPHA);
$direction = optional_param('direction', 'ASC', PARAM_ALPHA);

// Page setup
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/theme/alpha/students.php', array(
    'page' => $page,
    'sort' => $sort,
    'direction' => $direction,
    'search' => $search
)));
$PAGE->set_title(get_string('studentlist', 'theme_alpha'));
$PAGE->set_heading(get_string('studentlist', 'theme_alpha'));
$PAGE->requires->js_call_amd('theme_alpha/student_list', 'init');

// Role and context parameters
$studentrole = $DB->get_record('role', array('shortname' => 'student'), '*', MUST_EXIST);
$params = [
    'studentroleid' => $studentrole->id,
    'contextlevel' => CONTEXT_COURSE
];

// Search filter
$searchsql = '';
if (!empty($search)) {
    $searchlike = '%' . $DB->sql_like_escape($search) . '%';
    $searchsql = " AND (" . $DB->sql_like('u.firstname', ':search1', false) . " 
                   OR " . $DB->sql_like('u.lastname', ':search2', false) . ")";
    $params['search1'] = $searchlike;
    $params['search2'] = $searchlike;
}

$students = [];
$totalstudents = 0;

if ($isteacher && !empty($teachercourses)) {
    list($courseinsql, $courseparams) = $DB->get_in_or_equal($teachercourses, SQL_PARAMS_NAMED, 'crs');
    $params = array_merge($params, $courseparams);

    $studentsql = "
        SELECT DISTINCT u.id, u.firstname, u.lastname, u.username, u.email
        FROM {user} u
        JOIN {role_assignments} ra ON u.id = ra.userid
        JOIN {context} ctx ON ra.contextid = ctx.id
        JOIN {course} c ON ctx.instanceid = c.id
        WHERE ra.roleid = :studentroleid
          AND ctx.contextlevel = :contextlevel
          AND u.deleted = 0
          AND c.id $courseinsql
          $searchsql
        ORDER BY u.$sort $direction
    ";

    $countsql = "
        SELECT COUNT(DISTINCT u.id)
        FROM {user} u
        JOIN {role_assignments} ra ON u.id = ra.userid
        JOIN {context} ctx ON ra.contextid = ctx.id
        JOIN {course} c ON ctx.instanceid = c.id
        WHERE ra.roleid = :studentroleid
          AND ctx.contextlevel = :contextlevel
          AND u.deleted = 0
          AND c.id $courseinsql
          $searchsql
    ";

    $students = $DB->get_records_sql($studentsql, $params, $page * $perpage, $perpage);
    $totalstudents = $DB->count_records_sql($countsql, $params);
}

$totalpages = ceil($totalstudents / $perpage);
$pagination = new stdClass();
$pagination->pages = [];

if ($totalstudents > 0) {
    if ($page > 0) {
        $pagination->previousurl = new moodle_url('/theme/alpha/students.php', [
            'page' => $page - 1,
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search
        ]);
    }

    for ($i = 0; $i < $totalpages; $i++) {
        $pagination->pages[] = [
            'number' => $i + 1,
            'current' => ($i == $page),
            'url' => new moodle_url('/theme/alpha/students.php', [
                'page' => $i,
                'sort' => $sort,
                'direction' => $direction,
                'search' => $search
            ])
        ];
    }

    if ($page < $totalpages - 1) {
        $pagination->nexturl = new moodle_url('/theme/alpha/students.php', [
            'page' => $page + 1,
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search
        ]);
    }
}

// Render output
echo $OUTPUT->header();

$templatecontext = [
    'students' => array_values($students),
    'total' => $totalstudents,
    'sort' => $sort,
    'direction' => $direction,
    'search' => $search,
    'pagination' => $pagination,
    'showing_start' => ($page * $perpage) + 1,
    'showing_end' => min(($page + 1) * $perpage, $totalstudents),
    'total_students' => $totalstudents
];

if (empty($students)) {
    $templatecontext['no_students'] = get_string('nostudents', 'theme_alpha');
}

echo $OUTPUT->render_from_template('theme_alpha/student_list', $templatecontext);

echo $OUTPUT->footer();
