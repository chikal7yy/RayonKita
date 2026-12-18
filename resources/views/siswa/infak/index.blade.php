@extends('layouts.app')
@section('title', 'Infak Rayon')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-sunrise"></i></div>
            <div>
                <div class="rk-sub">Pagi Berbagi Saya</div>
                <div class="fs-5 fw-bold text-success">Rp {{ number_format($totalPribadiPagiBerbagi, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-building"></i></div>
            <div>
                <div class="rk-sub">Infak Masjid Saya</div>
                <div class="fs-5 fw-bold text-primary">Rp {{ number_format($totalPribadiMasjid, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="rk-sub">Total Saldo Kas Rayon</div>
                <div class="fs-5 fw-bold">Rp {{ number_format($ringkasan['total_saldo'], 0, ',', '.') }}</div>
                <div class="rk-sub" style="font-size: .72rem;">
                    Bendahara: {{ $rayon?->bendahara?->user?->name ?? 'Belum ditentukan' }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="rk-card">
    <div class="rk-card-head">
        <div>
            <h2>Riwayat Infak Pribadi</h2>
            <div class="rk-sub">Seluruh catatan infak Pagi Berbagi &amp; Infak Masjid Anda yang diinput oleh Bendahara Rayon</div>
        </div>
    </div>
    @if ($riwayatPribadi->isEmpty())
        <div class="rk-card-pad">
            <x-empty icon="bi-wallet2" text="Belum ada catatan infak untuk Anda." />
        </div>
    @else
        <div class="table-responsive">
            <table class="table rk-table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Jenis Infak</th>
                        <th>Guru / Pembimbing</th>
                        <th>Keterangan</th>
                        <th>Dicatat Oleh</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayatPribadi as $item)
                        <tr>
                            <td class="small text-muted">{{ $item->kode_transaksi }}</td>
                            <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge {{ $item->jenis_infak === 'pagi_berbagi' ? 'text-bg-success' : 'text-bg-primary' }}">
                                    {{ $item->jenisLabel() }}
                                </span>
                            </td>
                            <td>{{ $item->guru?->user?->name ?? '-' }}</td>
                            <td class="small">{{ $item->keterangan }}</td>
                            <td class="small text-muted">{{ $item->creator?->name ?? '-' }}</td>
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
@endsection
