
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('economic_report_presets', function (Blueprint $table) {
            $table->uuid('preset_id')->primary();

            $table->string('name', 100);
            $table->enum('period_type', [
                'daily',
                'weekly',
                'monthly',
                'yearly',
            ]);
            $table->date('reference_date');

            $table->foreignUuid('created_by')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('economic_report_presets');
    }
};
