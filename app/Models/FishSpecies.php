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
    ];

    public function catchRecords(): HasMany
    {
        return $this->hasMany(CatchRecord::class, 'species_id', 'species_id');
    }
}
