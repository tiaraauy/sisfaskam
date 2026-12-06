@props(['status'])
@php $s = \App\Support\Ref::STATUS[$status] ?? ['label' => $status, 'warna' => 'slate']; @endphp
<span {{ $attributes->merge(['class' => 'badge b-' . $s['warna']]) }}>{{ $s['label'] }}</span>
