<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catch_records', function (Blueprint $table) {
            $table->uuid('catch_id')->primary();
            $table->foreignUuid('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignUuid('species_id')->constrained('fish_species', 'species_id')->cascadeOnDelete();
            $table->decimal('weight_kg', 8, 2);
            $table->date('capture_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catch_records');
    }
};
