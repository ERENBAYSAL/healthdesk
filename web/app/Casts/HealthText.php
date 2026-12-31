<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Saglik bilgisini veritabaninda sifreli tutar; uygulama icinde duz metin olarak okunur.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class HealthText implements CastsAttributes, ComparesCastableAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::open($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null || $value === '' ? $value : Crypt::encryptString((string) $value);
    }

    /** Sifreli metin her kayitta farklidir; "degisti mi" karari duz metne gore verilir. */
    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        return self::open($firstValue) === self::open($secondValue);
    }

    public static function isSealed(mixed $value): bool
    {
        if (! is_string($value) || ! str_starts_with($value, 'eyJ')) {
            return false;
        }

        $payload = json_decode((string) base64_decode($value, true), true);

        return is_array($payload) && isset($payload['iv'], $payload['value'], $payload['mac']);
    }

    /** Sifrelenmeden once yazilmis eski kayitlar oldugu gibi okunur. Anahtar yanlissa hata gizlenmez. */
    private static function open(mixed $value): ?string
    {
        if ($value === null || ! self::isSealed($value)) {
            return $value === null ? null : (string) $value;
        }

        return Crypt::decryptString($value);
    }
}
