<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fish_species', function (Blueprint $table) {
            $table->decimal('weight_kg', 8, 2)->nullable()->after('description');
            $table->date('capture_date')->nullable()->after('weight_kg');
        });
    }

    public function down(): void
    {
        Schema::table('fish_species', function (Blueprint $table) {
            $table->dropColumn(['weight_kg', 'capture_date']);
        });
    }
};

