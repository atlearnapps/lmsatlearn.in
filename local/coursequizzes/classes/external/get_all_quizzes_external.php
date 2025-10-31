<?php
namespace local_coursequizzes\external;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_single_structure;
use external_multiple_structure;
use external_value;
use context_system;

class get_all_quizzes_external extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([]);
    }

    public static function execute() {
        global $DB;

        $quizzes = $DB->get_records_sql("
            SELECT q.id AS quizid, q.course AS courseid, q.name, q.intro, q.timeopen, q.timeclose, c.fullname AS coursename
            FROM {quiz} q
            JOIN {course} c ON q.course = c.id
        ");

        $result = [];
        foreach ($quizzes as $quiz) {
            $result[] = [
                'quizid' => $quiz->quizid,
                'courseid' => $quiz->courseid,
                'coursename' => $quiz->coursename,
                'name' => $quiz->name,
                'intro' => format_text($quiz->intro),
                'timeopen' => $quiz->timeopen,
                'timeclose' => $quiz->timeclose,
            ];
        }

        return $result;
    }

    public static function execute_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'quizid' => new external_value(PARAM_INT, 'Quiz ID'),
                'courseid' => new external_value(PARAM_INT, 'Course ID'),
                'coursename' => new external_value(PARAM_TEXT, 'Course name'),
                'name' => new external_value(PARAM_TEXT, 'Quiz name'),
                'intro' => new external_value(PARAM_RAW, 'Quiz description'),
                'timeopen' => new external_value(PARAM_INT, 'Opening time'),
                'timeclose' => new external_value(PARAM_INT, 'Closing time'),
            ])
        );
    }
}
