<?php

namespace App\Support;

use App\Models\Doctor;

/** Fonu temizlenmis doktor fotograflari (public/images/home) ve kart icindeki konumlari. */
class DoctorPortrait
{
    /** Doktor id => [saclarin ustu, yuzun ortasi, yuzun genisligi]; 512x768 piksellik gorsel uzerinde olculdu. */
    private const FACES = [
        3 => [47, 248, 204], 4 => [66, 258, 237], 5 => [50, 252, 237], 6 => [61, 272, 207], 7 => [59, 256, 206],
        8 => [46, 255, 210], 10 => [44, 262, 224], 11 => [44, 252, 186], 12 => [55, 253, 226], 13 => [51, 254, 192],
        14 => [45, 256, 250], 15 => [68, 259, 230], 16 => [68, 266, 220], 17 => [74, 259, 236], 18 => [62, 260, 250],
        19 => [67, 262, 240], 20 => [50, 262, 232], 21 => [65, 262, 240], 22 => [60, 264, 240], 23 => [66, 270, 224],
    ];

    private const COLORS = [
        'linear-gradient(#cfe4ff, #5e9bff)',
        'linear-gradient(#d3f4ef, #4cc3b5)',
        'linear-gradient(#dfe3ff, #7f8cf5)',
        'linear-gradient(#d2ecff, #4fb0ee)',
    ];

    public static function url(?Doctor $doctor): ?string
    {
        $file = 'images/home/doctor-' . $doctor?->id . '.webp';

        return $doctor && isset(self::FACES[$doctor->id]) && is_file(public_path($file)) ? asset($file) : null;
    }

    /** Yuzler her kartta ayni buyuklukte ve ortada durur. */
    public static function style(Doctor $doctor): string
    {
        [$top, $center, $face] = self::FACES[$doctor->id];
        $width = max(104, min(130, 0.47 * 512 / $face * 100));
        $left = min(0, max(100 - $width, 50 - $width * $center / 512));

        return sprintf('width: %.1f%%; left: %.1f%%; translate: 0 -%.1f%%', $width, $left, $top / 768 * 100);
    }

    /** Genis alanda bel ustu gorunum: gorselin basindaki bosluk kadar yukari kaydirilir, yuz hicbir boyutta kesilmez. */
    public static function headroom(Doctor $doctor): float
    {
        return round(self::FACES[$doctor->id][0] / 512 * 100, 2);
    }

    public static function color(Doctor $doctor, ?int $index = null): string
    {
        return self::COLORS[($index ?? $doctor->id) % count(self::COLORS)];
    }
}
