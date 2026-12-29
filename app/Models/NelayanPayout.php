<?php

namespace App\Models;

use Carbon\Carbon;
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

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui/Dicairkan',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->payout_method) {
            'bank_transfer' => 'Transfer Bank',
            'e_wallet' => 'E-Wallet',
            default => ucfirst((string) $this->payout_method),
        };
    }

    public function getDisplayCodeAttribute(): string
    {
        $code = trim((string) $this->reference_code);
        if ($code === '') {
            return '#PO-0000';
        }

        return str_starts_with($code, '#') ? $code : '#' . $code;
    }

    public function getMaskedAccountAttribute(): string
    {
        $cleanNumber = preg_replace('/\s+/', '', (string) $this->account_number) ?? '';
        $lastFour = strlen($cleanNumber) > 4
            ? substr($cleanNumber, -4)
            : $cleanNumber;

        $masked = $lastFour !== '' ? '••••' . $lastFour : '-';

        return trim($this->provider_name . ' ' . $masked);
    }

    public function resolveTransferProofUrl(): ?string
    {
        if (! $this->transfer_proof_path) {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', $this->transfer_proof_path), '/');

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            return '/' . $path;
        }

        return '/storage/' . $path;
    }

    public function isProofImage(): bool
    {
        if (! $this->transfer_proof_path) {
            return false;
        }

        $ext = strtolower(pathinfo($this->transfer_proof_path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    public function toPayload(): array
    {
        $nelayanName = $this->nelayan?->name ?? 'Nelayan';
        $amountFloat = (float) $this->amount;

        return [
            'payout_id' => $this->payout_id,
            'reference_code' => $this->reference_code,
            'display_code' => $this->display_code,
            'amount' => $amountFloat,
            'amount_formatted' => 'Rp ' . number_format($amountFloat, 0, ',', '.'),
            'payout_method' => $this->payout_method,
            'method_label' => $this->method_label,
            'provider_name' => $this->provider_name,
            'account_number' => $this->account_number,
            'masked_account' => $this->masked_account,
            'account_holder_name' => $this->account_holder_name,
            'nelayan_notes' => $this->nelayan_notes,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'requested_at' => $this->requested_at?->toIso8601String(),
            'requested_at_formatted' => $this->requested_at
                ? Carbon::parse($this->requested_at)->locale('id')->translatedFormat('d M Y, H:i')
                : '-',
            'processed_at' => $this->processed_at?->toIso8601String(),
            'processed_at_formatted' => $this->processed_at
                ? Carbon::parse($this->processed_at)->locale('id')->translatedFormat('d M Y, H:i')
                : null,
            'processed_by' => $this->processed_by,
            'processor_name' => $this->processor?->name,
            'transfer_proof_path' => $this->transfer_proof_path,
            'transfer_proof_url' => $this->resolveTransferProofUrl(),
            'transfer_proof_is_image' => $this->isProofImage(),
            'rejection_reason' => $this->rejection_reason,
            'admin_notes' => $this->admin_notes,
            'nelayan' => [
                'user_id' => $this->nelayan?->user_id ?? $this->nelayan_id,
                'name' => $nelayanName,
                'email' => $this->nelayan?->email ?? '-',
                'initials' => self::makeInitials($nelayanName),
            ],
        ];
    }

    public static function makeInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $filtered = array_values(array_filter($parts, fn ($part) => $part !== ''));

        if (count($filtered) >= 2) {
            return strtoupper(mb_substr($filtered[0], 0, 1) . mb_substr($filtered[1], 0, 1));
        }

        if (count($filtered) === 1) {
            return strtoupper(mb_substr($filtered[0], 0, 2));
        }

        return 'NL';
    }
}
