<?php

use App\Casts\HealthText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'patients' => ['chronic_conditions', 'past_surgeries', 'family_history', 'current_medications'],
        'encounters' => ['chief_complaint', 'findings', 'diagnosis', 'plan'],
        'prescriptions' => ['notes'],
        'prescription_items' => ['medicine_name', 'dosage'],
        'medication_plans' => ['name', 'dosage'],
        'lab_results' => ['result'],
    ];

    /** Sifreli metin 255 karakteri asar; SQLite uzunluk sinirlamaz, oteki veritabanlarinda sutun genisletilir. */
    private const WIDEN = [
        'prescription_items' => ['medicine_name' => false, 'dosage' => false],
        'medication_plans' => ['name' => false, 'dosage' => true],
        'lab_results' => ['result' => false],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            foreach (self::WIDEN as $table => $columns) {
                Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                    foreach ($columns as $column => $nullable) {
                        $blueprint->text($column)->nullable($nullable)->change();
                    }
                });
            }
        }

        $this->rewrite(fn (string $value) => HealthText::isSealed($value) ? $value : Crypt::encryptString($value));
    }

    public function down(): void
    {
        $this->rewrite(fn (string $value) => HealthText::isSealed($value) ? Crypt::decryptString($value) : $value);
    }

    /** @param callable(string): string $change */
    private function rewrite(callable $change): void
    {
        DB::transaction(function () use ($change) {
            foreach (self::COLUMNS as $table => $columns) {
                DB::table($table)->select(['id', ...$columns])->orderBy('id')->each(function (object $row) use ($table, $columns, $change) {
                    $values = [];

                    foreach ($columns as $column) {
                        if (is_string($row->{$column}) && $row->{$column} !== '') {
                            $values[$column] = $change($row->{$column});
                        }
                    }

                    $values !== [] && DB::table($table)->where('id', $row->id)->update($values);
                });
            }
        });
    }
};
