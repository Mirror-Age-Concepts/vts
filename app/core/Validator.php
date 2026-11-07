<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * Input validation helper.
 */
class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            foreach (explode('|', $ruleString) as $rule) {
                $parts = explode(':', $rule, 2);
                $name = $parts[0];
                $param = $parts[1] ?? null;
                $error = self::check($field, $value, $name, $param);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
        }
        return $errors;
    }

    private static function check(string $field, $value, string $rule, ?string $param): ?string
    {
        $label = ucwords(str_replace(['_', '.'], ' ', $field));
        switch ($rule) {
            case 'required':
                if ($value === null || (is_string($value) && trim($value) === '') || $value === []) {
                    return "$label is required.";
                }
                break;
            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "$label must be a valid email address.";
                }
                break;
            case 'phone':
                if ($value !== null && $value !== '' && !preg_match('/^(\+?[0-9 ]{7,20})$/', (string)$value)) {
                    return "$label must be a valid phone number.";
                }
                break;
            case 'min':
                if (is_string($value) && mb_strlen($value) < (int)$param) {
                    return "$label must be at least $param characters.";
                }
                break;
            case 'max':
                if (is_string($value) && mb_strlen($value) > (int)$param) {
                    return "$label must be at most $param characters.";
                }
                break;
            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    return "$label must be numeric.";
                }
                break;
            case 'in':
                if ($value !== null && $value !== '' && !in_array($value, explode(',', (string)$param), true)) {
                    return "$label has an invalid value.";
                }
                break;
            case 'date':
                if ($value !== null && $value !== '' && !strtotime((string)$value)) {
                    return "$label must be a valid date.";
                }
                break;
            case 'boolean':
                if ($value !== null && $value !== '' && !in_array((string)$value, ['0', '1', 'true', 'false', 'on'], true)) {
                    return "$label must be true or false.";
                }
                break;
        }
        return null;
    }
}
