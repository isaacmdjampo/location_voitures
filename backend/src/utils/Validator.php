<?php

namespace App\Utils;

class Validator
{
    private $errors = [];

    public function validate($data, $rules)
    {
        foreach ($rules as $field => $rule) {
            $this->validateField($data, $field, $rule);
        }
        return empty($this->errors);
    }

    private function validateField($data, $field, $rules)
    {
        $value = $data[$field] ?? null;
        $rule_array = explode('|', $rules);

        foreach ($rule_array as $rule) {
            $this->checkRule($field, $value, trim($rule));
        }
    }

    private function checkRule($field, $value, $rule)
    {
        if ($rule === 'required' && empty($value)) {
            $this->addError($field, "$field est requis");
        }

        if ($rule === 'email' && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "$field doit être une adresse email valide");
        }

        if (strpos($rule, 'min:') === 0) {
            $min = intval(substr($rule, 4));
            if (!empty($value) && strlen($value) < $min) {
                $this->addError($field, "$field doit avoir minimum $min caractères");
            }
        }

        if (strpos($rule, 'max:') === 0) {
            $max = intval(substr($rule, 4));
            if (!empty($value) && strlen($value) > $max) {
                $this->addError($field, "$field ne doit pas dépasser $max caractères");
            }
        }

        if ($rule === 'numeric' && !empty($value) && !is_numeric($value)) {
            $this->addError($field, "$field doit être un nombre");
        }

        if ($rule === 'date' && !empty($value) && !strtotime($value)) {
            $this->addError($field, "$field doit être une date valide");
        }
    }

    public function addError($field, $message)
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function hasErrors()
    {
        return !empty($this->errors);
    }
}
