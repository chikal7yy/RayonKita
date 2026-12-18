@extends('layouts.app')
@section('title', 'Dashboard Admin')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-diagram-3"></i></div>
            <div>
                <div class="rk-sub">Total Rayon</div>
                <div class="fs-4 fw-bold">{{ $totalRayon }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-person-badge"></i></div>
            <div>
                <div class="rk-sub">Pembimbing Siswa (Guru)</div>
                <div class="fs-4 fw-bold">{{ $totalPs }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-people"></i></div>
            <div>
                <div class="rk-sub">Total Murid</div>
                <div class="fs-4 fw-bold">{{ $totalSiswa }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Ringkasan Saldo Petty Cash Infak --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-sunrise"></i></div>
            <div>
                <div class="rk-sub">Saldo Pagi Berbagi</div>
                <div class="fs-5 fw-bold text-success">Rp {{ number_format($ringkasanInfak['pagi_berbagi_saldo'], 0, ',', '.') }}</div>
                <div class="rk-sub" style="font-size: .72rem;">
                    Masuk: Rp {{ number_format($ringkasanInfak['pagi_berbagi_masuk'], 0, ',', '.') }} &middot;
                    Keluar: Rp {{ number_format($ringkasanInfak['pagi_berbagi_keluar'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-building"></i></div>
            <div>
                <div class="rk-sub">Saldo Infak Masjid</div>
                <div class="fs-5 fw-bold text-primary">Rp {{ number_format($ringkasanInfak['infak_masjid_saldo'], 0, ',', '.') }}</div>
                <div class="rk-sub" style="font-size: .72rem;">
                    Masuk: Rp {{ number_format($ringkasanInfak['infak_masjid_masuk'], 0, ',', '.') }} &middot;
                    Keluar: Rp {{ number_format($ringkasanInfak['infak_masjid_keluar'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="rk-sub">Total Saldo Petty Cash</div>
                <div class="fs-5 fw-bold">Rp {{ number_format($ringkasanInfak['total_saldo'], 0, ',', '.') }}</div>
                <div class="rk-sub" style="font-size: .72rem;">
                    Masuk: Rp {{ number_format($ringkasanInfak['total_masuk'], 0, ',', '.') }} &middot;
                    Keluar: Rp {{ number_format($ringkasanInfak['total_keluar'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Tanggal & Rayon --}}
<div class="rk-card rk-card-pad mb-4">
    <form method="GET" action="{{ route('admin.dashboard') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Filter Rayon (Ringkasan Saldo)</label>
            <select name="rayon_id" class="form-select form-select-sm">
                <option value="">Semua Rayon</option>
                @foreach ($rayons as $r)
                    <option value="{{ $r->id }}" @selected($rayonId === $r->id)>{{ $r->nama_rayon }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-success flex-grow-1">Terapkan</button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="row g-4">
    {{-- Peringkat Saldo Petty Cash Infak per Rayon --}}
    <div class="col-lg-7">
        <div class="rk-card h-100">
            <div class="rk-card-head flex-wrap gap-2">
                <div>
                    <h2>Petty Cash Infak per Rayon</h2>
                    <div class="rk-sub">Saldo Pagi Berbagi &amp; Infak Masjid</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['urutan_infak' => $urutanInfak === 'desc' ? 'asc' : 'desc'])) }}"
                       class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-down-up me-1"></i>{{ $urutanInfak === 'desc' ? 'Tertinggi' : 'Terendah' }}
                    </a>
                    <a href="{{ route('admin.export.infak', ['tanggal_mulai' => $tanggalMulai, 'tanggal_akhir' => $tanggalAkhir, 'urutan_infak' => $urutanInfak]) }}"
                       class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Export
                    </a>
                </div>
            </div>
            <div class="table-responsive" style="max-height: 440px; overflow-y: auto;">
                <table class="table rk-table table-sm mb-0">
                    <thead class="sticky-top bg-white">
                        <tr>
                            <th>#</th>
                            <th>Rayon</th>
                            <th class="text-end">Pagi Berbagi</th>
                            <th class="text-end">Infak Masjid</th>
                            <th class="text-end">Total Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peringkatInfak as $idx => $row)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $row->nama_rayon }}</td>
                                <td class="text-end">Rp {{ number_format($row->saldo_pagi_berbagi, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($row->saldo_infak_masjid, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-success">Rp {{ number_format($row->total_saldo, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Statistik Keterlambatan per Rayon --}}
    <div class="col-lg-5">
        <div class="rk-card h-100">
            <div class="rk-card-head flex-wrap gap-2">
                <div>
                    <h2>Keterlambatan per Rayon</h2>
                    <div class="rk-sub">Jumlah siswa &amp; total kejadian terlambat</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['urutan_telat' => $urutanTelat === 'desc' ? 'asc' : 'desc'])) }}"
                       class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-down-up me-1"></i>{{ $urutanTelat === 'desc' ? 'Terbanyak' : 'Tersedikit' }}
                    </a>
                    <a href="{{ route('admin.export.keterlambatan', ['tanggal_mulai' => $tanggalMulai, 'tanggal_akhir' => $tanggalAkhir, 'urutan_telat' => $urutanTelat]) }}"
                       class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Export
                    </a>
                </div>
            </div>
            <div class="table-responsive" style="max-height: 440px; overflow-y: auto;">
                <table class="table rk-table table-sm mb-0">
                    <thead class="sticky-top bg-white">
                        <tr>
                            <th>#</th>
                            <th>Rayon</th>
                            <th class="text-end">Siswa</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($statistikKeterlambatan as $idx => $row)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $row->nama_rayon }}</td>
                                <td class="text-end">{{ $row->siswa_terlambat }}</td>
                                <td class="text-end fw-semibold {{ $row->total_terlambat > 0 ? 'text-danger' : 'text-muted' }}">
                                    {{ $row->total_terlambat }} kali
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
