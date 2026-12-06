{{-- Dialog konfirmasi umum (di atas modal lain). Dipakai lewat atribut
     data-confirm* pada formulir/tautan, atau SiFasKam.konfirmasi() di JS. --}}
<div class="modal modal-confirm" id="modal-konfirmasi" role="alertdialog" aria-modal="true" aria-labelledby="konfirmasi-judul" aria-describedby="konfirmasi-teks">
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-sheet confirm-sheet">
        <span class="confirm-ic" aria-hidden="true">
            @foreach (['log-out', 'trash', 'alert', 'info', 'check-circle', 'star', 'x-circle'] as $ic)
                <span data-dialog-icon="{{ $ic }}" class="hidden"><x-icon :name="$ic" /></span>
            @endforeach
        </span>
        <h2 id="konfirmasi-judul" data-dialog-title>Konfirmasi</h2>
        <p id="konfirmasi-teks" data-dialog-text></p>
        <p class="confirm-note hidden" data-dialog-note></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close data-dialog-cancel>Batal</button>
            <button type="button" class="btn btn-primary" data-dialog-ok><span>Ya, lanjutkan</span></button>
        </div>
    </div>
</div>
