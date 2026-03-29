<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    /** @var array<string, list<string>> */
    protected array $errors = [];

    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $rulesList = explode('|', $ruleString);

            foreach ($rulesList as $rule) {
                $rule = trim($rule);
                if ($rule === '') {
                    continue;
                }

                [$ruleName, $param] = $this->parseRule($rule);

                $value = $data[$field] ?? null;

                $method = 'validate' . ucfirst($ruleName);

                if (method_exists($this, $method)) {
                    $this->{$method}($field, $value, $param);
                }
            }
        }

        return $this->errors === [];
    }

    /** @return array<string, list<string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array{0: string, 1: string|null} */
    protected function parseRule(string $rule): array
    {
        if (str_contains($rule, ':')) {
            return explode(':', $rule, 2);
        }

        return [$rule, null];
    }

    protected function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    protected function validateRequired(string $field, mixed $value, ?string $param): void
    {
        if ($value === null || $value === '') {
            $this->addError($field, 'The field is required');
        }
    }

    protected function validateEmail(string $field, mixed $value, ?string $param): void
    {
        if ($value !== null && $value !== '' && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'Invalid email format');
        }
    }

    protected function validateMin(string $field, mixed $value, ?string $param): void
    {
        if ($value === null || $value === '' || $param === null) {
            return;
        }

        if (mb_strlen((string) $value) < (int) $param) {
            $this->addError($field, "Minimum length is {$param}");
        }
    }

    protected function validateMax(string $field, mixed $value, ?string $param): void
    {
        if ($value === null || $value === '' || $param === null) {
            return;
        }

        if (mb_strlen((string) $value) > (int) $param) {
            $this->addError($field, "Maximum length is {$param}");
        }
    }
}
