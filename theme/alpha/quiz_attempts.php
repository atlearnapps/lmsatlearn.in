<?php
require_once('../../config.php');
require_once($CFG->libdir.'/adminlib.php');

try {
    require_login();
    $context = context_system::instance();

    // Get page parameters
    $page = optional_param('page', 0, PARAM_INT);
    $search = optional_param('search', '', PARAM_TEXT);
    $perpage = optional_param('perpage', 10, PARAM_INT);
    $sort = optional_param('sort','id', PARAM_ALPHA);
    $direction = optional_param('direction', 'ASC', PARAM_ALPHA);
    $courseid = optional_param('courseid', 0, PARAM_INT);

    // Page setup
    $PAGE->set_context($context);
    $PAGE->set_url(new moodle_url('/theme/alpha/quiz_attempts.php', array(
        'page' => $page,
        'perpage' => $perpage,
        'sort' => $sort,
        'direction' => $direction,
        'search' => $search,
        'courseid' => $courseid
    )));
    $PAGE->set_title(get_string('quizattempts', 'theme_alpha'));
    $PAGE->set_heading(get_string('quizattempts', 'theme_alpha'));
    $PAGE->requires->js_call_amd('theme_alpha/quiz_list', 'init');

    // Get quiz attempt data for teacher
    $attempts = \theme_alpha\util\quiz_data::get_teacher_quiz_attempts(
        $page, 
        $perpage, 
        $search, 
        $sort, 
        $direction,
        $courseid
    );

    // Get courses for filter (reuse or make a teacher-specific one)
    $courses = \theme_alpha\util\quiz_data::get_teacher_courses_for_filter();
    foreach ($courses as $course) {
        if ($course->id == $courseid) {
            $course->selected = true;
        }
    }

    // Pagination
    $totalattempts = $attempts['total'] ?? 0;
    $totalpages = ceil($totalattempts / $perpage);

    $pagination = new stdClass();
    $pagination->pages = array();

    if ($totalattempts > 0) {
        if ($page > 0) {
            $pagination->previousurl = new moodle_url('/theme/alpha/quiz_attempts.php', array(
                'page' => $page - 1,
                'perpage' => $perpage,
                'sort' => $sort,
                'direction' => $direction,
                'search' => $search,
                'courseid' => $courseid
            ));
        }
        for ($i = 0; $i < $totalpages; $i++) {
            if ($i == $page) {
                $pagination->pages[] = array(
                    'number' => $i + 1,
                    'current' => true
                );
            } else {
                $pagination->pages[] = array(
                    'number' => $i + 1,
                    'url' => new moodle_url('/theme/alpha/quiz_attempts.php', array(
                        'page' => $i,
                        'perpage' => $perpage,
                        'sort' => $sort,
                        'direction' => $direction,
                        'search' => $search,
                        'courseid' => $courseid
                    ))
                );
            }
        }
        if ($page < $totalpages - 1) {
            $pagination->nexturl = new moodle_url('/theme/alpha/quiz_attempts.php', array(
                'page' => $page + 1,
                'perpage' => $perpage,
                'sort' => $sort,
                'direction' => $direction,
                'search' => $search,
                'courseid' => $courseid
            ));
        }
    }

    $noattemptmessage = empty($attempts['attempts']) ? get_string('noquizattempt', 'theme_alpha') : '';

    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('theme_alpha/quiz_attempts_list', array(
        'attempts' => $attempts['attempts'],
        'total' => $attempts['total'],
        'sort' => $sort,
        'direction' => $direction,
        'search' => $search,
        'pagination' => $pagination,
        'showing_start' => ($page * $perpage) + 1,
        'showing_end' => min(($page + 1) * $perpage, $totalattempts),
        'total_attempts' => $totalattempts,
        'noattemptmessage' => $noattemptmessage,
        'courses' => $courses,
        'courseid' => $courseid
    ));
    echo $OUTPUT->footer();

} catch (Exception $e) {
    debugging('Error in quiz_attempts.php: ' . $e->getMessage(), DEBUG_DEVELOPER);
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error', 'theme_alpha'), 'error');
    echo $OUTPUT->footer();
}