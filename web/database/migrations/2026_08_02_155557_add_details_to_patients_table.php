<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('gender')->nullable()->after('address');
            $table->string('blood_type')->nullable()->after('gender');
            $table->text('chronic_conditions')->nullable()->after('blood_type');

            $table->text('past_surgeries')->nullable()->after('chronic_conditions');
            $table->text('family_history')->nullable()->after('past_surgeries');
            $table->text('current_medications')->nullable()->after('family_history');

            $table->integer('height_cm')->nullable()->after('current_medications');
            $table->integer('weight_kg')->nullable()->after('height_cm');

            $table->string('emergency_contact_name')->nullable()->after('weight_kg');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->boolean('organ_donor')->default(false)->after('emergency_contact_phone');

            $table->string('reminder_preference')->default('none')->after('organ_donor');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn([
                'gender', 'blood_type', 'chronic_conditions',
                'past_surgeries', 'family_history', 'current_medications',
                'height_cm', 'weight_kg',
                'emergency_contact_name', 'emergency_contact_phone', 'organ_donor',
                'reminder_preference',
            ]);
        });
    }
};
