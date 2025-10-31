<?php
$functions = [
    'local_coursequizzes_get_all_quizzes' => [
        'classname'   => 'local_coursequizzes\external\get_all_quizzes_external',
        'methodname'  => 'execute',
        'description' => 'Get all quizzes from all courses (no enrollment required)',
        'type'        => 'read',
        'ajax'        => true,
    ],
];
