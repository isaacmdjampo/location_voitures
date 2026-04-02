<?php

namespace App\Exceptions;

class ValidationException extends ApiException
{
    protected $errors = [];
    protected $status = 422;

    public function __construct($message = 'Validation failed', $errors = [])
    {
        parent::__construct($message, 422);
        $this->errors = $errors;
    }

    public function getErrors()
    {
        return $this->errors;
    }
}
