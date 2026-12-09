@props(['icon' => 'bi-inbox', 'text' => 'Belum ada data.'])
<div class="rk-empty">
    <i class="bi {{ $icon }}"></i>
    <div>{{ $text }}</div>
    {{ $slot }}
</div>
