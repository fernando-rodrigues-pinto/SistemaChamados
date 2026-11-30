<?php

declare(strict_types=1);

function textInput(array $input, string $field): string
{
    $value = $input[$field] ?? null;
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }

    return preg_replace('/\A\s+|\s+\z/u', '', $value);
}

function validText(string $value, int $max, bool $multiline = false): bool
{
    $controls = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';

    return $value !== '' && mb_strlen($value, 'UTF-8') <= $max && !preg_match($controls, $value);
}

function emailInput(array $input): string
{
    return strtolower(textInput($input, 'email'));
}

function validEmail(string $email): bool
{
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function passwordInput(array $input, string $field): string
{
    $value = $input[$field] ?? null;
    if (!is_string($value) || strlen($value) > 72 || str_contains($value, "\0")
        || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }

    return $value;
}
