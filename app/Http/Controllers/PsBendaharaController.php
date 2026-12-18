<?php

namespace App\Http\Controllers;

use App\Models\Murid;
use App\Models\Rayon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PsBendaharaController extends Controller
{
    /** Tampilkan daftar rayon binaan PS dan penetapan bendahara. */
    public function index(Request $request): View
    {
        $ps = $request->user();
        $rayons = $ps->rayonBinaan()
            ->with([
                'murids' => fn ($q) => $q->with('user')->get(),
                'bendahara.user',
            ])
            ->orderBy('nama_rayon')
            ->get();

        // Sort murids by user name in PHP for clean ordering
        $rayons->each(function (Rayon $rayon) {
            $rayon->setRelation(
                'murids',
                $rayon->murids->sortBy(fn (Murid $m) => $m->user?->name ?? '')->values()
            );
        });

        return view('ps.bendahara.index', compact('rayons'));
    }

    /** Tetapkan seorang murid di rayon binaan sebagai bendahara rayon. */
    public function assign(Request $request): RedirectResponse
    {
        $ps = $request->user();
        $binaanRayonIds = $ps->binaanRayonIds();

        $validated = $request->validate([
            'rayon_id' => ['required', 'integer', Rule::in($binaanRayonIds)],
            'murid_id' => ['required', 'integer', 'exists:tb_murids,id'],
        ], [
            'rayon_id.required' => 'Rayon wajib dipilih.',
            'rayon_id.in' => 'Rayon bukan binaan Anda.',
            'murid_id.required' => 'Murid wajib dipilih.',
            'murid_id.exists' => 'Data murid tidak ditemukan.',
        ]);

        $murid = Murid::with('user')
            ->where('id', $validated['murid_id'])
            ->where('rayon_id', $validated['rayon_id'])
            ->first();

        if (! $murid) {
            return back()->with('error', 'Murid bukan anggota rayon yang dipilih.');
        }

        DB::transaction(function () use ($validated, $murid): void {
            Murid::where('rayon_id', $validated['rayon_id'])
                ->update(['is_bendahara' => false]);

            $murid->update(['is_bendahara' => true]);
        });

        return back()->with('success', ($murid->user?->name ?? 'Murid') . ' berhasil ditetapkan sebagai Bendahara Rayon.');
    }

    /** Cabut status bendahara dari murid di rayon binaan. */
    public function revoke(Request $request, int $muridId): RedirectResponse
    {
        $binaanRayonIds = $request->user()->binaanRayonIds();

        $murid = Murid::with('user')
            ->whereIn('rayon_id', $binaanRayonIds)
            ->findOrFail($muridId);

        $murid->update(['is_bendahara' => false]);

        return back()->with('success', 'Status bendahara ' . ($murid->user?->name ?? 'murid') . ' berhasil dicabut.');
    }
}
