<?php
require_once __DIR__ . '/includes/auth.php';
$admin_page_title = 'Kelola Header Halaman & Bar Navigasi Atas';
$db = getDB();

$flash = '';
$error = '';

$slot_defaults      = getNavbarSlotDefaults();
$ready_nav_catalog  = getNavbarPagesCatalog(false);
$full_nav_catalog   = getNavbarPagesCatalog(true);

$fields = array_merge([
    // Tab 1: Brand Bar Atas & Footer + Header Kategori Dropdown
    'navbar_brand_title'        => 'Lembaga Penjaminan Mutu',
    'navbar_brand_subtitle'     => 'Universitas Katolik Soegijapranata',
    'footer_brand_title'        => 'Lembaga Penjaminan Mutu',
    'footer_brand_subtitle'     => 'Universitas Katolik Soegijapranata',
    'footer_copyright'          => 'Lembaga Penjaminan Mutu Universitas Katolik Soegijapranata. All rights reserved.',

    'nav_cat_profil'            => 'Tata Kelola & Organisasi',
    'nav_cat_spmi'              => 'Sistem Penjaminan Mutu',
    'nav_cat_ami'               => 'Audit Mutu Internal',
    'nav_cat_akreditasi'        => 'Status & Rekognisi Mutu',
    'nav_cat_faq'               => 'Pusat Pengetahuan & Edukasi',
    'nav_cat_layanan'           => 'Layanan & Kemitraan Mutu',

    // Tab 2: Beranda & CTA
    'home_badge_text'           => 'Sistem Penjaminan Mutu Internal (SPMI)',
    'home_headline'             => 'Mewujudkan Budaya Mutu & Keunggulan Akademik Berkelanjutan',
    'home_subheadline'          => 'Lembaga Penjaminan Mutu Universitas Katolik Soegijapranata berkomitmen mengawal standar mutu tridharma perguruan tinggi berstandar nasional dan internasional.',
    'beranda_cta_title'         => 'Butuh Informasi Lebih Lanjut?',
    'beranda_cta_sub'           => 'Tim Lembaga Penjaminan Mutu Universitas Katolik Soegijapranata siap membantu Anda. Hubungi kami untuk pertanyaan seputar penjaminan mutu, akreditasi, dan dokumen SPMI.',

    // Tab 3: Profil
    'header_profil_sejarah_badge'  => 'Lembaga Penjaminan Mutu',
    'header_profil_sejarah_title'  => 'Profil & Sejarah LPM',
    'header_profil_sejarah_sub'    => '',
    'header_profil_visimisi_badge' => 'Lembaga Penjaminan Mutu',
    'header_profil_visimisi_title' => 'Visi dan Misi LPM',
    'header_profil_visimisi_sub'   => '',
    'header_profil_struktur_badge' => 'Lembaga Penjaminan Mutu',
    'header_profil_struktur_title' => 'Struktur Organisasi LPM',
    'header_profil_struktur_sub'   => '',

    // Tab 4: SPMI (Header + Isi Mengenal SPMI)
    'header_spmi_mengenal_badge' => 'Sistem Penjaminan Mutu Internal',
    'header_spmi_mengenal_title' => 'Mengenal SPMI & Portal Mutu',
    'spmi_banner_subtitle'       => 'Kerangka terpadu penetapan, pelaksanaan, evaluasi, pengendalian, dan peningkatan standar mutu (PPEPP) di UNIKA Soegijapranata.',
    'header_spmi_ppepp_badge'    => 'Sistem Penjaminan Mutu Internal',
    'header_spmi_ppepp_title'    => 'Siklus Mutu PPEPP',
    'header_spmi_ppepp_sub'      => '',
    'header_spmi_dokumen_badge'  => 'Sistem Penjaminan Mutu Internal',
    'header_spmi_dokumen_title'  => 'Dokumen Mutu SPMI',
    'header_spmi_dokumen_sub'    => '',
    'spmi_intro_badge'           => 'Pengantar Mutu',
    'spmi_intro_title'           => 'Mengenal SPMI di Universitas Katolik Soegijapranata',
    'spmi_intro_text'            => "Sistem Penjaminan Mutu Internal (SPMI) merupakan suatu sistem yang dikembangkan dan dilaksanakan secara mandiri oleh perguruan tinggi untuk menjamin dan meningkatkan mutu penyelenggaraan pendidikan tinggi secara terencana, sistematis, dan berkelanjutan.\n\nSPMI dilaksanakan melalui siklus PPEPP yang meliputi Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan Standar Pendidikan Tinggi. Siklus ini menjadi landasan bagi seluruh unit kerja, fakultas, dan program studi dalam memastikan bahwa penyelenggaraan pendidikan tinggi telah memenuhi standar yang ditetapkan serta terus ditingkatkan sesuai dengan perkembangan dan kebutuhan institusi.\n\nMelalui penerapan SPMI, Universitas Katolik Soegijapranata membangun komitmen bersama untuk mewujudkan tata kelola perguruan tinggi yang bermutu, akuntabel, dan berorientasi pada perbaikan berkelanjutan.",
    'spmi_intro_quote'           => 'SPMI bukan sekadar kewajiban memenuhi standar, melainkan komitmen bersama untuk membangun budaya mutu dan mewujudkan keunggulan institusi secara berkelanjutan.',
    'spmi_tujuan_title'          => 'Tujuan Pokok SPMI',
    'spmi_tujuan_intro'          => 'Tujuan pokok SPMI meliputi:',
    'spmi_tujuan_items'          => "Menjamin pemenuhan standar mutu, yaitu memastikan seluruh penyelenggaraan pendidikan tinggi, baik akademik maupun nonakademik, dilaksanakan sesuai standar yang telah ditetapkan.\nMeningkatkan mutu secara berkelanjutan, melalui pelaksanaan siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan).\nMembangun budaya mutu, dengan menumbuhkan kesadaran dan tanggung jawab seluruh sivitas akademika serta unit kerja terhadap mutu.\nMendorong pencapaian visi dan misi perguruan tinggi, melalui penyelenggaraan tridharma perguruan tinggi dan tata kelola institusi yang bermutu.\nMempersiapkan perguruan tinggi menghadapi akreditasi, melalui pengelolaan mutu yang sistematis, terdokumentasi, dan berbasis bukti.",
    'spmi_regulasi_title'        => 'Landasan Regulasi',
    'spmi_regulasi_items'        => "Undang-Undang Nomor 12 Tahun 2012 tentang Pendidikan Tinggi.\nPeraturan Menteri Pendidikan Tinggi, Sains, dan Teknologi Nomor 39 Tahun 2025 tentang Penjaminan Mutu Pendidikan Tinggi sebagaimana telah diubah dengan Permendiktisaintek Nomor 10 Tahun 2026.",
    'spmi_regulasi_closing'      => 'Melalui landasan regulasi tersebut, Universitas mengembangkan SPMI berdasarkan siklus PPEPP dengan memperhatikan Standar Nasional Pendidikan Tinggi dan standar pendidikan tinggi yang ditetapkan oleh Universitas sesuai visi, misi, dan karakteristik institusi.',

    // Tab 5: AMI
    'header_ami_badge'        => 'Evaluasi & Pengendalian Mutu',
    'header_ami_title'        => 'Mengenal Audit Mutu Internal (AMI)',
    'ami_banner_subtitle'     => 'Mekanisme pengawasan dan evaluasi independen berkala untuk memastikan ketercapaian standar mutu tridharma perguruan tinggi.',
    'header_siklus_ami_badge' => 'Pelaksanaan Mutu Komprehensif',
    'header_siklus_ami_title' => 'Siklus Audit Mutu Internal (AMI)',
    'ami_siklus_banner_desc'  => 'Rangkaian terintegrasi tahapan Siklus 1 hingga Siklus 5 AMI Universitas Katolik Soegijapranata untuk menjamin standar mutu pendidikan tinggi yang unggul dan berkelanjutan.',

    // Tab 6: Akreditasi
    'header_akred_inst_badge'    => 'Status Resmi BAN-PT',
    'header_akred_inst_title'    => 'Akreditasi Institusi',
    'header_akred_inst_sub'      => 'Universitas Katolik Soegijapranata meraih peringkat akreditasi tertinggi UNGGUL berdasarkan Surat Keputusan Badan Akreditasi Nasional Perguruan Tinggi.',
    'header_akred_lembaga_badge' => 'Badan Akreditasi Resmi',
    'header_akred_lembaga_title' => 'Lembaga Akreditasi',
    'header_akred_lembaga_sub'   => 'Program studi di lingkungan UNIKA Soegijapranata diakreditasi oleh Badan Akreditasi Nasional Perguruan Tinggi (BAN-PT) serta Lembaga Akreditasi Mandiri (LAM) sesuai rumpun keilmuan.',
    'header_pemeringkatan_badge' => 'Rekognisi & Prestasi Mutu',
    'header_pemeringkatan_title' => 'Pemeringkatan Universitas & Jurusan',
    'header_pemeringkatan_sub'   => 'Capaian peringkat resmi dan rekognisi mutu Universitas Katolik Soegijapranata (SCU) dari lembaga pemeringkat independen bereputasi pada skala Internasional, Nasional, dan Lokal.',
    'header_akred_prodi_badge'   => 'Program Studi & Berkas Resmi',
    'header_akred_prodi_title'   => 'Daftar Akreditasi Program Studi',
    'header_akred_prodi_sub'     => 'Cari peringkat akreditasi program studi Anda dan unduh salinan digital resmi Surat Keputusan (SK) serta Sertifikat Akreditasi.',

    // Tab 7: Knowledge, Berita, Layanan & Kontak
    'header_faq_badge'        => 'Tanya Jawab & Bantuan',
    'header_faq_title'        => 'Tanya Jawab (FAQ) Mutu',
    'header_faq_sub'          => 'Temukan jawaban atas pertanyaan lazim terkait tata kelola penjaminan mutu, pelaksanaan audit internal, hingga persiapan akreditasi program studi.',
    'header_glosarium_badge'  => 'Kamus & Terminologi Mutu',
    'header_glosarium_title'  => 'Glosarium Penjaminan Mutu',
    'header_glosarium_sub'    => 'Panduan referensi terminologi, singkatan resmi, dan konsep teknis yang digunakan dalam penjaminan mutu pendidikan tinggi.',
    'header_kalender_badge'   => 'Jadwal & Agenda Resmi Mutu',
    'header_kalender_title'   => 'Kalender Mutu',
    'header_kalender_sub'     => '',
    'header_buletin_badge'    => 'Publikasi Berkala LPM',
    'header_buletin_title'    => 'Arsip Buletin JAMUS',
    'header_buletin_sub'      => '',
    'buletin_intro_text'      => 'Temukan beragam informasi, wawasan, dan inspirasi seputar penjaminan mutu melalui koleksi Buletin JAMUS. Jelajahi setiap edisi berdasarkan tahun terbit untuk mengikuti perkembangan, praktik baik, dan upaya peningkatan mutu di Universitas Katolik Soegijapranata.',
    'buletin_section_title'   => 'Arsip Buletin JAMUS',
    'buletin_section_desc'    => 'Pilih tahun terbit untuk memfokuskan koleksi atau jelajahi seluruh edisi Buletin JAMUS Universitas Katolik Soegijapranata.',
    'header_berita_badge'     => 'Publikasi & Dokumentasi',
    'header_berita_title'     => 'Berita & Kegiatan',
    'header_berita_sub'       => '',
    'pelatihan_hero_title'    => 'Info Pelatihan Lembaga Penjaminan Mutu',
    'pelatihan_hero_desc'     => 'Program Pelatihan, Bimbingan Teknis, Sertifikasi Auditor Mutu Internal (AMI), dan Klinik Akreditasi Perguruan Tinggi Mitra',
    'header_kunjungan_badge'  => 'Layanan & Kemitraan Mutu',
    'header_kunjungan_title'  => 'Permohonan Kunjungan Resmi',
    'header_kunjungan_sub'    => 'Formulir pengajuan kunjungan studi banding, benchmarking pengelolaan mutu, SPMI, AMI, dan akreditasi ke LPM UNIKA.',
    'header_layanan_title'    => 'Kritik & Saran',
    'layanan_banner_sub'      => 'Kanal terpadu permohonan kunjungan studi banding, konsultasi sistem penjaminan mutu, serta penyampaian aspirasi.',
    'survei_header_title'     => 'Survei Kepuasan Pelayanan',
    'survei_header_sub1'      => 'Lembaga Penjaminan Mutu',
    'survei_header_sub2'      => 'Universitas Katolik Soegijapranata',
    'survei_header_intro'     => 'Penilaian Bapak/Ibu/Saudara/i sangat bermanfaat untuk peningkatan layanan Lembaga Penjaminan Mutu Universitas Katolik Soegijapranata pada masa yang akan datang.',
    'header_evaluasi_badge'   => 'INTERNAL PENJAMINAN MUTU',
    'header_evaluasi_title'   => 'Evaluasi Kinerja Personel LPM',
    'header_evaluasi_sub'     => 'Universitas Katolik Soegijapranata',
    'header_kontak_badge'     => 'Hubungi Kami',
    'header_kontak_title'     => 'Kontak Lembaga Penjaminan Mutu',
    'kontak_banner_sub'       => 'Hubungi kami untuk informasi, konsultasi SPMI, atau koordinasi penjaminan mutu Universitas Katolik Soegijapranata.',
], $slot_defaults);

