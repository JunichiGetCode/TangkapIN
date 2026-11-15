<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;

class AdminUserController extends Controller
{
    /**
     * Menampilkan daftar pengguna.
     */
    public function index()
    {
        $users = User::query()
            ->orderBy('name')
            ->get([
                'user_id',
                'name',
                'email',
                'role',
                'status',
            ]);

        return Inertia::render('Admin/Pengguna/Index', [
            'users' => $users,
            'currentUserId' => auth()->id(),
            'totalCount' => $users->count(),
        ]);
    }

    /**
    * Memblokir akun pengguna.
    */
    public function block($id)
    {
        $user = User::findOrFail($id);

        // Mencegah admin memblokir akunnya sendiri.
        if ($user->user_id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat memblokir akun sendiri.');
        }

        // Memastikan akun belum diblokir.
        if ($user->status === 'blocked') {
            return back()->with('error', 'Akun pengguna sudah diblokir.');
        }

        // Mengubah status akun menjadi blocked.
        $user->update([
            'status' => 'blocked',
        ]);

        return back()->with('success', 'Akun pengguna berhasil diblokir.');
    }

    /**
    * Membuka blokir akun pengguna.
    */
    public function unblock($id)
    {
        $user = User::findOrFail($id);

        if ($user->status === 'active') {
            return back()->with('error', 'Akun pengguna sudah aktif.');
        }

        $user->update([
            'status' => 'active',
        ]);

        return back()->with('success', 'Blokir akun berhasil dibuka.');
    }
}