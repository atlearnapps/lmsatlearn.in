<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ai_questions', get_string('pluginname', 'local_ai_questions'));
    $ADMIN->add('localplugins', $settings);

    $settings->add(new admin_setting_configtext(
        'local_ai_questions/fastapi_endpoint',
        get_string('fastapi_endpoint', 'local_ai_questions'),
        get_string('fastapi_endpoint_desc', 'local_ai_questions'),
        'https://apps.akratech.in:8874/digital/generate_questions/',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_ai_questions/api_key',
        get_string('api_key', 'local_ai_questions'),
        get_string('api_key_desc', 'local_ai_questions'),
        '',
        PARAM_TEXT
    ));
}