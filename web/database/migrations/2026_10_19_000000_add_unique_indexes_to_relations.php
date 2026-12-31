<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string,string> */
    private array $targets = [
        'doctors' => 'user_id',
        'patients' => 'user_id',
        'invoices' => 'appointment_id',
        'prescriptions' => 'appointment_id',
        'reviews' => 'appointment_id',
    ];

    public function up(): void
    {
        // Once hepsini denetle: tekrar varsa hicbir indeks eklenmez ve veri degismez.
        foreach ($this->targets as $table => $column) {
            $dupes = DB::table($table)->select($column)->groupBy($column)->havingRaw('count(*) > 1')->pluck($column);
            if ($dupes->isNotEmpty()) {
                throw new RuntimeException("{$table}.{$column} tekrar eden degerler iceriyor ({$dupes->implode(', ')}); benzersiz indeks eklenmedi.");
            }
        }

        foreach ($this->targets as $table => $column) {
            Schema::table($table, function (Blueprint $t) use ($column) {
                $t->unique($column);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->targets as $table => $column) {
            Schema::table($table, function (Blueprint $t) use ($table, $column) {
                $t->dropUnique("{$table}_{$column}_unique");
            });
        }
    }
};
