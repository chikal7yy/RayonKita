@extends('layouts.app')
@section('title', 'Dashboard Admin')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-diagram-3"></i></div>
            <div>
                <div class="rk-sub">Total Rayon</div>
                <div class="fs-4 fw-bold">{{ $totalRayon }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-person-badge"></i></div>
            <div>
                <div class="rk-sub">Pembimbing Siswa</div>
                <div class="fs-4 fw-bold">{{ $totalPs }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-people"></i></div>
            <div>
                <div class="rk-sub">Total Siswa</div>
                <div class="fs-4 fw-bold">{{ $totalSiswa }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-calendar-check"></i></div>
            <div>
                <div class="rk-sub">Jurnal Ter-confirm</div>
                <div class="fs-4 fw-bold">{{ $totalJurnalConfirmed }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Statistik --}}
<div class="rk-card rk-card-pad mb-4">
    <form method="GET" action="{{ route('admin.dashboard') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Filter Jurnal</label>
            <select name="jurnal_id" class="form-select form-select-sm">
                <option value="">Semua Jurnal</option>
                @foreach ($jurnals as $j)
                    <option value="{{ $j->id }}" @selected($jurnalId === $j->id)>
                        {{ $j->nama }} ({{ $j->tanggal_mulai->format('d/m') }}–{{ $j->tanggal_akhir->format('d/m') }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Filter Rayon (untuk Statistik Pembiasaan)</label>
            <select name="rayon_id" class="form-select form-select-sm">
                <option value="">Semua Rayon</option>
                @foreach ($rayons as $r)
                    <option value="{{ $r->id }}" @selected($rayonId === $r->id)>{{ $r->nama_rayon }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-success">
                <i class="bi bi-funnel me-1"></i>Terapkan
            </button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Grafik & Ringkasan Semua Pembiasaan --}}
<div class="rk-card mb-4">
    <div class="rk-card-head flex-wrap gap-2">
        <div>
            <h2>Statistik Pelaksanaan Pembiasaan</h2>
            <div class="rk-sub">Jumlah siswa unik &amp; total pelaksanaan untuk setiap pembiasaan</div>
        </div>
        <a href="{{ route('admin.export.download', ['jurnal_id' => $jurnalId, 'rayon_id' => $rayonId]) }}" class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
        </a>
    </div>
    <div class="rk-card-pad">
        <div style="height: 300px;" class="mb-4">
            <canvas id="chartPembiasaan"></canvas>
        </div>
        <div class="table-responsive">
            <table class="table rk-table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Pembiasaan</th>
                        <th>Tipe</th>
                        <th>Kategori</th>
                        <th class="text-end">Siswa Melaksanakan</th>
                        <th class="text-end">Total Pelaksanaan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pembiasaanStats as $stat)
                        <tr>
                            <td class="fw-semibold">{{ $stat->nama }}</td>
                            <td><span class="badge text-bg-light border">{{ ucfirst($stat->tipe) }}</span></td>
                            <td class="text-muted">{{ ucfirst($stat->kategori) }}</td>
                            <td class="text-end fw-semibold">{{ $stat->total_siswa }}</td>
                            <td class="text-end">{{ $stat->total_pelaksanaan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Grafik Statistik Keterlambatan --}}
<div class="rk-card mb-4">
    <div class="rk-card-head flex-wrap">
        <div>
            <h2>Grafik Statistik Keterlambatan</h2>
            <div class="rk-sub">Perbandingan total keterlambatan &amp; jumlah siswa terlambat per Rayon</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge text-bg-danger-subtle text-danger-emphasis border border-danger-subtle px-3 py-2">
                <i class="bi bi-clock-history me-1"></i>Total: <strong>{{ $totalKeterlambatan }}</strong> kali
            </span>
            <span class="badge text-bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                <i class="bi bi-person-exclamation me-1"></i>Siswa: <strong>{{ $totalSiswaTerlambat }}</strong>
            </span>
            <span class="badge text-bg-light border px-3 py-2">
                <i class="bi bi-calendar-day me-1"></i>Hari Ini: <strong>{{ $keterlambatanHariIni }}</strong>
            </span>
        </div>
    </div>
    <div class="rk-card-pad">
        <div style="height: 280px;">
            <canvas id="chartKeterlambatan"></canvas>
        </div>
    </div>
</div>

{{-- Peringkat Infak & Statistik Keterlambatan per Rayon (berdampingan 2 kolom) --}}
<div class="row g-4">
    <div class="col-lg-6">
        <div class="rk-card h-100" id="peringkat-infak">
            <div class="rk-card-head flex-wrap">
                <div>
                    <h2>Peringkat Infak per Rayon</h2>
                    <div class="rk-sub">
                        {{ $urutanInfak === 'asc' ? 'Nominal paling sedikit ke terbanyak' : 'Nominal terbanyak ke paling sedikit' }}
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.dashboard') }}#peringkat-infak" class="d-flex align-items-center gap-2 flex-wrap">
                    @if ($rayonId)
                        <input type="hidden" name="rayon_id" value="{{ $rayonId }}">
                    @endif
                    <input type="hidden" name="urutan_telat" value="{{ $urutanTelat }}">
                    <select name="jurnal_id" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="">Semua Minggu</option>
                        @foreach ($jurnals as $j)
                            <option value="{{ $j->id }}" @selected($jurnalId === $j->id)>
                                {{ $j->nama }}
                            </option>
                        @endforeach
                    </select>
                    <select name="urutan_infak" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="desc" @selected($urutanInfak === 'desc')>Terbanyak</option>
                        <option value="asc" @selected($urutanInfak === 'asc')>Sedikit</option>
                    </select>
                    <a href="{{ route('admin.export.infak', ['jurnal_id' => $jurnalId, 'urutan_infak' => $urutanInfak]) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Export
                    </a>
                </form>
            </div>
            <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                <table class="table rk-table table-sm mb-0">
                    <thead class="sticky-top bg-white">
                        <tr>
                            <th>#</th>
                            <th>Rayon</th>
                            <th class="text-end">Laporan</th>
                            <th class="text-end">Total Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peringkatInfak as $idx => $row)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $row->nama_rayon }}</td>
                                <td class="text-end">{{ $row->jumlah_laporan }}</td>
                                <td class="text-end fw-semibold text-success">
                                    Rp {{ number_format((float) $row->total_nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="rk-card h-100" id="statistik-keterlambatan">
            <div class="rk-card-head flex-wrap">
                <div>
                    <h2>Statistik Keterlambatan per Rayon</h2>
                    <div class="rk-sub">Jumlah keterlambatan &amp; siswa terlambat per Rayon</div>
                </div>
                <form method="GET" action="{{ route('admin.dashboard') }}#statistik-keterlambatan" class="d-flex align-items-center gap-2 flex-wrap">
                    @if ($rayonId)
                        <input type="hidden" name="rayon_id" value="{{ $rayonId }}">
                    @endif
                    <input type="hidden" name="urutan_infak" value="{{ $urutanInfak }}">
                    <select name="jurnal_id" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="">Semua Minggu</option>
                        @foreach ($jurnals as $j)
                            <option value="{{ $j->id }}" @selected($jurnalId === $j->id)>
                                {{ $j->nama }}
                            </option>
                        @endforeach
                    </select>
                    <select name="urutan_telat" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="desc" @selected($urutanTelat === 'desc')>Terbanyak</option>
                        <option value="asc" @selected($urutanTelat === 'asc')>Sedikit</option>
                    </select>
                    <a href="{{ route('admin.export.keterlambatan', ['jurnal_id' => $jurnalId, 'urutan_telat' => $urutanTelat]) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Export
                    </a>
                </form>
            </div>
            <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                <table class="table rk-table table-sm mb-0">
                    <thead class="sticky-top bg-white">
                        <tr>
                            <th>#</th>
                            <th>Rayon</th>
                            <th class="text-end">Siswa</th>
                            <th class="text-end">Total Terlambat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($statistikKeterlambatan as $idx => $row)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $row->nama_rayon }}</td>
                                <td class="text-end">{{ $row->siswa_terlambat }}</td>
                                <td class="text-end fw-semibold {{ $row->total_terlambat > 0 ? 'text-danger' : 'text-muted' }}">
                                    {{ $row->total_terlambat }} kali
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('chartPembiasaan');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($pembiasaanStats->pluck('nama')),
                datasets: [{
                    label: 'Jumlah Siswa Melaksanakan',
                    data: @json($pembiasaanStats->pluck('total_siswa')),
                    backgroundColor: '#059669',
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { ticks: { maxRotation: 45, minRotation: 25, font: { size: 10 } } }
                }
            }
        });
    }
    const ctxTelat = document.getElementById('chartKeterlambatan');
    if (ctxTelat) {
        new Chart(ctxTelat, {
            type: 'bar',
            data: {
                labels: @json($statistikKeterlambatan->pluck('nama_rayon')),
                datasets: [
                    {
                        label: 'Total Terlambat',
                        data: @json($statistikKeterlambatan->pluck('total_terlambat')),
                        backgroundColor: '#dc2626',
                        borderRadius: 6,
                    },
                    {
                        label: 'Siswa Terlambat',
                        data: @json($statistikKeterlambatan->pluck('siswa_terlambat')),
                        backgroundColor: '#f59e0b',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { ticks: { maxRotation: 45, minRotation: 0, font: { size: 11 } } }
                }
            }
        });
    }
</script>
@endpush
