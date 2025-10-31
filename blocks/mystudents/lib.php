<?php
defined('MOODLE_INTERNAL') || die();

function block_mystudents_extend_navigation(global_navigation $nav) {
    global $USER;

    // Only show to users who have the capability (usually teachers).
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Check capability at system level
    $context = context_system::instance();
    if (!has_capability('block/mystudents:view', $context, $USER)) {
        return;
    }

    // Create a navigation link to the view page
    $url = new moodle_url('/blocks/mystudents/view.php');
    $label = get_string('pluginname', 'block_mystudents'); // Usually "My Students"

    // Add to navigation drawer
    $nav->add($label, $url, navigation_node::TYPE_CUSTOM, null, 'block_mystudents');
}
