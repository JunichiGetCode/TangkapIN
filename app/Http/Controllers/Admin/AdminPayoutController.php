<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NelayanPayout;
use App\Models\Order;
use App\Services\NelayanPayoutService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminPayoutController extends Controller
{
    /**
     * US-35 (AC 4): Daftar seluruh pengajuan pencairan dana nelayan untuk Admin.
     */
    public function index(Request $request): Response
    {
        $status = (string) $request->input('status', 'all');
        if (! in_array($status, ['all', 'menunggu', 'disetujui', 'ditolak'], true)) {
            $status = 'all';
        }

        $search = trim((string) $request->input('search', ''));

        $counts = [
            'all' => NelayanPayout::count(),
            'menunggu' => NelayanPayout::where('status', 'menunggu')->count(),
            'disetujui' => NelayanPayout::where('status', 'disetujui')->count(),
            'ditolak' => NelayanPayout::where('status', 'ditolak')->count(),
        ];

        $pendingAmount = (float) NelayanPayout::where('status', 'menunggu')->sum('amount');

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $disbursedThisMonth = (float) NelayanPayout::where('status', 'disetujui')
            ->whereBetween('processed_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $query = NelayanPayout::with([
            'nelayan:user_id,name,email',
            'processor:user_id,name',
        ])
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('requested_at')
            ->orderByDesc('created_at');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $normalizedSearch = ltrim($search, '#');
            $query->where(function ($q) use ($search, $normalizedSearch) {
                $q->where('reference_code', 'like', "%{$normalizedSearch}%")
                    ->orWhere('provider_name', 'like', "%{$search}%")
                    ->orWhere('account_holder_name', 'like', "%{$search}%")
                    ->orWhereHas('nelayan', fn ($nq) => $nq->where('name', 'like', "%{$search}%"));
            });
        }

        $payouts = $query
            ->paginate(8)
            ->withQueryString()
            ->through(fn (NelayanPayout $payout) => $payout->toPayload());

        return Inertia::render('Admin/Penarikan/Index', [
            'payouts' => $payouts,
            'summary' => [
                'pendingCount' => $counts['menunggu'],
                'pendingAmount' => round($pendingAmount, 2),
                'pendingAmountFormatted' => 'Rp ' . number_format($pendingAmount, 0, ',', '.'),
                'disbursedThisMonth' => round($disbursedThisMonth, 2),
                'disbursedThisMonthFormatted' => 'Rp ' . number_format($disbursedThisMonth, 0, ',', '.'),
                'paidOrdersCount' => Order::where('status', 'lunas')->count(),
            ],
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    /**
     * US-35 (AC 5): Admin menyetujui pengajuan dan mengunggah bukti transfer.
     */
    public function approve(
        Request $request,
        string $id,
        NelayanPayoutService $payoutService
    ): RedirectResponse {
        $validated = $request->validate([
            'transfer_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'transfer_proof.required' => 'Bukti transfer wajib diunggah sebelum menyetujui pencairan.',
            'transfer_proof.file' => 'Bukti transfer harus berupa berkas yang valid.',
            'transfer_proof.mimes' => 'Format bukti transfer harus JPG, PNG, WEBP, atau PDF.',
            'transfer_proof.max' => 'Ukuran berkas bukti transfer maksimal 4 MB.',
        ]);

        $payout = $payoutService->approve(
            $id,
            $request->user(),
            $request->file('transfer_proof'),
            $validated['admin_notes'] ?? null
        );

        return redirect()
            ->back()
            ->with(
                'success',
                "Pengajuan {$payout->display_code} sebesar Rp " . number_format((float) $payout->amount, 0, ',', '.') . ' berhasil disetujui dan dicairkan.'
            );
    }

    /**
     * US-35 (AC 5): Admin menolak pengajuan dengan alasan wajib & mengembalikan saldo ke nelayan.
     */
    public function reject(
        Request $request,
        string $id,
        NelayanPayoutService $payoutService
    ): RedirectResponse {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter agar jelas bagi nelayan.',
        ]);

        $payout = $payoutService->reject(
            $id,
            $request->user(),
            $validated['rejection_reason'],
            $validated['admin_notes'] ?? null
        );

        return redirect()
            ->back()
            ->with(
                'success',
                "Pengajuan {$payout->display_code} ditolak. Saldo sebesar Rp " . number_format((float) $payout->amount, 0, ',', '.') . ' telah dikembalikan ke saldo aktif nelayan.'
            );
    }
}
