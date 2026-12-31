<?php

namespace App\Support;

use App\Mail\TemporaryPasswordMail;
use App\Models\TemporaryPassword;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TemporaryPasswords
{
    public const VALID_MINUTES = 30;

    /** 12 karakter; buyuk harf, kucuk harf ve rakam icerir; 0/O/1/l/I gibi karisan karakterler yoktur. */
    public static function generate(): string
    {
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789'];
        $all = implode('', $sets);
        $chars = array_map(fn (string $set) => $set[random_int(0, strlen($set) - 1)], $sets);

        while (count($chars) < 12) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    /** Yeni gecici sifre uretir (varsa oncekini gecersiz kilar) ve e-postayla gonderir. */
    public static function issue(User $user): void
    {
        $plain = self::generate();

        TemporaryPassword::updateOrCreate(
            ['user_id' => $user->id],
            ['password_hash' => Hash::make($plain), 'expires_at' => now()->addMinutes(self::VALID_MINUTES), 'used_at' => null],
        );

        try {
            // Duz sifre icerdigi icin kuyruga alinmaz (kuyruk tablosuna yazilmasin); dogrudan gonderilir.
            Mail::to($user->email)->send(new TemporaryPasswordMail($user, $plain, self::VALID_MINUTES));
        } catch (\Throwable $e) {
            Log::error('Gecici sifre e-postasi gonderilemedi: ' . $e->getMessage());
        }
    }

    /** Gecerli bir gecici sifre ise tuketir, hesabin sifresi yapar ve kullaniciyi dondurur. */
    public static function consume(string $email, string $plain): ?User
    {
        $user = User::where('email', $email)->first();
        $record = $user ? TemporaryPassword::where('user_id', $user->id)->first() : null;

        if (! $record || ! $record->password_hash || $record->used_at || $record->expires_at->isPast()
            || ! Hash::check($plain, $record->password_hash)) {
            return null;
        }

        $hash = $record->password_hash;

        // Ayni anda iki istek gelse de yalnizca biri basarili olur.
        $claimed = TemporaryPassword::where('id', $record->id)->whereNull('used_at')
            ->update(['used_at' => now(), 'password_hash' => null]);

        if ($claimed !== 1) {
            return null;
        }

        User::whereKey($user->id)->update(['password' => $hash]);

        return $user->fresh();
    }

    /** Kullanici gecici sifreyle girdi ve henuz kendi sifresini belirlemedi mi? */
    public static function mustChange(?User $user): bool
    {
        return $user !== null && TemporaryPassword::where('user_id', $user->id)->whereNotNull('used_at')->exists();
    }

    public static function clearFor(User $user): void
    {
        TemporaryPassword::where('user_id', $user->id)->delete();
    }
}
