<?php

namespace App\Services;

use App\Models\NelayanPayout;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NelayanPayoutService
{
    public const MIN_PAYOUT_AMOUNT = 50000;

    public const SOLD_ORDER_STATUSES = ['lunas', 'dikirim', 'selesai'];

    /**
     * Hitung ringkasan saldo real-time milik seorang nelayan.
     *
     * Saldo Aktif = Total Pendapatan Terjual (lunas/dikirim/selesai)
     *             - Saldo Tertahan (menunggu)
     *             - Total Dicairkan (disetujui)
     *
     * Pengajuan yang berstatus 'ditolak' otomatis tidak memotong saldo aktif.
     */
    public function getBalanceSummary(string $nelayanId): array
    {
        $totalEarnings = (float) OrderItem::query()
            ->whereHas('product.catchRecord', fn ($q) => $q->where('user_id', $nelayanId))
            ->whereHas('order', fn ($q) => $q->whereIn('status', self::SOLD_ORDER_STATUSES))
            ->sum('subtotal');

        $pendingAmount = (float) NelayanPayout::query()
            ->where('nelayan_id', $nelayanId)
            ->where('status', 'menunggu')
            ->sum('amount');

        $pendingCount = NelayanPayout::query()
            ->where('nelayan_id', $nelayanId)
            ->where('status', 'menunggu')
            ->count();

        $approvedAmount = (float) NelayanPayout::query()
            ->where('nelayan_id', $nelayanId)
            ->where('status', 'disetujui')
            ->sum('amount');

        $rejectedAmount = (float) NelayanPayout::query()
            ->where('nelayan_id', $nelayanId)
            ->where('status', 'ditolak')
            ->sum('amount');

        $availableBalance = max(0.0, round($totalEarnings - $pendingAmount - $approvedAmount, 2));

        return [
            'total_earnings' => round($totalEarnings, 2),
            'total_earnings_formatted' => $this->formatRupiah($totalEarnings),
            'pending_amount' => round($pendingAmount, 2),
            'pending_amount_formatted' => $this->formatRupiah($pendingAmount),
            'pending_count' => $pendingCount,
            'approved_amount' => round($approvedAmount, 2),
            'approved_amount_formatted' => $this->formatRupiah($approvedAmount),
            'rejected_amount' => round($rejectedAmount, 2),
            'rejected_amount_formatted' => $this->formatRupiah($rejectedAmount),
            'available_balance' => $availableBalance,
            'available_balance_formatted' => $this->formatRupiah($availableBalance),
            'min_payout_amount' => self::MIN_PAYOUT_AMOUNT,
            'min_payout_amount_formatted' => $this->formatRupiah(self::MIN_PAYOUT_AMOUNT),
        ];
    }

    /**
     * Buat pengajuan penarikan saldo oleh Nelayan dengan validasi atomik.
     */
    public function createRequest(User $nelayan, array $data): NelayanPayout
    {
        return DB::transaction(function () use ($nelayan, $data) {
            // Kunci baris user nelayan untuk mencegah race condition pengajuan ganda bersamaan
            User::where('user_id', $nelayan->user_id)->lockForUpdate()->firstOrFail();

            $amount = round((float) ($data['amount'] ?? 0), 2);
            $balance = $this->getBalanceSummary($nelayan->user_id);

            if ($amount < self::MIN_PAYOUT_AMOUNT) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal penarikan minimal adalah ' . $this->formatRupiah(self::MIN_PAYOUT_AMOUNT) . '.',
                ]);
            }

            if ($amount > $balance['available_balance']) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal penarikan melebihi saldo aktif tersedia (' . $balance['available_balance_formatted'] . ').',
                ]);
            }

            $referenceCode = $this->generateNextReferenceCode();

            return NelayanPayout::create([
                'reference_code' => $referenceCode,
                'nelayan_id' => $nelayan->user_id,
                'amount' => $amount,
                'payout_method' => $data['payout_method'],
                'provider_name' => trim((string) $data['provider_name']),
                'account_number' => trim((string) $data['account_number']),
                'account_holder_name' => trim((string) $data['account_holder_name']),
                'nelayan_notes' => isset($data['nelayan_notes']) && trim((string) $data['nelayan_notes']) !== ''
                    ? trim((string) $data['nelayan_notes'])
                    : null,
                'status' => 'menunggu',
                'requested_at' => now(),
            ]);
        });
    }

    /**
     * Setujui dan cairkan pengajuan penarikan oleh Admin disertai unggahan bukti transfer.
     */
    public function approve(
        string $payoutId,
        User $admin,
        UploadedFile $transferProof,
        ?string $adminNotes = null
    ): NelayanPayout {
        return DB::transaction(function () use ($payoutId, $admin, $transferProof, $adminNotes) {
            $payout = NelayanPayout::where('payout_id', $payoutId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payout->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diproses sebelumnya dan tidak dapat diubah lagi.',
                ]);
            }

            $storedPath = $transferProof->store('payout-proofs', 'public');

            $payout->update([
                'status' => 'disetujui',
                'processed_by' => $admin->user_id,
                'processed_at' => now(),
                'transfer_proof_path' => $storedPath,
                'rejection_reason' => null,
                'admin_notes' => $adminNotes !== null && trim($adminNotes) !== ''
                    ? trim($adminNotes)
                    : null,
            ]);

            return $payout->fresh(['nelayan', 'processor']);
        });
    }

    /**
     * Tolak pengajuan penarikan oleh Admin dengan alasan wajib.
     * Saldo tertahan otomatis kembali ke saldo aktif nelayan.
     */
    public function reject(
        string $payoutId,
        User $admin,
        string $rejectionReason,
        ?string $adminNotes = null
    ): NelayanPayout {
        return DB::transaction(function () use ($payoutId, $admin, $rejectionReason, $adminNotes) {
            $payout = NelayanPayout::where('payout_id', $payoutId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payout->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diproses sebelumnya dan tidak dapat diubah lagi.',
                ]);
            }

            $payout->update([
                'status' => 'ditolak',
                'processed_by' => $admin->user_id,
                'processed_at' => now(),
                'rejection_reason' => trim($rejectionReason),
                'admin_notes' => $adminNotes !== null && trim($adminNotes) !== ''
                    ? trim($adminNotes)
                    : null,
            ]);

            return $payout->fresh(['nelayan', 'processor']);
        });
    }

    /**
     * Buat kode referensi unik berurutan seperti PO-0001, PO-0002, dst.
     */
    private function generateNextReferenceCode(): string
    {
        $codes = NelayanPayout::query()
            ->where('reference_code', 'like', 'PO-%')
            ->pluck('reference_code');

        $maxNumber = 0;
        foreach ($codes as $code) {
            if (preg_match('/^PO-(\d+)$/', (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;

        do {
            $candidate = 'PO-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = NelayanPayout::where('reference_code', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    private function formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
