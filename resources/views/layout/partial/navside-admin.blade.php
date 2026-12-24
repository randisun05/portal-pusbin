@php
    $me = auth()->user();
@endphp
<!-- Menu -->
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
      <a href="/admin" class="pk-admin-logo">
        <span class="pk-admin-logo-badge">JF</span>
        <span class="pk-admin-logo-text">
          <span class="pk-admin-logo-line1">Admin Portal</span>
          <span class="pk-admin-logo-line2">JF MASN &middot; BKN</span>
        </span>
      </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
          <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>
      <div class="menu-inner-shadow"></div>
          <ul class="menu-inner py-1">
            <!-- Dashboard -->
            <li class="menu-item {{ Request::is('admin') ? 'active' : '' }}">
              <a href="/admin" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-circle"></i>
                <div data-i18n="Analytics">Dashboard</div>
              </a>
            </li>
            <li class="menu-header small text-uppercase mt-3">
                <span class="menu-header-text">MENU WEB</span>
              </li>
              @if($me->hasPermission('manage-highlight'))
              <li class="menu-item {{ Request::is('admin/highlight*') ? 'active' : '' }}">
                <a href="/admin/highlight" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Hightlight</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-publikasi'))
            <li class="menu-item {{ Request::is('admin/publikasi*') ? 'active' : '' }}">
                <a href="/admin/publikasi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Publikasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-comment'))
              <li class="menu-item {{ Request::is('admin/comment*') ? 'active' : '' }}">
                <a href="/admin/comment" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Komentar Publikasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-faq'))
              <li class="menu-item {{ Request::is('admin/faq*') ? 'active' : '' }}">
                <a href="/admin/faq" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">FAQ</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-pengetahuan'))
              <li class="menu-item {{ Request::is('admin/pengetahuan*') ? 'active' : '' }}">
                <a href="/admin/pengetahuan" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-bulb"></i>
                  <div data-i18n="Analytics">Basis Pengetahuan</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-chat-ai'))
              <li class="menu-item {{ Request::is('admin/pengaturan-chat*') ? 'active' : '' }}">
                <a href="/admin/pengaturan-chat" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-cog"></i>
                  <div data-i18n="Analytics">Pengaturan Chat AI</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-layanan'))
              <li class="menu-item {{ Request::is('admin/layanan', 'admin/layanan/*') ? 'active' : '' }}">
                <a href="/admin/layanan" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Layanan</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-layanan'))
              <li class="menu-item {{ Request::is('admin/layanan-halaman*') ? 'active' : '' }}">
                <a href="/admin/layanan-halaman" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-list-ul"></i>
                  <div data-i18n="Analytics">Menu Layanan (Navbar)</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-kegiatan'))
              <li class="menu-item {{ Request::is('admin/kegiatan*') ? 'active' : '' }}">
                <a href="/admin/kegiatan" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Kegiatan</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-organisasi'))
              <li class="menu-item {{ Request::is('admin/organisasi*') ? 'active' : '' }}">
                <a href="/admin/organisasi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Struktur Organisasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-profil'))
              <li class="menu-item {{ Request::is('admin/profil*') ? 'active' : '' }}">
                <a href="/admin/profil" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Profil Organisasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-misi'))
              <li class="menu-item {{ Request::is('admin/misi*') ? 'active' : '' }}">
                <a href="/admin/misi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Misi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-pesankontak'))
              <li class="menu-item {{ Request::is('admin/pesankontak*') ? 'active' : '' }}">
                <a href="/admin/pesankontak" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Pesan Kontak</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-konsultasi'))
              <li class="menu-item {{ Request::is('admin/konsultasi') ? 'active' : '' }}">
                <a href="/admin/konsultasi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Jadwal Konsultasi</div>
                </a>
              </li>
              <li class="menu-item {{ Request::is('admin/konsultasi-tiket*') || Request::is('admin/konsultasi/*') ? 'active' : '' }}">
                <a href="/admin/konsultasi-tiket" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Tiket Konsultasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-dashboard'))
              <li class="menu-item {{ Request::is('admin/dashboard*') ? 'active' : '' }}">
                <a href="/admin/dashboard" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-bar-chart-alt-2"></i>
                  <div data-i18n="Analytics">Dashboard Eksternal</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-kodekonsultasi'))
              <li class="menu-item {{ Request::is('admin/kodekonsultasi*') ? 'active' : '' }}">
                <a href="/admin/kodekonsultasi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Kode Konsultasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-notula'))
              <li class="menu-item {{ Request::is('admin/notula', 'admin/notula/*') ? 'active' : '' }}">
                <a href="/admin/notula" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Notula</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-absensi'))
              <li class="menu-item {{ Request::is('admin/absensi') || Request::is('admin/absensi/*') ? 'active' : '' }}">
                <a href="/admin/absensi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Absensi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('view-statistik'))
              <li class="menu-item {{ Request::is('admin/absensi-statistik*') ? 'active' : '' }}">
                <a href="/admin/absensi-statistik" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Statistik Absensi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-jadwalukom'))
              <li class="menu-item {{ Request::is('admin/jadwalukom*') ? 'active' : '' }}">
                <a href="/admin/jadwalukom" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Jadwal Ujikom</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-sertifikat'))
              <li class="menu-item {{ Request::is('admin/sertifikat') || Request::is('admin/sertifikat/*') ? 'active' : '' }}">
                <a href="/admin/sertifikat" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Sertifikat</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-sertifikat-template'))
              <li class="menu-item {{ Request::is('admin/sertifikat-template*') || Request::is('admin/pengaturan-sertifikat*') ? 'active' : '' }}">
                <a href="/admin/sertifikat-template" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Template & Nomor Sertifikat</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-repository'))
              <li class="menu-item {{ Request::is('admin/repository*') ? 'active' : '' }}">
                <a href="/admin/repository" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Repository</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-survei'))
              <li class="menu-item {{ Request::is('admin/survei') || Request::is('admin/survei/*') ? 'active' : '' }}">
                <a href="/admin/survei" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Survei</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-formulir'))
              <li class="menu-item {{ Request::is('admin/formulir') || Request::is('admin/formulir/*') ? 'active' : '' }}">
                <a href="/admin/formulir" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-list-check"></i>
                  <div data-i18n="Analytics">Formulir</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('view-statistik'))
              <li class="menu-item {{ Request::is('admin/survei-statistik*') ? 'active' : '' }}">
                <a href="/admin/survei-statistik" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Statistik Survei</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('view-statistik'))
              <li class="menu-item {{ Request::is('admin/konsultasi-statistik*') ? 'active' : '' }}">
                <a href="/admin/konsultasi-statistik" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Statistik Konsultasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('view-statistik'))
              <li class="menu-item {{ Request::is('admin/ekosistem*') ? 'active' : '' }}">
                <a href="/admin/ekosistem" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-bar-chart-alt-2"></i>
                  <div data-i18n="Analytics">Ringkasan dari Dashboard</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('view-statistik'))
              <li class="menu-item {{ Request::is('admin/survei-kepuasan*') ? 'active' : '' }}">
                <a href="/admin/survei-kepuasan" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Dashboard Kepuasan</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('view-auditlog'))
              <li class="menu-item {{ Request::is('admin/auditlog*') ? 'active' : '' }}">
                <a href="/admin/auditlog" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Audit Trail</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('export-data-pribadi'))
              <li class="menu-item {{ Request::is('admin/data-pribadi*') ? 'active' : '' }}">
                <a href="/admin/data-pribadi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-export"></i>
                  <div data-i18n="Analytics">Ekspor Data Pribadi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('view-pengunjung'))
              <li class="menu-item {{ Request::is('admin/pengunjung*') ? 'active' : '' }}">
                <a href="/admin/pengunjung" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Monitoring Pengunjung</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('manage-users'))
              <li class="menu-item {{ Request::is('admin/register*') ? 'active' : '' }}">
                <a href="/admin/register" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Registrasi Admin</div>
                </a>
              </li>
              <li class="menu-item {{ Request::is('admin/role*') ? 'active' : '' }}">
                <a href="/admin/role" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-home-circle"></i>
                  <div data-i18n="Analytics">Role &amp; Permission</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('lihat-status-integrasi'))
              <li class="menu-item {{ Request::is('admin/status-integrasi*') ? 'active' : '' }}">
                <a href="/admin/status-integrasi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-check-shield"></i>
                  <div data-i18n="Analytics">Status Integrasi</div>
                </a>
              </li>
              @endif
              @if($me->hasPermission('kelola-integrasi'))
              <li class="menu-item {{ Request::is('admin/integrasi*') ? 'active' : '' }}">
                <a href="/admin/integrasi" class="menu-link">
                  <i class="menu-icon tf-icons bx bx-transfer-alt"></i>
                  <div data-i18n="Analytics">Integrasi: Lanjutan</div>
                </a>
              </li>
              @endif
          </ul>
</aside>
    <!-- / Menu -->

