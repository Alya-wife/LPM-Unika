<?php
/**
 * Modular Akreditasi Sections Renderer
 * Digunakan bersama oleh akreditasi.php (halaman publik) dan admin/builder-preview.php (visual builder)
 */
require_once __DIR__ . '/../config/database.php';

function getPeringkatBadgeStyle(string $peringkat): array {
    $peringkat_upper = strtoupper($peringkat);
    $badge_bg = '#F1F5F9';
    $badge_color = '#334155';
    if (str_contains($peringkat_upper, 'UNGGUL') || $peringkat_upper === 'A') {
        $badge_bg = '#E8F5E9';
        $badge_color = '#1B5E20';
    } elseif (str_contains($peringkat_upper, 'BAIK SEKALI') || $peringkat_upper === 'B') {
        $badge_bg = '#E3F2FD';
        $badge_color = '#1565C0';
    } elseif (str_contains($peringkat_upper, 'BAIK') || $peringkat_upper === 'C') {
        $badge_bg = '#FFF8E1';
        $badge_color = '#F57F17';
    } elseif (str_contains($peringkat_upper, 'TERAKREDITASI')) {
        $badge_bg = '#E8F5E9';
        $badge_color = '#1B5E20';
    }
    return ['bg' => $badge_bg, 'color' => $badge_color];
}

