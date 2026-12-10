<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$current_slug = trim($_GET['slug'] ?? '');

$nav_main_pages = [];
$nav_dropdown_pages = [];
try {
    $db_nav = getDB();
    $nav_main_pages = $db_nav->query("SELECT id, judul, slug, nav_label FROM pages WHERE show_in_nav = 1 AND (custom_url IS NULL OR custom_url = '') AND (nav_position = 'main' OR nav_position IS NULL OR nav_position = '') AND status = 'publish' ORDER BY urutan ASC, judul ASC")->fetchAll();
    $nav_dropdown_pages = $db_nav->query("SELECT id, judul, slug, nav_label FROM pages WHERE show_in_nav = 1 AND (custom_url IS NULL OR custom_url = '') AND nav_position = 'dropdown' AND status = 'publish' ORDER BY urutan ASC, judul ASC")->fetchAll();
} catch (Exception $e) {
    $nav_main_pages = [];
    $nav_dropdown_pages = [];
}

$nav_brand_title    = getPengaturan('navbar_brand_title', 'Lembaga Penjaminan Mutu');
$nav_brand_subtitle = getPengaturan('navbar_brand_subtitle', 'Universitas Katolik Soegijapranata');

$full_nav_catalog = getNavbarPagesCatalog(true);
$slot_defaults    = getNavbarSlotDefaults();

$dropdown_groups_config = [
    'profil' => [
        'id'            => 'navbarProfil',
        'cat_key'       => 'nav_cat_profil',
        'cat_default'   => 'Tata Kelola & Organisasi',
        'cat_icon'      => 'bi-shield-check',
        'menu_class'    => 'dropdown-menu whimsical-dropdown',
        'menu_style'    => 'min-width:270px;',
        'grid_style'    => 'grid-template-columns: 1fr;',
        'slots'         => ['nav_slot_profil_1', 'nav_slot_profil_2', 'nav_slot_profil_3', 'nav_slot_profil_4'],
    ],
    'spmi' => [
        'id'            => 'navbarSpmi',
        'cat_key'       => 'nav_cat_spmi',
        'cat_default'   => 'Sistem Penjaminan Mutu',
        'cat_icon'      => 'bi-diagram-3-fill',
        'menu_class'    => 'dropdown-menu whimsical-dropdown',
        'menu_style'    => 'min-width:280px;',
        'grid_style'    => 'grid-template-columns: 1fr;',
        'slots'         => ['nav_slot_spmi_1', 'nav_slot_spmi_2', 'nav_slot_spmi_3', 'nav_slot_spmi_4'],
    ],
    'ami' => [
        'id'            => 'navbarAmi',
        'cat_key'       => 'nav_cat_ami',
        'cat_default'   => 'Audit Mutu Internal',
        'cat_icon'      => 'bi-shield-check',
        'menu_class'    => 'dropdown-menu whimsical-dropdown',
        'menu_style'    => 'min-width:300px;',
        'grid_style'    => 'grid-template-columns: 1fr;',
        'slots'         => ['nav_slot_ami_1', 'nav_slot_ami_2', 'nav_slot_ami_3'],
    ],
    'akreditasi' => [
        'id'            => 'navbarAkreditasi',
        'cat_key'       => 'nav_cat_akreditasi',
        'cat_default'   => 'Status & Rekognisi Mutu',
        'cat_icon'      => 'bi-patch-check-fill',
        'menu_class'    => 'dropdown-menu whimsical-dropdown',
        'menu_style'    => '',
        'grid_style'    => '',
        'slots'         => ['nav_slot_akred_1', 'nav_slot_akred_2', 'nav_slot_akred_3', 'nav_slot_akred_4', 'nav_slot_akred_5'],
    ],
    'faq' => [
        'id'            => 'navbarFAQ',
        'cat_key'       => 'nav_cat_faq',
        'cat_default'   => 'Pusat Pengetahuan & Edukasi',
        'cat_icon'      => 'bi-lightbulb-fill',
        'menu_class'    => 'dropdown-menu whimsical-dropdown whimsical-dropdown-faq',
        'menu_style'    => '',
        'grid_style'    => '',
        'slots'         => ['nav_slot_faq_1', 'nav_slot_faq_2', 'nav_slot_faq_3', 'nav_slot_faq_4', 'nav_slot_faq_5'],
    ],
    'layanan' => [
        'id'            => 'navbarLayanan',
        'cat_key'       => 'nav_cat_layanan',
        'cat_default'   => 'Layanan & Kemitraan Mutu',
        'cat_icon'      => 'bi-briefcase-fill',
        'menu_class'    => 'dropdown-menu dropdown-menu-end whimsical-dropdown',
        'menu_style'    => 'min-width:340px;',
        'grid_style'    => 'grid-template-columns: 1fr;',
        'slots'         => ['nav_slot_layanan_1', 'nav_slot_layanan_2', 'nav_slot_layanan_3', 'nav_slot_layanan_4', 'nav_slot_layanan_5'],
    ],
];

