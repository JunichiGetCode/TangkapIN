<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class EconomicReportPreset extends Model
{
    use HasUuids;

    protected $primaryKey = 'preset_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'period_type',
        'reference_date',
        'created_by',
    ];

    protected $casts = [
        'reference_date' => 'date',
    ];

    public function setReferenceDateAttribute($value): void
    {
        $this->attributes['reference_date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : Carbon::parse($value)->format('Y-m-d');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}
