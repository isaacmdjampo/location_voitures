<?php

// Autoload
require_once dirname(__DIR__) . '/vendor/autoload.php';

// CORS Middleware
\App\Middlewares\CorsMiddleware::handle();

// Routes
require_once dirname(__DIR__) . '/src/routes/api.php';

// 404
http_response_code(404);
header('Content-Type: application/json');
echo json_encode([
    'success' => false,
    'message' => 'Route non trouvée',
    'timestamp' => date('c')
]);
