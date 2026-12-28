<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FishSpecies extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'fish_species';
    protected $primaryKey = 'species_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'description',
        'image_path',
        'weight_kg',
        'capture_date',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'capture_date' => 'date',
        ];
    }

    /**
     * Mengembalikan URL gambar publik yang valid untuk spesies ini.
     * Prioritas: file upload/path di database -> fallback peta gambar lokal berdasarkan nama.
     */
    public function resolveImageUrl(): string
    {
        $path = trim((string) ($this->image_path ?? ''));

        if ($path !== '') {
            if (
                str_starts_with($path, 'http://') ||
                str_starts_with($path, 'https://') ||
                str_starts_with($path, '/')
            ) {
                return $path;
            }

            return '/storage/' . ltrim($path, '/');
        }

        return Product::resolveSpeciesImageUrl((string) $this->name);
    }

    public function catchRecords(): HasMany
    {
        return $this->hasMany(CatchRecord::class, 'species_id', 'species_id');
    }

    public function fishingAdvisories(): HasMany
    {
        return $this->hasMany(FishingAdvisory::class, 'species_id', 'species_id');
    }
}
