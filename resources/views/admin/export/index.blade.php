@extends('layouts.app')
@section('title', 'Export Excel')

@section('content')
<div class="rk-card" style="max-width: 720px;">
    <div class="rk-card-head">
        <div>
            <h2>Export Laporan Excel (.xlsx)</h2>
            <div class="rk-sub">Berisi rincian laporan per siswa &amp; rayon (tanggal/hari, nominal infak, saksi), daftar siswa tidak/belum melaksanakan, statistik pembiasaan, dan rekap infak per Rayon</div>
        </div>
    </div>
    <div class="rk-card-pad">
        <form action="{{ route('admin.export.download') }}" method="GET">
            <div class="mb-3">
                <label for="jurnal_id" class="form-label small fw-semibold">Mingguan</label>
                <select name="jurnal_id" id="jurnal_id" class="form-select">
                    <option value="">Semua Minggu</option>
                    @foreach ($jurnals as $j)
                        <option value="{{ $j->id }}">
                            {{ $j->nama }} ({{ $j->tanggal_mulai->format('d M Y') }} – {{ $j->tanggal_akhir->format('d M Y') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label for="rayon_id" class="form-label small fw-semibold">Rayon</label>
                <select name="rayon_id" id="rayon_id" class="form-select">
                    <option value="">Semua Rayon</option>
                    @foreach ($rayons as $r)
                        <option value="{{ $r->id }}">{{ $r->nama_rayon }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label for="pembiasaan_id" class="form-label small fw-semibold">Jenis Pembiasaan</label>
                <select name="pembiasaan_id" id="pembiasaan_id" class="form-select">
                    <option value="">Semua Pembiasaan</option>
                    @foreach ($pembiasaans as $item)
                        <option value="{{ $item->id }}">{{ $item->nama }} ({{ ucfirst($item->tipe) }})</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="bi bi-file-earmark-excel me-1"></i>Unduh File Excel (.xlsx)
            </button>
        </form>
    </div>
</div>
@endsection
