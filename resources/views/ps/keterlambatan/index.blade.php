@extends('layouts.app')
@section('title', 'Catat Keterlambatan')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>Catat Keterlambatan</h2>
                    <div class="rk-sub">Khusus siswa Rayon binaan Anda</div>
                </div>
            </div>
            <div class="rk-card-pad">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('ps.keterlambatan.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="siswa_id" class="form-label small fw-semibold">Siswa</label>
                        <select name="siswa_id" id="siswa_id" class="form-select" required>
                            <option value="">-- Pilih Siswa --</option>
                            @foreach ($siswas as $siswa)
                                <option value="{{ $siswa->id }}" @selected(old('siswa_id') == $siswa->id)>
                                    {{ $siswa->name }} ({{ $siswa->rayon?->nama_rayon }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal" class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" id="tanggal"
                               value="{{ old('tanggal', now()->toDateString()) }}"
                               max="{{ now()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="jam" class="form-label small fw-semibold">Jam</label>
                        <input type="time" name="jam" id="jam"
                               value="{{ old('jam', now()->format('H:i')) }}" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-clock-history me-1"></i>Simpan Keterlambatan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="rk-card">
            <div class="rk-card-head flex-wrap gap-2">
                <div>
                    <h2>Riwayat Keterlambatan Rayon Binaan</h2>
                    <div class="rk-sub">Data siswa yang terlambat pada Rayon binaan Anda</div>
                </div>
                <a href="{{ route('ps.export.keterlambatan') }}" class="btn btn-sm btn-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
                </a>
            </div>
            @if ($riwayat->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-clock" text="Belum ada catatan keterlambatan." />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table rk-table mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Nama Siswa</th>
                                <th>Rayon</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayat as $item)
                                <tr>
                                    <td>{{ $item->tanggal->format('d M Y') }}</td>
                                    <td>{{ \Illuminate\Support\Str::substr($item->jam, 0, 5) }}</td>
                                    <td class="fw-semibold">{{ $item->siswa?->name }}</td>
                                    <td>{{ $item->rayon?->nama_rayon }}</td>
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
