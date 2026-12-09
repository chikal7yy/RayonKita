<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        if ($user->isSiswa()) {
            $user->load('rayon.ps');
        } elseif ($user->isPs()) {
            $user->load(['rayonBinaan' => fn ($q) => $q->withCount('siswas')->orderBy('nama_rayon')]);
        }

        $jumlahTerlambat = $user->isSiswa() ? $user->keterlambatans()->count() : 0;

        return view('profile', compact('user', 'jumlahTerlambat'));
    }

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
