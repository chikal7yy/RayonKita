@extends('layouts.app')
@section('title', 'Daftar Rayon')

@section('content')
<div class="rk-card">
    <div class="rk-card-head flex-wrap gap-2">
        <div>
            <h2>Daftar Rayon</h2>
            <div class="rk-sub">Data Rayon, Pembimbing Siswa (PS), dan jumlah anggota (read-only)</div>
        </div>
        <a href="{{ route('admin.export.rayon') }}" class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
        </a>
    </div>
    @if ($rayons->isEmpty())
        <div class="rk-card-pad">
            <x-empty icon="bi-diagram-3" text="Belum ada data Rayon." />
        </div>
    @else
        <div class="table-responsive">
            <table class="table rk-table mb-0">
                <thead>
                    <tr>
                        <th>Rayon</th>
                        <th>Pembimbing Siswa</th>
                        <th>Bendahara Rayon</th>
                        <th>Jumlah Siswa</th>
                        <th class="text-end">Anggota</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rayons as $rayon)
                        <tr>
                            <td class="fw-semibold">{{ $rayon->nama_rayon }}</td>
                            <td>{{ $rayon->ps?->name ?? '-' }}</td>
                            <td>
                                @if ($rayon->bendahara?->user)
                                    <span class="badge text-bg-success">{{ $rayon->bendahara->user->name }}</span>
                                @else
                                    <span class="text-muted small">Belum ditentukan</span>
                                @endif
                            </td>
                            <td>{{ $rayon->siswas_count }} siswa</td>
                            <td class="text-end">
                                <a href="{{ route('admin.rayon.show', $rayon) }}" class="btn btn-sm btn-success">
                                    <i class="bi bi-people me-1"></i>Lihat Anggota
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
