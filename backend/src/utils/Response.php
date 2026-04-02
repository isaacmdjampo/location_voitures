<?php

namespace App\Utils;

class Response
{
    public static function success($data = null, $message = 'Success', $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('c')
        ]);
        exit;
    }

    public static function error($message = 'Error', $status = 400, $errors = null)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        
        $response = [
            'success' => false,
            'message' => $message,
            'timestamp' => date('c')
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        echo json_encode($response);
        exit;
    }

    public static function created($data, $message = 'Created')
    {
        self::success($data, $message, 201);
    }

    public static function notFound($message = 'Not Found')
    {
        self::error($message, 404);
    }

    public static function unauthorized($message = 'Unauthorized')
    {
        self::error($message, 401);
    }

    public static function badRequest($message = 'Bad Request', $errors = null)
    {
        self::error($message, 400, $errors);
    }
}
