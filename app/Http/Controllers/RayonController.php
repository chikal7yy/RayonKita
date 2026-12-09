<?php

namespace App\Http\Controllers;

use App\Models\Rayon;

class RayonController extends Controller
{
    public function index()
    {
        $rayons = Rayon::with('ps')
            ->withCount('siswas')
            ->orderBy('nama_rayon')
            ->get();

        return view('admin.rayon.index', compact('rayons'));
    }

    public function show($id)
    {
        $rayon = Rayon::with([
            'ps',
            'siswas' => fn ($q) => $q->orderBy('name'),
        ])->findOrFail($id);

        return view('admin.rayon.show', compact('rayon'));
    }
}
