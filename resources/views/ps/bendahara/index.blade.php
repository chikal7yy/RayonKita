@extends('layouts.app')
@section('title', 'Kelola Bendahara Rayon')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger py-2 small mb-4">
        {{ $errors->first() }}
    </div>
@endif

@if ($rayons->isEmpty())
    <div class="rk-card rk-card-pad">
        <x-empty icon="bi-diagram-3" text="Anda belum memiliki rayon binaan." />
    </div>
@else
    <div class="row g-4">
        @foreach ($rayons as $rayon)
            <div class="col-lg-6">
                <div class="rk-card h-100">
                    <div class="rk-card-head">
                        <div>
                            <h2>Rayon {{ $rayon->nama_rayon }}</h2>
                            <div class="rk-sub">Pilih siswa yang bertugas sebagai Bendahara Petty Cash Infak</div>
                        </div>
                    </div>
                    <div class="rk-card-pad">
                        <div class="mb-3 p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="small text-muted">Bendahara Saat Ini</div>
                                @if ($rayon->bendahara?->user)
                                    <div class="fw-bold text-success">
                                        <i class="bi bi-person-check-fill me-1"></i>{{ $rayon->bendahara->user->name }}
                                    </div>
                                    <div class="small text-muted">{{ $rayon->bendahara->user->email }}</div>
                                @else
                                    <div class="fw-semibold text-muted">Belum ditetapkan</div>
                                @endif
                            </div>
                            @if ($rayon->bendahara)
                                <form action="{{ route('ps.bendahara.revoke', $rayon->bendahara->id) }}" method="POST"
                                      onsubmit="return confirm('Cabut status bendahara dari {{ $rayon->bendahara->user?->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-person-dash me-1"></i>Cabut
                                    </button>
                                </form>
                            @endif
                        </div>

                        <form action="{{ route('ps.bendahara.assign') }}" method="POST">
                            @csrf
                            <input type="hidden" name="rayon_id" value="{{ $rayon->id }}">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Tetapkan / Ganti Bendahara</label>
                                <select name="murid_id" class="form-select" required>
                                    <option value="">-- Pilih Murid --</option>
                                    @foreach ($rayon->murids as $murid)
                                        <option value="{{ $murid->id }}" @selected($murid->is_bendahara)>
                                            {{ $murid->user?->name }} ({{ $murid->user?->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check-circle me-1"></i>Simpan Bendahara
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
