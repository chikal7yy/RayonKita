<?php

namespace App\Http\Controllers;

use App\Models\Keterlambatan;
use App\Models\User;
use Illuminate\Http\Request;

class KeterlambatanController extends Controller
{
    public function psIndex(Request $request)
    {
        $ps = $request->user();
        $rayonIds = $ps->binaanRayonIds();

        $siswas = $ps->siswaBinaan()
            ->with('rayon')
            ->orderBy('name')
            ->get();

        $riwayat = Keterlambatan::with(['siswa', 'rayon'])
            ->whereIn('rayon_id', $rayonIds)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam')
            ->get();

        return view('ps.keterlambatan.index', compact('siswas', 'riwayat'));
    }

    public function psStore(Request $request)
    {
        $ps = $request->user();
        $rayonIds = $ps->binaanRayonIds();

        $validatedData = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:tb_users,id'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jam' => ['required', 'date_format:H:i'],
        ], [
            'siswa_id.required' => 'Siswa wajib dipilih.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'jam.required' => 'Jam keterlambatan wajib diisi.',
        ]);

        // Pastikan siswa berada di Rayon binaan PS ini
        $siswa = User::where('role', User::ROLE_SISWA)
            ->whereIn('rayon_id', $rayonIds)
            ->find($validatedData['siswa_id']);

        if (! $siswa) {
            abort(403, 'Siswa bukan anggota Rayon binaan Anda.');
        }

        Keterlambatan::create([
            'siswa_id' => $siswa->id,
            'ps_id' => $ps->id,
            'rayon_id' => $siswa->rayon_id,
            'tanggal' => $validatedData['tanggal'],
            'jam' => $validatedData['jam'],
        ]);

        return back()->with('success', "Keterlambatan {$siswa->name} berhasil dicatat.");
    }

    public function siswaIndex(Request $request)
    {
        $items = Keterlambatan::with(['ps', 'rayon'])
            ->where('siswa_id', $request->user()->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam')
            ->get();

        return view('siswa.keterlambatan', compact('items'));
    }

    public function markAllRead(Request $request)
    {
        Keterlambatan::where('siswa_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi keterlambatan ditandai sudah dibaca.');
    }
}
