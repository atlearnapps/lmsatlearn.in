<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_alpha\output;

use html_writer;
use stdClass;
use moodle_url;
use context_course;
use context_system;
use core_course_list_element;
use custom_menu;
use action_menu_filler;
use action_menu_link_secondary;
use action_menu;
use action_link;
use core_text;
use coding_exception;
use navigation_node;
use context_header;
use pix_icon;
use renderer_base;
use theme_config;
use get_string;
use moodle_page;
use theme_alpha\util\course;
use theme_alpha\util\user;

/**
 * Renderers to align Moodle's HTML with that expected by Bootstrap
 *
 * @package    theme_alpha
 * @copyright  2022 - 2023 Marcin Czaja (https://rosea.io)
 * @license    Commercial https://themeforest.net/licenses
 */
class core_renderer extends \core_renderer {

    public function edit_button(moodle_url $url, string $method = 'post') {
        if ($this->page->theme->haseditswitch) {
            return;
        }
        $url->param('sesskey', sesskey());
        if ($this->page->user_is_editing()) {
            $url->param('edit', 'off');
            $editstring = get_string('turneditingoff');
        } else {
            $url->param('edit', 'on');
            $editstring = get_string('turneditingon');
        }
        $button = new \single_button($url, $editstring, 'post', ['class' => 'btn btn-primary']);
        return $this->render_single_button($button);
    }

    /**
     * The standard tags (meta tags, links to stylesheets and JavaScript, etc.)
     * that should be included in the <head> tag. Designed to be called in theme
     * layout.php files.
     *
     * @return string HTML fragment.
     */
    public function standard_head_html() {
        $output = parent::standard_head_html();
        global $USER, $PAGE;

        $googleanalyticscode = "<script
                                    async
                                    src='https://www.googletagmanager.com/gtag/js?id=GOOGLE-ANALYTICS-CODE'>
                                </script>
                                <script>
                                    window.dataLayer = window.dataLayer || [];
                                    function gtag() {
                                        dataLayer.push(arguments);
                                    }
                                    gtag('js', new Date());
                                    gtag('config', 'GOOGLE-ANALYTICS-CODE');
                                </script>";

        $theme = theme_config::load('alpha');

        if (!empty($theme->settings->googleanalytics) && isloggedin()) {
            $output .= str_replace(
                "GOOGLE-ANALYTICS-CODE",
                trim($theme->settings->googleanalytics),
                $googleanalyticscode
            );
        }
         // Include custom JavaScript file
        // $output .= '<script src="' . new moodle_url('/theme/alpha/javascript/custom.js') . '"></script>';

        return $output;
    }

    /*
    *
    * Method to get reference to $CFG->themedir variable
    *
    */
    function theme_alpha_themedir()
    {
        global $CFG;

        $teme_dir = '/theme';

        if ( isset( $CFG->themedir ) )
        {
            $teme_dir = $CFG->themedir;
            $teme_dir = str_replace($CFG->dirroot, '', $CFG->themedir);
        }

        return $teme_dir;
    }


    /**
     *
     * Method to load theme element form 'layout/parts' folder
     *
     */
    public function theme_part($name, $vars = array()) {

        global $CFG;

        $element = $name . '.php';
        $candidate1 = $this->page->theme->dir . '/layout/parts/' . $element;

        // Require for child theme.
        if (file_exists($candidate1)) {
            $candidate = $candidate1;
        } else {
            $candidate = $CFG->dirroot . theme_alpha_theme_dir() . '/alpha/layout/parts/' . $element;
        }

        if (!is_readable($candidate)) {
            debugging("Could not include element $name.");
            return;
        }

        ob_start();
        include($candidate);
        $output = ob_get_clean();
        return $output;
    }

    /**
     * Renders the custom menu
     *
     * @param custom_menu $menu
     * @return mixed
     */
    protected function render_custom_menu(custom_menu $menu) {
        if (!$menu->has_children()) {
            return '';
        }

        $content = '';
        foreach ($menu->get_children() as $item) {
            $context = $item->export_for_template($this);
            $content .= $this->render_from_template('core/moremenu_children', $context);
        }

        return $content;
    }

    /**
     * Outputs the favicon urlbase.
     *
     * @return string an url
     */
    public function favicon() {
        global $CFG;
        $theme = theme_config::load('alpha');
        $favicon = $theme->setting_file_url('favicon', 'favicon');

        if (!empty(($favicon))) {
            $urlreplace = preg_replace('|^https?://|i', '//', $CFG->wwwroot);
            $favicon = str_replace($urlreplace, '', $favicon);

            return new moodle_url($favicon);
        }

        return parent::favicon();
    }

    public function render_lang_menu() {
        $langs = get_string_manager()->get_list_of_translations();
        $haslangmenu = $this->lang_menu() != '';
        $menu = new custom_menu;

        if ($haslangmenu) {
            $strlang = get_string('language');
            $currentlang = current_language();
            if (isset($langs[$currentlang])) {
                $currentlang = $langs[$currentlang];
            } else {
                $currentlang = $strlang;
            }
            $this->language = $menu->add($currentlang, new moodle_url('#'), $strlang, 10000);
            foreach ($langs as $langtype => $langname) {
                $this->language->add($langname, new moodle_url($this->page->url, array('lang' => $langtype)), $langname);
            }
            foreach ($menu->get_children() as $item) {
                $context = $item->export_for_template($this);
            }

            $context->currentlangname = array_search($currentlang, $langs);

            if (isset($context)) {
                return $this->render_from_template('theme_alpha/lang_menu', $context);
            }
        }
    }

    public function render_lang_menu_login() {
        $langs = get_string_manager()->get_list_of_translations();
        $haslangmenu = $this->lang_menu() != '';
        $menu = new custom_menu;

        if ($haslangmenu) {
            $strlang = get_string('language');
            $currentlang = current_language();
            if (isset($langs[$currentlang])) {
                $currentlang = $langs[$currentlang];
            } else {
                $currentlang = $strlang;
            }
            $this->language = $menu->add($currentlang, new moodle_url('#'), $strlang, 10000);
            foreach ($langs as $langtype => $langname) {
                $this->language->add($langname, new moodle_url($this->page->url, array('lang' => $langtype)), $langname);
            }
            foreach ($menu->get_children() as $item) {
                $context = $item->export_for_template($this);
            }

            $context->currentlangname = array_search($currentlang, $langs);

            if (isset($context)) {
                return $this->render_from_template('theme_alpha/lang_menu_login', $context);
            }
        }
    }

    public static function get_course_progress_count($course, $userid = 0) {
        global $USER;

        // Make sure we continue with a valid userid.
        if (empty($userid)) {
            $userid = $USER->id;
        }

        $completion = new \completion_info($course);

        // First, let's make sure completion is enabled.
        if (!$completion->is_enabled()) {
            return null;
        }

        if (!$completion->is_tracked_user($userid)) {
            return null;
        }

        // Before we check how many modules have been completed see if the course has.
        if ($completion->is_course_complete($userid)) {
            return 100;
        }

        // Get the number of modules that support completion.
        $modules = $completion->get_activities();
        $count = count($modules);
        if (!$count) {
            return null;
        }

        // Get the number of modules that have been completed.
        $completed = 0;
        foreach ($modules as $module) {
            $data = $completion->get_data($module, true, $userid);
            $completed += $data->completionstate == COMPLETION_INCOMPLETE ? 0 : 1;
        }

        return ($completed / $count) * 100;
    }

    /**
     *
     * Outputs the course progress if course completion is on.
     *
     * @return string Markup.
     */
    protected function courseprogress($course) {
        global $USER;
        $theme = \theme_config::load('alpha');

        $output = '';
        $courseformat = course_get_format($course);

        if (get_class($courseformat) != 'format_tiles') {
            $completion = new \completion_info($course);

            // Start Course progress count.
            // Make sure we continue with a valid userid.
            if (empty($userid)) {
                $userid = $USER->id;
            }
            $completion = new \completion_info($course);

            // Get the number of modules that support completion.
            $modules = $completion->get_activities();
            $count = count($modules);
            if (!$count) {
                return null;
            }

            // Get the number of modules that have been completed.
            $completed = 0;
            foreach ($modules as $module) {
                $data = $completion->get_data($module, true, $userid);
                $completed += $data->completionstate == COMPLETION_INCOMPLETE ? 0 : 1;
            }
            $progresscountc = $completed;
            $progresscounttotal = $count;
            // End progress count.

            if ($completion->is_enabled()) {
                $templatedata = new \stdClass;
                $templatedata->progress = \core_completion\progress::get_course_progress_percentage($course);
                $templatedata->progresscountc = $progresscountc;
                $templatedata->progresscounttotal = $progresscounttotal;

                if (!is_null($templatedata->progress)) {
                    $templatedata->progress = floor($templatedata->progress);
                } else {
                    $templatedata->progress = 0;
                }
                if (get_config('theme_monocolor', 'courseprogressbar') == 1) {
                    $progressbar = '<div class="rui-course-progresschart">' .
                        $this->render_from_template('theme_monocolor/progress-chart', $templatedata) .
                        '</div>';
                    if (has_capability('report/progress:view',  \context_course::instance($course->id))) {
                        $courseprogress = new \moodle_url('/report/progress/index.php');
                        $courseprogress->param('course', $course->id);
                        $courseprogress->param('sesskey', sesskey());
                        $output .= html_writer::link($courseprogress, $progressbar, array('class' => 'rui-course-progressbar border rounded px-3 pt-2 mb-3'));
                    } else {
                        $output .= $progressbar;
                    }
                }
            }
        }

        return $output;
    }

    /**
     *
     * Returns HTML to display course contacts.
     *
     */
    public function course_contacts() {
        global $CFG, $COURSE, $DB;
        $course = $DB->get_record('course', ['id' => $COURSE->id]);
        $course = new core_course_list_element($course);
        $instructors = $course->get_course_contacts();

        if (!empty($instructors)) {
            $content = html_writer::start_div('course-teachers-box');

            foreach ($instructors as $key => $instructor) {
                $name = $instructor['username'];
                $role = $instructor['rolename'];
                $roleshortname = $instructor['role']->shortname;

                $url = $CFG->wwwroot . '/user/profile.php?id=' . $key;
                $user = $instructor['user'];
                $userutil = new user($user->id);
                $picture = $userutil->get_user_picture(384);

                $content .= "<div class='course-contact-title-item'><a href='{$url}'
                    'title='{$name}' class='course-contact rui-user-{$roleshortname}'>";
                $content .= "<img src='{$picture}' class='course-teacher-avatar'
                    alt='{$name}' title='{$name} - {$role}' data-toggle='tooltip'/>";
                $content .= "</a></div>";
            }

            $content .= html_writer::end_div(); // Teachers-box.
            return $content;
        }
    }

    /**
     *
     * Returns HTML to display course summary.
     *
     */
    protected function course_summary($courseid = 0, $content = '') {
        global $COURSE, $CFG;
        $output = '';

        require_once($CFG->libdir . '/filelib.php');

        $iscourseid = $courseid ? $courseid : $COURSE->id;
        $iscontent = $content ? $content : $COURSE->summary;
        $context = context_course::instance($iscourseid);
        $desc = file_rewrite_pluginfile_urls($iscontent, 'pluginfile.php', $context->id, 'course', 'summary', null);

        $output .= html_writer::start_div('rui-course-desc mt-3');
        $output .= format_text($desc, FORMAT_HTML);
        $output .= html_writer::end_div();

        return $output;
    }

    /**
     * Outputs the pix url base
     *
     * @return string an URL.
     */
    public function get_pix_image_url_base() {
        global $CFG;

        return $CFG->wwwroot . "/theme/alpha/pix";
    }

    /**
     *
     * Returns HTML to display course hero.
     *
     */
    public function course_hero() {
        global $CFG, $COURSE, $DB;

        $course = $DB->get_record('course', ['id' => $COURSE->id]);

        $course = new core_course_list_element($course);

        $courseimage = '';

        $courseutil = new course($course);
        $courseimage = $courseutil->get_summary_image(false); // Remove repeatable pattern on the course page.

        $html = '';
        // Create html for header.
        if (!empty($courseimage)) {
            $html .= $courseimage;
        }
        return $html;
    }

    /**
     * Breadcrumbs
     *
     */
    public function breadcrumbs() {
        global $USER, $COURSE, $CFG;

        $header = new stdClass();
        $header->hasnavbar = empty($this->page->layout_options['nonavbar']);
        $header->navbar = $this->navbar();
        $header->courseheader = $this->course_header();
        $html = $this->render_from_template('theme_alpha/breadcrumbs', $header);

        return $html;
    }

    public function display_course_progress() {
        $html = null;
        $html .= $this->courseprogress($this->page->course);
        return $html;
    }

    /**
     * Wrapper for header elements.
     *
     * @return string HTML to display the main header.
     */
    public function full_header() {
        global $USER, $COURSE, $CFG;
        $theme = \theme_config::load('alpha');
        $html = null;
        $pagetype = $this->page->pagetype;
        $homepage = get_home_page();
        $homepagetype = null;
        // Add a special case since /my/courses is a part of the /my subsystem.
        if ($homepage == HOMEPAGE_MY || $homepage == HOMEPAGE_MYCOURSES) {
            $homepagetype = 'my-index';
        } else if ($homepage == HOMEPAGE_SITE) {
            $homepagetype = 'site-index';
        }
        if (
            $this->page->include_region_main_settings_in_header_actions() &&
            !$this->page->blocks->is_block_present('settings')
        ) {
            // Only include the region main settings if the page has requested it and it doesn't already have
            // the settings block on it. The region main settings are included in the settings block and
            // duplicating the content causes behat failures.
            $this->page->add_header_action(html_writer::div(
                $this->region_main_settings_menu(),
                'd-print-none',
                ['id' => 'region-main-settings-menu']
            ));
        }

        $header = new stdClass();
        $header->settingsmenu = $this->context_header_settings_menu();
        $header->contextheader = $this->context_header();
        $header->hasnavbar = empty($this->page->layout_options['nonavbar']);
        $header->navbar = $this->navbar();
        $header->pageheadingbutton = $this->page_heading_button();
        $header->courseheader = $this->course_header();
        $header->headeractions = $this->page->get_header_actions();

        // Show course name above the rui-course-header.
        if (!empty($this->page->course->fullname)) {
            $html .= html_writer::tag(
                'h1',
                format_string($this->page->course->fullname, true, ['context' => context_course::instance($this->page->course->id)]),
                array('class' => 'rui-course-title', 'style' => 'font-size:20px;font-weight:bold;margin-bottom:20px;')
            );
        }

        $html .= html_writer::start_tag('div', array('class' => 'rui-course-header'));
        if ($this->page->theme->settings->cccteachers == 1) {
            $html .= $this->course_contacts();
        }
        $html .= $this->render_from_template('theme_alpha/header', $header);
        if ($this->page->theme->settings->ipcoursesummary == 1) {
            $html .= $this->course_summary();
        }
        $html .= html_writer::end_tag('div'); // Rui-course-header.

        return $html;
    }

    /**
     * Wrapper for header elements.
     *
     * @return string HTML to display the main header.
     */
    public function simple_header() {

        global $USER, $COURSE, $CFG;
        $html = null;

        if (
            $this->page->include_region_main_settings_in_header_actions() &&
            !$this->page->blocks->is_block_present('settings')
        ) {
            // Only include the region main settings if the page has requested it and it doesn't already have
            // the settings block on it. The region main settings are included in the settings block and
            // duplicating the content causes behat failures.
            $this->page->add_header_action(html_writer::div(
                $this->region_main_settings_menu(),
                'd-print-none',
                ['id' => 'region-main-settings-menu']
            ));
        }

        $header = new stdClass();
        $header->settingsmenu = $this->context_header_settings_menu();
        $header->contextheader = $this->context_header();
        $header->hasnavbar = empty($this->page->layout_options['nonavbar']);
        $header->navbar = $this->navbar();
        $header->pageheadingbutton = $this->page_heading_button();
        $header->courseheader = $this->course_header();
        $header->headeractions = $this->page->get_header_actions();

        if ($this->page->pagelayout != 'admin') {
            $html .= $this->render_from_template('theme_alpha/header', $header);
        }
        if ($this->page->pagelayout == 'admin') {
            $html .= $this->render_from_template('theme_alpha/header_admin', $header);
        }

        return $html;
    }

    /**
     * Returns standard navigation between activities in a course.
     *
     * @return string the navigation HTML.
     */
    public function activity_navigation() {
        // First we should check if we want to add navigation.
        $context = $this->page->context;
        if (($this->page->pagelayout !== 'incourse' && $this->page->pagelayout !== 'frametop')
            || $context->contextlevel != CONTEXT_MODULE
        ) {
            return '';
        }

        // If the activity is in stealth mode, show no links.
        if ($this->page->cm->is_stealth()) {
            return '';
        }

        // Get a list of all the activities in the course.
        $course = $this->page->cm->get_course();
        $modules = get_fast_modinfo($course->id)->get_cms();

        // Put the modules into an array in order by the position they are shown in the course.
        $mods = [];
        $activitylist = [];

        // Add a link to the main course page.
        $activitylist[course_get_url($course)->out(false)] = get_string('maincoursepage');

        foreach ($modules as $module) {
            // Only add activities the user can access, aren't in stealth mode and have a url (eg. mod_label does not).
            if (!$module->uservisible || $module->is_stealth() || empty($module->url)) {
                continue;
            }
            $mods[$module->id] = $module;

            // No need to add the current module to the list for the activity dropdown menu.
            if ($module->id == $this->page->cm->id) {
                continue;
            }
            // Module name.
            $modname = $module->get_formatted_name();
            // Display the hidden text if necessary.
            if (!$module->visible) {
                $modname .= ' ' . get_string('hiddenwithbrackets');
            }
            // Module URL.
            $linkurl = new \moodle_url($module->url, array('forceview' => 1));
            // Add module URL (as key) and name (as value) to the activity list array.
            $activitylist[$linkurl->out(false)] = $modname;
        }

        $nummods = count($mods);

        // If there is only one mod then do nothing.
        if ($nummods == 1) {
            return '';
        }

        // Get an array of just the course module ids used to get the cmid value based on their position in the course.
        $modids = array_keys($mods);

        // Get the position in the array of the course module we are viewing.
        $position = array_search($this->page->cm->id, $modids);

        $prevmod = null;
        $nextmod = null;

        // Check if we have a previous mod to show.
        if ($position > 0) {
            $prevmod = $mods[$modids[$position - 1]];
        }

        // Check if we have a next mod to show.
        if ($position < ($nummods - 1)) {
            $nextmod = $mods[$modids[$position + 1]];
        }

        $activitynav = new \core_course\output\activity_navigation($prevmod, $nextmod, $activitylist);
        $renderer = $this->page->get_renderer('core', 'course');
        return $renderer->render($activitynav);
    }

    /**
     * This is an optional menu that can be added to a layout by a theme. It contains the
     * menu for the course administration, only on the course main page.
     *
     * @return string
     */
    public function context_header_settings_menu() {
        $context = $this->page->context;
        $menu = new action_menu();

        $items = $this->page->navbar->get_items();
        $currentnode = end($items);

        $showcoursemenu = false;
        $showfrontpagemenu = false;
        $showusermenu = false;

        // We are on the course home page.
        if (($context->contextlevel == CONTEXT_COURSE) &&
            !empty($currentnode) &&
            ($currentnode->type == navigation_node::TYPE_COURSE || $currentnode->type == navigation_node::TYPE_SECTION)
        ) {
            $showcoursemenu = true;
        }

        $courseformat = course_get_format($this->page->course);
        // This is a single activity course format, always show the course menu on the activity main page.
        if (
            $context->contextlevel == CONTEXT_MODULE &&
            !$courseformat->has_view_page()
        ) {

            $this->page->navigation->initialise();
            $activenode = $this->page->navigation->find_active_node();
            // If the settings menu has been forced then show the menu.
            if ($this->page->is_settings_menu_forced()) {
                $showcoursemenu = true;
            } else if (!empty($activenode) && ($activenode->type == navigation_node::TYPE_ACTIVITY ||
                $activenode->type == navigation_node::TYPE_RESOURCE)) {

                // We only want to show the menu on the first page of the activity. This means
                // the breadcrumb has no additional nodes.
                if ($currentnode && ($currentnode->key == $activenode->key && $currentnode->type == $activenode->type)) {
                    $showcoursemenu = true;
                }
            }
        }

        // This is the site front page.
        if (
            $context->contextlevel == CONTEXT_COURSE &&
            !empty($currentnode) &&
            $currentnode->key === 'home'
        ) {
            $showfrontpagemenu = true;
        }

        // This is the user profile page.
        if (
            $context->contextlevel == CONTEXT_USER &&
            !empty($currentnode) &&
            ($currentnode->key === 'myprofile')
        ) {
            $showusermenu = true;
        }

        if ($showfrontpagemenu) {
            $settingsnode = $this->page->settingsnav->find('frontpage', navigation_node::TYPE_SETTING);
            if ($settingsnode) {
                // Build an action menu based on the visible nodes from this navigation tree.
                $skipped = $this->build_action_menu_from_navigation($menu, $settingsnode, false, true);

                // We only add a list to the full settings menu if we didn't include every node in the short menu.
                if ($skipped) {
                    $text = get_string('morenavigationlinks');
                    $url = new moodle_url('/course/admin.php', array('courseid' => $this->page->course->id));
                    $link = new action_link($url, $text, null, null, new pix_icon('t/edit', $text));
                    $menu->add_secondary_action($link);
                }
            }
        } else if ($showcoursemenu) {
            $settingsnode = $this->page->settingsnav->find('courseadmin', navigation_node::TYPE_COURSE);
            if ($settingsnode) {
                // Build an action menu based on the visible nodes from this navigation tree.
                $skipped = $this->build_action_menu_from_navigation($menu, $settingsnode, false, true);

                // We only add a list to the full settings menu if we didn't include every node in the short menu.
                if ($skipped) {
                    $text = get_string('morenavigationlinks');
                    $url = new moodle_url('/course/admin.php', array('courseid' => $this->page->course->id));
                    $link = new action_link($url, $text, null, null, new pix_icon('t/edit', $text));
                    $menu->add_secondary_action($link);
                }
            }
        } else if ($showusermenu) {
            // Get the course admin node from the settings navigation.
            $settingsnode = $this->page->settingsnav->find('useraccount', navigation_node::TYPE_CONTAINER);
            if ($settingsnode) {
                // Build an action menu based on the visible nodes from this navigation tree.
                $this->build_action_menu_from_navigation($menu, $settingsnode);
            }
        }

        return $this->render($menu);
    }

    public function ismenuactive($x) {
        $pageurl = $this->page->url;

        if (!empty($x)) {
            if (strpos($pageurl, strval($x)) != false) {
                return $class = 'active';
            } else {
                return $class = '';
            }
        } else {
            return $class = '';
        }
    }

