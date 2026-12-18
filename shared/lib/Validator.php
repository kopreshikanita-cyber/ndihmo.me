<?php

/**
 * Validator i thjeshtë me rregulla të ndara me "|", p.sh. 'required|min:3|max:120'.
 *
 * Rregullat: required, min:n, max:n (gjatësia e tekstit), minval:n, maxval:n (vlera numerike),
 * email, integer, numeric, in:a,b,c, phone, password, date, future_or_today.
 *
 * validate() kthen një varg me ÇDO çelës të rregullave: vlerat bosh bëhen null,
 * vlerat skalare kthehen si tekst i prerë (true/false bëhen 'true'/'false').
 */
final class Validator
{
    public static function validate(array $input, array $rules, array $labels = []): array
    {
        $clean = [];
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? $field;
            $value = self::normalize($input[$field] ?? null);
            $clean[$field] = $value;
            $ruleList = array_filter(explode('|', (string) $ruleString), 'strlen');

            if ($value === null) {
                if (in_array('required', $ruleList, true)) {
                    $errors[$field] = "$label është e detyrueshme.";
                }
                continue;
            }
            if (is_array($value)) {
                $errors[$field] = "$label nuk është e vlefshme.";
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'required') {
                    continue;
                }
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $message = self::check($name, $arg, $value, $label);
                if ($message !== null) {
                    $errors[$field] = $message;
                    break;
                }
            }
        }

        if ($errors) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, $errors);
        }
        return $clean;
    }

    private static function normalize($value)
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_string($value)) {
            $value = trim($value);
            return $value === '' ? null : $value;
        }
        return $value;
    }

    private static function check(string $rule, ?string $arg, string $value, string $label): ?string
    {
        switch ($rule) {
            case 'min':
                return mb_strlen($value) < (int) $arg ? "$label duhet të ketë së paku $arg karaktere." : null;
            case 'max':
                return mb_strlen($value) > (int) $arg ? "$label nuk mund të ketë më shumë se $arg karaktere." : null;
            case 'minval':
                return is_numeric($value) && (float) $value < (float) $arg ? "$label duhet të jetë së paku $arg." : null;
            case 'maxval':
                return is_numeric($value) && (float) $value > (float) $arg ? "$label nuk mund të jetë më e madhe se $arg." : null;
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Shënoni një adresë email valide.';
            case 'integer':
                return preg_match('/^-?\d+$/', $value) ? null : "$label duhet të jetë numër i plotë.";
            case 'numeric':
                return is_numeric($value) ? null : "$label duhet të jetë numër.";
            case 'in':
                return in_array($value, explode(',', (string) $arg), true) ? null : "$label ka vlerë të pavlefshme.";
            case 'phone':
                return preg_match('/^\+?[0-9\s\-\/]{6,20}$/', $value) ? null : 'Shënoni një numër telefoni valid (p.sh. +383 44 123 456).';
            case 'password':
                return (preg_match('/[A-Za-z]/', $value) && preg_match('/\d/', $value))
                    ? null : 'Fjalëkalimi duhet të përmbajë së paku një shkronjë dhe një numër.';
            case 'date':
                return self::isDate($value) ? null : "$label duhet të jetë datë e vlefshme (VVVV-MM-DD).";
            case 'future_or_today':
                return (self::isDate($value) && $value >= date('Y-m-d')) ? null : "$label nuk mund të jetë në të kaluarën.";
            default:
                return null;
        }
    }

    private static function isDate(string $value): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $value);
        return $d && $d->format('Y-m-d') === $value;
    }
}
