<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_batch_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['in', 'out']);
            $table->decimal('qty', 12, 3);
            $table->dateTime('moved_at');
            $table->foreignId('diary_event_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['material_batch_id', 'moved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