$valid_tabs = ['navbar', 'beranda', 'profil', 'spmi', 'ami', 'akreditasi', 'lainnya'];
$active_tab = $_GET['tab'] ?? ($_GET['page'] ?? 'navbar');
if (!in_array($active_tab, $valid_tabs, true)) {
    $active_tab = 'navbar';
}

$valid_catalog_keys = array_keys($full_nav_catalog);
$valid_catalog_keys[] = '__none__';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_tab = $_POST['active_tab'] ?? $active_tab;
    if (!in_array($post_tab, $valid_tabs, true)) {
        $post_tab = 'navbar';
    }
    foreach ($fields as $key => $default_val) {
        if (array_key_exists($key, $_POST)) {
            $val = trim((string)$_POST[$key]);
            if (strpos($key, 'nav_slot_') === 0) {
                if (!in_array($val, $valid_catalog_keys, true)) {
                    $val = $default_val;
                }
            }
            setPengaturan($key, $val);
        }
    }
    $_SESSION['flash'] = 'Pengaturan Header & Bar Navigasi berhasil diperbarui langsung ke website!';
    redirect(SITE_URL . '/admin/pengaturan-halaman.php?tab=' . urlencode($post_tab));
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Load current values
$current_values = [];
foreach ($fields as $key => $default_val) {
    $current_values[$key] = getPengaturan($key, $default_val);
}

