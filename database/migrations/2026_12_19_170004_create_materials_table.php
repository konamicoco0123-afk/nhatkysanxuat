<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['fertilizer', 'pesticide']);
            $table->string('active_ingredient')->nullable();
            $table->string('unit', 30);
            $table->unsignedSmallInteger('phi_days')->nullable();
            $table->boolean('is_allowed')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_allowed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
