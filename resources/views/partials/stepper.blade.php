{{-- Garis waktu tahapan status (Tabel 3.9 / Gambar 4.2). --}}
@php
    $riwayat = $laporan->riwayatStatus;
    $status = $laporan->status;
    $ditutup = in_array($status, \App\Support\Ref::STATUS_DITUTUP, true);
    $pernah = $riwayat->pluck('status_baru')->unique()->all();
    $urutan = $ditutup ? ['baru', $status] : \App\Support\Ref::TAHAPAN;
    if ($laporan->sumber === 'preventif') {
        $urutan = array_values(array_diff($urutan, ['dinilai']));
    }
    $idxSekarang = array_search($status, $urutan, true);
    $label = [
        'baru' => 'Laporan diterima', 'terverifikasi' => 'Diverifikasi admin', 'ditugaskan' => 'Ditugaskan ke teknisi',
        'dikerjakan' => 'Sedang dikerjakan', 'tertunda' => 'Tertunda', 'selesai' => 'Perbaikan selesai', 'dinilai' => 'Dinilai pelapor',
        'ditolak' => 'Laporan ditolak', 'duplikat' => 'Ditandai duplikat',
    ];
@endphp
<div class="stepper">
    @foreach ($urutan as $i => $tahap)
        @php
            $r = $riwayat->where('status_baru', $tahap)->last();
            $kelas = match (true) {
                $ditutup && $tahap === $status => 'fail',
                $tahap === $status && in_array($status, \App\Support\Ref::STATUS_AKTIF, true) => 'current',
                in_array($tahap, $pernah, true) => 'done',
                $tahap === 'tertunda' && $i < $idxSekarang => 'skip',
                default => 'pending',
            };
        @endphp
        <div class="step {{ $kelas }}">
            <span class="step-ic">
                @if ($kelas === 'fail') <x-icon name="x" class="ico ico-xs" />
                @elseif ($kelas === 'current') <x-icon name="clock" class="ico ico-xs" />
                @elseif ($kelas === 'done') <x-icon name="check" class="ico ico-xs" />
                @endif
            </span>
            <div class="grow">
                <b>{{ $label[$tahap] }}</b>
                @if ($r)
                    <small>{{ $r->waktu_perubahan->translatedFormat('d M Y, H:i') }} · {{ $r->pengguna?->nama ?? 'Sistem' }}</small>
                    @if ($r->catatan && $tahap !== 'baru')<div class="note">{{ $r->catatan }}</div>@endif
                @elseif ($tahap === 'tertunda')
                    <small>{{ $kelas === 'skip' ? 'Tidak ada kendala' : 'Hanya bila ada kendala pengerjaan' }}</small>
                @else
                    <small>Menunggu</small>
                @endif
            </div>
        </div>
    @endforeach
</div>
