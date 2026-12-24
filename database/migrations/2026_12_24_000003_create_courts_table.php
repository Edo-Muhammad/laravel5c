<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->enum('type', ['indoor', 'outdoor']);
            $table->decimal('price_per_hour', 12, 2);
            $table->enum('status', ['available', 'maintenance', 'inactive'])->default('available');
            $table->timestamps();
            $table->unique(['venue_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};
