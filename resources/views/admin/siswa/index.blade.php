@extends('layouts.app')
@section('title', 'Data Murid')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>Tambah Murid</h2>
                    <div class="rk-sub">Daftarkan akun murid baru ke rayon</div>
                </div>
            </div>
            <div class="rk-card-pad">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('admin.siswa.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}"
                            class="form-control" placeholder="Contoh: Budi Santoso" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            class="form-control" placeholder="Contoh: budi@gmail.com" required>
                    </div>

                    <div class="mb-3">
                        <label for="rayon_id" class="form-label small fw-semibold">Rayon</label>
                        <select id="rayon_id" name="rayon_id" class="form-select" required>
                            <option value="">-- Pilih Rayon --</option>
                            @foreach ($rayons as $rayon)
                                <option value="{{ $rayon->id }}" @selected(old('rayon_id') == $rayon->id)>
                                    {{ $rayon->nama_rayon }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password</label>
                        <input type="password" id="password" name="password"
                            class="form-control" placeholder="Minimal 6 karakter" minlength="6" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-person-plus me-1"></i>Tambah Murid
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="rk-card">
            <div class="rk-card-head flex-wrap gap-2">
                <div>
                    <h2>Daftar Murid</h2>
                    <div class="rk-sub">Total {{ $siswas->total() }} murid terdaftar</div>
                </div>
            </div>

            <div class="rk-card-pad border-bottom">
                <form action="{{ route('admin.siswa.index') }}" method="GET" class="row g-2 align-items-center">
                    <div class="col-sm-7">
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm"
                            placeholder="Cari nama atau email">
                    </div>
                    <div class="{{ ($search !== '' || $rayonId) ? 'col-sm-4' : 'col-sm-5' }}">
                        <select name="rayon_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Rayon</option>
                            @foreach ($rayons as $rayon)
                                <option value="{{ $rayon->id }}" @selected($rayonId == $rayon->id)>
                                    {{ $rayon->nama_rayon }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            @if ($siswas->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-people" text="Belum ada data murid." />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table rk-table mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Murid</th>
                                <th>Email</th>
                                <th>Rayon</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($siswas as $index => $siswa)
                                <tr>
                                    <td>{{ $siswas->firstItem() + $index }}</td>
                                    <td class="fw-semibold">{{ $siswa->name }}</td>
                                    <td class="text-muted">{{ $siswa->email }}</td>
                                    <td>
                                        <span class="badge text-bg-light border text-dark">
                                            {{ $siswa->rayon?->nama_rayon ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.siswa.show', $siswa->id) }}"
                                           class="btn btn-sm btn-info text-white">
                                            <i>Detail</i>
                                        </a >
                                        <button type="button"
                                                class="btn btn-sm btn-primary"
                                                onclick="bukaModalEditSiswa('{{ route('admin.siswa.update', $siswa->id) }}', @js($siswa->name), @js($siswa->email), '{{ $siswa->rayon_id }}')">
                                            <i>edit</i>
                                        </button>
                                        <form action="{{ route('admin.siswa.destroy', $siswa->id) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus murid {{ $siswa->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i>hapus</i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($siswas->hasPages())
                    <div class="rk-card-pad border-top">
                        {{ $siswas->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>

{{-- Modal Edit Murid --}}
<div class="modal fade" id="modalEditSiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditSiswa" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Data Murid</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="edit_name" class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="edit_email" class="form-label small fw-semibold">Email</label>
                    <input type="email" id="edit_email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="edit_rayon_id" class="form-label small fw-semibold">Rayon</label>
                    <select id="edit_rayon_id" name="rayon_id" class="form-select" required>
                        <option value="">-- Pilih Rayon --</option>
                        @foreach ($rayons as $rayon)
                            <option value="{{ $rayon->id }}">{{ $rayon->nama_rayon }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label for="edit_password" class="form-label small fw-semibold">Password Baru (Opsional)</label>
                    <input type="password" id="edit_password" name="password" class="form-control"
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

@push('scripts')
<script>
    function bukaModalEditSiswa(actionUrl, name, email, rayonId) {
        const form = document.getElementById('formEditSiswa');
        form.action = actionUrl;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_rayon_id').value = rayonId || '';
        document.getElementById('edit_password').value = '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSiswa')).show();
    }
</script>
@endpush