// Group ready catalog pages by category for <optgroup>
$grouped_ready_catalog = [];
foreach ($ready_nav_catalog as $ckey => $cmeta) {
    $grouped_ready_catalog[$cmeta['group']][$ckey] = $cmeta;
}

/**
 * Helper untuk merender dropdown pilihan halaman siap pakai pada slot Bar Navigasi & Sub-Menu.
 */
function renderNavbarSlotSelect(string $slotName, string $currentVal, array $groupedReadyCatalog, array $fullCatalog, string $selectClass = 'form-select'): string {
    $html = '<select name="' . e($slotName) . '" class="' . e($selectClass) . '" style="cursor:pointer;">';
    $html .= '<option value="__none__"' . ($currentVal === '__none__' ? ' selected' : '') . '>-- Tidak Ditampilkan (Kosong) --</option>';

    if ($currentVal !== '__none__' && !isset($groupedReadyCatalog[$fullCatalog[$currentVal]['group'] ?? ''][$currentVal]) && isset($fullCatalog[$currentVal])) {
        $cLabel = $fullCatalog[$currentVal]['option_label'] ?? $fullCatalog[$currentVal]['nav_label'];
        $html .= '<option value="' . e($currentVal) . '" selected>[Belum Siap / Draf - Disembunyikan] ' . e($cLabel) . '</option>';
    }

    foreach ($groupedReadyCatalog as $groupName => $items) {
        $html .= '<optgroup label="' . e($groupName) . '">';
        foreach ($items as $k => $meta) {
            $sel = ($currentVal === $k) ? ' selected' : '';
            $optText = $meta['option_label'] ?? $meta['nav_label'];
            $html .= '<option value="' . e($k) . '"' . $sel . '>' . e($optText) . '</option>';
        }
        $html .= '</optgroup>';
    }
    $html .= '</select>';
    return $html;
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="row justify-content-center">
    <div class="col-xl-11">
        <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:1.5rem;font-size:0.85rem;color:var(--text-muted);">
            <a href="dashboard.php" style="color:var(--text-muted);">Dashboard</a>
            <span>/</span>
            <span style="color:var(--navy);">Kelola Header Halaman &amp; Bar Navigasi Atas</span>
        </div>

        <?php if ($flash): ?>
        <div class="alert-lpm alert-success mb-4 d-flex align-items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <div><?= e($flash) ?></div>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 style="font-size:1.35rem;font-weight:800;color:var(--navy);margin:0;">Kelola Header Halaman &amp; Bar Navigasi Atas</h2>
                <p style="font-size:0.875rem;color:var(--text-muted);margin:0.25rem 0 0;">
                    Pilih halaman yang sudah siap ditampilkan untuk mengisi Bar Navigasi (Navbar) atas serta kelola judul banner setiap halaman.
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="pengaturan.php" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" style="border-radius:6px;font-weight:600;">
                    <i class="bi bi-gear"></i> Identitas &amp; Kontak
                </a>
                <a href="advance-setting.php" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" style="border-radius:6px;font-weight:600;">
                    <i class="bi bi-layout-text-window-reverse"></i> Visual Page Builder &rarr;
                </a>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <ul class="nav nav-pills mb-4 gap-2 p-2 rounded-3 bg-white border flex-wrap" id="pageTabs">
            <li class="nav-item">
                <a class="nav-link <?= $active_tab === 'navbar' ? 'active' : '' ?>" href="pengaturan-halaman.php?tab=navbar" style="font-weight:600;font-size:0.86rem;border-radius:8px;">
                    <i class="bi bi-menu-button-wide me-1"></i> Bar Atas &amp; Footer
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $active_tab === 'beranda' ? 'active' : '' ?>" href="pengaturan-halaman.php?tab=beranda" style="font-weight:600;font-size:0.86rem;border-radius:8px;">
                    <i class="bi bi-house-door me-1"></i> Beranda
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $active_tab === 'profil' ? 'active' : '' ?>" href="pengaturan-halaman.php?tab=profil" style="font-weight:600;font-size:0.86rem;border-radius:8px;">
                    <i class="bi bi-building me-1"></i> Header Profil
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $active_tab === 'spmi' ? 'active' : '' ?>" href="pengaturan-halaman.php?tab=spmi" style="font-weight:600;font-size:0.86rem;border-radius:8px;">
                    <i class="bi bi-file-earmark-check me-1"></i> Header &amp; Isi SPMI
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $active_tab === 'ami' ? 'active' : '' ?>" href="pengaturan-halaman.php?tab=ami" style="font-weight:600;font-size:0.86rem;border-radius:8px;">
                    <i class="bi bi-clipboard-check me-1"></i> Header AMI
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $active_tab === 'akreditasi' ? 'active' : '' ?>" href="pengaturan-halaman.php?tab=akreditasi" style="font-weight:600;font-size:0.86rem;border-radius:8px;">
                    <i class="bi bi-award me-1"></i> Header Akreditasi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $active_tab === 'lainnya' ? 'active' : '' ?>" href="pengaturan-halaman.php?tab=lainnya" style="font-weight:600;font-size:0.86rem;border-radius:8px;">
                    <i class="bi bi-grid me-1"></i> FAQ, Buletin, Berita &amp; Layanan
                </a>
            </li>
        </ul>

        <div class="admin-table-wrap">
            <div class="admin-table-topbar">
                <div class="admin-table-title">
                    <?php
                    $tab_titles = [
                        'navbar'     => 'Pengaturan Bar Navigasi Atas (Pilih Halaman Tersedia), Sub-Menu & Brand Footer',
                        'beranda'    => 'Pengaturan Teks Halaman Beranda & Seksi CTA Bawah',
                        'profil'     => 'Pengaturan Header Halaman Profil (Sejarah, Visi Misi, Struktur)',
                        'spmi'       => 'Pengaturan Header Halaman SPMI, Mengenal SPMI, Tujuan Pokok & Landasan Regulasi',
                        'ami'        => 'Pengaturan Header Halaman AMI (Mengenal AMI & Siklus AMI)',
                        'akreditasi' => 'Pengaturan Header Halaman Akreditasi (Institusi, Lembaga, Pemeringkatan, Prodi)',
                        'lainnya'    => 'Pengaturan Header Halaman FAQ, Glosarium, Kalender, Buletin JAMUS, Berita & Layanan'
                    ];
                    echo $tab_titles[$active_tab] ?? 'Pengaturan Konten Halaman';
                    ?>
                </div>
            </div>

            <div style="padding:1.75rem;">
                <form method="POST">
                    <input type="hidden" name="active_tab" value="<?= e($active_tab) ?>">

                    <?php if ($active_tab === 'navbar'): ?>
                    <!-- TAB 1: BAR ATAS & FOOTER -->
                    <div class="p-3 rounded-3 bg-light border mb-4">
                        <h6 class="fw-bold text-navy mb-3"><i class="bi bi-badge-tm me-1 text-primary"></i> Identitas Brand di Bar Atas (Navbar) &amp; Bagian Bawah (Footer)</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Judul Brand Bar Atas</label>
                                <input type="text" name="navbar_brand_title" class="form-control" value="<?= e($current_values['navbar_brand_title']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Subjudul Brand Bar Atas</label>
                                <input type="text" name="navbar_brand_subtitle" class="form-control" value="<?= e($current_values['navbar_brand_subtitle']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Judul Brand Footer Bawah</label>
                                <input type="text" name="footer_brand_title" class="form-control" value="<?= e($current_values['footer_brand_title']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Subjudul Brand Footer Bawah</label>
                                <input type="text" name="footer_brand_subtitle" class="form-control" value="<?= e($current_values['footer_brand_subtitle']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small">Teks Copyright Footer</label>
                                <input type="text" name="footer_copyright" class="form-control" value="<?= e($current_values['footer_copyright']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h6 class="fw-bold text-navy mb-0"><i class="bi bi-list-ul me-1 text-primary"></i> Pilihan Menu Utama Bar Navigasi Atas</h6>
                            <span class="badge bg-white text-muted border fw-normal" style="font-size:0.75rem;">
                                <i class="bi bi-check-circle-fill text-success me-1"></i> Hanya menampilkan halaman yang siap (Published)
                            </span>
                        </div>
                        <div class="row g-3">
                            <?php
                            $main_slot_hints = [
                                1 => 'Posisi 1 (Kiri)',
                                2 => 'Posisi 2',
                                3 => 'Posisi 3',
                                4 => 'Posisi 4',
                                5 => 'Posisi 5',
                                6 => 'Posisi 6',
                                7 => 'Posisi 7',
                                8 => 'Posisi 8 (Tombol Ungu)',
                            ];
                            foreach ($main_slot_hints as $idx => $hint):
                                $skey = 'nav_slot_main_' . $idx;
                            ?>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Menu <?= $idx ?> <span class="text-muted fw-normal">(<?= $hint ?>)</span></label>
                                <?= renderNavbarSlotSelect($skey, $current_values[$skey], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-3 small text-muted">
                            <i class="bi bi-info-circle me-1 text-primary"></i> Halaman yang masih berstatus <strong>Draf</strong> di menu <a href="page-list.php" class="text-decoration-underline">Kelola Halaman Web</a> otomatis tidak muncul dalam pilihan agar tidak menampilkan menu yang belum siap.
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border bg-white h-100">
                                <div class="fw-bold small text-purple mb-2">Sub-Menu Dropdown: Profil</div>
                                <div class="mb-2"><label class="form-label small mb-1">Header Kategori Dropdown</label><input type="text" name="nav_cat_profil" class="form-control form-control-sm" value="<?= e($current_values['nav_cat_profil']) ?>"></div>
                                <?php for ($i = 1; $i <= 4; $i++): $sk = 'nav_slot_profil_' . $i; ?>
                                <div class="<?= $i < 4 ? 'mb-2' : '' ?>">
                                    <label class="form-label small mb-1">Sub-menu <?= $i ?><?= $i === 4 ? ' (Opsional)' : '' ?></label>
                                    <?= renderNavbarSlotSelect($sk, $current_values[$sk], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border bg-white h-100">
                                <div class="fw-bold small text-purple mb-2">Sub-Menu Dropdown: SPMI &amp; AMI</div>
                                <div class="row g-2">
                                    <div class="col-6"><label class="form-label small mb-1">Kategori SPMI</label><input type="text" name="nav_cat_spmi" class="form-control form-control-sm" value="<?= e($current_values['nav_cat_spmi']) ?>"></div>
                                    <div class="col-6"><label class="form-label small mb-1">Kategori AMI</label><input type="text" name="nav_cat_ami" class="form-control form-control-sm" value="<?= e($current_values['nav_cat_ami']) ?>"></div>
                                    <div class="col-6"><label class="form-label small mb-1">SPMI 1</label><?= renderNavbarSlotSelect('nav_slot_spmi_1', $current_values['nav_slot_spmi_1'], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?></div>
                                    <div class="col-6"><label class="form-label small mb-1">AMI 1</label><?= renderNavbarSlotSelect('nav_slot_ami_1', $current_values['nav_slot_ami_1'], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?></div>
                                    <div class="col-6"><label class="form-label small mb-1">SPMI 2</label><?= renderNavbarSlotSelect('nav_slot_spmi_2', $current_values['nav_slot_spmi_2'], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?></div>
                                    <div class="col-6"><label class="form-label small mb-1">AMI 2</label><?= renderNavbarSlotSelect('nav_slot_ami_2', $current_values['nav_slot_ami_2'], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?></div>
                                    <div class="col-6"><label class="form-label small mb-1">SPMI 3</label><?= renderNavbarSlotSelect('nav_slot_spmi_3', $current_values['nav_slot_spmi_3'], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?></div>
                                    <div class="col-6"><label class="form-label small mb-1">AMI 3 (Opsional)</label><?= renderNavbarSlotSelect('nav_slot_ami_3', $current_values['nav_slot_ami_3'], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?></div>
                                    <div class="col-6"><label class="form-label small mb-1">SPMI 4 (Opsional)</label><?= renderNavbarSlotSelect('nav_slot_spmi_4', $current_values['nav_slot_spmi_4'], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border bg-white h-100">
                                <div class="fw-bold small text-purple mb-2">Sub-Menu Dropdown: Akreditasi</div>
                                <div class="mb-2"><label class="form-label small mb-1">Header Kategori</label><input type="text" name="nav_cat_akreditasi" class="form-control form-control-sm" value="<?= e($current_values['nav_cat_akreditasi']) ?>"></div>
                                <?php for ($i = 1; $i <= 5; $i++): $sk = 'nav_slot_akred_' . $i; ?>
                                <div class="<?= $i < 5 ? 'mb-2' : '' ?>">
                                    <label class="form-label small mb-1">Sub-menu <?= $i ?><?= $i === 5 ? ' (Opsional)' : '' ?></label>
                                    <?= renderNavbarSlotSelect($sk, $current_values[$sk], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border bg-white h-100">
                                <div class="fw-bold small text-purple mb-2">Sub-Menu Dropdown: FAQ</div>
                                <div class="mb-2"><label class="form-label small mb-1">Header Kategori</label><input type="text" name="nav_cat_faq" class="form-control form-control-sm" value="<?= e($current_values['nav_cat_faq']) ?>"></div>
                                <?php for ($i = 1; $i <= 5; $i++): $sk = 'nav_slot_faq_' . $i; ?>
                                <div class="<?= $i < 5 ? 'mb-2' : '' ?>">
                                    <label class="form-label small mb-1">Sub-menu <?= $i ?><?= $i === 5 ? ' (Opsional)' : '' ?></label>
                                    <?= renderNavbarSlotSelect($sk, $current_values[$sk], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border bg-white h-100">
                                <div class="fw-bold small text-purple mb-2">Sub-Menu Dropdown: Layanan</div>
                                <div class="mb-2"><label class="form-label small mb-1">Header Kategori</label><input type="text" name="nav_cat_layanan" class="form-control form-control-sm" value="<?= e($current_values['nav_cat_layanan']) ?>"></div>
                                <?php for ($i = 1; $i <= 5; $i++): $sk = 'nav_slot_layanan_' . $i; ?>
                                <div class="<?= $i < 5 ? 'mb-2' : '' ?>">
                                    <label class="form-label small mb-1">Sub-menu <?= $i ?><?= $i === 5 ? ' (Opsional)' : '' ?></label>
                                    <?= renderNavbarSlotSelect($sk, $current_values[$sk], $grouped_ready_catalog, $full_nav_catalog, 'form-select form-select-sm') ?>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($active_tab === 'beranda'): ?>
                    <!-- TAB 2: BERANDA -->
                    <div class="mb-4">
                        <label class="form-label fw-bold text-navy">Badge Sorotan Atas (Hero Top Pill)</label>
                        <input type="text" name="home_badge_text" class="form-control" value="<?= e($current_values['home_badge_text']) ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold text-navy">Headline Utama Beranda (Hero Heading H1)</label>
                        <input type="text" name="home_headline" class="form-control fw-bold" value="<?= e($current_values['home_headline']) ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold text-navy">Subheadline / Paragraf Pengantar Beranda</label>
                        <textarea name="home_subheadline" class="form-control" rows="3"><?= e($current_values['home_subheadline']) ?></textarea>
                    </div>
                    <div class="row g-3 mb-4 p-3 bg-light rounded-3 border">
                        <div class="col-12"><h6 class="fw-bold text-navy mb-0">Bagian CTA Bawah Beranda</h6></div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Judul CTA</label>
                            <input type="text" name="beranda_cta_title" class="form-control" value="<?= e($current_values['beranda_cta_title']) ?>">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-bold">Deskripsi CTA</label>
                            <textarea name="beranda_cta_sub" class="form-control" rows="2"><?= e($current_values['beranda_cta_sub']) ?></textarea>
                        </div>
                    </div>

                    <?php elseif ($active_tab === 'profil'): ?>
                    <!-- TAB 3: HEADER PROFIL -->
                    <div class="vstack gap-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Profil &amp; Sejarah LPM</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_profil_sejarah_badge" class="form-control" value="<?= e($current_values['header_profil_sejarah_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_profil_sejarah_title" class="form-control fw-bold" value="<?= e($current_values['header_profil_sejarah_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Header (Opsional)</label><input type="text" name="header_profil_sejarah_sub" class="form-control" value="<?= e($current_values['header_profil_sejarah_sub']) ?>"></div>
                            </div>
                        </div>
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Visi dan Misi LPM</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_profil_visimisi_badge" class="form-control" value="<?= e($current_values['header_profil_visimisi_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_profil_visimisi_title" class="form-control fw-bold" value="<?= e($current_values['header_profil_visimisi_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Header (Opsional)</label><input type="text" name="header_profil_visimisi_sub" class="form-control" value="<?= e($current_values['header_profil_visimisi_sub']) ?>"></div>
                            </div>
                        </div>
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Struktur Organisasi LPM</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_profil_struktur_badge" class="form-control" value="<?= e($current_values['header_profil_struktur_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_profil_struktur_title" class="form-control fw-bold" value="<?= e($current_values['header_profil_struktur_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Header (Opsional)</label><input type="text" name="header_profil_struktur_sub" class="form-control" value="<?= e($current_values['header_profil_struktur_sub']) ?>"></div>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($active_tab === 'spmi'): ?>
                    <!-- TAB 4: HEADER & ISI SPMI -->
                    <div class="vstack gap-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Banner Halaman SPMI (3 Tab)</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Mengenal SPMI</label><input type="text" name="header_spmi_mengenal_badge" class="form-control" value="<?= e($current_values['header_spmi_mengenal_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Header Mengenal SPMI (H1)</label><input type="text" name="header_spmi_mengenal_title" class="form-control fw-bold" value="<?= e($current_values['header_spmi_mengenal_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner Mengenal SPMI</label><textarea name="spmi_banner_subtitle" class="form-control" rows="2"><?= e($current_values['spmi_banner_subtitle']) ?></textarea></div>

                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Siklus PPEPP</label><input type="text" name="header_spmi_ppepp_badge" class="form-control" value="<?= e($current_values['header_spmi_ppepp_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Header Siklus PPEPP (H1)</label><input type="text" name="header_spmi_ppepp_title" class="form-control fw-bold" value="<?= e($current_values['header_spmi_ppepp_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Siklus PPEPP (Opsional)</label><input type="text" name="header_spmi_ppepp_sub" class="form-control" value="<?= e($current_values['header_spmi_ppepp_sub']) ?>"></div>

                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Dokumen SPMI</label><input type="text" name="header_spmi_dokumen_badge" class="form-control" value="<?= e($current_values['header_spmi_dokumen_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Header Dokumen SPMI (H1)</label><input type="text" name="header_spmi_dokumen_title" class="form-control fw-bold" value="<?= e($current_values['header_spmi_dokumen_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Dokumen SPMI (Opsional)</label><input type="text" name="header_spmi_dokumen_sub" class="form-control" value="<?= e($current_values['header_spmi_dokumen_sub']) ?>"></div>
                            </div>
                        </div>

                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Konten Seksi: Mengenal SPMI, Tujuan Pokok &amp; Landasan Regulasi</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Seksi</label><input type="text" name="spmi_intro_badge" class="form-control" value="<?= e($current_values['spmi_intro_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Seksi Mengenal SPMI</label><input type="text" name="spmi_intro_title" class="form-control fw-bold" value="<?= e($current_values['spmi_intro_title']) ?>"></div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Uraian Pengantar SPMI (pisahkan paragraf dengan Enter 2x)</label>
                                    <textarea name="spmi_intro_text" class="form-control" rows="6"><?= e($current_values['spmi_intro_text']) ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Kutipan Highlight Komitmen Mutu</label>
                                    <textarea name="spmi_intro_quote" class="form-control" rows="2"><?= e($current_values['spmi_intro_quote']) ?></textarea>
                                </div>
                                <div class="col-md-5"><label class="form-label small fw-bold">Judul Kotak Tujuan Pokok</label><input type="text" name="spmi_tujuan_title" class="form-control" value="<?= e($current_values['spmi_tujuan_title']) ?>"></div>
                                <div class="col-md-7"><label class="form-label small fw-bold">Kalimat Pembuka Tujuan</label><input type="text" name="spmi_tujuan_intro" class="form-control" value="<?= e($current_values['spmi_tujuan_intro']) ?>"></div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Butir-Butir Tujuan Pokok SPMI (1 baris per poin)</label>
                                    <textarea name="spmi_tujuan_items" class="form-control" rows="6"><?= e($current_values['spmi_tujuan_items']) ?></textarea>
                                </div>
                                <div class="col-12"><label class="form-label small fw-bold">Judul Kotak Landasan Regulasi</label><input type="text" name="spmi_regulasi_title" class="form-control" value="<?= e($current_values['spmi_regulasi_title']) ?>"></div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Butir-Butir Regulasi (1 baris per poin)</label>
                                    <textarea name="spmi_regulasi_items" class="form-control" rows="3"><?= e($current_values['spmi_regulasi_items']) ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Penjelasan Penutup Landasan Regulasi</label>
                                    <textarea name="spmi_regulasi_closing" class="form-control" rows="3"><?= e($current_values['spmi_regulasi_closing']) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($active_tab === 'ami'): ?>
                    <!-- TAB 5: HEADER AMI -->
                    <div class="vstack gap-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Mengenal Audit Mutu Internal (AMI)</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_ami_badge" class="form-control" value="<?= e($current_values['header_ami_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_ami_title" class="form-control fw-bold" value="<?= e($current_values['header_ami_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner</label><textarea name="ami_banner_subtitle" class="form-control" rows="2"><?= e($current_values['ami_banner_subtitle']) ?></textarea></div>
                            </div>
                        </div>
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Siklus Audit Mutu Internal (AMI)</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_siklus_ami_badge" class="form-control" value="<?= e($current_values['header_siklus_ami_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_siklus_ami_title" class="form-control fw-bold" value="<?= e($current_values['header_siklus_ami_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner Siklus AMI</label><textarea name="ami_siklus_banner_desc" class="form-control" rows="2"><?= e($current_values['ami_siklus_banner_desc']) ?></textarea></div>
                            </div>
                        </div>
                        <div class="p-3 rounded-3" style="background:#FEF3C7;border:1px solid #FDE68A;font-size:0.85rem;color:#92400E;">
                            Isi lengkap Prinsip Kerja, Sasaran, dan Definisi AMI dikelola pada menu <a href="ami-pengantar.php" class="fw-bold text-dark text-decoration-underline">Kelola Mengenal AMI &rarr;</a>
                        </div>
                    </div>

                    <?php elseif ($active_tab === 'akreditasi'): ?>
                    <!-- TAB 6: HEADER AKREDITASI -->
                    <div class="vstack gap-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Akreditasi Institusi</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_akred_inst_badge" class="form-control" value="<?= e($current_values['header_akred_inst_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_akred_inst_title" class="form-control fw-bold" value="<?= e($current_values['header_akred_inst_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner</label><textarea name="header_akred_inst_sub" class="form-control" rows="2"><?= e($current_values['header_akred_inst_sub']) ?></textarea></div>
                            </div>
                        </div>
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Lembaga Akreditasi</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_akred_lembaga_badge" class="form-control" value="<?= e($current_values['header_akred_lembaga_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_akred_lembaga_title" class="form-control fw-bold" value="<?= e($current_values['header_akred_lembaga_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner</label><textarea name="header_akred_lembaga_sub" class="form-control" rows="2"><?= e($current_values['header_akred_lembaga_sub']) ?></textarea></div>
                            </div>
                        </div>
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Pemeringkatan</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_pemeringkatan_badge" class="form-control" value="<?= e($current_values['header_pemeringkatan_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_pemeringkatan_title" class="form-control fw-bold" value="<?= e($current_values['header_pemeringkatan_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner</label><textarea name="header_pemeringkatan_sub" class="form-control" rows="2"><?= e($current_values['header_pemeringkatan_sub']) ?></textarea></div>
                            </div>
                        </div>
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Daftar Akreditasi Program Studi</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_akred_prodi_badge" class="form-control" value="<?= e($current_values['header_akred_prodi_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_akred_prodi_title" class="form-control fw-bold" value="<?= e($current_values['header_akred_prodi_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner</label><textarea name="header_akred_prodi_sub" class="form-control" rows="2"><?= e($current_values['header_akred_prodi_sub']) ?></textarea></div>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($active_tab === 'lainnya'): ?>
                    <!-- TAB 7: FAQ, BULETIN, BERITA, LAYANAN, KONTAK -->
                    <div class="vstack gap-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Arsip Buletin JAMUS</h6>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Atas</label><input type="text" name="header_buletin_badge" class="form-control" value="<?= e($current_values['header_buletin_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Besar Header (H1)</label><input type="text" name="header_buletin_title" class="form-control fw-bold" value="<?= e($current_values['header_buletin_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Teks Pengantar (Strip Ungu Atas)</label><textarea name="buletin_intro_text" class="form-control" rows="3"><?= e($current_values['buletin_intro_text']) ?></textarea></div>
                                <div class="col-md-5"><label class="form-label small fw-bold">Judul Seksi Daftar Buletin</label><input type="text" name="buletin_section_title" class="form-control" value="<?= e($current_values['buletin_section_title']) ?>"></div>
                                <div class="col-md-7"><label class="form-label small fw-bold">Deskripsi Bawah Judul Seksi</label><input type="text" name="buletin_section_desc" class="form-control" value="<?= e($current_values['buletin_section_desc']) ?>"></div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <h6 class="fw-bold text-navy mb-2">Header: FAQ</h6>
                                    <div class="mb-2"><label class="form-label small fw-bold">Badge</label><input type="text" name="header_faq_badge" class="form-control form-control-sm" value="<?= e($current_values['header_faq_badge']) ?>"></div>
                                    <div class="mb-2"><label class="form-label small fw-bold">Judul (H1)</label><input type="text" name="header_faq_title" class="form-control form-control-sm" value="<?= e($current_values['header_faq_title']) ?>"></div>
                                    <div><label class="form-label small fw-bold">Subjudul</label><textarea name="header_faq_sub" class="form-control form-control-sm" rows="2"><?= e($current_values['header_faq_sub']) ?></textarea></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <h6 class="fw-bold text-navy mb-2">Header: Glosarium Mutu</h6>
                                    <div class="mb-2"><label class="form-label small fw-bold">Badge</label><input type="text" name="header_glosarium_badge" class="form-control form-control-sm" value="<?= e($current_values['header_glosarium_badge']) ?>"></div>
                                    <div class="mb-2"><label class="form-label small fw-bold">Judul (H1)</label><input type="text" name="header_glosarium_title" class="form-control form-control-sm" value="<?= e($current_values['header_glosarium_title']) ?>"></div>
                                    <div><label class="form-label small fw-bold">Subjudul</label><textarea name="header_glosarium_sub" class="form-control form-control-sm" rows="2"><?= e($current_values['header_glosarium_sub']) ?></textarea></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <h6 class="fw-bold text-navy mb-2">Header: Kalender Mutu</h6>
                                    <div class="mb-2"><label class="form-label small fw-bold">Badge</label><input type="text" name="header_kalender_badge" class="form-control form-control-sm" value="<?= e($current_values['header_kalender_badge']) ?>"></div>
                                    <div class="mb-2"><label class="form-label small fw-bold">Judul (H1)</label><input type="text" name="header_kalender_title" class="form-control form-control-sm" value="<?= e($current_values['header_kalender_title']) ?>"></div>
                                    <div><label class="form-label small fw-bold">Subjudul (Opsional)</label><input type="text" name="header_kalender_sub" class="form-control form-control-sm" value="<?= e($current_values['header_kalender_sub']) ?>"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <h6 class="fw-bold text-navy mb-2">Header: Berita &amp; Kegiatan</h6>
                                    <div class="mb-2"><label class="form-label small fw-bold">Badge</label><input type="text" name="header_berita_badge" class="form-control form-control-sm" value="<?= e($current_values['header_berita_badge']) ?>"></div>
                                    <div class="mb-2"><label class="form-label small fw-bold">Judul (H1)</label><input type="text" name="header_berita_title" class="form-control form-control-sm" value="<?= e($current_values['header_berita_title']) ?>"></div>
                                    <div><label class="form-label small fw-bold">Subjudul (Opsional)</label><input type="text" name="header_berita_sub" class="form-control form-control-sm" value="<?= e($current_values['header_berita_sub']) ?>"></div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-navy mb-3">Header Halaman: Info Pelatihan, Kunjungan, Survei Kepuasan, Evaluasi Kinerja &amp; Kontak</h6>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label small fw-bold">Judul Hero Info Pelatihan (H1)</label><input type="text" name="pelatihan_hero_title" class="form-control form-control-sm" value="<?= e($current_values['pelatihan_hero_title']) ?>"></div>
                                <div class="col-md-6"><label class="form-label small fw-bold">Deskripsi Info Pelatihan</label><input type="text" name="pelatihan_hero_desc" class="form-control form-control-sm" value="<?= e($current_values['pelatihan_hero_desc']) ?>"></div>

                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Kunjungan</label><input type="text" name="header_kunjungan_badge" class="form-control form-control-sm" value="<?= e($current_values['header_kunjungan_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Header Kunjungan (H1)</label><input type="text" name="header_kunjungan_title" class="form-control form-control-sm" value="<?= e($current_values['header_kunjungan_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Kunjungan</label><textarea name="header_kunjungan_sub" class="form-control form-control-sm" rows="2"><?= e($current_values['header_kunjungan_sub']) ?></textarea></div>

                                <div class="col-md-6"><label class="form-label small fw-bold">Judul Layanan (Kritik &amp; Saran H1)</label><input type="text" name="header_layanan_title" class="form-control form-control-sm" value="<?= e($current_values['header_layanan_title']) ?>"></div>
                                <div class="col-md-6"><label class="form-label small fw-bold">Subjudul Banner Layanan</label><input type="text" name="layanan_banner_sub" class="form-control form-control-sm" value="<?= e($current_values['layanan_banner_sub']) ?>"></div>

                                <div class="col-md-6"><label class="form-label small fw-bold">Judul Survei Kepuasan</label><input type="text" name="survei_header_title" class="form-control form-control-sm" value="<?= e($current_values['survei_header_title']) ?>"></div>
                                <div class="col-md-6"><label class="form-label small fw-bold">Subjudul 1 Survei</label><input type="text" name="survei_header_sub1" class="form-control form-control-sm" value="<?= e($current_values['survei_header_sub1']) ?>"></div>
                                <div class="col-md-6"><label class="form-label small fw-bold">Subjudul 2 Survei</label><input type="text" name="survei_header_sub2" class="form-control form-control-sm" value="<?= e($current_values['survei_header_sub2']) ?>"></div>
                                <div class="col-md-6"><label class="form-label small fw-bold">Judul Header Evaluasi Kinerja (H1)</label><input type="text" name="header_evaluasi_title" class="form-control form-control-sm" value="<?= e($current_values['header_evaluasi_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Pengantar Survei Kepuasan</label><textarea name="survei_header_intro" class="form-control form-control-sm" rows="2"><?= e($current_values['survei_header_intro']) ?></textarea></div>

                                <div class="col-md-4"><label class="form-label small fw-bold">Badge Kontak</label><input type="text" name="header_kontak_badge" class="form-control form-control-sm" value="<?= e($current_values['header_kontak_badge']) ?>"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold">Judul Header Kontak (H1)</label><input type="text" name="header_kontak_title" class="form-control form-control-sm" value="<?= e($current_values['header_kontak_title']) ?>"></div>
                                <div class="col-12"><label class="form-label small fw-bold">Subjudul Banner Kontak</label><textarea name="kontak_banner_sub" class="form-control form-control-sm" rows="2"><?= e($current_values['kontak_banner_sub']) ?></textarea></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="col-12 mt-4" style="padding-top:1.25rem;border-top:1px solid var(--border);">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="text-muted" style="font-size:0.82rem;">
                                Perubahan yang disimpan pada tab ini langsung tampil di halaman publik.
                            </span>
                            <button type="submit" class="btn-submit px-4" style="font-size:0.95rem;">
                                <i class="bi bi-save2 me-1"></i> Simpan Perubahan Tab Ini
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
