@props(['status'])
@php
    $map = [
        'pending' => ['pending', 'Menunggu', 'bi-hourglass-split'],
        'approved' => ['approved', 'Disetujui', 'bi-check-circle-fill'],
        'rejected' => ['rejected', 'Ditolak', 'bi-x-circle-fill'],
        'belum' => ['belum', 'Belum piket', 'bi-dash-circle'],
    ];
    $item = $map[$status] ?? ['belum', $status, 'bi-dot'];
@endphp
<span class="rk-badge {{ $item[0] }}"><i class="bi {{ $item[2] }}"></i>{{ $item[1] }}</span>
