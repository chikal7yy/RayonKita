<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Models\JurnalIsian;
use App\Models\Pembiasaan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JurnalController extends Controller
{
    // admin jurnal: tampilkan daftar periode jurnal
    public function adminIndex()
    {
        $jurnals = Jurnal::with('creator')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $latestJurnal = Jurnal::orderByDesc('tanggal_akhir')
            ->orderByDesc('id')
            ->first();

        $nextTanggalMulai = $latestJurnal
            ? $latestJurnal->tanggal_akhir->copy()->addDay()
            : null;
        $nextTanggalAkhir = $nextTanggalMulai
            ? $nextTanggalMulai->copy()->addDays(6)
            : null;

        return view('admin.jurnal.index', compact(
            'jurnals',
            'latestJurnal',
            'nextTanggalMulai',
            'nextTanggalAkhir'
        ));
    }

    // admin jurnal: buat draft periode jurnal baru (otomatis 7 hari)
    public function adminStore(Request $request)
    {
        $latestJurnal = Jurnal::orderByDesc('tanggal_akhir')
            ->orderByDesc('id')
            ->first();

        $validatedData = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => [$latestJurnal ? 'nullable' : 'required', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama.required' => 'Nama jurnal wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi untuk jurnal pertama.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_akhir.date' => 'Format tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ]);

        $tanggalMulai = ! empty($validatedData['tanggal_mulai'])
            ? Carbon::parse($validatedData['tanggal_mulai'])->startOfDay()
            : $latestJurnal->tanggal_akhir->copy()->addDay()->startOfDay();

        $tanggalAkhir = ! empty($validatedData['tanggal_akhir'])
            ? Carbon::parse($validatedData['tanggal_akhir'])->startOfDay()
            : $tanggalMulai->copy()->addDays(6);

        // Cegah jurnal bertabrakan tanggal
        $bentrok = Jurnal::query()
            ->where('tanggal_mulai', '<=', $tanggalAkhir->toDateString())
            ->where('tanggal_akhir', '>=', $tanggalMulai->toDateString())
            ->exists();

        if ($bentrok) {
            return back()
                ->withErrors(['tanggal_mulai' => 'Rentang tanggal (' . $tanggalMulai->format('d M Y') . ' – ' . $tanggalAkhir->format('d M Y') . ') bertabrakan dengan jurnal yang sudah ada.'])
                ->withInput();
        }

        Jurnal::create([
            'nama' => $validatedData['nama'],
            'tanggal_mulai' => $tanggalMulai->toDateString(),
            'tanggal_akhir' => $tanggalAkhir->toDateString(),
            'is_confirmed' => false,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Jurnal berhasil dibuat (belum di-confirm).');
    }

    // admin jurnal: ubah nama dan rentang tanggal periode jurnal
    public function adminUpdate(Request $request, $id)
    {
        $jurnal = Jurnal::findOrFail($id);

        $validatedData = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_akhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama.required' => 'Nama jurnal wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_akhir.required' => 'Tanggal akhir wajib diisi.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ]);

        // Cegah jurnal bertabrakan tanggal dengan jurnal lain
        $bentrok = Jurnal::query()
            ->where('id', '!=', $jurnal->id)
            ->where('tanggal_mulai', '<=', $validatedData['tanggal_akhir'])
            ->where('tanggal_akhir', '>=', $validatedData['tanggal_mulai'])
            ->exists();

        if ($bentrok) {
            return back()
                ->withErrors(['tanggal_mulai' => 'Rentang tanggal bertabrakan dengan jurnal yang sudah ada.'])
                ->withInput();
        }

        $jurnal->update([
            'nama' => $validatedData['nama'],
            'tanggal_mulai' => $validatedData['tanggal_mulai'],
            'tanggal_akhir' => $validatedData['tanggal_akhir'],
        ]);

        return back()->with('success', "Jurnal {$jurnal->nama} berhasil diperbarui.");
    }

    // admin jurnal: konfirmasi jurnal agar aktif di halaman siswa
    public function confirm($id)
    {
        $jurnal = Jurnal::findOrFail($id);

        if ($jurnal->is_confirmed) {
            return back()->with('error', 'Jurnal ini sudah di-confirm sebelumnya.');
        }

        $jurnal->update([
            'is_confirmed' => true,
            'confirmed_at' => now(),
        ]);

        return back()->with('success', "Jurnal {$jurnal->nama} berhasil di-confirm dan sekarang tampil di halaman siswa.");
    }

    // admin jurnal: hapus periode jurnal beserta isiannya
    public function destroy($id)
    {
        $jurnal = Jurnal::findOrFail($id);
        $nama = $jurnal->nama;
        $jurnal->delete();

        return back()->with('success', "Jurnal {$nama} berhasil dihapus.");
    }

    //siswa

    // siswa jurnal karakter: tampilkan rekap jurnal harian dan mingguan siswa
    public function index(Request $request)
    {
        $user = $request->user();
        $jurnals = Jurnal::confirmed()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $selectedJurnal = null;
        $previousJurnal = null;
        $nextJurnal = null;

        if ($jurnals->isNotEmpty()) {
            $jurnalId = $request->integer('jurnal_id');
            $selectedJurnal = $jurnalId
                ? $jurnals->firstWhere('id', $jurnalId)
                : $jurnals->first();
            $selectedJurnal ??= $jurnals->first();
        }

        $pembiasaans = Pembiasaan::orderBy('urutan')->get();
        $harians = $pembiasaans->where('tipe', Pembiasaan::TIPE_HARIAN);
        $mingguans = $pembiasaans->where('tipe', Pembiasaan::TIPE_MINGGUAN);

        $hariJurnal = [];
        $jurnalsByKey = collect();
        $infaksByJenis = collect();
        $statusLengkap = 'BELUM LENGKAP';

        if ($selectedJurnal) {
            $previousJurnal = Jurnal::confirmed()
                ->where(function ($query) use ($selectedJurnal) {
                    $query->where('tanggal_mulai', '<', $selectedJurnal->tanggal_mulai)
                        ->orWhere(function ($q) use ($selectedJurnal) {
                            $q->where('tanggal_mulai', $selectedJurnal->tanggal_mulai)
                                ->where('id', '<', $selectedJurnal->id);
                        });
                })
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->first();

            $nextJurnal = Jurnal::confirmed()
                ->where(function ($query) use ($selectedJurnal) {
                    $query->where('tanggal_mulai', '>', $selectedJurnal->tanggal_mulai)
                        ->orWhere(function ($q) use ($selectedJurnal) {
                            $q->where('tanggal_mulai', $selectedJurnal->tanggal_mulai)
                                ->where('id', '>', $selectedJurnal->id);
                        });
                })
                ->orderBy('tanggal_mulai')
                ->orderBy('id')
                ->first();

            foreach (CarbonPeriod::create($selectedJurnal->tanggal_mulai, $selectedJurnal->tanggal_akhir) as $date) {
                $hariJurnal[] = $date->copy();
            }

            $isians = JurnalIsian::where('user_id', $user->id)
                ->where('periode_id', $selectedJurnal->id)
                ->get();

            $jurnalsByKey = $isians->keyBy(function (JurnalIsian $j) {
                return $j->pembiasaan_id . '_' . $j->tanggal->format('Y-m-d');
            });
            $infaksByJenis = $isians->whereNotNull('jenis_infak')->keyBy('jenis_infak');
            $mingguanByPembiasaan = $isians->keyBy('pembiasaan_id');

            $totalHarianWajib = $pembiasaans->where('tipe', Pembiasaan::TIPE_HARIAN)->count() * count($hariJurnal);
            $terisiHarian = $isians->whereNull('jenis_infak')
                ->filter(function ($j) use ($pembiasaans) {
                    return $pembiasaans->firstWhere('id', $j->pembiasaan_id)?->tipe === Pembiasaan::TIPE_HARIAN;
                })
                ->count();

            $terisiMingguan = $mingguans->filter(function ($m) use ($mingguanByPembiasaan, $infaksByJenis) {
                if ($m->kode === 'infak') {
                    return $infaksByJenis->isNotEmpty();
                }

                return $mingguanByPembiasaan->has($m->id);
            })->count();

            if ($totalHarianWajib > 0 && $terisiHarian >= $totalHarianWajib && $terisiMingguan >= $mingguans->count()) {
                $statusLengkap = 'LENGKAP';
            }
        }

        return view('siswa.jurnal.index', compact(
            'jurnals',
            'selectedJurnal',
            'previousJurnal',
            'nextJurnal',
            'hariJurnal',
            'harians',
            'mingguans',
            'jurnalsByKey',
            'infaksByJenis',
            'statusLengkap'
        ));
    }

    // siswa jurnal karakter: simpan isian pembiasaan harian dan mingguan
    public function store(Request $request)
    {
        $user = $request->user();

        $validatedData = $request->validate([
            'jurnal_id' => ['required', 'integer', 'exists:tb_periodes,id'],
            'pembiasaan_id' => ['required', 'integer', 'exists:tb_pembiasaans,id'],
            'tanggal' => ['required', 'date'],
            'melaksanakan' => ['required', 'boolean'],
        ]);

        $jurnal = Jurnal::confirmed()->findOrFail($validatedData['jurnal_id']);
        $pembiasaan = Pembiasaan::findOrFail($validatedData['pembiasaan_id']);

        $tanggal = Carbon::parse($validatedData['tanggal'])->startOfDay();
        if ($tanggal->lt($jurnal->tanggal_mulai) || $tanggal->gt($jurnal->tanggal_akhir)) {
            return back()->with('error', 'Tanggal harus berada dalam rentang jurnal yang dipilih.');
        }

        $melaksanakan = (bool) $validatedData['melaksanakan'];

        if ($pembiasaan->kode === 'infak') {
            return $this->simpanInfak($request, $user->id, $jurnal, $pembiasaan, $tanggal, $melaksanakan);
        }

        if ($pembiasaan->has_detail) {
            $detail = $melaksanakan
                ? $request->validate(['berjamaah' => ['nullable', Rule::in(['Ya', 'Ya, Masbuk', 'Tidak'])]])
                : [];

            JurnalIsian::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'periode_id' => $jurnal->id,
                    'pembiasaan_id' => $pembiasaan->id,
                    'tanggal' => $tanggal->toDateString(),
                ],
                [
                    'melaksanakan' => $melaksanakan,
                    'detail_isian' => ($melaksanakan && isset($detail['berjamaah'])) ? ['berjamaah' => $detail['berjamaah']] : null,
                ]
            );

            return redirect()->route('siswa.jurnal.index', ['jurnal_id' => $jurnal->id]);
        }

        if (! $melaksanakan) {
            JurnalIsian::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'periode_id' => $jurnal->id,
                    'pembiasaan_id' => $pembiasaan->id,
                    'tanggal' => $tanggal->toDateString(),
                ],
                [
                    'melaksanakan' => false,
                    'jenis_saksi' => null,
                    'nama_saksi' => null,
                ]
            );

            return redirect()->route('siswa.jurnal.index', ['jurnal_id' => $jurnal->id]);
        }

        $saksi = $request->validate([
            'jenis_saksi' => ['required', Rule::in(JurnalIsian::JENIS_SAKSI)],
            'nama_saksi' => [
                Rule::requiredIf(function () use ($request) {
                    return $request->input('jenis_saksi') !== 'Orang Tua';
                }),
                'nullable',
                'string',
                'max:100',
                'regex:/^[^\d]+$/u',
            ],
        ], [
            'jenis_saksi.required' => 'Jenis saksi wajib dipilih.',
            'nama_saksi.required' => 'Nama saksi wajib diisi.',
            'nama_saksi.regex' => 'Nama saksi tidak boleh mengandung angka.',
        ]);

        JurnalIsian::updateOrCreate(
            [
                'user_id' => $user->id,
                'periode_id' => $jurnal->id,
                'pembiasaan_id' => $pembiasaan->id,
                'tanggal' => $tanggal->toDateString(),
            ],
            [
                'melaksanakan' => true,
                'jenis_saksi' => $saksi['jenis_saksi'],
                'nama_saksi' => $saksi['jenis_saksi'] === 'Orang Tua' ? null : trim((string) $saksi['nama_saksi']),
            ]
        );

        return redirect()->route('siswa.jurnal.index', ['jurnal_id' => $jurnal->id]);
    }

    // siswa jurnal karakter: simpan atau perbarui laporan infak (maksimal 1 kali per periode)
    private function simpanInfak(
        Request $request,
        int $userId,
        Jurnal $jurnal,
        Pembiasaan $pembiasaan,
        Carbon $tanggal,
        bool $melaksanakan
    ) {
        $jenisInfak = JurnalIsian::INFAK_PAGI_BERBAGI;

        $validatedData = $melaksanakan
            ? $request->validate([
                'nominal' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
                'jenis_saksi' => ['required', Rule::in(JurnalIsian::JENIS_SAKSI)],
                'nama_saksi' => [
                    Rule::requiredIf(function () use ($request) {
                        return $request->input('jenis_saksi') !== 'Orang Tua';
                    }),
                    'nullable',
                    'string',
                    'max:100',
                    'regex:/^[^\d]+$/u',
                ],
            ], [
                'nominal.required' => 'Nominal infak wajib diisi.',
                'nominal.numeric' => 'Nominal infak harus berupa angka.',
                'nominal.min' => 'Nominal infak tidak boleh negatif.',
                'jenis_saksi.required' => 'Jenis saksi wajib dipilih.',
                'nama_saksi.required' => 'Nama saksi wajib diisi.',
                'nama_saksi.regex' => 'Nama saksi tidak boleh mengandung angka.',
            ])
            : [];

        JurnalIsian::updateOrCreate(
            [
                'user_id' => $userId,
                'periode_id' => $jurnal->id,
                'jenis_infak' => $jenisInfak,
            ],
            [
                'pembiasaan_id' => $pembiasaan->id,
                'tanggal' => $tanggal->toDateString(),
                'melaksanakan' => $melaksanakan,
                'nominal' => $melaksanakan ? $validatedData['nominal'] : 0,
                'jenis_saksi' => $melaksanakan ? $validatedData['jenis_saksi'] : null,
                'nama_saksi' => ($melaksanakan && $validatedData['jenis_saksi'] !== 'Orang Tua')
                    ? trim((string) $validatedData['nama_saksi'])
                    : null,
            ]
        );

        return redirect()->route('siswa.jurnal.index', ['jurnal_id' => $jurnal->id]);
    }
}
