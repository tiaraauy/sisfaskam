@props(['icon' => 'inbox', 'title' => 'Belum ada data'])
<div class="empty">
    <span class="k-icon k-maroon"><x-icon :name="$icon" class="ico ico-lg" /></span>
    <b>{{ $title }}</b>
    <p class="small">{{ $slot }}</p>
</div>
