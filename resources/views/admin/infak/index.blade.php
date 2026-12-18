@extends('layouts.app')
@section('title', 'Transaksi Petty Cash Infak')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-sunrise"></i></div>
            <div>
                <div class="rk-sub">Saldo Pagi Berbagi</div>
                <div class="fs-5 fw-bold text-success">Rp {{ number_format($ringkasan['pagi_berbagi_saldo'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-building"></i></div>
            <div>
                <div class="rk-sub">Saldo Infak Masjid</div>
                <div class="fs-5 fw-bold text-primary">Rp {{ number_format($ringkasan['infak_masjid_saldo'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="rk-sub">Total Saldo Petty Cash</div>
                <div class="fs-5 fw-bold">Rp {{ number_format($ringkasan['total_saldo'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="rk-card mb-4">
    <div class="rk-card-head flex-wrap gap-2">
        <div>
            <h2>Buku Transaksi Petty Cash Infak</h2>
            <div class="rk-sub">Pencatatan pemasukan &amp; pengeluaran Pagi Berbagi dan Infak Masjid oleh Bendahara Rayon</div>
        </div>
        <a href="{{ route('admin.export.infak', request()->query()) }}" class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
        </a>
    </div>
    <div class="rk-card-pad border-bottom">
        <form method="GET" action="{{ route('admin.infak.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Rayon</label>
                <select name="rayon_id" class="form-select form-select-sm">
                    <option value="">Semua Rayon</option>
                    @foreach ($rayons as $r)
                        <option value="{{ $r->id }}" @selected($selectedRayonId === $r->id)>{{ $r->nama_rayon }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Jenis Infak</label>
                <select name="jenis_infak" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach (\App\Models\InfakTransaksi::JENIS_INFAK as $k => $v)
                        <option value="{{ $k }}" @selected($jenisFilter === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tipe</label>
                <select name="tipe_transaksi" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach (\App\Models\InfakTransaksi::TIPE_TRANSAKSI as $k => $v)
                        <option value="{{ $k }}" @selected($tipeFilter === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success flex-grow-1">Filter</button>
                <a href="{{ route('admin.infak.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    @if ($transaksis->isEmpty())
        <div class="rk-card-pad">
            <x-empty icon="bi-cash-stack" text="Belum ada transaksi infak yang tercatat." />
        </div>
    @else
        <div class="table-responsive">
            <table class="table rk-table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Rayon</th>
                        <th>Jenis Infak</th>
                        <th>Tipe</th>
                        <th>Murid</th>
                        <th>Guru</th>
                        <th>Keterangan</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksis as $t)
                        <tr>
                            <td class="small text-muted">{{ $t->kode_transaksi }}</td>
                            <td>{{ $t->tanggal->format('d/m/Y') }}</td>
                            <td class="fw-semibold">{{ $t->rayon?->nama_rayon ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $t->jenis_infak === 'pagi_berbagi' ? 'text-bg-success' : 'text-bg-primary' }}">
                                    {{ $t->jenisLabel() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $t->tipe_transaksi === 'masuk' ? 'text-bg-light border text-success' : 'text-bg-light border text-danger' }}">
                                    {{ $t->tipeLabel() }}
                                </span>
                            </td>
                            <td>{{ $t->murid?->user?->name ?? '-' }}</td>
                            <td>{{ $t->guru?->user?->name ?? '-' }}</td>
                            <td class="small">{{ $t->keterangan }}</td>
                            <td class="text-end fw-semibold {{ $t->tipe_transaksi === 'masuk' ? 'text-success' : 'text-danger' }}">
                                {{ $t->tipe_transaksi === 'masuk' ? '+' : '-' }} Rp {{ number_format($t->nominal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($transaksis->hasPages())
            <div class="rk-card-pad border-top">
                {{ $transaksis->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
