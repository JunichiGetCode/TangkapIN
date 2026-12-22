<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EconomicReportPreset extends Model
{
    use HasUuids;

    protected $primaryKey = 'preset_id';

    protected $fillable = [
        'name',
        'period_type',
        'reference_date',
        'created_by',
    ];

    protected $casts = [
        'reference_date' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}
