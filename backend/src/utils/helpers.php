<?php

// Helpers utiles
function env($key, $default = null)
{
    return getenv($key) ?: $default;
}

function config($key, $default = null)
{
    $config = require dirname(__FILE__, 3) . '/config/app.php';
    $keys = explode('.', $key);
    $value = $config;
    
    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }
    
    return $value;
}

function json_response($data, $status = 200)
{
    header('Content-Type: application/json');
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function get_json_input()
{
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

function log_error($message, $context = [])
{
    $log_file = dirname(__FILE__, 3) . '/logs/error.log';
    $message = '[' . date('Y-m-d H:i:s') . '] ' . $message . ' ' . json_encode($context) . "\n";
    error_log($message, 3, $log_file);
}
