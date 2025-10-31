<?php
require_once(__DIR__ . '/../../config.php');
require_login();
global $DB, $USER, $OUTPUT, $PAGE;

$PAGE->set_url('/theme/alpha/meetings.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_title('Online Meetings');
$PAGE->set_heading('Online Meetings');

// Fetch all courses the user is enrolled in
global $DB, $USER;

// Get selected course and search from GET/POST
$selected_courseid = isset($_GET['courseid']) ? intval($_GET['courseid']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get courses for filter (example: all enrolled courses)
$courses = enrol_get_users_courses($USER->id, true, 'id, fullname');

// Get meetings for this teacher (BigBlueButton and Zoom)
$now = time();

$teacher_courseids = array_keys(enrol_get_users_courses($USER->id, true, 'id, fullname'));
$bbb_meetings = [];
$zoom_meetings = [];

if (!empty($teacher_courseids)) {
    list($in_sql, $in_params) = $DB->get_in_or_equal($teacher_courseids, SQL_PARAMS_QM);

    // BigBlueButton
    $bbb_sql = "
        SELECT id, name, openingtime, closingtime, 'bigbluebuttonbn' as type, course
        FROM {bigbluebuttonbn}
        WHERE course $in_sql
    ";
    $bbb_params = $in_params;

    if ($selected_courseid) {
        $bbb_sql .= " AND course = ?";
        $bbb_params[] = $selected_courseid;
    }
    if ($search) {
        $bbb_sql .= " AND (name LIKE ? OR name LIKE ?)";
        $bbb_params[] = "%$search%";
        $bbb_params[] = "%$search%";
    }
    $bbb_sql .= " ORDER BY openingtime DESC";
    $bbb_meetings = $DB->get_records_sql($bbb_sql, $bbb_params);

    // Zoom
    if ($DB->get_manager()->table_exists('zoom')) {
        $zoom_sql = "
            SELECT id, name, start_time as openingtime, 
                   (start_time + (duration * 60)) as closingtime, 
                   'zoom' as type, course
            FROM {zoom}
            WHERE course $in_sql
        ";
        $zoom_params = $in_params;

        if ($selected_courseid) {
            $zoom_sql .= " AND course = ?";
            $zoom_params[] = $selected_courseid;
        }
        if ($search) {
            $zoom_sql .= " AND (name LIKE ? OR name LIKE ?)";
            $zoom_params[] = "%$search%";
            $zoom_params[] = "%$search%";
        }
        $zoom_sql .= " ORDER BY start_time DESC";
        $zoom_meetings = $DB->get_records_sql($zoom_sql, $zoom_params);
    }
}

// Merge and sort meetings
$meetings = array_merge($bbb_meetings, $zoom_meetings);
usort($meetings, function($a, $b) {
    return $b->openingtime <=> $a->openingtime;
});

// Separate upcoming and completed
$upcoming = [];
$completed = [];
foreach ($meetings as $meeting) {
    if ($meeting->closingtime > $now) {
        $upcoming[] = $meeting;
    } else {
        $completed[] = $meeting;
    }
}

// Render page
echo '<style>
.meeting-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 28px 20px 24px 20px;
    width: 320px;
    min-height: 280px;
    box-shadow:
        0 2px 12px rgba(0,0,0,0.10),
        0 6px 24px rgba(65,62,237,0.08),
        0 1.5px 4px rgba(0,0,0,0.08);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    margin-bottom: 18px;
    position: relative;
}
.meeting-card .meeting-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}
.meeting-card .meeting-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: #2d2d2d;
}
.meeting-card .meeting-time {
    color: #6d6d6d;
    font-size: 12px;
    margin-bottom: 18px;
}
.meeting-card .meeting-join-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ebebfc;
    color: #413eed;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
    padding: 12px 0;
    width: 100%;
    margin-top: 18px;
    box-shadow: 0 1px 4px rgba(65,62,237,0.07);
    transition: background 0.2s, color 0.2s;
    text-decoration: none;
    cursor: pointer;
}
.meeting-card .meeting-join-btn:hover {
    background: #413eed;
    color: #fff;
}
.meeting-webinar-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.10);
    padding: 0;
    width: 320px;
    margin-bottom: 24px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: box-shadow 0.25s, transform 0.25s, border-color 0.25s;
    cursor: pointer;
    border: 1.5px solid #fff;
}
.meeting-webinar-card:hover {
    box-shadow: 0 8px 32px rgba(65,62,237,0.18), 0 2px 12px rgba(0,0,0,0.12);
    transform: translateY(-4px) scale(1.025);
    z-index: 2;
}
.meeting-webinar-card .webinar-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    position: relative;
    padding:25px;
}
.meeting-webinar-card .webinar-type {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #7b7bfa;
    color: #fff;
    font-size: 0.85rem;
    font-weight: 600;
    border-radius: 6px;
    padding: 2px 12px;
    z-index: 2;
}
.meeting-webinar-card .webinar-content {
    padding: 18px 18px 0 18px;
    flex: 1;
    display: flex;
    flex-direction: column;
}
.meeting-webinar-card .webinar-title {
    font-size: 1.15rem;
    font-weight: 600;
    margin: 20px 0 0 0;
}
.meeting-webinar-card .webinar-date,
.meeting-webinar-card .webinar-duration {
    color: #6d6d6d;
    font-size: 0.98rem;
    margin-bottom: 2px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.meeting-webinar-card .webinar-free {
    color: #1ecb8b;
    font-weight: 600;
    margin-top: 8px;
}
.meeting-webinar-card .webinar-time-label {
    color: #6d6d6d;
    font-size: 0.98rem;
    margin: 20px 8px 17px 1px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.meeting-webinar-card .webinar-time {
    color: #183b6b;
    font-size: 1.3rem;
    font-weight: 700;
    margin-left: 6px;
}
.meeting-webinar-card .webinar-speaker {
    display: flex;
    align-items: center;
    margin-top: 18px;
    border-top: 1px solid #eee;
    padding-top: 12px;
}
.meeting-webinar-card .webinar-speaker img {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    margin-right: 10px;
    background: #eee;
}
.meeting-webinar-card .webinar-speaker-label {
    color: #6d6d6d;
    font-size: 0.95rem;
}
.meeting-webinar-card .webinar-speaker-name {
    font-weight: 700;
    color: #222;
    font-size: 1.05rem;
}
    a.meeting-join-btn {
    margin: 10px 0px 10px 0px;
}
.join-access-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background:#ebebfc;
    color: #4a47ed;
    border-radius: 16px;
    padding: 6px 30px;
    font-size: 1.08rem;
    font-weight: 500;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    border: none;
    outline: none;
    text-decoration: none;
    min-width: 220px;
    transition: box-shadow 0.2s, background 0.2s, color 0.2s, transform 0.2s;
    cursor: pointer;
    gap: 18px;
    margin: 15px 0px 15px 0px;
}

.join-access-btn .arrow {
    font-size: 1.3em;
    transition: transform 0.2s;
}

.join-access-btn:hover, .join-access-btn:focus {
    background: #413eed;
    color: #ebebfc;
    box-shadow: 0 6px 24px rgba(65,62,237,0.13);
    transform: translateY(-2px) scale(1.03);
}

.join-access-btn:hover .arrow, .join-access-btn:focus .arrow {
    transform: translateX(6px);
}
</style>';

echo $OUTPUT->header();

$has_teacher_role = false;
foreach ($courses as $course) {
    $context = context_course::instance($course->id);
    if (has_capability('moodle/course:update', $context, $USER->id)) {
        $has_teacher_role = true;
        break;
    }
}
?>
<h2 style="margin-top: 0; margin-bottom: 24px; font-weight: bold; font-size: 1.5rem;">Online Meetings</h2>

<form method="get" class="mb-4">
    <div class="row align-items-center">
        <div class="col-md-3">
            <label for="course-filter-select" style="font-weight:600;">Courses</label>
            <select name="courseid" id="course-filter-select" class="form-control" onchange="this.form.submit()">
                <option value="0"<?php if ($selected_courseid == 0) echo ' selected'; ?>>All Courses</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?php echo $course->id; ?>"<?php if ($selected_courseid == $course->id) echo ' selected'; ?>>
                        <?php echo format_string($course->fullname); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-9">
            <div class="d-flex justify-content-end align-items-center h-100 search-item" style="margin-top:34px;">
                <div class="search-box mr-3">
                    <div class="input-group">
                        <input type="text"
                               class="form-control"
                               name="search"
                               value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="Search meeting">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="submit">
                                <i class="fa fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<ul class="nav nav-tabs" id="meetingTabs" role="tablist" style="display: flex; align-items: center; justify-content: space-between;">
    <div style="display: flex; gap: 0;">
        <li class="nav-item">
            <a class="nav-link active" id="upcoming-tab" data-toggle="tab" href="#upcoming" role="tab">Upcoming Meetings</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="completed-tab" data-toggle="tab" href="#completed" role="tab">Completed Meetings</a>
        </li>
    </div>
    <?php if ($has_teacher_role): ?>
        <a href="<?php echo (new moodle_url('/course/index.php'))->out(); ?>" class="btn btn-primary" style="border-radius: 8px; font-weight: 600; font-size: 1rem; padding: 10px 28px; margin-left: 16px;">
            <i class="fa fa-plus" style="margin-right: 6px;"></i> Create Meeting
        </a>
    <?php endif; ?>
</ul>
<div class="tab-content" id="meetingTabsContent" style="margin-top:24px;">
    <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
        <?php if (empty($upcoming)): ?>
            <div>No upcoming meetings.</div>
        <?php else: ?>
            <div style="display:flex;gap:24px;flex-wrap:wrap;">
            <?php foreach ($upcoming as $meeting): ?>
                <div class="meeting-webinar-card">
                    <div style="position:relative;">
                        <?php
                        $course = $DB->get_record('course', ['id' => $meeting->course]);
                        $courseimage = \core_course\external\course_summary_exporter::get_course_image($course);
                        if (!$courseimage) {
                            $courseimage = $OUTPUT->image_url('i/course', 'core');
                        }
                        ?>
                        <img src="<?php echo $courseimage; ?>" class="webinar-image" alt="Course Image">
                        <?php if ($meeting->type == 'bigbluebuttonbn'): ?>
                            <img src="<?php echo $OUTPUT->image_url('icon', 'mod_bigbluebuttonbn'); ?>" alt="BigBlueButton" class="webinar-type" style="background:transparent;box-shadow:none;width:32px;height:32px;padding:0;position:absolute;top:12px;left:12px;">
                        <?php elseif ($meeting->type == 'zoom'): ?>
                            <img src="<?php echo $OUTPUT->image_url('icon', 'mod_zoom'); ?>" alt="Zoom" class="webinar-type" style="background:transparent;box-shadow:none;width:32px;height:32px;padding:0;position:absolute;top:12px;left:12px;">
                        <?php endif; ?>
                    </div>
                    <div class="webinar-content">
                        <div class="webinar-date">
                            <i class="fa fa-calendar" style="color:#7b7bfa;"></i>
                            <?php echo userdate($meeting->openingtime, get_string('strftimedatetime', 'langconfig')); ?>
                        </div>
                        <div class="webinar-duration">
                            <i class="fa fa-clock-o" style="color:#7b7bfa;"></i>
                            <?php
                            $duration = '';
                            if (!empty($meeting->openingtime) && !empty($meeting->closingtime)) {
                                $totalmin = max(0, ($meeting->closingtime - $meeting->openingtime) / 60);
                                $hours = floor($totalmin / 60);
                                $minutes = $totalmin % 60;
                                $duration = sprintf('%d hr %d min', $hours, $minutes);
                            }
                            echo $duration ?: 'NaN hr NaN min';
                            ?>
                        </div>
                        <div class="webinar-title"><?php echo format_string($meeting->name); ?></div>
                        <?php
                        if ($now < $meeting->openingtime) {
                            echo '<div class="webinar-time-label"><i class="fa fa-clock-o" style="color:#7b7bfa;"></i> Meeting not started</div>';
                        } elseif ($now >= $meeting->openingtime && $now < $meeting->closingtime) {
                            // Generate join URL for each meeting type
                            if ($meeting->type == 'bigbluebuttonbn') {
                                $cm = get_coursemodule_from_instance('bigbluebuttonbn', $meeting->id, $meeting->course);
                                if ($cm) {
                                    $url = new moodle_url('/mod/bigbluebuttonbn/bbb_view.php', [
                                        'action' => 'join',
                                        'id' => $cm->id,
                                        'bn' => $meeting->id
                                    ]);
                                    echo '<a href="' . $url . '" class="join-access-btn"><span>Join</span><span class="arrow">&rarr;</span></a>';
                                } else {
                                    echo '<div class="webinar-time-label"><i class="fa fa-clock-o" style="color:#7b7bfa;"></i> Unavailable</div>';
                                }
                            } elseif ($meeting->type == 'zoom') {
                                $cm = get_coursemodule_from_instance('zoom', $meeting->id, $meeting->course);
                                if ($cm) {
                                    $joinurl = new moodle_url('/mod/zoom/view.php', ['id' => $cm->id]);
                                    echo '<a href="' . $joinurl . '" class="join-access-btn"><span>Join</span><span class="arrow">&rarr;</span></a>';
                                } else {
                                    echo '<div class="webinar-time-label"><i class="fa fa-clock-o" style="color:#7b7bfa;"></i> Unavailable</div>';
                                }
                            }
                        } else {
                            echo '<div class="webinar-time-label"><i class="fa fa-clock-o" style="color:#7b7bfa;"></i> Meeting ended</div>';
                        }
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="tab-pane fade" id="completed" role="tabpanel">
        <?php if (empty($completed)): ?>
            <div>No completed meetings.</div>
        <?php else: ?>
            <div style="display:flex;gap:24px;flex-wrap:wrap;">
            <?php foreach ($completed as $meeting): ?>
                <div class="meeting-webinar-card">
                    <div style="position:relative;">
                        <?php
                        $course = $DB->get_record('course', ['id' => $meeting->course]);
                        $courseimage = \core_course\external\course_summary_exporter::get_course_image($course);
                        if (!$courseimage) {
                            $courseimage = $OUTPUT->image_url('i/course', 'core');
                        }
                        ?>
                        <img src="<?php echo $courseimage; ?>" class="webinar-image" alt="Course Image">
                        <?php if ($meeting->type == 'bigbluebuttonbn'): ?>
                            <img src="<?php echo $OUTPUT->image_url('icon', 'mod_bigbluebuttonbn'); ?>" alt="BigBlueButton" class="webinar-type" style="background:transparent;box-shadow:none;width:32px;height:32px;padding:0;position:absolute;top:12px;left:12px;">
                        <?php elseif ($meeting->type == 'zoom'): ?>
                            <img src="<?php echo $OUTPUT->image_url('icon', 'mod_zoom'); ?>" alt="Zoom" class="webinar-type" style="background:transparent;box-shadow:none;width:32px;height:32px;padding:0;position:absolute;top:12px;left:12px;">
                        <?php endif; ?>
                    </div>
                    <div class="webinar-content">
                        <div class="webinar-date">
                            <i class="fa fa-calendar" style="color:#7b7bfa;"></i>
                            <?php echo userdate($meeting->openingtime, get_string('strftimedatetime', 'langconfig')); ?>
                        </div>
                        <div class="webinar-duration">
                            <i class="fa fa-clock-o" style="color:#7b7bfa;"></i>
                            <?php
                            $duration = '';
                            if (!empty($meeting->openingtime) && !empty($meeting->closingtime)) {
                                $totalmin = max(0, ($meeting->closingtime - $meeting->openingtime) / 60);
                                $hours = floor($totalmin / 60);
                                $minutes = $totalmin % 60;
                                $duration = sprintf('%d hr %d min', $hours, $minutes);
                            }
                            echo $duration ?: 'NaN hr NaN min';
                            ?>
                        </div>
                        <div class="webinar-title"><?php echo format_string($meeting->name); ?></div>
                        <div class="webinar-time-label">
                            <i class="fa fa-clock-o" style="color:#7b7bfa;"></i>
                            Meeting ended
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
(function() {
    // Only scope to this tab set
    var tabs = document.querySelectorAll('#meetingTabs .nav-link');
    var panes = document.querySelectorAll('#meetingTabsContent .tab-pane');
    tabs.forEach(function(tab) {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            tabs.forEach(function(t) { t.classList.remove('active'); });
            panes.forEach(function(p) { p.classList.remove('show', 'active'); });
            tab.classList.add('active');
            var target = document.querySelector(tab.getAttribute('href'));
            if (target) {
                target.classList.add('show', 'active');
            }
        });
    });
})();
</script>
<?php
echo $OUTPUT->footer();