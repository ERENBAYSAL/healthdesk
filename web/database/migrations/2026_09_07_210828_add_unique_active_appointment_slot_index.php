<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite kismi (partial) benzersiz indeks: sadece pending/confirmed durumundaki
        // randevular icin ayni doktor + ayni saat kombinasyonunu engeller.
        // cancelled/completed randevular bu kisitlamaya dahil degildir.
        // MySQL kismi indeks bilmez: iptal edilen satirda ifade NULL olur ve NULL'lar birbirine esit sayilmaz.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("
                CREATE UNIQUE INDEX unique_active_appointment_slot
                ON appointments ((CASE WHEN status IN ('pending', 'confirmed') THEN doctor_id END), scheduled_at)
            ");

            return;
        }

        DB::statement("
            CREATE UNIQUE INDEX unique_active_appointment_slot
            ON appointments (doctor_id, scheduled_at)
            WHERE status IN ('pending', 'confirmed')
        ");
    }

    public function down(): void
    {
        DB::statement(in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            ? 'DROP INDEX unique_active_appointment_slot ON appointments'
            : 'DROP INDEX IF EXISTS unique_active_appointment_slot');
    }
};
