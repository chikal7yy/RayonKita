@extends('layouts.app')
@section('title', 'Dashboard Siswa')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="rk-card rk-stat h-100">
            <div class="ico"><i class="bi bi-diagram-3"></i></div>
            <div>
                <div class="rk-sub">Rayon</div>
                <div class="fw-bold">{{ $siswa->rayon?->nama_rayon ?? '-' }}</div>
                <div class="rk-sub">PS: {{ $siswa->rayon?->ps?->name ?? '-' }}</div>
                <div class="rk-sub">Bendahara: {{ $siswa->rayon?->bendahara?->user?->name ?? 'Belum ditentukan' }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat h-100">
            <div class="ico"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="rk-sub">Total Infak Pribadi</div>
                <div class="fs-4 fw-bold text-success">Rp {{ number_format($totalInfakPribadi, 0, ',', '.') }}</div>
                <div class="rk-sub">Dicatat oleh Bendahara Rayon</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat h-100">
            <div class="ico"><i class="bi bi-bell"></i></div>
            <div>
                <div class="rk-sub">Keterlambatan</div>
                <div class="fs-4 fw-bold {{ $totalKeterlambatan > 0 ? 'text-danger' : '' }}">{{ $totalKeterlambatan }} kali</div>
                <a href="{{ route('siswa.keterlambatan.index') }}" class="rk-sub text-decoration-none">Lihat riwayat &rarr;</a>
            </div>
        </div>
    </div>
</div>

@if ($siswa->isBendahara())
    <div class="alert alert-success d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <i class="bi bi-person-check-fill me-1"></i>
            Anda ditunjuk sebagai <strong>Bendahara Rayon {{ $siswa->rayon?->nama_rayon }}</strong>. Silakan kelola transaksi petty cash infak rayon.
        </div>
        <a href="{{ route('siswa.bendahara.infak.index') }}" class="btn btn-sm btn-success">
            <i class="bi bi-cash-coin me-1"></i>Buka Petty Cash Bendahara
        </a>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-5">
        <div class="rk-card h-100">
            <div class="rk-card-head">
                <div>
                    <h2>Kas Infak Rayon</h2>
                    <div class="rk-sub">Ringkasan saldo Pagi Berbagi &amp; Infak Masjid</div>
                </div>
                <a href="{{ route('siswa.infak.index') }}" class="btn btn-sm btn-outline-success">Detail</a>
            </div>
            <div class="rk-card-pad">
                <div class="mb-3 p-3 rounded-3 border bg-light">
                    <div class="small text-muted">Saldo Pagi Berbagi</div>
                    <div class="fs-5 fw-bold text-success">Rp {{ number_format($ringkasanInfak['pagi_berbagi_saldo'], 0, ',', '.') }}</div>
                </div>
                <div class="mb-3 p-3 rounded-3 border bg-light">
                    <div class="small text-muted">Saldo Infak Masjid</div>
                    <div class="fs-5 fw-bold text-primary">Rp {{ number_format($ringkasanInfak['infak_masjid_saldo'], 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-3 border">
                    <div class="small text-muted">Total Saldo Kas Infak Rayon</div>
                    <div class="fs-5 fw-bold">Rp {{ number_format($ringkasanInfak['total_saldo'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="rk-card h-100">
            <div class="rk-card-head">
                <div>
                    <h2>Riwayat Infak Saya</h2>
                    <div class="rk-sub">5 transaksi terakhir yang dicatat Bendahara</div>
                </div>
                <a href="{{ route('siswa.infak.index') }}" class="btn btn-sm btn-outline-success">Lihat Semua</a>
            </div>
            @if ($riwayatInfakTerbaru->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-wallet2" text="Belum ada catatan infak untuk Anda." />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table rk-table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatInfakTerbaru as $item)
                                <tr>
                                    <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="badge {{ $item->jenis_infak === 'pagi_berbagi' ? 'text-bg-success' : 'text-bg-primary' }}">
                                            {{ $item->jenisLabel() }}
                                        </span>
                                    </td>
                                    <td class="small">{{ $item->keterangan }}</td>
                                    <td class="text-end fw-semibold text-success">
                                        Rp {{ number_format($item->nominal, 0, ',', '.') }}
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
