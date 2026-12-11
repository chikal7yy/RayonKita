@extends('layouts.app')
@section('title', 'Detail Murid - ' . $siswa->name)

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">{{ $siswa->name }}</h2>
        <div class="text-muted small">
            Rayon: <strong>{{ $siswa->rayon?->nama_rayon ?? '-' }}</strong>
            &middot;
            Pembimbing Siswa: <strong>{{ $siswa->rayon?->ps?->name ?? '-' }}</strong>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalEditDetailSiswa">
            <i class="bi bi-pencil-square me-1"></i>Edit / Reset Password
        </button>
        <a href="{{ route('admin.siswa.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger py-2 small mb-4">
        {{ $errors->first() }}
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-card-pad h-100">
            <div class="text-muted small mb-1">Total Keterlambatan</div>
            <div class="fs-4 fw-bold text-danger">{{ $totalKeterlambatan }} kali</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-card-pad h-100">
            <div class="text-muted small mb-1">Jadwal Piket</div>
            <div class="fs-4 fw-bold text-primary">{{ $siswa->jadwalPikets->count() }} hari</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-card-pad h-100">
            <div class="text-muted small mb-1">Pembiasaan Terlaksana</div>
            <div class="fs-4 fw-bold text-success">{{ $totalPembiasaan }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rk-card rk-card-pad h-100">
            <div class="text-muted small mb-1">Total Infak</div>
            <div class="fs-4 fw-bold text-dark">Rp {{ number_format($totalInfak, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="rk-card h-100">
            <div class="rk-card-head">
                <div>
                    <h2>Informasi Akun &amp; Rayon</h2>
                    <div class="rk-sub">Data lengkap akun murid</div>
                </div>
            </div>
            <div class="rk-card-pad">
                <table class="table table-sm table-borderless mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width: 40%;">Nama Lengkap</td>
                            <td class="fw-semibold">{{ $siswa->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Email</td>
                            <td class="fw-semibold">{{ $siswa->email }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Role</td>
                            <td><span class="badge text-bg-success">{{ $siswa->roleLabel() }}</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Rayon</td>
                            <td class="fw-semibold">{{ $siswa->rayon?->nama_rayon ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pembimbing Siswa</td>
                            <td>
                                {{ $siswa->rayon?->ps?->name ?? '-' }}
                                @if ($siswa->rayon?->ps?->email)
                                    <div class="small text-muted">{{ $siswa->rayon->ps->email }}</div>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Password</td>
                            <td>
                                <span class="badge text-bg-light border text-dark">Terenkripsi (Hash)</span>
                                <div class="small text-muted mt-1">
                                    Demi keamanan, password tidak dapat dilihat dalam teks asli. Gunakan tombol <strong>Edit / Reset Password</strong> jika ingin menggantinya.
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Terdaftar Sejak</td>
                            <td>{{ $siswa->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="rk-card mb-4">
            <div class="rk-card-head">
                <div>
                    <h2>Riwayat Keterlambatan</h2>
                    <div class="rk-sub">Total {{ $totalKeterlambatan }} catatan keterlambatan</div>
                </div>
            </div>
            @if ($siswa->keterlambatans->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-clock-history" text="Tidak ada catatan keterlambatan." />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table rk-table mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Dicatat Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($siswa->keterlambatans as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="fw-semibold">{{ $item->tanggal?->locale('id')->translatedFormat('d M Y') ?? '-' }}</td>
                                    <td>{{ $item->jam }}</td>
                                    <td class="text-muted">{{ $item->ps?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>Jadwal Piket</h2>
                    <div class="rk-sub">Hari piket rayon siswa</div>
                </div>
            </div>
            @if ($siswa->jadwalPikets->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-calendar2-check" text="Belum ada jadwal piket." />
                </div>
            @else
                <div class="rk-card-pad d-flex flex-wrap gap-2">
                    @foreach ($siswa->jadwalPikets as $jadwal)
                        <span class="badge text-bg-light border text-dark px-3 py-2">
                            <i class="bi bi-calendar-check me-1 text-success"></i>
                            {{ \App\Models\JadwalPiket::HARI[$jadwal->hari] ?? ucfirst($jadwal->hari) }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal Edit / Reset Password --}}
<div class="modal fade" id="modalEditDetailSiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.siswa.update', $siswa->id) }}" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Data &amp; Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="detail_edit_name" class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" id="detail_edit_name" name="name" value="{{ old('name', $siswa->name) }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="detail_edit_email" class="form-label small fw-semibold">Email</label>
                    <input type="email" id="detail_edit_email" name="email" value="{{ old('email', $siswa->email) }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="detail_edit_rayon_id" class="form-label small fw-semibold">Rayon</label>
                    <select id="detail_edit_rayon_id" name="rayon_id" class="form-select" required>
                        @foreach ($rayons as $rayon)
                            <option value="{{ $rayon->id }}" @selected(old('rayon_id', $siswa->rayon_id) == $rayon->id)>
                                {{ $rayon->nama_rayon }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label for="detail_edit_password" class="form-label small fw-semibold">Password Baru (Opsional)</label>
                    <input type="password" id="detail_edit_password" name="password" class="form-control"
                        placeholder="Kosongkan jika tidak ingin mengubah password" minlength="6">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link text-decoration-none" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
