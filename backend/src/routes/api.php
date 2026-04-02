<?php

use App\Controllers\VehiculeController;
use App\Controllers\ReservationController;
use App\Controllers\LocationController;
use App\Controllers\ContactController;

// Parse l'URL pour obtenir la route
$request_method = $_SERVER['REQUEST_METHOD'];
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base_path = '/location_voitures/backend/public';
$route = str_replace($base_path, '', $request_uri);
$route = trim($route, '/');

// Routes VEHICULES
if (preg_match('/^api\/vehicules(?:\/(\d+))?$/', $route, $matches)) {
    $id = $matches[1] ?? null;
    $controller = new VehiculeController();

    if ($request_method === 'GET' && !$id) {
        $controller->index();
    } elseif ($request_method === 'GET' && $id) {
        $controller->show($id);
    } elseif ($request_method === 'POST') {
        $controller->store();
    } elseif ($request_method === 'PUT' && $id) {
        $controller->update($id);
    } elseif ($request_method === 'DELETE' && $id) {
        $controller->delete($id);
    }
}

// Routes RESERVATIONS
if (preg_match('/^api\/reservations(?:\/(\d+))?$/', $route, $matches)) {
    $id = $matches[1] ?? null;
    $controller = new ReservationController();

    if ($request_method === 'GET' && !$id) {
        $controller->index();
    } elseif ($request_method === 'POST') {
        $controller->store();
    }
}

// Routes LOCATIONS
if (preg_match('/^api\/louer(?:\/(\d+))?$/', $route, $matches)) {
    $id = $matches[1] ?? null;
    $controller = new LocationController();

    if ($request_method === 'GET' && !$id) {
        $controller->index();
    } elseif ($request_method === 'POST') {
        $controller->store();
    }
}

// Routes CONTACT
if (preg_match('/^api\/contact(?:\/(\d+))?$/', $route, $matches)) {
    $id = $matches[1] ?? null;
    $controller = new ContactController();

    if ($request_method === 'GET' && !$id) {
        $controller->index();
    } elseif ($request_method === 'POST') {
        $controller->store();
    }
}

// Health check
if ($route === 'health') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'OK',
        'timestamp' => date('c')
    ]);
    exit;
}
