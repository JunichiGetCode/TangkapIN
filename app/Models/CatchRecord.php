<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CatchRecord extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'catch_records';
    protected $primaryKey = 'catch_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'species_id',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(FishSpecies::class, 'species_id', 'species_id');
    }

    public function product(): HasOne
    {
        return $this->hasOne(Product::class, 'catch_id', 'catch_id');
    }
}
