@extends('layouts.app')
@section('title', 'Jadwal Piket Rayon')

@section('content')
<div class="rk-card">
    <div class="rk-card-head">
        <div>
            <h2>Jadwal Piket Rayon {{ $siswa->rayon?->nama_rayon ?? '-' }}</h2>
            <div class="rk-sub">Jadwal piket mingguan yang ditetapkan Pembimbing Siswa</div>
        </div>
    </div>
    <div class="rk-card-pad">
        <div class="row g-3">
            @foreach ($daftarHari as $key => $label)
                <div class="col-md-4">
                    <div class="rk-card rk-card-pad h-100">
                        <div class="fw-bold text-success mb-2">{{ $label }}</div>
                        @php $petugas = $jadwal->get($key, collect()); @endphp
                        @if ($petugas->isEmpty())
                            <div class="rk-sub">Belum ada jadwal</div>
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
