<?php
namespace local_feedbackapi\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_multiple_structure;
use external_single_structure;
use external_value;

class get_course_feedback extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    public static function execute($courseid) {
        global $DB, $USER;

        self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);

        require_login($courseid);
        $context = \context_course::instance($courseid);
        self::validate_context($context);

        $modinfo = get_fast_modinfo($courseid);
        $feedbacks = [];
        
        foreach ($modinfo->get_instances_of('feedback') as $cm) {
            if (!$cm->uservisible) {
                continue;
            }

            $feedback = $DB->get_record('feedback', ['id' => $cm->instance], '*', MUST_EXIST);
            $responses = [];

            $completed = $DB->get_records('feedback_completed', ['feedback' => $feedback->id]);
            foreach ($completed as $entry) {
                $user = \core_user::get_user($entry->userid);
                $usercontext = \context_user::instance($user->id);

                if (!empty($user->picture)) {
                    $profileimgurl = \moodle_url::make_pluginfile_url(
                        $usercontext->id, 'user', 'icon', null, '/', 'f2'
                    )->out(false);
                } else {
                    $profileimgurl = (new \moodle_url('/pix/u/f2.png'))->out(false);
                }
                $feedbacktime = $entry->timemodified;

                $answers = $DB->get_records('feedback_value', ['completed' => $entry->id]);
                $answerdata = [];

                foreach ($answers as $answer) {
                    $item = $DB->get_record('feedback_item', ['id' => $answer->item]);
                    $answerdata[] = [
                        'question' => format_string($item->name),
                        'value' => format_string($answer->value),
                    ];
                }

                $responses[] = [
                    'userid' => $user->id,
                    'fullname' => fullname($user),
                    'profileimage' => $profileimgurl,
                    'feedbacktime' => $feedbacktime,
                    'answers' => $answerdata
                ];
            }

            $feedbacks[] = [
                'feedbackid' => $feedback->id,
                'name' => $feedback->name,
                'responses' => $responses
            ];
        }

        return ['feedbacks' => $feedbacks];
    }

    public static function execute_returns() {
        return new external_single_structure([
            'feedbacks' => new external_multiple_structure(
                new external_single_structure([
                    'feedbackid' => new external_value(PARAM_INT, 'Feedback ID'),
                    'name' => new external_value(PARAM_TEXT, 'Feedback activity name'),
                    'responses' => new external_multiple_structure(
                        new external_single_structure([
                            'userid' => new external_value(PARAM_INT, 'User ID'),
                            'fullname' => new external_value(PARAM_TEXT, 'User full name'),
                            'profileimage' => new external_value(PARAM_URL, 'User profile image URL'),
                            'feedbacktime' => new external_value(PARAM_INT, 'Feedback completion time (timestamp)'),
                            'answers' => new external_multiple_structure(
                                new external_single_structure([
                                    'question' => new external_value(PARAM_TEXT, 'Question text'),
                                    'value' => new external_value(PARAM_RAW, 'Answer value'),
                                ])
                            )
                        ])
                    )
                ])
            )
        ]);
    }
}
