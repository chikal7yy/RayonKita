<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    // admin: tampilkan halaman profil admin
    public function admin(Request $request)
    {
        $user = $request->user();

        return view('admin.profile', compact('user'));
    }

    // ps: tampilkan halaman profil pembimbing siswa
    public function ps(Request $request)
    {
        $user = $request->user()->load([
            'rayonBinaan' => function ($q) {
                return $q->withCount('siswas')->orderBy('nama_rayon');
            },
        ]);

        return view('ps.profile', compact('user'));
    }

    // siswa: tampilkan halaman profil siswa
    public function siswa(Request $request)
    {
        $user = $request->user()->load('rayon.ps');
        $jumlahTerlambat = $user->keterlambatans()->count();

        return view('siswa.profile', compact('user', 'jumlahTerlambat'));
    }

    // semua role: perbarui password akun sendiri
    public function updatePassword(Request $request)
    {
        $validatedData = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validatedData['password']),
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
