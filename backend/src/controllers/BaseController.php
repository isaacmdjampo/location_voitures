<?php

namespace App\Controllers;

use App\Utils\Response;

abstract class BaseController
{
    protected $input = [];

    public function __construct()
    {
        $this->input = $this->getJsonInput();
    }

    protected function getJsonInput()
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    protected function getParam($key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    protected function postParam($key, $default = null)
    {
        return $this->input[$key] ?? $default;
    }

    protected function success($data = null, $message = 'Success', $status = 200)
    {
        Response::success($data, $message, $status);
    }

    protected function created($data, $message = 'Created')
    {
        Response::created($data, $message);
    }

    protected function error($message = 'Error', $status = 400, $errors = null)
    {
        Response::error($message, $status, $errors);
    }

    protected function notFound($message = 'Not Found')
    {
        Response::notFound($message);
    }

    protected function badRequest($message = 'Bad Request', $errors = null)
    {
        Response::badRequest($message, $errors);
    }
}
