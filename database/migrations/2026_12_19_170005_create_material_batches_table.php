<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->string('supplier');
            $table->string('batch_no');
            $table->date('expiry_date');
            $table->decimal('qty_in', 12, 3);
            $table->decimal('qty_remaining', 12, 3);
            $table->timestamps();

            $table->unique(['material_id', 'batch_no']);
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_batches');
    }
};
