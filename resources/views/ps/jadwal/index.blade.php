@extends('layouts.app')
@section('title', 'Jadwal Piket Rayon')

@section('content')
@if ($rayons->isEmpty())
    <div class="rk-card rk-card-pad">
        <x-empty icon="bi-diagram-3" text="Anda belum memiliki Rayon binaan." />
    </div>
@else
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="rk-card">
                <div class="rk-card-head">
                    <div>
                        <h2>Tambah Jadwal Piket</h2>
                        <div class="rk-sub">Atur petugas piket harian Rayon binaan</div>
                    </div>
                </div>
                <div class="rk-card-pad">
                    @if ($rayons->count() > 1)
                        <form method="GET" action="{{ route('ps.jadwal.index') }}" class="mb-3">
                            <label class="form-label small fw-semibold">Pilih Rayon</label>
                            <select name="rayon_id" class="form-select" onchange="this.form.submit()">
                                @foreach ($rayons as $r)
                                    <option value="{{ $r->id }}" @selected($r->id === $selectedRayon->id)>{{ $r->nama_rayon }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <form action="{{ route('ps.jadwal.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="rayon_id" value="{{ $selectedRayon->id }}">

                        <div class="mb-3">
                            <label for="hari" class="form-label small fw-semibold">Hari</label>
                            <select name="hari" id="hari" class="form-select" required>
                                @foreach ($daftarHari as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="siswa_id" class="form-label small fw-semibold">Siswa</label>
                            <select name="siswa_id" id="siswa_id" class="form-select" required>
                                <option value="">-- Pilih Siswa --</option>
                                @foreach ($siswas as $siswa)
                                    <option value="{{ $siswa->id }}">{{ $siswa->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-plus-circle me-1"></i>Tambahkan ke Jadwal
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="rk-card">
                <div class="rk-card-head flex-wrap gap-2">
                    <div>
                        <h2>Jadwal Piket — {{ $selectedRayon->nama_rayon }}</h2>
                        <div class="rk-sub">Daftar petugas piket mingguan</div>
                    </div>
                    <a href="{{ route('ps.export.jadwal_piket', ['rayon_id' => $selectedRayon->id]) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
                    </a>
                </div>
                <div class="rk-card-pad">
                    <div class="row g-3">
                        @foreach ($daftarHari as $key => $label)
                            <div class="col-md-6">
                                <div class="rk-card rk-card-pad h-100">
                                    <div class="fw-bold text-success mb-2">{{ $label }}</div>
                                    @php $petugas = $jadwal->get($key, collect()); @endphp
                                    @if ($petugas->isEmpty())
                                        <div class="rk-sub">Belum ada petugas</div>
                                    @else
                                        <ul class="list-group list-group-flush">
                                            @foreach ($petugas as $p)
                                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                                    <span class="small">{{ $p->siswa?->name }}</span>
                                                    <form action="{{ route('ps.jadwal.destroy', $p) }}" method="POST"
                                                          onsubmit="return confirm('Hapus {{ $p->siswa?->name }} dari piket hari {{ $label }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger py-0 px-2">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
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
        </div>
    </div>
@endif
@endsection
