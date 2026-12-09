@extends('layouts.app')
@section('title', 'Rekap Jurnal Karakter')

@section('content')
@if ($jurnals->isEmpty())
<div class="rk-card rk-card-pad">
    <x-empty icon="bi-calendar-x" text="Belum ada jurnal yang di-confirm oleh Admin." />
</div>
@else
@php
$kategoriLabel = [
'keagamaan' => 'Keagamaan',
'kesehatan' => 'Kesehatan',
'kelingkungan' => 'Kelingkungan',
'kewargaan' => 'Kewargaan',
];
$hariSingkat = [
1 => 'Sn', 2 => 'Sl', 3 => 'Rb', 4 => 'Km', 5 => 'Jm', 6 => 'Sb', 7 => 'Mg',
];
@endphp

@if ($errors->any())
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<div class="rk-card mb-4">
    <div class="rk-card-head flex-wrap">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h2>Rekap Jurnal Karakter</h2>
                <span class="badge {{ $statusLengkap === 'LENGKAP' ? 'text-bg-success' : 'text-bg-warning' }}">
                    {{ $statusLengkap }}
                </span>
            </div>
            <div class="rk-sub">
                Jurnal: <strong>{{ $selectedJurnal->nama }}</strong>
                ({{ $selectedJurnal->tanggal_mulai->format('d M Y') }} – {{ $selectedJurnal->tanggal_akhir->format('d M Y') }})
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="form-check form-switch mb-0 me-2">
                <input class="form-check-input" type="checkbox" id="toggleRincian">
                <label class="form-check-label small" for="toggleRincian">Tampilkan rincian pembiasaan</label>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if ($previousJurnal)
                <a href="{{ route('siswa.jurnal.index', ['jurnal_id' => $previousJurnal->id]) }}"
                    title="Buka {{ $previousJurnal->nama }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-slate-900 text-sm font-medium border border-slate-200 transition-colors text-decoration-none">
                    ← Minggu Sebelumnya
                </a>
                @else
                <button type="button" disabled
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 text-sm font-medium border border-slate-200 opacity-60 cursor-not-allowed">
                    ← Minggu Sebelumnya
                </button>
                @endif

                @if ($nextJurnal)
                <a href="{{ route('siswa.jurnal.index', ['jurnal_id' => $nextJurnal->id]) }}"
                    title="Buka {{ $nextJurnal->nama }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-slate-900 text-sm font-medium border border-slate-200 transition-colors text-decoration-none">
                    Minggu Selanjutnya →
                </a>
                @else
                <button type="button" disabled
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 text-sm font-medium border border-slate-200 opacity-60 cursor-not-allowed">
                    Minggu Selanjutnya →
                </button>
                @endif
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table rk-table align-middle mb-0">
            <thead>
                <tr>
                    <th style="min-width: 260px;">Pembiasaan Harian</th>
                    @foreach ($hariJurnal as $tgl)
                    <th class="text-center" style="min-width: 72px;">
                        <div>{{ $hariSingkat[$tgl->dayOfWeekIso] }}</div>
                        <div class="fw-normal text-muted" style="font-size: .72rem;">{{ $tgl->format('d/m') }}</div>
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($harians as $item)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $item->nama }}</div>
                        @if ($item->has_detail)
                        <div class="rk-sub rincian-box d-none">
                            Sub-isian: Melaksanakan &amp; Berjamaah
                        </div>
                        @else
                        <div class="rk-sub rincian-box d-none">
                            Wajib saksi (Guru / Teman / Orang Tua / Lainnya)
                        </div>
                        @endif
                    </td>
                    @foreach ($hariJurnal as $tgl)
                    @php
                    $key = $item->id . '_' . $tgl->format('Y-m-d');
                    $entry = $jurnalsByKey->get($key);
                    @endphp
                    <td class="text-center">
                        <button type="button"
                            class="btn btn-sm {{ $entry ? ($entry->melaksanakan ? 'btn-success' : 'btn-outline-danger') : 'btn-outline-secondary' }}"
                            onclick="bukaModalHarian({{ $item->id }}, @js($item->nama), {{ $item->has_detail ? 'true' : 'false' }}, '{{ $tgl->toDateString() }}', '{{ $hariSingkat[$tgl->dayOfWeekIso] }} {{ $tgl->format('d/m/Y') }}', {{ $entry ? ($entry->melaksanakan ? '1' : '0') : 'null' }}, @js($entry?->detail_isian['berjamaah'] ?? ''), @js($entry?->jenis_saksi ?? ''), @js($entry?->nama_saksi ?? ''))">
                            @if ($entry)
                            <i class="bi {{ $entry->melaksanakan ? 'bi-check-lg' : 'bi-x-lg' }}"></i>
                            @else
                            <i class="bi bi-plus"></i>
                            @endif
                        </button>
                        @if ($entry)
                        <div class="rincian-box d-none text-muted mt-1" style="font-size: .7rem;">
                            @if ($item->has_detail && isset($entry->detail_isian['berjamaah']))
                            {{ $entry->detail_isian['berjamaah'] }}
                            @elseif ($entry->jenis_saksi)
                            {{ $entry->jenis_saksi }}{{ $entry->nama_saksi ? ': ' . $entry->nama_saksi : '' }}
                            @endif
                        </div>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Pembiasaan Mingguan --}}
