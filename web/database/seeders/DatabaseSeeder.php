<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Demo data is never loaded in production.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