    public function mainsidebarmenu() {
        global $CFG, $COURSE, $USER, $DB;
        $theme = \theme_config::load('alpha');

        // Get user role ID.
        $context = context_course::instance($COURSE->id);
        $roles = get_user_roles($context, $USER->id, true);
        $role = key($roles);
        if ($role != null) {
            $roleid = $roles[$role]->id;
        } else {
            $roleid = 99;
        }
        // End.$rolenames = array();

        if (
            $this->page->include_region_main_settings_in_header_actions() &&
            !$this->page->blocks->is_block_present('settings')
        ) {
            // Only include the region main settings if the page has requested it and it doesn't already have
            // the settings block on it. The region main settings are included in the settings block and
            // duplicating the content causes behat failures.
            $this->page->add_header_action(html_writer::div(
                $this->region_main_settings_menu(),
                'd-print-none',
                ['id' => 'region-main-settings-menu']
            ));
        }

        $header = new stdClass();

        $course = $this->page->course;
        $context = context_course::instance($course->id);

        if (is_role_switched($course->id)) { // Has switched roles.
            $rolename = '';
            $realuser = \core\session\manager::get_realuser();
            $fullname = fullname($realuser, true);
            if ($role = $DB->get_record('role', array('id' => $USER->access['rsw'][$context->path]))) {
                $rolename = ': ' . role_get_name($role, $context);
            }

            $loggedinas = get_string('loggedinas', 'moodle', $fullname) . $rolename;
        }
        if (\core\session\manager::is_loggedinas()) {
            $header->loginas = $this->login_info();
        }
        if (is_role_switched($course->id) && !\core\session\manager::is_loggedinas()) {
            $header->roleswitch = $loggedinas;
        }
        $hascontentbankpermission = has_capability('contenttype/h5p:access', $context);

        $calendarurl = new moodle_url('/calendar/view.php?view=month');
        $calendarurl = '';
        if (isset($COURSE->id) && $COURSE->id > 1 && isloggedin() && !isguestuser()) {
            $calendarurl = new moodle_url('/calendar/view.php?view=upcoming', array('course' => $this->page->course->id));
        } else {
            $calendarurl = new moodle_url('/calendar/view.php?view=month');
        }

        if (
            !empty($CFG->defaulthomepage) &&
            ($CFG->defaulthomepage == HOMEPAGE_MY || $CFG->defaulthomepage == HOMEPAGE_MYCOURSES)
        ) {
            // We need to stop automatic redirection.
            $sitehomeurl = new moodle_url('/?redirect=0');
        } else {
            $sitehomeurl = new moodle_url('/');
        }

        if ($this->page->pagetype == 'site-index') {
            $isfrontpage = 'active';
        } else {
            $isfrontpage = '';
        }

        // Header links on non course areas.
        if (isloggedin() && !isguestuser()) {

        // Turn on/off menu items..
        $isitemonsitehome = false;
        $isitemondashboard = false;
        $isitemoncalendar = false;
        $isitemoncontentbank = false;
        $isitemonprivatefiles = false;
        $isitemonmycourses = false;
        $iscustomitem1on = false;
        $iscustomitem2on = false;
        $iscustomitem3on = false;
        $iscustomitem4on = false;
        $iscustomitem5on = false;

        $possitehome = null;
        $posdashboard = null;
        $posprivatefiles = null;
        $poscontentbank = null;
        $posmycourses = null;
        $poscalendar = null;

        $poscustomitem1 = '7';
        $labelcustomitem1 = null;
        $iconcustomitem1 = null;
        $urlcustomitem1 = null;
        $customitemrole1 = null;

        $poscustomitem2 = '8';
        $labelcustomitem2 = null;
        $iconcustomitem2 = null;
        $urlcustomitem2 = null;
        $customitemrole2 = null;

        $poscustomitem3 = '9';
        $labelcustomitem3 = null;
        $iconcustomitem3 = null;
        $urlcustomitem3 = null;
        $customitemrole3 = null;

        $poscustomitem4 = '10';
        $labelcustomitem4 = null;
        $iconcustomitem4 = null;
        $urlcustomitem4 = null;
        $customitemrole4 = null;

        $poscustomitem5 = '11';
        $labelcustomitem5 = null;
        $iconcustomitem5 = null;
        $urlcustomitem5 = null;
        $customitemrole5 = null;

        if ($this->page->pagelayout == "mydashboard") {
            $isdashboardpage = 'active';
        } else {
            $isdashboardpage = '';
        }

        if (get_config('theme_alpha', 'isitemonsitehome') == 1) {
            $isitemonsitehome = true;

            if (!empty(get_config('theme_alpha', 'possitehome'))) {
                $possitehome = $theme->settings->possitehome;
            } else {
                $possitehome = '1';
            }
            
        }
        
        if (get_config('theme_alpha', 'isitemondashboard') == 1) {
            $isitemondashboard = true;

            if (!empty(get_config('theme_alpha', 'posdashboard'))) {
                $posdashboard = $theme->settings->posdashboard;
            } else {
                $posdashboard = '2';
            }
        }

        if (get_config('theme_alpha', 'isitemoncalendar') == 1) {
            $isitemoncalendar = true;

            if (!empty(get_config('theme_alpha', 'poscalendar'))) {
                $poscalendar = $theme->settings->poscalendar;
            } else {
                $poscalendar = '3';
            }
        }

        if (get_config('theme_alpha', 'isitemoncontentbank') == 1) {
            $isitemoncontentbank = true;

            if (!empty(get_config('theme_alpha', 'poscontentbank'))) {
                $poscontentbank = $theme->settings->poscontentbank;
            } else {
                $poscontentbank = '4';
            }
        }

        if (get_config('theme_alpha', 'isitemonprivatefiles') == 1) {
            $isitemonprivatefiles = true;

            if (!empty(get_config('theme_alpha', 'posprivatefiles'))) {
                $posprivatefiles = $theme->settings->posprivatefiles;
            } else {
                $posprivatefiles = '5';
            }
        }

        if (get_config('theme_alpha', 'isitemonmycourses') == 1) {
            $isitemonmycourses = true;

            if (!empty(get_config('theme_alpha', 'posmycourses'))) {
                $posmycourses = $theme->settings->posmycourses;
            } else {
                $posmycourses = '6';
            }
        }

        if ($theme->settings->iscustomitem1on == true) {
            $iscustomitem1on = true;

            // User role restriction.
            $customitemrole1 = theme_alpha_get_setting("customitemrole1");
            if($customitemrole1 == 1) {
                if($roleid == 1 || $roleid == 2 || $roleid == 3 || $roleid == 4 || is_siteadmin() ) {
                    $iscustomitem1on = true;
                } else {
                    $iscustomitem1on = false;
                }
            }
            // End.

            if ($theme->settings->poscustomitem1 != null) {
                $poscustomitem1 = $theme->settings->poscustomitem1;
            }
            if ($theme->settings->labelcustomitem1 != null) {
                $labelcustomitem1 = format_text(($theme->settings->labelcustomitem1), FORMAT_HTML, array('noclean' => true));
            }

            if ($theme->settings->iconcustomitem1 != null) {
                $iconcustomitem1 = $theme->settings->iconcustomitem1;
            }

            if ($theme->settings->urlcustomitem1 != null) {
                $urlcustomitem1 = $theme->settings->urlcustomitem1;
            }
        }

        if ($theme->settings->iscustomitem2on == true) {
            $iscustomitem2on = true;

            // User role restriction.
            $customitemrole2 = theme_alpha_get_setting("customitemrole2");
            if($customitemrole2 == 1) {
                if($roleid == 1 || $roleid == 2 || $roleid == 3 || $roleid == 4 || is_siteadmin() ) {
                    $iscustomitem2on = true;
                } else {
                    $iscustomitem2on = false;
                }
            }
            // End.

            if ($theme->settings->poscustomitem2 != null) {
                $poscustomitem2 = $theme->settings->poscustomitem2;
            }
            if ($theme->settings->labelcustomitem2 != null) {
                $labelcustomitem2 = format_text(($theme->settings->labelcustomitem2), FORMAT_HTML, array('noclean' => true));
            }

            if ($theme->settings->iconcustomitem2 != null) {
                $iconcustomitem2 = $theme->settings->iconcustomitem2;
            }

            if ($theme->settings->urlcustomitem2 != null) {
                $urlcustomitem2 = $theme->settings->urlcustomitem2;
            }
        }

        if ($theme->settings->iscustomitem3on == true) {
            $iscustomitem3on = true;

            // User role restriction.
            $customitemrole3 = theme_alpha_get_setting("customitemrole3");
            if($customitemrole3 == 1) {
                if($roleid == 1 || $roleid == 2 || $roleid == 3 || $roleid == 4 || is_siteadmin() ) {
                    $iscustomitem3on = true;
                } else {
                    $iscustomitem3on = false;
                }
            }
            // End.

            if ($theme->settings->poscustomitem3 != null) {
                $poscustomitem3 = $theme->settings->poscustomitem3;
            }
            if ($theme->settings->labelcustomitem3 != null) {
                $labelcustomitem3 = format_text(($theme->settings->labelcustomitem3), FORMAT_HTML, array('noclean' => true));
            }

            if ($theme->settings->iconcustomitem3 != null) {
                $iconcustomitem3 = $theme->settings->iconcustomitem3;
            }

            if ($theme->settings->urlcustomitem3 != null) {
                $urlcustomitem3 = $theme->settings->urlcustomitem3;
            }
        }

        if ($theme->settings->iscustomitem4on == true) {
            $iscustomitem4on = true;

            // User role restriction.
            $customitemrole4 = theme_alpha_get_setting("customitemrole4");
            if($customitemrole4 == 1) {
                if($roleid == 1 || $roleid == 2 || $roleid == 3 || $roleid == 4 || is_siteadmin() ) {
                    $iscustomitem4on = true;
                } else {
                    $iscustomitem4on = false;
                }
            }
            // End.

            if ($theme->settings->poscustomitem4 != null) {
                $poscustomitem4 = $theme->settings->poscustomitem4;
            }
            if ($theme->settings->labelcustomitem4 != null) {
                $labelcustomitem4 = format_text(($theme->settings->labelcustomitem4), FORMAT_HTML, array('noclean' => true));
            }

            if ($theme->settings->iconcustomitem4 != null) {
                $iconcustomitem4 = $theme->settings->iconcustomitem4;
            }

            if ($theme->settings->urlcustomitem4 != null) {
                $urlcustomitem4 = $theme->settings->urlcustomitem4;
            }
        }

        if ($theme->settings->iscustomitem5on == true) {
            $iscustomitem5on = true;

            // User role restriction.
            $customitemrole5 = theme_alpha_get_setting("customitemrole5");
            if($customitemrole5 == 1) {
                if($roleid == 1 || $roleid == 2 || $roleid == 3 || $roleid == 4 || is_siteadmin() ) {
                    $iscustomitem5on = true;
                } else {
                    $iscustomitem5on = false;
                }
            }
            // End.

            if ($theme->settings->poscustomitem5 != null) {
                $poscustomitem5 = $theme->settings->poscustomitem5;
            }
            if ($theme->settings->labelcustomitem5 != null) {
                $labelcustomitem5 = format_text(($theme->settings->labelcustomitem5), FORMAT_HTML, array('noclean' => true));
            }

            if ($theme->settings->iconcustomitem5 != null) {
                $iconcustomitem5 = $theme->settings->iconcustomitem5;
            }

            if ($theme->settings->urlcustomitem5 != null) {
                $urlcustomitem5 = $theme->settings->urlcustomitem5;
            }
        }
                    // First, get the user's roles
            $context = context_system::instance();
            $userroles = get_user_roles($context, $USER->id);
            $rolenames = array();
            foreach ($userroles as $role) {
            $rolenames[] = $role->shortname;
            }

            // Define which roles can see which items
            $customitem1_allowed_roles = array('manager', 'coursecreator', 'editingteacher', 'teacher');
            $customitem3_allowed_roles = array('manager', 'editingteacher','teacher');
            $customitem4_allowed_roles = array('student');

            // Check if user has any of the allowed roles
            $can_see_customitem1 = array_intersect($rolenames, $customitem1_allowed_roles);
            $can_see_customitem3 = array_intersect($rolenames, $customitem3_allowed_roles);
            $can_see_customitem4 = array_intersect($rolenames, $customitem4_allowed_roles);

            $headerlinks = array(
                "0" => array(
                    'position' => $possitehome,
                    'status' => $isitemonsitehome && !isguestuser(),
                    'icon' => '<svg
                        width="20"
                        height="20"
                        fill="none"
                        viewBox="0 0 24 24">
                        <path
                            stroke="currentColor"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.5"
                            d="M6.75024 19.2502H17.2502C18.3548 19.2502 19.2502
                            18.3548 19.2502 17.2502V9.75025L12.0002
                            4.75024L4.75024 9.75025V17.2502C4.75024 18.3548
                            5.64568 19.2502 6.75024 19.2502Z"></path>
                            <path
                                stroke="currentColor"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M9.74963 15.7493C9.74963 14.6447 10.6451
                                13.7493 11.7496 13.7493H12.2496C13.3542 13.7493
                                14.2496 14.6447 14.2496
                                15.7493V19.2493H9.74963V15.7493Z"></path></svg>',
                    'title' => get_string('sitehome', 'moodle'),
                    'url' => $sitehomeurl,
                    'isactiveitem' => $isfrontpage,
                    'itemid' => 'itemHome',
                ),
                "1" => array(
                    'position' => $posdashboard,
                    'status' => $isitemondashboard &&
                        !isguestuser() &&
                        $CFG->enabledashboard,
                    'icon' => '
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M65.2881 156.93L65.2665 145.528C65.2496 121.446 74.6595 118.51 96.5136 118.524L424.205 118.31C438.284 118.364 447.396 127.312 447.24 141.446C447.484 144.231 447.258 150.044 447.25 153.082L447.251 356.477C447.258 389.657 442.158 391.279 409.727 391.234L108.243 391.243C92.6953 391.25 66.5253 393.697 65.5232 371.162C65.1245 362.197 65.2826 353.062 65.2874 344.067L65.2881 156.93ZM434.511 156.93C421.631 156.669 407.694 156.925 394.738 156.926L76.9906 156.93C76.8235 161.796 76.9795 167.259 76.9853 172.177L76.9703 360.39C76.9345 368.595 76.9274 378.58 88.0993 378.653L406.753 378.504C414.913 378.503 434.117 381.311 434.4 369.027C434.578 361.351 434.517 353.67 434.518 345.993L434.511 156.93ZM417.813 143.803C421.229 143.414 422.171 142.445 423.097 139.164C421.035 131.489 405.413 134.366 398.022 134.365L338.972 134.362C335.059 134.362 329.579 134.185 325.784 134.369C317.229 135.214 319.154 144.049 325.605 143.847C328.869 143.745 332.038 143.81 335.043 143.806L417.813 143.803ZM97.8941 145.332C101.494 144.567 103.79 141.026 103.02 137.427C102.25 133.828 98.7066 131.536 95.1085 132.31C91.5163 133.083 89.2289 136.619 89.9975 140.212C90.7661 143.806 94.3001 146.097 97.8941 145.332ZM121.876 145.215C125.425 144.255 127.524 140.599 126.564 137.049C125.604 133.499 121.947 131.4 118.398 132.361C114.848 133.321 112.75 136.977 113.71 140.527C114.67 144.076 118.326 146.175 121.876 145.215ZM144.447 145.173C153.911 142.179 151.607 132.173 142.812 132.341C134.917 134.061 135.888 145.735 144.447 145.173Z"/><path fill="#C1DDF5" transform="scale(0.046875 0.046875)" d="M206.201 353.906L206.195 316.039C206.196 308.954 206.089 302.146 206.516 295.07C207.203 283.694 217.677 285.81 226.175 285.833L279.628 285.846C287.894 285.841 306.63 282.432 306.791 293.989C307.07 313.938 306.591 333.955 306.839 353.906C306.582 365.351 294.108 362.003 285.377 361.996L226.477 361.998C217.981 362.015 206.29 365.03 206.201 353.906Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M206.201 353.906C229.501 354.18 253.451 353.911 276.798 353.908L296.5 353.889C299.267 353.88 304.2 353.717 306.839 353.906C306.582 365.351 294.108 362.003 285.377 361.996L226.477 361.998C217.981 362.015 206.29 365.03 206.201 353.906Z"/><path fill="#F6BE5B" transform="scale(0.046875 0.046875)" d="M281.449 305.677C283.71 305.803 295.26 317.132 294.57 319.677C292.026 329.073 284.352 319.575 281.449 316.038C278.258 320.938 268.247 330.352 263.333 335.114C257.119 341.135 249.855 323.664 241.713 320.093C238.873 321.895 237.16 323.906 234.856 326.325C232.469 328.308 229.627 332.457 226.642 333.313C223.811 334.125 219.946 329.888 221.616 327.379C223.567 324.447 238.704 308.349 242.601 307.952C244.679 307.74 257.06 322.393 260.113 324.681L260.402 324.895C265.927 319.927 275.851 309.05 281.449 305.677Z"/><path fill="#224F76" transform="scale(0.046875 0.046875)" d="M219.045 339.629L267.312 339.627C276.832 339.628 286.768 339.472 296.258 339.629C296.289 340.841 296.701 346.315 296.258 346.931L227.26 346.953C220.313 346.964 215.761 348.973 217.934 340.04C217.997 339.781 218.77 339.697 219.045 339.629Z"/><path fill="#C1DDF5" transform="scale(0.046875 0.046875)" d="M324.064 353.906L324.061 313.667C324.05 290.532 319.159 285.793 343.735 285.842L391.494 285.836C397.246 285.834 403.009 285.754 408.755 286.008C420.06 286.509 419.268 293.28 419.277 302.746L419.283 341.535C419.284 345.409 419.423 350.112 419.274 353.906C418.68 365.07 409.464 362.812 401.328 362.809L349.848 362.798C340.413 362.796 325.888 365.809 324.064 353.906Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M324.064 353.906C330.801 353.566 340.915 353.906 347.893 353.907L410.949 353.931C413.086 353.954 417.431 354.177 419.274 353.906C418.68 365.07 409.464 362.812 401.328 362.809L349.848 362.798C340.413 362.796 325.888 365.809 324.064 353.906Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M391.159 296.264C393.464 296.234 406.308 296.744 406.163 299.36C406.036 301.64 403.323 312.091 401.866 314.003C399.893 314.7 397.3 311.417 396.204 310.038C394.276 312.064 383.163 322.915 381.656 322.389C378.996 321.46 373.546 316.209 372.063 314.005C366.023 317.668 356.135 327.564 350.741 332.58C340.282 342.384 337.257 335.227 343.085 329.801C346.653 326.478 367.381 307.178 370.716 305.677C370.803 305.715 370.89 305.753 370.977 305.791L371.409 305.99C374.865 307.57 378.431 311.552 381.938 314.005C384.379 310.09 389.225 306.579 392.897 303.549C391.159 301.356 387.33 298.315 391.159 296.264Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M399.525 320.093C401.553 319.928 403.841 319.703 405.465 321.118C406.109 327.005 405.986 343.37 405.448 349.379C404.711 349.736 403.781 349.7 402.913 349.759C400.329 349.632 398.801 349.617 396.204 349.759L396.204 320.695C397.373 320.387 398.337 320.267 399.525 320.093Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M380.155 328.498C382.854 328.204 384.499 328.133 387.182 328.498C387.187 332.25 388.542 348.909 385.654 349.759L378.26 349.759C378.215 346.258 376.598 328.964 380.155 328.498Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M360.229 329.483C362.62 329.429 366.502 329.123 368.63 329.876C370.018 331.393 369.513 346.671 369.504 349.759L360.229 349.759L360.229 329.483Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M343.178 339.629C350.581 339.032 353.789 340.939 351.358 349.622L350.741 349.759C347.647 350.006 345.322 349.931 342.264 349.759C342.277 347.556 341.196 340.798 343.178 339.629Z"/><path fill="#C1DDF5" transform="scale(0.046875 0.046875)" d="M94.096 360.007C93.6064 356.819 94.0788 350.407 94.0903 346.854L94.0923 303.49C94.1056 292.748 92.216 285.91 106.034 285.878L171.832 285.86C186.633 285.891 189.774 285.443 189.769 300.798L189.76 312.626C189.746 326.327 189.607 340.218 189.743 353.906C189.946 357.955 189.531 359.064 186.652 361.995C182.902 362.209 178.079 362.002 174.183 361.997L113.481 361.995C109.428 362.003 94.8524 363.809 94.096 360.007Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M94.096 353.906C101.481 354.323 111.06 353.844 118.777 353.912L189.743 353.906C189.946 357.955 189.531 359.064 186.652 361.995C182.902 362.209 178.079 362.002 174.183 361.997L113.481 361.995C109.428 362.003 94.8524 363.809 94.096 360.007C94.2655 358.504 94.1259 355.523 94.096 353.906Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M161.78 298.199L173.772 298.199L173.772 351.49C169.739 351.357 165.814 351.374 161.78 351.49L161.78 298.199Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M108.847 300.496L120.821 300.496L120.821 351.49C116.991 351.467 112.609 351.685 108.847 351.49L108.847 300.496Z"/><path fill="#F6BE5B" transform="scale(0.046875 0.046875)" d="M144.447 316.038C147.708 316.225 152.645 316.051 156.031 316.038L156.038 339.304C156.044 343.123 156.222 347.763 156.031 351.49C154.7 351.713 146.498 351.491 144.447 351.49L144.447 316.038Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M129.391 326.325L138.535 326.325L138.535 351.49L135.512 351.49C132.427 351.209 129.594 351.338 126.525 351.49L126.525 326.325L129.391 326.325Z"/><path fill="#16DDC3" transform="scale(0.046875 0.046875)" d="M142.778 173.644C168.291 173.672 189.259 193.784 190.349 219.274C190.456 221.765 190.367 224.261 190.083 226.738C187.165 252.199 164.638 270.796 139.085 268.839C113.533 266.882 94.1006 245.072 95.094 219.463C96.0874 193.855 117.151 173.616 142.778 173.644ZM179.528 226.66C179.368 225.425 179.513 220.879 179.528 219.402C177.756 201.183 166.214 187.618 148.305 184.477C146.857 184.223 144.213 184.208 143.015 183.75L142.812 182.807L142.763 183.628C142.494 183.864 134.647 184.777 133.175 185.152C106.484 191.943 96.323 225.549 114.693 246.053C136.203 270.061 174.36 258.157 179.528 226.66Z"/><path fill="#1E6980" transform="scale(0.046875 0.046875)" d="M141.976 197.73C149.111 197.272 146.478 209.953 146.517 215.27C147.663 216.375 148.428 217.465 149.381 218.735C152.611 218.936 162.377 217.853 163.699 219.938C167.987 226.697 156.324 225.753 154.47 225.737C153.61 225.739 150.044 225.591 149.381 225.737C142.895 232.926 129.65 225.851 139.496 215.27C139.235 211.503 139.479 204.303 139.496 200.313C140.339 198.971 140.683 198.617 141.976 197.73Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M142.778 173.644C168.291 173.672 189.259 193.784 190.349 219.274C190.456 221.765 190.367 224.261 190.083 226.738C186.791 226.575 182.87 226.661 179.528 226.66C179.368 225.425 179.513 220.879 179.528 219.402C177.756 201.183 166.214 187.618 148.305 184.477C146.857 184.223 144.213 184.208 143.015 183.75L142.812 182.807C142.631 180.668 142.775 175.972 142.778 173.644Z"/><path fill="#1E6980" transform="scale(0.046875 0.046875)" d="M190.349 219.274C190.456 221.765 190.367 224.261 190.083 226.738C186.791 226.575 182.87 226.661 179.528 226.66C179.368 225.425 179.513 220.879 179.528 219.402C182.79 219.205 187.016 219.295 190.349 219.274Z"/><path fill="#3781CA" transform="scale(0.046875 0.046875)" d="M367.242 192.816C382.005 192.258 394.434 203.757 395.024 218.519C395.615 233.281 384.144 245.736 369.383 246.359C354.576 246.984 342.073 235.469 341.481 220.66C340.889 205.851 352.432 193.375 367.242 192.816Z"/><path fill="#DD884B" transform="scale(0.046875 0.046875)" d="M365.921 214.466C366.72 215.858 369.459 215.715 372.063 218.735C372.648 219.778 373.003 220.65 373.47 221.743C369.266 235.992 349.814 223.426 365.921 214.466Z"/><path fill="#F6BE5B" transform="scale(0.046875 0.046875)" d="M373.47 202.17C375.642 204.373 377.613 205.057 380.155 206.718C377.603 210.54 374.267 214.831 372.063 218.735C369.459 215.715 366.72 215.858 365.921 214.466C368.155 210.174 370.313 205.838 373.47 202.17Z"/><path fill="#16DDC3" transform="scale(0.046875 0.046875)" d="M211.659 183.766L263.272 183.755C268.491 183.755 291.138 183.138 294.232 184.29C297.439 185.485 298.754 191.532 292.54 193.312C289.408 193.541 284.638 193.321 281.322 193.318L229.356 193.326C222.519 193.333 208.881 196.02 207.134 188.67C207.826 185.883 208.751 184.409 211.659 183.766Z"/><path fill="#F6BE5B" transform="scale(0.046875 0.046875)" d="M210.836 229.597C213.181 229.449 217.136 229.587 219.614 229.587L275.215 229.648C284.215 229.727 284.258 237.759 278.602 239.706C276.417 239.854 273.315 239.723 271.05 239.72L210.215 239.706C205.896 236.606 204.952 231.336 210.836 229.597Z"/><path fill="#6BDDF0" transform="scale(0.046875 0.046875)" d="M317.157 221.743C320.42 221.318 331.549 221.473 334.937 221.743C336.275 230.376 337.968 234.307 343.178 241.145C341.74 242.981 338.428 246.273 336.681 248.103C334.706 250.136 332.518 252.353 330.849 254.627C321.931 244.865 317.59 235.059 317.157 221.743Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M401.176 221.743L419.274 221.743C420.023 232.329 414.802 242.817 408.701 251.116C407.918 252.121 406.727 252.635 405.596 253.249C402.453 250.379 395.616 243.116 392.897 241.145C398.122 235.451 400.135 229.177 401.176 221.743Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M405.596 185.935C414.057 192.029 418.869 206.642 419.274 216.499L407.754 216.499C405.2 216.648 403.726 216.673 401.176 216.499C399.088 208.246 398.482 205.696 393.666 198.513C397.152 195.093 402.516 189.587 405.596 185.935Z"/><path fill="#F6BE5B" transform="scale(0.046875 0.046875)" d="M346.714 245.199C354.353 247.771 355.215 251.002 365.921 252.475C365.938 256.819 365.102 266.254 365.921 270.011C361.883 270.012 358.733 269.403 354.756 268.758C348.624 266.772 339.07 263.549 334.937 258.399C336.881 255.175 343.828 248.162 346.714 245.199Z"/><path fill="#F6BE5B" transform="scale(0.046875 0.046875)" d="M363.09 169.748L365.921 169.748L365.921 187.023C358.105 187.681 353.162 190.424 346.714 194.411C344.941 192.813 344.454 192.316 343.178 190.341C340.772 188.306 336.77 184.485 334.937 181.901C341.665 174.776 353.428 170.249 363.09 169.748Z"/><path fill="#3DD493" transform="scale(0.046875 0.046875)" d="M389.176 245.199C391.557 245.762 398.839 254.634 402.22 257.014C395.185 263.848 388.912 264.439 381.938 268.758C378.164 268.91 374.625 269.773 370.716 270.011L370.716 252.475C379.488 251.267 381.695 249.734 389.176 245.199Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M330.849 185.935C333.083 187.5 341.225 196.219 343.178 198.513C337.958 203.63 336.441 209.595 334.937 216.499C332.99 216.395 331.721 216.408 329.768 216.499C325.931 216.54 320.712 216.156 317.157 216.499C317.322 207.275 323.222 191.476 330.849 185.935Z"/><path fill="#3DD493" transform="scale(0.046875 0.046875)" d="M370.716 169.748C381.317 169.437 395.002 175.071 402.22 182.807C399.613 184.978 398.213 185.996 396.204 188.67C392.486 191.56 391.496 195.786 387.894 193.135C382.344 189.051 377.433 187.987 370.716 187.023L370.716 169.748Z"/><path fill="#5FA9E4" transform="scale(0.046875 0.046875)" d="M210.836 206.718C221.222 205.473 239.383 206.675 250.384 206.735C257.585 206.775 259.828 213.565 253.616 216.499C249.436 216.731 211.401 216.75 209.945 216.148C205.433 214.281 206.369 208.154 210.836 206.718Z"/><path fill="#F3645C" transform="scale(0.046875 0.046875)" d="M210.215 253.249L240.088 253.236C244.571 253.236 250.442 252.976 254.761 253.466C258.378 253.877 259.407 260.079 254.849 262.477C252.672 262.612 249.29 262.489 247.021 262.489L218.931 262.485C216.703 262.483 213.475 262.638 211.349 262.268C206.164 261.365 206.033 255.888 210.215 253.249Z"/><path fill="#6BDDF0" transform="scale(0.046875 0.046875)" d="M447.24 141.446C447.484 144.231 447.258 150.044 447.25 153.082L447.251 356.477C447.258 389.657 442.158 391.279 409.727 391.234L108.243 391.243C92.6953 391.25 66.5253 393.697 65.5232 371.162C65.1245 362.197 65.2826 353.062 65.2874 344.067L65.2881 156.93C67.5494 156.694 74.5155 156.914 76.9906 156.93C76.8235 161.796 76.9795 167.259 76.9853 172.177L76.9703 360.39C76.9345 368.595 76.9274 378.58 88.0993 378.653L406.753 378.504C414.913 378.503 434.117 381.311 434.4 369.027C434.578 361.351 434.517 353.67 434.518 345.993L434.511 156.93C439.193 157.152 442.537 157.345 447.24 156.93C447.261 152.007 447.014 146.263 447.24 141.446Z"/></svg>
                                ',
                    'title' => get_string('myhome', 'moodle'),
                    'url' => new moodle_url('/my/'),
                    'isactiveitem' => $isdashboardpage,
                    'itemid' => 'itemDashboard',
                ),
                "2" => array(
                    'position' => $posprivatefiles,
                    'status' => $isitemonprivatefiles && !isguestuser(),
                    'icon' => '<svg width="20" height="20" fill="none" viewBox="0 0 24 24">
                                <path
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M19.25 11.75L17.6644 6.20056C17.4191 5.34195 16.6344
                                    4.75 15.7414 4.75H8.2586C7.36564 4.75 6.58087
                                    5.34196 6.33555 6.20056L4.75 11.75"></path>
                                <path
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M10.2142 12.3689C9.95611 12.0327 9.59467
                                    11.75 9.17085 11.75H4.75V17.25C4.75 18.3546
                                    5.64543 19.25 6.75 19.25H17.25C18.3546 19.25
                                    19.25 18.3546 19.25 17.25V11.75H14.8291C14.4053
                                    11.75 14.0439 12.0327 13.7858 12.3689C13.3745
                                    12.9046 12.7276 13.25 12 13.25C11.2724 13.25
                                    10.6255 12.9046 10.2142 12.3689Z"></path>
                                </svg>
                                ',
                    'title' => get_string('privatefiles', 'moodle'),
                    'url' => new moodle_url('/user/files.php'),
                    'isactiveitem' => $this->ismenuactive('/user/files'),
                    'itemid' => 'itemFiles',
                ),
                "3" => array(
                    'position' => $poscalendar,
                    'status' => $isitemoncalendar && !isguestuser(),
                    'icon' => '
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><defs><linearGradient id="gradient_0" gradientUnits="userSpaceOnUse" x1="248.51044" y1="441.00043" x2="265.63547" y2="66.782936"><stop offset="0" stop-color="#043794"/><stop offset="1" stop-color="#AE60B7"/></linearGradient></defs><path fill="url(#gradient_0)" transform="scale(0.046875 0.046875)" d="M334.23 110.261C334.341 97.5767 332.801 88.5492 342.64 78.6082C353.084 68.056 370.203 69.3469 380.393 79.5605C389.112 88.2991 387.195 99.0604 387.226 110.261C398.821 110.237 418.102 108.918 426.973 117.008C437.721 124.678 438.745 134.804 438.745 146.484L438.733 401.928C438.471 427.712 423.589 434.394 399.361 434.385L102.338 434.431C80.498 433.569 73.8887 414.732 73.988 395.937L74.0147 158.301C74.0122 152.497 73.8321 146.648 73.9482 140.852C74.3158 122.504 88.3807 109.748 106.595 110.261L125.332 110.261C125.299 99.5233 124.73 87.337 133.005 79.0612C142.743 69.3205 159.532 68.5279 169.499 78.5451C179.478 88.5737 177.551 97.5209 177.794 110.261L229.672 110.261C229.704 105.315 229.188 98.7396 230.009 94.0093C233.733 72.5351 260.233 63.5045 275.428 79.828C284.442 89.4727 282.487 98.2259 282.662 110.261L334.23 110.261Z"/><defs><linearGradient id="gradient_1" gradientUnits="userSpaceOnUse" x1="77.852158" y1="368.02118" x2="436.90424" y2="252.99159"><stop offset="0" stop-color="#CCE4ED"/><stop offset="1" stop-color="white"/></linearGradient></defs><path fill="url(#gradient_1)" transform="scale(0.046875 0.046875)" d="M106.595 206.803L422.902 206.803L422.905 383.499C422.912 396.967 426.68 418.434 407.361 419.265L116.602 419.276C99.0683 419.288 89.7012 419.057 89.6736 399.257L89.6929 206.803L106.595 206.803Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M338.705 289.512L367.608 289.49C370.147 289.49 384.895 288.541 386.343 290.719C387.041 291.77 389.858 326.926 384.631 330.063C379.052 330.413 369.606 330.066 363.587 330.066L349.021 330.086C343.034 330.094 337.051 332.176 336.356 324.54C335.907 319.604 334.511 291.628 338.705 289.512Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M269.065 289.512L298.768 289.491C304.968 289.492 315.938 286.873 315.972 294.426C316.002 301.184 318.667 327.776 312.978 330.063C300.832 331.057 284.439 330.188 271.998 330.027C269.857 330 266.481 329.549 266.427 326.662C266.314 320.631 263.779 290.916 269.065 289.512Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M128.765 289.512L157.013 289.496C160.818 289.497 170.007 288.975 173.036 289.895C176.354 290.903 174.389 328.022 174.102 328.559C173.604 329.489 172.387 329.779 171.467 330.063C165.371 330.284 130.991 330.634 128.079 329.629C122.932 327.85 125.037 299.924 125.422 294.478C125.617 291.717 125.987 290.377 128.765 289.512Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M198.451 289.512L226.597 289.507C230.369 289.506 241.904 288.91 244.642 290.631C245.59 292.611 247.438 326.994 243.392 330.063C241.378 330.261 238.355 330.1 236.254 330.081L208.204 330.082C203.852 330.082 196.892 331.851 196.767 325.711C196.716 319.617 195.687 291.441 198.451 289.512Z"/><defs><linearGradient id="gradient_2" gradientUnits="userSpaceOnUse" x1="291.8905" y1="391.14801" x2="290.11118" y2="350.8078"><stop offset="0" stop-color="#1895ED"/><stop offset="1" stop-color="#00ACEE"/></linearGradient></defs><path fill="url(#gradient_2)" transform="scale(0.046875 0.046875)" d="M269.065 351.359C269.255 351.355 269.445 351.351 269.635 351.348L298.441 351.347C316.547 351.356 316.003 348.269 315.99 367.11L315.981 388.174C314.961 389.622 314.55 390.096 312.978 390.892C306.515 391.307 299.317 390.906 292.79 390.906C287.783 390.906 268.126 393.209 266.731 387.707C265.967 384.691 263.843 352.597 269.065 351.359Z"/><defs><linearGradient id="gradient_3" gradientUnits="userSpaceOnUse" x1="145.65515" y1="393.33658" x2="154.23984" y2="348.40451"><stop offset="0" stop-color="#198DE5"/><stop offset="1" stop-color="#01ACED"/></linearGradient></defs><path fill="url(#gradient_3)" transform="scale(0.046875 0.046875)" d="M130.677 351.359L156.272 351.352C172.248 351.349 174.598 347.285 174.516 361.372L174.498 372.816C174.495 379.56 177.425 390.232 169.813 390.892L144.791 390.901C124.739 390.961 125.434 394.302 125.372 373.691L125.291 362.361C125.244 356.938 123.955 351.94 130.677 351.359Z"/><path fill="#0AA1ED" transform="scale(0.046875 0.046875)" d="M200.954 351.359L226.574 351.353C231.572 351.353 239.185 350.771 243.95 352.359C246.779 353.303 245.313 382.368 245.211 386.201C245.139 388.925 243.64 390.51 241.048 390.892C228.139 391.363 214.659 390.547 201.707 390.89C199.381 390.952 196.853 389.914 196.823 387.173C196.706 376.693 196.735 366.135 196.843 355.648C196.877 352.466 198.091 351.644 200.954 351.359Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M338.705 231.739L370.358 231.722C377.168 231.719 386.693 228.84 387.233 237.165C387.568 242.327 389.24 265.037 384.631 267.437C376.451 269.358 348.367 267.878 338.705 268.017C338.067 267.359 337.276 266.635 336.869 265.807C336.113 264.272 334.098 233.785 338.705 231.739Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M130.677 231.169C135.03 230.652 173.245 230.653 173.924 232.112C174.982 234.384 174.724 264.271 173.783 267.004C172.754 268.068 171.327 267.931 169.813 268.017C164.613 268.02 129.081 268.569 127.173 267.433C123.048 264.979 125.755 233.234 126.2 232.679C127.313 231.293 129.058 231.305 130.677 231.169Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M271.366 231.739L300.287 231.721C306.475 231.717 312.7 229.807 315.981 234.997C316.253 239.271 315.888 245.079 316.005 249.6C315.896 254.885 318.208 266.924 311.813 268.017L269.065 268.017C264.129 263.262 266.227 242.411 266.334 234.997C267.949 232.437 268.396 232.085 271.366 231.739Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M200.954 231.739C207.417 231.602 240.983 230.821 245.033 232.285C246.076 235.141 245.35 257.972 245.511 264.012C245.576 266.449 244.573 267.748 242.141 268.017L214.577 268.015C211.298 268.016 200.103 268.399 197.76 267.647C195.766 265.054 196.761 239.639 196.952 235.276C197.107 231.722 197.91 231.823 200.954 231.739Z"/><path fill="#BCDCE8" transform="scale(0.046875 0.046875)" d="M97.6884 371.158C98.5122 371.988 99.7633 371.012 101.016 372.184C105.685 376.552 108.746 381.449 109.774 387.694C109.851 388.159 116.462 394.953 117.86 403.217C119.288 405.267 125.023 406.999 121.784 408.31C120.891 411.033 119.268 407.529 117.237 408.692C117.336 410.688 121.251 409.183 117.63 412.187L116.353 413.793C114.963 413.538 114.623 413.179 113.586 414.121L113.233 414.025L113.177 413.602C112.583 413.506 110.928 413.558 110.235 413.643C97.1226 415.234 96.1347 407.246 94.3762 406.565C90.9378 405.233 93.2446 403.55 92.8504 400.718C92.7238 393.648 93.2721 377.22 97.6884 371.158Z"/><path fill="#EE577F" transform="scale(0.046875 0.046875)" d="M99.7349 127.926C102.794 127.616 106.463 127.888 109.624 127.912L126.035 127.926C123.305 153.234 148.922 169.139 167.421 153.901C175.973 146.856 178.367 138.621 177.794 127.926L229.672 127.926C228.479 140.388 232.035 140.888 235.848 149.45C236.585 149.965 238.448 151.814 239.181 152.501C257.009 169.203 284.56 153.256 282.662 127.926L334.23 127.926C330.355 164.505 386.401 171.833 387.692 127.926C396.658 127.923 405.811 127.814 414.764 127.926C426.425 138.016 422.911 144.046 422.912 159.427L422.902 191.123L258.632 191.123L89.6929 191.123L89.6834 164.334C89.6813 150.002 85.7173 134.854 99.7349 127.926Z"/><defs><linearGradient id="gradient_4" gradientUnits="userSpaceOnUse" x1="303.08209" y1="184.20815" x2="417.26572" y2="127.26226"><stop offset="0" stop-color="#F28989"/><stop offset="1" stop-color="#FAB2A2"/></linearGradient></defs><path fill="url(#gradient_4)" transform="scale(0.046875 0.046875)" d="M282.662 127.926L334.23 127.926C330.355 164.505 386.401 171.833 387.692 127.926C396.658 127.923 405.811 127.814 414.764 127.926C426.425 138.016 422.911 144.046 422.912 159.427L422.902 191.123L258.632 191.123C255.76 190.58 249.275 191.27 246.83 190.823C252.691 191.288 311.039 191.533 313.136 190.61C307.439 190.882 306.304 184.286 304.075 180.534C301.604 176.085 296.939 172.403 294.861 167.801C292.211 161.932 290.371 155.619 289.182 149.305C288.826 147.413 289.682 138.554 287.036 144.267C284.179 130.185 281.526 142.269 278.631 146.901C266.737 165.93 237.898 158.667 235.848 149.45C236.585 149.965 238.448 151.814 239.181 152.501C257.009 169.203 284.56 153.256 282.662 127.926Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M359.556 87.3148C371.03 86.8619 371.782 96.4305 371.731 105.279C371.66 117.411 376.214 139.909 361.646 143.04C348.906 141.383 349.433 133.545 349.658 123.172C349.916 111.283 344.763 89.5864 359.556 87.3148Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M254.691 87.3148C259.292 86.9365 264.436 89.5926 266.095 94.1515C267.048 96.7729 266.394 127.042 266.545 131.761C266.72 137.223 263.755 141.221 258.632 143.04C245.67 144.397 245.457 133.948 245.448 124.316L245.444 110.574C245.441 101.442 242.652 89.6071 254.691 87.3148Z"/><path fill="#10D5E8" transform="scale(0.046875 0.046875)" d="M151.168 87.3148C156.431 87.1464 161.616 90.9232 161.79 96.5169C162.174 108.867 162.433 122.092 161.681 134.422C161.398 139.058 156.676 142.591 152.061 143.04C147.458 142.894 141.721 140.268 141.433 135.167C140.714 122.459 140.967 109.259 141.27 96.5271C141.4 91.045 146.159 87.9952 151.168 87.3148Z"/></svg>
                                ',
                    'title' => get_string('calendar', 'calendar'),
                    'url' => $calendarurl,
                    'isactiveitem' => $this->ismenuactive('/calendar'),
                    'itemid' => 'itemCalendar',
                ),
                "4" => array(
                    'position' => $poscontentbank,
                    'status' => $isitemoncontentbank && $hascontentbankpermission,
                    'icon' => '<svg width="20" height="20" fill="none" viewBox="0 0 24 24">
                                <path
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M19.25 17.25V9.75C19.25 8.64543 18.3546
                                    7.75 17.25 7.75H4.75V17.25C4.75 18.3546
                                    5.64543 19.25 6.75 19.25H17.25C18.3546
                                    19.25 19.25 18.3546 19.25 17.25Z"></path>
                                <path
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M13.5 7.5L12.5685 5.7923C12.2181 5.14977
                                    11.5446 4.75 10.8127 4.75H6.75C5.64543 4.75
                                    4.75 5.64543 4.75 6.75V11"></path>
                                </svg>
                                ',
                    'title' => get_string('contentbank', 'moodle'),
                    'url' => new moodle_url('/contentbank/index.php', array('contextid' => $context->id)),
                    'isactiveitem' => $this->ismenuactive('/contentbank'),
                    'itemid' => 'itemContentBank',
                ),
                "5" => array(
                    'position' => $posmycourses,
                    'status' => $isitemonmycourses && !isguestuser(),
                    'icon' => '
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><path fill="#EF767F" transform="scale(0.046875 0.046875)" d="M156.037 215.036C144.109 208.163 122.899 203.135 145.234 191.183L158.029 184.328C166.148 179.917 174.217 175.279 182.482 171.125C201.267 161.684 194.563 163.333 213.117 171.841C222.178 176.243 253.315 190.074 258.171 196.913L257.397 197.579C259.533 202.983 255.59 205.236 251.26 207.034L249.773 207.034C247.127 208.924 236.912 213.744 235.72 215.036L235.727 238.748C235.729 244.233 237.179 251.662 232.725 255.781C218.151 269.01 190.535 267.755 172.895 261.607C155.018 255.377 156.026 254.04 156.032 237.896L156.037 215.036Z"/><defs><linearGradient id="gradient_0" gradientUnits="userSpaceOnUse" x1="196.1971" y1="214.80952" x2="194.98181" y2="265.27365"><stop offset="0" stop-color="#5B6B7D"/><stop offset="1" stop-color="#6D8494"/></linearGradient></defs><path fill="url(#gradient_0)" transform="scale(0.046875 0.046875)" d="M156.037 215.036C159.849 216.379 163.91 218.656 167.533 220.54L183.812 229.077C190.371 232.532 195.311 236.358 202.764 232.446C208.004 229.695 231.144 216.078 235.72 215.036L235.727 238.748C235.729 244.233 237.179 251.662 232.725 255.781C218.151 269.01 190.535 267.755 172.895 261.607C155.018 255.377 156.026 254.04 156.032 237.896L156.037 215.036Z"/><path fill="#D5465D" transform="scale(0.046875 0.046875)" d="M249.773 207.034C248.905 206.651 210.353 207.054 207.032 207.104C198.88 207.228 191.309 211.342 184.944 203.24C176.92 194.626 199.745 182.084 209.304 196.913L255.854 196.811C256.67 196.811 256.802 197.092 257.397 197.579C259.533 202.983 255.59 205.236 251.26 207.034L249.773 207.034Z"/><path fill="#6084D4" transform="scale(0.046875 0.046875)" d="M319.032 188.399L364.796 188.392C372.304 188.392 379.727 188.313 387.241 188.583C396.229 188.906 395.521 200.833 388.357 201.539C383.128 202.054 376.272 201.778 370.875 201.751L310.39 201.759C304.512 201.764 295.12 203.302 295.762 194.381C296.38 185.79 312.897 188.378 319.032 188.399Z"/><path fill="#6084D4" transform="scale(0.046875 0.046875)" d="M316.3 278.973L378.605 278.968C381.892 278.97 389.057 278.367 391.576 280.576C395.651 283.714 394.401 291.448 389.063 292.093C384.304 292.667 378.026 292.299 373.125 292.282L311.381 292.287C308.444 292.285 300.185 292.848 297.765 290.473C293.251 286.042 295.649 279.687 302.254 279.157C306.528 278.814 311.64 278.951 316.3 278.973Z"/><path fill="#6084D4" transform="scale(0.046875 0.046875)" d="M301.306 323.757C304.624 323.589 309.581 323.751 313.019 323.75L369.224 323.744C375.012 323.745 385.686 323.22 390.711 324.442C394.659 325.402 396.399 335.045 388.475 336.899C385.046 337.058 380.391 336.906 376.856 336.905L303.595 336.911C291.793 335.818 294.041 325.551 301.306 323.757Z"/><path fill="#6084D4" transform="scale(0.046875 0.046875)" d="M302.126 234.006L376.497 234C379.883 233.997 388.903 233.441 391.27 235.292C396.255 239.191 394.214 246.155 387.686 246.794C385.056 247.063 380.213 246.803 377.307 246.8L302.712 246.828C293.646 246.466 292.521 235.129 302.126 234.006Z"/><path fill="#6084D4" transform="scale(0.046875 0.046875)" d="M195.397 331.253L257.343 331.246C260.561 331.248 267.286 330.703 269.832 332.593C274.577 336.116 273.538 343.618 266.981 344.439L219.33 344.454C208.857 344.456 191.323 348.535 188.637 337.736C189.695 333.657 191.019 331.947 195.397 331.253Z"/><path fill="#6084D4" transform="scale(0.046875 0.046875)" d="M195.397 286.995L265.65 287.037C274.658 287.09 274.843 298.206 266.981 300.023C264.168 300.235 259.434 300.033 256.41 300.03L207.507 300.023C203.566 300.025 199.566 300.01 195.521 300.092C187.719 300.251 185.363 288.297 195.397 286.995Z"/><path fill="#FEC852" transform="scale(0.046875 0.046875)" d="M168.756 346.762L168.783 347.016C169.581 355.112 154.048 352.398 147.873 352.275C141.551 352.148 136.19 353.72 136.27 345.286C136.218 339.032 136.334 332.724 136.254 326.475C136.176 320.387 136.488 319.32 142.725 319.487C146.249 319.479 165.684 318.854 167.41 320.216C169.598 321.944 168.78 329.673 168.778 332.092L168.756 346.762Z"/><path fill="#FEB054" transform="scale(0.046875 0.046875)" d="M168.756 346.762L168.783 347.016C169.581 355.112 154.048 352.398 147.873 352.275C141.551 352.148 136.19 353.72 136.27 345.286C136.218 339.032 136.334 332.724 136.254 326.475C136.176 320.387 136.488 319.32 142.725 319.487C141.129 332.294 152.191 345.362 164.885 346.239C165.682 346.294 168.133 346.511 168.756 346.762Z"/><path fill="#FEC852" transform="scale(0.046875 0.046875)" d="M142.725 278.003L158.065 277.982C168.929 277.956 168.948 277.336 168.774 288.694C168.7 293.544 168.49 300.076 168.756 304.872C168.861 308.357 167.518 309.921 163.985 309.836C156.55 309.656 141.127 311.877 136.276 307.238C135.766 299.828 136.603 291.394 136.262 283.885C136.014 278.413 137.683 277.728 142.725 278.003Z"/><path fill="#FEB054" transform="scale(0.046875 0.046875)" d="M136.276 307.238C135.766 299.828 136.603 291.394 136.262 283.885C136.014 278.413 137.683 277.728 142.725 278.003C143.119 278.847 143.423 282.768 143.671 284.137C145.787 295.818 157.158 303.759 168.756 304.872C168.861 308.357 167.518 309.921 163.985 309.836C156.55 309.656 141.127 311.877 136.276 307.238Z"/><path fill="#FEB054" transform="scale(0.046875 0.046875)" d="M258.171 196.913C263.066 201 262.103 207.245 262.09 213.032L262.047 228.13C272.373 228.223 272.992 230.468 268.717 238.747C258.872 257.814 255.793 257.265 245.118 239.563C243.774 237.335 242.618 235.717 241.642 232.995C243.44 227.186 245.881 227.545 251.26 228.13L251.26 207.034C255.59 205.236 259.533 202.983 257.397 197.579L258.171 196.913Z"/><path fill="#4EC9E4" transform="scale(0.046875 0.046875)" d="M400.514 125.262L417.206 125.245C440.524 125.197 449.721 129.957 449.727 154.89L449.736 408.019C449.75 428.676 432.089 427.845 417.838 427.832L82.8688 427.879C82.6725 427.88 82.3666 427.838 82.2282 427.822C88.1612 427.197 94.5914 427.901 100.576 427.822C95.3215 423.843 89.3148 420.275 88.5402 412.827C88.2394 409.935 87.6294 383.862 88.2491 381.156C95.5367 388.715 109.791 385.634 120.785 385.564L405.289 385.578C409.566 385.578 422.96 387.418 423.09 380.915C423.421 364.401 423.275 347.201 423.276 330.733L423.269 187.957C423.268 179.221 423.387 170.438 423.158 161.705C422.894 151.693 408.572 154.91 400.514 154.908L400.514 143.116C400.389 137.336 400.512 131.08 400.514 125.262Z"/><path fill="#7FECF9" transform="scale(0.046875 0.046875)" d="M238.011 399.036L262.29 399.023C266.955 399.026 271.798 398.879 276.445 399.32C283.78 400.014 286.04 412.171 275.063 413.047L249.307 413.062C245.218 413.062 235.924 413.774 232.446 411.802C228.132 409.356 228.285 399.881 238.011 399.036Z"/><path fill="#FEB054" transform="scale(0.046875 0.046875)" d="M112.218 125.262L112.087 103.115C112.009 84.3304 126.014 79.4889 142.014 79.4741L377.861 79.3515C396.027 79.4676 400.514 96.6562 400.528 111.391L400.514 125.262C400.512 131.08 400.389 137.336 400.514 143.116L112.218 143.116C111.908 138.844 112.211 129.888 112.218 125.262Z"/><path fill="#E3EEF5" transform="scale(0.046875 0.046875)" d="M357.305 97.5587C365.043 96.1193 372.49 101.207 373.962 108.939C375.434 116.672 370.379 124.14 362.652 125.645C354.88 127.159 347.357 122.066 345.876 114.287C344.395 106.508 349.519 99.0069 357.305 97.5587Z"/><path fill="#E3EEF5" transform="scale(0.046875 0.046875)" d="M313.89 97.5448C321.69 96.4766 328.873 101.953 329.908 109.758C330.944 117.563 325.438 124.722 317.629 125.725C309.866 126.722 302.757 121.256 301.728 113.497C300.698 105.738 306.135 98.6067 313.89 97.5448Z"/><path fill="#E3EEF5" transform="scale(0.046875 0.046875)" d="M269.318 97.764C276.976 96.3255 284.354 101.359 285.806 109.015C287.259 116.671 282.239 124.058 274.586 125.525C266.912 126.996 259.502 121.96 258.045 114.283C256.589 106.607 261.639 99.2063 269.318 97.764Z"/><path fill="#3CB1E5" transform="scale(0.046875 0.046875)" d="M89.3628 125.262L112.218 125.262C112.211 129.888 111.908 138.844 112.218 143.116C112.245 146.793 112.362 151.303 112.218 154.908C111.906 159.16 112.165 164.029 112.202 168.354L112.213 362.868C112.192 370.733 110.179 383.539 120.785 385.564C109.791 385.634 95.5367 388.715 88.2491 381.156C87.6294 383.862 88.2394 409.935 88.5402 412.827C89.3148 420.275 95.3215 423.843 100.576 427.822C94.5914 427.901 88.1612 427.197 82.2282 427.822C71.033 428.047 62.4105 419.669 62.4011 408.386L62.4942 155.581C62.4972 134.395 66.8812 125.801 89.3628 125.262Z"/><path fill="#E3EEF5" transform="scale(0.046875 0.046875)" d="M88.2491 156.668C93.7503 153.954 105.81 154.886 112.218 154.908C111.906 159.16 112.165 164.029 112.202 168.354L112.213 362.868C112.192 370.733 110.179 383.539 120.785 385.564C109.791 385.634 95.5367 388.715 88.2491 381.156C88.0225 379.66 88.1672 376.201 88.189 374.538L88.2491 156.668Z"/><path fill="#4EC9E4" transform="scale(0.046875 0.046875)" d="M89.3628 125.262L112.218 125.262C112.211 129.888 111.908 138.844 112.218 143.116C112.245 146.793 112.362 151.303 112.218 154.908C105.81 154.886 93.7503 153.954 88.2491 156.668C85.8248 140.176 88.7023 131.989 103.497 125.262C100.691 125.157 91.2663 125.618 89.3628 125.262Z"/></svg>
                    ',
                    'title' => get_string('mycourses', 'moodle'),
                    'url' => new moodle_url('/my/courses.php'),
                    'isactiveitem' => $this->isMenuActive('/my/courses.php'),
                    'itemid' => 'itemMyCourses',
                ),
                "6" => array(
                    'position' => $poscustomitem1,
                    'status' => $iscustomitem1on && $can_see_customitem1,
                    'icon' => $iconcustomitem1,
                    'title' => $labelcustomitem1,
                    'url' => new moodle_url($urlcustomitem1),
                    'isactiveitem' => $this->isMenuActive($urlcustomitem1),
                    'itemid' => 'itemCustomItem1',
                ),
                "7" => array(
                    'position' => $poscustomitem2,
                    'status' => $iscustomitem2on,
                    'icon' => $iconcustomitem2,
                    'title' => $labelcustomitem2,
                    'url' => new moodle_url($urlcustomitem2),
                    'isactiveitem' => $this->isMenuActive('/user/files.php'),
                    'itemid' => 'itemCustomItem2',
                ),
                "8" => array(
                    'position' => $poscustomitem3,
                    'status' => $iscustomitem3on && $can_see_customitem3,
                    'icon' => $iconcustomitem3,
                    'title' => $labelcustomitem3,
                    'url' => new moodle_url($urlcustomitem3),
                    'isactiveitem' => $this->isMenuActive('/theme/alpha/students.php'),
                    'itemid' => 'itemCustomItem3',
                ),
                "9" => array(
                    'position' => $poscustomitem4,
                    'status' => $iscustomitem4on && $can_see_customitem4,
                    'icon' => $iconcustomitem4,
                    'title' => $labelcustomitem4,
                    'url' => new moodle_url($urlcustomitem4),
                    'isactiveitem' => $this->isMenuActive('/theme/alpha/quiz.php'),
                    'itemid' => 'itemCustomItem4',
                ),
                "10" => array(
                    'position' => $poscustomitem5,
                    'status' => $iscustomitem5on && $can_see_customitem4,
                    'icon' => $iconcustomitem5,
                    'title' => $labelcustomitem5,
                    'url' => new moodle_url($urlcustomitem5),
                    'isactiveitem' => $this->isMenuActive('/local/mygrades/index.php'),
                    'itemid' => 'itemCustomItem5',
                ),
            );

            $items = count($headerlinks);

            usort($headerlinks, function ($a, $b) {
                return $a['position'] - $b['position'];
            });

            $html = '';

            for ($i = 0; $i < $items; $i++) {

                if ($headerlinks[$i]['status'] == true) {
                    $html .= '<li class="rui-sidebar-nav-item">
                    <a href="' . $headerlinks[$i]['url'] .
                        '" id="' .
                        $headerlinks[$i]['itemid'] .
                        '" class="rui-sidebar-nav-item-link ' .
                        $headerlinks[$i]['isactiveitem'] .
                        '">
                        <span class="rui-sidebar-nav-icon">' .
                        $headerlinks[$i]['icon'] .
                        '</span>
                        <span class="rui-sidebar-nav-text">' .
                        $headerlinks[$i]['title'] .
                        '</span>
                    </a>
                    </li>';
                }
            }

            return $html;
        }
    }