function getAkreditasiData() {
    static $data = null;
    if ($data !== null) return $data;

    $db = getDB();
    $data = [];

    $data['prodi_list']       = $db->query("SELECT * FROM akreditasi_prodi ORDER BY fakultas ASC, strata ASC, program_studi ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Ambil multi-periode dokumen per prodi (diurutkan dari periode terbaru ke terlama)
    $prodi_periode_map = [];
    try {
        $perRows = $db->query("SELECT * FROM akreditasi_prodi_periode ORDER BY periode DESC, urutan ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($perRows as $pr) {
            $prodi_periode_map[(int)$pr['prodi_id']][] = $pr;
        }
    } catch (Exception $e) {}
    $data['prodi_periode_map'] = $prodi_periode_map;

    // Ambil multi-periode dokumen akreditasi institusi
    $inst_periodes = [];
    try {
        $inst_periodes = $db->query("SELECT * FROM akreditasi_institusi_periode ORDER BY periode DESC, urutan ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
    $data['institusi_periode_list'] = $inst_periodes;
    $data['akred_peringkat']  = getPengaturan('akred_institusi_peringkat', 'UNGGUL');
    $data['akred_card_badge'] = getPengaturan('akred_card_badge', 'STATUS RESMI');
    $data['akred_card_title'] = getPengaturan('akred_card_title', 'TERAKREDITASI');
    $data['akred_card_desc']  = getPengaturan('akred_card_desc', 'Berdasarkan Keputusan Badan Akreditasi Nasional Perguruan Tinggi (BAN-PT) untuk Institusi Universitas Katolik Soegijapranata.');
    $data['akred_file']       = getPengaturan('akred_institusi_file', '');
    $data['akred_sk']         = getPengaturan('akred_institusi_sk', '');
    $data['lembaga_list']     = $db->query("SELECT * FROM lembaga_akreditasi ORDER BY urutan ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Ambil dokumen lembaga
    $lembaga_dokumen_raw = $db->query("SELECT * FROM lembaga_dokumen ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $lembaga_dokumen_map = [];
    foreach ($lembaga_dokumen_raw as $ld) {
        $lembaga_dokumen_map[$ld['lembaga_id']][] = $ld;
    }
    $data['lembaga_dokumen_map'] = $lembaga_dokumen_map;

    // Kelompokkan data prodi berdasarkan fakultas
    $fakultas_data = [];
    foreach ($data['prodi_list'] as $p) {
        $fak = !empty($p['fakultas']) ? $p['fakultas'] : 'Lainnya';
        if (!isset($fakultas_data[$fak])) {
            $fakultas_data[$fak] = [];
        }
        $fakultas_data[$fak][] = $p;
    }
    $data['fakultas_data'] = $fakultas_data;

    // Hitung rekapitulasi data akreditasi secara dinamis
    $rekap_peringkat = [
        'Baik' => 0,
        'Baik Sekali' => 0,
        'Terakreditasi' => 0,
        'Terakreditasi Sementara' => 0,
        'Unggul' => 0,
    ];
    $rekap_lembaga = [];
    $lembaga_lookup = [];
    foreach ($data['lembaga_list'] as $lem_item) {
        $kode_lem = trim($lem_item['kode']);
        $rekap_lembaga[$kode_lem] = 0;
        $clean_key = strtolower(str_replace([' ', '-', '_'], '', $kode_lem));
        $lembaga_lookup[$clean_key] = $kode_lem;
    }

    $rekap_jenjang = [
        'Doktor' => 0,
        'Magister' => 0,
        'Profesi' => 0,
        'Sarjana' => 0,
    ];

    foreach ($data['prodi_list'] as $p) {
        // Peringkat
        $per = trim($p['peringkat']);
        if (isset($rekap_peringkat[$per])) {
            $rekap_peringkat[$per]++;
        } else {
            $rekap_peringkat[$per] = 1;
        }

        // Lembaga
        $lem_raw = trim($p['lembaga']);
        $lem_clean = strtolower(str_replace([' ', '-', '_'], '', $lem_raw));
        if (isset($lembaga_lookup[$lem_clean])) {
            $canonical = $lembaga_lookup[$lem_clean];
            $rekap_lembaga[$canonical]++;
        } elseif (isset($rekap_lembaga[$lem_raw])) {
            $rekap_lembaga[$lem_raw]++;
        } else {
            $rekap_lembaga[$lem_raw] = 1;
        }

        // Jenjang / Strata
        $str = trim($p['strata']);
        if (stripos($str, 'S3') !== false || stripos($str, 'Doktor') !== false) {
            $rekap_jenjang['Doktor']++;
        } elseif (stripos($str, 'S2') !== false || stripos($str, 'Magister') !== false) {
            $rekap_jenjang['Magister']++;
        } elseif (stripos($str, 'Profesi') !== false) {
            $rekap_jenjang['Profesi']++;
        } else {
            $rekap_jenjang['Sarjana']++;
        }
    }

    // Pengaturan khusus section Status Akreditasi Nasional
    $data['akred_nasional_title'] = getPengaturan('akred_nasional_title', 'STATUS AKREDITASI NASIONAL PROGRAM STUDI');
    $data['akred_nasional_desc']  = getPengaturan('akred_nasional_desc', 'Ringkasan capaian status akreditasi seluruh program studi Universitas Katolik Soegijapranata berdasarkan peringkat, lembaga akreditasi resmi, dan jenjang pendidikan.');
    $akred_nasional_mode          = getPengaturan('akred_nasional_mode', 'otomatis');
    $akred_nasional_custom        = json_decode(getPengaturan('akred_nasional_custom_data', '{}'), true);

    if ($akred_nasional_mode === 'manual' && is_array($akred_nasional_custom)) {
        if (!empty($akred_nasional_custom['peringkat']) && is_array($akred_nasional_custom['peringkat'])) {
            $rekap_peringkat = $akred_nasional_custom['peringkat'];
        }
        if (!empty($akred_nasional_custom['lembaga']) && is_array($akred_nasional_custom['lembaga'])) {
            $rekap_lembaga = $akred_nasional_custom['lembaga'];
        }
        if (!empty($akred_nasional_custom['jenjang']) && is_array($akred_nasional_custom['jenjang'])) {
            $rekap_jenjang = $akred_nasional_custom['jenjang'];
        }
    }

    $data['rekap_peringkat'] = $rekap_peringkat;
    $data['rekap_lembaga']   = $rekap_lembaga;
    $data['rekap_jenjang']   = $rekap_jenjang;

    return $data;
}

function renderAkreditasiSection($type, $block = [], $is_builder = false) {
    $data = getAkreditasiData();
    $bg   = !empty($block['bg_color']) ? "background-color: {$block['bg_color']} !important;" : "";
    $tc   = !empty($block['text_color']) ? "color: {$block['text_color']} !important;" : "";

    switch ($type) {
        case 'akreditasi_institusi':
            ?>
            <!-- 1. PENGANTAR & STATUS AKREDITASI INSTITUSI -->
            <section class="py-5" style="background:#ffffff;border-bottom:1px solid var(--border);<?= $bg ?><?= $tc ?>">
                <div class="container">
                    <div class="row g-5 align-items-center">
                        <div class="col-lg-7">
                            <span class="section-tag mb-2">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .982-3.172M12 3a4.5 4.5 0 0 0-4.5 4.5v1.875a3.375 3.375 0 0 0 3.375 3.375h2.25a3.375 3.375 0 0 0 3.375-3.375V7.5A4.5 4.5 0 0 0 12 3Z" />
                                </svg>
                                <?= htmlspecialchars($block['badge'] ?? 'Peringkat Nasional') ?>
                            </span>
                            <h2 class="section-title mb-3"><?= htmlspecialchars($block['title'] ?? 'Akreditasi Institusi UNIKA') ?></h2>
                            <p style="color:var(--text-main);line-height:1.8;font-size:1rem;margin-bottom:1.25rem;">
                                <?= nl2br(htmlspecialchars($block['subtitle'] ?? 'Universitas Katolik Soegijapranata senantiasa menjaga dan meningkatkan reputasi akademik melalui akreditasi nasional oleh Badan Akreditasi Nasional Perguruan Tinggi (BAN-PT) serta Lembaga Akreditasi Mandiri (LAM) yang relevan untuk setiap rumpun keilmuan program studi.')) ?>
                            </p>
                            <p style="color:var(--text-muted);line-height:1.75;font-size:0.95rem;margin-bottom:1.5rem;">
                                Dengan capaian peringkat akreditasi tertinggi <strong>UNGGUL</strong>, UNIKA menjamin proses pembelajaran, penelitian, pengabdian masyarakat, dan tata kelola berstandar mutu unggul bagi seluruh civitas akademika dan masyarakat luas.
                            </p>

                            <div class="d-flex gap-3 flex-wrap align-items-center">
                                <a href="<?= SITE_URL ?>/pemeringkatan.php" class="btn-hero-primary" style="background:var(--navy);border:none;padding:0.7rem 1.4rem;font-size:0.9rem;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
                                    Lihat Capaian Prodi &rarr;
                                </a>
                            </div>
                        </div>

                        <!-- Institusi Unggul Badge Card -->
                        <div class="col-lg-5">
                            <div class="card-lpm p-4 text-center" style="background:linear-gradient(135deg, var(--navy), #132D54);color:#fff;border-radius:var(--radius-lg);box-shadow:0 12px 35px rgba(10,25,47,0.18);">
                                <div style="width:70px;height:70px;margin:0 auto 1.25rem;border-radius:50%;background:rgba(255,255,255,0.12);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 15px rgba(0,0,0,0.2);">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="#FFD54F" width="36" height="36">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                                    </svg>
                                </div>
                                <span class="card-category-badge mb-2" style="background:#FFD54F;color:#0A192F;font-weight:800;"><?= htmlspecialchars($data['akred_card_badge']) ?></span>
                                <h3 style="font-family:var(--font-heading);font-weight:800;color:#fff;margin-bottom:0.25rem;font-size:1.8rem;">
                                    <?= htmlspecialchars($data['akred_card_title']) ?>
                                </h3>
                                <div style="font-size:1.4rem;color:#FFD54F;font-weight:800;letter-spacing:1px;margin-bottom:0.85rem;">
                                    <?= htmlspecialchars($data['akred_peringkat']) ?>
                                </div>
                                <p style="font-size:0.85rem;color:rgba(255,255,255,0.78);line-height:1.6;margin:0 0 1.25rem;">
                                    <?= htmlspecialchars($data['akred_card_desc']) ?>
                                </p>

                                <!-- Tombol Berkas SK & Sertifikat Akreditasi Institusi -->
                                <?php
                                $inst_upload_dir = __DIR__ . '/../uploads/akreditasi/';
                                $valid_inst_periodes = [];
                                foreach (($data['institusi_periode_list'] ?? []) as $ip) {
                                    $has_sk   = !empty($ip['file_sk']) && file_exists($inst_upload_dir . $ip['file_sk']);
                                    $has_cert = !empty($ip['file_sertifikat']) && file_exists($inst_upload_dir . $ip['file_sertifikat']);
                                    if ($has_sk || $has_cert) {
                                        $valid_inst_periodes[] = $ip;
                                    }
                                }
                                ?>
                                <div class="d-flex flex-column align-items-center gap-2">
                                    <?php if (!empty($valid_inst_periodes)): ?>
                                    <div class="w-100 text-start mb-1">
                                        <label class="form-label mb-1" style="font-size:0.74rem;font-weight:700;color:rgba(255,255,255,0.85);">
                                            <i class="bi bi-calendar-range me-1 text-warning"></i> Pilih Periode SK &amp; Sertifikat:
                                        </label>
                                        <select class="form-select form-select-sm inst-periode-select" data-sync-group="inst" style="border-radius:10px;font-weight:700;font-size:0.82rem;border:1.5px solid rgba(255,213,79,0.55);background:rgba(255,255,255,0.95);color:#0A192F;">
                                            <?php foreach ($valid_inst_periodes as $ip_idx => $ip):
                                                $ip_sk_url   = (!empty($ip['file_sk']) && file_exists($inst_upload_dir . $ip['file_sk'])) ? (SITE_URL . '/uploads/akreditasi/' . htmlspecialchars($ip['file_sk'])) : '';
                                                $ip_cert_url = (!empty($ip['file_sertifikat']) && file_exists($inst_upload_dir . $ip['file_sertifikat'])) ? (SITE_URL . '/uploads/akreditasi/' . htmlspecialchars($ip['file_sertifikat'])) : '';
                                            ?>
                                            <option value="<?= $ip_idx ?>"
                                                data-periode="<?= htmlspecialchars($ip['periode']) ?>"
                                                data-peringkat="<?= htmlspecialchars($ip['peringkat'] ?: 'UNGGUL') ?>"
                                                data-nosk="<?= htmlspecialchars($ip['no_sk'] ?? '') ?>"
                                                data-sk-url="<?= $ip_sk_url ?>"
                                                data-sk-name="<?= htmlspecialchars($ip['file_sk'] ?? '') ?>"
                                                data-cert-url="<?= $ip_cert_url ?>"
                                                data-cert-name="<?= htmlspecialchars($ip['file_sertifikat'] ?? '') ?>">
                                                Periode <?= htmlspecialchars($ip['periode']) ?><?= $ip_idx === 0 ? ' (Terbaru)' : '' ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <?php endif; ?>
                                    <button type="button" class="btn w-100" data-bs-toggle="modal" data-bs-target="#modalDokumenInstitusi" style="background:#FFD54F;color:#0A192F;font-weight:700;font-size:0.875rem;padding:0.7rem 1.4rem;border-radius:25px;display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;box-shadow:0 4px 15px rgba(0,0,0,0.2);border:none;transition:transform 0.15s ease;">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                        Lihat &amp; Unduh Berkas (SK &amp; Sertifikat)
                                    </button>
                                    <small style="color:rgba(255,255,255,0.7);font-size:0.75rem;">
                                        Tersedia arsip SK dan Sertifikat resmi BAN-PT per periode
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;

        case 'akreditasi_statistik':
            $rekap_peringkat = $data['rekap_peringkat'];
            $rekap_lembaga   = $data['rekap_lembaga'];
            $rekap_jenjang   = $data['rekap_jenjang'];
            ?>
            <!-- 2. STATUS AKREDITASI NASIONAL PROGRAM STUDI -->
            <section class="py-5" style="background:#F8FAFC;border-bottom:1px solid var(--border);<?= $bg ?><?= $tc ?>">
                <div class="container">
                    <div class="text-center mb-5">
                        <span class="section-tag mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5m.75-9 3-3 2.143 2.143L15.75 6" />
                            </svg>
                            <?= htmlspecialchars($block['badge'] ?? 'Rekapitulasi Mutu') ?>
                        </span>
                        <h2 class="section-title text-uppercase" style="letter-spacing:0.5px;color:var(--navy);font-family:var(--font-heading);font-weight:800;"><?= htmlspecialchars($block['title'] ?? $data['akred_nasional_title']) ?></h2>
                        <p class="section-desc mx-auto" style="max-width:650px;">
                            <?= nl2br(htmlspecialchars($block['subtitle'] ?? $data['akred_nasional_desc'])) ?>
                        </p>
                    </div>

                    <div class="row g-4">
                        <!-- 1. Peringkat -->
                        <div class="col-lg-4 col-md-6">
                            <div class="card h-100 shadow-sm border-0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06) !important;">
                                <div style="background:var(--navy);color:#fff;padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;">
                                    <span style="font-weight:700;font-size:1rem;letter-spacing:0.3px;">Peringkat</span>
                                    <span style="font-weight:700;font-size:0.95rem;">Jumlah</span>
                                </div>
                                <div class="p-3 d-flex flex-column justify-content-between h-100">
                                    <div class="d-flex flex-column gap-2 mb-3">
                                        <?php 
                                        $total_peringkat = 0;
                                        foreach ($rekap_peringkat as $label => $jml): 
                                            $total_peringkat += $jml;
                                            $is_unggul = (strtoupper($label) === 'UNGGUL');
                                        ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded-3" style="background:#F8FAFC;border:1px solid #EDF2F7;">
                                            <span style="font-weight:600;color:#1E293B;font-size:0.875rem;"><?= htmlspecialchars($label) ?></span>
                                            <span class="badge" style="background:<?= $is_unggul ? '#E8F5E9' : '#0A192F' ?>;color:<?= $is_unggul ? '#1B5E20' : '#FFFFFF' ?>;font-weight:700;font-size:0.85rem;min-width:32px;padding:0.4rem 0.6rem;border-radius:8px;">
                                                <?= $jml ?>
                                            </span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="pt-3 border-top d-flex justify-content-between align-items-center" style="font-weight:800;color:var(--navy);">
                                        <span style="font-size:0.95rem;">Total Program Studi</span>
                                        <span class="badge px-3 py-2" style="font-size:0.95rem;border-radius:8px;background:var(--navy) !important;color:#fff;"><?= $total_peringkat ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Lembaga Akreditasi -->
                        <div class="col-lg-4 col-md-6">
                            <div class="card h-100 shadow-sm border-0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06) !important;">
                                <div style="background:var(--navy);color:#fff;padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;">
                                    <span style="font-weight:700;font-size:1rem;letter-spacing:0.3px;">Lembaga Akreditasi</span>
                                    <span style="font-weight:700;font-size:0.95rem;">Jumlah</span>
                                </div>
                                <div class="p-3 d-flex flex-column justify-content-between h-100">
                                    <div class="d-flex flex-column gap-2 mb-3">
                                        <?php 
                                        $total_lembaga = 0;
                                        foreach ($rekap_lembaga as $label => $jml): 
                                            $total_lembaga += $jml;
                                        ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded-3" style="background:#F8FAFC;border:1px solid #EDF2F7;">
                                            <span style="font-weight:600;color:<?= $jml > 0 ? '#1E293B' : '#64748B' ?>;font-size:0.875rem;"><?= htmlspecialchars($label) ?></span>
                                            <span class="badge" style="background:<?= $jml > 0 ? '#0A192F' : '#E2E8F0' ?>;color:<?= $jml > 0 ? '#FFFFFF' : '#64748B' ?>;font-weight:700;font-size:0.85rem;min-width:32px;padding:0.4rem 0.6rem;border-radius:8px;">
                                                <?= $jml > 0 ? $jml : '-' ?>
                                            </span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="pt-3 border-top d-flex justify-content-between align-items-center" style="font-weight:800;color:var(--navy);">
                                        <span style="font-size:0.95rem;">Total Program Studi</span>
                                        <span class="badge px-3 py-2" style="font-size:0.95rem;border-radius:8px;background:var(--navy) !important;color:#fff;"><?= $total_lembaga ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Jenjang -->
                        <div class="col-lg-4 col-md-12">
                            <div class="card h-100 shadow-sm border-0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06) !important;">
                                <div style="background:var(--navy);color:#fff;padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;">
                                    <span style="font-weight:700;font-size:1rem;letter-spacing:0.3px;">Jenjang Pendidikan</span>
                                    <span style="font-weight:700;font-size:0.95rem;">Jumlah</span>
                                </div>
                                <div class="p-3 d-flex flex-column justify-content-between h-100">
                                    <div class="d-flex flex-column gap-2 mb-3">
                                        <?php 
                                        $total_jenjang = 0;
                                        foreach ($rekap_jenjang as $label => $jml): 
                                            $total_jenjang += $jml;
                                        ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded-3" style="background:#F8FAFC;border:1px solid #EDF2F7;">
                                            <span style="font-weight:600;color:#1E293B;font-size:0.875rem;"><?= htmlspecialchars($label) ?></span>
                                            <span class="badge" style="background:#0A192F;color:#FFFFFF;font-weight:700;font-size:0.85rem;min-width:32px;padding:0.4rem 0.6rem;border-radius:8px;">
                                                <?= $jml ?>
                                            </span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="pt-3 border-top d-flex justify-content-between align-items-center" style="font-weight:800;color:var(--navy);">
                                        <span style="font-size:0.95rem;">Total Program Studi</span>
                                        <span class="badge px-3 py-2" style="font-size:0.95rem;border-radius:8px;background:var(--navy) !important;color:#fff;"><?= $total_jenjang ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;

        case 'akreditasi_lam':
            $lembaga_list        = $data['lembaga_list'];
            $lembaga_dokumen_map = $data['lembaga_dokumen_map'];
            ?>
            <!-- 3. LOGO & BADAN AKREDITASI (BAN-PT & 7 LAM) -->
            <section class="py-5" id="lembaga-akreditasi" style="background:var(--bg-main);<?= $bg ?><?= $tc ?>">
                <div class="container">
                    <div class="text-center mb-5">
                        <span class="section-tag mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-2.18-7.52a48.42 48.42 0 0 0-5.64 0A1.875 1.875 0 0 0 3.75 4.5v15a1.875 1.875 0 0 0 1.875 1.875h12.75A1.875 1.875 0 0 0 20.25 19.5V4.5a1.875 1.875 0 0 0-1.875-1.875c-1.87-.14-3.75-.14-5.64 0Z" />
                            </svg>
                            <?= htmlspecialchars($block['badge'] ?? 'Lembaga Akreditasi') ?>
                        </span>
                        <h2 class="section-title"><?= htmlspecialchars($block['title'] ?? 'Badan Akreditasi Nasional & Lembaga Akreditasi Mandiri (LAM)') ?></h2>
                        <p class="section-desc mx-auto">
                            <?= nl2br(htmlspecialchars($block['subtitle'] ?? 'Kerjasama akreditasi program studi UNIKA bersama BAN-PT dan Lembaga Akreditasi Mandiri resmi nasional. Kunjungi tautan resmi lembaga untuk informasi, instrumen, dan pedoman akreditasi terkini.')) ?>
                        </p>
                    </div>

                    <div class="row g-4">
                        <?php foreach ($lembaga_list as $lem): 
                            $lem_warna = !empty($lem['warna']) ? $lem['warna'] : '#1E3A8A';
                            $lem_kode  = $lem['kode'] ?? '';
                            $lem_nama  = $lem['nama'] ?? '';
                            $lem_lingkup = $lem['lingkup'] ?? 'Nasional';
                        ?>
                        <div class="col-md-6 col-lg-3">
                            <div class="card p-4 h-100 text-center d-flex flex-column border shadow-sm" style="background:#ffffff;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,0.04) !important;">
                                <!-- Logo / Emblema Container -->
                                <div style="width:80px;height:80px;margin:0 auto 1rem;border-radius:14px;background:#ffffff;display:flex;align-items:center;justify-content:center;border:1.5px solid <?= htmlspecialchars($lem_warna) ?>;overflow:hidden;padding:8px;flex-shrink:0;box-shadow:0 3px 10px rgba(0,0,0,0.05);">
                                    <?php if (!empty($lem['logo']) && file_exists(__DIR__ . '/../uploads/akreditasi/' . $lem['logo'])): ?>
                                        <img src="<?= SITE_URL ?>/uploads/akreditasi/<?= htmlspecialchars($lem['logo']) ?>" alt="<?= htmlspecialchars($lem_kode) ?>" style="max-width:100%;max-height:100%;object-fit:contain;" loading="lazy">
                                    <?php else: ?>
                                        <div style="font-family:var(--font-heading);font-weight:900;color:<?= htmlspecialchars($lem_warna) ?>;font-size:<?= strlen($lem_kode) > 7 ? '0.75rem' : '0.9rem' ?>;line-height:1.1;text-align:center;">
                                            <?= htmlspecialchars($lem_kode) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <h5 style="font-family:var(--font-heading);font-weight:800;color:#0F172A;font-size:1.05rem;margin-bottom:0.4rem;">
                                    <?= htmlspecialchars($lem_kode) ?>
                                </h5>
                                
                                <!-- Nama lengkap dengan styling fleksibel tanpa overflow -->
                                <div style="font-size:0.8rem;color:#334155;line-height:1.45;margin-bottom:0.75rem;min-height:44px;display:flex;align-items:center;justify-content:center;word-break:break-word;">
                                    <?= htmlspecialchars($lem_nama) ?>
                                </div>

                                <!-- Lingkup Keilmuan Badge -->
                                <div class="mb-3">
                                    <span style="display:inline-block;max-width:100%;background:#F1F5F9;border:1px solid #E2E8F0;border-radius:6px;padding:0.35rem 0.65rem;font-size:0.72rem;font-weight:600;color:<?= htmlspecialchars($lem_warna) ?>;word-break:break-word;">
                                        <?= htmlspecialchars($lem_lingkup) ?>
                                    </span>
                                </div>

                                <!-- Tautan Website Resmi Lembaga Akreditasi -->
                                <div class="pt-3 mt-auto border-top">
                                    <?php if (!empty($lem['link_website'])): ?>
                                        <a href="<?= htmlspecialchars($lem['link_website']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm w-100 fw-bold shadow-sm d-inline-flex align-items-center justify-content-center gap-2" style="background:<?= htmlspecialchars($lem_warna) ?>;color:#fff;border-radius:20px;padding:0.5rem 0.8rem;font-size:0.8rem;text-decoration:none;">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                            Kunjungi Website Resmi
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border py-2 w-100" style="font-size:0.75rem;border-radius:20px;font-weight:500;">
                                            Tautan Belum Tersedia
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php
            break;

        case 'akreditasi_prodi':
            $fakultas_data    = $data['fakultas_data'];
            $prodi_list       = $data['prodi_list'];
            $rekap_peringkat  = $data['rekap_peringkat'];
            $today            = new DateTime();
            ?>
            <!-- 4. DAFTAR AKREDITASI PROGRAM STUDI PER FAKULTAS -->
            <section class="py-5" id="daftar-akreditasi" style="background:#ffffff;border-top:1px solid var(--border);<?= $bg ?><?= $tc ?>">
                <div class="container">
                    <!-- Section Header -->
                    <div class="d-flex align-items-end justify-content-between mb-4 flex-wrap gap-3">
                        <div>
                            <span class="section-tag mb-2">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                                </svg>
                                <?= htmlspecialchars($block['badge'] ?? 'Program Studi') ?>
                            </span>
                            <h2 class="section-title mb-0"><?= htmlspecialchars($block['title'] ?? 'Status Akreditasi Program Studi per Fakultas') ?></h2>
                            <p class="text-muted small mt-1 mb-0">
                                <?= htmlspecialchars($block['subtitle'] ?? 'Daftar lengkap akreditasi prodi UNIKA yang dikelompokkan per fakultas, dilengkapi pratinjau dan unduh berkas SK & Sertifikat.') ?>
                            </p>
                        </div>

                    </div>

                    <!-- Search Bar & Controls -->
                    <div class="p-3 mb-4 rounded-4" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                        <div class="row g-3 align-items-center">
                            <div class="col-lg-7">
                                <div class="position-relative">
                                    <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted" style="pointer-events:none;">
                                        <i class="bi bi-search" style="font-size:1.1rem;"></i>
                                    </span>
                                    <input type="text" id="prodiSearchInput" class="form-control form-control-lg ps-5 pe-5" placeholder="Ketik nama prodi, fakultas, strata (S1/S2/S3), peringkat, atau no SK..." style="font-size:0.95rem;border-radius:12px;border:1.5px solid #CBD5E1;box-shadow:none;background:#ffffff;">
                                    <button type="button" id="prodiClearSearch" class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted p-0 pe-3 d-none" style="text-decoration:none;" title="Hapus pencarian">
                                        <i class="bi bi-x-circle-fill" style="font-size:1.15rem;"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-5 d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                                <span class="badge px-3 py-2" id="prodiCounterBadge" style="font-size:0.85rem;border-radius:20px;background:var(--navy);color:#fff;">
                                    Menampilkan <?= count($prodi_list) ?> dari <?= count($prodi_list) ?> Prodi
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnToggleAllAccordions" style="border-radius:20px;font-size:0.8rem;white-space:nowrap;padding:0.45rem 0.9rem;">
                                    <i class="bi bi-arrows-expand me-1"></i> <span id="toggleAllText">Buka Semua</span>
                                </button>
                            </div>
                        </div>

                        <!-- Quick Filter Chips -->
                        <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top align-items-center">
                            <span class="text-muted small fw-semibold me-1"><i class="bi bi-funnel me-1"></i>Filter Cepat:</span>
                            <button type="button" class="btn btn-sm btn-filter active" data-filter="all">Semua (<?= count($prodi_list) ?>)</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="unggul">Unggul (<?= $rekap_peringkat['Unggul'] ?? 0 ?>)</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="baik sekali">Baik Sekali (<?= $rekap_peringkat['Baik Sekali'] ?? 0 ?>)</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="baik">Baik (<?= $rekap_peringkat['Baik'] ?? 0 ?>)</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="terakreditasi">Terakreditasi (<?= $rekap_peringkat['Terakreditasi'] ?? 0 ?>)</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="terakreditasi sementara">Terakreditasi Sementara (<?= $rekap_peringkat['Terakreditasi Sementara'] ?? 0 ?>)</button>
                            <?php
                            $known_peringkat_keys = ['Unggul', 'Baik Sekali', 'Baik', 'Terakreditasi', 'Terakreditasi Sementara'];
                            foreach ($rekap_peringkat as $pk => $pcnt):
                                if ($pk !== '' && $pcnt > 0 && !in_array($pk, $known_peringkat_keys, true)):
                            ?>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="<?= htmlspecialchars(strtolower(trim($pk))) ?>"><?= htmlspecialchars($pk) ?> (<?= $pcnt ?>)</button>
                            <?php endif; endforeach; ?>
                            <span class="text-muted d-none d-md-inline" style="opacity:0.4;">|</span>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="s1">Sarjana / S1</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="s2">Magister / S2</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="s3">Doktor / S3</button>
                            <button type="button" class="btn btn-sm btn-filter" data-filter="profesi">Profesi</button>
                        </div>
                    </div>

                    <!-- Alert Jika Hasil Pencarian Kosong -->
                    <div id="noProdiFoundAlert" class="alert alert-warning text-center p-4 d-none rounded-4" role="alert">
                        <i class="bi bi-search me-2" style="font-size:1.5rem;"></i>
                        <h6 class="fw-bold mb-1 mt-2">Tidak Ada Program Studi yang Sesuai</h6>
                        <p class="small text-muted mb-2">Tidak ditemukan program studi dengan kata kunci atau filter yang Anda pilih.</p>
                        <button type="button" class="btn btn-sm btn-outline-dark" id="btnResetSearch" style="border-radius:20px;">
                            Reset Pencarian
                        </button>
                    </div>

                    <!-- Accordion Fakultas -->
                    <div class="accordion accordion-lpm" id="accordionFakultas">
                        <?php 
                        $i = 0;
                        foreach ($fakultas_data as $fakultas => $prodis): 
                            $i++;
                            $collapse_id = 'collapseFak' . $i;
                        ?>
                        <div class="accordion-item border-0 mb-3 rounded-4 shadow-sm fakultas-accordion-item" style="overflow:hidden;border:1px solid #E2E8F0 !important;" data-fakultas="<?= strtolower(htmlspecialchars($fakultas)) ?>">
                            <h2 class="accordion-header">
                                <button class="accordion-button fw-bold py-3 <?= $i === 1 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapse_id ?>" style="background-color:#f8f9fc;color:var(--navy);box-shadow:none;">
                                    <div class="d-flex align-items-center w-100 justify-content-between pe-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-building text-primary"></i>
                                            <span class="fakultas-title-text"><?= htmlspecialchars($fakultas) ?></span>
                                        </div>
                                        <span class="badge rounded-pill px-3 py-2 prodi-count-badge" style="background:#EDE7F6;color:#4A148C;font-weight:700;font-size:0.8rem;">
                                            <?= count($prodis) ?> Prodi
                                        </span>
                                    </div>
                                </button>
                            </h2>
                            <div id="<?= $collapse_id ?>" class="accordion-collapse collapse <?= $i === 1 ? 'show' : '' ?>">
                                <div class="accordion-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0 align-middle table-prodi-fixed">
                                            <colgroup>
                                                <col style="width: 4%;">
                                                <col style="width: 19%;">
                                                <col style="width: 8%;">
                                                <col style="width: 16%;">
                                                <col style="width: 20%;">
                                                <col style="width: 11%;">
                                                <col style="width: 22%;">
                                            </colgroup>
                                            <thead style="background-color:#f8fafc;border-bottom:2px solid #E2E8F0;">
                                                <tr>
                                                    <th class="py-3 px-2 fw-bold text-center" style="color:#64748B;font-size:0.85rem;">#</th>
                                                    <th class="py-3 px-3 fw-bold" style="color:#475569;font-size:0.85rem;">Program Studi</th>
                                                    <th class="py-3 px-2 fw-bold text-center" style="color:#475569;font-size:0.85rem;">Strata</th>
                                                    <th class="py-3 px-2 fw-bold text-center" style="color:#475569;font-size:0.85rem;">Peringkat</th>
                                                    <th class="py-3 px-3 fw-bold" style="color:#475569;font-size:0.85rem;">Lembaga &amp; No. SK</th>
                                                    <th class="py-3 px-2 fw-bold text-center" style="color:#475569;font-size:0.85rem;">Masa Berlaku</th>
                                                    <th class="py-3 px-3 fw-bold text-center" style="color:#475569;font-size:0.85rem;">Dokumen (SK &amp; Sertifikat)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $prodi_upload_dir = __DIR__ . '/../uploads/akreditasi_prodi/';
                                                foreach ($prodis as $idx => $p): 
                                                    $raw_periodes = $data['prodi_periode_map'][(int)$p['id']] ?? [];
                                                    $valid_periodes = [];
                                                    foreach ($raw_periodes as $pr_item) {
                                                        $has_sk   = !empty($pr_item['file_sk']) && file_exists($prodi_upload_dir . $pr_item['file_sk']);
                                                        $has_cert = !empty($pr_item['file_sertifikat']) && file_exists($prodi_upload_dir . $pr_item['file_sertifikat']);
                                                        if ($has_sk || $has_cert) {
                                                            $valid_periodes[] = $pr_item;
                                                        }
                                                    }
                                                    if (empty($valid_periodes)) {
                                                        $has_legacy_sk   = !empty($p['file_sk']) && file_exists($prodi_upload_dir . $p['file_sk']);
                                                        $has_legacy_cert = !empty($p['file_sertifikat']) && file_exists($prodi_upload_dir . $p['file_sertifikat']);
                                                        if ($has_legacy_sk || $has_legacy_cert) {
                                                            $valid_periodes[] = [
                                                                'periode'         => deriveAkreditasiPeriodeFromData($p['no_sk'] ?? '', $p['file_sk'] ?? '', $p['file_sertifikat'] ?? '', $p['masa_berlaku'] ?? ''),
                                                                'peringkat'       => $p['peringkat'] ?? '',
                                                                'lembaga'         => $p['lembaga'] ?? '',
                                                                'no_sk'           => $p['no_sk'] ?? '',
                                                                'masa_berlaku'    => $p['masa_berlaku'] ?? '',
                                                                'file_sk'         => $p['file_sk'] ?? '',
                                                                'file_sertifikat' => $p['file_sertifikat'] ?? '',
                                                            ];
                                                        }
                                                    } else {
                                                        usort($valid_periodes, function($a, $b) {
                                                            return strnatcasecmp($b['periode'], $a['periode']);
                                                        });
                                                    }

                                                    $active_pr = $valid_periodes[0] ?? [
                                                        'periode'         => '',
                                                        'peringkat'       => $p['peringkat'] ?? '',
                                                        'lembaga'         => $p['lembaga'] ?? '',
                                                        'no_sk'           => $p['no_sk'] ?? '',
                                                        'masa_berlaku'    => $p['masa_berlaku'] ?? '',
                                                        'file_sk'         => $p['file_sk'] ?? '',
                                                        'file_sertifikat' => $p['file_sertifikat'] ?? '',
                                                    ];

                                                    $disp_peringkat = ($active_pr['peringkat'] ?? '') ?: ($p['peringkat'] ?? '');
                                                    $disp_lembaga   = ($active_pr['lembaga'] ?? '') ?: ($p['lembaga'] ?? '');
                                                    $disp_nosk      = ($active_pr['no_sk'] ?? '') ?: ($p['no_sk'] ?? '');
                                                    $disp_mb_raw    = ($active_pr['masa_berlaku'] ?? '') ?: ($p['masa_berlaku'] ?? '');

                                                    $berlaku = (!empty($disp_mb_raw) && $disp_mb_raw !== '0000-00-00') ? new DateTime($disp_mb_raw) : null;
                                                    $diff = $berlaku ? (int)$today->diff($berlaku)->format("%r%a") : null;
                                                    $is_expired = ($diff !== null && $diff <= 0);

                                                    $bStyle = getPeringkatBadgeStyle($disp_peringkat);
                                                    $badge_bg = $bStyle['bg'];
                                                    $badge_color = $bStyle['color'];

                                                    $active_sk_url = (!empty($active_pr['file_sk']) && file_exists($prodi_upload_dir . $active_pr['file_sk']))
                                                        ? (SITE_URL . '/uploads/akreditasi_prodi/' . htmlspecialchars($active_pr['file_sk'])) : '';
                                                    $active_cert_url = (!empty($active_pr['file_sertifikat']) && file_exists($prodi_upload_dir . $active_pr['file_sertifikat']))
                                                        ? (SITE_URL . '/uploads/akreditasi_prodi/' . htmlspecialchars($active_pr['file_sertifikat'])) : '';
                                                ?>
                                                <tr class="prodi-row" 
                                                    data-prodi="<?= strtolower(htmlspecialchars($p['program_studi'] ?? '')) ?>" 
                                                    data-fakultas="<?= strtolower(htmlspecialchars($p['fakultas'] ?? '')) ?>"
                                                    data-strata="<?= strtolower(htmlspecialchars($p['strata'] ?? '')) ?>"
                                                    data-peringkat="<?= htmlspecialchars(strtolower(trim($disp_peringkat))) ?>"
                                                    data-lembaga="<?= strtolower(htmlspecialchars($disp_lembaga)) ?>"
                                                    data-nosk="<?= strtolower(htmlspecialchars($disp_nosk)) ?>">
                                                    <td class="text-center text-muted" style="font-size:0.82rem;"><?= $idx + 1 ?></td>
                                                    <td class="px-3 py-3">
                                                        <div class="fw-bold" style="color:var(--navy);font-size:0.95rem;"><?= htmlspecialchars($p['program_studi'] ?? '') ?></div>
                                                        <div class="text-muted small"><?= htmlspecialchars($p['fakultas'] ?? '') ?></div>
                                                    </td>
                                                    <td class="px-2 py-3 text-center">
                                                        <span class="badge bg-secondary" style="font-size:0.75rem;padding:0.35rem 0.6rem;border-radius:6px;min-width:48px;display:inline-block;text-align:center;"><?= htmlspecialchars($p['strata'] ?? '') ?></span>
                                                    </td>
                                                    <td class="px-2 py-3 text-center">
                                                        <span class="badge prodi-cell-peringkat-badge" style="background:<?= $badge_bg ?>;color:<?= $badge_color ?>;font-weight:800;font-size:0.8rem;padding:0.4rem 0.75rem;border-radius:16px;min-width:96px;max-width:100%;display:inline-block;text-align:center;white-space:normal;line-height:1.3;">
                                                            <?= htmlspecialchars($disp_peringkat) ?>
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-3">
                                                        <div class="fw-bold prodi-cell-lembaga" style="font-size:0.9rem;color:#0F172A;"><?= htmlspecialchars($disp_lembaga) ?></div>
                                                        <div class="text-muted prodi-cell-nosk" style="font-size:0.75rem;word-break:break-word;"><?= htmlspecialchars($disp_nosk) ?></div>
                                                    </td>
                                                    <td class="px-2 py-3 text-center text-nowrap prodi-cell-berlaku">
                                                        <?php if ($is_expired): ?>
                                                            <span class="text-danger fw-bold" style="font-size:0.82rem;">
                                                                <i class="bi bi-x-circle me-1"></i> Kadaluarsa (<?= $berlaku->format('d M Y') ?>)
                                                            </span>
                                                        <?php elseif ($berlaku): ?>
                                                            <span class="text-success fw-medium" style="font-size:0.82rem;">
                                                                <i class="bi bi-check-circle me-1"></i> <?= $berlaku->format('d M Y') ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted" style="font-size:0.82rem;">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-3 py-3">
                                                        <div class="d-flex flex-column gap-2 w-100">
                                                            <?php if (!empty($valid_periodes)): ?>
                                                            <!-- Dropdown Periode Otomatis -->
                                                            <div class="d-flex align-items-center gap-1">
                                                                <span class="text-muted fw-bold flex-shrink-0" style="font-size:0.72rem;"><i class="bi bi-calendar3 text-primary me-1"></i>Periode:</span>
                                                                <select class="form-select form-select-sm prodi-periode-select" aria-label="Pilih periode SK dan Sertifikat" style="font-size:0.74rem;font-weight:700;border-radius:6px;border:1px solid #CBD5E1;padding:0.2rem 1.75rem 0.2rem 0.5rem;color:var(--navy);background-color:#F8FAFC;">
                                                                    <?php foreach ($valid_periodes as $v_idx => $vp):
                                                                        $vp_sk_url = (!empty($vp['file_sk']) && file_exists($prodi_upload_dir . $vp['file_sk']))
                                                                            ? (SITE_URL . '/uploads/akreditasi_prodi/' . htmlspecialchars($vp['file_sk'])) : '';
                                                                        $vp_cert_url = (!empty($vp['file_sertifikat']) && file_exists($prodi_upload_dir . $vp['file_sertifikat']))
                                                                            ? (SITE_URL . '/uploads/akreditasi_prodi/' . htmlspecialchars($vp['file_sertifikat'])) : '';
                                                                        $vp_per = ($vp['peringkat'] ?? '') ?: ($p['peringkat'] ?? '');
                                                                        $vp_lem = ($vp['lembaga'] ?? '') ?: ($p['lembaga'] ?? '');
                                                                        $vp_sk  = ($vp['no_sk'] ?? '') ?: ($p['no_sk'] ?? '');
                                                                        $vp_mb  = ($vp['masa_berlaku'] ?? '') ?: ($p['masa_berlaku'] ?? '');
                                                                        $vp_dt  = (!empty($vp_mb) && $vp_mb !== '0000-00-00') ? new DateTime($vp_mb) : null;
                                                                        $vp_diff = $vp_dt ? (int)$today->diff($vp_dt)->format("%r%a") : null;
                                                                        $vp_exp  = ($vp_diff !== null && $vp_diff <= 0);
                                                                        $vp_st   = $vp_exp ? 'expired' : ($vp_dt ? 'valid' : 'empty');
                                                                        $vp_lbl  = $vp_dt ? $vp_dt->format('d M Y') : '-';
                                                                        $vp_bs   = getPeringkatBadgeStyle($vp_per);
                                                                    ?>
                                                                    <option value="<?= $v_idx ?>"
                                                                        data-sk-url="<?= $vp_sk_url ?>"
                                                                        data-cert-url="<?= $vp_cert_url ?>"
                                                                        data-peringkat="<?= htmlspecialchars($vp_per) ?>"
                                                                        data-badge-bg="<?= $vp_bs['bg'] ?>"
                                                                        data-badge-color="<?= $vp_bs['color'] ?>"
                                                                        data-lembaga="<?= htmlspecialchars($vp_lem) ?>"
                                                                        data-nosk="<?= htmlspecialchars($vp_sk) ?>"
                                                                        data-berlaku-status="<?= $vp_st ?>"
                                                                        data-berlaku-label="<?= htmlspecialchars($vp_lbl) ?>">
                                                                        <?= htmlspecialchars($vp['periode']) ?><?= ($v_idx === 0 && count($valid_periodes) > 1) ? ' (Terbaru)' : '' ?>
                                                                    </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                            <?php endif; ?>

                                                            <!-- Berkas SK -->
                                                            <div class="prodi-sk-box d-flex align-items-center justify-content-between p-1 px-2 rounded-2 gap-2 <?= $active_sk_url ? '' : 'd-none' ?>" style="background:#EFF6FF;border:1px solid #BFDBFE;">
                                                                <span class="fw-bold text-nowrap flex-shrink-0" style="color:#1D4ED8;font-size:0.75rem;display:inline-flex;align-items:center;gap:5px;">
                                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                                                                    SK
                                                                </span>
                                                                <div class="d-flex gap-1 flex-shrink-0">
                                                                    <a href="<?= $active_sk_url ?: '#' ?>" target="_blank" class="btn btn-sm py-1 px-2 d-inline-flex align-items-center gap-1 prodi-sk-view" style="font-size:0.72rem;background:#ffffff;color:#1E40AF;border:1px solid #93C5FD;border-radius:4px;font-weight:700;text-decoration:none;" title="Buka & Lihat SK di Tab Baru">
                                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                        Lihat
                                                                    </a>
                                                                    <a href="<?= $active_sk_url ?: '#' ?>" download class="btn btn-sm py-1 px-2 d-inline-flex align-items-center gap-1 prodi-sk-dl" style="font-size:0.72rem;background:#1D4ED8;color:#ffffff;border:none;border-radius:4px;font-weight:700;text-decoration:none;" title="Unduh Berkas SK">
                                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                                                        Unduh
                                                                    </a>
                                                                </div>
                                                            </div>

                                                            <!-- Berkas Sertifikat -->
                                                            <div class="prodi-cert-box d-flex align-items-center justify-content-between p-1 px-2 rounded-2 gap-2 <?= $active_cert_url ? '' : 'd-none' ?>" style="background:#F0FDF4;border:1px solid #BBF7D0;">
                                                                <span class="fw-bold text-nowrap flex-shrink-0" style="color:#15803D;font-size:0.75rem;display:inline-flex;align-items:center;gap:5px;">
                                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>
                                                                    Sertifikat
                                                                </span>
                                                                <div class="d-flex gap-1 flex-shrink-0">
                                                                    <a href="<?= $active_cert_url ?: '#' ?>" target="_blank" class="btn btn-sm py-1 px-2 d-inline-flex align-items-center gap-1 prodi-cert-view" style="font-size:0.72rem;background:#ffffff;color:#166534;border:1px solid #86EFAC;border-radius:4px;font-weight:700;text-decoration:none;" title="Buka & Lihat Sertifikat di Tab Baru">
                                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                        Lihat
                                                                    </a>
                                                                    <a href="<?= $active_cert_url ?: '#' ?>" download class="btn btn-sm py-1 px-2 d-inline-flex align-items-center gap-1 prodi-cert-dl" style="font-size:0.72rem;background:#15803D;color:#ffffff;border:none;border-radius:4px;font-weight:700;text-decoration:none;" title="Unduh Berkas Sertifikat">
                                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                                                        Unduh
                                                                    </a>
                                                                </div>
                                                            </div>

                                                            <!-- Jika Belum Ada Dokumen -->
                                                            <?php if (empty($valid_periodes)): ?>
                                                                <span class="badge bg-light text-muted border px-2 py-1 text-center" style="font-size:0.72rem;font-weight:500;">
                                                                    Dalam Proses
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Styling Tambahan Khusus Accordion & Filter Prodi -->
                <style>
                .table-prodi-fixed {
                    table-layout: fixed;
                    width: 100%;
                    min-width: 1080px;
                }
                .table-prodi-fixed td,
                .table-prodi-fixed th {
                    vertical-align: middle;
                }
                .accordion-lpm .accordion-button {
                    font-weight: 700;
                    color: var(--navy);
                    transition: all 0.2s ease;
                }
                .accordion-lpm .accordion-button:not(.collapsed) {
                    background-color: #f1f5f9 !important;
                    color: var(--navy);
                }
                .accordion-lpm .accordion-button:focus {
                    box-shadow: none;
                }
                .btn-filter {
                    background: #ffffff;
                    border: 1px solid #CBD5E1;
                    color: #475569;
                    border-radius: 20px;
                    padding: 0.35rem 0.85rem;
                    font-size: 0.8rem;
                    font-weight: 600;
                    transition: all 0.15s ease;
                    cursor: pointer;
                }
                .btn-filter:hover {
                    background: #F1F5F9;
                    border-color: #94A3B8;
                    color: #0F172A;
                }
                .btn-filter.active {
                    background: var(--navy) !important;
                    border-color: var(--navy) !important;
                    color: #ffffff !important;
                    box-shadow: 0 2px 6px rgba(10,25,47,0.25);
                }

                @keyframes pullUpAnim {
                    0% {
                        opacity: 0;
                        transform: translateY(28px);
                    }
                    100% {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
                .fakultas-accordion-item {
                    transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
                }
                .fakultas-accordion-item.item-pulled-up {
                    animation: pullUpAnim 0.4s cubic-bezier(0.16, 1, 0.3, 1) both;
                }
                </style>

                <!-- JavaScript Interaktif untuk Search Bar & Filter Prodi -->
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    if (window.akreditasiProdiFilterInitialized) return;
                    window.akreditasiProdiFilterInitialized = true;

                    const searchInput = document.getElementById('prodiSearchInput');
                    const clearSearchBtn = document.getElementById('prodiClearSearch');
                    const resetSearchBtn = document.getElementById('btnResetSearch');
                    const filterButtons = document.querySelectorAll('.btn-filter');
                    const counterBadge = document.getElementById('prodiCounterBadge');
                    const toggleAllBtn = document.getElementById('btnToggleAllAccordions');
                    const toggleAllText = document.getElementById('toggleAllText');
                    const noResultsAlert = document.getElementById('noProdiFoundAlert');
                    const fakultasItems = document.querySelectorAll('.fakultas-accordion-item');

                    const totalProdiRows = document.querySelectorAll('.prodi-row').length;
                    let currentFilter = 'all';
                    let areAllExpanded = false;

                    function applyFilterAndSearch(triggerSource) {
                        if (!searchInput) return;
                        const query = searchInput.value.toLowerCase().trim();
                        
                        // Tampilkan/sembunyikan tombol clear
                        if (clearSearchBtn) {
                            if (query.length > 0) {
                                clearSearchBtn.classList.remove('d-none');
                            } else {
                                clearSearchBtn.classList.add('d-none');
                            }
                        }

                        let totalVisibleProdi = 0;
                        let visibleIdx = 0;

                        fakultasItems.forEach(function(item) {
                            const rows = item.querySelectorAll('.prodi-row');
                            let visibleInFakultas = 0;

                            rows.forEach(function(row) {
                                const prodiName = row.getAttribute('data-prodi') || '';
                                const fakultasName = row.getAttribute('data-fakultas') || '';
                                const strata = row.getAttribute('data-strata') || '';
                                const peringkat = row.getAttribute('data-peringkat') || '';
                                const lembaga = row.getAttribute('data-lembaga') || '';
                                const nosk = row.getAttribute('data-nosk') || '';

                                // Cek query pencarian
                                const matchSearch = (query === '') || 
                                    prodiName.includes(query) || 
                                    fakultasName.includes(query) || 
                                    strata.includes(query) || 
                                    peringkat.includes(query) || 
                                    lembaga.includes(query) || 
                                    nosk.includes(query);

                                // Cek filter cepat
                                let matchFilter = false;
                                if (currentFilter === 'all') {
                                    matchFilter = true;
                                } else if (currentFilter === 's1') {
                                    matchFilter = strata.includes('s1') || strata.includes('sarjana');
                                } else if (currentFilter === 's2') {
                                    matchFilter = strata.includes('s2') || strata.includes('magister');
                                } else if (currentFilter === 's3') {
                                    matchFilter = strata.includes('s3') || strata.includes('doktor');
                                } else if (currentFilter === 'profesi') {
                                    matchFilter = strata.includes('profesi');
                                } else {
                                    matchFilter = peringkat.trim() === currentFilter;
                                }

                                if (matchSearch && matchFilter) {
                                    row.style.display = '';
                                    visibleInFakultas++;
                                } else {
                                    row.style.display = 'none';
                                }
                            });

                            // Update badge jumlah prodi di header fakultas
                            const countBadge = item.querySelector('.prodi-count-badge');
                            if (countBadge) {
                                countBadge.textContent = visibleInFakultas + ' Prodi';
                            }

                            const collapseEl = item.querySelector('.accordion-collapse');

                            if (visibleInFakultas > 0) {
                                item.style.display = '';
                                totalVisibleProdi += visibleInFakultas;

                                // Animasi ditarik ke atas (pull up animation)
                                if (triggerSource === 'chip' || triggerSource === 'search') {
                                    item.classList.remove('item-pulled-up');
                                    void item.offsetWidth; // trigger reflow
                                    item.style.animationDelay = (visibleIdx * 0.04) + 's';
                                    item.classList.add('item-pulled-up');
                                }
                                visibleIdx++;

                                // Jika sedang melakukan pencarian atau filter aktif, buka accordion yang memiliki hasil
                                if (query.length > 0 || currentFilter !== 'all') {
                                    if (collapseEl && !collapseEl.classList.contains('show') && typeof bootstrap !== 'undefined') {
                                        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
                                        bsCollapse.show();
                                    }
                                }
                            } else {
                                item.style.display = 'none';
                                item.classList.remove('item-pulled-up');
                            }
                        });

                        // Update badge total
                        if (counterBadge) {
                            counterBadge.textContent = 'Menampilkan ' + totalVisibleProdi + ' dari ' + totalProdiRows + ' Prodi';
                        }

                        // Tampilkan/sembunyikan alert jika tidak ada hasil
                        if (noResultsAlert) {
                            if (totalVisibleProdi === 0) {
                                noResultsAlert.classList.remove('d-none');
                            } else {
                                noResultsAlert.classList.add('d-none');
                            }
                        }

                        // Jika filter chip diklik, tarik scroll layar ke atas daftar hasil dengan animasi halus
                        if (triggerSource === 'chip') {
                            const targetHeader = document.getElementById('accordionFakultas');
                            if (targetHeader) {
                                const navOffset = 90;
                                const elemPos = targetHeader.getBoundingClientRect().top;
                                const offsetPos = elemPos + window.pageYOffset - navOffset;
                                window.scrollTo({
                                    top: offsetPos,
                                    behavior: 'smooth'
                                });
                            }
                        }
                    }

                    // Event listener search input
                    if (searchInput) {
                        searchInput.addEventListener('input', function() {
                            applyFilterAndSearch('search');
                        });
                    }

                    // Tombol clear search
                    if (clearSearchBtn) {
                        clearSearchBtn.addEventListener('click', function() {
                            searchInput.value = '';
                            applyFilterAndSearch('search');
                            searchInput.focus();
                        });
                    }

                    // Tombol reset search di alert
                    if (resetSearchBtn) {
                        resetSearchBtn.addEventListener('click', function() {
                            if (searchInput) searchInput.value = '';
                            currentFilter = 'all';
                            filterButtons.forEach(btn => btn.classList.remove('active'));
                            const defaultFilterBtn = document.querySelector('.btn-filter[data-filter="all"]');
                            if (defaultFilterBtn) defaultFilterBtn.classList.add('active');
                            applyFilterAndSearch('chip');
                        });
                    }

                    // Event filter chips
                    filterButtons.forEach(function(btn) {
                        btn.addEventListener('click', function() {
                            filterButtons.forEach(b => b.classList.remove('active'));
                            btn.classList.add('active');
                            currentFilter = btn.getAttribute('data-filter') || 'all';
                            applyFilterAndSearch('chip');
                        });
                    });

                    // Tombol buka/tutup semua accordion
                    if (toggleAllBtn) {
                        toggleAllBtn.addEventListener('click', function() {
                            areAllExpanded = !areAllExpanded;
                            fakultasItems.forEach(function(item) {
                                if (item.style.display !== 'none') {
                                    const collapseEl = item.querySelector('.accordion-collapse');
                                    if (collapseEl && typeof bootstrap !== 'undefined') {
                                        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
                                        if (areAllExpanded) {
                                            bsCollapse.show();
                                        } else {
                                            bsCollapse.hide();
                                        }
                                    }
                                }
                            });
                            if (toggleAllText) toggleAllText.textContent = areAllExpanded ? 'Tutup Semua' : 'Buka Semua';
                            const icon = toggleAllBtn.querySelector('i');
                            if (icon) {
                                icon.className = areAllExpanded ? 'bi bi-arrows-collapse me-1' : 'bi bi-arrows-expand me-1';
                            }
                        });
                    }
                    // Delegated handler untuk dropdown periode SK & Sertifikat Prodi
                    document.addEventListener('change', function(e) {
                        const sel = e.target.closest('.prodi-periode-select');
                        if (!sel) return;
                        const opt = sel.options[sel.selectedIndex];
                        const row = sel.closest('tr.prodi-row');
                        if (!opt || !row) return;

                        const skUrl    = opt.getAttribute('data-sk-url') || '';
                        const certUrl  = opt.getAttribute('data-cert-url') || '';
                        const per      = opt.getAttribute('data-peringkat') || '';
                        const bBg      = opt.getAttribute('data-badge-bg') || '#F1F5F9';
                        const bColor   = opt.getAttribute('data-badge-color') || '#334155';
                        const lembaga  = opt.getAttribute('data-lembaga') || '';
                        const nosk     = opt.getAttribute('data-nosk') || '';
                        const bStatus  = opt.getAttribute('data-berlaku-status') || 'empty';
                        const bLabel   = opt.getAttribute('data-berlaku-label') || '-';

                        const skBox = row.querySelector('.prodi-sk-box');
                        if (skBox) {
                            if (skUrl) {
                                skBox.classList.remove('d-none');
                                const sv = skBox.querySelector('.prodi-sk-view');
                                const sd = skBox.querySelector('.prodi-sk-dl');
                                if (sv) sv.href = skUrl;
                                if (sd) sd.href = skUrl;
                            } else {
                                skBox.classList.add('d-none');
                            }
                        }

                        const certBox = row.querySelector('.prodi-cert-box');
                        if (certBox) {
                            if (certUrl) {
                                certBox.classList.remove('d-none');
                                const cv = certBox.querySelector('.prodi-cert-view');
                                const cd = certBox.querySelector('.prodi-cert-dl');
                                if (cv) cv.href = certUrl;
                                if (cd) cd.href = certUrl;
                            } else {
                                certBox.classList.add('d-none');
                            }
                        }

                        const pBadge = row.querySelector('.prodi-cell-peringkat-badge');
                        if (pBadge && per) {
                            pBadge.textContent = per;
                            pBadge.style.background = bBg;
                            pBadge.style.color = bColor;
                        }

                        const lEl = row.querySelector('.prodi-cell-lembaga');
                        if (lEl && lembaga) lEl.textContent = lembaga;
                        const skEl = row.querySelector('.prodi-cell-nosk');
                        if (skEl && nosk) skEl.textContent = nosk;

                        const bCell = row.querySelector('.prodi-cell-berlaku');
                        if (bCell) {
                            bCell.textContent = '';
                            const span = document.createElement('span');
                            span.style.fontSize = '0.82rem';
                            if (bStatus === 'expired') {
                                span.className = 'text-danger fw-bold';
                                span.innerHTML = '<i class="bi bi-x-circle me-1"></i> Kadaluarsa (' + bLabel + ')';
                            } else if (bStatus === 'valid') {
                                span.className = 'text-success fw-medium';
                                span.innerHTML = '<i class="bi bi-check-circle me-1"></i> ' + bLabel;
                            } else {
                                span.className = 'text-muted';
                                span.textContent = '-';
                            }
                            bCell.appendChild(span);
                        }
                    });
                });
                </script>
            </section>
            <?php
            break;

        case 'akreditasi_dokumen':
            // Bagian "Unduh Dokumen & Sertifikat Akreditasi Institusi" dihapus sesuai permintaan ("unduh dokumen & sertifikat hapus, di atas sudah ada")
            break;

        case 'akreditasi_faq':
            ?>
            <!-- FAQ AKREDITASI (Dialihkan ke Menu FAQ Terpadu) -->
            <section class="py-5" style="background:#F8FAFC;border-top:1px solid var(--border);<?= $bg ?><?= $tc ?>">
                <div class="container">
                    <div class="card p-4 p-md-5 border-0 rounded-4 text-center position-relative overflow-hidden shadow-sm" style="background:linear-gradient(135deg, #0A192F 0%, #1E3A8A 100%);color:#fff;">
                        <div style="max-width:680px;margin:0 auto;position:relative;z-index:2;">
                            <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:52px;height:52px;background:rgba(255,255,255,0.1);border-radius:50%;color:#FFD54F;font-size:1.5rem;">
                                <i class="bi bi-question-circle-fill"></i>
                            </div>
                            <h3 class="fw-bold mb-2 text-white" style="font-family:var(--font-heading);">Punya Pertanyaan Seputar Akreditasi?</h3>
                            <p class="text-white-50 mb-4" style="line-height:1.7;font-size:0.95rem;">
                                Seluruh informasi tanya jawab resmi seputar akreditasi institusi, akreditasi program studi LAM &amp; BAN-PT, serta tata cara legalisir dokumen kini telah dipindahkan dan terpusat di menu <strong>Tanya Jawab (FAQ) Mutu</strong>.
                            </p>
                            <div class="d-flex justify-content-center gap-3 flex-wrap">
                                <a href="<?= SITE_URL ?>/faq.php?kategori=Akreditasi#faq-section" class="btn btn-warning fw-bold px-4 py-2 rounded-pill text-dark shadow-sm">
                                    <i class="bi bi-patch-question-fill me-1"></i> Buka FAQ Akreditasi &rarr;
                                </a>
                                <a href="<?= SITE_URL ?>/layanan.php" class="btn btn-outline-light px-4 py-2 rounded-pill">
                                    <i class="bi bi-headset me-1"></i> Hubungi Layanan LPM
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;
    }
}

/**
 * Render semua modal akreditasi (modal institusi & modal berkas LAM)
 */
function renderAkreditasiModals() {
    $data = getAkreditasiData();
    $akred_file = $data['akred_file'];
    $lembaga_list = $data['lembaga_list'];
    $lembaga_dokumen_map = $data['lembaga_dokumen_map'];

    $file_sertifikat_institusi = '2023_Sertifikat_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf';
    if (!empty($akred_file) && file_exists(__DIR__ . '/../uploads/akreditasi/' . $akred_file)) {
        $file_sertifikat_institusi = $akred_file;
    }
    $file_sk_institusi = '2023_SK_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf';
    $sk_setting = getPengaturan('akred_institusi_sk_file', '');
    if (!empty($sk_setting) && file_exists(__DIR__ . '/../uploads/akreditasi/' . $sk_setting)) {
        $file_sk_institusi = $sk_setting;
    }
    $inst_upload_dir = __DIR__ . '/../uploads/akreditasi/';
    $valid_inst_periodes = [];
    foreach (($data['institusi_periode_list'] ?? []) as $ip) {
        $has_sk   = !empty($ip['file_sk']) && file_exists($inst_upload_dir . $ip['file_sk']);
        $has_cert = !empty($ip['file_sertifikat']) && file_exists($inst_upload_dir . $ip['file_sertifikat']);
        if ($has_sk || $has_cert) {
            $valid_inst_periodes[] = $ip;
        }
    }

    $active_inst_pr = $valid_inst_periodes[0] ?? [
        'periode'         => deriveAkreditasiPeriodeFromData(getPengaturan('akred_institusi_sk', ''), '', $akred_file, ''),
        'peringkat'       => $data['akred_peringkat'] ?? 'UNGGUL',
        'no_sk'           => getPengaturan('akred_institusi_sk', ''),
        'file_sk'         => $file_sk_institusi,
        'file_sertifikat' => $file_sertifikat_institusi,
    ];
    $disp_cert_file = (!empty($active_inst_pr['file_sertifikat']) && file_exists($inst_upload_dir . $active_inst_pr['file_sertifikat']))
        ? $active_inst_pr['file_sertifikat'] : $file_sertifikat_institusi;
    $disp_sk_file = (!empty($active_inst_pr['file_sk']) && file_exists($inst_upload_dir . $active_inst_pr['file_sk']))
        ? $active_inst_pr['file_sk'] : $file_sk_institusi;
    ?>
    <!-- MODAL BERKAS AKREDITASI INSTITUSI (SK & SERTIFIKAT) -->
    <div class="modal fade" id="modalDokumenInstitusi" tabindex="-1" aria-labelledby="modalDokumenInstitusiLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius:var(--radius-lg);overflow:hidden;border:none;box-shadow:0 20px 40px rgba(10,25,47,0.2);">
                <div class="modal-header text-white" style="background:linear-gradient(135deg, var(--navy), #132D54);padding:1.25rem 1.75rem;">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:36px;height:36px;border-radius:50%;background:#FFD54F;display:flex;align-items:center;justify-content:center;color:#0A192F;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="20" height="20">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" id="modalDokumenInstitusiLabel">Dokumen Akreditasi Institusi UNIKA</h5>
                            <small style="color:rgba(255,255,255,0.75);">Arsip Surat Keputusan (SK) &amp; Sertifikat Resmi BAN-PT per Periode</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" style="background:#F8FAFC;">
                    <?php if (!empty($valid_inst_periodes)): ?>
                    <div class="p-3 bg-white rounded-3 border shadow-sm mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <label class="fw-bold small text-navy mb-0">
                            <i class="bi bi-calendar-range text-primary me-1"></i> Pilih Periode Akreditasi:
                        </label>
                        <select class="form-select form-select-sm inst-periode-select" data-sync-group="inst" style="max-width:260px;font-weight:700;border:1.5px solid var(--navy);border-radius:8px;color:var(--navy);">
                            <?php foreach ($valid_inst_periodes as $ip_idx => $ip):
                                $ip_sk_url   = (!empty($ip['file_sk']) && file_exists($inst_upload_dir . $ip['file_sk'])) ? (SITE_URL . '/uploads/akreditasi/' . htmlspecialchars($ip['file_sk'])) : '';
                                $ip_cert_url = (!empty($ip['file_sertifikat']) && file_exists($inst_upload_dir . $ip['file_sertifikat'])) ? (SITE_URL . '/uploads/akreditasi/' . htmlspecialchars($ip['file_sertifikat'])) : '';
                            ?>
                            <option value="<?= $ip_idx ?>"
                                data-periode="<?= htmlspecialchars($ip['periode']) ?>"
                                data-peringkat="<?= htmlspecialchars($ip['peringkat'] ?: 'UNGGUL') ?>"
                                data-nosk="<?= htmlspecialchars($ip['no_sk'] ?? '') ?>"
                                data-sk-url="<?= $ip_sk_url ?>"
                                data-sk-name="<?= htmlspecialchars($ip['file_sk'] ?? '') ?>"
                                data-cert-url="<?= $ip_cert_url ?>"
                                data-cert-name="<?= htmlspecialchars($ip['file_sertifikat'] ?? '') ?>">
                                Periode <?= htmlspecialchars($ip['periode']) ?><?= $ip_idx === 0 ? ' (Terbaru)' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <p class="text-muted small mb-3">
                        Berikut adalah dokumen resmi Surat Keputusan (SK) dan Sertifikat Akreditasi Perguruan Tinggi Universitas Katolik Soegijapranata yang dapat langsung dilihat atau diunduh:
                    </p>

                    <div class="vstack gap-3">
                        <!-- Dokumen 1: Sertifikat -->
                        <div class="card p-3 border shadow-sm" id="instModalCertCard" style="border-radius:var(--radius-md);background:#ffffff;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width:48px;height:48px;border-radius:10px;background:#FFF9C4;display:flex;align-items:center;justify-content:center;color:#F57F17;font-weight:800;font-size:1.3rem;">
                                        <i class="bi bi-award"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="color:var(--navy);font-size:1rem;" id="instModalCertTitle">
                                            Sertifikat Akreditasi Institusi (<?= htmlspecialchars($active_inst_pr['peringkat'] ?: 'Unggul') ?>)
                                        </div>
                                        <div class="text-muted small" id="instModalCertName">
                                            <?= htmlspecialchars($disp_cert_file) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= htmlspecialchars($disp_cert_file) ?>" target="_blank" id="instModalCertView" class="btn btn-sm btn-outline-primary fw-semibold px-3 py-2" style="border-radius:20px;">
                                        <i class="bi bi-eye me-1"></i> Lihat Dokumen
                                    </a>
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= htmlspecialchars($disp_cert_file) ?>" download id="instModalCertDl" class="btn btn-sm fw-bold px-3 py-2" style="background:#FFD54F;color:#0A192F;border-radius:20px;border:none;">
                                        <i class="bi bi-download me-1"></i> Unduh
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Dokumen 2: SK -->
                        <div class="card p-3 border shadow-sm" id="instModalSkCard" style="border-radius:var(--radius-md);background:#ffffff;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width:48px;height:48px;border-radius:10px;background:#E3F2FD;display:flex;align-items:center;justify-content:center;color:#1565C0;font-weight:800;font-size:1.3rem;">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="color:var(--navy);font-size:1rem;" id="instModalSkTitle">
                                            Surat Keputusan (SK) Akreditasi Institusi
                                        </div>
                                        <div class="text-muted small" id="instModalSkName">
                                            <?= htmlspecialchars($disp_sk_file) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= htmlspecialchars($disp_sk_file) ?>" target="_blank" id="instModalSkView" class="btn btn-sm btn-outline-primary fw-semibold px-3 py-2" style="border-radius:20px;">
                                        <i class="bi bi-eye me-1"></i> Lihat Dokumen
                                    </a>
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= htmlspecialchars($disp_sk_file) ?>" download id="instModalSkDl" class="btn btn-sm fw-bold px-3 py-2" style="background:#FFD54F;color:#0A192F;border-radius:20px;border:none;">
                                        <i class="bi bi-download me-1"></i> Unduh
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                document.addEventListener('change', function(e) {
                    const sel = e.target.closest('.inst-periode-select');
                    if (!sel) return;
                    const val = sel.value;
                    document.querySelectorAll('.inst-periode-select').forEach(function(other) {
                        if (other !== sel) other.value = val;
                    });
                    const opt = sel.options[sel.selectedIndex];
                    if (!opt) return;

                    const per      = opt.getAttribute('data-peringkat') || 'Unggul';
                    const certUrl  = opt.getAttribute('data-cert-url') || '';
                    const certName = opt.getAttribute('data-cert-name') || '';
                    const skUrl    = opt.getAttribute('data-sk-url') || '';
                    const skName   = opt.getAttribute('data-sk-name') || '';

                    const certCard = document.getElementById('instModalCertCard');
                    if (certCard) {
                        if (certUrl) {
                            certCard.classList.remove('d-none');
                            const t = document.getElementById('instModalCertTitle');
                            const n = document.getElementById('instModalCertName');
                            const v = document.getElementById('instModalCertView');
                            const d = document.getElementById('instModalCertDl');
                            if (t) t.textContent = 'Sertifikat Akreditasi Institusi (' + per + ')';
                            if (n) n.textContent = certName;
                            if (v) v.href = certUrl;
                            if (d) d.href = certUrl;
                        } else {
                            certCard.classList.add('d-none');
                        }
                    }

                    const skCard = document.getElementById('instModalSkCard');
                    if (skCard) {
                        if (skUrl) {
                            skCard.classList.remove('d-none');
                            const n = document.getElementById('instModalSkName');
                            const v = document.getElementById('instModalSkView');
                            const d = document.getElementById('instModalSkDl');
                            if (n) n.textContent = skName;
                            if (v) v.href = skUrl;
                            if (d) d.href = skUrl;
                        } else {
                            skCard.classList.add('d-none');
                        }
                    }
                });
                </script>
                <div class="modal-footer d-flex justify-content-between align-items-center" style="background:#ffffff;border-top:1px solid var(--border);padding:1rem 1.5rem;">
                    <span class="text-muted small">
                        <i class="bi bi-shield-check text-success me-1"></i> File terverifikasi dan disimpan di server lokal LPM
                    </span>
                    <button type="button" class="btn btn-sm btn-secondary px-4 py-2" data-bs-dismiss="modal" style="border-radius:20px;">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL BERKAS MASING-MASING LEMBAGA AKREDITASI -->
    <?php foreach ($lembaga_list as $lem): 
        $l_docs = $lembaga_dokumen_map[$lem['id']] ?? [];
        if (empty($l_docs)) continue;
        $lem_warna = !empty($lem['warna']) ? $lem['warna'] : '#1E3A8A';
    ?>
    <div class="modal fade" id="modalLembaga<?= $lem['id'] ?>" tabindex="-1" aria-labelledby="modalLembagaLabel<?= $lem['id'] ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius:var(--radius-lg);overflow:hidden;border:none;box-shadow:0 20px 40px rgba(10,25,47,0.2);">
                <div class="modal-header text-white" style="background:linear-gradient(135deg, <?= htmlspecialchars($lem_warna) ?>, #0A192F);padding:1.25rem 1.75rem;">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:40px;height:40px;border-radius:10px;background:#fff;display:flex;align-items:center;justify-content:center;color:<?= htmlspecialchars($lem_warna) ?>;font-weight:900;font-size:0.9rem;">
                            <?= htmlspecialchars($lem['kode']) ?>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" id="modalLembagaLabel<?= $lem['id'] ?>">Daftar Berkas &amp; Dokumen <?= htmlspecialchars($lem['kode']) ?></h5>
                            <small style="color:rgba(255,255,255,0.8);"><?= htmlspecialchars($lem['nama'] ?? '') ?></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" style="background:#F8FAFC;">
                    <p class="text-muted small mb-3">
                        Berikut adalah dokumen instrumen, panduan, dan format resmi dari <?= htmlspecialchars($lem['kode']) ?>. Anda dapat melihat pratinjau di browser atau mengunduh berkas langsung:
                    </p>
                    <div class="vstack gap-2">
                        <?php foreach ($l_docs as $didx => $doc): 
                            $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                            $icon_bg = ($ext === 'pdf') ? '#FFEBEE' : '#E3F2FD';
                            $icon_color = ($ext === 'pdf') ? '#C62828' : '#1565C0';
                            $icon_class = ($ext === 'pdf') ? 'bi bi-file-earmark-pdf' : 'bi bi-file-earmark-word';
                        ?>
                        <div class="card p-3 border shadow-sm" style="border-radius:var(--radius-md);background:#ffffff;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width:42px;height:42px;border-radius:8px;background:<?= $icon_bg ?>;display:flex;align-items:center;justify-content:center;color:<?= $icon_color ?>;font-size:1.2rem;">
                                        <i class="<?= $icon_class ?>"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="color:var(--navy);font-size:0.92rem;">
                                            <?= htmlspecialchars($doc['nama_dokumen']) ?>
                                        </div>
                                        <div class="text-muted small">
                                            <?= strtoupper($ext) ?> &bull; <?= htmlspecialchars($doc['ukuran_file']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary fw-semibold px-3 py-1 d-inline-flex align-items-center gap-1" style="border-radius:20px;font-size:0.8rem;">
                                        <i class="bi bi-eye"></i> Lihat
                                    </a>
                                    <a href="<?= SITE_URL ?>/uploads/akreditasi/<?= htmlspecialchars($doc['file_path']) ?>" download class="btn btn-sm fw-bold px-3 py-1 d-inline-flex align-items-center gap-1" style="background:<?= htmlspecialchars($lem_warna) ?>;color:#fff;border-radius:20px;font-size:0.8rem;border:none;text-decoration:none;">
                                        <i class="bi bi-download"></i> Unduh
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer" style="background:#ffffff;border-top:1px solid var(--border);padding:0.75rem 1.5rem;">
                    <button type="button" class="btn btn-sm btn-secondary px-4 py-2" data-bs-dismiss="modal" style="border-radius:20px;">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach;
}