// Kumpulkan slug halaman dinamis yang sudah dimasukkan ke slot navbar agar tidak tampil ganda di menu otomatis
$assigned_dynamic_slugs = [];
foreach ($slot_defaults as $slot_key => $default_val) {
    $chosen = getPengaturan($slot_key, $default_val);
    if (strpos($chosen, 'page_slug:') === 0 && isset($full_nav_catalog[$chosen]) && !empty($full_nav_catalog[$chosen]['is_ready'])) {
        $assigned_dynamic_slugs[] = substr($chosen, 10);
    }
}
?>
<nav id="main-navbar" class="navbar navbar-expand-xl sticky-top">
    <div class="container-fluid px-lg-4">
        <!-- Brand Logo & Name -->
        <a class="navbar-brand" href="<?= SITE_URL ?>/">
            <div class="brand-logo-wrap">
                <img src="<?= SITE_URL ?>/assets/images/logo-unika.png" alt="Logo UNIKA Soegijapranata" class="brand-logo-img">
            </div>
            <div class="brand-text-wrap">
                <div class="brand-title"><?= e($nav_brand_title) ?></div>
                <?php if ($nav_brand_subtitle !== ''): ?>
                <div class="brand-subtitle"><?= e($nav_brand_subtitle) ?></div>
                <?php endif; ?>
            </div>
        </a>

        <!-- Hamburger Toggler for Mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navigation Items -->
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto align-items-xl-center">

                <?php for ($slot_idx = 1; $slot_idx <= 7; $slot_idx++):
                    $slot_key    = 'nav_slot_main_' . $slot_idx;
                    $chosen_key  = getPengaturan($slot_key, $slot_defaults[$slot_key]);
                    if ($chosen_key === '__none__' || !isset($full_nav_catalog[$chosen_key])) continue;
                    $item = $full_nav_catalog[$chosen_key];
                    if (empty($item['is_ready'])) continue;
                    if (!empty($item['visibility_slug']) && !isPageNavVisible($item['visibility_slug'])) continue;

                    $is_cta = ($chosen_key === 'layanan_group');
                    $grp_name = $item['dropdown_group'] ?? '';
                    if ($grp_name !== '' && isset($dropdown_groups_config[$grp_name])):
                        $grp_cfg = $dropdown_groups_config[$grp_name];
                        $sub_items = [];
                        $any_child_active = false;
                        foreach ($grp_cfg['slots'] as $sub_slot) {
                            $sub_chosen = getPengaturan($sub_slot, $slot_defaults[$sub_slot] ?? '__none__');
                            if ($sub_chosen === '__none__' || !isset($full_nav_catalog[$sub_chosen])) continue;
                            $sub_meta = $full_nav_catalog[$sub_chosen];
                            if (empty($sub_meta['is_ready'])) continue;
                            $sub_active = isNavbarCatalogItemActive($sub_chosen, $current_page, $current_slug);
                            if ($sub_active) $any_child_active = true;
                            $sub_items[] = [
                                'meta'   => $sub_meta,
                                'active' => $sub_active,
                            ];
                        }
                        $top_active = isNavbarCatalogItemActive($chosen_key, $current_page, $current_slug) || $any_child_active;
                        if (!empty($sub_items)):
                ?>
                <li class="nav-item dropdown nav-hover-dropdown">
                    <a class="nav-link <?= $is_cta ? 'nav-cta ' : '' ?>dropdown-toggle <?= $top_active ? 'active' : '' ?>" href="<?= e($item['url']) ?>" id="<?= e($grp_cfg['id']) ?>" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?= e($item['nav_label']) ?>
                    </a>
                    <div class="<?= e($grp_cfg['menu_class']) ?>" aria-labelledby="<?= e($grp_cfg['id']) ?>"<?= $grp_cfg['menu_style'] !== '' ? ' style="' . e($grp_cfg['menu_style']) . '"' : '' ?>>
                        <div class="whimsical-category-label">
                            <i class="bi <?= e($grp_cfg['cat_icon']) ?>"></i> <?= e(getPengaturan($grp_cfg['cat_key'], $grp_cfg['cat_default'])) ?>
                        </div>
                        <div class="whimsical-grid"<?= $grp_cfg['grid_style'] !== '' ? ' style="' . e($grp_cfg['grid_style']) . '"' : '' ?>>
                            <?php foreach ($sub_items as $si): $sm = $si['meta']; ?>
                            <a href="<?= e($sm['url']) ?>" class="whimsical-item <?= $si['active'] ? 'active' : '' ?>">
                                <div class="whimsical-icon-wrap"<?= !empty($sm['icon_style']) ? ' style="' . e($sm['icon_style']) . '"' : '' ?>>
                                    <i class="bi <?= e($sm['icon']) ?>"></i>
                                </div>
                                <div class="whimsical-item-body">
                                    <div class="whimsical-item-title"><?= e($sm['nav_label']) ?></div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link <?= $is_cta ? 'nav-cta ' : '' ?><?= $top_active ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
                        <?= e($item['nav_label']) ?>
                    </a>
                </li>
                <?php endif; ?>
                <?php else:
                    $is_active = isNavbarCatalogItemActive($chosen_key, $current_page, $current_slug);
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= $is_cta ? 'nav-cta ' : '' ?><?= $is_active ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
                        <?= e($item['nav_label']) ?>
                    </a>
                </li>
                <?php endif; endfor; ?>

                <!-- Direct Main Navbar Pages (otomatis jika belum dipetakan manual di atas) -->
                <?php foreach ($nav_main_pages as $nmp):
                    if (in_array($nmp['slug'], $assigned_dynamic_slugs, true)) continue;
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page === 'page' && $current_slug === $nmp['slug']) ? 'active' : '' ?>" href="<?= SITE_URL ?>/page.php?slug=<?= e($nmp['slug']) ?>">
                        <?= e($nmp['nav_label'] ?: $nmp['judul']) ?>
                    </a>
                </li>
                <?php endforeach; ?>

                <!-- Dropdown Custom Pages -->
                <?php
                $visible_dropdown_pages = array_filter($nav_dropdown_pages, static function ($ndp) use ($assigned_dynamic_slugs) {
                    return !in_array($ndp['slug'], $assigned_dynamic_slugs, true);
                });
                ?>
                <?php if (!empty($visible_dropdown_pages)): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= $current_page === 'page' ? 'active' : '' ?>" href="#" id="navbarCustomPages" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Lainnya
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navbarCustomPages" style="border-radius:10px;border:1px solid var(--border);padding:0.5rem;">
                        <?php foreach ($visible_dropdown_pages as $ndp): ?>
                        <li>
                            <a class="dropdown-item py-2 px-3 <?= ($current_page === 'page' && $current_slug === $ndp['slug']) ? 'active font-weight-bold' : '' ?>" href="<?= SITE_URL ?>/page.php?slug=<?= e($ndp['slug']) ?>" style="border-radius:6px;font-size:0.85rem;">
                                <?= e($ndp['nav_label'] ?: $ndp['judul']) ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- Slot 8: CTA Akhir (Layanan atau halaman pilihan) -->
                <?php
                $slot8_key    = 'nav_slot_main_8';
                $chosen_8     = getPengaturan($slot8_key, $slot_defaults[$slot8_key]);
                if ($chosen_8 !== '__none__' && isset($full_nav_catalog[$chosen_8])):
                    $item8 = $full_nav_catalog[$chosen_8];
                    $can_show_8 = !empty($item8['is_ready']) && (empty($item8['visibility_slug']) || isPageNavVisible($item8['visibility_slug']));
                    if ($can_show_8):
                        $grp8 = $item8['dropdown_group'] ?? '';
                        if ($grp8 !== '' && isset($dropdown_groups_config[$grp8])):
                            $grp_cfg = $dropdown_groups_config[$grp8];
                            $sub_items_8 = [];
                            $any_child_active_8 = false;
                            foreach ($grp_cfg['slots'] as $sub_slot) {
                                $sub_chosen = getPengaturan($sub_slot, $slot_defaults[$sub_slot] ?? '__none__');
                                if ($sub_chosen === '__none__' || !isset($full_nav_catalog[$sub_chosen])) continue;
                                $sub_meta = $full_nav_catalog[$sub_chosen];
                                if (empty($sub_meta['is_ready'])) continue;
                                $sub_active = isNavbarCatalogItemActive($sub_chosen, $current_page, $current_slug);
                                if ($sub_active) $any_child_active_8 = true;
                                $sub_items_8[] = [
                                    'meta'   => $sub_meta,
                                    'active' => $sub_active,
                                ];
                            }
                            $top_active_8 = isNavbarCatalogItemActive($chosen_8, $current_page, $current_slug) || $any_child_active_8;
                            if (!empty($sub_items_8)):
                ?>
                <li class="nav-item dropdown nav-hover-dropdown">
                    <a class="nav-link nav-cta dropdown-toggle <?= $top_active_8 ? 'active' : '' ?>" href="<?= e($item8['url']) ?>" id="<?= e($grp_cfg['id']) ?>_cta" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="14" height="14" style="margin-right:4px;vertical-align:-1px;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                        <?= e($item8['nav_label']) ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end whimsical-dropdown" aria-labelledby="<?= e($grp_cfg['id']) ?>_cta" style="<?= e($grp_cfg['menu_style'] ?: 'min-width:340px;') ?>">
                        <div class="whimsical-category-label">
                            <i class="bi <?= e($grp_cfg['cat_icon']) ?>"></i> <?= e(getPengaturan($grp_cfg['cat_key'], $grp_cfg['cat_default'])) ?>
                        </div>
                        <div class="whimsical-grid"<?= $grp_cfg['grid_style'] !== '' ? ' style="' . e($grp_cfg['grid_style']) . '"' : '' ?>>
                            <?php foreach ($sub_items_8 as $si): $sm = $si['meta']; ?>
                            <a href="<?= e($sm['url']) ?>" class="whimsical-item <?= $si['active'] ? 'active' : '' ?>">
                                <div class="whimsical-icon-wrap"<?= !empty($sm['icon_style']) ? ' style="' . e($sm['icon_style']) . '"' : '' ?>>
                                    <i class="bi <?= e($sm['icon']) ?>"></i>
                                </div>
                                <div class="whimsical-item-body">
                                    <div class="whimsical-item-title"><?= e($sm['nav_label']) ?></div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link nav-cta <?= $top_active_8 ? 'active' : '' ?>" href="<?= e($item8['url']) ?>">
                        <?= e($item8['nav_label']) ?>
                    </a>
                </li>
                <?php endif; ?>
                <?php else:
                    $is_active_8 = isNavbarCatalogItemActive($chosen_8, $current_page, $current_slug);
                ?>
                <li class="nav-item">
                    <a class="nav-link nav-cta <?= $is_active_8 ? 'active' : '' ?>" href="<?= e($item8['url']) ?>">
                        <?= e($item8['nav_label']) ?>
                    </a>
                </li>
                <?php endif; endif; endif; ?>

            </ul>
        </div>
    </div>
</nav>

<?php if (!empty($GLOBALS['lpm_admin_draft_preview'])): ?>
<!-- Admin Draft Notice Banner -->
<div style="background:#FEF3C7;border-bottom:1.5px solid #FDE68A;padding:0.65rem 1rem;font-size:0.85rem;color:#92400E;text-align:center;position:relative;z-index:999;">
    <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
            <strong>Mode Pratinjau Admin:</strong> Halaman <em><?= e($GLOBALS['lpm_admin_draft_preview']['judul']) ?></em> ini berstatus <strong>DRAF (Disembunyikan)</strong> dan tidak dapat diakses oleh publik umum.
        </div>
        <a href="<?= SITE_URL ?>/admin/page-list.php" class="btn btn-sm btn-warning text-dark fw-bold px-3 py-1" style="font-size:0.78rem;border-radius:6px;text-decoration:none;">
            Kelola Halaman &rarr;
        </a>
    </div>
</div>
<?php endif; ?>
