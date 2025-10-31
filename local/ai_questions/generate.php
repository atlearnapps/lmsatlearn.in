<?php
require_once('../../config.php');
require_login();

$raw_data = file_get_contents('php://input');
$data = json_decode($raw_data);

// FastAPI endpoint configuration
$fastapi_url = get_config('local_ai_questions', 'fastapi_endpoint');
$api_key = get_config('local_ai_questions', 'api_key');

// Initialize cURL session
$ch = curl_init($fastapi_url);

// Set cURL options
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $raw_data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/json',
    'Authorization: Bearer ' . $api_key
));

// Execute cURL request
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Send response back to client
header('Content-Type: application/json');
echo $response;