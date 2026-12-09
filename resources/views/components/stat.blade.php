@props(['icon', 'label', 'value', 'tone' => ''])
<div class="rk-card rk-stat {{ $tone }}">
    <div class="ico"><i class="bi {{ $icon }}"></i></div>
    <div>
        <div class="num">{{ $value }}</div>
        <div class="lbl">{{ $label }}</div>
    </div>
</div>
