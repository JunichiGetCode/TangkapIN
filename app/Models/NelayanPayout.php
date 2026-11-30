<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NelayanPayout extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'nelayan_payouts';
    protected $primaryKey = 'payout_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'reference_code',
        'nelayan_id',
        'amount',
        'payout_method',
        'provider_name',
        'account_number',
        'account_holder_name',
        'nelayan_notes',
        'status',
        'requested_at',
        'processed_by',
        'processed_at',
        'transfer_proof_path',
        'rejection_reason',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'requested_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function nelayan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nelayan_id', 'user_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by', 'user_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'menunggu');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'disetujui');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'ditolak');
    }
}
