<?php
require_once __DIR__ . '/includes/auth.php';
$admin_page_title = 'Identitas & Kontak Website';
$db = getDB();

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'site_title',
        'site_subtitle',
        'navbar_brand_title',
        'navbar_brand_subtitle',
        'footer_brand_title',
        'footer_brand_subtitle',
        'footer_copyright',
        'alamat',
        'telepon',
        'email',
        'jam_kerja',
        'website_url',
        'maps_embed_url',
        'footer_desc'
    ];

    foreach ($fields as $f) {
        $val = trim($_POST[$f] ?? '');
        setPengaturan($f, $val);
    }

    $_SESSION['flash'] = 'Pengaturan identitas dan kontak website berhasil disimpan.';
    redirect(SITE_URL . '/admin/pengaturan.php');
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$site_title            = getPengaturan('site_title', 'Lembaga Penjaminan Mutu');
$site_subtitle         = getPengaturan('site_subtitle', 'Universitas Katolik Soegijapranata');
$navbar_brand_title    = getPengaturan('navbar_brand_title', 'Lembaga Penjaminan Mutu');
$navbar_brand_subtitle = getPengaturan('navbar_brand_subtitle', 'Universitas Katolik Soegijapranata');
$footer_brand_title    = getPengaturan('footer_brand_title', 'Lembaga Penjaminan Mutu');
$footer_brand_subtitle = getPengaturan('footer_brand_subtitle', 'Universitas Katolik Soegijapranata');
$footer_copyright      = getPengaturan('footer_copyright', 'Lembaga Penjaminan Mutu Universitas Katolik Soegijapranata. All rights reserved.');
$alamat         = getPengaturan('alamat', "Ruang Lembaga Penjaminan Mutu\nGedung Thomas Aquinas Lantai 5\nKampus Universitas Katolik Soegijapranata\nJalan Pawiyatan Luhur IV/1 Bendan Duwur Semarang 50234");
$telepon        = getPengaturan('telepon', '024-8441555 Ext 1473');
$email          = getPengaturan('email', 'lpm@unika.ac.id');
$jam_kerja      = getPengaturan('jam_kerja', 'Senin – Jumat: 08.00 – 16.00 WIB');
$website_url    = getPengaturan('website_url', 'https://www.unika.ac.id');
$maps_embed_url = getPengaturan('maps_embed_url', '');
$footer_desc    = getPengaturan('footer_desc', 'Lembaga Penjaminan Mutu Universitas Katolik Soegijapranata berkomitmen untuk mewujudkan mutu pendidikan tinggi yang unggul, berkelanjutan, dan berdaya saing global.');

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="row justify-content-center">
    <div class="col-xl-9">
        <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:1.5rem;font-size:0.85rem;color:var(--text-muted);">
            <a href="dashboard.php" style="color:var(--text-muted);">Dashboard</a>
            <span>/</span>
            <span style="color:var(--navy);">Pengaturan Identitas &amp; Kontak</span>
        </div>

        <?php if ($flash): ?>
        <div class="alert-lpm alert-success mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <?= e($flash) ?>
        </div>
        <?php endif; ?>

        <!-- Navigation Sub-tabs for Settings -->
        <ul class="nav nav-pills mb-4 gap-2 p-2 rounded-3 bg-white border">
            <li class="nav-item">
                <a class="nav-link active" href="pengaturan.php" style="font-weight:600;font-size:0.85rem;border-radius:8px;">
                    <i class="bi bi-building me-1"></i> Identitas &amp; Kontak
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="pengaturan-halaman.php?tab=navbar" style="font-weight:600;font-size:0.85rem;border-radius:8px;color:#0284C7;">
                    <i class="bi bi-menu-button-wide me-1"></i> Header &amp; Bar Navigasi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="advance-setting.php" style="font-weight:600;font-size:0.85rem;border-radius:8px;color:#7C3AED;">
                    <i class="bi bi-layout-text-window-reverse me-1"></i> Visual Page Builder
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="page-list.php" style="font-weight:600;font-size:0.85rem;border-radius:8px;color:var(--navy);">
                    <i class="bi bi-file-earmark-text me-1"></i> Daftar Halaman
                </a>
            </li>
        </ul>

        <div class="admin-table-wrap">
            <div class="admin-table-topbar">
                <div class="admin-table-title">Pengaturan Identitas Kampus, Alamat &amp; Kontak Resmi</div>
            </div>
            <div style="padding:1.75rem;">
                <form method="POST">
                    <!-- Brand & Nama -->
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom flex-wrap gap-2">
                        <h5 style="font-family:var(--font-heading);font-weight:700;color:var(--navy);margin:0;">
                            1. Identitas Website, Bar Atas &amp; Footer Lembaga
                        </h5>
                        <a href="pengaturan-halaman.php?tab=navbar" class="btn btn-sm btn-outline-primary fw-semibold" style="border-radius:8px;">
                            Kelola Menu Bar Atas &amp; Header Semua Halaman &rarr;
                        </a>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Judul Utama Bar Navigasi Atas (Navbar Brand)
                            </label>
                            <input type="text" name="navbar_brand_title" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($navbar_brand_title) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Subjudul Bar Navigasi Atas
                            </label>
                            <input type="text" name="navbar_brand_subtitle" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($navbar_brand_subtitle) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Judul Brand Bagian Bawah (Footer Title)
                            </label>
                            <input type="text" name="footer_brand_title" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($footer_brand_title) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Subjudul Brand Footer
                            </label>
                            <input type="text" name="footer_brand_subtitle" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($footer_brand_subtitle) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Nama Singkat Sistem (`site_title`)
                            </label>
                            <input type="text" name="site_title" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($site_title) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Nama Universitas (`site_subtitle`)
                            </label>
                            <input type="text" name="site_subtitle" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($site_subtitle) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Teks Copyright Footer Bawah
                            </label>
                            <input type="text" name="footer_copyright" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($footer_copyright) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Deskripsi Footer Singkat
                            </label>
                            <textarea name="footer_desc" class="form-control" rows="2" style="border:1.5px solid var(--border);padding:0.75rem 1rem;"><?= e($footer_desc) ?></textarea>
                        </div>
                    </div>

                    <!-- Kontak & Lokasi -->
                    <h5 style="font-family:var(--font-heading);font-weight:700;color:var(--navy);margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:2px solid var(--border);">
                        2. Kontak &amp; Jam Pelayanan
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Alamat Lengkap Kantor
                            </label>
                            <textarea name="alamat" class="form-control" rows="4" style="border:1.5px solid var(--border);padding:0.7rem 1rem;line-height:1.6;" required><?= e($alamat) ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Nomor Telepon Kantor
                            </label>
                            <input type="text" name="telepon" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($telepon) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Email Resmi
                            </label>
                            <input type="email" name="email" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($email) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Jam Operasional / Kerja
                            </label>
                            <input type="text" name="jam_kerja" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($jam_kerja) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                Website Resmi Universitas
                            </label>
                            <input type="url" name="website_url" class="form-control" style="border:1.5px solid var(--border);padding:0.7rem 1rem;" value="<?= e($website_url) ?>">
                        </div>
                    </div>

                    <!-- Peta -->
                    <h5 style="font-family:var(--font-heading);font-weight:700;color:var(--navy);margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:2px solid var(--border);">
                        3. Google Maps Embed
                    </h5>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" style="font-family:var(--font-heading);font-weight:600;color:var(--navy);">
                                URL Embed Google Maps (src di dalam iframe Google Maps)
                            </label>
                            <textarea name="maps_embed_url" class="form-control" rows="3" style="border:1.5px solid var(--border);padding:0.75rem 1rem;" placeholder="https://www.google.com/maps/embed?..."><?= e($maps_embed_url) ?></textarea>
                            <small class="text-muted">Masukkan link URL embed Google Maps untuk ditampilkan di halaman kontak.</small>
                        </div>

                        <div class="col-12" style="padding-top:1rem;border-top:1px solid var(--border);margin-top:1rem;">
                            <div style="display:flex;justify-content:flex-end;">
                                <button type="submit" class="btn-submit">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    Simpan Pengaturan
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Utilitas Pemeliharaan Website -->
        <div class="card-lpm mb-4 mt-4" style="background:#ffffff;border:1px solid var(--border);border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.04);">
            <div style="padding:1.5rem 1.75rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
                <div>
                    <h5 style="margin:0;font-weight:700;color:var(--navy);">Utilitas Optimasi Media &amp; Gambar</h5>
                    <p style="margin:0.25rem 0 0;font-size:0.85rem;color:var(--text-muted);">Konversi gambar lama di server hosting ke WebP Full HD agar website lebih cepat.</p>
                </div>
                <a href="convert-images.php" class="btn btn-outline-primary btn-sm px-3" style="font-weight:600;">
                    Buka Konverter WebP &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
