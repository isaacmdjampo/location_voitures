<?php

namespace App\Exceptions;

class ApiException extends \Exception
{
    protected $status = 400;

    public function __construct($message = '', $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public function getStatus()
    {
        return $this->status;
    }
}
