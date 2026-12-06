@props(['prioritas'])
@php
$warna = ['darurat' => 'badge-urgent', 'tinggi' => 'b-orange', 'sedang' => 'b-gold', 'rendah' => 'b-slate'][$prioritas] ?? 'b-slate';
$label = $prioritas === 'darurat' ? 'Urgent' : \App\Support\Ref::prioritas($prioritas);
@endphp
<span {{ $attributes->merge(['class' => 'badge ' . $warna]) }}>{{ $label }}</span>
