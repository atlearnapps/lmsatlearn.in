<?php
require_once(__DIR__ . '/../../config.php');
require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/theme/alpha/assignments.php'));
$PAGE->set_title('Assignments');
$PAGE->set_heading('Assignments');

$is_teacher = false;
$teacher_roles = ['editingteacher', 'teacher'];
foreach ($teacher_roles as $tr) {
    $role = $DB->get_record('role', ['shortname' => $tr]);
    if ($role) {
        foreach (enrol_get_users_courses($USER->id, true) as $course) {
            $context = context_course::instance($course->id);
            $roles = get_user_roles($context, $USER->id, false);
            foreach ($roles as $r) {
                if ($r->shortname === $tr) {
                    $is_teacher = true;
                    break 3;
                }
            }
        }
    }
}

echo $OUTPUT->header();

// Heading
echo '<h2 style="font-weight: bold;">Assignments</h2>';
$courseid = optional_param('courseid', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_TEXT);

// Get courses for filter
$courses = enrol_get_users_courses($USER->id, true, 'id, fullname');

// Prepare course filter options
$courses_for_filter = [];
foreach ($courses as $c) {
    $courses_for_filter[] = (object)[
        'id' => $c->id,
        'fullname' => $c->fullname,
        'selected' => ($c->id == $courseid)
    ];
}

// --- Course Filter Form ---
echo '<form method="get" style="display:inline-block; margin-right: 30px; vertical-align:top;">
    <label for="course-filter-select" class="font-weight-bold mb-1" style="display:block;">Courses</label>
    <select name="courseid" id="course-filter-select" class="form-control" onchange="this.form.submit()" style="min-width: 250px;">
        <option value="0">All Courses</option>';
foreach ($courses_for_filter as $c) {
    echo '<option value="' . $c->id . '"' . ($c->selected ? ' selected' : '') . '>' . format_string($c->fullname) . '</option>';
}
echo '  </select>
</form>';

// --- Search Box Form ---
echo '<form method="get" style="display:flex; margin-left: 680px; vertical-align:top;margin-top: -46px;margin-bottom: 20px;">
    <input type="text" name="search" class="form-control" style="max-width:220px; display:inline-block; border-radius: 6px 0 0 6px; border: 1px solid #bcd; padding: 12px;" value="' . s($search) . '" placeholder="Search Courses or Assignments">
    <button class="btn btn-outline-secondary" type="submit" style="border-radius: 0 6px 6px 0; border: 1px solid #bcd; border-left: none; padding: 12px 16px;">
        <i class="fa fa-search"></i>
    </button>
</form>';

// Show assignments, filtered by course
if ($is_teacher) {
    echo $OUTPUT->render_teacher_assignments($courseid, $search);
} else {
    echo $OUTPUT->render_student_assignments($courseid, $search);
}

echo $OUTPUT->footer();