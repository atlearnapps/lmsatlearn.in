<?php
namespace local_lessonapi\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_function_parameters;
use external_single_structure;
use external_multiple_structure;
use external_value;
use external_api;

class get_course_lessons extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    public static function execute($courseid) {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);

        $course = get_course($params['courseid']);
        require_login($course);

        $context = \context_course::instance($courseid);
        self::validate_context($context);

        $modinfo = get_fast_modinfo($course);
        $lessons = [];
        $totaldurationall = 0;
        $totalavailabilityduration = 0;

        foreach ($modinfo->get_instances_of('lesson') as $lessoncm) {
            if (!$lessoncm->uservisible) {
                continue;
            }

            $lesson = $DB->get_record('lesson', ['id' => $lessoncm->instance], '*', MUST_EXIST);

            // Calculate lesson duration (assume 60 seconds per page)
            $pages = $DB->get_records('lesson_pages', ['lessonid' => $lesson->id]);
            $lesson_duration = count($pages) * 60;

            $availablefrom = (int) $lesson->available;
            $availableuntil = (int) $lesson->deadline;
            $availabilityduration = 0;

            if ($availablefrom > 0 && $availableuntil > 0 && $availableuntil > $availablefrom) {
                $availabilityduration = $availableuntil - $availablefrom;
            }

            $totaldurationall += $lesson_duration;
            $totalavailabilityduration += $availabilityduration;

            $lessons[] = [
                'id' => $lesson->id,
                'name' => $lesson->name,
                'availablefrom' => $availablefrom,
                'availableuntil' => $availableuntil,
                'availabilityduration' => $availabilityduration,
                'timelimit' => (int) $lesson->timelimit,
            ];
        }

        return [
            'totalavailabilityduration' => $totalavailabilityduration,
            'lessons' => $lessons
        ];
    }

    public static function execute_returns() {
        return new external_single_structure([
            'totalavailabilityduration' => new external_value(PARAM_INT, 'Total availability time of all lessons in seconds'),
            'lessons' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Lesson ID'),
                    'name' => new external_value(PARAM_TEXT, 'Lesson name'),
                    'availablefrom' => new external_value(PARAM_INT, 'Available from timestamp'),
                    'availableuntil' => new external_value(PARAM_INT, 'Available until timestamp'),
                    'availabilityduration' => new external_value(PARAM_INT, 'Availability time in seconds (until - from)'),
                    'timelimit' => new external_value(PARAM_INT, 'Time limit for the lesson in seconds'),
                ])
            )
        ]);
    }
}
