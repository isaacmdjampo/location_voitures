<?php

namespace App\Middlewares;

class CorsMiddleware
{
    public static function handle()
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $allowed_origins = $config['cors']['allowed_origins'];
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if (in_array($origin, $allowed_origins)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Methods: ' . implode(', ', $config['cors']['allowed_methods']));
            header('Access-Control-Allow-Headers: ' . implode(', ', $config['cors']['allowed_headers']));
            header('Access-Control-Allow-Credentials: true');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}
