<?php

namespace App\Helpers;

class Validator
{
    private $errors = [];

    public function validate($data, $rules)
    {
        $this->errors = [];

        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            $this->_applyRules($field, $value, $rule);
        }

        return empty($this->errors);
    }

    private function _applyRules($field, $value, $rules)
    {
        $rulesArray = explode('|', $rules);

        foreach ($rulesArray as $rule) {
            $this->_applyRule($field, $value, trim($rule));
        }
    }

    private function _applyRule($field, $value, $rule)
    {
        if (str_contains($rule, ':')) {
            [$ruleName, $ruleParam] = explode(':', $rule, 2);
        } else {
            $ruleName = $rule;
            $ruleParam = null;
        }

        match ($ruleName) {
            'required' => $this->_required($field, $value),
            'email' => $this->_email($field, $value),
            'min' => $this->_min($field, $value, $ruleParam),
            'max' => $this->_max($field, $value, $ruleParam),
            'numeric' => $this->_numeric($field, $value),
            'string' => $this->_string($field, $value),
            'date' => $this->_date($field, $value),
            'phone' => $this->_phone($field, $value),
            'unique' => $this->_unique($field, $value, $ruleParam),
            default => null
        };
    }

    private function _required($field, $value)
    {
        if (empty($value) && $value !== '0') {
            $this->errors[$field][] = ucfirst($field) . ' es requerido';
        }
    }

    private function _email($field, $value)
    {
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = ucfirst($field) . ' debe ser un email válido';
        }
    }

    private function _min($field, $value, $min)
    {
        if (!empty($value) && strlen($value) < $min) {
            $this->errors[$field][] = ucfirst($field) . ' debe tener mínimo ' . $min . ' caracteres';
        }
    }

    private function _max($field, $value, $max)
    {
        if (!empty($value) && strlen($value) > $max) {
            $this->errors[$field][] = ucfirst($field) . ' debe tener máximo ' . $max . ' caracteres';
        }
    }

    private function _numeric($field, $value)
    {
        if (!empty($value) && !is_numeric($value)) {
            $this->errors[$field][] = ucfirst($field) . ' debe ser numérico';
        }
    }

    private function _string($field, $value)
    {
        if (!empty($value) && !is_string($value)) {
            $this->errors[$field][] = ucfirst($field) . ' debe ser texto';
        }
    }

    private function _date($field, $value)
    {
        if (!empty($value)) {
            $d = \DateTime::createFromFormat('Y-m-d', $value);
            if (!$d || $d->format('Y-m-d') !== $value) {
                $this->errors[$field][] = ucfirst($field) . ' debe ser una fecha válida (Y-m-d)';
            }
        }
    }

    private function _phone($field, $value)
    {
        if (!empty($value)) {
            $cleaned = preg_replace('/[^0-9+\-\s]/', '', $value);
            if (!preg_match('/^[+]?[\d\s\-()]{7,}$/', $cleaned)) {
                $this->errors[$field][] = ucfirst($field) . ' debe ser un teléfono válido';
            }
        }
    }

    private function _unique($field, $value, $table)
    {
        if (!empty($value)) {
            $db = new Database();
            $conn = $db->connect();
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM {$table} WHERE {$field} = ?");
            $stmt->execute([$value]);
            $result = $stmt->fetch();

            if ($result['count'] > 0) {
                $this->errors[$field][] = ucfirst($field) . ' ya existe';
            }
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function hasError($field)
    {
        return isset($this->errors[$field]);
    }

    public function getError($field)
    {
        return $this->errors[$field] ?? null;
    }
}
