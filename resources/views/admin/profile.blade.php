@extends('layouts.app')
@section('title', 'Profil Admin')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="rk-card rk-card-pad">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="rk-avatar" style="width:60px;height:60px;font-size:1.5rem">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>
                <div>
                    <div class="h5 mb-0 fw-bold">{{ $user->name }}</div>
                    <div class="rk-sub">{{ $user->email }}</div>
                    <span class="badge text-bg-success mt-1">{{ $user->roleLabel() }}</span>
                </div>
            </div>

            <dl class="row mb-0 small">
                <dt class="col-5 text-secondary fw-semibold">Nama</dt>
                <dd class="col-7">{{ $user->name }}</dd>

                <dt class="col-5 text-secondary fw-semibold">Email</dt>
                <dd class="col-7">{{ $user->email }}</dd>

                <dt class="col-5 text-secondary fw-semibold">Peran</dt>
                <dd class="col-7">{{ $user->roleLabel() }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>Informasi Akun</h2>
                    <div class="rk-sub">Data akun dikelola melalui sistem RayonKita</div>
                </div>
            </div>
            <div class="rk-card-pad">
                <div class="rk-sub">
                    Anda login sebagai <strong>Admin</strong> dengan akses penuh ke Periode Jurnal, Daftar Rayon (read-only), Statistik Dashboard, dan Export Excel.
                </div>
            </div>
        </div>

        {{-- Form Ganti Password Sendiri --}}
        <div class="rk-card mt-3">
            <div class="rk-card-head">
                <div>
                    <h2>Ganti Password</h2>
                    <div class="rk-sub">Perbarui password akun Anda sendiri</div>
                </div>
            </div>
            <div class="rk-card-pad">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('admin.profile.password') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-semibold">Password Saat Ini</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password Baru</label>
                        <input type="password" id="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-key me-1"></i>Simpan Password Baru
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
