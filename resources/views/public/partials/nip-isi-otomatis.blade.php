{{-- Isi otomatis jabatan/instansi dari NIP (data Dashboard). Nama hanya ditampilkan tersamar; pengguna tetap mengetik namanya. --}}
<div id="nip-info" class="form-text mb-3" role="status" aria-live="polite"></div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var nip = document.getElementById('nip');
    var info = document.getElementById('nip-info');
    if (!nip || !info || !window.fetch) return;
    var token = nip.form.querySelector('input[name="_token"]');
    var terisi = {};   // id kolom -> nilai yang diisi otomatis
    var terakhir = '';

    function bersihkan() {
        info.textContent = '';
        Object.keys(terisi).forEach(function (id) {
            var el = document.getElementById(id);
            if (el && el.value === terisi[id]) {
                el.value = '';
                var kode = document.getElementById(id + '_kode');
                if (kode) kode.value = '';
            }
        });
        terisi = {};
    }

    // Hanya mengisi kolom yang masih kosong; isian pengguna tidak ditimpa.
    function isi(id, butir) {
        var el = document.getElementById(id);
        var lainnya = document.getElementById('jabatan_lainnya');
        if (!el || !butir || el.value || (id === 'jabatan' && lainnya && lainnya.checked)) return false;
        el.value = butir.nama;
        if (el.value !== butir.nama) { el.value = ''; return false; }   // pilihan tidak ada di daftar tetap
        terisi[id] = butir.nama;
        el.dispatchEvent(new CustomEvent('referensi:isi', {detail: butir.kode || ''}));
        return true;
    }

    function periksa() {
        var nilai = nip.value;
        if (nilai === terakhir) return;
        terakhir = nilai;
        bersihkan();
        if (!/^[0-9]{18}$/.test(nilai)) return;
        fetch('/referensi/nip', {
            method: 'POST',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token ? token.value : ''},
            body: JSON.stringify({nip: nilai})
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d || !d.ditemukan || nip.value !== nilai) return;
                var jabatan = isi('jabatan', d.jabatan);
                var instansi = isi('instansi', d.instansi);
                info.textContent = 'Data ditemukan: ' + d.nama + '. '
                    + (jabatan || instansi ? 'Periksa kembali isian yang terisi otomatis. ' : '') + 'Ketik nama lengkap Anda sendiri.';
            })
            .catch(function () {});
    }

    nip.addEventListener('input', periksa);
    nip.addEventListener('change', periksa);
});
</script>
