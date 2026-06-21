<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_session_id')
                ->constrained('queue_sessions')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->enum('status', ['waiting', 'called', 'done', 'skipped', 'left'])
                ->default('waiting');
            $table->dateTime('called_at')->nullable();
            $table->timestamps();

            $table->unique(['queue_session_id', 'user_id']);
            $table->index(['queue_session_id', 'status']);
            $table->index(['queue_session_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};
