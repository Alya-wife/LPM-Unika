<?php
require_once __DIR__ . '/includes/auth.php';
$admin_page_title = 'Form Akreditasi Prodi';
$db = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$p = [
    'fakultas' => '', 'program_studi' => '', 'strata' => 'S1',
    'peringkat' => '', 'lembaga' => '', 'no_sk' => '',
    'file_sk' => '', 'masa_berlaku' => date('Y-m-d'), 'file_sertifikat' => ''
];

$periodes = [];
if ($id > 0) {
    $stmt = $db->prepare("SELECT * FROM akreditasi_prodi WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $p = $row;
        $stmtP = $db->prepare("SELECT * FROM akreditasi_prodi_periode WHERE prodi_id = ? ORDER BY periode DESC, urutan ASC, id DESC");
        $stmtP->execute([$id]);
        $periodes = $stmtP->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $id = 0;
    }
}

if (empty($periodes)) {
    $periodes[] = [
        'id'              => 0,
        'periode'         => ($id > 0)
            ? deriveAkreditasiPeriodeFromData($p['no_sk'] ?? '', $p['file_sk'] ?? '', $p['file_sertifikat'] ?? '', $p['masa_berlaku'] ?? '')
            : (date('Y') . '/' . ((int)date('Y') + 1)),
        'peringkat'       => $p['peringkat'] ?? '',
        'lembaga'         => $p['lembaga'] ?? '',
        'no_sk'           => $p['no_sk'] ?? '',
        'masa_berlaku'    => $p['masa_berlaku'] ?? date('Y-m-d'),
        'file_sk'         => $p['file_sk'] ?? '',
        'file_sertifikat' => $p['file_sertifikat'] ?? '',
    ];
}

