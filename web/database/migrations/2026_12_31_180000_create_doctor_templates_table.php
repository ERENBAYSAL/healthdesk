<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('name');
            $table->json('content');
            $table->timestamps();
            $table->index(['doctor_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_templates');
    }
};
