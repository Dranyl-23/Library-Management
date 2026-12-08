<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSystemSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedKeys = array_merge(
            array_keys((array) config('library.policies', [])),
            array_keys((array) config('library.public_info', [])),
        );

        return [
            'settings' => ['required', 'array', 'min:1', 'max:30'],
            'settings.*.setting_key' => ['required', 'string', 'distinct', Rule::in($allowedKeys)],
            'settings.*.value' => ['present'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $settings = $this->input('settings');
                if (! is_array($settings)) {
                    return;
                }

                $intRanges = [
                    'max_active_loans' => [1, 50],
                    'loan_duration_days' => [1, 365],
                    'max_renewals' => [0, 10],
                    'renewal_duration_days' => [1, 180],
                    'fine_grace_period_days' => [0, 30],
                    'reservation_hold_hours' => [1, 720],
                    'max_active_reservations' => [1, 20],
                    'due_soon_reminder_hours' => [1, 168],
                    'hold_expiring_reminder_hours' => [1, 168],
                ];

                $decimalRanges = [
                    'daily_fine_rate' => [0.0, 10000.0],
                    'max_unpaid_fine_threshold' => [0.0, 100000.0],
                ];

                $stringLimits = [
                    'library_name' => [2, 120],
                    'tagline' => [0, 260],
                    'opening_hours' => [2, 260],
                    'contact_phone' => [0, 60],
                    'address' => [2, 260],
                ];

                foreach ($settings as $index => $item) {
                    if (! is_array($item) || ! isset($item['setting_key']) || ! array_key_exists('value', $item)) {
                        continue;
                    }

                    $key = (string) $item['setting_key'];
                    $value = $item['value'];

                    if (isset($intRanges[$key])) {
                        [$min, $max] = $intRanges[$key];
                        if (is_bool($value) || filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $min || (int) $value > $max) {
                            $validator->errors()->add(
                                "settings.{$index}.value",
                                "The {$key} setting must be an integer between {$min} and {$max}."
                            );
                        }
                    } elseif (isset($decimalRanges[$key])) {
                        [$min, $max] = $decimalRanges[$key];
                        if (is_bool($value) || ! is_numeric($value) || (float) $value < $min || (float) $value > $max) {
                            $validator->errors()->add(
                                "settings.{$index}.value",
                                "The {$key} setting must be a numeric amount between {$min} and {$max}."
                            );
                        }
                    } elseif ($key === 'allow_public_registration') {
                        if (! is_bool($value) && ! in_array($value, [0, 1, '0', '1', 'true', 'false'], true)) {
                            $validator->errors()->add(
                                "settings.{$index}.value",
                                'The allow_public_registration setting must be true or false.'
                            );
                        }
                    } elseif ($key === 'currency_code') {
                        if (! is_string($value) || ! preg_match('/^[A-Z]{3}$/', strtoupper(trim($value)))) {
                            $validator->errors()->add(
                                "settings.{$index}.value",
                                'The currency_code setting must be a 3-letter uppercase ISO currency code (e.g. PHP, USD).'
                            );
                        }
                    } elseif ($key === 'currency_symbol') {
                        if (! is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > 5) {
                            $validator->errors()->add(
                                "settings.{$index}.value",
                                'The currency_symbol setting must be a non-empty string up to 5 characters.'
                            );
                        }
                    } elseif ($key === 'contact_email') {
                        if (! is_string($value) || ! filter_var(trim($value), FILTER_VALIDATE_EMAIL)) {
                            $validator->errors()->add(
                                "settings.{$index}.value",
                                'The contact_email setting must be a valid email address.'
                            );
                        }
                    } elseif (isset($stringLimits[$key])) {
                        [$minLen, $maxLen] = $stringLimits[$key];
                        if ($value === null && $minLen === 0) {
                            continue;
                        }
                        $trimmed = is_string($value) ? trim($value) : '';
                        if (! is_string($value) || mb_strlen($trimmed) < $minLen || mb_strlen($trimmed) > $maxLen) {
                            $validator->errors()->add(
                                "settings.{$index}.value",
                                "The {$key} setting must be between {$minLen} and {$maxLen} characters."
                            );
                        }
                    }
                }
            },
        ];
    }
}
