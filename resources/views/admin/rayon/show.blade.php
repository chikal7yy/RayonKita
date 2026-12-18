@extends('layouts.app')
@section('title', 'Anggota Rayon ' . $rayon->nama_rayon)

@section('content')
<div class="rk-card">
    <div class="rk-card-head flex-wrap gap-2">
        <div>
            <h2>Rayon {{ $rayon->nama_rayon }}</h2>
            <div class="rk-sub">
                Pembimbing Siswa: <strong>{{ $rayon->ps?->name ?? '-' }}</strong> ·
                Bendahara: <strong>{{ $rayon->bendahara?->user?->name ?? 'Belum ditentukan' }}</strong> ·
                Total {{ $rayon->siswas->count() }} siswa
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.export.rayon.show', $rayon) }}" class="btn btn-sm btn-success">
                <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
            </a>
            <a href="{{ route('admin.rayon.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>
    @if ($rayon->siswas->isEmpty())
        <div class="rk-card-pad">
            <x-empty icon="bi-people" text="Belum ada siswa di Rayon ini." />
        </div>
    @else
        <div class="table-responsive">
            <table class="table rk-table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Siswa</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rayon->siswas as $index => $siswa)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-semibold">
                                {{ $siswa->name }}
                                @if ($siswa->murid?->is_bendahara)
                                    <span class="badge text-bg-success ms-1">Bendahara</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $siswa->email }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
