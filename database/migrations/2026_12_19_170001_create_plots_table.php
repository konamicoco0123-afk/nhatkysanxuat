<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->decimal('area_m2', 12, 2);
            $table->string('location')->nullable();
            $table->timestamps();

            $table->index(['farm_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plots');
    }
};
