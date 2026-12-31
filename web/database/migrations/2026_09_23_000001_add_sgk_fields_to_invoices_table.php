<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('sgk_covered_amount', 10, 2)->default(0)->after('amount');
            $table->decimal('patient_payable_amount', 10, 2)->default(0)->after('sgk_covered_amount');
            $table->string('card_last_four', 4)->nullable()->after('status');
            $table->timestamp('paid_at')->nullable()->after('card_last_four');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['sgk_covered_amount', 'patient_payable_amount', 'card_last_four', 'paid_at']);
        });
    }
};
