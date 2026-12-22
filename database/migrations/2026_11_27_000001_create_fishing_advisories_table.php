<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * US-34 (TAN-74): Rekomendasi Spesies dan Panduan Melaut (Smart Fishing Advisory)
     */
    public function up(): void
    {
        Schema::create('fishing_advisories', function (Blueprint $table) {
            $table->uuid('advisory_id')->primary();
            $table->foreignUuid('species_id')
                ->constrained('fish_species', 'species_id')
                ->cascadeOnDelete();

            // Kategori prioritas tangkapan & tren permintaan pasar
            $table->enum('priority_status', ['rekomendasi_tinggi', 'netral', 'dibatasi'])
                ->default('netral');
            $table->enum('demand_trend', ['naik', 'stabil', 'turun'])
                ->default('stabil');

            // Informasi finansial & kecepatan serapan pasar
            $table->decimal('estimated_price_per_kg', 15, 2)->default(0);
            $table->decimal('avg_absorption_days', 5, 2)->nullable();

            // Filter musiman & zona tangkapan perairan
            $table->unsignedTinyInteger('period_month'); // 1 - 12
            $table->unsignedSmallInteger('period_year'); // contoh: 2026
            $table->string('season_name', 60)->nullable(); // contoh: Musim Barat, Musim Timur, Peralihan
            $table->string('fishing_zone', 120)->nullable(); // contoh: Perairan Utara Jawa, Selat Sunda

            // Indikator keberlanjutan ekosistem laut (SDG 14)
            $table->enum('sustainability_status', ['aman', 'waspada', 'overfished'])
                ->default('aman');
            $table->text('advisory_notes')->nullable();

            // Admin yang terakhir memperbarui rekomendasi (opsional, null jika otomatis dari sistem)
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();

            $table->timestamps();

            // Index untuk performa filter periode, zona, status, dan spesies
            $table->index(['period_year', 'period_month'], 'idx_fishing_advisories_period');
            $table->index(['priority_status', 'sustainability_status'], 'idx_fishing_advisories_status');
            $table->index('fishing_zone', 'idx_fishing_advisories_zone');
            $table->unique(
                ['species_id', 'period_year', 'period_month', 'fishing_zone'],
                'uq_fishing_advisories_species_period_zone'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fishing_advisories');
    }
};
