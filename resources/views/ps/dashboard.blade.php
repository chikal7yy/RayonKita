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
                <div class="rk-sub">Total Infak Rayon</div>
                <div class="fs-5 fw-bold text-success">Rp {{ number_format($totalInfak, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Rayon Binaan & Filter jurnal --}}
<div class="rk-card mb-4">
    <div class="rk-card-head flex-wrap">
        <div>
            <h2>Statistik Pembiasaan Rayon Binaan</h2>
            <div class="rk-sub">
                Rayon: <strong>{{ $rayons->pluck('nama_rayon')->join(', ') ?: '-' }}</strong>
            </div>
        </div>
        @if ($jurnals->isNotEmpty())
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="{{ route('ps.dashboard') }}" class="d-flex align-items-center gap-2">
                    <select name="jurnal_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($jurnals as $j)
                            <option value="{{ $j->id }}" @selected($jurnalId === $j->id)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                </form>
                <a href="{{ route('ps.export.mingguan', ['jurnal_id' => $jurnalId]) }}" class="btn btn-sm btn-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
                </a>
            </div>
        @endif
    </div>
    <div class="rk-card-pad">
        <div style="height: 280px;">
            <canvas id="chartPsPembiasaan"></canvas>
        </div>
    </div>
</div>

{{-- Ringkasan Siswa Binaan --}}
<div class="rk-card">
    <div class="rk-card-head">
        <div>
            <h2>Ringkasan Siswa Rayon Binaan</h2>
            <div class="rk-sub">Jumlah jurnal terisi (jurnal terpilih) dan total keterlambatan</div>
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
                        <th class="text-end">Jurnal Terisi</th>
                        <th class="text-end">Keterlambatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($siswaStats as $idx => $s)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold">{{ $s->name }}</td>
                            <td>{{ $s->rayon?->nama_rayon ?? '-' }}</td>
                            <td class="text-end fw-semibold text-success">{{ $s->total_jurnal }}</td>
                            <td class="text-end {{ $s->total_terlambat > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                {{ $s->total_terlambat }} kali
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const ctxPs = document.getElementById('chartPsPembiasaan');
    if (ctxPs) {
        new Chart(ctxPs, {
            type: 'bar',
            data: {
                labels: @json($pembiasaanStats->pluck('nama')),
                datasets: [{
                    label: 'Siswa Melaksanakan',
                    data: @json($pembiasaanStats->pluck('total_siswa')),
                    backgroundColor: '#059669',
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { ticks: { maxRotation: 45, minRotation: 25, font: { size: 10 } } }
                }
            }
        });
    }
</script>
@endpush
