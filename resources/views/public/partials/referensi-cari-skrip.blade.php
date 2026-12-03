@once
<script>
(function () {
    // Isi datalist dari /referensi/{jenis}/cari dan simpan kode baku di input tersembunyi bila teks cocok dengan butir baku.
    // Pencocokan memakai teks ternormal (sama dengan server: huruf kecil, spasi dirapatkan) dan tanda `persis` dari server,
    // sehingga alias yang disetujui DSB (mis. "Pemerintah Kabupaten Sleman" untuk "Pemerintah Kab. Sleman") ikut terisi kodenya.
    // Kode di sini hanya bantuan: server tetap mencocokkan ulang teks bila kode kosong.
    function normal(t) {
        return String(t || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function pasang(input) {
        var daftar = document.getElementById(input.getAttribute('list'));
        var target = document.getElementById(input.dataset.kodeTarget);
        var peta = {};
        var tunda;

        function setelKode() {
            if (target) target.value = peta[normal(input.value)] || '';
        }

        function cari() {
            var teks = input.value;
            if (normal(teks).length < 3) return Promise.resolve();
            return fetch('/referensi/' + input.dataset.referensi + '/cari?q=' + encodeURIComponent(teks), {headers: {'Accept': 'application/json'}})
                .then(function (r) { return r.ok ? r.json() : []; })
                .then(function (baris) {
                    if (daftar) daftar.innerHTML = '';
                    baris.forEach(function (b) {
                        peta[normal(b.nama)] = b.kode;
                        if (b.persis) peta[normal(teks)] = b.kode;
                        if (daftar) {
                            var opt = document.createElement('option');
                            opt.value = b.nama;
                            daftar.appendChild(opt);
                        }
                    });
                    setelKode();
                })
                .catch(function () {});
        }

        // Diisi dari NIP: simpan kode bakunya agar tidak terhapus saat kirim.
        input.addEventListener('referensi:isi', function (e) {
            peta[normal(input.value)] = e.detail;
            setelKode();
        });
        input.addEventListener('input', function () {
            setelKode();
            clearTimeout(tunda);
            tunda = setTimeout(cari, 250);
        });
        // Teks ditempel/diisi otomatis atau dipilih dari daftar: cocokkan ulang segera bila kode belum ada.
        ['change', 'blur'].forEach(function (ev) {
            input.addEventListener(ev, function () {
                setelKode();
                if (target && ! target.value) cari();
            });
        });
        if (input.form) {
            input.form.addEventListener('submit', function () { setelKode(); });
        }
        if (input.value && target && ! target.value) cari();   // nilai lama (old()) setelah galat validasi
    }

    function mulai() {
        document.querySelectorAll('input[data-referensi]').forEach(pasang);
        var lainnya = document.getElementById('jabatan_lainnya');
        var jabatan = document.getElementById('jabatan');
        if (lainnya && jabatan) {
            var ubah = function () {
                if (lainnya.checked) {
                    jabatan.removeAttribute('list');
                    jabatan.placeholder = 'Tulis jabatan Anda';
                } else {
                    jabatan.setAttribute('list', 'jabatan-daftar');
                }
            };
            lainnya.addEventListener('change', ubah);
            ubah();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
})();
</script>
@endonce
