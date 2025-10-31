<?php
defined('MOODLE_INTERNAL') || die();

// Plugin general strings
$string['pluginname'] = 'AI Question Generator';
$string['modulename'] = 'AI Question Generator';
$string['modulenameplural'] = 'AI Question Generators';

// Settings page strings
$string['fastapi_endpoint'] = 'FastAPI Endpoint';
$string['fastapi_endpoint_desc'] = 'Enter the URL of your FastAPI endpoint for question generation';
$string['api_key'] = 'API Key';
$string['api_key_desc'] = 'Enter the API key for authentication with the FastAPI service';

// Button and UI strings
$string['generate_question'] = 'Generate AI Question';
$string['generating'] = 'Generating...';
$string['question_generated'] = 'Question Generated';
$string['save_question'] = 'Save Question';
$string['close'] = 'Close';

// Error messages
$string['error_generating'] = 'Error generating question';
$string['error_api_connection'] = 'Could not connect to AI service';
$string['error_invalid_response'] = 'Invalid response from AI service';
$string['error_missing_config'] = 'FastAPI endpoint or API key not configured';
$string['error_permission'] = 'You do not have permission to generate questions';

// Success messages
$string['question_saved'] = 'Question saved successfully';
$string['generation_success'] = 'Question generated successfully';

// Modal strings
$string['modal_title'] = 'Generated Question';
$string['modal_preview'] = 'Question Preview';
$string['modal_options'] = 'Question Options';

// Filter strings
$string['filter_course'] = 'Course';
$string['filter_category'] = 'Category';
$string['filter_type'] = 'Question Type';
$string['filter_difficulty'] = 'Difficulty Level';

// Question type options
$string['type_multichoice'] = 'Multiple Choice';
$string['type_truefalse'] = 'True/False';
$string['type_essay'] = 'Essay';
$string['type_shortanswer'] = 'Short Answer';

// Difficulty levels
$string['difficulty_easy'] = 'Easy';
$string['difficulty_medium'] = 'Medium';
$string['difficulty_hard'] = 'Hard';

// Capability strings
$string['ai_questions:generate'] = 'Generate AI questions';
$string['ai_questions:manage'] = 'Manage AI question settings';