<?php

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/externallib.php");
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/user/lib.php');

use core_course\external\course_summary_exporter;
use external_api;
use external_function_parameters;
use external_single_structure;
use external_multiple_structure;
use external_value;
use external_format_value;

class get_courses_external extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([]);
    }

    public static function execute() {
        global $OUTPUT, $DB, $CFG;
    
        $sql = "SELECT c.id, c.fullname, c.shortname,c.summary, c.startdate, c.enddate, 
                   c.category, cc.name AS categoryname, c.timecreated,c.timemodified,
                   u.id AS creatorid, u.firstname AS creatorfirstname, 
                   u.lastname AS creatorlastname, u.picture, u.imagealt ,u.description AS creatordescription, u.phone1 AS creatorphone
            FROM {course} c
            JOIN {course_categories} cc ON cc.id = c.category
            JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = 50
            JOIN {role_assignments} ra ON ra.contextid = ctx.id
            JOIN {role} r ON r.id = ra.roleid AND r.shortname = 'editingteacher'
            JOIN {user} u ON u.id = ra.userid
            WHERE c.visible = 1";
    
        $courses = $DB->get_records_sql($sql);
        $default_profile_image = new moodle_url('/pix/u/f1.png');
    
        // Function to get sequential course image from local folder
        $imageCounter = 0;
        $getSequentialCourseImage = function() use ($CFG, &$imageCounter) {
            $imageDir = $CFG->dirroot . '/local/courseapi/courseimage/';
            if (!is_dir($imageDir)) {
                return null;
            }
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            $images = [];
            
            foreach (scandir($imageDir) as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (in_array($extension, $allowedExtensions)) {
                    $images[] = $file;
                }
            }
            
            if (empty($images)) {
                return null;
            }
            
            // Sort images alphabetically for consistent order
            sort($images);
            
            // Get image by counter position, loop back to start if counter exceeds array size
            $imageIndex = $imageCounter % count($images);
            $selectedImage = $images[$imageIndex];
            
            // Increment counter for next course
            $imageCounter++;
            
            return $CFG->wwwroot . '/local/courseapi/courseimage/' . $selectedImage;
        };
    
        $result = [];
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            $enrolurl = $CFG->wwwroot . '/enrol/index.php?id=' . $course->id;
    
            $courseimage = \core_course\external\course_summary_exporter::get_course_image($course);
            if (empty($courseimage)) {
                // Try to get sequential image from local folder
                $sequentialImage = $getSequentialCourseImage();
                if ($sequentialImage) {
                    $courseimage = $sequentialImage;
                }
            }
    
            $user_context = context_user::instance($course->creatorid);
            if ($course->picture > 0) {
                $profileimgurl = moodle_url::make_pluginfile_url(
                    $user_context->id, 'user', 'icon', 'alpha', '/', 'f20'
                )->out(false) . '?rev=' . $course->picture;
            } else {
                $profileimgurl = $default_profile_image->out(false);
            }
    
            $enrols = $DB->get_records('enrol', ['courseid' => $course->id]);
            $paymentinfo = [
                'type' => 'none',
                'amount' => '0.00',
                'currency' => ''
            ];
            foreach ($enrols as $enrol) {
                if (in_array($enrol->enrol, ['fee', 'razorpay', 'stripe'])) {
                    $paymentinfo = [
                        'type' => $enrol->enrol,
                        'amount' => format_float($enrol->cost, 2),
                        'currency' => $enrol->currency
                    ];
                    break;
                }
            }
    
            $hasquiz = $DB->record_exists_sql("
                SELECT 1
                FROM {course_modules} cm
                JOIN {modules} m ON m.id = cm.module
                WHERE cm.course = ? AND m.name = 'quiz'
            ", [$course->id]) ? 'yes' : 'no';
    
            // Lesson count and total duration
            $lesson_module = $DB->get_record('modules', ['name' => 'lesson'], '*', IGNORE_MISSING);
            $lessoncount = 0;
            $lessonduration = 0;
            if ($lesson_module) {
                $lessoncount = $DB->count_records('lesson', ['course' => $course->id]);
                $lessons = $DB->get_records('lesson', ['course' => $course->id]);
                foreach ($lessons as $lesson) {
                    if (!empty($lesson->timelimit) && $lesson->timelimit > 0) {
                        $lessonduration += $lesson->timelimit;
                    }
                }
            }
    
           // Check if 'customcert' module exists and course has at least one visible certificate activity
            $hascertificate = 'no';
            $certificate_module = $DB->get_record('modules', ['name' => 'certificatebeautiful', 'visible' => 1], '*', IGNORE_MISSING);
            if ($certificate_module) {
                $hascertificate = $DB->record_exists('course_modules', [
                    'course' => $course->id,
                    'module' => $certificate_module->id,
                    'visible' => 1
                ]) ? 'yes' : 'no';
            }
    
            // Quiz total time limit (sum of all quizzes' timelimit values)
            $quiztimelimit = 0;
            $quizzes = $DB->get_records('quiz', ['course' => $course->id]);
            foreach ($quizzes as $quiz) {
                if (!empty($quiz->timelimit) && $quiz->timelimit > 0) {
                    $quiztimelimit += $quiz->timelimit;
                }
            }
    
            // Fetch course tags
            $firsttag = '';
            if (class_exists('core_tag_tag')) {
                // Get tags sorted by the order they were added to the course.
                $tags = core_tag_tag::get_item_tags('core', 'course', $course->id, 'ti.ordering ASC');
                if (!empty($tags)) {
                    // Get the raw name of the first tag.
                    $firsttag = reset($tags)->rawname;
                }
            } else if (function_exists('tag_get_tags')) {
                // Fallback for older Moodle versions. Sorting by insertion order is not easily supported here.
                $tags = tag_get_tags('course', $course->id);
                if (!empty($tags)) {
                    // Get the raw name of the first tag.
                    $firsttag = reset($tags)->rawname;
                }
            }
    
            $result[] = [
                'id' => $course->id,
                'fullname' => $course->fullname,
                'shortname' => $course->shortname,
                'categoryname' => $course->categoryname,
                'creatorid' => $course->creatorid,
                'creatorname' => $course->creatorfirstname . ' ' . $course->creatorlastname,
                'creatorimage' => $profileimgurl,
                'creatorbio' => $course->creatordescription,
                'creatorphone' => $course->creatorphone,
                'courseimage' => $courseimage,
                'startdate' =>  $course->startdate,
                'enddate' =>  $course->enddate,
                'timemodified' => $course->timemodified,
                'summary' => $course->summary,
                'paymentinfo' => $paymentinfo,
                'hasquiz' => $hasquiz,
                'hascertificate' => $hascertificate,
                'enrolurl' => $enrolurl,
                'lessoncount' => $lessoncount,
                'lessonduration' => $lessonduration,
                'quiztimelimit' => $quiztimelimit,
                'tags' => $firsttag,
            ];
        }
    
        return $result;
    }
    public static function execute_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Course ID'),
                'fullname' => new external_value(PARAM_TEXT, 'Course Full Name'),
                'shortname' => new external_value(PARAM_TEXT, 'Course Short Name'),
                'categoryname' => new external_value(PARAM_TEXT, 'Category Name'),
                'creatorid' => new external_value(PARAM_INT, 'Creator ID'),
                'creatorname' => new external_value(PARAM_TEXT, 'Creator Name'),
                'creatorbio' => new external_value(PARAM_RAW, 'Creator Description'),
                'creatorphone' => new external_value(PARAM_TEXT, 'Creator Phone Number'),
                'creatorimage' => new external_value(PARAM_URL, 'Creator Image URL'),
                'courseimage' => new external_value(PARAM_URL, 'Course Image URL'),
                'startdate' => new external_value(PARAM_TEXT, 'Start Date'),
                'enddate' => new external_value(PARAM_TEXT, 'End Date'),
                'timemodified' => new external_value(PARAM_INT, 'Time Modified (timestamp)'),
                'summary' => new external_value(PARAM_RAW, 'Course Summary/Description'),
                'paymentinfo' => new external_single_structure([
                    'type' => new external_value(PARAM_TEXT, 'Payment type (razorpay/stripe/fee/none)'),
                    'amount' => new external_value(PARAM_TEXT, 'Payment amount'),
                    'currency' => new external_value(PARAM_TEXT, 'Payment currency'),
                ]),
                'hasquiz' => new external_value(PARAM_TEXT, 'Whether course contains quiz: yes/no'),
                'hascertificate' => new external_value(PARAM_TEXT, 'Whether course contains certificate: yes/no'),
                'enrolurl' => new external_value(PARAM_URL, 'Course Enrollment URL'),
                'lessoncount' => new external_value(PARAM_INT, 'Number of lessons in the course'),
                'lessonduration' => new external_value(PARAM_INT, 'Total lesson duration in minutes'),
                'quiztimelimit' => new external_value(PARAM_FLOAT, 'Total quiz time limit in hours'),
                'tags' => new external_value(PARAM_RAW, 'First course tag name'),
            ])
        );
    }
       
}
