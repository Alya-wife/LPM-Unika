<?php
require_once __DIR__ . '/includes/auth.php';
$admin_page_title = 'Akreditasi Institusi';
$db = getDB();

// Pastikan tabel akreditasi_institusi_periode tersedia
$inst_periodes = [];
try {
    $inst_periodes = $db->query("SELECT * FROM akreditasi_institusi_periode ORDER BY periode DESC, urutan ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $inst_periodes = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peringkat    = trim($_POST['peringkat'] ?? '');
    $sk           = trim($_POST['sk'] ?? '');
    $teks         = trim($_POST['teks'] ?? '');
    $masa_berlaku = trim($_POST['masa_berlaku'] ?? '');
    $card_badge   = trim($_POST['card_badge'] ?? 'STATUS RESMI');
    $card_title   = trim($_POST['card_title'] ?? 'TERAKREDITASI');
    $card_desc    = trim($_POST['card_desc'] ?? '');

    $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_peringkat', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$peringkat, $peringkat]);
    $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_sk', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$sk, $sk]);
    $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_teks', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$teks, $teks]);
    $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_masa_berlaku', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$masa_berlaku, $masa_berlaku]);
    $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_card_badge', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$card_badge, $card_badge]);
    $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_card_title', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$card_title, $card_title]);
    $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_card_desc', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$card_desc, $card_desc]);

    $upload_dir = __DIR__ . '/../uploads/akreditasi/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $uploaded_cert_top = '';
    $uploaded_sk_top   = '';

    // Handle File Upload for Sertifikat (Top Card)
    if (isset($_FILES['file_sertifikat']) && $_FILES['file_sertifikat']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['file_sertifikat']['tmp_name'];
        $name = $_FILES['file_sertifikat']['name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
            $new_name = saveOrConvertToPdf($tmp, $upload_dir, 'akred_institusi_cert_', $name);
            if ($new_name) {
                $uploaded_cert_top = $new_name;
                $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_file', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$new_name, $new_name]);
                getOrGeneratePdfPreview($new_name, 'akreditasi');
            }
        }
    }

    // Handle File Upload for SK (Top Card)
    if (isset($_FILES['file_sk']) && $_FILES['file_sk']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['file_sk']['tmp_name'];
        $name = $_FILES['file_sk']['name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
            $new_sk_name = saveOrConvertToPdf($tmp, $upload_dir, 'akred_institusi_sk_', $name);
            if ($new_sk_name) {
                $uploaded_sk_top = $new_sk_name;
                $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_sk_file', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$new_sk_name, $new_sk_name]);
                getOrGeneratePdfPreview($new_sk_name, 'akreditasi');
            }
        }
    }

    // Simpan Daftar Multi-Periode SK & Sertifikat Institusi
    $p_names   = $_POST['inst_periode_nama'] ?? [];
    $p_pering  = $_POST['inst_periode_peringkat'] ?? [];
    $p_nosk    = $_POST['inst_periode_no_sk'] ?? [];
    $p_mb      = $_POST['inst_periode_masa_berlaku'] ?? [];
    $p_ex_sk   = $_POST['inst_existing_file_sk'] ?? [];
    $p_ex_cert = $_POST['inst_existing_file_cert'] ?? [];
    $p_del_sk  = $_POST['inst_hapus_sk_flag'] ?? [];
    $p_del_c   = $_POST['inst_hapus_cert_flag'] ?? [];

    $old_files_before = [];
    foreach ($inst_periodes as $of) {
        if (!empty($of['file_sk'])) $old_files_before[] = $of['file_sk'];
        if (!empty($of['file_sertifikat'])) $old_files_before[] = $of['file_sertifikat'];
    }
    $old_files_before = array_unique($old_files_before);

    $processed = [];
    foreach ($p_names as $idx => $raw_pname) {
        $per_label = trim($raw_pname);
        if ($per_label === '') continue;

        $per_peringkat = trim($p_pering[$idx] ?? '') ?: $peringkat;
        $per_nosk      = trim($p_nosk[$idx] ?? '');
        $per_mb        = trim($p_mb[$idx] ?? '');
        $cur_sk        = trim($p_ex_sk[$idx] ?? '');
        $cur_cert      = trim($p_ex_cert[$idx] ?? '');

        if (($p_del_sk[$idx] ?? '0') === '1') $cur_sk = '';
        if (($p_del_c[$idx] ?? '0') === '1') $cur_cert = '';

        // Jika baris pertama & admin mengunggah di kotak atas tanpa menyentuh baris repeater, pakai file baru tersebut
        if ($idx === 0) {
            if ($uploaded_cert_top !== '') $cur_cert = $uploaded_cert_top;
            if ($uploaded_sk_top !== '')   $cur_sk   = $uploaded_sk_top;
        }

        if (isset($_FILES['inst_periode_file_sk']['error'][$idx]) && $_FILES['inst_periode_file_sk']['error'][$idx] === UPLOAD_ERR_OK) {
            $tmp  = $_FILES['inst_periode_file_sk']['tmp_name'][$idx];
            $name = $_FILES['inst_periode_file_sk']['name'][$idx];
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $new_sk = saveOrConvertToPdf($tmp, $upload_dir, 'akred_institusi_sk_', $name);
                if ($new_sk) {
                    $cur_sk = $new_sk;
                    getOrGeneratePdfPreview($new_sk, 'akreditasi');
                }
            }
        }

        if (isset($_FILES['inst_periode_file_cert']['error'][$idx]) && $_FILES['inst_periode_file_cert']['error'][$idx] === UPLOAD_ERR_OK) {
            $tmp  = $_FILES['inst_periode_file_cert']['tmp_name'][$idx];
            $name = $_FILES['inst_periode_file_cert']['name'][$idx];
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $new_cert = saveOrConvertToPdf($tmp, $upload_dir, 'akred_institusi_cert_', $name);
                if ($new_cert) {
                    $cur_cert = $new_cert;
                    getOrGeneratePdfPreview($new_cert, 'akreditasi');
                }
            }
        }

        $processed[] = [
            'periode'         => $per_label,
            'peringkat'       => $per_peringkat,
            'no_sk'           => $per_nosk,
            'masa_berlaku'    => ($per_mb !== '' ? $per_mb : null),
            'file_sk'         => $cur_sk,
            'file_sertifikat' => $cur_cert,
        ];
    }

    if (!empty($processed)) {
        usort($processed, function($a, $b) {
            return strnatcasecmp($b['periode'], $a['periode']);
        });

        $db->exec("DELETE FROM akreditasi_institusi_periode");
        $insP = $db->prepare("
            INSERT INTO akreditasi_institusi_periode
            (periode, peringkat, no_sk, masa_berlaku, file_sk, file_sertifikat, urutan)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $kept_files = [];
        foreach ($processed as $i_seq => $row_p) {
            $insP->execute([
                $row_p['periode'],
                $row_p['peringkat'],
                $row_p['no_sk'],
                $row_p['masa_berlaku'],
                $row_p['file_sk'],
                $row_p['file_sertifikat'],
                $i_seq + 1
            ]);
            if ($row_p['file_sk']) $kept_files[] = $row_p['file_sk'];
            if ($row_p['file_sertifikat']) $kept_files[] = $row_p['file_sertifikat'];
        }

        // Sinkronkan periode terbaru ke legacy pengaturan agar tampilan utama tetap konsisten
        $newest = $processed[0];
        if (!empty($newest['file_sertifikat']) && $uploaded_cert_top === '') {
            $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_file', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$newest['file_sertifikat'], $newest['file_sertifikat']]);
        }
        if (!empty($newest['file_sk']) && $uploaded_sk_top === '') {
            $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES ('akred_institusi_sk_file', ?) ON DUPLICATE KEY UPDATE nilai = ?")->execute([$newest['file_sk'], $newest['file_sk']]);
        }

        foreach ($old_files_before as $ofn) {
            if ($ofn && !in_array($ofn, $kept_files, true) && strpos($ofn, 'akred_institusi_') === 0 && file_exists($upload_dir . $ofn)) {
                @unlink($upload_dir . $ofn);
            }
        }
    }

    $_SESSION['flash'] = 'Data Akreditasi Institusi beserta daftar periode SK & Sertifikat berhasil diperbarui.';
    redirect(SITE_URL . '/admin/akreditasi-institusi.php');
}

