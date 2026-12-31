<?php

namespace App\Support;

class Specialties
{
    /** @return list<string> */
    public static function keys(): array
    {
        $path = lang_path('tr/specialties.php');
        $data = is_file($path) ? include $path : [];

        return is_array($data) ? array_keys($data) : [];
    }
}
