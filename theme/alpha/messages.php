<?php
require_once(__DIR__ . '/../../config.php');
require_login();

$userid = $USER->id;
$courseid = optional_param('courseid', 0, PARAM_INT);

// If no courseid, use the first course the user is enrolled in
if (!$courseid) {
    $courses = enrol_get_users_courses($userid, true, 'id, fullname');
    if (empty($courses)) {
        echo $OUTPUT->header();
        echo '<h2>No courses found</h2>';
        echo $OUTPUT->footer();
        exit;
    }
    $first = reset($courses);
    $courseid = $first->id;
}

$selecteduser = optional_param('user', 0, PARAM_INT);

$PAGE->set_context(context_course::instance($courseid));
$PAGE->set_url(new moodle_url('/theme/alpha/messages.php', ['courseid' => $courseid]));
$PAGE->set_title('Messages');
$PAGE->set_heading('Messages');

echo $OUTPUT->header();

$context = context_course::instance($courseid);
$users = get_enrolled_users($context, '', 0, 'u.id, u.firstname, u.lastname, u.picture');
unset($users[$userid]); // Remove self

echo '<div style="display:flex;">';

// Sidebar
echo '<div style="width:260px; background:#fff; border-right:1px solid #eee;">';
echo '<h3 style="padding:20px 0 10px 20px;">Messages</h3>';
echo '<ul style="list-style:none;padding:0;">';
foreach ($users as $user) {
    $active = ($selecteduser == $user->id) ? 'background:#f0f0f0;' : '';
    $userpicobj = new user_picture($user);
    $userpicobj->size = 40;
    $userpicobj->link = false;
    $pic = $OUTPUT->render($userpicobj);
    echo '<li style="padding:0;'.$active.'">';
    echo '<a href="?courseid='.$courseid.'&user='.$user->id.'" style="display:flex;align-items:center;padding:12px 20px;text-decoration:none;color:#222;">';
    echo $pic;
    echo '<span style="margin-left:12px;">' . fullname($user) . '</span>';
    echo '</a></li>';
}
echo '</ul>';
echo '</div>';

// Main area
echo '<div style="flex:1; padding:32px;">';
if ($selecteduser) {
    // Find conversation
    $sql = "SELECT mc.id
              FROM {message_conversations} mc
              JOIN {message_conversation_members} m1 ON mc.id = m1.conversationid AND m1.userid = :u1
              JOIN {message_conversation_members} m2 ON mc.id = m2.conversationid AND m2.userid = :u2
             WHERE mc.type = 1";
    $convid = $DB->get_field_sql($sql, ['u1'=>$userid, 'u2'=>$selecteduser]);
    if ($convid) {
        $messages = $DB->get_records('messages', ['conversationid'=>$convid], 'timecreated ASC');
        echo '<div style="background:#fafbfc;padding:20px;border-radius:8px;min-height:300px;">';
        foreach ($messages as $msg) {
            $align = ($msg->useridfrom == $userid) ? 'right' : 'left';
            $bubble = ($msg->useridfrom == $userid) ? '#e0e7ff' : '#f1f5f9';
            echo '<div style="text-align:'.$align.';margin-bottom:12px;">';
            echo '<span style="display:inline-block;background:'.$bubble.';padding:8px 16px;border-radius:16px;">'.htmlspecialchars($msg->smallmessage).'</span>';
            echo '</div>';
        }
        echo '</div>';
    } else {
        echo '<p>No conversation found.</p>';
    }
} else {
    echo '<p>Select a user to view messages.</p>';
}
echo '</div>';

echo '</div>'; // end flex

echo $OUTPUT->footer();