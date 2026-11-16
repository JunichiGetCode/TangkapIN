<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AdminUserController extends Controller
{
    /**
     * Menampilkan halaman manajemen pengguna.
     * US-20: Menambah dan mengelola akun Nelayan dan Customer.
     */
    public function index(Request $request)
    {
        $roleFilter = $request->input('role', 'all');
        $search = $request->input('search', '');

        $query = User::whereIn('role', ['nelayan', 'customer'])
            ->orderBy('created_at', 'desc');

        if (in_array($roleFilter, ['nelayan', 'customer'])) {
            $query->where('role', $roleFilter);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->get()->map(function ($user) {
            $parts = explode(' ', trim($user->name));

            if (count($parts) >= 2) {
                $initials = mb_substr($parts[0], 0, 1)
                    . mb_substr($parts[1], 0, 1);
            } else {
                $initials = mb_substr($parts[0] ?? 'U', 0, 2);
            }

            return [
                'user_id' => $user->user_id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'initials' => strtoupper($initials),
                'created_at' => $user->created_at?->format('d M Y'),
            ];
        });

        $allCount = User::whereIn('role', ['nelayan', 'customer'])->count();
        $nelayanCount = User::where('role', 'nelayan')->count();
        $customerCount = User::where('role', 'customer')->count();
        $activeCount = User::whereIn('role', ['nelayan', 'customer'])
            ->where('status', 'active')
            ->count();

        return Inertia::render('Admin/Pengguna/Index', [
            'users' => $users,
            'counts' => [
                'all' => $allCount,
                'nelayan' => $nelayanCount,
                'customer' => $customerCount,
                'active' => $activeCount,
            ],
            'filters' => [
                'role' => $roleFilter,
                'search' => $search,
            ],
            'currentUserId' => auth()->id(),
            'totalCount' => $allCount,
        ]);
    }

    /**
     * Membuat akun Nelayan atau Customer.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(['nelayan', 'customer'])],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Gunakan alamat email lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role.required' => 'Pilih peran pengguna.',
            'role.in' => 'Peran pengguna harus berupa Nelayan atau Customer.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => 'active',
        ]);

        return redirect()->route('admin.pengguna.index')
            ->with(
                'success',
                'Akun ' . ($validated['role'] === 'nelayan' ? 'Nelayan' : 'Customer')
                . ' berhasil ditambahkan dan berstatus aktif.'
            );
    }

    /**
     * Endpoint untuk tombol blokir dari halaman manajemen pengguna.
     */
    public function block(string $id)
    {
        $user = User::findOrFail($id);

        return $this->setStatus($user, 'blocked');
    }

    /**
     * Endpoint untuk tombol buka blokir.
     */
    public function unblock(string $id)
    {
        $user = User::findOrFail($id);

        return $this->setStatus($user, 'active');
    }

    /**
     * Endpoint toggle-status untuk kompatibilitas halaman dari development.
     */
    public function toggleStatus(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $newStatus = $user->status === 'active'
            ? 'blocked'
            : 'active';

        return $this->setStatus($user, $newStatus);
    }

    /**
     * Mengubah status akun dengan perlindungan akun administrator.
     */
    private function setStatus(User $user, string $newStatus)
    {
        if ($user->role === 'admin' || $user->user_id === auth()->id()) {
            return redirect()->route('admin.pengguna.index')
                ->with('error', 'Status akun administrator atau akun sendiri tidak dapat diubah.');
        }

        if ($user->status === $newStatus) {
            $message = $newStatus === 'blocked'
                ? 'Akun pengguna sudah diblokir.'
                : 'Akun pengguna sudah aktif.';

            return redirect()->route('admin.pengguna.index')
                ->with('error', $message);
        }

        $user->update([
            'status' => $newStatus,
        ]);

        $statusText = $newStatus === 'blocked'
            ? 'diblokir'
            : 'diaktifkan kembali';

        return redirect()->route('admin.pengguna.index')
            ->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }
}