    public function adminheaderlink() {
        $course = $this->page->course;
        $context = context_course::instance($course->id);
        $hasadminlink = has_capability('moodle/site:configview', $context);

        if (is_siteadmin() || $hasadminlink) {
            $adminlinktitle = get_string('administrationsite', 'moodle');
            $adminlinkurl = new moodle_url('/admin/search.php');

            // Send to template.
            $adminlinkheaderlinktmpl = [
                'admintitle' => $adminlinktitle,
                'adminurl' => $adminlinkurl
            ];

            return $this->render_from_template('theme_alpha/btn-admin', $adminlinkheaderlinktmpl);
        }
    }

    public function adminheaderlinkhs() {
        $course = $this->page->course;
        $context = context_course::instance($course->id);
        $hasadminlink = has_capability('moodle/site:configview', $context);

        if (is_siteadmin() || $hasadminlink) {
            $adminlinktitle = get_string('administrationsite', 'moodle');
            $adminlinkurl = new moodle_url('/admin/search.php');

            // Send to template.
            $adminlinkheaderlinktmpl = [
                'admintitle' => $adminlinktitle,
                'adminurl' => $adminlinkurl
            ];

            return $this->render_from_template('theme_alpha/btn-admin-hs', $adminlinkheaderlinktmpl);
        }
    }

