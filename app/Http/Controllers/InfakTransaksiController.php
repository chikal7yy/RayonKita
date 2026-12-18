<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\InfakTransaksi;
use App\Models\Murid;
use App\Models\Rayon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InfakTransaksiController extends Controller
{
    /** Bendahara: halaman petty cash infak rayon (ringkasan saldo + buku transaksi). */
    public function bendaharaIndex(Request $request): View
    {
        $user = $request->user()->load('murid.rayon.ps.guru');
        $murid = $user->murid;
        $rayon = $murid->rayon;

        $jenisFilter = $request->input('jenis_infak');
        $tipeFilter = $request->input('tipe_transaksi');
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalAkhir = $request->input('tanggal_akhir');

        $ringkasan = InfakTransaksi::ringkasanSaldo([$rayon->id]);

        $transaksis = $this->queryTransaksis(
            [$rayon->id],
            $jenisFilter,
            $tipeFilter,
            $tanggalMulai,
            $tanggalAkhir
        );

        $murids = Murid::with('user')
            ->where('rayon_id', $rayon->id)
            ->get()
            ->sortBy(fn (Murid $m) => $m->user?->name ?? '')
            ->values();

        $gurus = Guru::with('user')->get()
            ->sortBy(fn (Guru $g) => $g->user?->name ?? '')
            ->values();

        $defaultGuruId = $rayon->ps?->guru?->id;

        return view('siswa.bendahara.infak', compact(
            'rayon',
            'ringkasan',
            'transaksis',
            'murids',
            'gurus',
            'defaultGuruId',
            'jenisFilter',
            'tipeFilter',
            'tanggalMulai',
            'tanggalAkhir'
        ));
    }

    /** Bendahara: simpan transaksi pemasukan atau pengeluaran petty cash infak. */
    public function bendaharaStore(Request $request): RedirectResponse
    {
        $user = $request->user()->load('murid.rayon');
        $rayonId = (int) $user->murid->rayon_id;

        $validated = $this->validateTransaksi($request, $rayonId);

        if ($validated['tipe_transaksi'] === InfakTransaksi::TIPE_KELUAR) {
            $saldoSaatIni = InfakTransaksi::hitungSaldo($rayonId, $validated['jenis_infak']);
            if ((float) $validated['nominal'] > $saldoSaatIni) {
                $jenisLabel = InfakTransaksi::JENIS_INFAK[$validated['jenis_infak']];
                return back()
                    ->withErrors(['nominal' => "Saldo {$jenisLabel} tidak mencukupi (tersedia Rp " . number_format($saldoSaatIni, 0, ',', '.') . ').'])
                    ->withInput();
            }
        }

        InfakTransaksi::create([
            'kode_transaksi' => InfakTransaksi::generateKode($validated['tanggal']),
            'rayon_id' => $rayonId,
            'murid_id' => $validated['murid_id'] ?? null,
            'guru_id' => $validated['guru_id'] ?? null,
            'jenis_infak' => $validated['jenis_infak'],
            'tipe_transaksi' => $validated['tipe_transaksi'],
            'nominal' => $validated['nominal'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => trim($validated['keterangan']),
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Transaksi petty cash infak berhasil dicatat.');
    }

    /** Bendahara: perbarui transaksi infak rayonnya. */
    public function bendaharaUpdate(Request $request, int $id): RedirectResponse
    {
        $user = $request->user()->load('murid');
        $rayonId = (int) $user->murid->rayon_id;

        $transaksi = InfakTransaksi::where('rayon_id', $rayonId)->findOrFail($id);
        $validated = $this->validateTransaksi($request, $rayonId);

        // Cek proyeksi saldo agar tidak minus setelah perubahan
        $saldoTanpaTransaksi = InfakTransaksi::hitungSaldo($rayonId, $validated['jenis_infak'], $transaksi->id);
        $dampakBaru = $validated['tipe_transaksi'] === InfakTransaksi::TIPE_MASUK
            ? (float) $validated['nominal']
            : -(float) $validated['nominal'];

        if (($saldoTanpaTransaksi + $dampakBaru) < 0) {
            return back()
                ->withErrors(['nominal' => 'Perubahan gagal karena akan membuat saldo kas menjadi minus.'])
                ->withInput();
        }

        $transaksi->update([
            'murid_id' => $validated['murid_id'] ?? null,
            'guru_id' => $validated['guru_id'] ?? null,
            'jenis_infak' => $validated['jenis_infak'],
            'tipe_transaksi' => $validated['tipe_transaksi'],
            'nominal' => $validated['nominal'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => trim($validated['keterangan']),
        ]);

        return back()->with('success', "Transaksi {$transaksi->kode_transaksi} berhasil diperbarui.");
    }

    /** Bendahara: hapus transaksi infak rayonnya. */
    public function bendaharaDestroy(Request $request, int $id): RedirectResponse
    {
        $user = $request->user()->load('murid');
        $rayonId = (int) $user->murid->rayon_id;

        $transaksi = InfakTransaksi::where('rayon_id', $rayonId)->findOrFail($id);

        if ($transaksi->tipe_transaksi === InfakTransaksi::TIPE_MASUK) {
            $saldoTanpaTransaksi = InfakTransaksi::hitungSaldo($rayonId, $transaksi->jenis_infak, $transaksi->id);
            if ($saldoTanpaTransaksi < 0) {
                return back()->with('error', 'Transaksi pemasukan tidak dapat dihapus karena saldo sudah digunakan untuk pengeluaran.');
            }
        }

        $kode = $transaksi->kode_transaksi;
        $transaksi->delete();

        return back()->with('success', "Transaksi {$kode} berhasil dihapus.");
    }

    /** PS: pantau petty cash & transaksi infak rayon binaan. */
    public function psIndex(Request $request): View
    {
        $ps = $request->user();
        $rayons = $ps->rayonBinaan()->with('bendahara.user')->orderBy('nama_rayon')->get();
        $binaanRayonIds = $rayons->pluck('id')->all();

        $selectedRayonId = $request->integer('rayon_id') ?: null;
        if ($selectedRayonId && ! in_array($selectedRayonId, $binaanRayonIds, true)) {
            $selectedRayonId = null;
        }

        $filterRayonIds = $selectedRayonId ? [$selectedRayonId] : $binaanRayonIds;
        $jenisFilter = $request->input('jenis_infak');
        $tipeFilter = $request->input('tipe_transaksi');
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalAkhir = $request->input('tanggal_akhir');

        $ringkasan = InfakTransaksi::ringkasanSaldo($filterRayonIds);
        $transaksis = $this->queryTransaksis(
            $filterRayonIds,
            $jenisFilter,
            $tipeFilter,
            $tanggalMulai,
            $tanggalAkhir
        );

        return view('ps.infak.index', compact(
            'rayons',
            'selectedRayonId',
            'ringkasan',
            'transaksis',
            'jenisFilter',
            'tipeFilter',
            'tanggalMulai',
            'tanggalAkhir'
        ));
    }

    /** Admin: pantau petty cash & transaksi infak seluruh rayon. */
    public function adminIndex(Request $request): View
    {
        $rayons = Rayon::with('bendahara.user')->orderBy('nama_rayon')->get();
        $selectedRayonId = $request->integer('rayon_id') ?: null;
        $filterRayonIds = $selectedRayonId ? [$selectedRayonId] : null;

        $jenisFilter = $request->input('jenis_infak');
        $tipeFilter = $request->input('tipe_transaksi');
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalAkhir = $request->input('tanggal_akhir');

        $ringkasan = InfakTransaksi::ringkasanSaldo($filterRayonIds);
        $transaksis = $this->queryTransaksis(
            $filterRayonIds,
            $jenisFilter,
            $tipeFilter,
            $tanggalMulai,
            $tanggalAkhir
        );

        return view('admin.infak.index', compact(
            'rayons',
            'selectedRayonId',
            'ringkasan',
            'transaksis',
            'jenisFilter',
            'tipeFilter',
            'tanggalMulai',
            'tanggalAkhir'
        ));
    }

    /** Siswa: lihat riwayat infak pribadi dan ringkasan kas infak rayon (read-only). */
    public function siswaIndex(Request $request): View
    {
        $siswa = $request->user()->load('murid.rayon.bendahara.user');
        $murid = $siswa->murid;
        $rayon = $murid?->rayon ?? $siswa->rayon;

        $ringkasan = $rayon
            ? InfakTransaksi::ringkasanSaldo([$rayon->id])
            : InfakTransaksi::ringkasanSaldo([]);

        $riwayatPribadi = $murid
            ? InfakTransaksi::with(['guru.user', 'creator'])
                ->where('murid_id', $murid->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
            : collect();

        $totalPribadiPagiBerbagi = (float) $riwayatPribadi
            ->where('jenis_infak', InfakTransaksi::INFAK_PAGI_BERBAGI)
            ->where('tipe_transaksi', InfakTransaksi::TIPE_MASUK)
            ->sum('nominal');

        $totalPribadiMasjid = (float) $riwayatPribadi
            ->where('jenis_infak', InfakTransaksi::INFAK_MASJID)
            ->where('tipe_transaksi', InfakTransaksi::TIPE_MASUK)
            ->sum('nominal');

        return view('siswa.infak.index', compact(
            'siswa',
            'rayon',
            'ringkasan',
            'riwayatPribadi',
            'totalPribadiPagiBerbagi',
            'totalPribadiMasjid'
        ));
    }

    /**
     * Validasi input transaksi petty cash infak.
     *
     * @return array<string, mixed>
     */
    private function validateTransaksi(Request $request, int $rayonId): array
    {
        return $request->validate([
            'jenis_infak' => ['required', Rule::in(array_keys(InfakTransaksi::JENIS_INFAK))],
            'tipe_transaksi' => ['required', Rule::in(array_keys(InfakTransaksi::TIPE_TRANSAKSI))],
            'murid_id' => [
                'nullable',
                'integer',
                Rule::exists('tb_murids', 'id')->where('rayon_id', $rayonId),
            ],
            'guru_id' => ['nullable', 'integer', 'exists:tb_gurus,id'],
            'nominal' => ['required', 'numeric', 'min:100', 'max:9999999999.99'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'jenis_infak.required' => 'Jenis infak wajib dipilih.',
            'tipe_transaksi.required' => 'Tipe transaksi wajib dipilih.',
            'murid_id.exists' => 'Murid harus berasal dari rayon Anda.',
            'guru_id.exists' => 'Data guru tidak valid.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.min' => 'Nominal minimal Rp 100.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal transaksi tidak boleh di masa depan.',
            'keterangan.required' => 'Keterangan transaksi wajib diisi.',
        ]);
    }

    /**
     * Query transaksi infak dengan filter standar.
     *
     * @param  array<int>|null  $rayonIds
     */
    private function queryTransaksis(
        ?array $rayonIds,
        ?string $jenisFilter,
        ?string $tipeFilter,
        ?string $tanggalMulai,
        ?string $tanggalAkhir
    ) {
        return InfakTransaksi::with(['rayon', 'murid.user', 'guru.user', 'creator'])
            ->when($rayonIds !== null, function ($q) use ($rayonIds) {
                return empty($rayonIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('rayon_id', $rayonIds);
            })
            ->when($jenisFilter && array_key_exists($jenisFilter, InfakTransaksi::JENIS_INFAK), fn ($q) => $q->where('jenis_infak', $jenisFilter))
            ->when($tipeFilter && array_key_exists($tipeFilter, InfakTransaksi::TIPE_TRANSAKSI), fn ($q) => $q->where('tipe_transaksi', $tipeFilter))
            ->when($tanggalMulai, fn ($q) => $q->whereDate('tanggal', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('tanggal', '<=', $tanggalAkhir))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