$lembaga_options = $db->query("SELECT kode, nama FROM lembaga_akreditasi ORDER BY urutan ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fakultas      = trim($_POST['fakultas'] ?? '');
    $program_studi = trim($_POST['program_studi'] ?? '');
    $strata        = trim($_POST['strata'] ?? 'S1');

    // Handle Lembaga (from dropdown or custom input)
    $lembaga_select = trim($_POST['lembaga_select'] ?? '');
    $lembaga_custom = trim($_POST['lembaga_custom'] ?? '');
    if ($lembaga_select === '__OTHER__') {
        $lembaga_default = $lembaga_custom;
    } else {
        $lembaga_default = $lembaga_select ?: $lembaga_custom;
    }
    if (empty($lembaga_default)) {
        $lembaga_default = trim($_POST['lembaga'] ?? '');
    }

    $upload_dir = __DIR__ . '/../uploads/akreditasi_prodi/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $p_names   = $_POST['periode_nama'] ?? [];
    $p_pering  = $_POST['periode_peringkat'] ?? [];
    $p_lemb    = $_POST['periode_lembaga'] ?? [];
    $p_nosk    = $_POST['periode_no_sk'] ?? [];
    $p_mb      = $_POST['periode_masa_berlaku'] ?? [];
    $p_ex_sk   = $_POST['existing_file_sk'] ?? [];
    $p_ex_cert = $_POST['existing_file_cert'] ?? [];
    $p_del_sk  = $_POST['hapus_sk_flag'] ?? [];
    $p_del_c   = $_POST['hapus_cert_flag'] ?? [];

    $old_files_before = [];
    if ($id > 0) {
        $stOld = $db->prepare("SELECT file_sk, file_sertifikat FROM akreditasi_prodi_periode WHERE prodi_id = ?");
        $stOld->execute([$id]);
        foreach ($stOld->fetchAll(PDO::FETCH_ASSOC) as $of) {
            if (!empty($of['file_sk'])) $old_files_before[] = $of['file_sk'];
            if (!empty($of['file_sertifikat'])) $old_files_before[] = $of['file_sertifikat'];
        }
        if (!empty($p['file_sk'])) $old_files_before[] = $p['file_sk'];
        if (!empty($p['file_sertifikat'])) $old_files_before[] = $p['file_sertifikat'];
        $old_files_before = array_unique($old_files_before);
    }

    $processed = [];
    foreach ($p_names as $idx => $raw_pname) {
        $per_label = trim($raw_pname);
        if ($per_label === '') continue;

        $per_peringkat = trim($p_pering[$idx] ?? '');
        $per_lembaga   = trim($p_lemb[$idx] ?? '') ?: $lembaga_default;
        $per_nosk      = trim($p_nosk[$idx] ?? '');
        $per_mb        = trim($p_mb[$idx] ?? '');
        $cur_sk        = trim($p_ex_sk[$idx] ?? '');
        $cur_cert      = trim($p_ex_cert[$idx] ?? '');

        if (($p_del_sk[$idx] ?? '0') === '1') {
            $cur_sk = '';
        }
        if (($p_del_c[$idx] ?? '0') === '1') {
            $cur_cert = '';
        }

        // Upload SK untuk periode ini
        if (isset($_FILES['periode_file_sk']['error'][$idx]) && $_FILES['periode_file_sk']['error'][$idx] === UPLOAD_ERR_OK) {
            $tmp  = $_FILES['periode_file_sk']['tmp_name'][$idx];
            $name = $_FILES['periode_file_sk']['name'][$idx];
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $new_sk = saveOrConvertToPdf($tmp, $upload_dir, 'sk_', $name);
                if ($new_sk) {
                    $cur_sk = $new_sk;
                }
            }
        }

        // Upload Sertifikat untuk periode ini
        if (isset($_FILES['periode_file_sertifikat']['error'][$idx]) && $_FILES['periode_file_sertifikat']['error'][$idx] === UPLOAD_ERR_OK) {
            $tmp  = $_FILES['periode_file_sertifikat']['tmp_name'][$idx];
            $name = $_FILES['periode_file_sertifikat']['name'][$idx];
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $new_cert = saveOrConvertToPdf($tmp, $upload_dir, 'prodi_', $name);
                if ($new_cert) {
                    $cur_cert = $new_cert;
                }
            }
        }

        $processed[] = [
            'periode'         => $per_label,
            'peringkat'       => $per_peringkat,
            'lembaga'         => $per_lembaga,
            'no_sk'           => $per_nosk,
            'masa_berlaku'    => ($per_mb !== '' ? $per_mb : null),
            'file_sk'         => $cur_sk,
            'file_sertifikat' => $cur_cert,
        ];
    }

    // Urutkan periode terbaru di urutan paling atas (mis. 2026/2027 sebelum 2021/2022)
    usort($processed, function($a, $b) {
        return strnatcasecmp($b['periode'], $a['periode']);
    });

    $primary = $processed[0] ?? [
        'peringkat'       => trim($_POST['fallback_peringkat'] ?? ''),
        'lembaga'         => $lembaga_default,
        'no_sk'           => '',
        'masa_berlaku'    => date('Y-m-d'),
        'file_sk'         => '',
        'file_sertifikat' => '',
    ];

    $main_peringkat = $primary['peringkat'] ?: ($p['peringkat'] ?? '');
    $main_lembaga   = $primary['lembaga'] ?: $lembaga_default;
    $main_nosk      = $primary['no_sk'];
    $main_mb        = $primary['masa_berlaku'] ?: date('Y-m-d');
    $main_sk        = $primary['file_sk'];
    $main_cert      = $primary['file_sertifikat'];

    if ($id > 0) {
        $db->prepare("UPDATE akreditasi_prodi SET fakultas=?, program_studi=?, strata=?, peringkat=?, lembaga=?, no_sk=?, file_sk=?, masa_berlaku=?, file_sertifikat=? WHERE id=?")
           ->execute([$fakultas, $program_studi, $strata, $main_peringkat, $main_lembaga, $main_nosk, $main_sk, $main_mb, $main_cert, $id]);
        $target_prodi_id = $id;
        $_SESSION['flash'] = 'Data Akreditasi Prodi beserta seluruh periode dokumen berhasil diperbarui.';
    } else {
        $db->prepare("INSERT INTO akreditasi_prodi (fakultas, program_studi, strata, peringkat, lembaga, no_sk, file_sk, masa_berlaku, file_sertifikat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
           ->execute([$fakultas, $program_studi, $strata, $main_peringkat, $main_lembaga, $main_nosk, $main_sk, $main_mb, $main_cert]);
        $target_prodi_id = (int)$db->lastInsertId();
        $_SESSION['flash'] = 'Data Akreditasi Prodi baru berhasil ditambahkan.';
    }

    // Sinkronkan tabel akreditasi_prodi_periode
    $db->prepare("DELETE FROM akreditasi_prodi_periode WHERE prodi_id = ?")->execute([$target_prodi_id]);
    $insP = $db->prepare("
        INSERT INTO akreditasi_prodi_periode
        (prodi_id, periode, peringkat, lembaga, no_sk, masa_berlaku, file_sk, file_sertifikat, urutan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $kept_files = [];
    foreach ($processed as $i_seq => $row_p) {
        $insP->execute([
            $target_prodi_id,
            $row_p['periode'],
            $row_p['peringkat'],
            $row_p['lembaga'],
            $row_p['no_sk'],
            $row_p['masa_berlaku'],
            $row_p['file_sk'],
            $row_p['file_sertifikat'],
            $i_seq + 1
        ]);
        if ($row_p['file_sk']) $kept_files[] = $row_p['file_sk'];
        if ($row_p['file_sertifikat']) $kept_files[] = $row_p['file_sertifikat'];
    }

    // Hapus file lama yang benar-benar tidak lagi dipakai periode mana pun
    foreach ($old_files_before as $ofn) {
        if ($ofn && !in_array($ofn, $kept_files, true) && file_exists($upload_dir . $ofn)) {
            @unlink($upload_dir . $ofn);
            $old_thumb = $upload_dir . pathinfo($ofn, PATHINFO_FILENAME) . '.webp';
            if (file_exists($old_thumb)) @unlink($old_thumb);
        }
    }

    redirect(SITE_URL . '/admin/akreditasi-prodi-list.php');
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-table-wrap">
    <div class="admin-table-topbar">
        <div class="admin-table-title"><?= $id > 0 ? 'Edit' : 'Tambah' ?> Akreditasi Prodi</div>
        <a href="akreditasi-prodi-list.php" class="btn-outline">Kembali</a>
    </div>

    <form method="post" enctype="multipart/form-data" class="lpm-form" style="padding:1.5rem;">
        
        <div class="row mb-4">
            <div class="col-md-5">
                <label class="form-label fw-bold">Fakultas <span class="text-danger">*</span></label>
                <input type="text" name="fakultas" class="form-control" value="<?= e($p['fakultas']) ?>" required placeholder="Contoh: Fakultas Ilmu Komputer">
            </div>
            <div class="col-md-5 mt-3 mt-md-0">
                <label class="form-label fw-bold">Program Studi <span class="text-danger">*</span></label>
                <input type="text" name="program_studi" class="form-control" value="<?= e($p['program_studi']) ?>" required placeholder="Contoh: Sistem Informasi">
            </div>
            <div class="col-md-2 mt-3 mt-md-0">
                <label class="form-label fw-bold">Strata <span class="text-danger">*</span></label>
                <select name="strata" class="form-control" required>
                    <option value="D3" <?= $p['strata'] === 'D3' ? 'selected' : '' ?>>D3</option>
                    <option value="D4" <?= $p['strata'] === 'D4' ? 'selected' : '' ?>>D4</option>
                    <option value="S1" <?= $p['strata'] === 'S1' ? 'selected' : '' ?>>S1</option>
                    <option value="S2" <?= $p['strata'] === 'S2' ? 'selected' : '' ?>>S2</option>
                    <option value="S3" <?= $p['strata'] === 'S3' ? 'selected' : '' ?>>S3</option>
                    <option value="Profesi" <?= $p['strata'] === 'Profesi' ? 'selected' : '' ?>>Profesi</option>
                </select>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <label class="form-label fw-bold">Lembaga Akreditasi Utama <span class="text-danger">*</span></label>
                <?php 
                $is_custom_lembaga = true;
                $clean_current_lem = strtolower(str_replace([' ', '-', '_'], '', $p['lembaga']));
                foreach ($lembaga_options as $lo) {
                    if (strtolower(str_replace([' ', '-', '_'], '', $lo['kode'])) === $clean_current_lem) {
                        $is_custom_lembaga = false;
                        break;
                    }
                }
                if (empty($p['lembaga'])) $is_custom_lembaga = false;
                ?>
                <select name="lembaga_select" id="lembaga_select" class="form-select form-control" onchange="handleLembagaSelectChange(this)" required>
                    <option value="">-- Pilih Lembaga Akreditasi --</option>
                    <?php foreach ($lembaga_options as $lo): 
                        $is_sel = (strtolower(str_replace([' ', '-', '_'], '', $lo['kode'])) === $clean_current_lem);
                    ?>
                        <option value="<?= e($lo['kode']) ?>" <?= $is_sel ? 'selected' : '' ?>>
                            <?= e($lo['kode']) ?> - <?= e($lo['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="__OTHER__" <?= ($is_custom_lembaga && !empty($p['lembaga'])) ? 'selected' : '' ?>>
                        + Lembaga Lainnya / Akreditasi Internasional
                    </option>
                </select>

                <div id="wrapCustomLembaga" class="mt-2" style="<?= ($is_custom_lembaga && !empty($p['lembaga'])) ? 'display:block;' : 'display:none;' ?>">
                    <input type="text" name="lembaga_custom" id="lembaga_custom" class="form-control" value="<?= ($is_custom_lembaga && !empty($p['lembaga'])) ? e($p['lembaga']) : '' ?>" placeholder="Ketik nama lembaga lainnya (contoh: AQAS, ASIIN, dsb)">
                </div>
                <input type="hidden" name="lembaga" id="lembaga_final" value="<?= e($p['lembaga']) ?>">
            </div>
        </div>

        <!-- Multi-Periode SK & Sertifikat -->
        <div class="p-3 p-md-4 rounded-4 mb-4" style="background:#F8FAFC;border:1.5px solid #CBD5E1;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                <div>
                    <h5 class="fw-bold mb-1" style="color:var(--navy);font-size:1.05rem;">
                        <i class="bi bi-layers-fill text-primary me-1"></i> Daftar SK &amp; Sertifikat per Periode / Tahun
                    </h5>
                    <small class="text-muted">Tambahkan dokumen SK dan Sertifikat tiap periode (misal <code>2026/2027</code>, <code>2021/2022</code>). Dropdown tahun di halaman publik otomatis muncul sesuai periode yang memiliki berkas. Periode terbaru otomatis menjadi status utama prodi.</small>
                </div>
                <button type="button" class="btn btn-sm btn-primary fw-bold px-3 py-2" id="btnAddPeriodeProdi" style="border-radius:8px;">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Periode / Tahun
                </button>
            </div>

            <div id="periodeContainer" class="vstack gap-3">
                <?php foreach ($periodes as $idx => $pr): ?>
                <div class="card border shadow-sm rounded-3 periode-card" data-index="<?= $idx ?>">
                    <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-navy periode-card-title">
                            <i class="bi bi-calendar-range text-primary me-1"></i> Periode #<?= $idx + 1 ?> <?= $idx === 0 ? '<span class="badge bg-success-subtle text-success border border-success ms-1">Terbaru / Utama</span>' : '<span class="badge bg-light text-muted border ms-1">Arsip / Riwayat</span>' ?>
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-remove-periode" onclick="removePeriodeCard(this)" style="font-size:0.75rem;">
                            <i class="bi bi-trash me-1"></i> Hapus Periode
                        </button>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Periode / Tahun <span class="text-danger">*</span></label>
                                <input type="text" name="periode_nama[]" class="form-control" value="<?= e($pr['periode'] ?? '') ?>" required placeholder="Contoh: 2026/2027">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Peringkat <span class="text-danger">*</span></label>
                                <input type="text" name="periode_peringkat[]" class="form-control" value="<?= e($pr['peringkat'] ?? $p['peringkat']) ?>" required placeholder="Unggul / Baik Sekali">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Lembaga</label>
                                <input type="text" name="periode_lembaga[]" class="form-control periode-lembaga-input" value="<?= e($pr['lembaga'] ?? $p['lembaga']) ?>" placeholder="BAN-PT / LAM">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Berlaku Sampai</label>
                                <input type="date" name="periode_masa_berlaku[]" class="form-control" value="<?= e(($pr['masa_berlaku'] ?? '') ?: date('Y-m-d')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small">Nomor SK Periode Ini <span class="text-danger">*</span></label>
                                <input type="text" name="periode_no_sk[]" class="form-control" value="<?= e($pr['no_sk'] ?? '') ?>" required placeholder="Contoh: 111/SK/LAM-INFOKOM/Akred/S/I/2025">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">File Surat Keputusan (SK) <span class="badge bg-light text-primary border ms-1">Otomatis PDF</span></label>
                                <input type="file" name="periode_file_sk[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                <input type="hidden" name="existing_file_sk[]" value="<?= e($pr['file_sk'] ?? '') ?>">
                                <input type="hidden" name="hapus_sk_flag[]" class="hapus-sk-flag" value="0">
                                <?php if (!empty($pr['file_sk'])): ?>
                                <div class="mt-2 p-2 bg-light rounded border d-flex align-items-center justify-content-between gap-2 small">
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi_prodi/<?= e($pr['file_sk']) ?>" target="_blank" class="fw-bold text-primary text-truncate">
                                        <i class="bi bi-file-earmark-pdf me-1"></i><?= e($pr['file_sk']) ?>
                                    </a>
                                    <label class="form-check-label text-danger text-nowrap m-0" style="cursor:pointer;">
                                        <input type="checkbox" class="form-check-input me-1" onchange="this.closest('.col-md-6').querySelector('.hapus-sk-flag').value = this.checked ? '1' : '0';">
                                        Hapus
                                    </label>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">File Sertifikat <span class="badge bg-light text-primary border ms-1">Otomatis PDF</span></label>
                                <input type="file" name="periode_file_sertifikat[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                <input type="hidden" name="existing_file_cert[]" value="<?= e($pr['file_sertifikat'] ?? '') ?>">
                                <input type="hidden" name="hapus_cert_flag[]" class="hapus-cert-flag" value="0">
                                <?php if (!empty($pr['file_sertifikat'])): ?>
                                <div class="mt-2 p-2 bg-light rounded border d-flex align-items-center justify-content-between gap-2 small">
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi_prodi/<?= e($pr['file_sertifikat']) ?>" target="_blank" class="fw-bold text-success text-truncate">
                                        <i class="bi bi-award me-1"></i><?= e($pr['file_sertifikat']) ?>
                                    </a>
                                    <label class="form-check-label text-danger text-nowrap m-0" style="cursor:pointer;">
                                        <input type="checkbox" class="form-check-input me-1" onchange="this.closest('.col-md-6').querySelector('.hapus-cert-flag').value = this.checked ? '1' : '0';">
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
        
        <div class="border-top pt-4 text-end">
            <button type="submit" class="btn-save px-4 py-2">Simpan Data &amp; Seluruh Periode</button>
        </div>
    </form>
</div>

<script>
function handleLembagaSelectChange(selectEl) {
    var wrap = document.getElementById('wrapCustomLembaga');
    var customInput = document.getElementById('lembaga_custom');
    var finalInput = document.getElementById('lembaga_final');
    if (selectEl.value === '__OTHER__') {
        wrap.style.display = 'block';
        customInput.required = true;
        customInput.focus();
        finalInput.value = customInput.value;
    } else {
        wrap.style.display = 'none';
        customInput.required = false;
        finalInput.value = selectEl.value;
    }
    document.querySelectorAll('.periode-lembaga-input').forEach(function(inp) {
        if (!inp.value.trim()) inp.value = finalInput.value;
    });
}
document.getElementById('lembaga_custom')?.addEventListener('input', function() {
    document.getElementById('lembaga_final').value = this.value;
});

document.getElementById('btnAddPeriodeProdi')?.addEventListener('click', function() {
    var container = document.getElementById('periodeContainer');
    var count = container.querySelectorAll('.periode-card').length + 1;
    var curLemb = document.getElementById('lembaga_final')?.value || '';
    var html = `
    <div class="card border shadow-sm rounded-3 periode-card">
        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold small text-navy periode-card-title">
                <i class="bi bi-calendar-range text-primary me-1"></i> Periode #${count} <span class="badge bg-light text-muted border ms-1">Baru</span>
            </span>
            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-remove-periode" onclick="removePeriodeCard(this)" style="font-size:0.75rem;">
                <i class="bi bi-trash me-1"></i> Hapus Periode
            </button>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Periode / Tahun <span class="text-danger">*</span></label>
                    <input type="text" name="periode_nama[]" class="form-control" required placeholder="Contoh: 2021/2022">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Peringkat <span class="text-danger">*</span></label>
                    <input type="text" name="periode_peringkat[]" class="form-control" required placeholder="Unggul / A / Baik Sekali">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Lembaga</label>
                    <input type="text" name="periode_lembaga[]" class="form-control periode-lembaga-input" value="${curLemb.replace(/"/g, '&quot;')}" placeholder="BAN-PT / LAM">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Berlaku Sampai</label>
                    <input type="date" name="periode_masa_berlaku[]" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold small">Nomor SK Periode Ini <span class="text-danger">*</span></label>
                    <input type="text" name="periode_no_sk[]" class="form-control" required placeholder="Nomor SK pada periode tersebut...">
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold small">File Surat Keputusan (SK) <span class="badge bg-light text-primary border ms-1">Otomatis PDF</span></label>
                    <input type="file" name="periode_file_sk[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    <input type="hidden" name="existing_file_sk[]" value="">
                    <input type="hidden" name="hapus_sk_flag[]" class="hapus-sk-flag" value="0">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold small">File Sertifikat <span class="badge bg-light text-primary border ms-1">Otomatis PDF</span></label>
                    <input type="file" name="periode_file_sertifikat[]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    <input type="hidden" name="existing_file_cert[]" value="">
                    <input type="hidden" name="hapus_cert_flag[]" class="hapus-cert-flag" value="0">
                </div>
            </div>
        </div>
    </div>`;
    container.insertAdjacentHTML('beforeend', html);
});

function removePeriodeCard(btn) {
    var cards = document.querySelectorAll('#periodeContainer .periode-card');
    if (cards.length <= 1) {
        alert('Minimal harus terdapat 1 entri periode untuk program studi ini.');
        return;
    }
    if (confirm('Hapus entri periode dokumen ini?')) {
        btn.closest('.periode-card').remove();
    }
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