    // My Course Menu - Inspred by Fordson Theme.
    public function alpha_allcourseslink() {
        global $CFG;
        $allcourseicon = '';
        $allcourses = '';
        $allcoursetxt = format_text(
            theme_alpha_get_setting('stringallcourses'),
            FORMAT_HTML,
            array('noclean' => true)
        );

        $systemcontext = context_system::instance();

        if (has_capability('moodle/category:viewcourselist', $systemcontext)) {
            if (!empty($allcoursetxt)) {
                $allcourses = "<hr class=\"rui-sidebar-hr\"/><a class=\"rui-course-menu-list--more\"
                    href=\"$CFG->wwwroot/course/index.php\">" .
                    $allcoursetxt . '</a>';
            }
        }

        return $allcourses;
    }

    public function alpha_mycourses_heading() {
        global $CFG;
        $html = null;
        $url = new moodle_url('/my/courses.php');
        $allcourseicon = '<svg width="18"
            height="18"
            fill="none"
            viewBox="0 0 24 24">
        <path
            stroke="currentColor"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M12 13V15"></path>
        <circle
            cx="12"
            cy="9"
            r="1"
            fill="currentColor"></circle>
        <circle
            cx="12"
            cy="12"
            r="7.25"
            stroke="currentColor"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="1.5"></circle>
        </svg>';

        $detailstxt = format_text(
            theme_alpha_get_setting('stringdetails'),
            FORMAT_HTML,
            array('noclean' => true)
        );

        if (!empty($detailstxt)) {
            $html = '<hr class="rui-sidebar-hr"/><a class="rui-course-menu-list--more" href="' .
                $url .
                '">' .
                $detailstxt .
                '</a>';
        } else {
            $html = '<hr class="rui-sidebar-hr"/><a class="rui-course-menu-list--more" href="' .
                $url .
                '">' .
                get_string('courseoverview', 'moodle') .
                $allcourseicon .
                '</a>';
        }

        return $html;
    }


    public function alpha_mycourses_heading_text() {
        global $CFG, $USER, $COURSE;
        $html = null;
        $count = null;

        $txt = format_text(
            theme_alpha_get_setting('stringmycourses'),
            FORMAT_HTML,
            array('noclean' => true)
        );

        if (has_capability('moodle/course:viewhiddencourses', \context_course::instance($COURSE->id))) {
            $ishidden = true;
        } else {
            $ishidden = false;
        }
        // End.

        $courses = enrol_get_my_courses(null); // More info about sorting etc. -> lib/enrollib.php.
        foreach ($courses as $course) {
            if ($course->visible || $ishidden) {
                $count++;
            }
        }

        if ($count > 0) {
            $html .= '<span>' .
                $txt .
                '</span><span id="myCourseBadge" class="rui-drawer-badge ml-auto">' .
                $count .
                '</span>';
        } else {
            $html .= '<span>' .
                $txt .
                '</span>';
        }

        return $html;
    }

    public function alpha_mycourses() {
        global $DB, $USER, $COURSE;

        $courses = enrol_get_my_courses(['enddate'], 'fullname ASC');
        $nomycoursestxt = format_text(
            theme_alpha_get_setting('stringnocourses'),
            FORMAT_HTML,
            array('noclean' => true)
        );

        $nomycourses = '<div class="alert alert-info alert-block m-0">' .
            $nomycoursestxt .
            '</div>';
        if ($courses) {

            // Determine if we need to query the enrolment and user enrolment tables.
            $enrolquery = false;
            foreach ($courses as $course) {
                if (empty($course->timeaccess)) {
                    $enrolquery = true;
                    break;
                }
            }
            if ($enrolquery) {
                $params = array(
                    'userid' => $USER->id
                );
                $sql = "SELECT ue.id, e.courseid, ue.timestart
                    FROM {enrol} e
                    JOIN {user_enrolments} ue ON (ue.enrolid = e.id AND ue.userid = :userid)";

                $enrolments = $DB->get_records_sql($sql, $params, 0, 0);

                if ($enrolments) {
                    // Sort out any multiple enrolments on the same course.
                    $userenrolments = array();
                    foreach ($enrolments as $enrolment) {
                        if (!empty($userenrolments[$enrolment->courseid])) {
                            if ($userenrolments[$enrolment->courseid] < $enrolment->timestart) {
                                // Replace.
                                $userenrolments[$enrolment->courseid] = $enrolment->timestart;
                            }
                        } else {
                            $userenrolments[$enrolment->courseid] = $enrolment->timestart;
                        }
                    }

                    // We don't need to worry about timeend etc. as our course list will be valid for the user from above.
                    foreach ($courses as $course) {
                        if (empty($course->timeaccess)) {
                            $course->timestart = $userenrolments[$course->id];
                        }
                    }
                }
            }
        } else {
            return $nomycourses;
        }

        $content = '';

        $displayfilterhiddenchbx = theme_alpha_get_setting('displayfilterhiddenchbx');
        
        foreach ($courses as $course) {
            
            if ($displayfilterhiddenchbx == '1' && has_capability('moodle/course:viewhiddencourses', \context_course::instance($course->id))) {
                $ishidden = true;
            } else {
                $ishidden = false;
            }

            if ($course->visible || $ishidden) {
                $url = new moodle_url('/course/view.php?id=' .
                    $course->id);
                $name = '<span class="rui-course-menu-list-text">' .
                    format_string($course->fullname) .
                    '</span>';
                $shortname = format_string($course->shortname);
                $checkactive = $this->ismenuactive('/course/view.php?id=' .
                    $course->id);
                $isactive = '';
                if ($checkactive == true) {
                    $isactive .= format_string("active");
                }

                $timelineclassification = course_classify_for_timeline($course);
                // Returns COURSE_TIMELINE_INPROGRESS, COURSE_TIMELINE_PAST or COURSE_TIMELINE_FUTURE.
                $timelineclassificationcss = 'rui-course-list-' . $timelineclassification;
                $visiblecssclass = $course->visible ? 'rui-course-list-visible' : 'rui-course-list-hidden';

                switch (true) {
                    case $timelineclassification == 'past':
                        $icon = '<div class="rui-sidebar-nav-icon rui-sidebar-nav-icon--completed">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <g data-name="Layer 2">
                                <g data-name="checkmark">
                                    <rect width="24" height="24" opacity="0" />
                                    <path d="M9.86 18a1 1 0 0 1-.73-.32l-4.86-5.17a1 1 0 1 1
                                    1.46-1.37l4.12 4.39 8.41-9.2a1 1 0 1 1 1.48 1.34l-9.14
                                    10a1 1 0 0 1-.73.33z" />
                                </g>
                            </g>
                        </svg>
                        </div>';
                        break;
                    case $timelineclassification == 'future':
                        $startdate = date("Y-m-d H:i:s", $course->startdate);
                        $icon = '<div class="rui-sidebar-nav-icon rui-sidebar-nav-icon--future"
                        data-toggle="tooltip" data-placement="top"
                        aria-label="' . get_string('filterdatefuture', 'reportbuilder') .'"
                        title="' . $startdate .'">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M19.25 9.25v-.5a2 2 0 0 0-2-2H6.75a2 2 0 0 0-2 2v8.5a2 2 0 0 0 2
                                2h2.5m5.75-5.5V15l1.25 1.25M8 4.75v3.5m8-3.5v3.5m-1 11a4.25 4.25
                                0 1 1 0-8.5 4.25 4.25 0 0 1 0 8.5Z"></path>
                        </svg>
                        </div>';
                        break;
                    case $course->visible == 0:
                        $icon = '<div class="rui-sidebar-nav-icon rui-sidebar-nav-icon--completed">
                        <svg width="20" height="20" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M18.6247 10C19.0646 10.8986 19.25 11.6745 19.25 12C19.25
                                13 17.5 18.25 12 18.25C11.2686 18.25 10.6035 18.1572 10
                                17.9938M7 16.2686C5.36209 14.6693 4.75 12.5914 4.75 12C4.75
                                11 6.5 5.75 12 5.75C13.7947 5.75 15.1901 6.30902 16.2558 7.09698"/>
                            <path stroke="currentColor"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M19.25 4.75L4.75 19.25"/>
                            <path stroke="currentColor"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M10.409 13.591C9.53033 12.7123 9.53033 11.2877
                                10.409 10.409C11.2877 9.5303 12.7123 9.5303 13.591 10.409"/>
                        </svg>
                        </div>';
                        break;
                    default;
                        $icon = '<div class="rui-sidebar-nav-icon">
                        <svg
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path d="M19.25 15.25V5.75C19.25 5.19772 18.8023 4.75
                            18.25 4.75H6.75C5.64543 4.75 4.75 5.64543 4.75
                            6.75V16.75"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"></path>
                            <path d="M19.25 15.25H6.75C5.64543 15.25 4.75 16.1454
                            4.75 17.25C4.75 18.3546 5.64543 19.25 6.75
                            19.25H19.25V15.25Z"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"></path></svg></div>';
                        break;
                }

                $content .= '<li class="rui-sidebar-nav-item"><a href="' .
                    $url .
                    '" class="rui-sidebar-nav-item-link rui-sidebar-nav-item-link--sm ' .
                    $isactive .
                    ' ' . $timelineclassificationcss .
                    ' ' . $visiblecssclass .
                    '" title="' .
                    $shortname .
                    '">' .
                    $icon .
                    $name  .
                    '</a></li>';
            }
        }

        return '<ul id="myCoursesList" class="rui-flatnavigation p-0">' . $content . '</ul>';
    }