<div class="rk-card">
    <div class="rk-card-head">
        <div>
            <h2>Pembiasaan Mingguan</h2>
            <div class="rk-sub">Untuk Infak (Berinfaq dari Uang Saku), maksimal 1 laporan per jurnal</div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table rk-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Pembiasaan</th>
                    <th>Status Jurnal Ini</th>
                    <th>Detail</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($mingguans as $item)
                @php
                $isInfak = $item->kode === 'infak';
                $entry = $isInfak
                ? $infaksByJenis->first()
                : $jurnalsByKey->first(fn ($j) => $j->pembiasaan_id === $item->id);
                @endphp
                <tr class="{{ $entry ? '' : 'table-warning bg-opacity-10' }}">
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td>
                        @if ($entry)
                        <span class="badge text-bg-success">
                            <i class="bi bi-check-circle me-1"></i>Sudah Diisi
                        </span>
                        <span class="badge {{ $entry->melaksanakan ? 'text-bg-light border text-success' : 'text-bg-light border text-secondary' }} ms-1">
                            {{ $entry->melaksanakan ? 'Melaksanakan' : 'Tidak melaksanakan' }}
                        </span>
                        @if ($isInfak)
                        <span class="badge text-bg-secondary ms-1">
                            <i class="bi bi-lock-fill me-1"></i>Terkunci
                        </span>
                        @endif
                        @else
                        <span class="badge text-bg-warning">
                            <i class="bi bi-exclamation-circle me-1"></i>Belum Diisi
                        </span>
                        @endif
                    </td>
                    <td class="small text-muted">
                        @if ($entry)
                        @if ($entry->melaksanakan)
                        {{ $entry->tanggal->format('d M Y') }}
                        @if ($isInfak)
                        · Rp {{ number_format((float) $entry->nominal, 0, ',', '.') }}
                        @endif
                        @if ($entry->jenis_saksi)
                        · Saksi: {{ $entry->jenis_saksi }}{{ $entry->nama_saksi ? ' (' . $entry->nama_saksi . ')' : '' }}
                        @endif
                        @else
                        <span class="fst-italic">-</span>
                        @endif
                        @else
                        <span class="fst-italic">Belum ada laporan</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if ($isInfak && $entry)
                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled>
                            <i class="bi bi-lock me-1"></i>Terkunci
                        </button>
                        @elseif ($entry)
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                            onclick="bukaModalMingguan({{ $item->id }}, @js($item->nama), {{ $isInfak ? 'true' : 'false' }}, '{{ $entry?->tanggal?->toDateString() ?? '' }}', {{ $entry ? ($entry->melaksanakan ? '1' : '0') : 'null' }}, '{{ $entry?->nominal ?? '' }}', @js($entry?->jenis_saksi ?? ''), @js($entry?->nama_saksi ?? ''))">
                            <i class="bi bi-pencil me-1"></i>Ubah
                        </button>
                        @else
                        <button type="button" class="btn btn-sm btn-success"
                            onclick="bukaModalMingguan({{ $item->id }}, @js($item->nama), {{ $isInfak ? 'true' : 'false' }}, '', null, '', '', '')">
                            <i class="bi bi-plus-circle me-1"></i>Isi Laporan
                        </button>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Salat & Zikir (has_detail = true) --}}
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('siswa.jurnal.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="jurnal_id" value="{{ $selectedJurnal->id }}">
            <input type="hidden" name="pembiasaan_id" id="detail_pembiasaan_id">
            <input type="hidden" name="tanggal" id="detail_tanggal">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold">Jurnal Salat dan Zikir</h5>
                    <div class="small text-muted" id="detail_subtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold mb-3" id="detail_nama"></div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold d-block">Melaksanakan?</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="melaksanakan" id="detail_ya" value="1" required>
                        <label class="btn btn-outline-success" for="detail_ya">Ya</label>

                        <input type="radio" class="btn-check" name="melaksanakan" id="detail_tidak" value="0" required>
                        <label class="btn btn-outline-secondary" for="detail_tidak">Tidak</label>
                    </div>
                </div>

                <div class="mb-2" id="detail_berjamaah_wrap">
                    <label class="form-label small fw-semibold d-block">Berjamaah?</label>
                    <div class="d-flex flex-wrap gap-2">
                        <input type="radio" class="btn-check" name="berjamaah" id="bj_ya" value="Ya">
                        <label class="btn btn-outline-success" for="bj_ya">Ya</label>

                        <input type="radio" class="btn-check" name="berjamaah" id="bj_masbuk" value="Ya, Masbuk">
                        <label class="btn btn-outline-success" for="bj_masbuk">Ya, Masbuk</label>

                        <input type="radio" class="btn-check" name="berjamaah" id="bj_tidak" value="Tidak">
                        <label class="btn btn-outline-secondary" for="bj_tidak">Tidak</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link text-decoration-none" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Pembiasaan Umum & Infak --}}
<div class="modal fade" id="modalUmum" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('siswa.jurnal.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="jurnal_id" value="{{ $selectedJurnal->id }}">
            <input type="hidden" name="pembiasaan_id" id="umum_pembiasaan_id">
            <input type="hidden" name="tanggal" id="umum_tanggal_hidden">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="umum_title"></h5>
                    <div class="small text-muted" id="umum_subtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold d-block">Laporan</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="melaksanakan" id="umum_ya" value="1" required>
                        <label class="btn btn-outline-success" for="umum_ya">Melaksanakan</label>

                        <input type="radio" class="btn-check" name="melaksanakan" id="umum_tidak" value="0" required>
                        <label class="btn btn-outline-secondary" for="umum_tidak">Tidak melaksanakan</label>
                    </div>
                </div>

                <div class="mb-3" id="umum_pilih_hari_wrap">
                    <label class="form-label small fw-semibold d-block">
                        Tanggal/Hari Melaksanakan
                        <span class="fw-normal text-muted">({{ $selectedJurnal->tanggal_mulai->format('d M Y') }} – {{ $selectedJurnal->tanggal_akhir->format('d M Y') }})</span>
                    </label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($hariJurnal as $tgl)
                        <input type="radio" class="btn-check umum-hari-radio" name="tanggal_radio"
                            id="hari_{{ $tgl->format('Ymd') }}" value="{{ $tgl->toDateString() }}">
                        <label class="btn btn-sm btn-outline-success" for="hari_{{ $tgl->format('Ymd') }}">
                            {{ $hariSingkat[$tgl->dayOfWeekIso] }} <small>({{ $tgl->format('d/m') }})</small>
                        </label>
                        @endforeach
                    </div>
                </div>

                <div class="mb-3 d-none" id="umum_nominal_wrap">
                    <label for="umum_nominal" class="form-label small fw-semibold">Nominal Infak (Rp)</label>
                    <input type="number" step="0.01" min="0" name="nominal" id="umum_nominal"
                        class="form-control" placeholder="Contoh: 5000">
                </div>

                <div class="mb-3" id="umum_saksi_wrap">
                    <label class="form-label small fw-semibold d-block">Saksi</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach (\App\Models\JurnalIsian::JENIS_SAKSI as $idx => $saksi)
                        <input type="radio" class="btn-check" name="jenis_saksi" id="saksi_{{ $idx }}" value="{{ $saksi }}">
                        <label class="btn btn-sm btn-outline-secondary" for="saksi_{{ $idx }}">{{ $saksi }}</label>
                        @endforeach
                    </div>
                </div>

                <div class="mb-2" id="umum_nama_saksi_wrap">
                    <label for="umum_nama_saksi" class="form-label small fw-semibold">Nama Saksi</label>
                    <input type="text" name="nama_saksi" id="umum_nama_saksi"
                        class="form-control" placeholder="Ketik nama saksi"
                        pattern="^[^\d]+$" title="Nama saksi tidak boleh mengandung angka">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link text-decoration-none" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    document.getElementById('toggleRincian')?.addEventListener('change', function() {
        document.querySelectorAll('.rincian-box').forEach(el => {
            el.classList.toggle('d-none', !this.checked);
        });
    });

    document.querySelectorAll('.umum-hari-radio').forEach(radio => {
        radio.addEventListener('change', function() {
            document.getElementById('umum_tanggal_hidden').value = this.value;
        });
    });

    let currentIsInfak = false;
    let currentIsMingguan = false;
    const defaultJurnalTanggal = '{{ $selectedJurnal?->tanggal_mulai?->toDateString() ?? '' }}';

    function bukaModalHarian(id, nama, hasDetail, tanggal, labelTanggal, melaksanakan, berjamaah, jenisSaksi, namaSaksi) {
        if (hasDetail) {
            document.getElementById('detail_pembiasaan_id').value = id;
            document.getElementById('detail_tanggal').value = tanggal;
            document.getElementById('detail_nama').textContent = nama;
            document.getElementById('detail_subtitle').textContent = labelTanggal;

            document.getElementById('detail_ya').checked = melaksanakan === 1;
            document.getElementById('detail_tidak').checked = melaksanakan === 0;

            document.querySelectorAll('input[name="berjamaah"]').forEach(el => {
                el.checked = el.value === berjamaah;
            });

            toggleDetailLaporan();
            new bootstrap.Modal(document.getElementById('modalDetail')).show();
            return;
        }

        currentIsInfak = false;
        currentIsMingguan = false;
        document.getElementById('umum_pembiasaan_id').value = id;
        document.getElementById('umum_tanggal_hidden').value = tanggal;
        document.getElementById('umum_title').textContent = nama;
        document.getElementById('umum_subtitle').textContent = 'Pembiasaan Harian · ' + labelTanggal;
        document.getElementById('umum_pilih_hari_wrap').classList.add('d-none');
        document.getElementById('umum_nominal_wrap').classList.add('d-none');
        document.getElementById('umum_nominal').required = false;
        document.getElementById('umum_nominal').value = '';

        isiUmumFields(melaksanakan, jenisSaksi, namaSaksi);
        new bootstrap.Modal(document.getElementById('modalUmum')).show();
    }

    function bukaModalMingguan(id, nama, isInfak, tanggal, melaksanakan, nominal, jenisSaksi, namaSaksi) {
        currentIsInfak = isInfak;
        currentIsMingguan = true;
        document.getElementById('umum_pembiasaan_id').value = id;
        document.getElementById('umum_tanggal_hidden').value = tanggal;
        document.getElementById('umum_title').textContent = nama;
        document.getElementById('umum_subtitle').textContent = 'Pembiasaan Mingguan';
        document.getElementById('umum_pilih_hari_wrap').classList.remove('d-none');

        document.querySelectorAll('.umum-hari-radio').forEach(el => {
            el.checked = el.value === tanggal;
        });

        document.getElementById('umum_nominal').value = nominal || '';

        isiUmumFields(melaksanakan, jenisSaksi, namaSaksi);
        new bootstrap.Modal(document.getElementById('modalUmum')).show();
    }

    document.querySelectorAll('#modalDetail input[name="melaksanakan"]').forEach(radio => {
        radio.addEventListener('change', toggleDetailLaporan);
    });

    function toggleDetailLaporan() {
        const tidak = document.getElementById('detail_tidak').checked;
        document.getElementById('detail_berjamaah_wrap').classList.toggle('d-none', tidak);
        if (tidak) {
            document.querySelectorAll('input[name="berjamaah"]').forEach(el => {
                el.checked = false;
            });
        }
    }

    document.querySelectorAll('#modalUmum input[name="melaksanakan"]').forEach(radio => {
        radio.addEventListener('change', toggleUmumLaporan);
    });

    document.querySelectorAll('input[name="jenis_saksi"]').forEach(radio => {
        radio.addEventListener('change', toggleNamaSaksi);
    });

    function toggleUmumLaporan() {
        const tidak = document.getElementById('umum_tidak').checked;
        const saksiWrap = document.getElementById('umum_saksi_wrap');
        const namaWrap = document.getElementById('umum_nama_saksi_wrap');
        const namaInput = document.getElementById('umum_nama_saksi');
        const nominalWrap = document.getElementById('umum_nominal_wrap');
        const nominalInput = document.getElementById('umum_nominal');
        const saksiRadios = document.querySelectorAll('input[name="jenis_saksi"]');

        const hariWrap = document.getElementById('umum_pilih_hari_wrap');

        if (tidak) {
            hariWrap.classList.add('d-none');
            saksiWrap.classList.add('d-none');
            namaWrap.classList.add('d-none');
            nominalWrap.classList.add('d-none');
            saksiRadios.forEach(r => {
                r.required = false;
            });
            namaInput.required = false;
            nominalInput.required = false;

            if (currentIsMingguan && !document.getElementById('umum_tanggal_hidden').value) {
                document.getElementById('umum_tanggal_hidden').value = defaultJurnalTanggal;
            }
            return;
        }

        if (currentIsMingguan) {
            hariWrap.classList.remove('d-none');
        }
        saksiWrap.classList.remove('d-none');
        saksiRadios.forEach(r => {
            r.required = true;
        });

        if (currentIsInfak) {
            nominalWrap.classList.remove('d-none');
            nominalInput.required = true;
        } else {
            nominalWrap.classList.add('d-none');
            nominalInput.required = false;
        }

        toggleNamaSaksi();
    }

    function toggleNamaSaksi() {
        if (document.getElementById('umum_tidak').checked) {
            return;
        }
        const selected = document.querySelector('input[name="jenis_saksi"]:checked')?.value;
        const wrap = document.getElementById('umum_nama_saksi_wrap');
        const input = document.getElementById('umum_nama_saksi');

        if (selected === 'Orang Tua') {
            wrap.classList.add('d-none');
            input.required = false;
            input.value = '';
        } else {
            wrap.classList.remove('d-none');
            input.required = true;
        }
    }

    function isiUmumFields(melaksanakan, jenisSaksi, namaSaksi) {
        document.getElementById('umum_ya').checked = melaksanakan === 1;
        document.getElementById('umum_tidak').checked = melaksanakan === 0;
        document.querySelectorAll('input[name="jenis_saksi"]').forEach(el => {
            el.checked = el.value === jenisSaksi;
        });
        document.getElementById('umum_nama_saksi').value = namaSaksi || '';
        toggleUmumLaporan();
    }
</script>
@endpush