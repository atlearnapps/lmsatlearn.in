<?php
defined('MOODLE_INTERNAL') || die();

$functions = array(
    'local_ai_questions_generate' => array(         
        'classname'     => 'local_ai_questions\external',  
        'methodname'    => 'generate_question',
        'classpath'     => 'local/ai_questions/classes/external.php',
        'description'   => 'Generates AI questions',
        'type'          => 'write',
        'ajax'          => true,
        'loginrequired' => true,
    )
);

$services = array(
    'AI Questions' => array(
        'functions' => array('local_ai_questions_generate'),
        'restrictedusers' => 0,
        'enabled' => 1,
    )
);