<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/** Fotografi olmayan kisiler icin bas harfler ve her kiside sabit kalan bir renk. */
class Avatar
{
    private const TONES = ['#0a5be0', '#0e7490', '#7c3aed', '#be185d', '#b45309', '#0369a1', '#4d7c0f', '#a21caf'];

    public static function initials(string $name): string
    {
        $words = array_values(array_filter(explode(' ', trim(preg_replace('/^\s*Dr\.?\s+/iu', '', $name)))));
        $letters = mb_substr($words[0] ?? '?', 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : '');

        return Str::upper($letters);
    }

    public static function tone(string $name): string
    {
        return self::TONES[crc32($name) % count(self::TONES)];
    }

    public static function photo(?User $user): ?string
    {
        return $user?->role === 'doctor' ? $user->doctor?->photo_url : null;
    }
}
