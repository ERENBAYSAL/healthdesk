<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Kullanici silinse bile kayit kalsin: yabanci anahtar kisiti yok.
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('actor_role', 20)->nullable();
            $table->string('action', 20);
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
