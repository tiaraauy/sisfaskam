@props(['kategori', 'size' => null])
@php $k = \App\Support\Ref::KATEGORI[$kategori] ?? ['ikon' => 'shapes', 'warna' => 'slate']; @endphp
<span {{ $attributes->merge(['class' => 'k-icon k-' . $k['warna']]) }} @if($size) style="width:{{ $size }}px;height:{{ $size }}px" @endif>
    <x-icon :name="$k['ikon']" />
</span>
