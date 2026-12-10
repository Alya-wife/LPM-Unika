<?php
/**
 * Modular SPMI Sections Renderer
 * Digunakan bersama oleh spmi.php (halaman publik) dan admin/builder-preview.php (visual builder)
 */
require_once __DIR__ . '/../config/database.php';

function getSpmiData($kategori_filter = '', $tahun_filter = '') {
    static $cache = [];
    $cache_key = 'kat_' . $kategori_filter . '_th_' . $tahun_filter;
    if (isset($cache[$cache_key])) return $cache[$cache_key];

    $db = getDB();
    $data = [];

    $data['spmi_intro_text'] = getPengaturan('spmi_intro_text', "Sistem Penjaminan Mutu Internal (SPMI) merupakan suatu sistem yang dikembangkan dan dilaksanakan secara mandiri oleh perguruan tinggi untuk menjamin dan meningkatkan mutu penyelenggaraan pendidikan tinggi secara terencana, sistematis, dan berkelanjutan.\n\nSPMI dilaksanakan melalui siklus PPEPP yang meliputi Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan Standar Pendidikan Tinggi. Siklus ini menjadi landasan bagi seluruh unit kerja, fakultas, dan program studi dalam memastikan bahwa penyelenggaraan pendidikan tinggi telah memenuhi standar yang ditetapkan serta terus ditingkatkan sesuai dengan perkembangan dan kebutuhan institusi.\n\nMelalui penerapan SPMI, Universitas Katolik Soegijapranata membangun komitmen bersama untuk mewujudkan tata kelola perguruan tinggi yang bermutu, akuntabel, dan berorientasi pada perbaikan berkelanjutan.");

    // Dokumen Mutu
    $categories_dokumen_table = [];
    try {
        $categories_dokumen_table = $db->query("SELECT nama_kategori FROM kategori_dokumen ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {}
    $categories_in_db = $db->query("SELECT DISTINCT kategori FROM dokumen")->fetchAll(PDO::FETCH_COLUMN);
    $data['allowed_kategori'] = array_values(array_unique(array_filter(array_merge($categories_dokumen_table, $categories_in_db))));

    // Cek apakah kolom tanggal_rilis tersedia di tabel dokumen
    static $has_tanggal_rilis = null;
    if ($has_tanggal_rilis === null) {
        try {
            $check_col = $db->query("SHOW COLUMNS FROM dokumen LIKE 'tanggal_rilis'")->fetch();
            $has_tanggal_rilis = !empty($check_col);
        } catch (Exception $e) {
            $has_tanggal_rilis = false;
        }
    }
    $dateExpr = $has_tanggal_rilis ? "COALESCE(tanggal_rilis, created_at)" : "created_at";

    // Ambil daftar tahun unik dari dokumen (berdasarkan tanggal_rilis resmi atau created_at)
    $tahun_list = [];
    try {
        $tahun_list = $db->query("SELECT DISTINCT YEAR($dateExpr) as th FROM dokumen WHERE $dateExpr IS NOT NULL ORDER BY th DESC")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {}
    $data['tahun_list'] = array_values(array_filter($tahun_list));

    $sql = "SELECT * FROM dokumen WHERE 1=1";
    $params = [];
    if ($kategori_filter && in_array($kategori_filter, $data['allowed_kategori'])) {
        $sql .= " AND (kategori = ? OR kategori LIKE ?)";
        $params[] = $kategori_filter;
        $params[] = "%$kategori_filter%";
    }
    if ($tahun_filter !== '' && is_numeric($tahun_filter)) {
        $sql .= " AND YEAR($dateExpr) = ?";
        $params[] = (int)$tahun_filter;
    }
    $sql .= " ORDER BY $dateExpr DESC, id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $dokumen_all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['dokumen_all'] = $dokumen_all;

    $dokumen_grouped = [];
    foreach ($dokumen_all as $d) {
        $dokumen_grouped[$d['kategori']][] = $d;
    }
    $data['dokumen_grouped'] = $dokumen_grouped;

    // Hasil SPMI Kemendikti Saintek
    try {
        $data['list_spmi_kemendikti'] = $db->query("SELECT * FROM spmi_kemendikti WHERE is_published = 1 ORDER BY tahun DESC, urutan ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $data['list_spmi_kemendikti'] = [];
    }

    $cache[$cache_key] = $data;
    return $data;
}

function renderSpmiSection($type, $block = [], $is_builder = false, $kategori_filter = '', $tahun_filter = '') {
    $data = getSpmiData($kategori_filter, $tahun_filter);
    $bg   = !empty($block['bg_color']) ? "background-color: {$block['bg_color']} !important;" : "";
    $tc   = !empty($block['text_color']) ? "color: {$block['text_color']} !important;" : "";

    switch ($type) {
        case 'spmi_pengantar':
            $spmi_badge    = getPengaturan('spmi_intro_badge', $block['badge'] ?? 'Pengantar Mutu');
            $spmi_title    = getPengaturan('spmi_intro_title', $block['title'] ?? 'Mengenal SPMI di Universitas Katolik Soegijapranata');
            if ($spmi_title === 'Mengenal SPMI di UNIKA') {
                $spmi_title = 'Mengenal SPMI di Universitas Katolik Soegijapranata';
            }
            $raw_intro     = $data['spmi_intro_text'];
            $intro_paras   = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $raw_intro))));
            $spmi_quote    = getPengaturan('spmi_intro_quote', 'SPMI bukan sekadar kewajiban memenuhi standar, melainkan komitmen bersama untuk membangun budaya mutu dan mewujudkan keunggulan institusi secara berkelanjutan.');
            $tujuan_title  = getPengaturan('spmi_tujuan_title', 'Tujuan Pokok SPMI');
            $tujuan_intro  = getPengaturan('spmi_tujuan_intro', 'Tujuan pokok SPMI meliputi:');
            $tujuan_items  = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", getPengaturan('spmi_tujuan_items', "Menjamin pemenuhan standar mutu, yaitu memastikan seluruh penyelenggaraan pendidikan tinggi, baik akademik maupun nonakademik, dilaksanakan sesuai standar yang telah ditetapkan.\nMeningkatkan mutu secara berkelanjutan, melalui pelaksanaan siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan).\nMembangun budaya mutu, dengan menumbuhkan kesadaran dan tanggung jawab seluruh sivitas akademika serta unit kerja terhadap mutu.\nMendorong pencapaian visi dan misi perguruan tinggi, melalui penyelenggaraan tridharma perguruan tinggi dan tata kelola institusi yang bermutu.\nMempersiapkan perguruan tinggi menghadapi akreditasi, melalui pengelolaan mutu yang sistematis, terdokumentasi, dan berbasis bukti."))))));
            $reg_title     = getPengaturan('spmi_regulasi_title', 'Landasan Regulasi');
            $reg_items     = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", getPengaturan('spmi_regulasi_items', "Undang-Undang Nomor 12 Tahun 2012 tentang Pendidikan Tinggi.\nPeraturan Menteri Pendidikan Tinggi, Sains, dan Teknologi Nomor 39 Tahun 2025 tentang Penjaminan Mutu Pendidikan Tinggi sebagaimana telah diubah dengan Permendiktisaintek Nomor 10 Tahun 2026."))))));
            $reg_closing   = getPengaturan('spmi_regulasi_closing', 'Melalui landasan regulasi tersebut, Universitas mengembangkan SPMI berdasarkan siklus PPEPP dengan memperhatikan Standar Nasional Pendidikan Tinggi dan standar pendidikan tinggi yang ditetapkan oleh Universitas sesuai visi, misi, dan karakteristik institusi.');
            ?>
            <section class="py-5" style="background:#ffffff;border-bottom:1px solid var(--border);<?= $bg ?><?= $tc ?>">
                <div class="container">
                    <div class="max-w-950 mx-auto">
                        <span class="section-tag mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                            </svg>
                            <?= htmlspecialchars($spmi_badge) ?>
                        </span>
                        <h2 class="section-title mb-3"><?= htmlspecialchars($spmi_title) ?></h2>

                        <?php foreach ($intro_paras as $p_txt): ?>
                        <p style="color:var(--text-main);line-height:1.85;font-size:0.98rem;margin-bottom:1rem;">
                            <?= nl2br(htmlspecialchars($p_txt)) ?>
                        </p>
                        <?php endforeach; ?>

                        <?php if ($spmi_quote !== ''): ?>
                        <div class="p-3 px-4 rounded-3 mb-4" style="background:#FAF5FF;border:1px solid #E9D5FF;border-left:4px solid var(--purple);color:#3B0764;font-weight:600;font-size:0.94rem;line-height:1.65;">
                            <?= nl2br(htmlspecialchars($spmi_quote)) ?>
                        </div>
                        <?php endif; ?>

                        <div class="row g-4 mt-1">
                            <div class="col-lg-7">
                                <div class="p-4 h-100" style="background:var(--bg-main);border-radius:var(--radius-md);border:1px solid var(--border);border-left:4px solid var(--purple);">
                                    <div style="font-family:var(--font-heading);font-weight:800;color:var(--navy);font-size:1.05rem;margin-bottom:0.45rem;">
                                        <?= htmlspecialchars($tujuan_title) ?>
                                    </div>
                                    <?php if ($tujuan_intro !== ''): ?>
                                    <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:0.75rem;"><?= htmlspecialchars($tujuan_intro) ?></p>
                                    <?php endif; ?>
                                    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:0.65rem;">
                                        <?php foreach ($tujuan_items as $idx_t => $item_t): ?>
                                        <li style="display:flex;align-items:flex-start;gap:10px;font-size:0.87rem;color:var(--text-main);line-height:1.6;">
                                            <span style="width:22px;height:22px;border-radius:50%;background:rgba(106,27,154,0.12);color:var(--purple);font-weight:800;font-size:0.75rem;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:2px;">
                                                <?= $idx_t + 1 ?>
                                            </span>
                                            <span>
                                                <?php if (strpos($item_t, ',') !== false):
                                                    list($lead, $rest) = explode(',', $item_t, 2);
                                                ?>
                                                    <strong style="color:var(--navy);"><?= htmlspecialchars($lead) ?></strong>,<?= htmlspecialchars($rest) ?>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($item_t) ?>
                                                <?php endif; ?>
                                            </span>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="p-4 h-100 d-flex flex-column justify-content-between" style="background:var(--bg-main);border-radius:var(--radius-md);border:1px solid var(--border);border-left:4px solid #1565C0;">
                                    <div>
                                        <div style="font-family:var(--font-heading);font-weight:800;color:var(--navy);font-size:1.05rem;margin-bottom:0.75rem;">
                                            <?= htmlspecialchars($reg_title) ?>
                                        </div>
                                        <ul style="list-style:none;padding:0;margin:0 0 1rem;display:flex;flex-direction:column;gap:0.65rem;">
                                            <?php foreach ($reg_items as $item_r): ?>
                                            <li style="display:flex;align-items:flex-start;gap:8px;font-size:0.87rem;color:var(--text-main);line-height:1.6;font-weight:500;">
                                                <i class="bi bi-journal-check text-primary mt-1" style="flex-shrink:0;"></i>
                                                <span><?= htmlspecialchars($item_r) ?></span>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <?php if ($reg_closing !== ''): ?>
                                    <div class="p-3 rounded-3" style="background:#EFF6FF;border:1px solid #BFDBFE;font-size:0.82rem;color:#1E3A8A;line-height:1.6;">
                                        <?= nl2br(htmlspecialchars($reg_closing)) ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;

        case 'spmi_ppepp':
            $ppepp_data = [];
            try {
                $db_spmi = getDB();
                $stmt_stages = $db_spmi->query("SELECT * FROM spmi_ppepp_stages ORDER BY tahap_ke ASC");
                $rows_stages = $stmt_stages->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows_stages) && count($rows_stages) === 5) {
                    foreach ($rows_stages as $row) {
                        $steps = array_filter(array_map('trim', explode("\n", $row['langkah_prosedur'])));
                        $ppepp_data[] = [
                            'inisial'          => $row['inisial'],
                            'label'            => $row['label'],
                            'badge_teks'       => $row['badge_teks'],
                            'judul'            => $row['judul'],
                            'tagline'          => $row['tagline'] ?? '',
                            'warna'            => $row['warna'] ?: '#C0392B',
                            'warna_sub'        => $row['warna'] ?: '#C0392B',
                            'bg_light'         => 'rgba(0,0,0,0.06)',
                            'deskripsi'        => $row['deskripsi'],
                            'prosedur_label'   => $row['prosedur_label'] ?: 'PROSEDUR OPERASIONAL:',
                            'langkah'          => $steps,
                            'dokumen_label'    => $row['dokumen_label'] ?: 'DOKUMEN TERKAIT:',
                            'dokumen'          => $row['dokumen_teks'],
                            'aktor_label'      => $row['aktor_label'] ?: 'PENANGGUNG JAWAB:',
                            'aktor'            => $row['aktor_teks'],
                            'tombol_teks'      => $row['tombol_teks'] ?: 'Dokumen Terkait',
                            'tombol_url'       => $row['tombol_url'] ?: '#dokumen-spmi',
                            'footer_teks'      => $row['footer_teks'] ?: 'Standar Mutu UNIKA Soegijapranata'
                        ];
                    }
                }
            } catch (Exception $e) {}

            // Fallback jika database belum termigrasi
            if (empty($ppepp_data)) {
                $ppepp_data = [
                    [
                        'inisial'          => 'P',
                        'label'            => 'Penetapan',
                        'badge_teks'       => 'TAHAP 1 DARI 5 • SIKLUS SPMI',
                        'judul'            => 'Penetapan Standar Dikti (P)',
                        'tagline'          => 'Penetapan Standar Dikti;',
                        'warna'            => '#C0392B',
                        'warna_sub'        => '#E74C3C',
                        'bg_light'         => 'rgba(192, 57, 43, 0.08)',
                        'deskripsi'        => 'Tahap awal perumusan, penyelarasan, dan penetapan seluruh tolok ukur standar mutu akademik, non-akademik, serta standar ciri khas Universitas Katolik Soegijapranata yang disusun melampaui Standar Nasional Pendidikan Tinggi (SN Dikti).',
                        'prosedur_label'   => 'PROSEDUR OPERASIONAL:',
                        'langkah'          => [
                            'Penyusunan draf standar mutu bersama tim pakar LPM dan UPPS.',
                            'Uji publik dan review komprehensif bersama Gugus Penjaminan Mutu (GPM).',
                            'Pemberian pertimbangan dan persetujuan formal oleh Senat Akademik Universitas.',
                            'Penetapan resmi pemberlakuan standar melalui Surat Keputusan Rektor.'
                        ],
                        'dokumen_label'    => 'DOKUMEN TERKAIT:',
                        'dokumen'          => 'Kebijakan SPMI, Manual Penetapan Standar, dan Buku Standar SPMI (Pendidikan, Riset, PkM, & Identitas).',
                        'aktor_label'      => 'PENANGGUNG JAWAB:',
                        'aktor'            => 'Rektor, Senat Akademik Universitas, & LPM',
                        'tombol_teks'      => 'Dokumen Terkait',
                        'tombol_url'       => '#dokumen-spmi',
                        'footer_teks'      => 'Standar Mutu UNIKA Soegijapranata'
                    ],
                    [
                        'inisial'          => 'P',
                        'label'            => 'Pelaksanaan',
                        'badge_teks'       => 'TAHAP 2 DARI 5 • SIKLUS SPMI',
                        'judul'            => 'Pelaksanaan Standar Dikti (P)',
                        'tagline'          => 'Pelaksanaan Standar Dikti;',
                        'warna'            => '#689F38',
                        'warna_sub'        => '#7CB342',
                        'bg_light'         => 'rgba(104, 159, 56, 0.08)',
                        'deskripsi'        => 'Tahap implementasi seluruh indikator capaian standar yang telah disahkan ke dalam operasional tridharma perguruan tinggi dan tata kelola unit kerja di lingkungan kampus UNIKA.',
                        'prosedur_label'   => 'PROSEDUR OPERASIONAL:',
                        'langkah'          => [
                            'Sosialisasi menyeluruh isi standar mutu kepada dosen, tendik, dan mahasiswa.',
                            'Penerapan SOP operasional dalam perkuliahan, bimbingan, penelitian, dan pengabdian.',
                            'Penyusunan dan pengarsipan portofolio pembelajaran serta bukti fisik ketercapaian standar.',
                            'Pencatatan real-time melalui sistem informasi akademik dan portal terpadu kampus.'
                        ],
                        'dokumen_label'    => 'DOKUMEN TERKAIT:',
                        'dokumen'          => 'SOP Pelaksanaan, Modul Perkuliahan, Rencana Pembelajaran (RPS), Kontrak Kinerja Unit, dan Bukti Tridharma.',
                        'aktor_label'      => 'PENANGGUNG JAWAB:',
                        'aktor'            => 'Dekan, Ketua Program Studi, Kepala Lembaga/Biro, Dosen, & Tendik',
                        'tombol_teks'      => 'Dokumen Terkait',
                        'tombol_url'       => '#dokumen-spmi',
                        'footer_teks'      => 'Standar Mutu UNIKA Soegijapranata'
                    ],
                    [
                        'inisial'          => 'E',
                        'label'            => 'Evaluasi',
                        'badge_teks'       => 'TAHAP 3 DARI 5 • SIKLUS SPMI',
                        'judul'            => 'Evaluasi (Pelaksanaan) Standar Dikti (E)',
                        'tagline'          => 'Evaluasi (Pelaksanaan) Standar Dikti;',
                        'warna'            => '#6A4C93',
                        'warna_sub'        => '#8E44AD',
                        'bg_light'         => 'rgba(106, 76, 147, 0.08)',
                        'deskripsi'        => 'Tahap pemantauan, pengukuran, dan pengujian berkala terhadap kesesuaian pelaksanaan kegiatan dengan tolok ukur standar mutu, guna mendeteksi secara dini potensi hambatan maupun ketidaksesuaian.',
                        'prosedur_label'   => 'PROSEDUR OPERASIONAL:',
                        'langkah'          => [
                            'Pengisian Dokumen Evaluasi Diri (DED) berbasis data riil oleh UPPS/Unit.',
                            'Pelaksanaan Audit Mutu Internal (AMI) terjadwal oleh auditor internal bersertifikat.',
                            'Visitasi lapangan, wawancara auditee, dan uji petik bukti dukung fisik/digital.',
                            'Penyusunan Laporan Hasil Audit Mutu, rekapitulasi temuan KTS, dan potensi risiko.'
                        ],
                        'dokumen_label'    => 'DOKUMEN TERKAIT:',
                        'dokumen'          => 'Instrumen Audit Mutu Internal (AMI), Dokumen Evaluasi Diri (DED), Laporan Temuan KTS, dan Survei Kepuasan.',
                        'aktor_label'      => 'PENANGGUNG JAWAB:',
                        'aktor'            => 'Kepala Pusat AMI, Tim Auditor Internal Tersertifikasi, & Auditee',
                        'tombol_teks'      => 'Dokumen Terkait',
                        'tombol_url'       => '#dokumen-spmi',
                        'footer_teks'      => 'Standar Mutu UNIKA Soegijapranata'
                    ],
                    [
                        'inisial'          => 'P',
                        'label'            => 'Pengendalian',
                        'badge_teks'       => 'TAHAP 4 DARI 5 • SIKLUS SPMI',
                        'judul'            => 'Pengendalian (Pelaksanaan) Standar Dikti (P)',
                        'tagline'          => 'Pengendalian (Pelaksanaan) Standar Dikti; dan',
                        'warna'            => '#00838F',
                        'warna_sub'        => '#00ACC1',
                        'bg_light'         => 'rgba(0, 131, 143, 0.08)',
                        'deskripsi'        => 'Tahap analisis dan perumusan tindakan korektif terhadap temuan evaluasi melalui forum resmi Rapat Tinjauan Manajemen (RTM) agar penyimpangan segera teratasi dan tidak berulang.',
                        'prosedur_label'   => 'PROSEDUR OPERASIONAL:',
                        'langkah'          => [
                            'Penyusunan Rencana Tindak Lanjut (RTL) dan tenggat waktu perbaikan oleh auditee.',
                            'Penyelenggaraan Rapat Tinjauan Manajemen (RTM) berjenjang (Prodi, Fakultas, Universitas).',
                            'Keputusan pimpinan terkait alokasi sumber daya pendukung percepatan pemenuhan standar.',
                            'Verifikasi dan monitoring penutupan status temuan KTS oleh GPM dan LPM.'
                        ],
                        'dokumen_label'    => 'DOKUMEN TERKAIT:',
                        'dokumen'          => 'Risalah RTM, Lembar Rencana Tindak Lanjut (RTL), Bukti Perbaikan Tindak Lanjut, dan Berita Acara RTM.',
                        'aktor_label'      => 'PENANGGUNG JAWAB:',
                        'aktor'            => 'Rektor, Wakil Rektor, Dekan Fakultas, Kepala Unit Kerja, & GPM',
                        'tombol_teks'      => 'Dokumen Terkait',
                        'tombol_url'       => '#dokumen-spmi',
                        'footer_teks'      => 'Standar Mutu UNIKA Soegijapranata'
                    ],
                    [
                        'inisial'          => 'P',
                        'label'            => 'Peningkatan',
                        'badge_teks'       => 'TAHAP 5 DARI 5 • SIKLUS SPMI',
                        'judul'            => 'Peningkatan Standar Dikti (P)',
                        'tagline'          => 'Peningkatan Standar Dikti.',
                        'warna'            => '#E65100',
                        'warna_sub'        => '#F57C00',
                        'bg_light'         => 'rgba(230, 81, 0, 0.08)',
                        'deskripsi'        => 'Tahap menaikkan target atau memperluas kriteria standar mutu yang telah tercapai secara konsisten (kaizen berkelanjutan) agar kualitas institusi terus meningkat menuju standar internasional.',
                        'prosedur_label'   => 'PROSEDUR OPERASIONAL:',
                        'langkah'          => [
                            'Kajian kelayakan terhadap standar yang telah berhasil dipenuhi secara penuh dan konsisten.',
                            'Benchmarking mutu ke institusi mitra terbaik di tingkat nasional dan internasional.',
                            'Revisi rumusan indikator capaian standar menjadi lebih tinggi dan adaptif masa depan.',
                            'Pengesahan standar edisi terbaru sebagai titik awal siklus Penetapan berikutnya.'
                        ],
                        'dokumen_label'    => 'DOKUMEN TERKAIT:',
                        'dokumen'          => 'Naskah Rekomendasi Peningkatan Mutu, Laporan Studi Banding/Benchmarking, dan Draf Revisi Standar Baru.',
                        'aktor_label'      => 'PENANGGUNG JAWAB:',
                        'aktor'            => 'Rektor, Senat Akademik Universitas, Dewan Pakar Mutu, & LPM',
                        'tombol_teks'      => 'Dokumen Terkait',
                        'tombol_url'       => '#dokumen-spmi',
                        'footer_teks'      => 'Standar Mutu UNIKA Soegijapranata'
                    ]
                ];
            }
            $chart_title = getPengaturan('spmi_chart_title', $block['title'] ?? 'Siklus PPEPP SPMI Interaktif');
            $chart_badge = getPengaturan('spmi_chart_badge', $block['badge'] ?? 'Siklus Penjaminan Mutu Berkelanjutan');
            $chart_desc  = getPengaturan('spmi_chart_desc', 'Implementasi penjaminan mutu di Universitas Katolik Soegijapranata berlandaskan pada 5 tahap siklus berkelanjutan (PPEPP). Klik salah satu lingkaran siklus di bawah ini untuk menelaah penjelasan rinci setiap tahapannya.');
            ?>
            <section class="py-5 py-md-6" style="background:#ffffff;border-bottom:1px solid var(--border);<?= $bg ?><?= $tc ?>" id="siklus-ppepp">
                <div class="container">
                    <div class="text-center mb-5">
                        <span class="section-tag mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            <?= htmlspecialchars($chart_badge) ?>
                        </span>
                        <h2 class="section-title"><?= htmlspecialchars($chart_title) ?></h2>
                        <p class="section-desc max-w-800 mx-auto" style="font-size:0.95rem;line-height:1.75;">
                            <?= nl2br(htmlspecialchars($chart_desc)) ?>
                        </p>
                    </div>

                    <!-- Interactive PPEPP Container (Balanced 50:50 Columns) -->
                    <div class="row align-items-center justify-content-center g-4 g-lg-5 mb-5">
                        <!-- Left: Circular Cycle Diagram (Large & Prominent) -->
                        <div class="col-lg-6 col-xl-6 text-center">
                            <div class="ppepp-cycle-stage position-relative d-inline-block" style="width:100%;max-width:510px;">
                                <svg viewBox="0 0 460 460" width="100%" height="auto" class="ppepp-cycle-svg" style="overflow:visible;filter:drop-shadow(0 10px 25px rgba(10,25,47,0.06));outline:none;outline-width:0;">
                                    <defs>
                                        <!-- Node Drop Shadows -->
                                        <filter id="ppeppShadow" x="-20%" y="-20%" width="150%" height="150%">
                                            <feDropShadow dx="0" dy="6" stdDeviation="6" flood-color="#0A192F" flood-opacity="0.18" />
                                        </filter>
                                        <filter id="ppeppActiveGlow" x="-30%" y="-30%" width="160%" height="160%">
                                            <feDropShadow dx="0" dy="0" stdDeviation="10" flood-color="#7B1FA2" flood-opacity="0.45" />
                                        </filter>

                                        <!-- Directional Arrowhead Markers -->
                                        <marker id="arrow-red" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                            <path d="M 0 1 L 10 5 L 0 9 z" fill="#C0392B" />
                                        </marker>
                                        <marker id="arrow-green" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                            <path d="M 0 1 L 10 5 L 0 9 z" fill="#689F38" />
                                        </marker>
                                        <marker id="arrow-purple" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                            <path d="M 0 1 L 10 5 L 0 9 z" fill="#6A4C93" />
                                        </marker>
                                        <marker id="arrow-teal" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                            <path d="M 0 1 L 10 5 L 0 9 z" fill="#00838F" />
                                        </marker>
                                        <marker id="arrow-orange" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                            <path d="M 0 1 L 10 5 L 0 9 z" fill="#E65100" />
                                        </marker>

                                        <!-- Node Color Gradients -->
                                        <linearGradient id="grad-p1" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#D9534F" />
                                            <stop offset="100%" stop-color="#C0392B" />
                                        </linearGradient>
                                        <linearGradient id="grad-p2" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#8BC34A" />
                                            <stop offset="100%" stop-color="#689F38" />
                                        </linearGradient>
                                        <linearGradient id="grad-e3" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#8E44AD" />
                                            <stop offset="100%" stop-color="#6A4C93" />
                                        </linearGradient>
                                        <linearGradient id="grad-p4" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#00ACC1" />
                                            <stop offset="100%" stop-color="#00838F" />
                                        </linearGradient>
                                        <linearGradient id="grad-p5" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#FB8C00" />
                                            <stop offset="100%" stop-color="#E65100" />
                                        </linearGradient>
                                    </defs>

                                    <!-- Connecting Directional Circular Flow Arrows -->
                                    <path d="M 282 108 A 148 148 0 0 1 350 148" fill="none" stroke="#C0392B" stroke-width="4.5" stroke-linecap="round" marker-end="url(#arrow-red)" />
                                    <path d="M 374 235 A 148 148 0 0 1 346 304" fill="none" stroke="#689F38" stroke-width="4.5" stroke-linecap="round" marker-end="url(#arrow-green)" />
                                    <path d="M 284 374 A 148 148 0 0 1 190 374" fill="none" stroke="#6A4C93" stroke-width="4.5" stroke-linecap="round" marker-end="url(#arrow-purple)" />
                                    <path d="M 124 316 A 148 148 0 0 1 92 235" fill="none" stroke="#00838F" stroke-width="4.5" stroke-linecap="round" marker-end="url(#arrow-teal)" />
                                    <path d="M 118 145 A 148 148 0 0 1 182 106" fill="none" stroke="#E65100" stroke-width="4.5" stroke-linecap="round" marker-end="url(#arrow-orange)" />

                                    <!-- Center Emblem / Logo Watermark -->
                                    <circle cx="230" cy="230" r="44" fill="#F8FAFC" stroke="var(--border)" stroke-width="1.5" />
                                    <text x="230" y="226" text-anchor="middle" font-family="var(--font-heading)" font-size="11" font-weight="800" fill="var(--navy)" letter-spacing="1">SIKLUS</text>
                                    <text x="230" y="242" text-anchor="middle" font-family="var(--font-heading)" font-size="13" font-weight="900" fill="#7B1FA2" letter-spacing="1.5">PPEPP</text>

                                    <!-- Node 1: Penetapan (P) - Top Center (x:230, y:88) -->
                                    <g class="ppepp-interactive-node active" id="ppepp-node-0" onclick="selectPpeppStage(0)" style="cursor:pointer;" aria-label="Tahap 1: Penetapan">
                                        <circle cx="230" cy="88" r="48" class="node-ring" fill="none" stroke="#C0392B" stroke-width="3" stroke-dasharray="6,4" opacity="1" />
                                        <circle cx="230" cy="88" r="44" fill="url(#grad-p1)" filter="url(#ppeppShadow)" class="node-circle" />
                                        <text x="230" y="86" text-anchor="middle" font-family="var(--font-heading)" font-size="28" font-weight="900" fill="#ffffff">P</text>
                                        <text x="230" y="106" text-anchor="middle" font-family="var(--font-heading)" font-size="10" font-weight="800" fill="#ffffff" letter-spacing="0.5">Penetapan</text>
                                    </g>

                                    <!-- Node 2: Pelaksanaan (P) - Top Right (x:364, y:186) -->
                                    <g class="ppepp-interactive-node" id="ppepp-node-1" onclick="selectPpeppStage(1)" style="cursor:pointer;" aria-label="Tahap 2: Pelaksanaan">
                                        <circle cx="364" cy="186" r="48" class="node-ring" fill="none" stroke="#689F38" stroke-width="3" stroke-dasharray="6,4" opacity="0" />
                                        <circle cx="364" cy="186" r="44" fill="url(#grad-p2)" filter="url(#ppeppShadow)" class="node-circle" />
                                        <text x="364" y="184" text-anchor="middle" font-family="var(--font-heading)" font-size="28" font-weight="900" fill="#ffffff">P</text>
                                        <text x="364" y="204" text-anchor="middle" font-family="var(--font-heading)" font-size="9.5" font-weight="800" fill="#ffffff" letter-spacing="0.5">Pelaksanaan</text>
                                    </g>

                                    <!-- Node 3: Evaluasi (E) - Bottom Right (x:312, y:344) -->
                                    <g class="ppepp-interactive-node" id="ppepp-node-2" onclick="selectPpeppStage(2)" style="cursor:pointer;" aria-label="Tahap 3: Evaluasi">
                                        <circle cx="312" cy="344" r="48" class="node-ring" fill="none" stroke="#6A4C93" stroke-width="3" stroke-dasharray="6,4" opacity="0" />
                                        <circle cx="312" cy="344" r="44" fill="url(#grad-e3)" filter="url(#ppeppShadow)" class="node-circle" />
                                        <text x="312" y="342" text-anchor="middle" font-family="var(--font-heading)" font-size="28" font-weight="900" fill="#ffffff">E</text>
                                        <text x="312" y="362" text-anchor="middle" font-family="var(--font-heading)" font-size="10" font-weight="800" fill="#ffffff" letter-spacing="0.5">Evaluasi</text>
                                    </g>

                                    <!-- Node 4: Pengendalian (P) - Bottom Left (x:148, y:344) -->
                                    <g class="ppepp-interactive-node" id="ppepp-node-3" onclick="selectPpeppStage(3)" style="cursor:pointer;" aria-label="Tahap 4: Pengendalian">
                                        <circle cx="148" cy="344" r="48" class="node-ring" fill="none" stroke="#00838F" stroke-width="3" stroke-dasharray="6,4" opacity="0" />
                                        <circle cx="148" cy="344" r="44" fill="url(#grad-p4)" filter="url(#ppeppShadow)" class="node-circle" />
                                        <text x="148" y="342" text-anchor="middle" font-family="var(--font-heading)" font-size="28" font-weight="900" fill="#ffffff">P</text>
                                        <text x="148" y="362" text-anchor="middle" font-family="var(--font-heading)" font-size="9" font-weight="800" fill="#ffffff" letter-spacing="0.5">Pengendalian</text>
                                    </g>

                                    <!-- Node 5: Peningkatan (P) - Top Left (x:96, y:186) -->
                                    <g class="ppepp-interactive-node" id="ppepp-node-4" onclick="selectPpeppStage(4)" style="cursor:pointer;" aria-label="Tahap 5: Peningkatan">
                                        <circle cx="96" cy="186" r="48" class="node-ring" fill="none" stroke="#E65100" stroke-width="3" stroke-dasharray="6,4" opacity="0" />
                                        <circle cx="96" cy="186" r="44" fill="url(#grad-p5)" filter="url(#ppeppShadow)" class="node-circle" />
                                        <text x="96" y="184" text-anchor="middle" font-family="var(--font-heading)" font-size="28" font-weight="900" fill="#ffffff">P</text>
                                        <text x="96" y="204" text-anchor="middle" font-family="var(--font-heading)" font-size="9.5" font-weight="800" fill="#ffffff" letter-spacing="0.5">Peningkatan</text>
                                    </g>
                                </svg>
                                <div class="mt-2 text-muted" style="font-size:0.8rem;">
                                    <i class="bi bi-cursor-fill text-primary me-1"></i> Klik lingkaran siklus untuk melihat penjelasan
                                </div>
                            </div>
                        </div>

                        <!-- Right: Dynamic Interactive Explanation Card Directly Beside Diagram -->
                        <div class="col-lg-6 col-xl-6">
                            <div class="ppepp-card-container mx-auto" style="max-width:490px;">
                                <!-- Dynamic Detail Panel for Selected Stage -->
                                <?php foreach ($ppepp_data as $idx => $stg): ?>
                                <?php 
                                $card_color = $stg['warna'] ?? '#C0392B';
                                $badge_text = !empty($stg['badge_teks']) ? $stg['badge_teks'] : ('Tahap ' . ($idx + 1) . ' dari 5 • Siklus SPMI');
                                $pros_label = !empty($stg['prosedur_label']) ? $stg['prosedur_label'] : 'PROSEDUR OPERASIONAL:';
                                $dok_label  = !empty($stg['dokumen_label']) ? $stg['dokumen_label'] : 'DOKUMEN TERKAIT:';
                                $akt_label  = !empty($stg['aktor_label']) ? $stg['aktor_label'] : 'PENANGGUNG JAWAB:';
                                $btn_text   = !empty($stg['tombol_teks']) ? $stg['tombol_teks'] : 'Dokumen Terkait';
                                $btn_url    = !empty($stg['tombol_url']) ? $stg['tombol_url'] : '#dokumen-spmi';
                                if ($btn_url === '#dokumen-spmi') {
                                    $btn_url = SITE_URL . '/spmi.php?view=dokumen#dokumen-spmi';
                                }
                                $foot_text  = !empty($stg['footer_teks']) ? $stg['footer_teks'] : 'Standar Mutu UNIKA Soegijapranata';
                                ?>
                                <div class="ppepp-detail-card <?= $idx === 0 ? 'd-block' : 'd-none' ?>" id="ppepp-detail-<?= $idx ?>" style="background:#ffffff;border:1px solid var(--border);border-left:5px solid <?= htmlspecialchars($card_color) ?>;border-radius:var(--radius-md);padding:1.3rem 1.45rem;box-shadow:0 8px 26px rgba(10,25,47,0.06);animation:ppeppFadeIn 0.3s ease;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 pb-2" style="border-bottom:1px solid #F1F5F9;">
                                        <span style="font-size:0.72rem;font-weight:800;letter-spacing:0.5px;color:<?= htmlspecialchars($card_color) ?>;background:<?= htmlspecialchars($card_color) ?>15;padding:0.25rem 0.65rem;border-radius:20px;text-transform:uppercase;">
                                            <?= htmlspecialchars($badge_text) ?>
                                        </span>
                                        <div class="d-flex align-items-center gap-1">
                                            <button class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size:0.72rem;border-radius:6px;" onclick="navigatePpeppStage(<?= ($idx - 1 + 5) % 5 ?>)" title="Tahap Sebelumnya">
                                                &larr; Prev
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size:0.72rem;border-radius:6px;" onclick="navigatePpeppStage(<?= ($idx + 1) % 5 ?>)" title="Tahap Selanjutnya">
                                                Next &rarr;
                                            </button>
                                        </div>
                                    </div>

                                    <h3 style="font-family:var(--font-heading);font-weight:800;color:var(--navy);font-size:1.15rem;margin-bottom:0.45rem;">
                                        <?= htmlspecialchars($stg['judul']) ?>
                                    </h3>

                                    <p style="font-size:0.85rem;color:var(--text-main);line-height:1.55;margin-bottom:0.75rem;">
                                        <?= nl2br(htmlspecialchars($stg['deskripsi'])) ?>
                                    </p>

                                    <div class="mb-2">
                                        <div style="font-family:var(--font-heading);font-weight:700;font-size:0.78rem;color:var(--navy);margin-bottom:0.35rem;text-transform:uppercase;letter-spacing:0.5px;">
                                            <i class="bi bi-check2-circle me-1" style="color:<?= htmlspecialchars($card_color) ?>;"></i> <?= htmlspecialchars($pros_label) ?>
                                        </div>
                                        <ul style="margin:0;padding-left:1.15rem;font-size:0.81rem;color:var(--text-muted);line-height:1.5;">
                                            <?php foreach ($stg['langkah'] as $step_item): ?>
                                            <li class="mb-1"><?= htmlspecialchars($step_item) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>

                                    <div class="row g-2 pt-2" style="border-top:1px dashed var(--border);">
                                        <div class="col-sm-7">
                                            <small class="text-muted d-block" style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;"><?= htmlspecialchars($dok_label) ?></small>
                                            <span style="font-size:0.78rem;color:var(--navy);font-weight:600;line-height:1.4;display:block;"><?= nl2br(htmlspecialchars($stg['dokumen'])) ?></span>
                                        </div>
                                        <div class="col-sm-5">
                                            <small class="text-muted d-block" style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;"><?= htmlspecialchars($akt_label) ?></small>
                                            <span style="font-size:0.78rem;color:var(--navy);font-weight:600;line-height:1.4;display:block;"><?= nl2br(htmlspecialchars($stg['aktor'])) ?></span>
                                        </div>
                                    </div>

                                    <div class="mt-2 pt-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-top:1px solid var(--border);">
                                        <a href="<?= htmlspecialchars($btn_url) ?>" class="btn btn-sm btn-outline-primary fw-bold px-3 py-1" style="font-size:0.76rem;border-radius:6px;text-decoration:none;">
                                            <i class="bi bi-file-earmark-text me-1"></i> <?= htmlspecialchars($btn_text) ?>
                                        </a>
                                        <span style="font-size:0.72rem;color:var(--text-muted);">
                                            <?= htmlspecialchars($foot_text) ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <style>
                        @keyframes ppeppFadeIn {
                            from { opacity: 0; transform: translateY(6px); }
                            to { opacity: 1; transform: translateY(0); }
                        }
                        .ppepp-cycle-svg,
                        .ppepp-cycle-svg *,
                        .ppepp-interactive-node,
                        .ppepp-interactive-node * {
                            outline: none !important;
                            outline-width: 0 !important;
                            outline-style: none !important;
                            outline-color: transparent !important;
                            box-shadow: none !important;
                            -webkit-tap-highlight-color: transparent !important;
                            -webkit-touch-callout: none;
                            user-select: none;
                            -webkit-user-select: none;
                        }
                        .ppepp-interactive-node {
                            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
                            transform-origin: center center;
                            cursor: pointer;
                        }
                        .ppepp-interactive-node:focus,
                        .ppepp-interactive-node:focus-visible,
                        .ppepp-interactive-node:active,
                        .ppepp-cycle-svg:focus,
                        .ppepp-cycle-svg:focus-visible {
                            outline: none !important;
                            outline-width: 0 !important;
                            outline-style: none !important;
                            outline-color: transparent !important;
                            box-shadow: none !important;
                        }
                        .node-ring {
                            opacity: 0;
                            transition: opacity 0.25s ease;
                        }
                        .ppepp-interactive-node:hover {
                            transform: scale(1.07);
                        }
                        .ppepp-interactive-node.active {
                            transform: scale(1.09);
                        }
                        .ppepp-interactive-node.active .node-ring {
                            opacity: 1 !important;
                            animation: ppeppPulse 2s infinite linear;
                        }
                        @keyframes ppeppPulse {
                            0% { stroke-dashoffset: 0; }
                            100% { stroke-dashoffset: 20; }
                        }
                    </style>

                    <script>
                        function selectPpeppStage(index) {
                            if (document.activeElement && typeof document.activeElement.blur === 'function') {
                                document.activeElement.blur();
                            }
                            // Update SVG nodes and their rings
                            document.querySelectorAll('.ppepp-interactive-node').forEach(function(node, i) {
                                var ring = node.querySelector('.node-ring');
                                if (i === index) {
                                    node.classList.add('active');
                                    if (ring) ring.setAttribute('opacity', '1');
                                } else {
                                    node.classList.remove('active');
                                    if (ring) ring.setAttribute('opacity', '0');
                                }
                            });

                            // Update detail cards
                            document.querySelectorAll('.ppepp-detail-card').forEach(function(card, i) {
                                if (i === index) {
                                    card.classList.remove('d-none');
                                    card.classList.add('d-block');
                                } else {
                                    card.classList.add('d-none');
                                    card.classList.remove('d-block');
                                }
                            });
                        }

                        function navigatePpeppStage(index) {
                            selectPpeppStage(index);
                        }
                    </script>

                </div>
            </section>
            <?php
            break;

        case 'spmi_kemendikti':
            // Pengaturan Dinamis 3 Portal Utama SPMI
            $sista_name  = getPengaturan('portal_sista_name', 'Portal SISTA 1.0');
            $sista_badge = getPengaturan('portal_sista_badge', 'STANDAR AKADEMIK');
            $sista_desc  = getPengaturan('portal_sista_desc', 'Pemantauan & pelaporan siklus PPEPP, perumusan capaian, bukti dukung pelaksanaan, dan rencana tindak lanjut termonitor secara digital terintegrasi.');
            $sista_st    = getPengaturan('portal_sista_status', 'active');
            $sista_url   = getPengaturan('portal_sista_url', 'https://sista.unika.ac.id');
            $sista_cs_t  = getPengaturan('portal_sista_cs_title', 'Tautan Sistem SISTA Belum Dibuka');
            $sista_cs_d  = getPengaturan('portal_sista_cs_desc', 'Pemantauan dan pelaporan siklus PPEPP diaktifkan sesuai jadwal.');

            $spmi_name   = getPengaturan('portal_spmi_name', 'Portal SPMI Kemdiktisaintek');
            $spmi_badge  = getPengaturan('portal_spmi_badge', 'PELAPORAN NASIONAL');
            $spmi_desc   = getPengaturan('portal_spmi_desc', 'Rekapitulasi dan pelaporan evaluasi pelaksanaan penjaminan mutu perguruan tinggi secara berkala kepada Kementerian Pendidikan Tinggi, Sains, dan Teknologi.');
            $spmi_st     = getPengaturan('portal_spmi_status', 'active');
            $spmi_url    = getPengaturan('portal_spmi_url', 'https://spmi.kemdiktisaintek.go.id/auth/login');
            $spmi_cs_t   = getPengaturan('portal_spmi_cs_title', 'Tautan Sistem SPMI Kemdiktisaintek Belum Dibuka');
            $spmi_cs_d   = getPengaturan('portal_spmi_cs_desc', 'Pelaporan evaluasi pelaksanaan penjaminan mutu akan diaktifkan sesuai jadwal.');

            $eppepp_name  = getPengaturan('portal_eppepp_name', 'Portal SISTA 2.0');
            $eppepp_badge = getPengaturan('portal_eppepp_badge', 'SIKLUS MUTU PPEPP');
            $eppepp_desc  = getPengaturan('portal_eppepp_desc', 'Sistem informasi elektronik implementasi, evaluasi pelaksanaan, dan pengendalian tahapan siklus PPEPP secara berkesinambungan.');
            $eppepp_st   = getPengaturan('portal_eppepp_status', 'coming_soon');
            $eppepp_url  = getPengaturan('portal_eppepp_url', 'https://e-ppepp.unika.ac.id');
            $eppepp_cs_t = getPengaturan('portal_eppepp_cs_title', 'Tautan Portal SISTA 2.0 Belum Dibuka');
            $eppepp_cs_d = getPengaturan('portal_eppepp_cs_desc', 'Pelaksanaan dan evaluasi sistem SISTA 2.0 akan diaktifkan sesuai jadwal.');
            ?>
            <section class="py-5" style="background:#ffffff;border-top:1px solid var(--border);border-bottom:1px solid var(--border);<?= $bg ?><?= $tc ?>" id="hasil-kemendikti">
                <div class="container">
                    <div class="row g-4 justify-content-center">
                        <!-- Card 1: Portal SISTA -->
                        <div class="col-lg-4 col-md-6">
                            <div class="h-100 p-4 rounded-4 shadow-sm d-flex flex-column text-white" style="background:linear-gradient(145deg, #0A192F 0%, #132D54 100%);border:1px solid rgba(255,255,255,0.1);transition:transform 0.2s ease, box-shadow 0.2s ease;">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="badge" style="background:rgba(255,255,255,0.15);color:#FFD54F;font-size:0.75rem;padding:0.35rem 0.7rem;font-weight:700;letter-spacing:0.5px;">
                                        <?= htmlspecialchars($sista_badge) ?>
                                    </span>
                                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;color:#FFD54F;">
                                        <i class="bi bi-mortarboard-fill fs-6"></i>
                                    </div>
                                </div>
                                <h4 style="font-family:var(--font-heading);font-weight:800;color:#ffffff;font-size:1.25rem;margin-bottom:0.6rem;">
                                    <?= htmlspecialchars($sista_name) ?>
                                </h4>
                                <p style="color:rgba(255,255,255,0.8);font-size:0.88rem;line-height:1.65;margin-bottom:1.5rem;" class="flex-grow-1">
                                    <?= nl2br(htmlspecialchars($sista_desc)) ?>
                                </p>
                                <div class="pt-3 border-top mt-auto" style="border-color:rgba(255,255,255,0.12) !important;">
                                    <?php if ($sista_st === 'active' && !empty($sista_url)): ?>
                                    <a href="<?= e($sista_url) ?>" target="_blank" rel="noopener noreferrer" class="btn w-100 py-2 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2 text-white" style="background:linear-gradient(135deg, #7B1FA2, #6A1B9A);border:none;font-size:0.9rem;box-shadow:0 4px 15px rgba(123,31,162,0.4);">
                                        <span>Buka <?= htmlspecialchars($sista_name) ?></span>
                                        <i class="bi bi-box-arrow-up-right" style="font-size:0.8rem;"></i>
                                    </a>
                                    <?php else: ?>
                                    <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-15 text-center w-100">
                                        <div class="badge bg-info text-dark px-3 py-1 rounded-pill mb-2 fw-bold" style="font-size:0.75rem;"><i class="bi bi-hourglass-split me-1"></i> Segera Hadir</div>
                                        <div class="text-white fw-bold" style="font-size:0.9rem;"><?= e($sista_cs_t) ?></div>
                                        <div class="text-white-50 small mt-1" style="font-size:0.78rem;line-height:1.45;"><?= e($sista_cs_d) ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Portal SPMI Kemendikti -->
                        <div class="col-lg-4 col-md-6">
                            <div class="h-100 p-4 rounded-4 shadow-sm d-flex flex-column text-white" style="background:linear-gradient(145deg, #0A192F 0%, #132D54 100%);border:1px solid rgba(255,255,255,0.1);transition:transform 0.2s ease, box-shadow 0.2s ease;">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="badge" style="background:rgba(255,255,255,0.15);color:#FFD54F;font-size:0.75rem;padding:0.35rem 0.7rem;font-weight:700;letter-spacing:0.5px;">
                                        <?= htmlspecialchars($spmi_badge) ?>
                                    </span>
                                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;color:#FFD54F;">
                                        <i class="bi bi-shield-check fs-6"></i>
                                    </div>
                                </div>
                                <h4 style="font-family:var(--font-heading);font-weight:800;color:#ffffff;font-size:1.25rem;margin-bottom:0.6rem;">
                                    <?= htmlspecialchars($spmi_name) ?>
                                </h4>
                                <p style="color:rgba(255,255,255,0.8);font-size:0.88rem;line-height:1.65;margin-bottom:1.5rem;" class="flex-grow-1">
                                    <?= nl2br(htmlspecialchars($spmi_desc)) ?>
                                </p>
                                <div class="pt-3 border-top mt-auto" style="border-color:rgba(255,255,255,0.12) !important;">
                                    <?php if ($spmi_st === 'active' && !empty($spmi_url)): ?>
                                    <a href="<?= e($spmi_url) ?>" target="_blank" rel="noopener noreferrer" class="btn w-100 py-2 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2 text-white" style="background:linear-gradient(135deg, #7B1FA2, #6A1B9A);border:none;font-size:0.9rem;box-shadow:0 4px 15px rgba(123,31,162,0.4);">
                                        <span>Buka <?= htmlspecialchars($spmi_name) ?></span>
                                        <i class="bi bi-box-arrow-up-right" style="font-size:0.8rem;"></i>
                                    </a>
                                    <?php else: ?>
                                    <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-15 text-center w-100">
                                        <div class="badge bg-info text-dark px-3 py-1 rounded-pill mb-2 fw-bold" style="font-size:0.75rem;"><i class="bi bi-hourglass-split me-1"></i> Segera Hadir</div>
                                        <div class="text-white fw-bold" style="font-size:0.9rem;"><?= e($spmi_cs_t) ?></div>
                                        <div class="text-white-50 small mt-1" style="font-size:0.78rem;line-height:1.45;"><?= e($spmi_cs_d) ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Card 3: Portal E-PPEPP -->
                        <div class="col-lg-4 col-md-6">
                            <div class="h-100 p-4 rounded-4 shadow-sm d-flex flex-column text-white" style="background:linear-gradient(145deg, #0A192F 0%, #132D54 100%);border:1px solid rgba(255,255,255,0.1);transition:transform 0.2s ease, box-shadow 0.2s ease;">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="badge" style="background:rgba(255,255,255,0.15);color:#FFD54F;font-size:0.75rem;padding:0.35rem 0.7rem;font-weight:700;letter-spacing:0.5px;">
                                        <?= htmlspecialchars($eppepp_badge) ?>
                                    </span>
                                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;color:#FFD54F;">
                                        <i class="bi bi-arrow-repeat fs-6"></i>
                                    </div>
                                </div>
                                <h4 style="font-family:var(--font-heading);font-weight:800;color:#ffffff;font-size:1.25rem;margin-bottom:0.6rem;">
                                    <?= htmlspecialchars($eppepp_name) ?>
                                </h4>
                                <p style="color:rgba(255,255,255,0.8);font-size:0.88rem;line-height:1.65;margin-bottom:1.5rem;" class="flex-grow-1">
                                    <?= nl2br(htmlspecialchars($eppepp_desc)) ?>
                                </p>
                                <div class="pt-3 border-top mt-auto" style="border-color:rgba(255,255,255,0.12) !important;">
                                    <?php if ($eppepp_st === 'active' && !empty($eppepp_url)): ?>
                                    <a href="<?= e($eppepp_url) ?>" target="_blank" rel="noopener noreferrer" class="btn w-100 py-2 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2 text-white" style="background:linear-gradient(135deg, #7B1FA2, #6A1B9A);border:none;font-size:0.9rem;box-shadow:0 4px 15px rgba(123,31,162,0.4);">
                                        <span>Buka <?= htmlspecialchars($eppepp_name) ?></span>
                                        <i class="bi bi-box-arrow-up-right" style="font-size:0.8rem;"></i>
                                    </a>
                                    <?php else: ?>
                                    <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-15 text-center w-100">
                                        <div class="badge bg-info text-dark px-3 py-1 rounded-pill mb-2 fw-bold" style="font-size:0.75rem;"><i class="bi bi-hourglass-split me-1"></i> Segera Hadir</div>
                                        <div class="text-white fw-bold" style="font-size:0.9rem;"><?= e($eppepp_cs_t) ?></div>
                                        <div class="text-white-50 small mt-1" style="font-size:0.78rem;line-height:1.45;"><?= e($eppepp_cs_d) ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;

        case 'spmi_dokumen':
            $dokumen_all      = $data['dokumen_all'] ?? [];
            $allowed_kategori = $data['allowed_kategori'];
            $tahun_list       = $data['tahun_list'] ?? [];
            ?>
            <section class="py-5" id="dokumen-spmi" style="<?= $bg ?><?= $tc ?>">
                <div class="container">
                    <div class="d-flex align-items-end justify-content-between mb-4 flex-wrap gap-3">
                        <div>
                            <span class="section-tag mb-2">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="14" height="14">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                <?= htmlspecialchars($block['badge'] ?? 'Berkas Resmi') ?>
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                <h2 class="section-title mb-0"><?= htmlspecialchars($block['title'] ?? 'Dokumen Mutu SPMI') ?></h2>
                                <span id="spmiDocCountBadge" class="badge" style="background:#E2E8F0;color:var(--navy);font-weight:700;font-size:0.8rem;padding:0.35rem 0.75rem;border-radius:20px;">
                                    <?= count($dokumen_all) ?> Dokumen
                                </span>
                            </div>
                        </div>

                        <!-- Real-time Search Box -->
                        <div style="min-width:240px;max-width:340px;width:100%;">
                            <div class="input-group shadow-sm" style="border-radius:50px;overflow:hidden;border:1px solid var(--border);">
                                <span class="input-group-text bg-white border-0 ps-3">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input type="text" id="spmiDocSearchInput" class="form-control border-0 ps-1" placeholder="Cari nama dokumen mutu..." style="font-size:0.85rem;box-shadow:none;padding-top:0.45rem;padding-bottom:0.45rem;">
                            </div>
                        </div>
                    </div>

                    <!-- Filter Kategori & Filter Tahun Sejejer (Pill Buttons) -->
                    <style>
                    .btn-filter-pill {
                        display: inline-flex;
                        align-items: center;
                        padding: 0.42rem 1.1rem;
                        border-radius: 50px;
                        font-size: 0.82rem;
                        font-weight: 600;
                        text-decoration: none;
                        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
                        background: #ffffff;
                        color: var(--text-muted);
                        border: 1.5px solid var(--border);
                        cursor: pointer;
                        line-height: 1.35;
                    }
                    .btn-filter-pill:hover {
                        color: var(--navy);
                        border-color: #94A3B8;
                        transform: translateY(-1px);
                    }
                    .btn-filter-pill.active {
                        background: var(--navy) !important;
                        color: #ffffff !important;
                        border-color: var(--navy) !important;
                        font-weight: 700 !important;
                        box-shadow: 0 4px 12px rgba(10, 25, 47, 0.25) !important;
                        transform: translateY(-1px);
                    }
                    </style>
                    <div class="spmi-filters-container mb-4 d-flex flex-column gap-2">
                        <!-- Baris Filter Kategori -->
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="text-muted fw-bold me-1" style="font-size:0.8rem;min-width:65px;">Kategori:</span>
                            <button type="button" class="btn-filter-pill spmi-category-pill <?= $kategori_filter === '' ? 'active' : '' ?>" data-kategori="">
                                Semua Dokumen
                            </button>
                            <?php foreach ($allowed_kategori as $kat): ?>
                            <button type="button" class="btn-filter-pill spmi-category-pill <?= $kategori_filter === $kat ? 'active' : '' ?>" data-kategori="<?= htmlspecialchars($kat) ?>">
                                <?= htmlspecialchars($kat) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Baris Filter Tahun Rilis -->
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="text-muted fw-bold me-1" style="font-size:0.8rem;min-width:65px;">Tahun:</span>
                            <button type="button" class="btn-filter-pill spmi-year-pill <?= ($tahun_filter === '' || $tahun_filter === 'all') ? 'active' : '' ?>" data-tahun="">
                                Semua Tahun
                            </button>
                            <button type="button" class="btn-filter-pill spmi-year-pill <?= $tahun_filter === 'breakdown' ? 'active' : '' ?>" data-tahun="breakdown">
                                <i class="bi bi-layers-half me-1"></i> Breakdown Per Tahun
                            </button>
                            <?php foreach ($tahun_list as $th): ?>
                            <button type="button" class="btn-filter-pill spmi-year-pill <?= (string)$tahun_filter === (string)$th ? 'active' : '' ?>" data-tahun="<?= $th ?>">
                                Tahun <?= $th ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Container Dokumen Mutu -->
                    <div id="spmiDocListContainer" style="transition:opacity 0.2s ease;">
                        <?php renderSpmiDokumenYearGroups($dokumen_all, $tahun_filter, false); ?>
                    </div>
                </div>
            </section>

            <script>
            (function() {
                var activeCategory = '<?= addslashes($kategori_filter) ?>';
                var activeYear     = '<?= addslashes($tahun_filter) ?>';
                var searchTimer    = null;
                var allYearsExpanded = false;

                function fetchSpmiDocs() {
                    var searchInput = document.getElementById('spmiDocSearchInput');
                    var q = searchInput ? searchInput.value.trim() : '';
                    var container = document.getElementById('spmiDocListContainer');
                    var badge = document.getElementById('spmiDocCountBadge');
                    if (container) {
                        container.style.opacity = '0.4';
                    }

                    var url = 'spmi.php?ajax=dokumen&kategori=' + encodeURIComponent(activeCategory) + '&tahun=' + encodeURIComponent(activeYear) + '&q=' + encodeURIComponent(q);
                    fetch(url)
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            if (container) {
                                container.innerHTML = data.html;
                                container.style.opacity = '1';
                                bindAccordionToggle();
                            }
                            if (badge) {
                                badge.innerText = data.count + ' Dokumen';
                            }
                        })
                        .catch(function(err) {
                            if (container) container.style.opacity = '1';
                            console.error('Gagal memuat dokumen via AJAX:', err);
                        });
                }

                // Filter Kategori pills
                document.querySelectorAll('.spmi-category-pill').forEach(function(pill) {
                    pill.addEventListener('click', function(e) {
                        e.preventDefault();
                        document.querySelectorAll('.spmi-category-pill').forEach(function(p) { p.classList.remove('active'); });
                        this.classList.add('active');
                        activeCategory = this.getAttribute('data-kategori') || '';
                        fetchSpmiDocs();
                    });
                });

                // Filter Tahun pills
                document.querySelectorAll('.spmi-year-pill').forEach(function(pill) {
                    pill.addEventListener('click', function(e) {
                        e.preventDefault();
                        document.querySelectorAll('.spmi-year-pill').forEach(function(p) { p.classList.remove('active'); });
                        this.classList.add('active');
                        activeYear = this.getAttribute('data-tahun') || '';
                        fetchSpmiDocs();
                    });
                });

                // Search input debounced
                var searchInput = document.getElementById('spmiDocSearchInput');
                if (searchInput) {
                    searchInput.addEventListener('input', function() {
                        clearTimeout(searchTimer);
                        searchTimer = setTimeout(fetchSpmiDocs, 280);
                    });
                }

                // Bind tombol Buka/Tutup Semua Tahun pada mode accordion breakdown
                function bindAccordionToggle() {
                    var btnToggleAll = document.getElementById('btnToggleAllSpmiYears');
                    if (btnToggleAll) {
                        btnToggleAll.addEventListener('click', function() {
                            var collapses = document.querySelectorAll('#accordionSpmiDokumen .accordion-collapse');
                            var buttons = document.querySelectorAll('#accordionSpmiDokumen .accordion-button');
                            allYearsExpanded = !allYearsExpanded;
                            collapses.forEach(function(col) {
                                if (allYearsExpanded) {
                                    col.classList.add('show');
                                } else {
                                    col.classList.remove('show');
                                }
                            });
                            buttons.forEach(function(btn) {
                                if (allYearsExpanded) {
                                    btn.classList.remove('collapsed');
                                    btn.setAttribute('aria-expanded', 'true');
                                } else {
                                    btn.classList.add('collapsed');
                                    btn.setAttribute('aria-expanded', 'false');
                                }
                            });
                            var btnText = document.getElementById('btnToggleAllSpmiYearsText');
                            if (btnText) {
                                btnText.innerText = allYearsExpanded ? 'Tutup Semua Tahun' : 'Buka Semua Tahun';
                            }
                        });
                    }
                }
                bindAccordionToggle();
            })();
            </script>
            <?php
            break;
    }
}

