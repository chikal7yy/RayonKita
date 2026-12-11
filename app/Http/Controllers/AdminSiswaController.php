<?php

namespace App\Http\Controllers;

use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSiswaController extends Controller
{
    /** Tampilkan daftar murid dengan pencarian dan filter rayon. */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $rayonId = $request->integer('rayon_id') ?: null;

        $rayons = Rayon::orderBy('nama_rayon')->get();

        $siswas = User::query()
            ->with('rayon')
            ->where('role', User::ROLE_SISWA)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($rayonId, fn ($query) => $query->where('rayon_id', $rayonId))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.siswa.index', compact('siswas', 'rayons', 'search', 'rayonId'));
    }

    /** Tampilkan detail lengkap murid. */
    public function show(int $id): View
    {
        $siswa = User::query()
            ->with([
                'rayon.ps',
                'keterlambatans' => fn ($query) => $query->with('ps')->latest('tanggal')->latest('jam'),
                'jadwalPikets',
            ])
            ->where('role', User::ROLE_SISWA)
            ->findOrFail($id);

        $totalKeterlambatan = $siswa->keterlambatans->count();
        $totalPembiasaan = $siswa->jurnals()->where('melaksanakan', true)->count();
        $totalInfak = (float) $siswa->jurnals()
            ->where('melaksanakan', true)
            ->whereNotNull('jenis_infak')
            ->sum('nominal');
        $rayons = Rayon::orderBy('nama_rayon')->get();

        return view('admin.siswa.show', compact(
            'siswa',
            'totalKeterlambatan',
            'totalPembiasaan',
            'totalInfak',
            'rayons'
        ));
    }

    /** Simpan data murid baru. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:tb_users,email'],
            'rayon_id' => ['required', 'exists:tb_rayons,id'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama murid wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'rayon_id.required' => 'Rayon wajib dipilih.',
            'rayon_id.exists' => 'Rayon tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'rayon_id' => $validated['rayon_id'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_SISWA,
        ]);

        return redirect()
            ->route('admin.siswa.index')
            ->with('success', 'Data murid berhasil ditambahkan.');
    }

    /** Perbarui data murid. */
    public function update(Request $request, int $id): RedirectResponse
    {
        $siswa = User::where('role', User::ROLE_SISWA)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('tb_users', 'email')->ignore($siswa->id)],
            'rayon_id' => ['required', 'exists:tb_rayons,id'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama murid wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan pengguna lain.',
            'rayon_id.required' => 'Rayon wajib dipilih.',
            'rayon_id.exists' => 'Rayon tidak valid.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'rayon_id' => $validated['rayon_id'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $siswa->update($data);

        return back()->with('success', 'Data murid berhasil diperbarui.');
    }

    /** Hapus data murid. */
    public function destroy(int $id): RedirectResponse
    {
        $siswa = User::where('role', User::ROLE_SISWA)->findOrFail($id);
        $siswa->delete();

        return back()->with('success', 'Data murid berhasil dihapus.');
    }
}
