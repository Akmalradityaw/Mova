<?php

namespace Mova\Validation;

class Validator
{
    protected array $data;
    protected array $rules;
    protected array $errors = [];
    protected array $validated = [];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->validate();
    }

    /**
     * Run all validations.
     */
    protected function validate(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = $this->parseRules($ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                [$ruleName, $params] = $this->parseRule($rule);

                // Skip if the rule is 'sometimes' and the field is empty
                if ($ruleName === 'sometimes' && ($value === null || $value === '')) {
                    continue 2; // Skip all rules for this field
                }

                // Skip if the field is nullable and the value is null
                if ($ruleName === 'nullable' && $value === null) {
                    continue 2;
                }

                // Snake_case rule (e.g. alpha_num) → camelCase method (validateAlphaNum)
                $method = 'validate' . str_replace(' ', '', ucwords(str_replace('_', ' ', $ruleName)));

                if (method_exists($this, $method)) {
                    $result = $this->$method($field, $value, $params);
                    if ($result !== true) {
                        $this->errors[$field][] = $result;
                        break; // Stop validating this field after the first error
                    }
                }

                // Store the validated value
                if (!isset($this->errors[$field])) {
                    $this->validated[$field] = $value;
                }
            }
        }
    }

    /**
     * Parse rule string "required|min:3|max:100" → ["required", "min:3", "max:100"].
     */
    protected function parseRules(string $ruleString): array
    {
        return array_filter(explode('|', $ruleString));
    }

    /**
     * Parse single rule "min:3" → ["min", ["3"]].
     */
    protected function parseRule(string $rule): array
    {
        if (str_contains($rule, ':')) {
            [$name, $params] = explode(':', $rule, 2);
            return [$name, explode(',', $params)];
        }
        return [$rule, []];
    }

    // ─── Rules Validators ────────────────────

    protected function validateRequired(string $field, mixed $value, array $params): true|string
    {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            return "{$field} is required.";
        }
        return true;
    }

    protected function validateEmail(string $field, mixed $value, array $params): true|string
    {
        if ($value === null || $value === '') return true;
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return "{$field} must be a valid email address.";
        }
        return true;
    }

    protected function validateMin(string $field, mixed $value, array $params): true|string
    {
        $min = (int) ($params[0] ?? 0);
        if (is_string($value) && strlen($value) < $min) {
            return "{$field} must be at least {$min} characters.";
        }
        if (is_numeric($value) && $value < $min) {
            return "{$field} must be at least {$min}.";
        }
        return true;
    }

    protected function validateMax(string $field, mixed $value, array $params): true|string
    {
        $max = (int) ($params[0] ?? 0);
        if (is_string($value) && strlen($value) > $max) {
            return "{$field} may not be more than {$max} characters.";
        }
        if (is_numeric($value) && $value > $max) {
            return "{$field} may not be greater than {$max}.";
        }
        return true;
    }

    protected function validateNumeric(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && $value !== '' && !is_numeric($value)) {
            return "{$field} must be a number.";
        }
        return true;
    }

    protected function validateInteger(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_INT)) {
            return "{$field} must be an integer.";
        }
        return true;
    }

    protected function validateString(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && !is_string($value)) {
            return "{$field} must be a string.";
        }
        return true;
    }

    protected function validateBoolean(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && !in_array($value, [true, false, 0, 1, '0', '1'], true)) {
            return "{$field} must be a boolean.";
        }
        return true;
    }

    protected function validateAlpha(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && $value !== '' && !ctype_alpha($value)) {
            return "{$field} may only contain letters.";
        }
        return true;
    }

    protected function validateAlphaNum(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && $value !== '' && !ctype_alnum($value)) {
            return "{$field} may only contain letters and numbers.";
        }
        return true;
    }

    protected function validateConfirmed(string $field, mixed $value, array $params): true|string
    {
        $confirmation = $this->data[$field . '_confirmation'] ?? null;
        if ($value !== $confirmation) {
            return "{$field} confirmation does not match.";
        }
        return true;
    }

    protected function validateIn(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && $value !== '' && !in_array($value, $params)) {
            return "{$field} must be one of: " . implode(', ', $params) . ".";
        }
        return true;
    }

    protected function validateDate(string $field, mixed $value, array $params): true|string
    {
        if ($value !== null && $value !== '' && !strtotime($value)) {
            return "{$field} must be a valid date.";
        }
        return true;
    }

    protected function validateUnique(string $field, mixed $value, array $params): true|string
    {
        if ($value === null || $value === '') return true;

        $table = $params[0] ?? null;
        if (!$table) return true;

        try {
            $db = app('db');
            $result = $db->fetch(
                "SELECT COUNT(*) as count FROM `{$table}` WHERE `{$field}` = ?",
                [$value]
            );
            
            if (($result['count'] ?? 0) > 0) {
                return "{$field} is already registered.";
            }
        } catch (\Throwable) {
            // Database unavailable — skip unique check
        }

        return true;
    }

    protected function validateExists(string $field, mixed $value, array $params): true|string
    {
        if ($value === null || $value === '') return true;

        $table = $params[0] ?? null;
        if (!$table) return true;

        try {
            $db = app('db');
            $result = $db->fetch(
                "SELECT COUNT(*) as count FROM `{$table}` WHERE `{$field}` = ?",
                [$value]
            );
            
            if (($result['count'] ?? 0) === 0) {
                return "{$field} not found.";
            }
        } catch (\Throwable) {
            // Database unavailable — skip exists check
        }

        return true;
    }

    // ─── Results ─────────────────────────────

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->validated;
    }
}