/**
 * Render Dokumen Mutu Terkelompok Berdasarkan Tahun (Flat Table atau Breakdown Accordion / Per Tahun)
 */
function renderSpmiDokumenYearGroups($docs, $active_year = '', $is_searching = false) {
    if (empty($docs)) {
        ?>
        <div class="card p-5 text-center border-0 rounded-4 shadow-sm" style="background:#ffffff;border:1.5px dashed var(--border) !important;">
            <i class="bi bi-file-earmark-x" style="font-size:3rem;color:#94a3b8;opacity:0.6;"></i>
            <h5 class="mt-3 fw-bold text-navy">Tidak Ada Dokumen Mutu Ditemukan</h5>
            <p class="text-muted small mb-0">Coba ubah kata kunci pencarian atau ganti filter kategori/tahun di atas.</p>
        </div>
        <?php
        return;
    }

    // MODE 1: TAMPILAN UTAMA (Default: Langsung Menampilkan Semua Dokumen)
    if ($active_year === '' || $active_year === 'all') {
        ?>
        <div class="card border-0 rounded-4 shadow-sm" style="overflow:hidden;border:1.5px solid #E2E8F0 !important;background:#ffffff;">
            <div class="table-responsive mb-0">
                <table class="doc-table mb-0">
                    <thead>
                        <tr>
                            <th style="width:55px;text-align:center;">No</th>
                            <th>Nama Dokumen Mutu</th>
                            <th style="width:160px;">Kategori</th>
                            <th style="width:160px;">Tanggal Rilis</th>
                            <th style="width:140px;text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($docs as $row_no => $d): ?>
                            <?php renderSpmiDocRowHtml($d, $row_no + 1); ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return;
    }

    // MODE 2: TAHUN SPESIFIK (Misal klik "2026", "2024", dll)
    if ($active_year !== 'breakdown' && is_numeric($active_year)) {
        ?>
        <div class="card border-0 rounded-4 shadow-sm mb-3" style="overflow:hidden;border:1.5px solid #E2E8F0 !important;background:#ffffff;">
            <div class="py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background-color:#F8FAFC;border-bottom:1.5px solid #E2E8F0;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-calendar3-range-fill text-primary" style="font-size:1.15rem;"></i>
                    <span class="fw-bold text-navy" style="font-size:1.05rem;">Dokumen Mutu Tahun <?= htmlspecialchars($active_year) ?></span>
                </div>
                <span class="badge bg-white text-navy border px-3 py-1 rounded-pill fw-bold" style="font-size:0.78rem;">
                    <?= count($docs) ?> Dokumen Mutu
                </span>
            </div>
            <div class="table-responsive mb-0">
                <table class="doc-table mb-0">
                    <thead>
                        <tr>
                            <th style="width:55px;text-align:center;">No</th>
                            <th>Nama Dokumen Mutu</th>
                            <th style="width:160px;">Kategori</th>
                            <th style="width:160px;">Tanggal Rilis</th>
                            <th style="width:140px;text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($docs as $row_no => $d): ?>
                            <?php renderSpmiDocRowHtml($d, $row_no + 1); ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return;
    }

    // MODE 3: BREAKDOWN PER TAHUN (Accordion)
    // Kelompokkan dokumen per tahun rilis resmi
    $by_year = [];
    foreach ($docs as $d) {
        $th = !empty($d['tanggal_rilis']) ? date('Y', strtotime($d['tanggal_rilis'])) : date('Y', strtotime($d['created_at']));
        $by_year[$th][] = $d;
    }
    krsort($by_year);

    $total_years = count($by_year);
    $idx = 0;
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="small text-muted" id="spmiYearStatusText">
            <i class="bi bi-info-circle me-1"></i> Dokumen dikelompokkan berdasarkan tahun rilis resmi. Klik judul tahun untuk membuka/menutup daftar berkas.
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex align-items-center gap-1" id="btnToggleAllSpmiYears" style="border-radius:20px;font-size:0.78rem;font-weight:600;padding:0.35rem 0.85rem;">
            <i class="bi bi-arrows-expand"></i> <span id="btnToggleAllSpmiYearsText">Buka Semua Tahun</span>
        </button>
    </div>

    <div class="accordion accordion-lpm" id="accordionSpmiDokumen">
        <?php foreach ($by_year as $th => $docs_in_year): $idx++; ?>
        <?php
        $is_open = ($is_searching || $idx === 1);
        $collapse_id = 'collapseSpmiTh_' . $th;
        ?>
        <div class="accordion-item border-0 mb-3 rounded-4 shadow-sm spmi-year-accordion" style="overflow:hidden;border:1.5px solid #E2E8F0 !important;">
            <h2 class="accordion-header" id="headingSpmiTh_<?= $th ?>">
                <button class="accordion-button fw-bold py-3 <?= $is_open ? '' : 'collapsed' ?>" 
                        type="button" 
                        data-bs-toggle="collapse" 
                        data-bs-target="#<?= $collapse_id ?>" 
                        aria-expanded="<?= $is_open ? 'true' : 'false' ?>"
                        style="background-color:#F8FAFC;color:var(--navy);box-shadow:none;">
                    <div class="d-flex align-items-center justify-content-between w-100 me-3 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-calendar3-range-fill text-primary" style="font-size:1.15rem;"></i>
                            <span style="font-size:1.05rem;letter-spacing:0.2px;">Dokumen Mutu Tahun <?= $th ?></span>
                        </div>
                        <span class="badge bg-white text-navy border px-3 py-1 rounded-pill fw-bold" style="font-size:0.78rem;">
                            <?= count($docs_in_year) ?> Dokumen Mutu
                        </span>
                    </div>
                </button>
            </h2>
            <div id="<?= $collapse_id ?>" class="accordion-collapse collapse <?= $is_open ? 'show' : '' ?>">
                <div class="accordion-body p-0">
                    <div class="table-responsive">
                        <table class="doc-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width:55px;text-align:center;">No</th>
                                    <th>Nama Dokumen Mutu</th>
                                    <th style="width:160px;">Kategori</th>
                                    <th style="width:160px;">Tanggal Rilis</th>
                                    <th style="width:140px;text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docs_in_year as $row_no => $d): ?>
                                    <?php renderSpmiDocRowHtml($d, $row_no + 1); ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * Render Baris HTML Dokumen Mutu SPMI (Tanpa Badge Dibatasi)
 */
function renderSpmiDocRowHtml($d, $no) {
    $file_full = __DIR__ . '/../uploads/dokumen/' . ($d['file_path'] ?? '');
    $file_url  = SITE_URL . '/uploads/dokumen/' . htmlspecialchars($d['file_path'] ?? '');
    $ext       = strtolower(pathinfo($d['file_path'] ?? '', PATHINFO_EXTENSION));
    $is_pdf    = ($ext === 'pdf');
    $has_file  = !empty($d['file_path']) && file_exists($file_full);

    $kat_class = 'cat-standar';
    $k_lower   = strtolower($d['kategori'] ?? '');
    if (strpos($k_lower, 'kebijakan') !== false) $kat_class = 'cat-kebijakan';
    elseif (strpos($k_lower, 'manual') !== false) $kat_class = 'cat-manual';
    elseif (strpos($k_lower, 'formulir') !== false) $kat_class = 'cat-formulir';
    elseif (strpos($k_lower, 'standar') !== false) $kat_class = 'cat-standar';
    ?>
    <tr>
        <td style="color:var(--text-muted);font-size:0.85rem;text-align:center;font-weight:600;"><?= $no ?></td>
        <td>
            <?php if ($has_file && $is_pdf): ?>
            <a href="javascript:void(0)" onclick="openPdfViewer('<?= $file_url ?>', '<?= addslashes(htmlspecialchars($d['nama_dokumen'])) ?>', <?= (int)($d['is_restricted'] ?? 0) ?>, <?= (int)($d['max_preview_pages'] ?? 3) ?>, '<?= addslashes(htmlspecialchars($d['allowed_domains'] ?? '@unika.ac.id,@student.unika.ac.id')) ?>')" style="font-weight:700;color:var(--navy);text-decoration:none;display:inline-block;line-height:1.4;">
                <?= htmlspecialchars($d['nama_dokumen']) ?>
            </a>
            <?php elseif ($has_file): ?>
            <a href="<?= $file_url ?>" download style="font-weight:700;color:var(--navy);text-decoration:none;display:inline-block;line-height:1.4;">
                <?= htmlspecialchars($d['nama_dokumen']) ?>
            </a>
            <?php else: ?>
            <div style="font-weight:700;color:var(--navy);line-height:1.4;"><?= htmlspecialchars($d['nama_dokumen']) ?></div>
            <?php endif; ?>
            <?php if (!empty($d['deskripsi'])): ?>
            <div style="font-size:0.78rem;color:var(--text-muted);margin-top:2px;" class="text-truncate"><?= htmlspecialchars($d['deskripsi']) ?></div>
            <?php endif; ?>
        </td>
        <td>
            <span class="doc-cat-badge <?= $kat_class ?>"><?= htmlspecialchars($d['kategori']) ?></span>
        </td>
        <td style="font-size:0.85rem;color:var(--text-muted);white-space:nowrap;">
            <div class="fw-semibold text-dark"><?= formatTanggal($d['tanggal_rilis'] ?: $d['created_at']) ?></div>
        </td>
        <td style="text-align:center;">
            <?php if ($has_file): ?>
                <?php if ($is_pdf): ?>
                <button type="button" class="btn-download" onclick="openPdfViewer('<?= $file_url ?>', '<?= addslashes(htmlspecialchars($d['nama_dokumen'])) ?>', <?= (int)($d['is_restricted'] ?? 0) ?>, <?= (int)($d['max_preview_pages'] ?? 3) ?>, '<?= addslashes(htmlspecialchars($d['allowed_domains'] ?? '@unika.ac.id,@student.unika.ac.id')) ?>')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Buka PDF
                </button>
                <?php else: ?>
                <a href="<?= $file_url ?>" class="btn-download" download>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Unduh
                </a>
                <?php endif; ?>
            <?php else: ?>
            <span style="font-size:0.8rem;color:var(--text-muted);font-style:italic;">Tersedia di LPM</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php
}

function handleSpmiDokumenAjax() {
    $db       = getDB();
    $kategori = trim($_GET['kategori'] ?? '');
    $tahun    = trim($_GET['tahun'] ?? '');
    $q        = trim($_GET['q'] ?? '');

    // Cek ketersediaan tanggal_rilis
    static $has_tanggal_rilis = null;
    if ($has_tanggal_rilis === null) {
        try {
            $check_col = $db->query("SHOW COLUMNS FROM dokumen LIKE 'tanggal_rilis'")->fetch();
            $has_tanggal_rilis = !empty($check_col);
        } catch (Exception $e) {
            $has_tanggal_rilis = false;
        }
    }
    $dateExpr = $has_tanggal_rilis ? "COALESCE(tanggal_rilis, created_at)" : "created_at";

    $sql = "SELECT * FROM dokumen WHERE 1=1";
    $params = [];

    if ($kategori !== '' && $kategori !== 'Semua') {
        $sql .= " AND (kategori = ? OR kategori LIKE ?)";
        $params[] = $kategori;
        $params[] = "%$kategori%";
    }

    if ($tahun !== '' && $tahun !== 'breakdown' && is_numeric($tahun)) {
        $sql .= " AND YEAR($dateExpr) = ?";
        $params[] = (int)$tahun;
    }

    if ($q !== '') {
        $sql .= " AND (nama_dokumen LIKE ? OR deskripsi LIKE ?)";
        $params[] = "%$q%";
        $params[] = "%$q%";
    }

    $sql .= " ORDER BY $dateExpr DESC, id DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_start();
    renderSpmiDokumenYearGroups($docs, $tahun, !empty($q));
    $html = ob_get_clean();

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'count'   => count($docs),
        'html'    => $html
    ]);
    exit;
}
