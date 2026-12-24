{{-- Tombol "Sambungkan": padanan Blade dari resources/js/Components/Sambungkan.vue paket klien Dashboard 2.4.0. --}}
<div class="card shadow mb-3" id="sambungkan" data-uji="sambungkan" data-langkah='@json($sambungkan['langkah'])'><div class="card-body">
    <details @if ($keadaan['kode'] === 'terputus') open @endif>
        <summary class="h5 mb-0">{{ $keadaan['kode'] === 'terputus' ? 'Sambungkan ke Dashboard' : 'Ganti alamat atau token, atau sambungkan ulang' }}</summary>
        <form class="mt-3">
            @csrf
            <p class="small text-muted mb-2">Salin alamat dan token dari Dashboard, menu <b>Peta Integrasi</b>. Sesudah itu semuanya berjalan sendiri.</p>
            <div class="row g-2 align-items-end">
                <div class="col-md"><label for="sambung-alamat" class="form-label small">Alamat Dashboard</label>
                    <input id="sambung-alamat" name="base_url" type="text" inputmode="url" class="form-control" value="{{ $sambungkan['formulir']['base_url'] }}" placeholder="https://dashboard.contoh.go.id" required></div>
                <div class="col-md"><label for="sambung-token" class="form-label small">Token</label>
                    <input id="sambung-token" name="token" type="password" autocomplete="off" class="form-control" placeholder="{{ $sambungkan['formulir']['token_terisi'] ? 'kosongkan bila tidak diganti' : 'tempel token di sini' }}" @if (! $sambungkan['formulir']['token_terisi']) required @endif></div>
                <div class="col-md-auto"><button class="btn btn-primary w-100 text-nowrap">Sambungkan</button></div>
            </div>
        </form>
    </details>
    <ul class="list-unstyled small mt-3 mb-0" aria-live="polite" hidden></ul>
    <div class="alert mt-3 mb-0 py-2" role="status" hidden></div>
</div></div>
<script>
    (function () {
        var kotak = document.getElementById('sambungkan'), form = kotak.querySelector('form'), daftar = kotak.querySelector('ul'), akhir = kotak.querySelector('[role=status]');
        var tombol = form.querySelector('button'), token = form.elements.token, langkah = JSON.parse(kotak.dataset.langkah);
        var TANDA = {selesai: ['✓', 'text-success'], perhatian: ['!', 'text-warning'], dilewati: ['–', 'text-muted'], gagal: ['✗', 'text-danger'], berjalan: ['…', 'text-primary'], menunggu: ['○', 'text-muted']};
        var HTTP = {401: 'Sesi Anda sudah berakhir. Muat ulang halaman ini lalu masuk lagi.', 419: 'Sesi Anda sudah berakhir. Muat ulang halaman ini lalu masuk lagi.',
            403: 'Akun Anda tidak berhak menyambungkan aplikasi. Minta admin teknis melakukannya.', 429: 'Terlalu sering dicoba. Tunggu satu menit.'};

        function tulis(li, nama, h) {
            li.dataset.status = h.status;
            li.innerHTML = '<span class="d-inline-block text-center fw-bold ' + TANDA[h.status][1] + '" style="width:1.5rem">' + TANDA[h.status][0] + '</span><span></span> <span class="' + (h.status === 'gagal' ? 'text-danger fw-bold' : 'text-muted') + '"></span>';
            li.children[1].textContent = nama;
            li.children[2].textContent = h.pesan || '';
        }
        function satu(kode) {
            var isi = {langkah: kode};
            if (kode === 'koneksi') { isi.base_url = form.elements.base_url.value; isi.token = token.value; }
            return fetch('/admin/status-integrasi/sambungkan', {method: 'POST', credentials: 'same-origin', body: JSON.stringify(isi),
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value}})
                .then(function (r) { return r.ok ? r.json() : {status: 'gagal', pesan: HTTP[r.status]}; })
                .then(function (h) { return h.status && TANDA[h.status] && h.pesan ? h : Promise.reject(); })
                .catch(function () { return {status: 'gagal', pesan: 'Prosesnya terhenti sebelum selesai. Klik Sambungkan lagi untuk melanjutkan.'}; });
        }
        // Perbarui kartu lain di halaman ini tanpa menghapus kemajuan di atas.
        function segarkan() {
            fetch(location.href, {credentials: 'same-origin'}).then(function (r) { return r.text(); }).then(function (t) {
                var baru = new DOMParser().parseFromString(t, 'text/html');
                document.querySelectorAll('[data-segar]').forEach(function (el) { var b = baru.getElementById(el.id); if (b) el.replaceWith(b); });
            }).catch(function () {});
        }
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (tombol.disabled) return;
            tombol.disabled = true;
            tombol.textContent = 'Berjalan…';
            daftar.hidden = false;
            akhir.hidden = true;
            daftar.innerHTML = '';
            var baris = langkah.map(function (l) { var li = document.createElement('li'); li.className = 'mb-1'; li.dataset.langkah = l.kode; tulis(li, l.nama, {status: 'menunggu'}); daftar.appendChild(li); return li; });
            var semua = [];
            (function lanjut(i) {
                if (i === langkah.length || semua.indexOf('gagal') >= 0) {
                    var s = semua.indexOf('gagal') >= 0 ? ['alert-danger', 'Belum selesai. Ikuti petunjuk merah di atas, lalu klik Sambungkan lagi; data yang sudah terkirim tidak dikirim dua kali.']
                        : semua.indexOf('perhatian') >= 0 ? ['alert-warning', 'Tersambung. Ada yang perlu dilihat, lihat tanda ! di atas.']
                        : ['alert-success', 'Selesai. Data sudah mengalir dan seterusnya berjalan otomatis.'];
                    akhir.className = 'alert mt-3 mb-0 py-2 ' + s[0];
                    akhir.textContent = s[1];
                    akhir.hidden = false;
                    tombol.disabled = false;
                    tombol.textContent = 'Sambungkan';
                    segarkan();
                    return;
                }
                tulis(baris[i], langkah[i].nama, {status: 'berjalan'});
                satu(langkah[i].kode).then(function (h) {
                    tulis(baris[i], langkah[i].nama, h);
                    semua.push(h.status);
                    if (langkah[i].kode === 'koneksi' && h.status === 'selesai') { token.value = ''; token.required = false; token.placeholder = 'kosongkan bila tidak diganti'; }
                    lanjut(i + 1);
                });
            })(0);
        });
    })();
</script>