    public function displayfilterhidden() {
        global $DB, $USER, $COURSE;

        $displayfilterhiddenchbx = theme_alpha_get_setting('displayfilterhiddenchbx');

        if ($displayfilterhiddenchbx == true &&
            has_capability('moodle/course:viewhiddencourses', \context_course::instance($COURSE->id))) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Renders the context header for the page.
     *
     * @param array $headerinfo Heading information.
     * @param int $headinglevel What 'h' level to make the heading.
     * @return string A rendered context header.
     */
    public function context_header($headerinfo = null, $headinglevel = 1): string {
        global $DB, $USER, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        $context = $this->page->context;
        $heading = null;
        $imagedata = null;
        $userbuttons = null;

        // Make sure to use the heading if it has been set.
        if (isset($headerinfo['heading'])) {
            $heading = $headerinfo['heading'];
        } else {
            $heading = $this->page->heading;
        }

        // The user context currently has images and buttons. Other contexts may follow.
        if ((isset($headerinfo['user']) || $context->contextlevel == CONTEXT_USER) &&
            $this->page->pagetype !== 'my-index'
        ) {
            if (isset($headerinfo['user'])) {
                $user = $headerinfo['user'];
            } else {
                // Look up the user information if it is not supplied.
                $user = $DB->get_record('user', array('id' => $context->instanceid));
            }

            // If the user context is set, then use that for capability checks.
            if (isset($headerinfo['usercontext'])) {
                $context = $headerinfo['usercontext'];
            }

            // Only provide user information if the user is the current user, or a user which the current user can view.
            // When checking user_can_view_profile(), either:
            // If the page context is course, check the course context (from the page object) or;
            // If page context is NOT course, then check across all courses.
            $course = ($this->page->context->contextlevel == CONTEXT_COURSE) ? $this->page->course : null;

            if (user_can_view_profile($user, $course)) {
                // Use the user's full name if the heading isn't set.
                if (empty($heading)) {
                    $heading = fullname($user);
                }

                $imagedata = $this->user_picture($user, array('size' => 100));

                // Check to see if we should be displaying a message button.
                if (!empty($CFG->messaging) && has_capability('moodle/site:sendmessage', $context)) {
                    $userbuttons = array(
                        'messages' => array(
                            'buttontype' => 'message',
                            'title' => get_string('message', 'message'),
                            'url' => new moodle_url('/message/index.php', array('id' => $user->id)),
                            'image' => 't/message',
                            'linkattributes' => \core_message\helper::messageuser_link_params($user->id),
                            'page' => $this->page
                        )
                    );

                    if ($USER->id != $user->id) {
                        $iscontact = \core_message\api::is_contact($USER->id, $user->id);
                        $contacttitle = $iscontact ? 'removefromyourcontacts' : 'addtoyourcontacts';
                        $contacturlaction = $iscontact ? 't/removecontact' : 't/addcontact';
                        $contactimage = $iscontact ? 't/removecontact' : 't/addcontact';
                        $userbuttons['togglecontact'] = array(
                            'buttontype' => 'togglecontact',
                            'title' => get_string($contacttitle, 'message'),
                            'url' => new moodle_url(
                                '/message/index.php',
                                array(
                                    'user1' => $USER->id,
                                    'user2' => $user->id,
                                    $contacturlaction => $user->id,
                                    'sesskey' => sesskey()
                                )
                            ),
                            'image' => $contactimage,
                            'linkattributes' => \core_message\helper::togglecontact_link_params($user, $iscontact),
                            'page' => $this->page
                        );
                    }

                    $this->page->requires->string_for_js('changesmadereallygoaway', 'moodle');
                }
            } else {
                $heading = null;
            }
        }

        $prefix = null;
        if ($context->contextlevel == CONTEXT_MODULE) {
            if ($this->page->course->format === 'singleactivity') {
                $heading = format_string($this->page->course->fullname, true, ['context' => $context]);
            } else {
                $heading = $this->page->cm->get_formatted_name();
                $iconurl = $this->page->cm->get_icon_url();
                $iconclass = $iconurl->get_param('filtericon') ? '' : 'nofilter';
                $iconattrs = [
                    'class' => "icon activityicon $iconclass",
                    'aria-hidden' => 'true'
                ];
                $imagedata = html_writer::img($iconurl->out(false), '', $iconattrs);
                $purposeclass = plugin_supports('mod', $this->page->activityname, FEATURE_MOD_PURPOSE);
                $purposeclass .= ' activityiconcontainer';
                $purposeclass .= ' modicon_' . $this->page->activityname;
                $imagedata = html_writer::tag('div', $imagedata, ['class' => $purposeclass]);
                if (!empty($USER->editing)) {
                    $prefix = get_string('modulename', $this->page->activityname);
                }
            }
        }

        $contextheader = new \context_header($heading, $headinglevel, $imagedata, $userbuttons, $prefix);
        return $this->render_context_header($contextheader);
    }

    /**
     * Renders the header bar.
     *
     * @param context_header $contextheader Header bar object.
     * @return string HTML for the header bar.
     */
    protected function render_context_header(context_header $contextheader) {
        $heading = null;
        $imagedata = null;
        $html = null;

        // Generate the heading first and before everything else as we might have to do an early return.
        if (!isset($contextheader->heading)) {
            $heading = $this->heading($this->page->heading, $contextheader->headinglevel, 'h2');
        } else {
            $heading = $this->heading($contextheader->heading, $contextheader->headinglevel, 'h2');
        }

        $showheader = empty($this->page->layout_options['nocontextheader']);
        if (!$showheader) {
            return '';
        }

        if (isset($contextheader->imagedata)) {
            $html .= html_writer::start_div('page-context-header page-content-header--img flex-wrap');
            // Header specific image.
            $html .= html_writer::div($contextheader->imagedata, 'page-header-image');
        }

        // Headings.
        if (isset($contextheader->prefix)) {
            $prefix = html_writer::div($contextheader->prefix, 'text-muted text-uppercase small line-height-3');
            $heading = $prefix . $heading;
        }
        $html .= html_writer::tag('div', $heading, array('class' => 'page-header-headings'));


        // Buttons.
        if (isset($contextheader->additionalbuttons)) {
            $html .= html_writer::start_div('header-button-group mt-2 mt-md-0 ml-md-2');
            foreach ($contextheader->additionalbuttons as $button) {
                if (!isset($button->page)) {
                    // Include js for messaging.
                    if ($button['buttontype'] === 'togglecontact') {
                        \core_message\helper::togglecontact_requirejs();
                    }
                    if ($button['buttontype'] === 'message') {
                        \core_message\helper::messageuser_requirejs();
                    }
                    $image = $this->pix_icon($button['formattedimage'], $button['title'], 'moodle', array(
                        'class' => 'iconsmall',
                        'role' => 'presentation'
                    ));
                    $image .= html_writer::span($button['title'], 'header-button-title ml-2');
                } else {
                    $image = html_writer::empty_tag('img', array(
                        'src' => $button['formattedimage'],
                        'role' => 'presentation'
                    ));
                }
                $html .= html_writer::link($button['url'], html_writer::tag('span', $image), $button['linkattributes']);
            }
            $html .= html_writer::end_div();
        }

        if (isset($contextheader->imagedata)) {
            $html .= html_writer::end_div();
        }
        return $html;
    }

    /**
     * Construct a user menu, returning HTML that can be echoed out by a
     * layout file.
     *
     * @param stdClass $user A user object, usually $USER.
     * @param bool $withlinks true if a dropdown should be built.
     * @return string HTML fragment.
     */
    public function user_menu($user = null, $withlinks = null) {
        global $USER, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');

        if (is_null($user)) {
            $user = $USER;
        }

        // Note: this behaviour is intended to match that of core_renderer::login_info,
        // but should not be considered to be good practice; layout options are
        // intended to be theme-specific. Please don't copy this snippet anywhere else.
        if (is_null($withlinks)) {
            $withlinks = empty($this->page->layout_options['nologinlinks']);
        }

        // Add a class for when $withlinks is false.
        $usermenuclasses = 'usermenu';
        if (!$withlinks) {
            $usermenuclasses .= ' withoutlinks';
        }

        $returnstr = "";

        // If during initial install, return the empty return string.
        if (during_initial_install()) {
            return $returnstr;
        }

        $loginpage = $this->is_login_page();
        $loginurl = get_login_url();
        // If not logged in, show the typical not-logged-in string.
        if (!isloggedin()) {
            if (!$loginpage) {
                $returnstr .= "<a class=\"rui-topbar-btn rui-login-btn text-decoration-none\" href=\"$loginurl\"><span class=\"rui-login-btn-txt\">" .
                    get_string('login') .
                    '</span>
                <svg class="ml-2" width="20" height="20" fill="none" viewBox="0 0 24 24">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9.75 8.75L13.25 12L9.75 15.25"></path>
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9.75 4.75H17.25C18.3546 4.75 19.25 5.64543 19.25 6.75V17.25C19.25 18.3546 18.3546 19.25 17.25 19.25H9.75">
                </path>
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 12H4.75"></path>
                </svg></a>';
            }
            return html_writer::div(
                html_writer::span(
                    $returnstr,
                    'login'
                ),
                $usermenuclasses
            );
        }

        // If logged in as a guest user, show a string to that effect.
        if (isguestuser()) {
            $icon = '<svg class="mr-2"
                width="24"
                height="24"
                viewBox="0 0 24 24"
                fill="none"
                xmlns="http://www.w3.org/2000/svg">
            <path d="M10 12C10 12.5523 9.55228 13 9 13C8.44772 13 8 12.5523 8
            12C8 11.4477 8.44772 11 9 11C9.55228 11 10 11.4477 10 12Z"
                fill="currentColor"
                />
            <path d="M15 13C15.5523 13 16 12.5523 16 12C16 11.4477 15.5523 11
            15 11C14.4477 11 14 11.4477 14 12C14 12.5523 14.4477 13 15 13Z"
                fill="currentColor"
                />
            <path fill-rule="evenodd"
                clip-rule="evenodd"
                d="M12.0244 2.00003L12 2C6.47715 2 2 6.47715 2 12C2 17.5228
                6.47715 22 12 22C17.5228 22 22 17.5228 22 12C22 6.74235
            17.9425 2.43237 12.788 2.03059L12.7886 2.0282C12.5329 2.00891
            12.278 1.99961 12.0244 2.00003ZM12 20C16.4183 20 20 16.4183 20
            12C20 11.3014 19.9105 10.6237 19.7422
            9.97775C16.1597 10.2313 12.7359 8.52461 10.7605 5.60246C9.31322
            7.07886 7.2982 7.99666 5.06879 8.00253C4.38902 9.17866 4 10.5439 4
            12C4 16.4183 7.58172 20
            12 20ZM11.9785 4.00003L12.0236 4.00003L12 4L11.9785 4.00003Z"
                fill="currentColor"
                /></svg>';
            $returnstr = '<div class="rui-badge-guest">' . $icon . get_string('loggedinasguest') . '</div>';
            if (!$loginpage && $withlinks) {
                $returnstr .= "<a class=\"text-decoration-none rui-topbar-btn rui-login-btn\"
                    href=\"$loginurl\"><span class=\"rui-login-btn-txt\">" .
                    get_string('login') .
                    '</span>
                <svg class="ml-2"
                    width="20"
                    height="20"
                    fill="none"
                    viewBox="0 0 24 24">
                <path stroke="currentColor"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M9.75 8.75L13.25 12L9.75 15.25"></path>
                <path stroke="currentColor"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M9.75 4.75H17.25C18.3546 4.75 19.25 5.64543 19.25
                    6.75V17.25C19.25 18.3546 18.3546 19.25 17.25 19.25H9.75"></path>
                    <path stroke="currentColor"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M13 12H4.75"></path></svg></a>';
            }

            return html_writer::div(
                html_writer::span(
                    $returnstr,
                    'login'
                ),
                $usermenuclasses
            );
        }

        // Get some navigation opts.
        $opts = user_get_user_navigation_info($user, $this->page, array('avatarsize' => 56));

        $avatarclasses = "avatars";
        $avatarcontents = html_writer::span($opts->metadata['useravatar'], 'avatar current');
        $usertextcontents = '<span class="rui-fullname">' . $opts->metadata['userfullname'] . '</span>';
        $usertextmail = $user->email;
        $usernick = '<svg class="mr-1"
            width="16"
            height="16"
            fill="none"
            viewBox="0 0 24 24">
        <path stroke="currentColor"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M12 13V15"></path>
        <circle cx="12"
            cy="9"
            r="1"
            fill="currentColor"></circle>
        <circle cx="12"
            cy="12"
            r="7.25"
            stroke="currentColor"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="1.5"></circle>
        </svg>' . $user->username;

        // Other user.
        $usermeta = '';
        if (!empty($opts->metadata['asotheruser'])) {
            $avatarcontents .= html_writer::span(
                $opts->metadata['realuseravatar'],
                'avatar realuser'
            );
            $usermeta .= $opts->metadata['realuserfullname'];
            $usermeta .= html_writer::tag(
                'span',
                get_string(
                    'loggedinas',
                    'moodle',
                    html_writer::span(
                        $opts->metadata['userfullname'],
                        'value'
                    )
                ),
                array('class' => 'meta viewingas')
            );
        }

        // Role.
        if (!empty($opts->metadata['asotherrole'])) {
            $role = core_text::strtolower(preg_replace('#[ ]+#', '-', trim($opts->metadata['rolename'])));
            $usermeta .= html_writer::span(
                $opts->metadata['rolename'],
                'meta role role-' . $role
            );
        }

        // User login failures.
        if (!empty($opts->metadata['userloginfail'])) {
            $usermeta .= html_writer::div(
                '<svg class="mr-1"
                    width="16"
                    height="16"
                    fill="none"
                    viewBox="0 0 24 24">
                    <path stroke="currentColor"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M4.9522 16.3536L10.2152 5.85658C10.9531 4.38481
                        13.0539 4.3852 13.7913 5.85723L19.0495 16.3543C19.7156
                        17.6841 18.7487 19.25 17.2613 19.25H6.74007C5.25234
                        19.25 4.2854 17.6835 4.9522 16.3536Z"></path>
                        <path
                            stroke="currentColor"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 10V12"></path>
                            <circle cx="12" cy="16" r="1" fill="currentColor">
                            </circle></svg>' .  $opts->metadata['userloginfail'],
                'meta loginfailures'
            );
        }

        // MNet.
        if (!empty($opts->metadata['asmnetuser'])) {
            $mnet = strtolower(preg_replace('#[ ]+#', '-', trim($opts->metadata['mnetidprovidername'])));
            $usermeta .= html_writer::span(
                $opts->metadata['mnetidprovidername'],
                'meta mnet mnet-' . $mnet
            );
        }

        $returnstr .= html_writer::span(
            html_writer::span($avatarcontents, $avatarclasses),
            'userbutton'
        );

        // Create a divider (well, a filler).
        $divider = new action_menu_filler();
        $divider->primary = false;

        $am = new action_menu();
        $am->set_menu_trigger(
            $returnstr
        );
        $am->set_action_label(get_string('usermenu'));
        $am->set_nowrap_on_items();

        $theme = theme_config::load('alpha');
        $turnoffdashboardlink = $theme->settings->turnoffdashboardlink;

        if ($CFG->enabledashboard && $turnoffdashboardlink == 0) {
            $dashboardlink = '<div class="dropdown-item-wrapper"><a class="dropdown-item" href="' .
                new moodle_url('/my/') .
                '" data-identifier="dashboard,moodle" title="dashboard,moodle">' .
                get_string('myhome', 'moodle') .
                '</a></div>';
        } else {
            $dashboardlink = null;
        }

        $am->add(
            '<div class="dropdown-user-wrapper"><div class="dropdown-user">' . $usertextcontents  . '</div>'
                . '<div class="dropdown-user-mail text-truncate" title="' . $usertextmail . '">' . $usertextmail . '</div>'
                . '<span class="dropdown-user-nick w-100">' . $usernick . '</span>'
                . '<div class="dropdown-user-meta"><span class="badge-xs badge-sq badge-warning flex-wrap p-2 px-3">' .
                $usermeta . '</span></div>'
                . '</div><div class="dropdown-divider dropdown-divider-user"></div>' . $dashboardlink
        );

        if ($withlinks) {
            $navitemcount = count($opts->navitems);
            $idx = 0;
            foreach ($opts->navitems as $key => $value) {

                switch ($value->itemtype) {
                    case 'divider':
                        // If the nav item is a divider, add one and skip link processing.
                        $am->add($divider);
                        break;

                    case 'invalid':
                        // Silently skip invalid entries (should we post a notification?).
                        break;

                    case 'link':
                        $al = '<a class="dropdown-item" href="' .
                            $value->url .
                            '" data-identifier="' .
                            $value->titleidentifier .
                            '" title="' .
                            $value->titleidentifier .
                            '">' .
                            $value->title . '</a>';
                        $am->add($al);
                        break;
                }

                $idx++;

                // Add dividers after the first item and before the last item.
                if ($idx == 1 || $idx == $navitemcount - 1) {
                    $am->add($divider);
                }
            }
        }

        return html_writer::div(
            $this->render($am),
            $usermenuclasses
        );
    }


    /**
     * Returns standard main content placeholder.
     * Designed to be called in theme layout.php files.
     *
     * @return string HTML fragment.
     */
    public function main_content() {
        // This is here because it is the only place we can inject the "main" role over the entire main content area
        // without requiring all theme's to manually do it, and without creating yet another thing people need to
        // remember in the theme.
        // This is an unfortunate hack. DO NO EVER add anything more here.
        // DO NOT add classes.
        // DO NOT add an id.
        return '<div class="main-content" role="main">' . $this->unique_main_content_token . '</div>';
    }

    public function heading($text, $level = 2, $classes = null, $id = null) {
        $level = (integer) $level;
        if ($level < 1 or $level > 6) {
            throw new coding_exception('Heading level must be an integer between 1 and 6.');
        }
        return html_writer::tag('h' . $level, $text, array('id' => $id, 'class' => 'rui-main-content-title--h' . $level . ' rui-title-container page-header-headings ' . renderer_base::prepare_classes($classes)));
    }

    /**
     * Renders the login form.
     *
     * @param \core_auth\output\login $form The renderable.
     * @return string
     */
    public function render_login(\core_auth\output\login $form) {
        global $CFG, $SITE;

        $context = $form->export_for_template($this);

        // Override because rendering is not supported in template yet.
        if ($CFG->rememberusername == 0) {
            $context->cookieshelpiconformatted = $this->help_icon('cookiesenabledonlysession');
        } else {
            $context->cookieshelpiconformatted = $this->help_icon('cookiesenabled');
        }
        $context->errorformatted = $this->error_text($context->error);
        $url = $this->get_logo_url();
        if ($url) {
            $url = $url->out(false);
        }
        $context->logourl = $url;
        $context->sitename = format_string(
            $SITE->fullname,
            true,
            ['context' => context_course::instance(SITEID), "escape" => false]
        );

        if ($this->page->theme->settings->setloginlayout == 1) {
            $context->loginlayout1 = 1;
        } else if ($this->page->theme->settings->setloginlayout == 2) {
            $context->loginlayout2 = 1;
            if (isset($this->page->theme->settings->loginbg)) {
                $context->loginlayoutimg = 1;
            }
        } else if ($this->page->theme->settings->setloginlayout == 3) {
            $context->loginlayout3 = 1;
            if (isset($this->page->theme->settings->loginbg)) {
                $context->loginlayoutimg = 1;
            }
        } else if ($this->page->theme->settings->setloginlayout == 4) {
            $context->loginlayout4 = 1;
        } else if ($this->page->theme->settings->setloginlayout == 5) {
            $context->loginlayout5 = 1;
        }

        if (isset($this->page->theme->settings->loginlogooutside)) {
            $context->loginlogooutside = $this->page->theme->settings->loginlogooutside;
        }

        if (isset($this->page->theme->settings->customsignupoutside)) {
            $context->customsignupoutside = $this->page->theme->settings->customsignupoutside;
        }

        if (isset($this->page->theme->settings->loginidprovtop)) {
            $context->loginidprovtop = $this->page->theme->settings->loginidprovtop;
        }

        if (isset($this->page->theme->settings->stringca)) {
            $context->stringca = format_text(($this->page->theme->settings->stringca),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->stringca)) {
            $context->stringca = format_text(($this->page->theme->settings->stringca),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginhtmlcontent1)) {
            $context->loginhtmlcontent1 = format_text(($this->page->theme->settings->loginhtmlcontent1),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginhtmlcontent2)) {
            $context->loginhtmlcontent2 = format_text(($this->page->theme->settings->loginhtmlcontent2),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginhtmlcontent3)) {
            $context->loginhtmlcontent3 = format_text(($this->page->theme->settings->loginhtmlcontent3),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginhtmlcontent2)) {
            $context->loginhtmlcontent2 = format_text(($this->page->theme->settings->loginhtmlcontent2),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->logincustomfooterhtml)) {
            $context->logincustomfooterhtml = format_text(($this->page->theme->settings->logincustomfooterhtml),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginhtmlblockbottom)) {
            $context->loginhtmlblockbottom = format_text(($this->page->theme->settings->loginhtmlblockbottom),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginfootercontent)) {
            $context->loginfootercontent = format_text(($this->page->theme->settings->loginfootercontent),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->footercopy)) {
            $context->footercopy = format_text(($this->page->theme->settings->footercopy),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginintrotext)) {
            $context->loginintrotext = format_text(($this->page->theme->settings->loginintrotext),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->loginintrotext)) {
            $context->loginintrotext = format_text(($this->page->theme->settings->loginintrotext),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (isset($this->page->theme->settings->customloginlogo)) {
            $context->customloginlogo = $this->page->theme->setting_file_url('customloginlogo', 'customloginlogo');
        }

        if (isset($this->page->theme->settings->customlogindmlogo)) {
            $context->customlogindmlogo = $this->page->theme->setting_file_url('customlogindmlogo', 'customlogindmlogo');
        }

        if (isset($this->page->theme->settings->loginbg)) {
            $context->loginbg = $this->page->theme->setting_file_url('loginbg', 'loginbg');
        }

        if (isset($this->page->theme->settings->hideforgotpassword)) {
            $context->hideforgotpassword = $this->page->theme->settings->hideforgotpassword == 1;
        }

        if (isset($this->page->theme->settings->logininfobox)) {
            $context->logininfobox = format_text(($this->page->theme->settings->logininfobox),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        return $this->render_from_template('core/loginform', $context);
    }

    /**
     * Render the login signup form into a nice template for the theme.
     *
     * @param mform $form
     * @return string
     */
    public function render_login_signup_form($form) {
        global $CFG, $SITE;

        $context = $form->export_for_template($this);
        $url = $this->get_logo_url();
        if ($url) {
            $url = $url->out(false);
        }
        $context['logourl'] = $url;
        $context['sitename'] = format_string(
            $SITE->fullname,
            true,
            ['context' => context_course::instance(SITEID), "escape" => false]
        );

        if ($this->page->theme->settings->setloginlayout == 1) {
            $context['loginlayout1'] = 1;
        } else if ($this->page->theme->settings->setloginlayout == 2) {
            $context['loginlayout2'] = 1;
            if (isset($this->page->theme->settings->loginbg)) {
                $context['loginlayoutimg'] = 1;
            }
        } else if ($this->page->theme->settings->setloginlayout == 3) {
            $context['loginlayout3'] = 1;
            if (isset($this->page->theme->settings->loginbg)) {
                $context['loginlayoutimg'] = 1;
            }
        } else if ($this->page->theme->settings->setloginlayout == 4) {
            $context['loginlayout4'] = 1;
        } else if ($this->page->theme->settings->setloginlayout == 5) {
            $context['loginlayout5'] = 1;
        }

        if (isset($this->page->theme->settings->loginlogooutside)) {
            $context['loginlogooutside'] = $this->page->theme->settings->loginlogooutside;
        }

        if (isset($this->page->theme->settings->stringbacktologin)) {
            $context['stringbacktologin'] = format_text(($this->page->theme->settings->stringbacktologin),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }
        if (isset($this->page->theme->settings->signupintrotext)) {
            $context['signupintrotext'] = format_text(($this->page->theme->settings->signupintrotext),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }
        if (isset($this->page->theme->settings->signuptext)) {
            $context['signuptext'] = format_text(($this->page->theme->settings->signuptext),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        if (!empty($this->page->theme->settings->customloginlogo)) {
            $url = $this->page->theme->setting_file_url('customloginlogo', 'customloginlogo');
            $context['customloginlogo'] = $url;
        }

        if (!empty($this->page->theme->settings->customlogindmlogo)) {
            $url = $this->page->theme->setting_file_url('customlogindmlogo', 'customlogindmlogo');
            $context['customlogindmlogo'] = $url;
        }

        if (!empty($this->page->theme->settings->loginbg)) {
            $url = $this->page->theme->setting_file_url('loginbg', 'loginbg');
            $context['loginbg'] = $url;
        }

        if (isset($this->page->theme->settings->loginfootercontent)) {
            $context['loginfootercontent'] = format_text(($this->page->theme->settings->loginfootercontent),
                FORMAT_HTML,
                array('noclean' => true)
            );
        }

        return $this->render_from_template('core/signup_form_layout', $context);
    }

    public function header() {
        global $USER, $COURSE;
        $context = context_course::instance($COURSE->id);
        $roles = get_user_roles($context, $USER->id, true);

        if (is_array($roles) && !empty($roles)) {
            foreach ($roles as $role) {
                $this->page->add_body_class('role-' . $role->shortname);
            }
        } else {
            $this->page->add_body_class('role-none');
        }
        return parent::header();
    }

    /**
     * See if this is the first view of the current cm in the session if it has fake blocks.
     *
     * (We track up to 100 cms so as not to overflow the session.)
     * This is done for drawer regions containing fake blocks so we can show blocks automatically.
     *
     * @return boolean true if the page has fakeblocks and this is the first visit.
     */
    public function firstview_fakeblocks(): bool {
        global $SESSION;

        $firstview = false;
        if ($this->page->cm) {
            if (!$this->page->blocks->region_has_fakeblocks('side-pre')) {
                return false;
            }
            if (!property_exists($SESSION, 'firstview_fakeblocks')) {
                $SESSION->firstview_fakeblocks = [];
            }
            if (array_key_exists($this->page->cm->id, $SESSION->firstview_fakeblocks)) {
                $firstview = false;
            } else {
                $SESSION->firstview_fakeblocks[$this->page->cm->id] = true;
                $firstview = true;
                if (count($SESSION->firstview_fakeblocks) > 100) {
                    array_shift($SESSION->firstview_fakeblocks);
                }
            }
        }
        return $firstview;
    }

    /**
     * Get the course pattern datauri to show on a course card.
     *
     * The datauri is an encoded svg that can be passed as a url.
     * @param int $id Id to use when generating the pattern
     * @return string datauri
     */
    public function get_generated_image_for_id($id) {
        global $CFG;

        $theme = \theme_config::load('alpha');
        // Add custom course cover.
        $customcover = $theme->setting_file_url('defaultcourseimg', 'defaultcourseimg');

        if (!empty(($customcover))) {
            $urlreplace = preg_replace('|^https?://|i', '//', $CFG->wwwroot);
            $customcover = str_replace($urlreplace, '', $customcover);
            $txt = new moodle_url($customcover);
            return strval($txt);
        } else {
            $color = $this->get_generated_color_for_id($id);
            $pattern = new \core_geopattern();
            $pattern->setColor($color);
            $pattern->patternbyid($id);
            return $pattern->datauri();
        }
    }

    public function moremenu_group_item () {
        global $CFG, $COURSE;

        $theme = \theme_config::load('alpha');
        $courseid = $COURSE->id;
        $sitehomeurl = new moodle_url('/');

        if ($this->page->theme->settings->secnavgroupitem == 1) {
            if (has_capability('moodle/course:managegroups', \context_course::instance($COURSE->id))) {
                $html = $sitehomeurl . "group/index.php?id=" . $courseid;
                return $html;
            }
        }

    }

    public function moremenu_custom_items () {
        global $CFG, $COURSE, $USER;

        $theme = \theme_config::load('alpha');
        $html = '';
        $secnavcount = theme_alpha_get_setting('secnavitemscount');
        $courseid = required_param('id', PARAM_INT);
        // Get user role ID.
        $context = context_course::instance($COURSE->id);
        $roles = get_user_roles($context, $USER->id, true);
        $role = key($roles);
        if ($role != null) {
            $roleid = $roles[$role]->id;
        } else {
            $roleid = 99;
        }
        // End.
         // ✅ Add Attendance Register if user has capability
         if (!empty($COURSE->id)) {
            $context = context_course::instance($COURSE->id);
    
            if (has_capability('mod/attendanceregister:view', $context)) {
                $register = $DB->get_record('attendanceregister', ['course' => $COURSE->id], '*', IGNORE_MULTIPLE);
                if ($register) {
                    $cm = get_coursemodule_from_instance('attendanceregister', $register->id, $COURSE->id, false);
                    if ($cm) {
                        $item = new stdClass();
                        $item->title = 'Attendance Register';
                        $item->url = (new moodle_url('/mod/attendanceregister/view.php', ['id' => $cm->id]))->out(false);
                        $item->isadmin = false;
                        $item->nonrestriction = true;
                        $html .= $this->render_from_template('theme_alpha/custom_sec_nav_item', $item);
                    }
                }
            }
        }

        if ($this->page->theme->settings->secnavitems == 1) {

            $secnav = new stdClass();
            for ($i = 1; $i <= $secnavcount; $i++) {
                $secnav->title = theme_alpha_get_setting("secnavcustomnavlabel" . $i);

                $url = theme_alpha_get_setting("secnavcustomnavurl" . $i);
                $courseid = $COURSE->id;
                $newurl = str_replace("{{courseID}}", $courseid, $url);
                $secnav->url = $newurl;
                
                // User role restriction.
                $selectrole = theme_alpha_get_setting("secnavuserrole" . $i);

                if($selectrole == 1) {
                if($roleid == 1 || $roleid == 2 || $roleid == 3 || $roleid == 4 ) {
                    $secnav->isadmin = true;
                        $secnav->nonrestriction = false;
                    }
                } else {
                    $secnav->isadmin = false;
                    $secnav->nonrestriction = true;
                }
                // End.

                $html .= $this->render_from_template('theme_alpha/custom_sec_nav_item', $secnav);
            }
        }
        // ✅ Add "List course files" custom menu item
        if (isloggedin() && !isguestuser() && !empty($COURSE->id)) {
            $context = context_course::instance($COURSE->id);
            if (has_capability('local/listcoursefiles:view', $context)) {
                $item = new \stdClass();
                $item->title = 'List course files';
                // Try using both parameters for safety
                $item->url = (new moodle_url('/local/listcoursefiles/index.php', [
                    'id' => $COURSE->id,
                    'courseid' => $COURSE->id
                ]))->out(false);
                $item->isadmin = false;
                $item->nonrestriction = true;
                $html .= $this->render_from_template('theme_alpha/custom_sec_nav_item', $item);
            }
        }
        return $html;
    }
    public function has_add_course_permission() {
        global $USER, $DB;
        
        // Check if user is logged in
        if (!isloggedin()) {
            return false;
        }
        
        // Get system context
        $systemcontext = context_system::instance();
        
        // Check for manager role
        $is_manager = has_capability('moodle/site:config', $systemcontext);
        
        // Check for course creator role
        $is_course_creator = has_capability('moodle/course:create', $systemcontext);
        
        // Check for editing teacher role in any course
        $is_editing_teacher = $DB->record_exists_sql(
            "SELECT 1 FROM {role_assignments} ra
             JOIN {context} ctx ON ra.contextid = ctx.id
             JOIN {role} r ON ra.roleid = r.id
             WHERE ra.userid = :userid 
             AND ctx.contextlevel = :contextlevel
             AND r.shortname = 'editingteacher'",
            array('userid' => $USER->id, 'contextlevel' => CONTEXT_COURSE)
        );
        
        return ($is_manager || $is_course_creator || $is_editing_teacher);
    }
    public function export_for_template(renderer_base $output) {
        $data = parent::export_for_template($output);
        
        // Add the permission check to the template data
        $data['hasaddcoursepermission'] = $this->has_add_course_permission();
        
        return $data;
    }
    public function render_custom_reports_menu() {
        global $USER, $DB;

        // Get system context
        $context = context_system::instance();
        // Get all roles for the user in the system context
        $user_roles = get_user_roles($context, $USER->id);
        $is_teacher_or_manager = false;
        foreach ($user_roles as $role) {
            if (in_array($role->shortname, ['manager', 'editingteacher', 'teacher'])) {
                $is_teacher_or_manager = true;
                break;
            }
        }

        // Add internal CSS for hover effect
        $html = '<style>
            .custom-report-menu-item {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-left: 14px;
                margin-top: 5px;
                padding: 10px 28px 10px 18px;
                border-radius: 10px;
                text-decoration: none;
                color: #001b48;
                font-weight: 500;
                background: #fff;
                box-shadow: 0 1px 4px rgba(0,0,0,0.03);
                transition: background 0.2s, color 0.2s, box-shadow 0.2s;
            }
            .custom-report-menu-item:hover {
                background: #ebebfc;
                color: #001b48;
                text-decoration: none;
                box-shadow: 0 2px 8px rgba(52,71,103,0.08);
            }
            .custom-report-menu-item span {
                color: inherit;
               font-size: .875rem;
               font-weight: 500;
            }
            .custom-report-menu-item.active,
            .custom-report-menu-item.custom-report-menu-item-active {
                background: #001a47 !important;
                color: #fff !important;
                box-shadow: 0 2px 8px rgba(52,71,103,0.12);
            }
            .custom-report-menu-item.active span,
            .custom-report-menu-item.custom-report-menu-item-active span {
                color: #fff !important;
                font-weight: 600;
            }
            .custom-report-menu-item svg {
                flex-shrink: 0;
                color: #344767;
                transition: color 0.2s;
            }
            .custom-report-menu-item.active svg,
            .custom-report-menu-item.custom-report-menu-item-active svg {
                color: #fff;
            }
        </style>';
        // Always show Messages menu
        $pageurl = $this->page->url->out(false);
        $reviewsactive = strpos($pageurl, '/theme/alpha/reviews.php') !== false ? ' active' : '';
        $assignmentsactive = strpos($pageurl, '/theme/alpha/assignments.php') !== false ? ' active' : '';
        $onlinemeetingsactive = strpos($pageurl, '/theme/alpha/meetings.php') !== false ? ' active' : '';
        $quizattemptsactive = strpos($pageurl, '/theme/alpha/quiz_attempts.php') !== false ? ' active' : '';
       
        // Always show Reviews menu
        $html .= '
            <a class="custom-report-menu-item' . $reviewsactive . ' nav-link report-head" style="margin-left:10px;margin-top: -15px;display:flex;align-items:center;gap:8px;text-decoration:none;" href="' . (new \moodle_url('/theme/alpha/reviews.php')) . '">
               <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><path fill="#14B3DD" transform="scale(0.046875 0.046875)" d="M103.303 85.885L398.641 85.8699C402.339 85.8628 406.119 85.6338 409.796 86.0647C423.94 87.7228 435.333 100.446 436.208 114.494C436.501 119.185 436.304 123.997 436.3 128.701L436.304 302.437C436.3 312.619 435.714 321.562 428.461 329.651C415.304 344.324 401.015 339.772 383.91 340.722C383.557 346.819 383.9 353.151 383.902 359.272L383.91 396.532C383.934 401.877 384.982 414.525 382.111 418.802C375.8 428.203 366.774 418.883 361.288 414.711L287.649 358.468C279.924 352.643 272.645 346.014 264.544 340.722L121.386 340.73C114.603 340.736 107.364 341.196 100.665 340.054C76.5546 335.942 75.4924 314.828 75.5013 296.122L75.4692 118.402C75.437 101.068 84.4684 87.0674 103.303 85.885ZM416.23 222.272C415.882 211.594 416.223 200.792 416.223 190.098L416.247 126.31C416.275 104.529 415.256 105.219 391.734 105.215L170.729 105.216C149.877 105.217 128.948 104.84 108.104 105.24C93.3243 105.524 94.7004 115.153 94.7112 126.254L94.7279 198.103C94.7248 206.146 94.5238 214.234 94.7251 222.272L405.656 222.289C409.177 222.31 412.722 222.637 416.23 222.272Z"/><path fill="#FDC340" transform="scale(0.046875 0.046875)" d="M351.572 121.088C364.164 118.887 363.817 136.418 369.079 142.139C372.52 145.88 388.485 141.004 394.363 147.859C402.916 157.836 384.227 167.783 378.089 172.752C380.102 178.913 384.718 193.361 381.384 198.596C374.541 209.343 361.668 196.186 354.926 191.8C354.332 191.344 353.778 190.827 353.216 190.332C348.397 194.456 337.159 204.089 330.355 202.575C317.754 199.77 327.139 180.429 328.914 172.752C324.058 166.526 305.947 159.404 312.262 149.216C316.603 142.213 329.082 144.728 336.079 142.995C342.669 141.362 340.154 123.456 351.572 121.088Z"/><path fill="#FDC340" transform="scale(0.046875 0.046875)" d="M158.693 121.088C167.769 121.509 171.085 135.684 174.246 143.082C180.216 143.799 192.44 143.408 197.052 146.968C208.984 156.178 188.107 166.854 183.346 172.752C184.894 177.783 188.067 187.927 188.278 192.774C188.535 198.681 183.009 204.309 176.907 202.317C172.32 200.82 165.452 194.349 160.066 191.8L158.693 190.332C153.307 193.577 141.934 203.813 136.764 202.241C124.15 198.406 130.588 181.811 133.703 172.752C129.637 167.861 119.304 161.282 118.27 155.327C116.036 142.462 135.48 144.251 143.031 143.082C147.654 134.76 148.168 121.899 158.693 121.088Z"/><path fill="#FDC340" transform="scale(0.046875 0.046875)" d="M254.729 121.088C265.186 120.551 267.087 135.047 270.59 143.082C278.048 143.292 299.177 142.245 297.984 154.393C297.429 160.045 285.037 168.434 280.037 172.752C282.142 178.047 287.613 192.825 284.519 198.076C278.047 209.056 264.625 196.624 258.12 192.39C252.883 188.972 242.942 204.435 234.336 202.411C221.192 199.318 229.925 180.697 231.936 172.752C227.642 168.631 219.983 163.487 216.777 159.007C213.11 153.884 215.316 147.487 221.066 145.461C225.688 143.832 235.089 143.716 240.349 143.082C244.926 136.385 244.99 122.214 254.729 121.088Z"/><path fill="#8BEBE8" transform="scale(0.046875 0.046875)" d="M94.7251 222.272L405.656 222.289C409.177 222.31 412.722 222.637 416.23 222.272C416.057 224.645 416.208 227.068 416.217 229.447L416.225 283.981C416.226 294.425 419.803 316.658 407.022 319.938C400.134 321.706 382.741 320.948 374.999 320.612C359.388 319.935 363.261 337.193 363.26 347.758L363.271 390.24L284.346 329.769C271.883 320.397 275.73 320.762 260.481 320.872L121.655 320.896C99.4497 320.903 94.7319 321.545 94.7225 297.447L94.7251 222.272Z"/><path fill="#14B3DD" transform="scale(0.046875 0.046875)" d="M127.875 235.979C132.602 235.238 144.702 235.983 150.019 235.983L361.254 235.971C367.612 235.971 384.437 234.476 389.584 238.147C397.916 244.089 393.039 255.483 383.91 256.548L139.859 256.555C134.722 256.554 126.574 257.67 122.288 254.244C114.658 248.147 118.726 236.963 127.875 235.979Z"/><path fill="#14B3DD" transform="scale(0.046875 0.046875)" d="M130.143 277.035L233.884 277.025C239.204 277.024 247.872 275.616 252.461 278.962C260.759 285.014 256.476 297.132 245.539 297.922L139.732 297.925C134.572 297.929 126.879 299.414 122.528 295.936C114.413 289.45 118.052 277.845 130.143 277.035Z"/><path fill="#14B3DD" transform="scale(0.046875 0.046875)" d="M351.572 276.455C357.521 276.13 382.06 275.907 385.985 277.022C396.934 280.133 396.362 292.616 384.968 297.922C377.743 298.403 358.396 298.6 351.61 297.732C338.83 296.095 337.654 279.245 351.572 276.455Z"/><path fill="#14B3DD" transform="scale(0.046875 0.046875)" d="M308.392 276.259C314.317 275.118 320.066 278.922 321.333 284.821C322.6 290.72 318.919 296.55 313.048 297.941C309.138 298.869 305.033 297.608 302.316 294.646C299.6 291.685 298.698 287.486 299.959 283.67C301.22 279.855 304.446 277.02 308.392 276.259Z"/></svg>
                <span>Reviews</span>
            </a>';
        // Always show Assignments menu
        $html .= '
            <a class="custom-report-menu-item' . $assignmentsactive . ' nav-link report-head" style="margin-left:10px;margin-top: 0px;display:flex;align-items:center;gap:8px;text-decoration:none;" href="' . (new \moodle_url('/theme/alpha/assignments.php')) . '">
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><path fill="#8ADEF6" transform="scale(0.046875 0.046875)" d="M361.254 399.636C361.382 425.756 350.805 434.304 325.776 434.272L113.112 434.229C108.374 434.226 103.544 434.549 98.8177 434.323C86.6347 433.738 75.7286 423.264 74.3896 411.156C73.8295 406.091 74.1425 400.779 74.147 395.679L74.1511 115.91C74.1515 108.93 73.8174 101.761 74.2491 94.8026C75.0689 81.5861 87.1955 72.7186 99.8735 73.5306L315.924 73.5356C343.601 73.5358 361.354 70.0855 361.271 106.617L361.254 399.636Z"/><path fill="#F0F7F9" transform="scale(0.046875 0.046875)" d="M105.888 90.7762L278.613 90.7762L278.603 116.12C278.598 144.748 279.09 153.234 312.503 153.234C322.485 153.234 332.506 153.013 342.483 153.224C342.289 160.253 342.481 167.324 342.482 174.358L342.471 380.876C342.441 385.558 341.197 395.674 342.483 399.636C342.07 401.809 341.251 404.081 340.044 405.944C334.511 406.682 329.065 407.805 323.501 408.391C290.459 411.871 248.483 401.126 218.674 385.41C213.955 382.922 208.95 380.647 204.787 377.279C209.676 377.531 223.652 377.971 228.339 377.279C219.981 376.926 211.443 377.27 203.069 377.273L136.253 377.305C131.89 377.354 126.243 378.461 122.696 375.228C117.816 370.78 119.163 360.325 126.399 359.296C131.998 358.499 138.494 359.079 144.192 359.084L180.103 359.074C175.504 351.854 154.795 338.266 151.675 329.545C146.241 329.334 136.758 330.349 131.896 329.145C123.652 327.104 121.782 311.391 136.699 311.507C129.76 299.727 123.391 289.641 118.271 276.922C107.986 251.37 105.863 235.306 105.883 208.875L105.888 90.7762Z"/><path fill="#6769AA" transform="scale(0.046875 0.046875)" d="M180.103 359.074L287.448 359.065C291.704 359.066 296.279 358.743 300.493 359.272C308.033 360.22 310.751 369.936 304.953 374.959C301.391 378.044 296.09 377.277 291.747 377.274L228.339 377.279C219.981 376.926 211.443 377.27 203.069 377.273L136.253 377.305C131.89 377.354 126.243 378.461 122.696 375.228C117.816 370.78 119.163 360.325 126.399 359.296C131.998 358.499 138.494 359.079 144.192 359.084L180.103 359.074Z"/><path fill="#6769AA" transform="scale(0.046875 0.046875)" d="M136.699 311.507L283.135 311.504C288.675 311.503 294.589 311.06 300.088 311.568C308.036 312.302 310.582 322 304.691 327.296C300.145 331.383 288.333 329.558 282.674 329.534L151.675 329.545C146.241 329.334 136.758 330.349 131.896 329.145C123.652 327.104 121.782 311.391 136.699 311.507Z"/><path fill="#F9C37C" transform="scale(0.046875 0.046875)" d="M132.718 116.997C138.654 116.788 144.665 117.006 150.611 117L210.256 116.984C222.554 116.981 232.051 116.166 232.215 131.372C232.326 141.695 233.449 161.747 232.214 171.527C231.132 187.723 218.288 185.808 206.995 185.811L148.162 185.814C129.309 185.839 118.951 188.034 118.96 166.193L118.993 137.812C119.038 126.826 119.668 118.203 132.718 116.997Z"/><path fill="#F8A05A" transform="scale(0.046875 0.046875)" d="M232.214 171.527C231.132 187.723 218.288 185.808 206.995 185.811L148.162 185.814C129.309 185.839 118.951 188.034 118.96 166.193L118.993 137.812C119.038 126.826 119.668 118.203 132.718 116.997C134.459 117.209 136.249 117.135 137.994 116.997L137.98 142.117C137.98 160.405 137.102 165.144 157.155 165.112L232.214 165.106C232.078 167.238 231.91 169.402 232.214 171.527Z"/><path fill="#79DDCC" transform="scale(0.046875 0.046875)" d="M138.653 214.977L166.127 214.968C191.612 214.972 192.504 215.347 192.499 238.605L192.486 264.695C192.605 274.772 188.523 279.548 178.163 279.855C167.711 280.164 157.172 279.902 146.712 279.896C134.015 279.889 118.624 282.939 118.253 264.895C118.092 257.046 118.22 249.163 118.224 241.31C118.234 222.096 117.109 215.17 138.653 214.977Z"/><path fill="#4ECFA7" transform="scale(0.046875 0.046875)" d="M192.486 264.695C192.605 274.772 188.523 279.548 178.163 279.855C167.711 280.164 157.172 279.902 146.712 279.896C134.015 279.889 118.624 282.939 118.253 264.895C118.092 257.046 118.22 249.163 118.224 241.31C118.234 222.096 117.109 215.17 138.653 214.977L138.644 240.914C138.651 264.27 139.469 264.75 160.592 264.713L181.765 264.683C185.32 264.681 188.938 264.543 192.486 264.695Z"/><path fill="#6769AA" transform="scale(0.046875 0.046875)" d="M224.148 262.136C227.527 261.889 231.079 262.12 234.479 262.124L282.678 262.125C287.388 262.124 298.775 261.016 302.924 263.192C311.47 267.674 309.161 278.268 300.496 281.106C297.278 281.436 293.881 281.117 290.639 281.114L240.26 281.113C234.71 281.112 223.366 282.622 218.801 278.878C211.98 273.282 215.635 262.752 224.148 262.136Z"/><path fill="#6769AA" transform="scale(0.046875 0.046875)" d="M223.216 214.977C226.918 214.759 230.722 214.965 234.438 214.967L284.131 214.97C288.063 214.97 299.948 213.958 303.256 215.877C310.898 220.311 308.83 231.669 300.496 233.59C284.728 233.833 268.918 233.586 253.146 233.592L234.391 233.604C230.268 233.607 223.595 234.605 219.846 232.502C212.363 228.303 214.509 216.92 223.216 214.977Z"/><path fill="#56AAE1" transform="scale(0.046875 0.046875)" d="M361.254 399.636C361.382 425.756 350.805 434.304 325.776 434.272L113.112 434.229C108.374 434.226 103.544 434.549 98.8177 434.323C86.6347 433.738 75.7286 423.264 74.3896 411.156C73.8295 406.091 74.1425 400.779 74.147 395.679L74.1511 115.91C74.1515 108.93 73.8174 101.761 74.2491 94.8026C75.0689 81.5861 87.1955 72.7186 99.8735 73.5306C92.403 80.3941 94.2011 90.2107 104.327 90.7762C91.7385 98.8493 94.9247 114.337 94.9238 127.715L94.9242 375.741C94.9246 383.814 94.6907 391.955 94.9639 400.02C95.6405 419.995 114.291 416.502 128.151 416.5L302.784 416.51C314.093 416.51 334.747 418.974 340.044 405.944C341.251 404.081 342.07 401.809 342.483 399.636C342.732 399.237 359.816 399.637 361.254 399.636Z"/><path fill="#F0F7F9" transform="scale(0.046875 0.046875)" d="M297.267 102.987C300.506 104.816 306.154 110.316 309.286 113.015L324.294 126.053C327.88 129.187 331.599 132.242 334.809 135.767L297.267 135.767L297.267 102.987Z"/><path fill="#6769AA" transform="scale(0.046875 0.046875)" d="M375.565 180.996C375.49 167.376 375.075 156.059 386.876 146.254C394.007 140.328 402.481 138.494 411.536 139.291C433.971 142.768 437.354 162.154 437.285 180.996L437.285 200.979L437.285 344.797C428.343 344.903 419.388 344.799 410.445 344.797C404.855 344.524 399.111 344.794 393.505 344.797L375.565 344.797L375.565 200.979L375.565 180.996Z"/><path fill="#6769AA" transform="scale(0.046875 0.046875)" d="M375.565 180.996C375.49 167.376 375.075 156.059 386.876 146.254C394.007 140.328 402.481 138.494 411.536 139.291C433.971 142.768 437.354 162.154 437.285 180.996L437.285 200.979L393.505 200.979L375.565 200.979L375.565 180.996Z"/><path fill="#F17FB5" transform="scale(0.046875 0.046875)" d="M393.505 180.996L437.285 180.996L437.285 200.979L393.505 200.979L375.565 200.979L375.565 180.996L393.505 180.996Z"/><path fill="#484997" transform="scale(0.046875 0.046875)" d="M375.565 180.996C375.49 167.376 375.075 156.059 386.876 146.254C394.007 140.328 402.481 138.494 411.536 139.291C410.101 142.304 406.538 143.328 404.207 145.481C392.258 156.52 394.515 167.593 393.505 180.996L375.565 180.996Z"/><path fill="#484997" transform="scale(0.046875 0.046875)" d="M375.565 200.979L393.505 200.979L393.505 344.797L375.565 344.797L375.565 200.979Z"/><path fill="#9EB1DA" transform="scale(0.046875 0.046875)" d="M426.779 221.774C428.351 221.704 430.704 222.042 431.341 223.757C432.359 226.501 432.072 295.235 431.76 309.982C431.706 312.533 430.769 313.416 428.429 314.433C424.968 313.728 424.228 312.115 424.116 308.9C423.847 301.239 423.813 224.608 424.371 223.535C424.878 222.559 425.832 222.202 426.779 221.774Z"/><path fill="#F4D8A7" transform="scale(0.046875 0.046875)" d="M375.565 344.797L393.505 344.797C399.111 344.794 404.855 344.524 410.445 344.797C419.388 344.799 428.343 344.903 437.285 344.797C436.078 360.447 434.406 362.027 426.053 374.651C424.438 377.091 423.072 380.227 421.198 382.4L410.445 382.4C404.173 382.412 397.9 382.304 391.629 382.4C382.644 370.492 376.029 360.335 375.565 344.797Z"/><path fill="#F9C37C" transform="scale(0.046875 0.046875)" d="M375.565 344.797L393.505 344.797C399.111 344.794 404.855 344.524 410.445 344.797C409.691 345.122 395.337 344.918 393.505 344.797C392.752 355.499 396.263 366.925 403.397 375.054C405.565 377.525 408.693 379.656 410.445 382.4C404.173 382.412 397.9 382.304 391.629 382.4C382.644 370.492 376.029 360.335 375.565 344.797Z"/><path fill="#484997" transform="scale(0.046875 0.046875)" d="M391.629 382.4C397.9 382.304 404.173 382.412 410.445 382.4L421.198 382.4C419.131 386.199 412.966 397.633 409.958 399.688C402.559 404.744 395.46 388.343 391.629 382.4Z"/></svg>
                <span>Assignments</span>
            </a>';

        // Online Meetings menu
        $html .= '
            <a class="custom-report-menu-item' . $onlinemeetingsactive . ' nav-link report-head" style="margin-left:10px;margin-top: 0px;display:flex;align-items:center;gap:8px;text-decoration:none;" href="' . (new \moodle_url('/theme/alpha/meetings.php')) . '">
               <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><path fill="#404784" transform="scale(0.046875 0.046875)" d="M252.848 83.5392L416.968 83.5239C436.239 83.5185 451.611 82.7771 451.701 107.236L451.695 247.858C451.7 260.077 453.598 275.857 437.865 280.175C432.698 281.593 426.274 280.956 420.931 280.953L399.496 280.937L337.412 280.938C327.242 280.937 316.918 280.547 306.765 280.937C303.552 283.144 300.647 286.713 297.885 289.493L283.732 303.638C281.434 305.977 279.03 308.917 276.247 310.678C269.133 315.179 260.654 310.188 258.934 302.603C258.336 299.968 258.685 296.851 258.697 294.153L258.73 280.937C236.467 279.161 232.037 277.778 232.06 252.955L232.052 110.651C232.053 96.5549 235.745 84.758 252.848 83.5392ZM258.73 271.191C268.61 270.76 268.572 273.514 268.544 282.64C268.53 287.313 268.4 292.01 268.493 296.68C268.397 299.953 268.507 305.1 272.458 301.281C278.642 294.842 285.05 288.603 291.344 282.269C295.444 278.143 299.59 271.39 305.892 271.191C316.341 271.339 326.814 271.2 337.264 271.191L337.264 187.487L241.659 187.487L241.634 255.477C241.613 270.535 244.005 271.165 258.73 271.191ZM347.182 271.191L424.341 271.214C429.825 271.223 434.883 272.225 439.194 268.223C443.129 263.35 441.929 256.759 441.922 250.874L441.91 201.652C441.916 196.959 442.185 192.166 441.904 187.487L347.182 187.487L347.182 271.191Z"/><path fill="#9BCCF1" transform="scale(0.046875 0.046875)" d="M241.659 187.487L337.264 187.487L337.264 271.191C326.814 271.2 316.341 271.339 305.892 271.191C299.59 271.39 295.444 278.143 291.344 282.269C285.05 288.603 278.642 294.842 272.458 301.281L272.876 300.258C272.764 298.509 270.028 296.78 268.493 296.68C268.4 292.01 268.53 287.313 268.544 282.64C268.572 273.514 268.61 270.76 258.73 271.191C244.005 271.165 241.613 270.535 241.634 255.477L241.659 187.487ZM315.103 260.553C314.459 258.047 314.371 255.354 312.783 253.188C308.31 247.091 295.432 249.219 288.919 249.222C278.954 249.227 266.324 246.514 264.397 259.878L294.816 259.87C300.318 259.87 310.202 259.212 315.103 260.553ZM305.892 224.048C302.022 202.49 273.328 206.494 274.715 226.231C275.66 224.825 275.853 222.961 276.883 221.58C282.743 213.724 293.406 213.674 300.77 219.2C302.475 220.48 303.75 224.079 305.496 224.628L305.892 224.048Z"/><path fill="#404784" transform="scale(0.046875 0.046875)" d="M269.619 240.54C247.428 201.472 306.318 182.715 314.633 219.658C316.467 227.802 314.129 233.759 309.82 240.54C319.76 243.412 333.139 259.943 319.136 263.659C317.66 262.729 316.388 261.735 315.103 260.553C314.459 258.047 314.371 255.354 312.783 253.188C308.31 247.091 295.432 249.219 288.919 249.222C278.954 249.227 266.324 246.514 264.397 259.878C263.778 262.22 262.452 262.95 260.332 263.659C249.158 262.493 257.192 243.408 269.619 240.54ZM305.892 224.048C302.022 202.49 273.328 206.494 274.715 226.231C275.66 224.825 275.853 222.961 276.883 221.58C282.743 213.724 293.406 213.674 300.77 219.2C302.475 220.48 303.75 224.079 305.496 224.628L305.892 224.048Z"/><path fill="#F8CE8E" transform="scale(0.046875 0.046875)" d="M274.715 226.231C275.66 224.825 275.853 222.961 276.883 221.58C282.743 213.724 293.406 213.674 300.77 219.2C302.475 220.48 303.75 224.079 305.496 224.628L305.892 224.048C302.953 247.847 274.528 243.514 274.715 226.231Z"/><defs><linearGradient id="gradient_0" gradientUnits="userSpaceOnUse" x1="318.37576" y1="253.25664" x2="264.60184" y2="281.46951"><stop offset="0" stop-color="#BFE2EE"/><stop offset="1" stop-color="#EAF1EE"/></linearGradient></defs><path fill="url(#gradient_0)" transform="scale(0.046875 0.046875)" d="M264.397 259.878L294.816 259.87C300.318 259.87 310.202 259.212 315.103 260.553C316.388 261.735 317.66 262.729 319.136 263.659C322.365 264.016 325.405 259.277 325.116 271.191C322.807 270.774 308.676 270.722 305.892 271.191C299.59 271.39 295.444 278.143 291.344 282.269C285.05 288.603 278.642 294.842 272.458 301.281L272.876 300.258C272.764 298.509 270.028 296.78 268.493 296.68C268.4 292.01 268.53 287.313 268.544 282.64C268.572 273.514 268.61 270.76 258.73 271.191C258.877 269.025 257.787 264.437 260.332 263.659C262.452 262.95 263.778 262.22 264.397 259.878Z"/><path fill="#9BCCF1" transform="scale(0.046875 0.046875)" d="M241.659 108.767C241.775 92.9604 249.253 93.4229 262.782 93.4171L337.264 93.4199L337.264 108.035L337.264 177.764L241.659 177.764L241.659 108.767Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M241.659 108.767C241.775 92.9604 249.253 93.4229 262.782 93.4171L337.264 93.4199L337.264 108.035C331.597 100.035 324.018 101.538 315.383 101.538L265.528 101.545C254.168 101.537 249.963 99.7165 241.659 108.767Z"/><path fill="#404784" transform="scale(0.046875 0.046875)" d="M289.556 108.7C305.123 108.232 318.114 120.491 318.547 136.059C318.981 151.627 306.693 164.591 291.124 164.989C275.604 165.387 262.69 153.146 262.258 137.627C261.826 122.108 274.037 109.167 289.556 108.7Z"/><path fill="#44CCC4" transform="scale(0.046875 0.046875)" d="M272.201 135.745C272.793 126.159 280.701 118.665 290.305 118.589C299.909 118.512 307.935 125.88 308.679 135.455C309.209 142.271 305.892 148.813 300.081 152.414C294.27 156.015 286.936 156.073 281.068 152.565C275.2 149.057 271.78 142.569 272.201 135.745Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M272.201 135.745C272.793 126.159 280.701 118.665 290.305 118.589C299.909 118.512 307.935 125.88 308.679 135.455C304.479 129.437 301.713 125.388 293.89 124.028C282.614 122.068 277.988 128.554 272.201 135.745Z"/><path fill="#9BCCF1" transform="scale(0.046875 0.046875)" d="M347.182 93.4199L422.591 93.4151C434.718 93.4188 442.977 93.1886 441.904 108.035C441.76 115.811 441.903 123.618 441.903 131.397L441.904 177.764L347.182 177.764L347.181 127.441C347.18 119.105 346.926 110.696 347.182 102.367L347.182 93.4199Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M347.182 93.4199L422.591 93.4151C434.718 93.4188 442.977 93.1886 441.904 108.035C433.177 99.1138 425.587 101.558 413.938 101.554L364.621 101.547C357.033 101.534 353.339 100.513 347.182 105.51C347.255 104.452 347.235 103.426 347.182 102.367L347.182 93.4199Z"/><path fill="#404784" transform="scale(0.046875 0.046875)" d="M389.242 108.987C404.632 106.782 418.89 117.486 421.067 132.88C423.244 148.275 412.512 162.512 397.114 164.66C381.757 166.802 367.565 156.105 365.394 140.752C363.223 125.399 373.893 111.187 389.242 108.987Z"/><path fill="#44CCC4" transform="scale(0.046875 0.046875)" d="M375.139 136.484C375.364 127.066 382.726 119.37 392.124 118.728C401.522 118.087 409.862 124.71 411.366 134.009C412.47 140.836 409.616 147.7 403.998 151.732C398.379 155.765 390.963 156.271 384.848 153.04C378.734 149.81 374.973 143.397 375.139 136.484Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M375.139 136.484C375.364 127.066 382.726 119.37 392.124 118.728C401.522 118.087 409.862 124.71 411.366 134.009C411.24 137.912 409.941 133.404 408.901 132.009C402.566 123.52 389.558 122.144 381.245 128.479C377.522 131.317 377.534 133.329 375.139 136.484Z"/><path fill="#9BCCF1" transform="scale(0.046875 0.046875)" d="M347.182 187.487L441.904 187.487C442.185 192.166 441.916 196.959 441.91 201.652L441.922 250.874C441.929 256.759 443.129 263.35 439.194 268.223C434.883 272.225 429.825 271.223 424.341 271.214L347.182 271.191L347.182 187.487ZM409.57 226.231C410.194 205.363 377.614 204.664 379.076 226.231L379.438 226.075C384.72 214.8 399.709 212.647 406.842 221.794C407.917 223.173 408.419 224.896 409.57 226.231ZM419.874 259.878C418.826 248.804 413.27 249.001 404.185 249.199C398.14 249.331 392.027 249.35 385.982 249.159C372.564 248.735 374.214 250.256 369.405 259.878C373.038 259.595 376.562 259.821 380.194 259.837L399.766 259.895C406.315 259.895 413.433 259.015 419.874 259.878Z"/><path fill="#404784" transform="scale(0.046875 0.046875)" d="M375.178 239.453C369.094 232.344 367.109 223.558 371.054 214.645C383.402 186.747 432.643 202.306 415.027 239.453L415.413 239.521C422.924 240.917 431.012 251.68 429.313 259.368C428.257 264.147 421.868 263.648 419.874 259.878C418.826 248.804 413.27 249.001 404.185 249.199C398.14 249.331 392.027 249.35 385.982 249.159C372.564 248.735 374.214 250.256 369.405 259.878C366.875 262.699 361.975 264.611 360.038 259.916C356.942 252.413 369.008 242.102 375.178 239.453ZM409.57 226.231C410.194 205.363 377.614 204.664 379.076 226.231L379.438 226.075C384.72 214.8 399.709 212.647 406.842 221.794C407.917 223.173 408.419 224.896 409.57 226.231Z"/><path fill="#F8CE8E" transform="scale(0.046875 0.046875)" d="M379.076 226.231L379.438 226.075C384.72 214.8 399.709 212.647 406.842 221.794C407.917 223.173 408.419 224.896 409.57 226.231C405.232 242.143 382.427 242.187 379.076 226.231Z"/><path fill="#404784" transform="scale(0.046875 0.046875)" d="M191.144 397.712L101.763 397.723C83.0964 397.735 64.3834 393.911 60.7598 371.298C59.6412 364.318 60.2589 356.666 60.2618 349.596L60.2539 171.897C60.2824 157.149 69.521 143.398 84.5121 140.543C89.5763 139.579 95.2077 140.023 100.36 140.024L221.979 140.034L221.979 149.756L101.798 149.743C83.2667 149.727 69.9983 151.431 70.0443 173.793L70.0823 324.416C74.3524 323.423 99.7289 324.435 100.48 323.773C100.704 300.242 116.073 279.048 140.357 277.121C115.17 250.084 131.97 210.936 166.566 212.311C186.516 213.103 202.621 230.806 201.662 250.736C201.136 261.687 196.47 269.123 189.382 277.121C213.632 279.396 230.535 300.667 230.298 324.416C233.403 322.705 264.169 323.766 269.883 323.765L370.62 323.773C376.808 323.775 385.824 323.439 391.746 324.416L391.722 304.887C391.719 301.091 390.071 289.994 396.464 290.273C398.721 290.371 400.25 291.83 401.543 293.512L401.57 360.12C401.588 364.623 401.847 369.266 400.859 373.688C396.074 395.104 378.813 397.714 360.958 397.723L268.493 397.712C268.595 403.228 268.48 408.746 268.493 414.263L289.385 414.255C294.922 414.256 312.531 412.896 303.013 424.244C296.636 424.702 289.233 424.244 282.744 424.244L188.727 424.243C183.812 424.246 160.75 425.667 157.653 422.957C154.495 420.193 156.144 414.949 160.308 414.346C163.481 413.887 167.206 414.24 170.441 414.245L191.144 414.263C191.16 408.748 191.234 403.226 191.144 397.712ZM116.672 349.017L117.214 349.016C120.119 348.988 118.988 347.074 118.998 344.55L119.016 329.864C119.07 307.187 126.995 295.167 150.871 295.034L171.344 295.018C201.273 295.039 212.157 299.324 212.142 331.067L212.128 349.017L220.376 349.017L220.393 330.158C220.428 317.19 220.553 307.385 210.361 297.228C198.321 285.229 186.322 286.308 170.819 286.331L147.574 286.341C118.907 286.533 110.295 305.675 110.305 331.332L110.32 349.017C112.46 349.133 114.533 349.161 116.672 349.017ZM200.787 414.263L258.73 414.263L258.73 397.712L200.787 397.712C200.785 403.227 200.718 408.749 200.787 414.263ZM192.227 248.028C191.78 238.16 186.037 229.303 177.21 224.869C168.383 220.434 157.85 221.113 149.665 226.644C141.481 232.175 136.922 241.696 137.745 251.54C142.365 243.957 139.823 239.915 150.018 233.093C163.908 223.801 182.177 228.593 189.53 243.671C190.029 244.694 192.343 253.132 192.227 248.028Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M230.298 324.416C233.403 322.705 264.169 323.766 269.883 323.765L370.62 323.773C376.808 323.775 385.824 323.439 391.746 324.416L391.77 339.779C391.774 342.42 391.914 345.143 391.746 347.773C391.719 348.422 391.861 348.548 391.376 349.021L390.898 349.017C383.906 349.352 376.725 349.026 369.714 349.022L262.745 349.018C251.939 349.019 241.099 349.213 230.298 349.017C229.902 340.908 230.159 332.532 230.298 324.416Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M390.898 349.017C388.37 348.382 386.381 348.742 390.923 345.406L391.204 345.485C391.687 346.017 391.654 347.047 391.746 347.773C391.719 348.422 391.861 348.548 391.376 349.021L390.898 349.017Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M70.0823 324.416C74.3524 323.423 99.7289 324.435 100.48 323.773C100.391 332.185 100.469 340.604 100.48 349.017L70.0823 349.017C70.14 340.831 69.8215 332.594 70.0823 324.416Z"/><path fill="#EEEEED" transform="scale(0.046875 0.046875)" d="M246.32 358.954L391.746 358.954L391.762 362.53C391.796 387.825 377.225 387.883 356.467 387.878L216.197 387.87L102.988 387.883C79.5446 387.904 70.4496 383.958 70.0823 358.954C76.6347 358.804 83.2237 358.95 89.7804 358.951L246.32 358.954Z"/><path fill="#44CCC4" transform="scale(0.046875 0.046875)" d="M116.672 349.017L117.214 349.016C120.119 348.988 118.988 347.074 118.998 344.55L119.016 329.864C119.07 307.187 126.995 295.167 150.871 295.034L171.344 295.018C201.273 295.039 212.157 299.324 212.142 331.067L212.128 349.017C205.917 349.242 199.637 349.022 193.417 349.019L129.691 349.028C125.405 349.032 120.93 349.33 116.672 349.017Z"/><path fill="#F8CE8E" transform="scale(0.046875 0.046875)" d="M137.745 251.54C142.365 243.957 139.823 239.915 150.018 233.093C163.908 223.801 182.177 228.593 189.53 243.671C190.029 244.694 192.343 253.132 192.227 248.028C192.901 262.889 181.554 275.554 166.709 276.511C151.864 277.468 138.985 266.364 137.745 251.54Z"/></svg>
                <span>Online Meetings</span>
            </a>';

        // Quiz Attempts menu
        if($is_teacher_or_manager){
        $html .= '
            <a class="custom-report-menu-item' . $quizattemptsactive . ' nav-link report-head" style="margin-left:10px;margin-top: 0px;display:flex;align-items:center;gap:8px;text-decoration:none;" href="' . (new \moodle_url('/theme/alpha/quiz_attempts.php')) . '">
               <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><path fill="#74BBF2" transform="scale(0.046875 0.046875)" d="M137.109 55.2689C142.042 55.0714 148.133 55.2557 153.18 55.2611L362.063 55.2563C374.896 55.253 391.877 55.8255 394.344 72.8194C395.011 77.4077 394.76 84.4141 394.763 89.2016L394.761 406.598C394.777 425.122 399.622 449.419 374.562 452.815L147.361 452.836C119.888 452.949 118.226 442.654 118.262 420.098L118.265 102.715C118.25 84.4969 113.074 59.0815 137.109 55.2689Z"/><path fill="#FEFEFE" transform="scale(0.046875 0.046875)" d="M175.627 313.381L349.037 313.376C360.792 313.377 382.855 309.389 382.774 326.484L382.736 421.726C382.778 441.655 381.279 441.236 360.769 441.237L338.563 441.225L160.895 441.228C153.399 441.228 145.581 441.398 138.111 441C129.563 441.231 130.219 427.454 130.238 422.517L130.235 329.075C130.242 311.924 139.376 313.374 153.671 313.372L175.627 313.381Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M163.618 329.226L220.585 329.24C239.863 329.431 239.985 342.049 239.997 357.838L239.993 396.71C239.98 408.172 240.294 421 225.057 423.063C222.535 423.269 217.533 423.084 214.84 423.079L173.93 423.076C170.177 423.077 165.485 423.219 161.83 422.747C146.512 420.769 147.526 404.522 147.518 393.569L147.522 353.317C147.54 340.544 148.634 331.103 163.618 329.226Z"/><path fill="#F8B3A1" transform="scale(0.046875 0.046875)" d="M158.488 399.651L158.474 362.448C158.472 351.24 154.59 340.052 167.682 339.978L206.78 339.957C231.004 339.953 228.792 336.971 228.795 363.449L228.788 395.891C228.958 410.92 229.622 412.593 214.881 412.591L166.935 412.548C158.191 412.484 158.64 406.224 158.488 399.651Z"/><path fill="#F88D70" transform="scale(0.046875 0.046875)" d="M158.488 399.651C163.772 402.993 160.638 403.896 168.677 403.922C184.88 403.976 201.083 404.026 217.286 403.937C225.164 403.894 224.536 400.146 228.788 395.891C228.958 410.92 229.622 412.593 214.881 412.591L166.935 412.548C158.191 412.484 158.64 406.224 158.488 399.651Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M177.815 353.258L179.125 353.239C185.694 353.194 195.36 352.737 201.784 353.68C211.093 355.047 214.588 367.102 207.543 374.09C214.594 378.925 215.083 387.477 210.117 393.965C203.587 400.443 196.719 398.336 188.316 398.748C172.829 399.508 176.204 397.083 176.197 381.923L176.215 359.878C176.239 357.209 175.91 355.131 177.815 353.258Z"/><path fill="#F8B3A1" transform="scale(0.046875 0.046875)" d="M186.776 379.576C191.727 379.551 208.312 377.996 201.31 387.864C197.798 390.56 190.997 389.296 186.776 389.266L186.776 379.576Z"/><path fill="#F8B3A1" transform="scale(0.046875 0.046875)" d="M188.544 362.343C192.454 362.289 201.894 361.014 200.946 367.345C200.701 368.978 199.595 370.127 198.339 371.081C195.41 371.263 189.712 371.178 186.776 371.081C186.736 367.676 185.324 362.603 188.544 362.343Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M262.802 371.806C266.29 371.654 270.949 371.794 274.519 371.795L358.956 371.806C364.675 374.427 365.015 380.453 358.956 382.654C355.744 382.847 350.298 382.663 346.915 382.662L286.332 382.66C278.72 382.668 269.362 383.117 261.953 382.134C259.123 381.758 256.18 374.048 262.802 371.806Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M265.577 347.213L357.839 347.184C365.335 347.164 365.498 357.269 357.808 358.032L275.181 358.04C271.34 358.039 267.607 358.063 263.726 357.915C258.684 357.724 255.29 347.331 265.577 347.213Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M263.598 396.823L305.101 396.82C312.961 396.821 322.605 396.377 330.182 397.301C333.105 397.658 336.311 405.272 329.154 407.818C321.254 408.028 265.825 408.569 262.106 407.295C258.517 406.065 258.772 401.645 259.719 398.731C261.093 397.512 261.82 397.275 263.598 396.823Z"/><path fill="#FEFEFE" transform="scale(0.046875 0.046875)" d="M315.656 66.9814L366.772 66.9659C373.477 66.9983 382.675 67.279 382.727 76.505L382.751 172.424C382.829 198.576 377.195 194.028 354.3 194.031L198.339 194.029L159.094 194.025C138.529 194.042 130.169 198.249 130.255 172.96L130.231 80.4863C130.207 62.1985 144.127 66.9745 159.084 66.977L315.656 66.9814Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M163.618 83.5698C177.023 83.3418 191.057 83.5849 204.518 83.5688L218.707 83.561C240.677 83.6717 240.013 93.8162 239.996 112.575L240.054 164.071C240.052 171.276 232.186 177.898 225.057 178.435L182.116 178.43C172.907 178.434 161.529 180.29 154.088 174.424C145.934 167.996 147.512 158.447 147.509 149.264L147.511 106.472C147.517 94.1087 148.915 84.5033 163.618 83.5698Z"/><path fill="#6FE6D5" transform="scale(0.046875 0.046875)" d="M158.488 160.513C158.178 157.685 158.473 153.668 158.481 150.665L158.485 109.071C158.45 91.4693 158.704 94.1756 175.043 94.1743L214.706 94.1811C218.949 94.1842 224.73 92.9773 227.524 96.8429C229.94 100.427 228.801 112.941 228.792 117.509L228.754 156.833C228.731 160.191 230.473 164.343 226.9 166.536C222.986 168.939 217.251 167.999 212.81 168.002L176.259 167.998C170.852 167.992 157.104 169.786 158.488 160.513Z"/><defs><linearGradient id="gradient_0" gradientUnits="userSpaceOnUse" x1="193.25986" y1="169.31766" x2="198.53815" y2="95.899849"><stop offset="0" stop-color="#10AD99"/><stop offset="1" stop-color="#3AD4C8"/></linearGradient></defs><path fill="url(#gradient_0)" transform="scale(0.046875 0.046875)" d="M227.524 96.8429C229.94 100.427 228.801 112.941 228.792 117.509L228.754 156.833C228.731 160.191 230.473 164.343 226.9 166.536C222.986 168.939 217.251 167.999 212.81 168.002L176.259 167.998C170.852 167.992 157.104 169.786 158.488 160.513C160.744 162.948 167.157 162.201 170.346 162.179L207.478 162.163C216.786 162.182 226.706 164.944 227.331 152.869C227.625 147.193 227.544 141.622 227.543 135.959L227.505 107.432C227.501 103.906 226.831 100.342 227.524 96.8429Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M192.937 108.807C201.272 108.724 208.768 134.843 211.911 142.403C216.906 154.417 205.193 158.428 201.31 144.801C199.101 144.733 196.606 144.796 194.375 144.801L185.207 144.801C180.439 159.215 170.935 152.022 173.473 145.145C176.776 136.26 180.643 127.54 184.343 118.807C186.569 113.554 186.935 109.908 192.937 108.807Z"/><path fill="#6FE6D5" transform="scale(0.046875 0.046875)" d="M193.421 125.167C194.199 125.95 196.783 133.13 197.237 134.548L192.937 134.548L189.455 134.548C190.319 131.035 191.626 128.274 193.421 125.167Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M262.802 100.451L355.336 100.497C364.728 100.576 364.911 109.869 357.808 111.785C350.56 111.48 341.272 111.784 333.833 111.785L286.592 111.774C281.932 111.778 264.499 112.458 261.434 111.259C256.155 109.194 256.902 102.137 262.802 100.451Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M262.322 125.167L347.806 125.162C350.567 125.162 355.886 124.888 358.434 125.435C363.918 126.612 363.302 133.567 358.956 136.238C357.077 136.427 351.321 136.26 349.205 136.256L262.322 136.238C262.261 136.208 262.2 136.177 262.139 136.147L261.839 135.99C256.765 133.386 256.868 127.267 262.322 125.167Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M296.706 149.383L316.628 149.375C320.02 149.361 323.778 149.172 327.01 149.391C333.312 149.818 332.684 159.859 327.078 160.388C323.558 160.72 319.913 160.535 316.366 160.53L293.125 160.513L272.82 160.538C270.008 160.539 264.797 160.834 262.252 160.29C256.417 159.045 256.273 150.219 262.926 149.581C266.757 149.213 270.513 149.375 274.236 149.374L296.706 149.383Z"/><path fill="#B8D5EF" transform="scale(0.046875 0.046875)" d="M140.652 205.757C144.491 205.597 149.515 205.747 153.428 205.75L370.087 205.819C386.047 205.824 382.762 220.819 382.739 232.489L382.749 279.82C382.789 289.211 384.406 299.144 372.058 301.177C368.915 301.398 363.6 301.197 360.268 301.19L157.329 301.181C134.282 301.18 130.172 304.133 130.263 277.073L130.244 231.195C130.241 222.003 127.897 207.04 140.652 205.757Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M176.208 217.408L196.712 217.383C201.251 217.383 208 217.062 212.171 218.006C233.578 223.265 226.317 246.484 227.567 262.469C228.579 275.405 224.085 286.751 210.117 288.863L189.69 288.886C176.065 288.878 161.956 288.632 158.477 272.088C157.496 267.419 157.428 240.468 158.275 235.494C159.86 226.186 166.936 219.291 176.208 217.408Z"/><path fill="#FAB55F" transform="scale(0.046875 0.046875)" d="M178.802 228.113C183.835 227.793 190.215 227.986 195.328 228.096C202.34 228.246 216.725 225.845 216.457 236.332C216.143 248.609 217.079 260.772 215.96 272.942C215.607 276.778 210.665 277.932 207.543 277.883L188.786 277.895C181.98 277.914 169.741 279.359 169.341 269.13C168.926 258.552 168.723 247.033 169.376 236.444C169.643 232.109 174.587 228.609 178.802 228.113Z"/><path fill="#FEFEFE" transform="scale(0.046875 0.046875)" d="M205.005 238.654C205.593 238.949 210.016 243.662 211.387 244.738C204.105 251.597 196.788 259.257 189.455 265.878C187.681 264.382 185.806 262.601 184.076 261.027C182.336 259.499 173.915 252.845 174.749 250.881C178.751 250.129 186.719 251.532 190.72 253.195C195.042 249.206 201.039 242.982 205.005 238.654Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M306.632 236.129L339.963 236.113C345.748 236.102 351.451 235.947 357.235 236.286C364.253 236.698 363.43 246.375 358.072 246.988C353.735 247.483 348.076 247.261 343.597 247.262L314.875 247.251L278.55 247.222C273.657 247.21 268.552 247.465 263.687 247.274C257.064 247.012 256.935 237.079 262.984 236.367C267.682 235.982 272.496 236.125 277.221 236.124L306.632 236.129Z"/><path fill="#4153A9" transform="scale(0.046875 0.046875)" d="M265.577 260.119L329.76 260.104C332.668 260.104 340.208 259.638 342.113 261.229C346.733 265.086 344.357 270.743 338.563 271.274L285.75 271.273C278.476 271.275 271.125 271.265 263.846 271.473C258.134 271.636 254.384 260.622 265.577 260.119Z"/><path fill="#CEBEE8" transform="scale(0.046875 0.046875)" d="M95.1604 299.291C98.2163 299.075 101.174 301.291 101.38 304.434C101.706 309.391 91.7441 315.661 88.3475 319.031C92.1653 322.227 97.345 326.106 100.348 329.987C102.849 333.218 100.213 339.682 95.1604 338.396C91.5741 337.035 89.8114 335.417 87.2491 332.98C77.7068 323.906 66.9628 320.14 82.5552 308.735C86.2685 306.019 90.1305 300.777 95.1604 299.291Z"/><path fill="#CEBEE8" transform="scale(0.046875 0.046875)" d="M412.488 199.793C419.069 199.007 424.324 207.117 428.579 211.215C435.254 217.645 435.85 220.109 428.674 226.513C425.239 229.675 421.517 233.909 417.925 237.182C414.341 239.367 409.245 237.536 408.772 233.901C408.145 229.088 417.339 222.524 420.051 218.736C415.011 213.376 407.038 209.214 409.699 201.684C410.868 200.665 411.107 200.489 412.488 199.793Z"/></svg>
                <span>Quiz Attempts</span>
            </a>';
        }
        return $html;
    }
   
    public function render_teacher_feedback_summary($page = 0, $perpage = 10) {
        global $DB;
    
        // Pagination
        $page = optional_param('page', 0, PARAM_INT);
        $perpage = 10;
        $offset = $page * $perpage;
    
        // Get total count of feedback submissions (for pagination)
        $total = $DB->count_records('feedback_completed');
    
        // Fetch feedback completions with user, course, and feedback info
        $completions = $DB->get_records_sql("
            SELECT 
                fc.id AS completedid,
                fc.userid,
                u.firstname,
                u.lastname,
                c.fullname AS coursename,
                f.name AS feedbackactivity,
                fc.timemodified
            FROM {feedback_completed} fc
            JOIN {user} u ON u.id = fc.userid
            JOIN {feedback} f ON f.id = fc.feedback
            JOIN {course} c ON c.id = f.course
            ORDER BY fc.timemodified DESC
            LIMIT $perpage OFFSET $offset
        ");
    
        $html = '<h3 style="margin-bottom: 24px; font-weight: 600;">Student Feedback Submissions</h3>';
        $html .= '<table class="table table-striped" style="background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">';
        $html .= '<thead>
            <tr style="background: #001a47ff;">
                <th style="padding: 16px; color: #ffffff;">Student</th>
                <th style="padding: 16px; color: #ffffff;">Date</th>
                <th style="padding: 16px; color: #ffffff;">Course</th>
                <th style="padding: 16px; color: #ffffff;">Feedbacks</th>
            </tr>
        </thead><tbody>';
    
        if (empty($completions)) {
            $html .= '<tr><td colspan="5" style="text-align: center; padding: 20px;">No feedback submissions found.</td></tr>';
        } else {
            foreach ($completions as $comp) {
                $answers = $DB->get_records_sql("
                    SELECT fi.name AS question, fv.value AS answer
                    FROM {feedback_value} fv
                    JOIN {feedback_item} fi ON fi.id = fv.item
                    WHERE fv.completed = ?
                ", [$comp->completedid]);
    
                $date = userdate($comp->timemodified, '%B %d, %Y');
                $rowadded = false;
    
                foreach ($answers as $ans) {
                    if (trim($ans->answer) !== '') {
                        $html .= '<tr>
                            <td style="padding: 14px;">' . fullname((object)['firstname' => $comp->firstname, 'lastname' => $comp->lastname]) . '</td>
                            <td style="padding: 14px;">' . $date . '</td>
                            <td style="padding: 14px;">' . format_string($comp->coursename) . '</td>
                            <td style="padding: 14px;">' . format_string($ans->answer) . '</td>
                        </tr>';
                        $rowadded = true;
                    }
                }
    
                // If no answers given
                if (!$rowadded) {
                    $html .= '<tr>
                        <td style="padding: 14px;">' . fullname((object)['firstname' => $comp->firstname, 'lastname' => $comp->lastname]) . '</td>
                        <td style="padding: 14px;">' . $date . '</td>
                        <td style="padding: 14px;">' . format_string($comp->coursename) . '</td>
                        <td colspan="2" style="padding: 14px; text-align:center;"><em>No answers given</em></td>
                    </tr>';
                }
            }
        }
    
        $html .= '</tbody></table>';
    
        // Pagination
        $totalpages = ceil($total / $perpage);
        if ($totalpages > 1) {
            $html .= '<div class="feedback-pagination" style="margin-top: 20px; text-align: right;">';
            for ($i = 0; $i < $totalpages; $i++) {
                $active = ($i == $page) ? 'background: #344767; color: #fff;' : 'background: #f8f9fa; color: #344767;';
                $html .= '<a href="?page=' . $i . '" style="display: inline-block; margin: 0 4px; padding: 6px 14px; border-radius: 4px; text-decoration: none; font-weight: 500; ' . $active . '">' . ($i + 1) . '</a>';
            }
            $html .= '</div>';
        }
    
        return $html;
    }
    


    public function render_student_feedback_summary($page = 0, $perpage = 10) {
        global $USER, $DB;

        $studentid = $USER->id;
         // Pagination
         $page = optional_param('page', 0, PARAM_INT);
         $perpage = 10;
         $offset = $page * $perpage;

        $completions = $DB->get_records_sql("
            SELECT
                fc.id AS completedid,
                c.id AS courseid,
                c.fullname AS coursename,
                f.id AS feedbackid,
                f.name AS feedbackactivity,
                fc.timemodified
            FROM {feedback_completed} fc
            JOIN {feedback} f ON f.id = fc.feedback
            JOIN {course} c ON c.id = f.course
            WHERE fc.userid = ?
            ORDER BY fc.timemodified DESC
            LIMIT $perpage OFFSET $offset
        ", [$studentid]);

        $html = '<h3 style="margin-bottom: 24px; font-weight: 600;">My Feedback</h3>';
        $html .= '<table class="table table-striped" style="background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">';
        $html .= '<thead>
            <tr style="background: #001a47ff;">
                <th style="padding: 16px; color: #ffffff;">Course</th>
                <th style="padding: 16px; color: #ffffff;">Date</th>
                <th style="padding: 16px; color: #ffffff;">Feedback Question</th>
                <th style="padding: 16px; color: #ffffff;">Feedback Answer</th>
            </tr>
        </thead><tbody>';
        $hasrows = false;
        if (empty($completions)) {
            $html .= '<tr><td colspan="4" style="text-align: center; padding: 20px;">You have not submitted any feedback yet.</td></tr>';
        } else {
        foreach ($completions as $comp) {
            $answers = $DB->get_records_sql("
                SELECT fi.name AS question, fv.value AS answer
                FROM {feedback_value} fv
                JOIN {feedback_item} fi ON fi.id = fv.item
                WHERE fv.completed = ?
            ", [$comp->completedid]);

             // Format the date
             $date = userdate($comp->timemodified, '%B %d, %Y');

             $rowadded = false;
             foreach ($answers as $ans) {
                 if (trim($ans->answer) !== '') {
                     $html .= '<tr>
                         <td style="padding: 14px;">' . format_string($comp->coursename) . '</td>
                         <td style="padding: 14px;">' . $date . '</td>
                         <td style="padding: 14px; font-weight:bold;">' . format_string($ans->question) . '</td>
                         <td style="padding: 14px;">' . format_string($ans->answer) . '</td>
                     </tr>';
                     $hasrows = true;
                     $rowadded = true;
                 }
             }
                // If no answers for this completion, show a row
                if (!$rowadded) {
                    $html .= '<tr>
                        <td style="padding: 14px;">' . format_string($comp->coursename) . '</td>
                        <td style="padding: 14px;">' . $date . '</td>
                        <td colspan="2" style="padding: 14px; text-align:center;"><em>No answers given</em></td>
                    </tr>';
                    $hasrows = true;
                }
                }
            }
        $html .= '</tbody></table>';
         // Pagination
         $totalpages = ceil($total / $perpage);
         if ($totalpages > 1) {
             $html .= '<div class="feedback-pagination" style="margin-top: 20px; text-align: right;">';
             for ($i = 0; $i < $totalpages; $i++) {
                 $active = ($i == $page) ? 'background: #344767; color: #fff;' : 'background: #f8f9fa; color: #344767;';
                 $html .= '<a href="?page=' . $i . '" style="display: inline-block; margin: 0 4px; padding: 6px 14px; border-radius: 4px; text-decoration: none; font-weight: 500; ' . $active . '">' . ($i + 1) . '</a>';
             }
             $html .= '</div>';
         }
        return $html;
    }
    public function get_courses_for_filter() {
        global $USER, $DB;
        // Get all courses the user is enrolled in
        $courses = enrol_get_users_courses($USER->id, true, 'id, fullname');
        return $courses;
    }
  
    public function render_student_assignments($courseid = 0, $search = '') {
        global $USER, $DB, $OUTPUT;

        // Get all courses the student is enrolled in
        $courses = enrol_get_users_courses($USER->id, true, 'id, fullname');

        // If a course is selected, filter to just that course
        if ($courseid && isset($courses[$courseid])) {
            $courses = [$courseid => $courses[$courseid]];
        }

        // Prepare HTML
        $html = '<table class="table" style="width:100%;margin-bottom:24px;">';
        $html .= '<thead>
            <tr style="background: #001a47ff;">
                <th style="padding: 16px;color: #ffffff;">Assignment Name</th>
                <th style="padding: 16px;color: #ffffff;">Grade</th>
                <th style="padding: 16px;color: #ffffff;">Actions</th>
            </tr>
        </thead><tbody>';

        $hasassignments = false;
        $search = trim(core_text::strtolower($search));

        foreach ($courses as $course) {
            // If searching, skip courses that don't match the search term
            if ($search && strpos(core_text::strtolower($course->fullname), $search) === false) {
                // But only skip if no assignment in this course matches either
                $assigns = $DB->get_records('assign', ['course' => $course->id]);
                $found = false;
                foreach ($assigns as $assign) {
                    if (strpos(core_text::strtolower($assign->name), $search) !== false) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) continue;
            } else {
                $assigns = $DB->get_records('assign', ['course' => $course->id]);
            }

            foreach ($assigns as $assign) {
                // If searching, skip assignments that don't match (unless course matched)
                if ($search && strpos(core_text::strtolower($course->fullname), $search) === false
                    && strpos(core_text::strtolower($assign->name), $search) === false) {
                    continue;
                }

                $hasassignments = true;

                // Get max grade
                $gradeitem = $DB->get_record('grade_items', [
                    'iteminstance' => $assign->id,
                    'itemmodule' => 'assign',
                    'courseid' => $course->id
                ]);
                $maxgrade = $gradeitem ? (float)$gradeitem->grademax : 0;
                $maxgrade_str = rtrim(rtrim(number_format($maxgrade, 2, '.', ''), '0'), '.');

                // Get student's grade
                $grade = '-';
                if ($gradeitem) {
                    $grade_grade = $DB->get_record('grade_grades', [
                        'itemid' => $gradeitem->id,
                        'userid' => $USER->id
                    ]);
                    if ($grade_grade && is_numeric($grade_grade->finalgrade)) {
                        $earned = rtrim(rtrim(number_format($grade_grade->finalgrade, 2, '.', ''), '0'), '.');
                        $grade = $earned . ' / ' . $maxgrade_str;
                    } else {
                        $grade = '0 / ' . $maxgrade_str;
                    }
                }

                // Action URLs
                $cm = get_coursemodule_from_instance('assign', $assign->id, $course->id);
                $editurl = new \moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'editsubmission']);

                $html .= '<tr style="background: #fff;">';
                $html .= '<td style="padding: 16px;">
                            <strong>' . format_string($assign->name) . '</strong><br>
                            <span style="color:#888;">Course: <span style="color:#000;">' . format_string($course->fullname) . '</span></span>
                          </td>';
                $html .= '<td style="padding: 16px;">' . $grade . '</td>';
                $html .= '<td style="padding: 16px;">
                            <a href="' . $editurl . '" class="btn" style="background:#ebebfcff;color:#413eedff;margin-bottom:6px;display:inline-block;"><i class="fa fa-edit"></i></a><br>
                          </td>';
                $html .= '</tr>';
            }
        }

        if (!$hasassignments) {
            if ($search !== '') {
                $html .= '<tr><td colspan="4" style="text-align:center;padding:24px;">No search results found.</td></tr>';
            } else {
                $html .= '<tr><td colspan="4" style="text-align:center;padding:24px;">No assignments found.</td></tr>';
            }
        }

        $html .= '</tbody></table>';
        return $html;
    }

    public function render_teacher_assignments($courseid = 0, $search = '') {
        global $USER, $DB, $OUTPUT;

        // Get all courses the teacher is enrolled in
        $courses = enrol_get_users_courses($USER->id, true, 'id, fullname');

        // If a course is selected, filter to just that course
        if ($courseid && isset($courses[$courseid])) {
            $courses = [$courseid => $courses[$courseid]];
        }

        // Prepare HTML
        $html = '<table class="table" style="width:100%;margin-bottom:24px;">';
        $html .= '<thead>
            <tr style="background: #001a47ff;">
                <th style="padding: 16px;color: #ffffff;">Assignment Name</th>
                <th style="padding: 16px;color: #ffffff;">Student name</th>
                <th style="padding: 16px;color: #ffffff;">Submitted</th>
                <th style="padding: 16px;color: #ffffff;">Grade</th>
                <th style="padding: 16px;color: #ffffff;">Submission Due Date</th>
                <th style="padding: 16px;color: #ffffff;">Action</th>
            </tr>
        </thead><tbody>';

        $hasassignments = false;
        $search = trim(core_text::strtolower($search));

        foreach ($courses as $course) {
            // If searching, skip courses that don't match the search term
            if ($search && strpos(core_text::strtolower($course->fullname), $search) === false) {
                // But only skip if no assignment in this course matches either
                $assigns = $DB->get_records('assign', ['course' => $course->id]);
                $found = false;
                foreach ($assigns as $assign) {
                    if (strpos(core_text::strtolower($assign->name), $search) !== false) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) continue;
            } else {
                $assigns = $DB->get_records('assign', ['course' => $course->id]);
            }

            foreach ($assigns as $assign) {
                // If searching, skip assignments that don't match (unless course matched)
                if ($search && strpos(core_text::strtolower($course->fullname), $search) === false
                    && strpos(core_text::strtolower($assign->name), $search) === false) {
                    continue;
                }

                $hasassignments = true;

                // Get submissions count
                $submissions = $DB->get_records('assign_submission', [
                    'assignment' => $assign->id,
                    'status' => 'submitted'
                ]);
                $submitted = count($submissions) > 0 ? 'Yes' : 'No';
                // Get student names for submissions
                $submittedby = '-';
                if (!empty($submissions)) {
                    $userids = array_map(function($s) { return $s->userid; }, $submissions);
                    list($in_sql, $in_params) = $DB->get_in_or_equal($userids);
                    $users = $DB->get_records_select('user', 'id ' . $in_sql, $in_params, '', 'id, firstname, lastname');
                    $names = array();
                    foreach ($userids as $uid) {
                        if (isset($users[$uid])) {
                            $names[] = fullname($users[$uid]);
                        }
                    }
                    $submittedby = implode(', ', $names);
                }

                // Get average grade (for all submissions)
                $gradeitem = $DB->get_record('grade_items', [
                    'iteminstance' => $assign->id,
                    'itemmodule' => 'assign',
                    'courseid' => $course->id
                ]);
                $grade = '-';
                if ($gradeitem) {
                    $grades = $DB->get_records('grade_grades', [
                        'itemid' => $gradeitem->id
                    ]);
                    $total = 0; $count = 0;
                    foreach ($grades as $g) {
                        if (is_numeric($g->finalgrade)) {
                            $total += $g->finalgrade;
                            $count++;
                        }
                    }
                    $maxgrade = $gradeitem ? (float)$gradeitem->grademax : 0;
                    if ($count) {
                        $grade = round($total / $count, 2) . ' / ' . $maxgrade;
                    } else {
                        $grade = 'Not yet graded';
                    }
                }

                // Get due date
                $duedate = !empty($assign->duedate) ? userdate($assign->duedate, get_string('strftimedatetime', 'langconfig')) : '-';

                // Action URL
                $cm = get_coursemodule_from_instance('assign', $assign->id, $course->id);
                $viewurl = new \moodle_url('/mod/assign/view.php', ['id' => $cm->id]);

                $html .= '<tr>';
                $html .= '<td style="padding: 16px;">
                            <strong>' . format_string($assign->name) . '</strong><br>
                            <span style="color:#888;">Course: <span style="color:#000;">' . format_string($course->fullname) . '</span></span>
                          </td>';
                $html .= '<td style="padding: 16px;">' . $submittedby . '</td>';              
                $html .= '<td style="padding: 16px;">' . $submitted . '</td>';
                $html .= '<td style="padding: 16px;">' . $grade . '</td>';
                $html .= '<td style="padding: 16px;">' . $duedate . '</td>';
                $html .= '<td style="padding: 16px;">
                            <a href="' . $viewurl . '" class="btn" style="background: #ebebfcff;display: inline-block;border: none;border-radius: 8px;font-weight: 600;padding: 0.4em 1.2em;">
                                <i class="fa fa-eye view-button" style="color: #413eedff !important;"></i>
                            </a>
                          </td>';
                $html .= '</tr>';
            }
        }

        if (!$hasassignments) {
            if ($search !== '') {
                $html .= '<tr><td colspan="4" style="text-align:center;padding:24px;">No search results found.</td></tr>';
            } else {
                $html .= '<tr><td colspan="4" style="text-align:center;padding:24px;">No assignments found.</td></tr>';
            }
        }

        $html .= '</tbody></table>';
        return $html;
    }

   
}
