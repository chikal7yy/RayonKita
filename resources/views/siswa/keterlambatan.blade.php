@extends('layouts.app')
@section('title', 'Riwayat Keterlambatan')

@section('content')
<div class="rk-card">
    <div class="rk-card-head">
        <div>
            <h2>Notifikasi &amp; Riwayat Keterlambatan</h2>
            <div class="rk-sub">Catatan keterlambatan Anda yang diinput oleh Pembimbing Siswa</div>
        </div>
        @if ($items->whereNull('read_at')->isNotEmpty())
            <form action="{{ route('siswa.keterlambatan.dibaca') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-check2-all me-1"></i>Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>
    @if ($items->isEmpty())
        <div class="rk-card-pad">
            <x-empty icon="bi-emoji-smile" text="Belum ada catatan keterlambatan." />
        </div>
    @else
        <div class="table-responsive">
            <table class="table rk-table mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jam</th>
                        <th>Dicatat Oleh</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->tanggal->format('d M Y') }}</td>
                            <td>{{ \Illuminate\Support\Str::substr($item->jam, 0, 5) }}</td>
                            <td>{{ $item->ps?->name ?? '-' }}</td>
                            <td>
                                @if ($item->read_at)
                                    <span class="badge text-bg-light border">Sudah dibaca</span>
                                @else
                                    <span class="badge text-bg-danger">Baru</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