$peringkat    = getPengaturan('akred_institusi_peringkat', 'UNGGUL');
$sk           = getPengaturan('akred_institusi_sk', 'Nomor SK: -');
$teks         = getPengaturan('akred_institusi_teks', 'Universitas kami terus berkomitmen untuk memberikan standar pendidikan terbaik sesuai dengan pedoman Badan Akreditasi Nasional Perguruan Tinggi (BAN-PT).');
$file         = getPengaturan('akred_institusi_file', '2023_Sertifikat_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf');
$file_sk_inst = getPengaturan('akred_institusi_sk_file', '2023_SK_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf');
$masa_berlaku = getPengaturan('akred_institusi_masa_berlaku', '2028-12-31');
$card_badge   = getPengaturan('akred_card_badge', 'STATUS RESMI');
$card_title   = getPengaturan('akred_card_title', 'TERAKREDITASI');
$card_desc    = getPengaturan('akred_card_desc', 'Berdasarkan Keputusan Badan Akreditasi Nasional Perguruan Tinggi (BAN-PT) untuk Institusi Universitas Katolik Soegijapranata.');

if (empty($inst_periodes)) {
    $inst_periodes[] = [
        'id'              => 0,
        'periode'         => deriveAkreditasiPeriodeFromData($sk, $file_sk_inst, $file, $masa_berlaku),
        'peringkat'       => $peringkat,
        'no_sk'           => $sk,
        'masa_berlaku'    => $masa_berlaku,
        'file_sk'         => $file_sk_inst,
        'file_sertifikat' => $file,
    ];
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-table-wrap">
    <div class="admin-table-topbar">
        <div class="admin-table-title">Pengaturan Akreditasi Institusi</div>
    </div>

    <?php if ($flash): ?>
    <div class="alert-lpm alert-success m-3">
        <?= e($flash) ?>
    </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="lpm-form" style="padding:1.5rem;">
        
        <div class="row mb-4">
            <div class="col-md-6">
                <label class="form-label fw-bold">Peringkat Akreditasi Institusi</label>
                <input type="text" name="peringkat" class="form-control" value="<?= e($peringkat) ?>" placeholder="Contoh: UNGGUL">
                <div class="form-text">Nilai peringkat akreditasi utama (misal: UNGGUL).</div>
            </div>
            <div class="col-md-6 mt-3 mt-md-0">
                <label class="form-label fw-bold">Badge Card Status</label>
                <input type="text" name="card_badge" class="form-control" value="<?= e($card_badge) ?>" placeholder="Contoh: STATUS RESMI">
                <div class="form-text">Label pada badge atas kartu status akreditasi.</div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <label class="form-label fw-bold">Judul Card Status Akreditasi</label>
                <input type="text" name="card_title" class="form-control" value="<?= e($card_title) ?>" placeholder="Contoh: TERAKREDITASI">
                <div class="form-text">Judul utama pada kartu status akreditasi.</div>
            </div>
            <div class="col-md-6 mt-3 mt-md-0">
                <label class="form-label fw-bold">Nomor SK &amp; Lembaga Terbaru</label>
                <input type="text" name="sk" class="form-control" value="<?= e($sk) ?>" placeholder="Contoh: Nomor SK: 123/BAN-PT/Akred/PT/2023">
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-bold">Keterangan / Deskripsi Card Status</label>
            <textarea name="card_desc" class="form-control" rows="2" placeholder="Teks keterangan pada kartu status akreditasi"><?= e($card_desc) ?></textarea>
        </div>

        <div class="mb-4">
            <label class="form-label fw-bold">Masa Berlaku Akreditasi Institusi</label>
            <input type="date" name="masa_berlaku" class="form-control" value="<?= e($masa_berlaku) ?>">
            <div class="form-text">Peringatan otomatis persiapan re-akreditasi akan aktif 2 tahun (730 hari) sebelum tanggal ini.</div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-bold">Deskripsi Pendek Halaman/Beranda</label>
            <textarea name="teks" class="form-control" rows="3"><?= e($teks) ?></textarea>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <label class="form-label fw-bold">File Sertifikat Terbaru <span class="badge bg-light text-primary border ms-1" style="font-size:0.75rem;">Otomatis PDF</span></label>
                <input type="file" name="file_sertifikat" id="file_sertifikat_input" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                <div class="mt-1">
                    <span class="badge bg-light text-dark border me-1"><i class="bi bi-hdd-fill text-warning me-1"></i>Batas Ukuran: Maksimal 20 MB</span>
                    <small class="text-muted">PDF atau Gambar (JPG, PNG, WebP). Gambar otomatis diubah ke PDF.</small>
                </div>
                
                <div id="preview_sertifikat_box" class="mt-2 p-2 bg-light rounded d-none" style="border: 2px dashed var(--purple);">
                    <small class="fw-bold text-navy d-block mb-1">Pratinjau Berkas Baru:</small>
                    <div id="preview_sertifikat_content"></div>
                </div>

                <?php if ($file): ?>
                <?php $cert_preview = getOrGeneratePdfPreview($file, 'akreditasi'); ?>
                <div class="mt-3 p-3 bg-light rounded d-flex align-items-center gap-3 border">
                    <?php if ($cert_preview): ?>
                        <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= e($file) ?>" target="_blank">
                            <img src="<?= SITE_URL ?>/uploads/akreditasi/<?= e($cert_preview) ?>" alt="Sertifikat" class="img-thumbnail" style="max-height:120px;max-width:180px;object-fit:contain;">
                        </a>
                    <?php endif; ?>
                    <div>
                        <div class="fw-bold text-navy small mb-1">Sertifikat Tersimpan:</div>
                        <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= e($file) ?>" target="_blank" class="fw-bold text-success small d-block mb-1">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka File PDF (<?= e($file) ?>)
                        </a>
                        <small class="text-muted">Pratinjau foto sertifikat otomatis aktif di beranda.</small>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-6 mt-3 mt-md-0">
                <label class="form-label fw-bold">File Surat Keputusan (SK) Terbaru <span class="badge bg-light text-primary border ms-1" style="font-size:0.75rem;">Otomatis PDF</span></label>
                <input type="file" name="file_sk" id="file_sk_input" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                <div class="mt-1">
                    <span class="badge bg-light text-dark border me-1"><i class="bi bi-hdd-fill text-warning me-1"></i>Batas Ukuran: Maksimal 20 MB</span>
                    <small class="text-muted">PDF atau Gambar (JPG, PNG, WebP). Gambar otomatis diubah ke PDF.</small>
                </div>
                
                <div id="preview_sk_box" class="mt-2 p-2 bg-light rounded d-none" style="border: 2px dashed var(--purple);">
                    <small class="fw-bold text-navy d-block mb-1">Pratinjau Berkas Baru:</small>
                    <div id="preview_sk_content"></div>
                </div>

                <?php if ($file_sk_inst): ?>
                <?php $sk_preview = getOrGeneratePdfPreview($file_sk_inst, 'akreditasi'); ?>
                <div class="mt-3 p-3 bg-light rounded d-flex align-items-center gap-3 border">
                    <?php if ($sk_preview): ?>
                        <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= e($file_sk_inst) ?>" target="_blank">
                            <img src="<?= SITE_URL ?>/uploads/akreditasi/<?= e($sk_preview) ?>" alt="SK" class="img-thumbnail" style="max-height:120px;max-width:180px;object-fit:contain;">
                        </a>
                    <?php endif; ?>
                    <div>
                        <div class="fw-bold text-navy small mb-1">SK Tersimpan:</div>
                        <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= e($file_sk_inst) ?>" target="_blank" class="fw-bold text-primary small d-block mb-1">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka File (<?= e($file_sk_inst) ?>)
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Multi-Periode SK & Sertifikat Akreditasi Institusi (Untuk Arsip Alumni & Periode Aktif) -->
        <div class="p-3 p-md-4 rounded-4 mb-4" style="background:#F8FAFC;border:1.5px solid #CBD5E1;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                <div>
                    <h5 class="fw-bold mb-1" style="color:var(--navy);font-size:1.05rem;">
                        <i class="bi bi-layers-fill text-primary me-1"></i> Daftar SK &amp; Sertifikat Akreditasi Institusi per Periode / Tahun
                    </h5>
                    <small class="text-muted">Unggah seluruh riwayat SK &amp; Sertifikat universitas per periode (untuk kebutuhan alumni CPNS / keperluan lainnya). Dropdown periode otomatis muncul di halaman Akreditasi Institusi sesuai berkas yang tersedia.</small>
                </div>
                <button type="button" class="btn btn-sm btn-primary fw-bold px-3 py-2" id="btnAddPeriodeInst" style="border-radius:8px;">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Periode / Tahun
                </button>
            </div>

            <div id="instPeriodeContainer" class="vstack gap-3">
                <?php foreach ($inst_periodes as $idx => $ip): ?>
                <div class="card border shadow-sm rounded-3 inst-periode-card">
                    <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-navy">
                            <i class="bi bi-calendar-range text-primary me-1"></i> Periode #<?= $idx + 1 ?> <?= $idx === 0 ? '<span class="badge bg-success-subtle text-success border border-success ms-1">Terbaru / Utama</span>' : '<span class="badge bg-light text-muted border ms-1">Arsip / Riwayat</span>' ?>
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="removeInstPeriodeCard(this)" style="font-size:0.75rem;">
                            <i class="bi bi-trash me-1"></i> Hapus Periode
                        </button>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Periode / Tahun <span class="text-danger">*</span></label>
                                <input type="text" name="inst_periode_nama[]" class="form-control" value="<?= e($ip['periode'] ?? '') ?>" required placeholder="Contoh: 2023/2024">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Peringkat</label>
                                <input type="text" name="inst_periode_peringkat[]" class="form-control" value="<?= e($ip['peringkat'] ?? $peringkat) ?>" placeholder="UNGGUL / A">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Berlaku Sampai</label>
                                <input type="date" name="inst_periode_masa_berlaku[]" class="form-control" value="<?= e(($ip['masa_berlaku'] ?? '') ?: $masa_berlaku) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Nomor SK</label>
                                <input type="text" name="inst_periode_no_sk[]" class="form-control" value="<?= e($ip['no_sk'] ?? '') ?>" placeholder="Nomor SK BAN-PT">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">File Sertifikat Periode Ini <span class="badge bg-light text-primary border ms-1">Otomatis PDF</span></label>
                                <input type="file" name="inst_periode_file_cert[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                <input type="hidden" name="inst_existing_file_cert[]" value="<?= e($ip['file_sertifikat'] ?? '') ?>">
                                <input type="hidden" name="inst_hapus_cert_flag[]" class="inst-hapus-cert-flag" value="0">
                                <?php if (!empty($ip['file_sertifikat'])): ?>
                                <div class="mt-2 p-2 bg-light rounded border d-flex align-items-center justify-content-between gap-2 small">
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= e($ip['file_sertifikat']) ?>" target="_blank" class="fw-bold text-success text-truncate">
                                        <i class="bi bi-award me-1"></i><?= e($ip['file_sertifikat']) ?>
                                    </a>
                                    <label class="form-check-label text-danger text-nowrap m-0" style="cursor:pointer;">
                                        <input type="checkbox" class="form-check-input me-1" onchange="this.closest('.col-md-6').querySelector('.inst-hapus-cert-flag').value = this.checked ? '1' : '0';">
                                        Hapus
                                    </label>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">File SK Periode Ini <span class="badge bg-light text-primary border ms-1">Otomatis PDF</span></label>
                                <input type="file" name="inst_periode_file_sk[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                <input type="hidden" name="inst_existing_file_sk[]" value="<?= e($ip['file_sk'] ?? '') ?>">
                                <input type="hidden" name="inst_hapus_sk_flag[]" class="inst-hapus-sk-flag" value="0">
                                <?php if (!empty($ip['file_sk'])): ?>
                                <div class="mt-2 p-2 bg-light rounded border d-flex align-items-center justify-content-between gap-2 small">
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= e($ip['file_sk']) ?>" target="_blank" class="fw-bold text-primary text-truncate">
                                        <i class="bi bi-file-earmark-pdf me-1"></i><?= e($ip['file_sk']) ?>
                                    </a>
                                    <label class="form-check-label text-danger text-nowrap m-0" style="cursor:pointer;">
                                        <input type="checkbox" class="form-check-input me-1" onchange="this.closest('.col-md-6').querySelector('.inst-hapus-sk-flag').value = this.checked ? '1' : '0';">
                                        Hapus
                                    </label>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="border-top pt-4">
            <button type="submit" class="btn-save px-4 py-2">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<!-- PDF.js library for instant client-side rendering of PDF pages -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
if (typeof pdfjsLib !== 'undefined') {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
}

function attachPdfLivePreview(inputId, boxId, contentId) {
    var input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('change', function() {
        var file = this.files[0];
        if (!file) return;
        var box = document.getElementById(boxId);
        var content = document.getElementById(contentId);
        content.innerHTML = '';
        box.classList.remove('d-none');
        
        if (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')) {
            content.innerHTML = '<div class="text-muted small py-2"><div class="spinner-border spinner-border-sm text-purple me-1"></div> Merender pratinjau halaman PDF...</div>';
            var fileReader = new FileReader();
            fileReader.onload = function() {
                var typedarray = new Uint8Array(this.result);
                pdfjsLib.getDocument(typedarray).promise.then(function(pdf) {
                    pdf.getPage(1).then(function(page) {
                        var viewport = page.getViewport({scale: 1.0});
                        var canvas = document.createElement('canvas');
                        canvas.className = 'img-thumbnail shadow-sm';
                        canvas.style.maxHeight = '140px';
                        canvas.style.maxWidth = '200px';
                        canvas.style.objectFit = 'contain';
                        var context = canvas.getContext('2d');
                        canvas.height = viewport.height;
                        canvas.width = viewport.width;
                        page.render({canvasContext: context, viewport: viewport}).promise.then(function() {
                            content.innerHTML = '';
                            var wrap = document.createElement('div');
                            wrap.className = 'd-flex align-items-center gap-2';
                            wrap.appendChild(canvas);
                            var info = document.createElement('div');
                            info.innerHTML = '<span class="badge bg-danger mb-1"><i class="bi bi-file-earmark-pdf"></i> PDF Siap</span><div class="small text-muted fw-bold">' + file.name + '</div>';
                            wrap.appendChild(info);
                            content.appendChild(wrap);
                        });
                    });
                }).catch(function(err) {
                    content.innerHTML = '<span class="text-danger small">Gagal merender preview: ' + err.message + '</span>';
                });
            };
            fileReader.readAsArrayBuffer(file);
        } else if (file.type.startsWith('image/')) {
            var reader = new FileReader();
            reader.onload = function(evt) {
                content.innerHTML = '<div class="d-flex align-items-center gap-2"><img src="' + evt.target.result + '" class="img-thumbnail" style="max-height:140px;max-width:200px;"><div class="small text-muted"><span class="badge bg-success mb-1">Gambar</span><div>' + file.name + '</div></div></div>';
            };
            reader.readAsDataURL(file);
        }
    });
}

attachPdfLivePreview('file_sertifikat_input', 'preview_sertifikat_box', 'preview_sertifikat_content');
attachPdfLivePreview('file_sk_input', 'preview_sk_box', 'preview_sk_content');

document.getElementById('btnAddPeriodeInst')?.addEventListener('click', function() {
    var container = document.getElementById('instPeriodeContainer');
    var count = container.querySelectorAll('.inst-periode-card').length + 1;
    var html = `
    <div class="card border shadow-sm rounded-3 inst-periode-card">
        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold small text-navy">
                <i class="bi bi-calendar-range text-primary me-1"></i> Periode #${count} <span class="badge bg-light text-muted border ms-1">Baru</span>
            </span>
            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="removeInstPeriodeCard(this)" style="font-size:0.75rem;">
                <i class="bi bi-trash me-1"></i> Hapus Periode
            </button>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Periode / Tahun <span class="text-danger">*</span></label>
                    <input type="text" name="inst_periode_nama[]" class="form-control" required placeholder="Contoh: 2018/2019">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Peringkat</label>
                    <input type="text" name="inst_periode_peringkat[]" class="form-control" placeholder="UNGGUL / A">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Berlaku Sampai</label>
                    <input type="date" name="inst_periode_masa_berlaku[]" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Nomor SK</label>
                    <input type="text" name="inst_periode_no_sk[]" class="form-control" placeholder="Nomor SK BAN-PT">
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold small">File Sertifikat Periode Ini</label>
                    <input type="file" name="inst_periode_file_cert[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    <input type="hidden" name="inst_existing_file_cert[]" value="">
                    <input type="hidden" name="inst_hapus_cert_flag[]" class="inst-hapus-cert-flag" value="0">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold small">File SK Periode Ini</label>
                    <input type="file" name="inst_periode_file_sk[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    <input type="hidden" name="inst_existing_file_sk[]" value="">
                    <input type="hidden" name="inst_hapus_sk_flag[]" class="inst-hapus-sk-flag" value="0">
                </div>
            </div>
        </div>
    </div>`;
    container.insertAdjacentHTML('beforeend', html);
});

function removeInstPeriodeCard(btn) {
    var cards = document.querySelectorAll('#instPeriodeContainer .inst-periode-card');
    if (cards.length <= 1) {
        alert('Minimal harus terdapat 1 entri periode untuk Akreditasi Institusi.');
        return;
    }
    if (confirm('Hapus entri periode dokumen institusi ini?')) {
        btn.closest('.inst-periode-card').remove();
    }
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
