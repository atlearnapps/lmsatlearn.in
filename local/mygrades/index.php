<?php
require('../../config.php');
require_once($CFG->dirroot . '/local/mygrades/lib.php');

require_login();

// Check if the user is a student in any enrolled course.
$context = context_system::instance();
$is_student = false;

// Get all courses the user is enrolled in.
$enrolled_courses = enrol_get_users_courses($USER->id, true);
foreach ($enrolled_courses as $course) {
    $course_context = context_course::instance($course->id);
    if (has_capability('gradereport/user:view', $course_context, $USER->id)) {
        $is_student = true;
        break;
    }
}

// Restrict access if not a student.
if (!$is_student) {
    throw new moodle_exception('nopermissions', 'error', '', 'You do not have permission to view grades.');
}

$courseid = optional_param('courseid', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_TEXT);

$PAGE->set_url(new moodle_url('/local/mygrades/index.php', [
    'courseid' => $courseid,
    'search' => $search
]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('mygrades', 'local_mygrades'));
$PAGE->set_heading(get_string('mygrades', 'local_mygrades'));

// Prepare course filter options
$courses = [];
foreach ($enrolled_courses as $c) {
    $courses[] = (object)[
        'id' => $c->id,
        'fullname' => $c->fullname,
        'selected' => ($c->id == $courseid)
    ];
}

$grades = local_mygrades_get_user_grades($USER->id, $courseid, $search);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('mygrades', 'local_mygrades'));

// Filter/search form
?>
<div class="quiz-list-filters mb-4">
    <form method="get" class="row align-items-center">
        <div class="col-md-3 mb-2 mb-md-0">
            <label for="course-filter-select" class="font-weight-bold mb-1">Courses</label>
            <select name="courseid" id="course-filter-select" class="form-control" onchange="this.form.submit()">
                <option value="0">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c->id ?>" <?= $c->selected ? 'selected' : '' ?>><?= format_string($c->fullname) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 offset-md-3 d-flex align-items-center justify-content-end" style="margin-top:33px;">
            <input type="text" name="search" class="form-control" style="max-width:220px;" value="<?= s($search) ?>" placeholder="Search">
            <button class="btn btn-outline-secondary ml-2" type="submit">
                <i class="fa fa-search"></i>
            </button>
            <div class="ml-3 showing-info text-nowrap" style="font-size:0.95em;">
                Showing <?= count($grades) ?> <?= (count($grades) == 1) ? 'grade' : 'grades' ?>
            </div>
        </div>
    </form>
</div>
<?php

if (!empty($grades)) {
    echo '<table class="generaltable">';
    echo '<tr><th class="grade-table-bg">Course Name</th><th class="grade-table-bg">Quiz Name</th><th class="grade-table-bg">Grade</th><th class="grade-table-bg">Date</th></tr>';
    foreach ($grades as $grade) {
        echo '<tr>';
        echo '<td style="text-align:center;">' . format_string($grade->coursename) . '</td>';
        echo '<td style="text-align:center;">' . format_string($grade->name) . '</td>';
        echo '<td style="text-align:center;">' . round($grade->grade, 2) . ' / ' . round($grade->maxgrade, 2) . '</td>';
        echo '<td style="text-align:center;">' . userdate($grade->timemodified) . '</td>';
        echo '</tr>';
    }
   
} else {
    echo '<tr><td colspan="4" class="text-center">No grades available for your course.</td></tr>';
}
echo '</table>';
echo $OUTPUT->footer();
