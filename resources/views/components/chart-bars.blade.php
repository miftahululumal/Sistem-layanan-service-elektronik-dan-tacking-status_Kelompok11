@props(['data' => [], 'money' => false])
@php $max = max(1, collect($data)->max('value')); @endphp
<div class="bars">
    @foreach ($data as $i => $d)
        <div class="bar">
            <i style="--h: {{ max(3, round(($d['value'] / $max) * 100)) }}%; --i: {{ $i }}" data-v="{{ $money ? number_format($d['value'] / 1000, 0, ',', '.').'k' : $d['value'] }}"></i>
            <span>{{ $d['label'] }}</span>
        </div>
    @endforeach
</div>
