<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            // Cocuk hastalarda velinin hasta kaydi; cocuk hesabina giris yapilmaz.
            $table->unsignedBigInteger('guardian_id')->nullable()->index();
            $table->boolean('share_by_default')->default(true);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('attendance_confirmed_at')->nullable();
            $table->timestamp('attendance_asked_at')->nullable();
        });

        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->decimal('value', 6, 1);
            $table->decimal('value2', 6, 1)->nullable();
            $table->string('context', 20)->nullable();
            $table->dateTime('measured_at');
            $table->timestamps();
            $table->index(['patient_id', 'type', 'measured_at']);
        });

        Schema::create('medication_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prescription_item_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('dosage')->nullable();
            $table->json('times');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        Schema::create('medication_doses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_plan_id')->constrained()->cascadeOnDelete();
            $table->dateTime('due_at');
            $table->timestamp('taken_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['medication_plan_id', 'due_at']);
        });

        Schema::create('record_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->boolean('allowed');
            $table->timestamps();
            $table->unique(['patient_id', 'doctor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_permissions');
        Schema::dropIfExists('medication_doses');
        Schema::dropIfExists('medication_plans');
        Schema::dropIfExists('measurements');
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn(['attendance_confirmed_at', 'attendance_asked_at']));
        Schema::table('patients', function (Blueprint $table) {
            $table->dropIndex(['guardian_id']);
            $table->dropColumn(['guardian_id', 'share_by_default']);
        });
    }
};
