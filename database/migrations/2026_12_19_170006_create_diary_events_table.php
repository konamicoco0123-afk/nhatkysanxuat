<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diary_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['sowing', 'fertilizing', 'spraying', 'harvesting', 'other']);
            $table->dateTime('event_at');
            $table->foreignId('material_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 12, 3)->nullable();
            $table->text('note')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['season_id', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diary_events');
    }
};
