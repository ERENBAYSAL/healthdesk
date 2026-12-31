<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('doctors', 'consultation_fee')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table) {
            // Muayene ucreti (TL). Yonetici belirler; randevu tamamlaninca fatura otomatik bu tutarla olusur.
            $table->decimal('consultation_fee', 8, 2)->default(500);
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropColumn('consultation_fee');
        });
    }
};
