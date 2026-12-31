<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Carbon;
use Throwable;

/** Denetim kaydindaki alan adlarini ve degerleri okunur metne cevirir. */
class AuditDetails
{
    /** @return list<string> */
    public static function lines(AuditLog $log): array
    {
        $lines = [];

        foreach ($log->changes ?? [] as $field => $value) {
            $label = self::label((string) $field);

            $lines[] = match (true) {
                is_array($value) => $label . ': ' . self::value($field, $value[0] ?? null) . ' → ' . self::value($field, $value[1] ?? null),
                is_string($value) => $label . ': ' . self::value($field, $value),
                default => $label,
            };
        }

        return $lines;
    }

    private static function label(string $field): string
    {
        return self::translate('audit.field_' . $field) ?? $field;
    }

    private static function value(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $value = (string) $value;

        return match ($field) {
            'status' => match ($value) {
                'paid' => __('audit.value_paid'),
                'unpaid' => __('audit.value_unpaid'),
                default => self::translate('status.' . $value) ?? $value,
            },
            'role' => self::translate('audit.role_' . $value) ?? $value,
            'has_sgk' => $value === '1' ? __('audit.value_yes') : __('audit.value_no'),
            'consultation_fee' => is_numeric($value) ? number_format((float) $value, 2) . ' ₺' : $value,
            'scheduled_at' => self::date($value),
            default => $value,
        };
    }

    private static function date(string $value): string
    {
        try {
            return Carbon::parse($value)->format('d.m.Y H:i');
        } catch (Throwable) {
            return $value;
        }
    }

    private static function translate(string $key): ?string
    {
        $text = __($key);

        return is_string($text) && $text !== $key ? $text : null;
    }
}
