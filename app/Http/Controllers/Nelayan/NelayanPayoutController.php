<?php

namespace App\Http\Controllers\Nelayan;

use App\Http\Controllers\Controller;
use App\Models\NelayanPayout;
use App\Services\NelayanPayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NelayanPayoutController extends Controller
{
    /**
     * US-35 (AC 1, 3, 6): Halaman Penarikan Saldo & Riwayat Pengajuan Nelayan.
     */
    public function index(Request $request, NelayanPayoutService $payoutService): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'nelayan', 403, 'Akses khusus Nelayan.');

        $status = (string) $request->input('status', 'all');
        if (! in_array($status, ['all', 'menunggu', 'disetujui', 'ditolak'], true)) {
            $status = 'all';
        }

        $balance = $payoutService->getBalanceSummary($user->user_id);

        $baseQuery = NelayanPayout::query()->where('nelayan_id', $user->user_id);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->where('status', 'menunggu')->count(),
            'disetujui' => (clone $baseQuery)->where('status', 'disetujui')->count(),
            'ditolak' => (clone $baseQuery)->where('status', 'ditolak')->count(),
        ];

        $payoutsQuery = NelayanPayout::with(['nelayan:user_id,name,email', 'processor:user_id,name'])
            ->where('nelayan_id', $user->user_id)
            ->orderByDesc('requested_at')
            ->orderByDesc('created_at');

        if ($status !== 'all') {
            $payoutsQuery->where('status', $status);
        }

        $payouts = $payoutsQuery
            ->paginate(8)
            ->withQueryString()
            ->through(fn (NelayanPayout $payout) => $payout->toPayload());

        $latestProcessed = NelayanPayout::with(['nelayan:user_id,name,email', 'processor:user_id,name'])
            ->where('nelayan_id', $user->user_id)
            ->whereIn('status', ['disetujui', 'ditolak'])
            ->orderByDesc('processed_at')
            ->first();

        return Inertia::render('Nelayan/Penarikan/Index', [
            'balance' => $balance,
            'payouts' => $payouts,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
            ],
            'latestProcessed' => $latestProcessed?->toPayload(),
        ]);
    }

    /**
     * US-35 (AC 1 & 2): Ajukan penarikan saldo baru oleh Nelayan.
     */
    public function store(Request $request, NelayanPayoutService $payoutService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'nelayan', 403, 'Akses khusus Nelayan.');

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . NelayanPayoutService::MIN_PAYOUT_AMOUNT],
            'payout_method' => ['required', 'in:bank_transfer,e_wallet'],
            'provider_name' => ['required', 'string', 'max:80'],
            'account_number' => ['required', 'string', 'min:5', 'max:50'],
            'account_holder_name' => ['required', 'string', 'min:2', 'max:120'],
            'nelayan_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Nominal penarikan wajib diisi.',
            'amount.numeric' => 'Nominal penarikan harus berupa angka.',
            'amount.min' => 'Nominal penarikan minimal adalah Rp ' . number_format(NelayanPayoutService::MIN_PAYOUT_AMOUNT, 0, ',', '.') . '.',
            'payout_method.required' => 'Metode pencairan wajib dipilih.',
            'payout_method.in' => 'Metode pencairan tidak valid.',
            'provider_name.required' => 'Nama bank atau e-wallet tujuan wajib dipilih.',
            'account_number.required' => 'Nomor rekening atau nomor e-wallet wajib diisi.',
            'account_number.min' => 'Nomor rekening/e-wallet minimal 5 karakter.',
            'account_holder_name.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $payout = $payoutService->createRequest($user, $validated);

        return redirect()
            ->route('nelayan.penarikan.index')
            ->with(
                'success',
                "Pengajuan penarikan {$payout->display_code} sebesar Rp " . number_format((float) $payout->amount, 0, ',', '.') . ' berhasil dibuat dan menunggu konfirmasi Admin.'
            );
    }
}
