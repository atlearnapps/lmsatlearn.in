<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/theme/alpha/classes/output/core_renderer.php');

require_login();
global $PAGE, $OUTPUT, $USER, $DB; // Add globals

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/theme/alpha/reviews.php'));
$PAGE->set_title('Feedback');
$PAGE->set_heading('Feedback');

echo $OUTPUT->header();

// Determine if the user has a teacher or manager role in the system context.
$is_teacher_or_manager = false;
$user_roles = get_user_roles($context, $USER->id);

foreach ($user_roles as $role) {
    if (in_array($role->shortname, ['manager', 'editingteacher','teacher'])) {
        $is_teacher_or_manager = true;
        break;
    }
}

// Show the correct table based on the user's role.
if ($is_teacher_or_manager) {
    // For teachers and managers, show the table of all student feedbacks.
    echo $OUTPUT->render_teacher_feedback_summary();
} else {
    // For students, show the summary of their own feedback.
    echo $OUTPUT->render_student_feedback_summary();
}

echo $OUTPUT->footer();