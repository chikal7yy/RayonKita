@extends('layouts.app')
@section('title', 'Petty Cash Bendahara')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-sunrise"></i></div>
            <div>
                <div class="rk-sub">Saldo Pagi Berbagi</div>
                <div class="fs-5 fw-bold text-success">Rp {{ number_format($ringkasan['pagi_berbagi_saldo'], 0, ',', '.') }}</div>
                <div class="rk-sub" style="font-size: .72rem;">
                    Masuk: Rp {{ number_format($ringkasan['pagi_berbagi_masuk'], 0, ',', '.') }} &middot;
                    Keluar: Rp {{ number_format($ringkasan['pagi_berbagi_keluar'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-building"></i></div>
            <div>
                <div class="rk-sub">Saldo Infak Masjid</div>
                <div class="fs-5 fw-bold text-primary">Rp {{ number_format($ringkasan['infak_masjid_saldo'], 0, ',', '.') }}</div>
                <div class="rk-sub" style="font-size: .72rem;">
                    Masuk: Rp {{ number_format($ringkasan['infak_masjid_masuk'], 0, ',', '.') }} &middot;
                    Keluar: Rp {{ number_format($ringkasan['infak_masjid_keluar'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="rk-card rk-stat">
            <div class="ico"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="rk-sub">Total Petty Cash {{ $rayon->nama_rayon }}</div>
                <div class="fs-5 fw-bold">Rp {{ number_format($ringkasan['total_saldo'], 0, ',', '.') }}</div>
                <div class="rk-sub" style="font-size: .72rem;">
                    Masuk: Rp {{ number_format($ringkasan['total_masuk'], 0, ',', '.') }} &middot;
                    Keluar: Rp {{ number_format($ringkasan['total_keluar'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Form Input Transaksi Petty Cash --}}
    <div class="col-lg-4">
        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>Catat Transaksi Petty Cash</h2>
                    <div class="rk-sub">Pemasukan dari murid atau pengeluaran kas rayon</div>
                </div>
            </div>
            <div class="rk-card-pad">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('siswa.bendahara.infak.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Infak</label>
                        <select name="jenis_infak" class="form-select" required>
                            @foreach (\App\Models\InfakTransaksi::JENIS_INFAK as $k => $v)
                                <option value="{{ $k }}" @selected(old('jenis_infak') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tipe Transaksi</label>
                        <select name="tipe_transaksi" class="form-select" required>
                            @foreach (\App\Models\InfakTransaksi::TIPE_TRANSAKSI as $k => $v)
                                <option value="{{ $k }}" @selected(old('tipe_transaksi', 'masuk') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Murid (Opsional untuk Pengeluaran)</label>
                        <select name="murid_id" class="form-select">
                            <option value="">-- Tidak terkait murid tertentu --</option>
                            @foreach ($murids as $m)
                                <option value="{{ $m->id }}" @selected(old('murid_id') == $m->id)>
                                    {{ $m->user?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Guru / Pembimbing (Opsional)</label>
                        <select name="guru_id" class="form-select">
                            <option value="">-- Pilih Guru --</option>
                            @foreach ($gurus as $g)
                                <option value="{{ $g->id }}" @selected(old('guru_id', $defaultGuruId) == $g->id)>
                                    {{ $g->user?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal (Rp)</label>
                        <input type="number" name="nominal" value="{{ old('nominal') }}" min="100" step="100"
                               class="form-control" placeholder="Contoh: 10000" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}"
                               max="{{ now()->toDateString() }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <input type="text" name="keterangan" value="{{ old('keterangan') }}"
                               class="form-control" placeholder="Contoh: Infak Pagi Berbagi / Setor ke DKM" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-plus-circle me-1"></i>Simpan Transaksi
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Buku Kas Petty Cash --}}
    <div class="col-lg-8">
        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>Buku Kas Petty Cash {{ $rayon->nama_rayon }}</h2>
                    <div class="rk-sub">Daftar transaksi pemasukan dan pengeluaran infak</div>
                </div>
            </div>

            <div class="rk-card-pad border-bottom">
                <form method="GET" action="{{ route('siswa.bendahara.infak.index') }}" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Jenis</label>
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
                        <label class="form-label small fw-semibold mb-1">Dari</label>
                        <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Sampai</label>
                        <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-success flex-grow-1">Filter</button>
                        <a href="{{ route('siswa.bendahara.infak.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            @if ($transaksis->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-cash-stack" text="Belum ada transaksi petty cash." />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table rk-table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Murid / Guru</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transaksis as $t)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $t->tanggal->format('d/m/Y') }}</div>
                                        <div class="small text-muted">{{ $t->kode_transaksi }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $t->jenis_infak === 'pagi_berbagi' ? 'text-bg-success' : 'text-bg-primary' }}">
                                            {{ $t->jenisLabel() }}
                                        </span>
                                        <div class="small {{ $t->tipe_transaksi === 'masuk' ? 'text-success' : 'text-danger' }}">
                                            {{ $t->tipeLabel() }}
                                        </div>
                                    </td>
                                    <td class="small">
                                        <div>{{ $t->murid?->user?->name ?? '-' }}</div>
                                        <div class="text-muted">{{ $t->guru?->user?->name ?? '-' }}</div>
                                    </td>
                                    <td class="small">{{ $t->keterangan }}</td>
                                    <td class="text-end fw-semibold {{ $t->tipe_transaksi === 'masuk' ? 'text-success' : 'text-danger' }}">
                                        {{ $t->tipe_transaksi === 'masuk' ? '+' : '-' }} Rp {{ number_format($t->nominal, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <form action="{{ route('siswa.bendahara.infak.destroy', $t->id) }}" method="POST"
                                              class="d-inline" onsubmit="return confirm('Hapus transaksi {{ $t->kode_transaksi }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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
    </div>
</div>
@endsection
