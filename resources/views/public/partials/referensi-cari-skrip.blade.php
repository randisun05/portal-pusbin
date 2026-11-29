@once
<script>
(function () {
    // Isi datalist dari /referensi/{jenis}/cari dan simpan kode baku di input tersembunyi saat teks sama dengan salah satu pilihan.
    function pasang(input) {
        var daftar = document.getElementById(input.getAttribute('list'));
        var target = document.getElementById(input.dataset.kodeTarget);
        var peta = {};
        var tunda;

        function setelKode() {
            if (target) target.value = peta[input.value] || '';
        }

        input.addEventListener('input', function () {
            setelKode();
            clearTimeout(tunda);
            if (input.value.trim().length < 3) return;
            tunda = setTimeout(function () {
                fetch('/referensi/' + input.dataset.referensi + '/cari?q=' + encodeURIComponent(input.value), {headers: {'Accept': 'application/json'}})
                    .then(function (r) { return r.ok ? r.json() : []; })
                    .then(function (baris) {
                        daftar.innerHTML = '';
                        baris.forEach(function (b) {
                            peta[b.nama] = b.kode;
                            var opt = document.createElement('option');
                            opt.value = b.nama;
                            daftar.appendChild(opt);
                        });
                        setelKode();
                    })
                    .catch(function () {});
            }, 250);
        });
        input.addEventListener('change', setelKode);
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
