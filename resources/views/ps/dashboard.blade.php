@extends('layouts.app')
@section('title', 'Dashboard PS')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-diagram-3"></i></div>
            <div>
                <div class="rk-sub">Rayon Binaan</div>
                <div class="fs-4 fw-bold">{{ $rayons->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-people"></i></div>
            <div>
                <div class="rk-sub">Total Siswa Binaan</div>
                <div class="fs-4 fw-bold">{{ $totalSiswa }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-clock-history"></i></div>
            <div>
                <div class="rk-sub">Total Keterlambatan</div>
                <div class="fs-4 fw-bold">{{ $totalTerlambat }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="rk-sub">Saldo Petty Cash Infak</div>
                <div class="fs-5 fw-bold text-success">Rp {{ number_format($ringkasanInfak['total_saldo'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Rincian Saldo Petty Cash & Bendahara Rayon --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="rk-card rk-card-pad h-100">
            <div class="rk-sub mb-1">Saldo Pagi Berbagi</div>
            <div class="fs-5 fw-bold text-success">Rp {{ number_format($ringkasanInfak['pagi_berbagi_saldo'], 0, ',', '.') }}</div>
            <div class="small text-muted mt-1">
                Masuk: Rp {{ number_format($ringkasanInfak['pagi_berbagi_masuk'], 0, ',', '.') }} &middot;
                Keluar: Rp {{ number_format($ringkasanInfak['pagi_berbagi_keluar'], 0, ',', '.') }}
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-card-pad h-100">
            <div class="rk-sub mb-1">Saldo Infak Masjid</div>
            <div class="fs-5 fw-bold text-primary">Rp {{ number_format($ringkasanInfak['infak_masjid_saldo'], 0, ',', '.') }}</div>
            <div class="small text-muted mt-1">
                Masuk: Rp {{ number_format($ringkasanInfak['infak_masjid_masuk'], 0, ',', '.') }} &middot;
                Keluar: Rp {{ number_format($ringkasanInfak['infak_masjid_keluar'], 0, ',', '.') }}
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-card-pad h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="rk-sub mb-1">Bendahara Rayon</div>
                @foreach ($rayons as $r)
                    <div class="small">
                        <strong>{{ $r->nama_rayon }}:</strong>
                        @if ($r->bendahara?->user)
                            <span class="badge text-bg-success">{{ $r->bendahara->user->name }}</span>
                        @else
                            <span class="text-muted">Belum ditentukan</span>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-2">
                <a href="{{ route('ps.bendahara.index') }}" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-person-check me-1"></i>Kelola Bendahara
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Transaksi Infak Terbaru --}}
    <div class="col-lg-6">
        <div class="rk-card h-100">
            <div class="rk-card-head flex-wrap gap-2">
                <div>
                    <h2>Transaksi Infak Terbaru</h2>
                    <div class="rk-sub">Input dari Bendahara Rayon</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('ps.infak.index') }}" class="btn btn-sm btn-outline-success">Lihat Semua</a>
                    <a href="{{ route('ps.export.infak') }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Export
                    </a>
                </div>
            </div>
            @if ($recentTransaksis->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-cash-stack" text="Belum ada transaksi infak." />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table rk-table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Murid</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentTransaksis as $t)
                                <tr>
                                    <td>{{ $t->tanggal->format('d/m') }}</td>
                                    <td>
                                        <span class="badge {{ $t->jenis_infak === 'pagi_berbagi' ? 'text-bg-success' : 'text-bg-primary' }}">
                                            {{ $t->jenisLabel() }}
                                        </span>
                                    </td>
                                    <td>{{ $t->murid?->user?->name ?? $t->keterangan }}</td>
                                    <td class="text-end fw-semibold {{ $t->tipe_transaksi === 'masuk' ? 'text-success' : 'text-danger' }}">
                                        {{ $t->tipe_transaksi === 'masuk' ? '+' : '-' }} Rp {{ number_format($t->nominal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Ringkasan Siswa Binaan --}}
    <div class="col-lg-6">
        <div class="rk-card h-100">
            <div class="rk-card-head">
                <div>
                    <h2>Ringkasan Siswa Rayon Binaan</h2>
                    <div class="rk-sub">Total infak tercatat dan catatan keterlambatan</div>
                </div>
            </div>
            @if ($siswaStats->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-people" text="Belum ada siswa di Rayon binaan." />
                </div>
            @else
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table rk-table table-sm mb-0">
                        <thead class="sticky-top bg-white">
                            <tr>
                                <th>#</th>
                                <th>Nama Siswa</th>
                                <th>Rayon</th>
                                <th class="text-end">Total Infak</th>
                                <th class="text-end">Telat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($siswaStats as $idx => $s)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="fw-semibold">
                                        {{ $s->name }}
                                        @if ($s->murid?->is_bendahara)
                                            <span class="badge text-bg-success ms-1">Bendahara</span>
                                        @endif
                                    </td>
                                    <td>{{ $s->rayon?->nama_rayon ?? '-' }}</td>
                                    <td class="text-end fw-semibold text-success">Rp {{ number_format($s->total_infak, 0, ',', '.') }}</td>
                                    <td class="text-end {{ $s->total_terlambat > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                        {{ $s->total_terlambat }}x
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
