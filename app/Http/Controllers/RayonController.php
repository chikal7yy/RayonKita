<?php

namespace App\Http\Controllers;

use App\Models\Rayon;

class RayonController extends Controller
{
    // admin rayon: tampilkan daftar rayon beserta PS dan jumlah siswa (read-only)
    public function index()
    {
        $rayons = Rayon::with('ps')
            ->withCount('siswas')
            ->orderBy('nama_rayon')
            ->get();

        return view('admin.rayon.index', compact('rayons'));
    }

    // admin rayon: tampilkan daftar anggota siswa pada rayon terpilih (read-only)
    public function show($id)
    {
        $rayon = Rayon::with([
            'ps',
            'siswas' => function ($q) {
                return $q->orderBy('name');
            },
        ])->findOrFail($id);

        return view('admin.rayon.show', compact('rayon'));
    }
}