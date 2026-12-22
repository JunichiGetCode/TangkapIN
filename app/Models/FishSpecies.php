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

    public function catchRecords(): HasMany
    {
        return $this->hasMany(CatchRecord::class, 'species_id', 'species_id');
    }

    public function fishingAdvisories(): HasMany
    {
        return $this->hasMany(FishingAdvisory::class, 'species_id', 'species_id');
    }
}
