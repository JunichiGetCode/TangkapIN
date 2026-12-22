<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FishingAdvisory extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'fishing_advisories';
    protected $primaryKey = 'advisory_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'species_id',
        'priority_status',
        'demand_trend',
        'estimated_price_per_kg',
        'avg_absorption_days',
        'period_month',
        'period_year',
        'season_name',
        'fishing_zone',
        'sustainability_status',
        'advisory_notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'estimated_price_per_kg' => 'decimal:2',
            'avg_absorption_days' => 'decimal:2',
            'period_month' => 'integer',
            'period_year' => 'integer',
        ];
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(FishSpecies::class, 'species_id', 'species_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'user_id');
    }

    public function scopeForPeriod($query, int $year, int $month)
    {
        return $query->where('period_year', $year)->where('period_month', $month);
    }

    public function scopeHighPriority($query)
    {
        return $query->where('priority_status', 'rekomendasi_tinggi');
    }
}
