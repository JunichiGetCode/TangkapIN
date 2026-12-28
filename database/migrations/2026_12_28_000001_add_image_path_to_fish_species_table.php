<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('fish_species', 'image_path')) {
            Schema::table('fish_species', function (Blueprint $table) {
                $table->string('image_path', 255)->nullable()->after('description');
            });
        }

        // Backfill otomatis untuk seluruh spesies yang belum memiliki gambar
        $speciesList = DB::table('fish_species')
            ->select('species_id', 'name', 'image_path')
            ->get();

        foreach ($speciesList as $row) {
            if (empty(trim((string) ($row->image_path ?? '')))) {
                DB::table('fish_species')
                    ->where('species_id', $row->species_id)
                    ->update([
                        'image_path' => Product::resolveSpeciesImageUrl((string) $row->name),
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('fish_species', 'image_path')) {
            Schema::table('fish_species', function (Blueprint $table) {
                $table->dropColumn('image_path');
            });
        }
    }
};
