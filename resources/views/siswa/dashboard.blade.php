@extends('layouts.app')
@section('title', 'Dashboard Siswa')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-diagram-3"></i></div>
            <div>
                <div class="rk-sub">Rayon</div>
                <div class="fw-bold">{{ $siswa->rayon?->nama_rayon ?? '-' }}</div>
                <div class="rk-sub">PS: {{ $siswa->rayon?->ps?->name ?? '-' }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-bell"></i></div>
            <div>
                <div class="rk-sub">Keterlambatan</div>
                <div class="fs-4 fw-bold">{{ $totalKeterlambatan }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Kotak Jurnal (maksimal 3 jurnal ter-confirm terbaru) --}}
<div class="rk-card">
    <div class="rk-card-head">
        <div>
            <h2>Jurnal</h2>
            <div class="rk-sub">Klik jurnal untuk melihat rincian dan mengisi pembiasaan</div>
        </div>
    </div>
    <div class="rk-card-pad">
        @if ($jurnalCards->isEmpty())
        <x-empty icon="bi-calendar-x" text="Belum ada jurnal yang di-confirm oleh Admin." />
        @else
        <div class="row g-3">
            @foreach ($jurnalCards as $card)
            @php $j = $card['jurnal']; @endphp
            <div class="col-md-4">
                <a href="{{ route('siswa.jurnal.index', ['jurnal_id' => $j->id]) }}"
                    class="text-decoration-none text-reset d-block h-100">
                    <div class="rk-card rk-card-pad h-100 border">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-bold text-success">{{ $j->nama }}</div>
                                <div class="rk-sub">
                                    {{ $j->tanggal_mulai->format('d M') }} – {{ $j->tanggal_akhir->format('d M Y') }}
                                </div>
                            </div>
                            <span class="badge {{ $card['lengkap'] ? 'text-bg-success' : 'text-bg-warning' }}">
                                {{ $card['lengkap'] ? 'LENGKAP' : 'BELUM LENGKAP' }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Progres diselesaikan</span>
                            <span class="fw-semibold text-dark">{{ $card['terisi'] }} / {{ $card['total'] }} ({{ $card['persen'] }}%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" role="progressbar"
                                style="width: {{ $card['persen'] }}%"
                                aria-valuenow="{{ $card['persen'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

{{-- Jadwal Piket Rayon --}}
<div class="rk-card mt-4">
    <div class="rk-card-head">
        <div>
            <h2>Jadwal Piket Rayon {{ $siswa->rayon?->nama_rayon ?? '-' }}</h2>
            <div class="rk-sub">Jadwal piket mingguan dari Pembimbing Siswa</div>
        </div>
        <a href="{{ route('siswa.jadwal.index') }}" class="btn btn-sm btn-outline-success">
            Lihat Detail
        </a>
    </div>
    <div class="rk-card-pad">
        <div class="row g-3">
            @foreach ($daftarHari as $key => $label)
                <div class="col-sm-6 col-md-4 col-lg-2">
                    <div class="rk-card rk-card-pad h-100 border">
                        <div class="fw-bold text-success mb-2 small text-uppercase">{{ $label }}</div>
                        @php $petugas = $jadwalPiket->get($key, collect()); @endphp
                        @if ($petugas->isEmpty())
                            <div class="rk-sub">Belum ada</div>
                        @else
                            <ul class="list-unstyled mb-0 small">
                                @foreach ($petugas as $p)
                                    <li class="py-1 {{ $p->siswa_id === $siswa->id ? 'fw-bold text-success' : '' }}">
                                        <i class="bi bi-person me-1"></i>{{ $p->siswa?->name }}
                                        @if ($p->siswa_id === $siswa->id)
                                            <span class="badge text-bg-success ms-1">Anda</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection