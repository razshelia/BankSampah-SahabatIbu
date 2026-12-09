<dialog id="modal-batal-penarikan">
    <form method="POST" id="form-batal-penarikan" class="f">
        @csrf
        <h3>Batalkan pengajuan penarikan?</h3>
        <p class="lead" id="ket-batal-penarikan"></p>
        <p>Dana yang sedang ditahan akan dikembalikan ke saldo tersedia. Pengajuan yang sudah diproses tidak dapat dibatalkan.</p>
        <div class="row blade-mt-14px-g-8px">
            <button class="btn blade-bg-dc2626-bc-b91c1c" type="submit">Ya, batalkan pengajuan</button>
            <button class="btn o" type="button" onclick="document.getElementById('modal-batal-penarikan').close()">Jangan batalkan</button>
        </div>
    </form>
</dialog>

<script>
    function bukaModalBatalkanPenarikan(button) {
        const modal = document.getElementById('modal-batal-penarikan');
        const form = document.getElementById('form-batal-penarikan');
        document.getElementById('ket-batal-penarikan').textContent =
            button.dataset.kode + ' · ' + button.dataset.nominal;
        form.action = "{{ route('nasabah.penarikan.index') }}/" + Number(button.dataset.id) + "/batalkan";
        modal.showModal();
    }
</script>
