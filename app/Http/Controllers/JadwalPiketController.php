<?php

namespace App\Http\Controllers;

use App\Models\JadwalPiket;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalPiketController extends Controller
{
    // ps jadwal piket: tampilkan form dan daftar jadwal piket rayon binaan
    public function psIndex(Request $request)
    {
        $ps = $request->user();
        $rayons = $ps->rayonBinaan()->orderBy('nama_rayon')->get();
        $selectedRayon = $rayons->firstWhere('id', $request->integer('rayon_id')) ?? $rayons->first();

        $siswas = collect();
        $jadwal = collect();

        if ($selectedRayon) {
            $siswas = $selectedRayon->siswas()->orderBy('name')->get();
            $jadwal = JadwalPiket::with('siswa')
                ->where('rayon_id', $selectedRayon->id)
                ->get()
                ->groupBy('hari');
        }

        $daftarHari = JadwalPiket::HARI;

        return view('ps.jadwal.index', compact(
            'rayons',
            'selectedRayon',
            'siswas',
            'jadwal',
            'daftarHari'
        ));
    }

    // ps jadwal piket: tambah siswa ke jadwal piket harian rayon binaan
    public function store(Request $request)
    {
        $ps = $request->user();
        $rayonIds = $ps->binaanRayonIds();

        $validatedData = $request->validate([
            'rayon_id' => ['required', 'integer', Rule::in($rayonIds)],
            'siswa_id' => ['required', 'integer', 'exists:tb_users,id'],
            'hari' => ['required', Rule::in(array_keys(JadwalPiket::HARI))],
        ]);

        $siswa = User::where('role', User::ROLE_SISWA)
            ->where('rayon_id', $validatedData['rayon_id'])
            ->find($validatedData['siswa_id']);

        if (! $siswa) {
            return back()->with('error', 'Siswa harus berasal dari Rayon yang dipilih.');
        }

        try {
            JadwalPiket::create([
                'rayon_id' => $validatedData['rayon_id'],
                'siswa_id' => $siswa->id,
                'hari' => $validatedData['hari'],
                'created_by' => $ps->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', "{$siswa->name} sudah terjadwal piket pada hari tersebut.");
        }

        return redirect()
            ->route('ps.jadwal.index', ['rayon_id' => $validatedData['rayon_id']])
            ->with('success', "Jadwal piket {$siswa->name} berhasil ditambahkan.");
    }

    // ps jadwal piket: hapus siswa dari jadwal piket rayon binaan
    public function destroy(Request $request, $id)
    {
        $jadwal = JadwalPiket::findOrFail($id);
        $rayonIds = $request->user()->binaanRayonIds();

        if (! in_array($jadwal->rayon_id, $rayonIds, true)) {
            abort(403, 'Anda tidak berhak mengubah jadwal piket Rayon ini.');
        }

        $rayonId = $jadwal->rayon_id;
        $jadwal->delete();

        return redirect()
            ->route('ps.jadwal.index', ['rayon_id' => $rayonId])
            ->with('success', 'Jadwal piket berhasil dihapus.');
    }

    // siswa jadwal piket: tampilkan jadwal piket mingguan rayon siswa
    public function siswaIndex(Request $request)
    {
        $siswa = $request->user()->load('rayon');
        $jadwal = collect();

        if ($siswa->rayon_id) {
            $jadwal = JadwalPiket::with('siswa')
                ->where('rayon_id', $siswa->rayon_id)
                ->get()
                ->groupBy('hari');
        }

        $daftarHari = JadwalPiket::HARI;

        return view('siswa.jadwal', compact('siswa', 'jadwal', 'daftarHari'));
    }
}
