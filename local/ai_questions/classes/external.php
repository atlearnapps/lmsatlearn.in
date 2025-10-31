<?php
namespace local_ai_questions;
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

class external extends \external_api {
    
    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function generate_question_parameters() {
        return new \external_function_parameters(
            array(
                'courseId' => new \external_value(PARAM_INT, 'The course ID'),
                'filters' => new \external_multiple_structure(
                    new \external_single_structure(
                        array(
                            'name' => new \external_value(PARAM_TEXT, 'Filter name'),
                            'value' => new \external_value(PARAM_TEXT, 'Filter value')
                        )
                    ),
                    'Array of filters',
                    VALUE_DEFAULT,
                    array()
                )
            )
        );
    }

    /**
     * Generate question implementation
     * @param int $courseId The course ID
     * @param array $filters Array of filters
     * @return array
     */
    public static function generate_question() {
        global $CFG, $DB;

        // Enable debugging
        $CFG->debug = DEBUG_DEVELOPER;
        $CFG->debugdisplay = 1;

        try {
            // Validate parameters
          

            // Get FastAPI settings
            $fastapi_url = get_config('local_ai_questions', 'fastapi_endpoint');
            $api_key = get_config('local_ai_questions', 'api_key');

            if (empty($fastapi_url) || empty($api_key)) {
                throw new \moodle_exception('error_missing_config', 'local_ai_questions');
            }

            // Get course content
        

            // Debug r
          // Initialize cURL
            $ch = curl_init($fastapi_url);
            
            // Set cURL options
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => '{
                "job_description": "SEO Excecutive",
                "num_questions": 5,
                "num_tasks": 3,
                "model": "llama-3.2-90b-vision-preview",
                "question_type": "multichoice"
                }',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $api_key
                ),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => false // Only for development
            ));

            // Execute cURL request
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            // Debug response
            debugging('FastAPI Response Code: ' . $http_code);
            debugging('FastAPI Response: ' . $response);

            if (curl_errno($ch)) {
                debugging('cURL Error: ' . curl_error($ch));
                throw new \moodle_exception('error_api_connection', 'local_ai_questions');
            }

            curl_close($ch);

            if ($http_code !== 200) {
                throw new \moodle_exception('error_api_response', 'local_ai_questions');
            }

            $decoded_response = json_decode($response, true);

            if (!$decoded_response) {
                debugging('JSON Decode Error: ' . json_last_error_msg());
                throw new \moodle_exception('error_invalid_json', 'local_ai_questions');
            }

            // Return the response
            return array(
                'status' => 'success',
                'question' => array(
                    'text' => $decoded_response['question'],
                    'type' => 'multichoice',
                    'options' => $decoded_response['options'],
                    'correct_answer' => $decoded_response['correct_answer']
                )
            );

        } catch (\Exception $e) {
            debugging('Exception: ' . $e->getMessage());
            return array(
                'status' => 'error',
                'question' => array(
                    'text' => $e->getMessage(),
                    'type' => 'multichoice',
                    'options' => array(),
                    'correct_answer' => ''
                )
            );
        }
    }

    /**
     * Returns description of method result value
     * @return external_description
     */
    public static function generate_question_returns() {
        return new \external_single_structure(
            array(
                'status' => new \external_value(PARAM_TEXT, 'Status of the request'),
                'question' => new \external_single_structure(
                    array(
                        'text' => new \external_value(PARAM_RAW, 'The question text'),
                        'type' => new \external_value(PARAM_TEXT, 'Question type'),
                        'options' => new \external_multiple_structure(
                            new \external_value(PARAM_TEXT, 'Answer option'),
                            'Array of answer options',
                            VALUE_DEFAULT,
                            array()
                        ),
                        'correct_answer' => new \external_value(PARAM_RAW, 'The correct answer', VALUE_DEFAULT, '')
                    )
                )
            )
        );
    }
}