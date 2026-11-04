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
     * Tampilkan halaman manajemen pengguna (US-20: Menambah akun Nelayan dan Customer).
     */
    public function index(Request $request)
    {
        $roleFilter = $request->input('role', 'all'); // 'all' | 'nelayan' | 'customer'
        $search = $request->input('search', '');

        // Query pengguna non-admin (hanya Nelayan dan Customer)
        $query = User::whereIn('role', ['nelayan', 'customer'])
            ->orderBy('created_at', 'desc');

        if ($roleFilter !== 'all' && in_array($roleFilter, ['nelayan', 'customer'])) {
            $query->where('role', $roleFilter);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->get()->map(function ($u) {
            $parts = explode(' ', trim($u->name));
            $initials = '';
            if (count($parts) >= 2) {
                $initials = mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1);
            } else {
                $initials = mb_substr($parts[0] ?? 'U', 0, 2);
            }

            return [
                'user_id' => $u->user_id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'status' => $u->status,
                'initials' => strtoupper($initials),
                'created_at' => $u->created_at?->format('d M Y'),
            ];
        });

        // Hitung statistik untuk badge tab dan pill header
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
        ]);
    }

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
            'status' => 'active', // AC 3: Akun baru otomatis berstatus aktif
        ]);

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Akun ' . ($validated['role'] === 'nelayan' ? 'Nelayan' : 'Customer') . ' berhasil ditambahkan dan berstatus aktif.');
    }

    /**
     * Mengubah status pengguna (Aktif <-> Diblokir).
     */
    public function toggleStatus(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return redirect()->route('admin.pengguna.index')
                ->with('error', 'Status akun administrator tidak dapat diubah.');
        }

        $newStatus = $user->status === 'active' ? 'blocked' : 'active';
        $user->update(['status' => $newStatus]);

        $statusText = $newStatus === 'active' ? 'diaktifkan kembali' : 'diblokir';

        return redirect()->route('admin.pengguna.index')
            ->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }
}

