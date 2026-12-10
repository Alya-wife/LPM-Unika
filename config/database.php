<?php
date_default_timezone_set('Asia/Jakarta');
/**
 * Konfigurasi Database - LPM SCU
 * Koneksi PDO ke MySQL/MariaDB
 */
/**
 * ============================================================================
 * KONFIGURASI DATABASE & WEBSITE - LPM UNIKA
 * ============================================================================
 * Saat memindahkan website ke server/hosting baru, pemilik cukup menyesuaikan
 * parameter koneksi database dan URL di bawah ini:
 */

// 1. Database MySQL
define('DB_HOST', 'localhost');
define('DB_NAME', 'lpm_scu');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// 2. URL & Nama Website
define('SITE_NAME', 'LPM UNIKA');
define('SITE_URL', 'http://localhost/LPM'); // Sesuaikan dengan domain saat online (contoh: https://lpm.unika.ac.id)

define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');

// 3. Konfigurasi Google OAuth (Mendukung file .env, environment server, dan config/oauth.php)
if (file_exists(__DIR__ . '/../.env')) {
    $env_lines = @file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($env_lines) {
        foreach ($env_lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($env_key, $env_val) = explode('=', $line, 2);
                $env_key = trim($env_key);
                $env_val = trim($env_val, " \t\n\r\0\x0B\"'");
                if (!getenv($env_key)) {
                    putenv("$env_key=$env_val");
                    $_ENV[$env_key] = $env_val;
                    $_SERVER[$env_key] = $env_val;
                }
            }
        }
    }
}

if (file_exists(__DIR__ . '/oauth.local.php')) {
    require_once __DIR__ . '/oauth.local.php';
} elseif (file_exists(__DIR__ . '/oauth.php')) {
    require_once __DIR__ . '/oauth.php';
}

if (!defined('GOOGLE_CLIENT_ID')) {
    $env_client_id = getenv('GOOGLE_CLIENT_ID') ?: ($_ENV['GOOGLE_CLIENT_ID'] ?? ($_SERVER['GOOGLE_CLIENT_ID'] ?? ''));
    define('GOOGLE_CLIENT_ID', $env_client_id ?: '');
}
if (!defined('GOOGLE_CLIENT_SECRET')) {
    $env_client_secret = getenv('GOOGLE_CLIENT_SECRET') ?: ($_ENV['GOOGLE_CLIENT_SECRET'] ?? ($_SERVER['GOOGLE_CLIENT_SECRET'] ?? ''));
    define('GOOGLE_CLIENT_SECRET', $env_client_secret ?: '');
}

// Inisialisasi Sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek apakah pengguna saat ini masuk dengan akun Google Civitas UNIKA (@unika.ac.id)
 */
function isUnikaLoggedIn(): bool {
    return !empty($_SESSION['unika_user']) && !empty($_SESSION['unika_user']['email']);
}

/**
 * Dapatkan data akun Google Civitas UNIKA yang sedang aktif
 */
function getUnikaUser(): ?array {
    return $_SESSION['unika_user'] ?? null;
}

/**
 * Memvalidasi apakah alamat email merupakan email resmi instansi / institusi / kampus
 * Menolak email umum / gratisan / personal (seperti Gmail, Yahoo, Hotmail, Outlook pribadi, dsb.)
 * demi mencegah spam dan menjamin kredibilitas responden survei layanan.
 */
function isInstitutionalEmail(string $email): bool {
    $email = trim(strtolower($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return false;
    }
    $domain = trim($parts[1]);

    // 1. Ekstensi resmi institusi akademik, sekolah, militer, dan pemerintahan
    if (preg_match('/\.(ac\.id|edu|sch\.id|go\.id|mil\.id|gov|ac\.[a-z]{2,3}|edu\.[a-z]{2,3})$/i', $domain)) {
        return true;
    }

    // 2. Daftar domain email publik gratisan / personal / sekali pakai (disposable) yang dilarang
    $blockedDomains = [
        'gmail.com', 'googlemail.com',
        'yahoo.com', 'yahoo.co.id', 'yahoo.co.uk', 'yahoo.com.sg', 'ymail.com', 'rocketmail.com',
        'hotmail.com', 'hotmail.co.id', 'hotmail.co.uk', 'outlook.com', 'outlook.co.id', 'live.com', 'msn.com',
        'icloud.com', 'me.com', 'mac.com',
        'aol.com', 'aim.com',
        'zoho.com', 'zohomail.com',
        'proton.me', 'protonmail.com', 'pm.me',
        'mail.com', 'email.com', 'usa.com',
        'gmx.com', 'gmx.net', 'gmx.de',
        'yandex.com', 'yandex.ru',
        'tutanota.com', 'tuta.io', 'tuta.com',
        'fastmail.com', 'fastmail.fm',
        'hushmail.com', 'inbox.com', 'lycos.com',
        // Disposable / temporary spam domains
        'mailinator.com', 'tempmail.com', '10minutemail.com', 'guerrillamail.com',
        'sharklasers.com', 'throwawaymail.com', 'dispostable.com', 'trashmail.com',
        'temp-mail.org', 'fakeinbox.com', 'getnada.com', 'yopmail.com', 'burnermail.io'
    ];

    foreach ($blockedDomains as $blocked) {
        if ($domain === $blocked || (strlen($domain) > strlen($blocked) && substr($domain, -strlen('.' . $blocked)) === '.' . $blocked)) {
            return false;
        }
    }

    // Domain harus memiliki format valid (memiliki titik dan bukan dummy/test domain)
    if (strpos($domain, '.') === false || strpos($domain, 'localhost') !== false || strpos($domain, 'example.') !== false || strpos($domain, 'test.') !== false) {
        return false;
    }

    return true;
}


/**
 * Konversi dan simpan file gambar yang diunggah ke format WebP berkualitas HD (terkompresi ringan & tajam)
 *
 * @param string $sourceTmpPath Path temporer file ($_FILES['...']['tmp_name']) atau path file lokal
 * @param string $targetDir Direktori tujuan (misal __DIR__ . '/../uploads/berita/')
 * @param string $prefix Prefix nama file (misal 'cover_', 'slide_', 'tim_')
 * @param int $quality Kualitas WebP (default 85 untuk kualitas HD tajam namun ukuran file sangat kecil)
 * @param int $maxWidth Lebar maksimal gambar dalam piksel (default 1920 untuk Full HD)
 * @return string|false Nama file baru (.webp) jika sukses, false jika gagal
 */
function convertAndSaveWebP(string $sourceTmpPath, string $targetDir, string $prefix = 'img_', int $quality = 85, int $maxWidth = 1920) {
    if (!file_exists($sourceTmpPath) || !is_readable($sourceTmpPath)) {
        return false;
    }

    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $imageInfo = @getimagesize($sourceTmpPath);
    if (!$imageInfo) {
        return false;
    }

    $mime = $imageInfo['mime'];
    $srcWidth = $imageInfo[0];
    $srcHeight = $imageInfo[1];

    // Buat image resource sesuai tipe mime
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $sourceImage = @imagecreatefromjpeg($sourceTmpPath);
            break;
        case 'image/png':
            $sourceImage = @imagecreatefrompng($sourceTmpPath);
            break;
        case 'image/webp':
            $sourceImage = @imagecreatefromwebp($sourceTmpPath);
            break;
        case 'image/gif':
            $sourceImage = @imagecreatefromgif($sourceTmpPath);
            break;
        default:
            $sourceImage = false;
            break;
    }

    if (!$sourceImage) {
        $ext = strtolower(pathinfo($sourceTmpPath, PATHINFO_EXTENSION) ?: 'jpg');
        $fallbackName = $prefix . uniqid() . '.' . $ext;
        $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $fallbackName;
        if (is_uploaded_file($sourceTmpPath)) {
            return move_uploaded_file($sourceTmpPath, $dest) ? $fallbackName : false;
        } else {
            return copy($sourceTmpPath, $dest) ? $fallbackName : false;
        }
    }

    // Koreksi orientasi EXIF (khusus foto smartphone yang sering terbalik)
    if (function_exists('exif_read_data') && ($mime === 'image/jpeg' || $mime === 'image/jpg')) {
        $exif = @exif_read_data($sourceTmpPath);
        if (!empty($exif['Orientation'])) {
            switch ($exif['Orientation']) {
                case 3:
                    $sourceImage = imagerotate($sourceImage, 180, 0);
                    break;
                case 6:
                    $sourceImage = imagerotate($sourceImage, -90, 0);
                    $tmpW = $srcWidth; $srcWidth = $srcHeight; $srcHeight = $tmpW;
                    break;
                case 8:
                    $sourceImage = imagerotate($sourceImage, 90, 0);
                    $tmpW = $srcWidth; $srcWidth = $srcHeight; $srcHeight = $tmpW;
                    break;
            }
        }
    }

    // Hitung dimensi baru (HD Resizing jika lebih besar dari maxWidth)
    if ($srcWidth > $maxWidth && $maxWidth > 0) {
        $targetWidth = $maxWidth;
        $targetHeight = (int)round(($srcHeight / $srcWidth) * $maxWidth);
    } else {
        $targetWidth = $srcWidth;
        $targetHeight = $srcHeight;
    }

    // Buat canvas gambar baru dengan penanganan transparansi alpha
    $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);
    imagealphablending($targetImage, false);
    imagesavealpha($targetImage, true);
    $transparent = imagecolorallocatealpha($targetImage, 0, 0, 0, 127);
    imagefilledrectangle($targetImage, 0, 0, $targetWidth, $targetHeight, $transparent);

    // Resampling berkualitas tinggi
    imagecopyresampled(
        $targetImage, $sourceImage,
        0, 0, 0, 0,
        $targetWidth, $targetHeight,
        $srcWidth, $srcHeight
    );

    // Simpan ke format WebP
    $newFileName = $prefix . uniqid() . '.webp';
    $targetFilePath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $newFileName;

    $saved = false;
    if (function_exists('imagewebp')) {
        $saved = imagewebp($targetImage, $targetFilePath, $quality);
    }

    imagedestroy($sourceImage);
    imagedestroy($targetImage);

    if ($saved && file_exists($targetFilePath)) {
        return $newFileName;
    }

    return false;
}

/**
 * Mengubah gambar (JPG, PNG, WEBP) menjadi dokumen PDF 1.4 murni PHP (menggunakan GD),
 * tanpa dependensi Imagick ataupun library pihak ketiga eksternal.
 */
function convertImageToPdf(string $imagePath, string $outputPdfPath): bool {
    if (!file_exists($imagePath) || !is_readable($imagePath)) {
        return false;
    }

    $imageInfo = @getimagesize($imagePath);
    if (!$imageInfo) {
        return false;
    }

    $width = $imageInfo[0];
    $height = $imageInfo[1];
    $mime = $imageInfo['mime'];

    // Load gambar menggunakan GD
    $gdImg = null;
    switch ($mime) {
        case 'image/jpeg':
            $gdImg = @imagecreatefromjpeg($imagePath);
            break;
        case 'image/png':
            $gdImg = @imagecreatefrompng($imagePath);
            break;
        case 'image/webp':
            $gdImg = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($imagePath) : null;
            break;
    }

    if (!$gdImg) {
        return false;
    }

    // Buat kanvas truecolor dengan background putih jika gambar memiliki transparansi
    $trueColor = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($trueColor, 255, 255, 255);
    imagefill($trueColor, 0, 0, $white);
    imagecopy($trueColor, $gdImg, 0, 0, 0, 0, $width, $height);
    imagedestroy($gdImg);

    // Encode ke buffer JPEG
    ob_start();
    imagejpeg($trueColor, null, 92);
    $jpegData = ob_get_clean();
    imagedestroy($trueColor);

    $imgLen = strlen($jpegData);

    // Dimensi halaman PDF dalam point (72 pt per inch)
    // Standar proporsional basis A4 (max 842 pt)
    if ($width >= $height) {
        $pdfW = 842.0;
        $pdfH = round(842.0 * ($height / $width), 2);
    } else {
        $pdfH = 842.0;
        $pdfW = round(842.0 * ($width / $height), 2);
    }

    $contentStream = "q\n" . sprintf("%.2f 0 0 %.2f 0 0 cm\n", $pdfW, $pdfH) . "/Im1 Do\nQ\n";
    $contentLen = strlen($contentStream);

    // Susun objek spesifikasi PDF 1.4
    $pdf = "%PDF-1.4\n";
    $offsets = [];

    // Objek 1: Catalog
    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    // Objek 2: Pages
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";

    // Objek 3: Page
    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$pdfW} {$pdfH}] /Resources << /XObject << /Im1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";

    // Objek 4: Image XObject (DCTDecode / JPEG Stream)
    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /XObject /Subtype /Image /Width {$width} /Height {$height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length {$imgLen} >>\nstream\n" . $jpegData . "\nendstream\nendobj\n";

    // Objek 5: Content stream
    $offsets[5] = strlen($pdf);
    $pdf .= "5 0 obj\n<< /Length {$contentLen} >>\nstream\n" . $contentStream . "endstream\nendobj\n";

    // xref table
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 6\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }

    // trailer
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

    return (file_put_contents($outputPdfPath, $pdf) !== false);
}

/**
 * Menyimpan file akreditasi (Sertifikat / SK). Jika file yang diupload bukan PDF (misal JPG, JPEG, PNG, WEBP),
 * otomatis dikonversi menjadi dokumen PDF (.pdf) sebelum disimpan ke direktori dan database.
 * Juga secara otomatis membuat thumbnail WebP pendamping agar pratinjau dokumen instan tetap cepat.
 *
 * @param string $sourceTmpPath Path file sementara (tmp_name)
 * @param string $targetDir Folder tujuan penyimpanan
 * @param string $prefix Prefix penamaan file
 * @param string|null $originalName Nama file asli dari user ($_FILES['...']['name'])
 * @return string|false Nama file PDF yang tersimpan, atau false jika gagal.
 */
function saveOrConvertToPdf(string $sourceTmpPath, string $targetDir, string $prefix = 'akred_', ?string $originalName = null) {
    if (!file_exists($sourceTmpPath) || !is_readable($sourceTmpPath)) {
        return false;
    }

    $targetDir = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR;
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0777, true);
    }

    $ext = '';
    if ($originalName) {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    }
    if (!$ext) {
        $imgInfo = @getimagesize($sourceTmpPath);
        if ($imgInfo && !empty($imgInfo['mime'])) {
            $mimeMap = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            $ext = $mimeMap[$imgInfo['mime']] ?? '';
        }
    }

    $baseName = $prefix . time() . '_' . uniqid();

    // 1. Jika sudah PDF, langsung simpan file PDF
    if ($ext === 'pdf') {
        $targetFileName = $baseName . '.pdf';
        $destPath = $targetDir . $targetFileName;
        if (move_uploaded_file($sourceTmpPath, $destPath) || copy($sourceTmpPath, $destPath)) {
            return $targetFileName;
        }
        return false;
    }

    // 2. Jika bukan PDF (Gambar: JPG, JPEG, PNG, WEBP), otomatis ubah menjadi PDF!
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        $targetFileName = $baseName . '.pdf';
        $destPath = $targetDir . $targetFileName;
        $converted = convertImageToPdf($sourceTmpPath, $destPath);
        if ($converted && file_exists($destPath)) {
            // Buat file thumbnail .webp dengan nama basename yang sama untuk preview instan
            $thumbPath = $targetDir . $baseName . '.webp';
            if ($ext === 'webp') {
                @copy($sourceTmpPath, $thumbPath);
            } else {
                $gdImg = ($ext === 'png') ? @imagecreatefrompng($sourceTmpPath) : @imagecreatefromjpeg($sourceTmpPath);
                if ($gdImg && function_exists('imagewebp')) {
                    @imagewebp($gdImg, $thumbPath, 85);
                    imagedestroy($gdImg);
                }
            }
            return $targetFileName;
        }
    }

    return false;
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = DB_HOST;
        $dsn = "mysql:host=" . $host . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Jika gagal dengan error 2002 (UNIX socket missing di Linux hosting), fallback otomatis ke TCP 127.0.0.1
            if (strpos($e->getMessage(), '2002') !== false && $host !== '127.0.0.1') {
                try {
                    $dsnFallback = "mysql:host=127.0.0.1;port=3306;dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                    $pdo = new PDO($dsnFallback, DB_USER, DB_PASS, $options);
                } catch (PDOException $e2) {
                    die(json_encode(['error' => 'Database connection failed: ' . $e2->getMessage()]));
                }
            } else {
                die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
            }
        }
    }
    static $schema_checked = false;
    if (!$schema_checked && $pdo !== null) {
        $schema_checked = true;
        ensureLpmRevision2026Schema($pdo);
    }
    return $pdo;
}

// Helper: Sanitize output
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Helper: Redirect
function redirect(string $url) {
    header("Location: $url");
    exit;
}

// Helper: Format tanggal Indonesia
function formatTanggal(string $date): string {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];
    $t = strtotime($date);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// Helper: Slug generator
function makeSlug(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// Helper: Truncate text
function truncate(string $text, int $length = 150): string {
    $text = strip_tags($text);
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

// Helper: Get all settings with caching
function getAllPengaturan(bool $refresh = false): array {
    static $settings = null;
    if ($settings === null || $refresh) {
        try {
            $db = getDB();
            $stmt = $db->query("SELECT kunci, nilai FROM pengaturan");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['kunci']] = $row['nilai'];
            }
        } catch (Exception $e) {
            $settings = [];
        }
    }
    return $settings;
}

// Helper: Get single setting with fallback
function getPengaturan(string $kunci, string $default = ''): string {
    $all = getAllPengaturan();
    return isset($all[$kunci]) && $all[$kunci] !== '' ? $all[$kunci] : $default;
}

// Helper: Save or update setting
function setPengaturan(string $kunci, string $nilai): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
    $stmt->execute([$kunci, $nilai]);
    getAllPengaturan(true);
}

// Helper: Ambil data blok seksi halaman untuk Visual Page Builder (Elementor-style)
function getPageBlocks(string $slug): array {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT blocks_json FROM pages WHERE slug = ?");
        $stmt->execute([$slug]);
        $res = $stmt->fetchColumn();
        if ($res) {
            $decoded = json_decode($res, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }
    } catch (Exception $e) {}
    return [];
}

// Helper: Ambil seluruh data halaman dari tabel pages untuk keperluan routing status publikasi & navbar
function getPagesRegistry(bool $refresh = false): array {
    static $registry = null;
    if ($registry !== null && !$refresh) {
        return $registry;
    }
    $registry = [
        'by_slug' => [],
        'by_url'  => []
    ];
    try {
        $db = getDB();
        $stmt = $db->query("SELECT id, judul, slug, custom_url, status, show_in_nav, nav_position, nav_label FROM pages");
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $registry['by_slug'][$r['slug']] = $r;
            if (!empty($r['custom_url'])) {
                $cleanUrl = ltrim($r['custom_url'], '/');
                $registry['by_url'][$cleanUrl] = $r;
                $registry['by_url'][basename($cleanUrl, '.php')] = $r;
            }
        }
    } catch (Exception $e) {}
    return $registry;
}

// Helper: Peta relasi halaman turunan (sub-page) ke halaman induk utama
function getSubpageParentMap(): array {
    return [
        'siklus-ami.php'           => 'ami.php',
        'kalender-ami.php'         => 'ami.php',
        'profil-sejarah.php'       => 'profil.php',
        'visi-misi.php'            => 'profil.php',
        'struktur-organisasi.php'  => 'profil.php',
        'akreditasi-institusi.php' => 'akreditasi.php',
        'lembaga-akreditasi.php'   => 'akreditasi.php',
        'pemeringkatan.php'        => 'akreditasi.php',
        'penghargaan.php'          => 'akreditasi.php',
        'akreditasi-prodi.php'     => 'akreditasi.php',
        'berita-detail.php'        => 'berita.php',
        'pelatihan.php'            => 'layanan.php',
        'pelatihan-eksternal.php'  => 'layanan.php',
        'kunjungan.php'            => 'layanan.php',
        'survei-kepuasan.php'      => 'layanan.php',
        'feedback-kunjungan.php'   => 'layanan.php',
        'kritik-saran.php'         => 'layanan.php',
        'layanan-internal.php'     => 'layanan.php',
        'faq.php'                  => 'knowledge.php',
        'glosarium.php'            => 'knowledge.php',
        'kalender-mutu.php'        => 'knowledge.php',
        'buletin.php'              => 'knowledge.php',
    ];
}

// Helper: Temukan data record halaman pada tabel pages berdasarkan nama file script atau slug
function findPageRecord(string $identifier): ?array {
    $reg = getPagesRegistry();
    $subMap = getSubpageParentMap();
    $clean = ltrim($identifier, '/');

    // 1. Cek langsung by custom_url
    if (isset($reg['by_url'][$clean])) {
        return $reg['by_url'][$clean];
    }
    // 2. Cek langsung by slug
    if (isset($reg['by_slug'][$clean])) {
        return $reg['by_slug'][$clean];
    }

    $noExt = basename($clean, '.php');
    if (isset($reg['by_url'][$noExt])) {
        return $reg['by_url'][$noExt];
    }
    if (isset($reg['by_slug'][$noExt])) {
        return $reg['by_slug'][$noExt];
    }

    // 3. Cek pemetaan sub-page ke parent
    if (isset($subMap[$clean])) {
        $parent = $subMap[$clean];
        if (isset($reg['by_url'][$parent])) {
            return $reg['by_url'][$parent];
        }
        $parentNoExt = basename($parent, '.php');
        if (isset($reg['by_slug'][$parentNoExt])) {
            return $reg['by_slug'][$parentNoExt];
        }
    }

    return null;
}

// Helper: Cek apakah menu navigasi halaman aktif dan layak ditampilkan di navbar
function isPageNavVisible(string $identifier): bool {
    $rec = findPageRecord($identifier);

    if (!$rec) {
        return true;
    }

    $isPublished = ($rec['status'] ?? 'publish') === 'publish';

    if (!array_key_exists('show_in_nav', $rec) || $rec['show_in_nav'] === null) {
        return $isPublished;
    }

    return $isPublished && (int)$rec['show_in_nav'] === 1;
}

// Helper: Kompilasi dan render array blok menjadi HTML interaktif
function renderPageBlocks(array $blocks): string {
    if (empty($blocks)) return '';
    $html = '';
    foreach ($blocks as $idx => $b) {
        // Abaikan seksi yang berstatus draf atau disembunyikan
        $isBlockDraft = ((isset($b['status']) && $b['status'] === 'draft') || (isset($b['is_visible']) && !$b['is_visible']));
        if ($isBlockDraft) {
            continue;
        }
        $type = $b['type'] ?? 'rich_text';
        $bg   = !empty($b['bg_color']) ? 'background:' . htmlspecialchars($b['bg_color']) . ';' : '';
        $tc   = !empty($b['text_color']) ? 'color:' . htmlspecialchars($b['text_color']) . ';' : '';
        $pad  = ($b['padding'] ?? 'normal') === 'large' ? 'py-5 py-md-6' : (($b['padding'] ?? 'normal') === 'small' ? 'py-3 py-md-4' : 'py-4 py-md-5');
        
        switch ($type) {
            case 'hero':
                $align = ($b['align'] ?? 'center') === 'left' ? 'text-start' : 'text-center';
                $html .= '<section class="builder-section builder-hero ' . $pad . ' ' . $align . '" style="' . $bg . $tc . '">';
                $html .= '<div class="container position-relative">';
                if (!empty($b['badge'])) {
                    $html .= '<div class="hero-badge mb-3"><span class="hero-badge-dot"></span>' . htmlspecialchars($b['badge']) . '</div>';
                }
                if (!empty($b['title'])) {
                    $html .= '<h1 class="page-banner-title mb-3" style="' . $tc . '">' . htmlspecialchars($b['title']) . '</h1>';
                }
                if (!empty($b['subtitle'])) {
                    $html .= '<p class="lead mb-4 mx-auto" style="max-width:750px;opacity:0.9;' . $tc . '">' . nl2br(htmlspecialchars($b['subtitle'])) . '</p>';
                }
                if (!empty($b['btn_text']) || !empty($b['btn_secondary_text'])) {
                    $html .= '<div class="d-flex gap-3 justify-content-center flex-wrap">';
                    if (!empty($b['btn_text'])) {
                        $html .= '<a href="' . htmlspecialchars($b['btn_link'] ?? '#') . '" class="btn-hero-primary">' . htmlspecialchars($b['btn_text']) . '</a>';
                    }
                    if (!empty($b['btn_secondary_text'])) {
                        $html .= '<a href="' . htmlspecialchars($b['btn_secondary_link'] ?? '#') . '" class="btn-hero-secondary">' . htmlspecialchars($b['btn_secondary_text']) . '</a>';
                    }
                    $html .= '</div>';
                }
                $html .= '</div></section>';
                break;

            case 'text_image':
                $pos = $b['image_pos'] ?? 'right';
                $html .= '<section class="builder-section builder-text-image ' . $pad . '" style="' . $bg . $tc . '">';
                $html .= '<div class="container"><div class="row g-5 align-items-center">';
                $col_text = '<div class="col-lg-7">';
                if (!empty($b['tag'])) $col_text .= '<span class="section-tag mb-2">' . htmlspecialchars($b['tag']) . '</span>';
                if (!empty($b['title'])) $col_text .= '<h2 class="section-title mb-3" style="' . $tc . '">' . htmlspecialchars($b['title']) . '</h2>';
                if (!empty($b['content'])) $col_text .= '<div style="line-height:1.8;' . $tc . '">' . $b['content'] . '</div>';
                if (!empty($b['btn_text'])) $col_text .= '<div class="mt-4"><a href="' . htmlspecialchars($b['btn_link'] ?? '#') . '" class="btn-hero-primary">' . htmlspecialchars($b['btn_text']) . '</a></div>';
                $col_text .= '</div>';

                $col_img = '<div class="col-lg-5 text-center">';
                if (!empty($b['image'])) {
                    $img_src = (strpos($b['image'], 'http') === 0 || strpos($b['image'], '/') === 0) ? $b['image'] : UPLOAD_URL . $b['image'];
                    $col_img .= '<img src="' . htmlspecialchars($img_src) . '" alt="Gambar" class="img-fluid rounded-4 shadow-sm" style="max-height:420px;width:100%;object-fit:cover;">';
                }
                $col_img .= '</div>';

                if ($pos === 'left') {
                    $html .= $col_img . $col_text;
                } else {
                    $html .= $col_text . $col_img;
                }
                $html .= '</div></div></section>';
                break;

            case 'cards_grid':
                $cols = (int)($b['columns'] ?? 3);
                $col_cls = $cols === 4 ? 'col-lg-3 col-md-6' : ($cols === 2 ? 'col-md-6' : 'col-lg-4 col-md-6');
                $html .= '<section class="builder-section builder-cards ' . $pad . '" style="' . $bg . $tc . '">';
                $html .= '<div class="container">';
                if (!empty($b['title']) || !empty($b['tag'])) {
                    $html .= '<div class="text-center mb-5" style="max-width:700px;margin:0 auto;">';
                    if (!empty($b['tag'])) $html .= '<span class="section-tag mb-2">' . htmlspecialchars($b['tag']) . '</span>';
                    if (!empty($b['title'])) $html .= '<h2 class="section-title mb-2" style="' . $tc . '">' . htmlspecialchars($b['title']) . '</h2>';
                    if (!empty($b['subtitle'])) $html .= '<p class="text-muted">' . htmlspecialchars($b['subtitle']) . '</p>';
                    $html .= '</div>';
                }
                $html .= '<div class="row g-4">';
                $cards = is_array($b['cards'] ?? null) ? $b['cards'] : [];
                foreach ($cards as $c) {
                    $html .= '<div class="' . $col_cls . '">';
                    $html .= '<div class="card-lpm h-100 p-4" style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-md);box-shadow:var(--shadow-sm);transition:var(--transition);">';
                    if (!empty($c['icon'])) {
                        $html .= '<div style="width:48px;height:48px;border-radius:12px;background:rgba(106,27,154,0.1);display:flex;align-items:center;justify-content:center;color:var(--purple);font-size:1.4rem;margin-bottom:1.25rem;"><i class="bi ' . htmlspecialchars($c['icon']) . '"></i></div>';
                    }
                    if (!empty($c['badge'])) {
                        $html .= '<span class="badge bg-light text-primary mb-2" style="font-size:0.75rem;">' . htmlspecialchars($c['badge']) . '</span>';
                    }
                    if (!empty($c['title'])) {
                        $html .= '<h5 style="font-weight:700;color:var(--navy);margin-bottom:0.5rem;">' . htmlspecialchars($c['title']) . '</h5>';
                    }
                    if (!empty($c['desc'])) {
                        $html .= '<p style="color:var(--text-muted);font-size:0.9rem;line-height:1.6;margin:0;">' . nl2br(htmlspecialchars($c['desc'])) . '</p>';
                    }
                    $html .= '</div></div>';
                }
                $html .= '</div></div></section>';
                break;

            case 'cta':
                $html .= '<section class="builder-section builder-cta ' . $pad . ' text-center" style="' . $bg . $tc . '">';
                $html .= '<div class="container" style="max-width:850px;">';
                if (!empty($b['title'])) {
                    $html .= '<h2 class="mb-3" style="font-weight:800;color:' . (!empty($b['text_color']) ? htmlspecialchars($b['text_color']) : '#ffffff') . ';">' . htmlspecialchars($b['title']) . '</h2>';
                }
                if (!empty($b['subtitle'])) {
                    $html .= '<p class="lead mb-4" style="opacity:0.9;color:' . (!empty($b['text_color']) ? htmlspecialchars($b['text_color']) : '#ffffff') . ';">' . htmlspecialchars($b['subtitle']) . '</p>';
                }
                if (!empty($b['btn_text'])) {
                    $html .= '<a href="' . htmlspecialchars($b['btn_link'] ?? '#') . '" class="btn-hero-primary" style="background:#ffffff;color:var(--navy);font-weight:700;padding:0.75rem 2rem;">' . htmlspecialchars($b['btn_text']) . '</a>';
                }
                $html .= '</div></section>';
                break;

            case 'accordion':
                $acc_id = 'builder_acc_' . $idx;
                $html .= '<section class="builder-section builder-faq ' . $pad . '" style="' . $bg . $tc . '">';
                $html .= '<div class="container" style="max-width:800px;">';
                if (!empty($b['title'])) {
                    $html .= '<div class="text-center mb-4">';
                    if (!empty($b['tag'])) $html .= '<span class="section-tag mb-2">' . htmlspecialchars($b['tag']) . '</span>';
                    $html .= '<h2 class="section-title mb-2" style="' . $tc . '">' . htmlspecialchars($b['title']) . '</h2>';
                    $html .= '</div>';
                }
                $html .= '<div class="accordion" id="' . $acc_id . '">';
                $items = is_array($b['items'] ?? null) ? $b['items'] : [];
                foreach ($items as $qidx => $it) {
                    $item_id = $acc_id . '_item_' . $qidx;
                    $html .= '<div class="accordion-item mb-2" style="border:1px solid var(--border);border-radius:10px;overflow:hidden;">';
                    $html .= '<h2 class="accordion-header"><button class="accordion-button ' . ($qidx === 0 ? '' : 'collapsed') . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $item_id . '" style="font-weight:600;font-size:0.95rem;">' . htmlspecialchars($it['question'] ?? 'Pertanyaan') . '</button></h2>';
                    $html .= '<div id="' . $item_id . '" class="accordion-collapse collapse ' . ($qidx === 0 ? 'show' : '') . '" data-bs-parent="#' . $acc_id . '">';
                    $html .= '<div class="accordion-body" style="font-size:0.92rem;line-height:1.7;color:var(--text-muted);">' . nl2br(htmlspecialchars($it['answer'] ?? '')) . '</div>';
                    $html .= '</div></div>';
                }
                $html .= '</div></div></section>';
                break;

            case 'hyperlink':
                $layout     = $b['layout'] ?? 'grid-3';
                $shape      = $b['btn_shape'] ?? 'rounded';
                $style_mode = $b['btn_style'] ?? 'solid';
                $btn_size   = $b['btn_size'] ?? 'normal';
                $btn_bg     = !empty($b['btn_bg_color']) ? htmlspecialchars($b['btn_bg_color']) : '#1E3A8A';
                $btn_tc     = !empty($b['btn_text_color']) ? htmlspecialchars($b['btn_text_color']) : '#FFFFFF';
                $links      = is_array($b['links'] ?? null) ? $b['links'] : [];

                $radius = ($shape === 'pill') ? '50px' : (($shape === 'square') ? '2px' : '10px');

                if ($btn_size === 'large') {
                    $pad_btn = '0.9rem 1.75rem';
                    $fs_btn  = '1.05rem';
                } elseif ($btn_size === 'small') {
                    $pad_btn = '0.4rem 0.9rem';
                    $fs_btn  = '0.82rem';
                } else {
                    $pad_btn = '0.65rem 1.25rem';
                    $fs_btn  = '0.92rem';
                }

                $html .= '<section class="builder-section builder-hyperlinks ' . $pad . '" style="' . $bg . $tc . '">';
                $html .= '<div class="container">';

                if (!empty($b['title']) || !empty($b['badge'])) {
                    $html .= '<div class="text-center mb-4" style="max-width:750px;margin:0 auto;">';
                    if (!empty($b['badge'])) {
                        $html .= '<span class="section-tag mb-2">' . htmlspecialchars($b['badge']) . '</span>';
                    }
                    if (!empty($b['title'])) {
                        $html .= '<h2 class="section-title mb-2" style="' . $tc . '">' . htmlspecialchars($b['title']) . '</h2>';
                    }
                    if (!empty($b['subtitle'])) {
                        $html .= '<p class="text-muted">' . nl2br(htmlspecialchars($b['subtitle'])) . '</p>';
                    }
                    $html .= '</div>';
                }

                if ($layout === 'flex-wrap') {
                    $html .= '<div class="d-flex flex-wrap justify-content-center align-items-center gap-3">';
                } elseif ($layout === 'list') {
                    $html .= '<div class="vstack gap-3 mx-auto" style="max-width:720px;">';
                } else {
                    $cols_num = ($layout === 'grid-4') ? 4 : (($layout === 'grid-2') ? 2 : 3);
                    $col_cls = ($cols_num === 4) ? 'col-lg-3 col-md-6' : (($cols_num === 2) ? 'col-md-6' : 'col-lg-4 col-md-6');
                    $html .= '<div class="row g-3 justify-content-center">';
                }

                foreach ($links as $l) {
                    $l_title  = htmlspecialchars($l['title'] ?? 'Tautan');
                    $l_url    = htmlspecialchars($l['url'] ?? '#');
                    $l_desc   = !empty($l['desc']) ? htmlspecialchars($l['desc']) : '';
                    $l_icon   = !empty($l['icon']) ? htmlspecialchars($l['icon']) : 'bi-link-45deg';
                    $l_target = (!empty($l['target']) && $l['target'] === '_self') ? '_self' : '_blank';
                    $rel      = ($l_target === '_blank') ? ' rel="noopener noreferrer"' : '';

                    if ($style_mode === 'card') {
                        $card_style = 'display:flex;align-items:center;gap:14px;padding:1.1rem 1.35rem;border-radius:' . $radius . ';background:#ffffff;border:1.5px solid #E2E8F0;text-decoration:none;transition:all 0.25s ease;box-shadow:0 2px 10px rgba(0,0,0,0.03);';
                        $item_inner = '
                        <a href="' . $l_url . '" target="' . $l_target . '"' . $rel . ' class="builder-link-card hover-lift" style="' . $card_style . '">
                            <div style="width:44px;height:44px;border-radius:' . ($shape === 'pill' ? '50%' : '10px') . ';background:' . $btn_bg . ';color:' . $btn_tc . ';display:flex;align-items:center;justify-content:center;font-size:1.25rem;flex-shrink:0;">
                                <i class="bi ' . $l_icon . '"></i>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:700;color:var(--navy);font-size:' . $fs_btn . ';line-height:1.3;" class="text-truncate">' . $l_title . '</div>
                                ' . ($l_desc ? '<div style="font-size:0.78rem;color:#64748B;line-height:1.4;margin-top:2px;" class="text-truncate">' . $l_desc . '</div>' : '') . '
                            </div>
                            <i class="bi bi-arrow-right text-muted" style="font-size:1.1rem;flex-shrink:0;"></i>
                        </a>';
                    } elseif ($style_mode === 'outline') {
                        $btn_css = 'display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:' . $pad_btn . ';border-radius:' . $radius . ';font-size:' . $fs_btn . ';font-weight:700;text-decoration:none;transition:all 0.25s ease;border:2px solid ' . $btn_bg . ';color:' . $btn_bg . ';background:transparent;';
                        $item_inner = '<a href="' . $l_url . '" target="' . $l_target . '"' . $rel . ' class="builder-btn-outline" style="' . $btn_css . '"><i class="bi ' . $l_icon . '"></i><span>' . $l_title . '</span>' . ($l_target === '_blank' ? '<i class="bi bi-box-arrow-up-right" style="font-size:0.75em;opacity:0.7;"></i>' : '') . '</a>';
                    } elseif ($style_mode === 'soft') {
                        $btn_css = 'display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:' . $pad_btn . ';border-radius:' . $radius . ';font-size:' . $fs_btn . ';font-weight:700;text-decoration:none;transition:all 0.25s ease;background:rgba(30,58,138,0.08);color:' . $btn_bg . ';border:1px solid rgba(30,58,138,0.15);';
                        $item_inner = '<a href="' . $l_url . '" target="' . $l_target . '"' . $rel . ' class="builder-btn-soft" style="' . $btn_css . '"><i class="bi ' . $l_icon . '"></i><span>' . $l_title . '</span>' . ($l_target === '_blank' ? '<i class="bi bi-box-arrow-up-right" style="font-size:0.75em;opacity:0.7;"></i>' : '') . '</a>';
                    } else {
                        $btn_css = 'display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:' . $pad_btn . ';border-radius:' . $radius . ';font-size:' . $fs_btn . ';font-weight:700;text-decoration:none;transition:all 0.25s ease;background:' . $btn_bg . ';color:' . $btn_tc . ';border:none;box-shadow:0 3px 10px rgba(0,0,0,0.08);';
                        $item_inner = '<a href="' . $l_url . '" target="' . $l_target . '"' . $rel . ' class="builder-btn-solid" style="' . $btn_css . '"><i class="bi ' . $l_icon . '"></i><span>' . $l_title . '</span>' . ($l_target === '_blank' ? '<i class="bi bi-box-arrow-up-right" style="font-size:0.75em;opacity:0.8;"></i>' : '') . '</a>';
                    }

                    if ($layout === 'flex-wrap' || $layout === 'list') {
                        $html .= $item_inner;
                    } else {
                        $html .= '<div class="' . $col_cls . '">' . ($style_mode !== 'card' ? '<div class="w-100">' . str_replace('display:inline-flex', 'display:flex;width:100%', $item_inner) . '</div>' : $item_inner) . '</div>';
                    }
                }

                if ($layout === 'flex-wrap' || $layout === 'list') {
                    $html .= '</div>';
                } else {
                    $html .= '</div>';
                }

                $html .= '</div></section>';
                break;

            case 'rich_text':
            default:
                $html .= '<section class="builder-section builder-rich ' . $pad . '" style="' . $bg . $tc . '">';
                $html .= '<div class="container">';
                $html .= '<div class="page-rendered-content" style="' . $tc . ';line-height:1.8;">' . ($b['content'] ?? '') . '</div>';
                $html .= '</div></section>';
                break;
        }
    }
    return $html;
}

// Helper: Pemetaan nama personel dinamis untuk bagan struktur organisasi LPM
function getStrukturLpmMap(array $timList = []): array {
    if (empty($timList)) {
        try {
            $db = getDB();
            $timList = $db->query("SELECT * FROM tim_lpm WHERE kategori = 'lpm' ORDER BY urutan ASC, id ASC")->fetchAll();
        } catch (Exception $e) {
            $timList = [];
        }
    }

    $map = [
        'rektor' => getPengaturan('struktur_rektor_nama', 'Dr. Ferdinandus Hindiarto, M.Si.'),
        'rektor_jabatan' => getPengaturan('struktur_rektor_jabatan', 'Rektorat'),
        'wr1' => getPengaturan('struktur_wr_nama', 'Robertus Setiawan Aji N., S.T., M.CompIT., Ph.D.'),
        'wr1_jabatan' => getPengaturan('struktur_wr_jabatan', 'Wakil Rektor SDM & TK'),
        'kepala' => '',
        'kepala_lpm' => '',
        'kepala_jabatan' => getPengaturan('struktur_kepala_jabatan', 'Kepala LPM'),
        'sekretaris' => '',
        'sekretaris_jabatan' => getPengaturan('struktur_sekretaris_jabatan', 'Sekretaris LPM'),
        'staf_tu' => '',
        'staf_tu_jabatan' => getPengaturan('struktur_staf_tu_jabatan', 'Staf Tata Usaha'),
        'ka_ppspm' => '',
        'ka_ppspm_jabatan' => getPengaturan('struktur_ka_ppspm_jabatan', 'Ka. Pusat PSPM'),
        'ka_ami' => '',
        'ka_ami_jabatan' => getPengaturan('struktur_ka_ami_jabatan', 'Ka. Pusat AMI'),
        'ka_pemeringkatan' => '',
        'ka_pemeringkatan_jabatan' => getPengaturan('struktur_ka_pemeringkatan_jabatan', 'Ka. Pusat Pemeringkatan'),
        'tenaga_ahli' => getPengaturan('struktur_tenaga_ahli_nama', 'Profesional Pendukung'),
        'tenaga_ahli_jabatan' => getPengaturan('struktur_tenaga_ahli_jabatan', 'Tenaga Ahli')
    ];

    foreach ($timList as $t) {
        $nama = trim($t['nama'] ?? '');
        $jab  = strtolower($t['jabatan'] ?? '');
        $lvl  = strtolower($t['level'] ?? '');

        if (empty($map['kepala']) && ($lvl === 'pimpinan' || strpos($jab, 'kepala') !== false)) {
            $map['kepala'] = $nama;
        } elseif (empty($map['sekretaris']) && ($lvl === 'sekretaris' || strpos($jab, 'sekretaris') !== false)) {
            $map['sekretaris'] = $nama;
        } elseif (empty($map['ka_ppspm']) && (strpos($jab, 'pspm') !== false || strpos($jab, 'ppspm') !== false || strpos($jab, 'pengembangan') !== false || strpos($jab, 'sistem penjaminan') !== false)) {
            $map['ka_ppspm'] = $nama;
        } elseif (empty($map['ka_ami']) && (strpos($jab, 'ami') !== false || strpos($jab, 'audit') !== false)) {
            $map['ka_ami'] = $nama;
        } elseif (empty($map['ka_pemeringkatan']) && strpos($jab, 'pemeringkatan') !== false) {
            $map['ka_pemeringkatan'] = $nama;
        } elseif (empty($map['staf_tu']) && ($lvl === 'staf' || strpos($jab, 'tata usaha') !== false || preg_match('/\b(staf|tu)\b/i', $jab))) {
            $map['staf_tu'] = $nama;
        } elseif (empty($map['tenaga_ahli']) && (strpos($jab, 'ahli') !== false || strpos($lvl, 'ahli') !== false)) {
            $map['tenaga_ahli'] = $nama;
        }
    }

    // Default fallbacks jika kosong di database
    if (empty($map['kepala'])) $map['kepala'] = getPengaturan('sambutan_nama', 'Stefani Lily Indarto, SE., MM., Ak., CA., CPA.');
    $map['kepala_lpm'] = $map['kepala'];
    if (empty($map['sekretaris'])) $map['sekretaris'] = 'Vera Retnowati, ST., MM.';
    if (empty($map['staf_tu'])) $map['staf_tu'] = 'Hermawan, S.M.';
    if (empty($map['ka_ppspm'])) $map['ka_ppspm'] = 'Ir. I.M. Tri Hesti Mulyani, MT.';
    if (empty($map['ka_ami'])) $map['ka_ami'] = 'dr. Maya Yanuarty, M.Biomed';
    if (empty($map['ka_pemeringkatan'])) $map['ka_pemeringkatan'] = 'Ir. Lintang Jata Angghita, ST., M.Ling';
    if (empty($map['tenaga_ahli'])) $map['tenaga_ahli'] = 'Profesional Pendukung';

    return $map;
}

/**
 * Data default preset bagan struktur organisasi LPM SCU
 */
function getDefaultStrukturOrganisasiData(array $st_map = []): array {
    if (empty($st_map)) {
        $st_map = getStrukturLpmMap();
    }

    $nodes = [
        [
            'id' => 'node_rektor',
            'title' => $st_map['rektor_jabatan'] ?? 'Rektorat',
            'subtitle' => $st_map['rektor'] ?? 'Dr. Ferdinandus Hindiarto, M.Si.',
            'theme' => 'top',
            'x' => 410,
            'y' => 30,
            'width' => 240,
            'height' => 68
        ],
        [
            'id' => 'node_wr',
            'title' => $st_map['wr1_jabatan'] ?? 'Wakil Rektor SDM & TK',
            'subtitle' => $st_map['wr1'] ?? 'Robertus Setiawan Aji N., S.T., M.CompIT., Ph.D.',
            'theme' => 'wr',
            'x' => 390,
            'y' => 125,
            'width' => 280,
            'height' => 68
        ],
        [
            'id' => 'node_kepala',
            'title' => $st_map['kepala_jabatan'] ?? 'Kepala LPM',
            'subtitle' => $st_map['kepala_lpm'] ?? 'Stefani Lily Indarto, SE., MM., Ak., CA., CPA.',
            'theme' => 'ka',
            'x' => 390,
            'y' => 220,
            'width' => 280,
            'height' => 68
        ],
        [
            'id' => 'node_tenaga_ahli',
            'title' => $st_map['tenaga_ahli_jabatan'] ?? 'Tenaga Ahli',
            'subtitle' => $st_map['tenaga_ahli'] ?? 'Profesional Pendukung',
            'theme' => 'staff',
            'x' => 35,
            'y' => 335,
            'width' => 175,
            'height' => 66
        ],
        [
            'id' => 'node_sekretaris',
            'title' => $st_map['sekretaris_jabatan'] ?? 'Sekretaris LPM',
            'subtitle' => $st_map['sekretaris'] ?? 'Vera Retnowati, ST., MM.',
            'theme' => 'pusat',
            'x' => 230,
            'y' => 335,
            'width' => 180,
            'height' => 66
        ],
        [
            'id' => 'node_tu',
            'title' => $st_map['staf_tu_jabatan'] ?? 'Staf Tata Usaha',
            'subtitle' => $st_map['staf_tu'] ?? 'Hermawan, S.M.',
            'theme' => 'staff',
            'x' => 245,
            'y' => 435,
            'width' => 150,
            'height' => 66
        ],
        [
            'id' => 'node_pspm',
            'title' => $st_map['ka_ppspm_jabatan'] ?? 'Ka. Pusat PSPM',
            'subtitle' => $st_map['ka_ppspm'] ?? 'Ir. I.M. Tri Hesti Mulyani, MT.',
            'theme' => 'pusat',
            'x' => 430,
            'y' => 335,
            'width' => 180,
            'height' => 66
        ],
        [
            'id' => 'node_ami',
            'title' => $st_map['ka_ami_jabatan'] ?? 'Ka. Pusat AMI',
            'subtitle' => $st_map['ka_ami'] ?? 'dr. Maya Yanuarty, M.Biomed',
            'theme' => 'pusat',
            'x' => 630,
            'y' => 335,
            'width' => 180,
            'height' => 66
        ],
        [
            'id' => 'node_gpm',
            'title' => 'Gugus Penjaminan Mutu',
            'subtitle' => '(GPM Fakultas)',
            'theme' => 'sub',
            'x' => 630,
            'y' => 435,
            'width' => 180,
            'height' => 66
        ],
        [
            'id' => 'node_auditor',
            'title' => 'Auditor Mutu Internal',
            'subtitle' => 'Tim Auditor',
            'theme' => 'auditor',
            'x' => 630,
            'y' => 530,
            'width' => 180,
            'height' => 66
        ],
        [
            'id' => 'node_pemeringkatan',
            'title' => $st_map['ka_pemeringkatan_jabatan'] ?? 'Ka. Pusat Pemeringkatan',
            'subtitle' => $st_map['ka_pemeringkatan'] ?? 'Ir. Lintang Jata Angghita, ST., M.Ling',
            'theme' => 'pusat',
            'x' => 830,
            'y' => 335,
            'width' => 195,
            'height' => 66
        ]
    ];

    $lines = [
        ['id' => 'l_1', 'from' => 'node_rektor', 'to' => 'node_wr', 'style' => 'solid'],
        ['id' => 'l_2', 'from' => 'node_wr', 'to' => 'node_kepala', 'style' => 'solid'],
        ['id' => 'l_3', 'from' => 'node_kepala', 'to' => 'node_tenaga_ahli', 'style' => 'solid'],
        ['id' => 'l_4', 'from' => 'node_kepala', 'to' => 'node_sekretaris', 'style' => 'solid'],
        ['id' => 'l_5', 'from' => 'node_sekretaris', 'to' => 'node_tu', 'style' => 'solid'],
        ['id' => 'l_6', 'from' => 'node_kepala', 'to' => 'node_pspm', 'style' => 'solid'],
        ['id' => 'l_7', 'from' => 'node_kepala', 'to' => 'node_ami', 'style' => 'solid'],
        ['id' => 'l_8', 'from' => 'node_ami', 'to' => 'node_gpm', 'style' => 'dashed'],
        ['id' => 'l_9', 'from' => 'node_gpm', 'to' => 'node_auditor', 'style' => 'dashed'],
        ['id' => 'l_10', 'from' => 'node_kepala', 'to' => 'node_pemeringkatan', 'style' => 'solid']
    ];

    return [
        'canvas' => ['width' => 1060, 'height' => 630],
        'nodes' => $nodes,
        'lines' => $lines
    ];
}

/**
 * Mengambil data bagan struktur organisasi dari pengaturan (custom atau default)
 */
function getStrukturOrganisasiData(): array {
    $raw = getPengaturan('struktur_organisasi_json', '');
    if (!empty($raw)) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && !empty($decoded['nodes'])) {
            return $decoded;
        }
    }
    return getDefaultStrukturOrganisasiData();
}

/**
 * Helper untuk mendapatkan URL foto personel (tim_lpm) dengan auto-fallback ekstensi
 */
function getTimFotoUrl(?string $foto): string {
    if (empty($foto)) return '';
    $dir = __DIR__ . '/../uploads/tim/';
    if (file_exists($dir . $foto)) {
        return SITE_URL . '/uploads/tim/' . $foto;
    }
    $base = pathinfo($foto, PATHINFO_FILENAME);
    foreach (['webp', 'jpg', 'jpeg', 'png', 'JPG', 'PNG', 'WEBP'] as $ext) {
        if (file_exists($dir . $base . '.' . $ext)) {
            return SITE_URL . '/uploads/tim/' . $base . '.' . $ext;
        }
    }
    return SITE_URL . '/uploads/tim/' . $foto;
}

// Helper: Check Accreditation Expirations (institusi & prodi)
function checkAccreditationExpirations(): array {
    $alerts = [
        'expired' => [],
        'warning' => [], // <= 730 days remaining
        'total' => 0
    ];
    
    try {
        $db = getDB();
        $today = new DateTime();

        // 1. Institutional Accreditation
        $inst_mb = getPengaturan('akred_institusi_masa_berlaku', '');
        if ($inst_mb) {
            $date = new DateTime($inst_mb);
            $diff = (int)$today->diff($date)->format("%r%a");
            if ($diff <= 0) {
                $alerts['expired'][] = [
                    'tipe' => 'Institusi',
                    'nama' => 'Universitas Katolik Soegijapranata',
                    'peringkat' => getPengaturan('akred_institusi_peringkat', 'UNGGUL'),
                    'tanggal' => $date->format('Y-m-d'),
                    'days' => abs($diff),
                    'link' => SITE_URL . '/admin/akreditasi-institusi.php'
                ];
            } else if ($diff <= 730) {
                $alerts['warning'][] = [
                    'tipe' => 'Institusi',
                    'nama' => 'Universitas Katolik Soegijapranata',
                    'peringkat' => getPengaturan('akred_institusi_peringkat', 'UNGGUL'),
                    'tanggal' => $date->format('Y-m-d'),
                    'days' => $diff,
                    'link' => SITE_URL . '/admin/akreditasi-institusi.php'
                ];
            }
        }

        // 2. Prodi Accreditation
        $prodis = $db->query("SELECT * FROM akreditasi_prodi WHERE masa_berlaku IS NOT NULL AND masa_berlaku > '1970-01-01'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($prodis as $p) {
            $date = new DateTime($p['masa_berlaku']);
            $diff = (int)$today->diff($date)->format("%r%a");
            if ($diff <= 0) {
                $alerts['expired'][] = [
                    'tipe' => 'Prodi',
                    'nama' => $p['strata'] . ' ' . $p['program_studi'] . ' (' . $p['fakultas'] . ')',
                    'peringkat' => $p['peringkat'],
                    'tanggal' => $date->format('Y-m-d'),
                    'days' => abs($diff),
                    'link' => SITE_URL . '/admin/akreditasi-prodi-form.php?id=' . $p['id']
                ];
            } else if ($diff <= 730) {
                $alerts['warning'][] = [
                    'tipe' => 'Prodi',
                    'nama' => $p['strata'] . ' ' . $p['program_studi'] . ' (' . $p['fakultas'] . ')',
                    'peringkat' => $p['peringkat'],
                    'tanggal' => $date->format('Y-m-d'),
                    'days' => $diff,
                    'link' => SITE_URL . '/admin/akreditasi-prodi-form.php?id=' . $p['id']
                ];
            }
        }

        // 3. Lembaga Akreditasi (7 LAM + BAN PT)
        $lembagas = $db->query("SELECT * FROM lembaga_akreditasi WHERE masa_berlaku IS NOT NULL AND masa_berlaku > '1970-01-01'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($lembagas as $l) {
            $date = new DateTime($l['masa_berlaku']);
            $diff = (int)$today->diff($date)->format("%r%a");
            if ($diff <= 0) {
                $alerts['expired'][] = [
                    'tipe' => 'Lembaga',
                    'nama' => $l['kode'] . ' - ' . $l['nama'],
                    'peringkat' => 'Akreditasi',
                    'tanggal' => $date->format('Y-m-d'),
                    'days' => abs($diff),
                    'link' => SITE_URL . '/admin/lembaga-akreditasi-form.php?id=' . $l['id']
                ];
            } else if ($diff <= 730) {
                $alerts['warning'][] = [
                    'tipe' => 'Lembaga',
                    'nama' => $l['kode'] . ' - ' . $l['nama'],
                    'peringkat' => 'Akreditasi',
                    'tanggal' => $date->format('Y-m-d'),
                    'days' => $diff,
                    'link' => SITE_URL . '/admin/lembaga-akreditasi-form.php?id=' . $l['id']
                ];
            }
        }

        $alerts['total'] = count($alerts['expired']) + count($alerts['warning']);

        // Count per tipe for notification dots
        $alerts['prodi_count'] = 0;
        $alerts['lembaga_count'] = 0;
        $alerts['institusi_count'] = 0;

        foreach (array_merge($alerts['expired'], $alerts['warning']) as $al) {
            if ($al['tipe'] === 'Prodi') $alerts['prodi_count']++;
            elseif ($al['tipe'] === 'Lembaga') $alerts['lembaga_count']++;
            elseif ($al['tipe'] === 'Institusi') $alerts['institusi_count']++;
        }
        $alerts['has_prodi_alert'] = ($alerts['prodi_count'] > 0);
        $alerts['has_lembaga_alert'] = ($alerts['lembaga_count'] > 0);
        $alerts['has_institusi_alert'] = ($alerts['institusi_count'] > 0);

    } catch (Exception $e) {}

    return $alerts;
}

// Helper: Kirim notifikasi email aspirasi/feedback
function kirimNotifikasiEmailAspirasi(string $nama, string $email_pengirim, string $jenis, string $instansi, string $pesan): bool {
    try {
        $tujuan = getPengaturan('email', 'lpm@unika.ac.id');
        $site_title = getPengaturan('site_title', 'LPM UNIKA');
        $subject = "[Aspirasi Baru] $jenis - dari " . strip_tags($nama);

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: LPM Website <noreply@unika.ac.id>\r\n";
        $headers .= "Reply-To: " . strip_tags($email_pengirim) . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        $waktu = date('d F Y, H:i') . ' WIB';
        $body = '
        <!DOCTYPE html>
        <html>
        <head><meta charset="utf-8"></head>
        <body style="font-family:sans-serif;color:#1E293B;background:#f8fafc;padding:20px;">
            <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;border:1px solid #e2e8f0;padding:24px;">
                <h3 style="color:#0A192F;margin-top:0;border-bottom:2px solid #4A148C;padding-bottom:12px;">Pemberitahuan Aspirasi &amp; Pengajuan Baru</h3>
                <p>Website ' . htmlspecialchars($site_title) . ' telah menerima pengajuan aspirasi/layanan mutu dengan rincian sebagai berikut:</p>
                <table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">
                    <tr><td style="padding:8px 0;font-weight:bold;width:140px;color:#64748B;">Nama Pengirim:</td><td style="padding:8px 0;font-weight:600;">' . htmlspecialchars($nama) . '</td></tr>
                    <tr><td style="padding:8px 0;font-weight:bold;color:#64748B;">Alamat Email:</td><td style="padding:8px 0;"><a href="mailto:' . htmlspecialchars($email_pengirim) . '">' . htmlspecialchars($email_pengirim) . '</a></td></tr>
                    <tr><td style="padding:8px 0;font-weight:bold;color:#64748B;">Instansi/Unit:</td><td style="padding:8px 0;">' . htmlspecialchars($instansi ?: '-') . '</td></tr>
                    <tr><td style="padding:8px 0;font-weight:bold;color:#64748B;">Jenis Layanan:</td><td style="padding:8px 0;"><span style="background:#EDE7F6;color:#4A148C;padding:3px 8px;border-radius:4px;font-weight:bold;">' . htmlspecialchars($jenis ?: 'Umum') . '</span></td></tr>
                    <tr><td style="padding:8px 0;font-weight:bold;color:#64748B;">Waktu Kirim:</td><td style="padding:8px 0;">' . $waktu . '</td></tr>
                </table>
                <div style="background:#F1F5F9;border-left:4px solid #4A148C;padding:14px;border-radius:4px;margin-top:16px;">
                    <div style="font-weight:bold;font-size:13px;color:#475569;margin-bottom:6px;">Isi Aspirasi / Pesan:</div>
                    <div style="font-size:14px;line-height:1.6;white-space:pre-wrap;">' . htmlspecialchars($pesan) . '</div>
                </div>
                <p style="margin-top:24px;font-size:12px;color:#94a3b8;text-align:center;">Email ini dikirim secara otomatis dari formulir Aspirasi / Layanan Website LPM UNIKA.</p>
            </div>
        </body>
        </html>';

        // Panggil fungsi mail() bawaan PHP
        @mail($tujuan, $subject, $body, $headers);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Helper: Record Visitor Log
function recordVisitorLog(): void {
    static $recorded = false;
    if ($recorded) return;
    $recorded = true;

    try {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($uri, '/admin/') !== false) return;

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
        $url = substr($uri, 0, 250);
        $date = date('Y-m-d');

        $db = getDB();
        $stmt = $db->prepare("INSERT INTO visitor_logs (ip_address, user_agent, page_url, visit_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$ip, $ua, $url, $date]);
    } catch (Exception $e) {}
}

// Helper: Get Visitor Statistics with Multi-Period Chart Data
function getVisitorStats(): array {
    $stats = [
        'today_visitors' => 0,
        'today_hits'     => 0,
        'month_visitors' => 0,
        'total_hits'     => 0,
        'chart_14d'      => ['labels' => [], 'hits' => [], 'visitors' => []],
        'chart_30d'      => ['labels' => [], 'hits' => [], 'visitors' => []],
        'chart_1y'       => ['labels' => [], 'hits' => [], 'visitors' => []],
    ];

    try {
        $db = getDB();
        $today = date('Y-m-d');
        $month = date('Y-m');

        // Today unique visitors
        $stmt = $db->prepare("SELECT COUNT(DISTINCT ip_address) FROM visitor_logs WHERE visit_date = ?");
        $stmt->execute([$today]);
        $stats['today_visitors'] = (int)$stmt->fetchColumn();

        // Today total hits
        $stmt = $db->prepare("SELECT COUNT(*) FROM visitor_logs WHERE visit_date = ?");
        $stmt->execute([$today]);
        $stats['today_hits'] = (int)$stmt->fetchColumn();

        // Month unique visitors
        $stmt = $db->prepare("SELECT COUNT(DISTINCT ip_address) FROM visitor_logs WHERE visit_date LIKE ?");
        $stmt->execute([$month . '-%']);
        $stats['month_visitors'] = (int)$stmt->fetchColumn();

        // Total hits
        $stats['total_hits'] = (int)$db->query("SELECT COUNT(*) FROM visitor_logs")->fetchColumn();

        // 1. Data 14 Hari Terakhir
        $startDate14 = date('Y-m-d', strtotime('-13 days'));
        $stmt14 = $db->prepare("SELECT visit_date, COUNT(*) as hits, COUNT(DISTINCT ip_address) as visitors FROM visitor_logs WHERE visit_date >= ? GROUP BY visit_date ORDER BY visit_date ASC");
        $stmt14->execute([$startDate14]);
        $map14 = [];
        while ($r = $stmt14->fetch(PDO::FETCH_ASSOC)) {
            $map14[$r['visit_date']] = ['hits' => (int)$r['hits'], 'visitors' => (int)$r['visitors']];
        }
        for ($i = 13; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $stats['chart_14d']['labels'][]   = date('d M', strtotime($d));
            $stats['chart_14d']['hits'][]     = $map14[$d]['hits'] ?? 0;
            $stats['chart_14d']['visitors'][] = $map14[$d]['visitors'] ?? 0;
        }

        // 2. Data 30 Hari (1 Bulan) Terakhir
        $startDate30 = date('Y-m-d', strtotime('-29 days'));
        $stmt30 = $db->prepare("SELECT visit_date, COUNT(*) as hits, COUNT(DISTINCT ip_address) as visitors FROM visitor_logs WHERE visit_date >= ? GROUP BY visit_date ORDER BY visit_date ASC");
        $stmt30->execute([$startDate30]);
        $map30 = [];
        while ($r = $stmt30->fetch(PDO::FETCH_ASSOC)) {
            $map30[$r['visit_date']] = ['hits' => (int)$r['hits'], 'visitors' => (int)$r['visitors']];
        }
        for ($i = 29; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $stats['chart_30d']['labels'][]   = date('d M', strtotime($d));
            $stats['chart_30d']['hits'][]     = $map30[$d]['hits'] ?? 0;
            $stats['chart_30d']['visitors'][] = $map30[$d]['visitors'] ?? 0;
        }

        // 3. Data 12 Bulan (1 Tahun) Terakhir
        $startDate1y = date('Y-m-01', strtotime('-11 months'));
        $stmt1y = $db->prepare("SELECT DATE_FORMAT(visit_date, '%Y-%m') as ym, COUNT(*) as hits, COUNT(DISTINCT ip_address) as visitors FROM visitor_logs WHERE visit_date >= ? GROUP BY ym ORDER BY ym ASC");
        $stmt1y->execute([$startDate1y]);
        $map1y = [];
        while ($r = $stmt1y->fetch(PDO::FETCH_ASSOC)) {
            $map1y[$r['ym']] = ['hits' => (int)$r['hits'], 'visitors' => (int)$r['visitors']];
        }
        for ($i = 11; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-$i months"));
            $stats['chart_1y']['labels'][]   = date('M Y', strtotime($ym . '-01'));
            $stats['chart_1y']['hits'][]     = $map1y[$ym]['hits'] ?? 0;
            $stats['chart_1y']['visitors'][] = $map1y[$ym]['visitors'] ?? 0;
        }

    } catch (Exception $e) {}

    return $stats;
}

// Helper: Generate Unique Feedback Token
function generateUniqueFeedbackToken(): string {
    $db = getDB();
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    do {
        $token = 'LPM-';
        for ($i = 0; $i < 6; $i++) {
            $token .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $exists = (int)$db->query("SELECT COUNT(*) FROM kunjungan_feedback_token WHERE token = " . $db->quote($token))->fetchColumn();
    } while ($exists > 0);

    return $token;
}

/**
 * Helper: Convert first page of PDF to image or return existing image preview.
 * Returns relative filename of the image (or empty string on failure).
 */
/**
 * Helper: Convert first page of PDF to image or return existing image preview.
 * Returns relative filename of the image (or empty string on failure).
 */
function getOrGeneratePdfPreview(string $fileName, string $subDir = 'penghargaan'): string {
    if (empty($fileName)) {
        return '';
    }
    
    $baseDir = UPLOAD_PATH . trim($subDir, '/') . '/';
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $baseNoExt = pathinfo($fileName, PATHINFO_FILENAME);
    
    // 1. Jika fileName adalah gambar (jpg, jpeg, png, webp)
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        if (file_exists($baseDir . $fileName) && filesize($baseDir . $fileName) > 0) {
            return $fileName;
        }
        // Cek jika sudah dikonversi ke .webp
        if (file_exists($baseDir . $baseNoExt . '.webp') && filesize($baseDir . $baseNoExt . '.webp') > 0) {
            return $baseNoExt . '.webp';
        }
        if (file_exists($baseDir . $baseNoExt . '.jpg') && filesize($baseDir . $baseNoExt . '.jpg') > 0) {
            return $baseNoExt . '.jpg';
        }
        return $fileName;
    }
    
    // 2. Jika fileName adalah PDF, cari thumbnail yang sudah ada
    if ($ext === 'pdf') {
        $candidates = [
            'thumb_' . $baseNoExt . '.webp',
            'thumb_' . $baseNoExt . '.jpg',
            'thumb_' . $baseNoExt . '.png',
            $baseNoExt . '.webp',
            $baseNoExt . '.jpg',
            $baseNoExt . '.png'
        ];
        foreach ($candidates as $cand) {
            if (file_exists($baseDir . $cand) && filesize($baseDir . $cand) > 0) {
                return $cand;
            }
        }
    }
    
    return '';
}

/**
 * Helper: Get or automatically generate Buletin cover image from PDF first page.
 * Checks uploads/buletin/covers/ for existing cover.
 * Returns relative filename of cover (e.g. 'cov_xxx.webp' or 'cov_xxx.jpg') or empty string.
 */
function getOrGenerateBuletinCover(?string $coverPath, ?string $filePath, int $buletinId = 0): string {
    $coversDir = UPLOAD_PATH . 'buletin/covers/';
    
    // 1. Cek jika coverPath diberikan
    if (!empty($coverPath)) {
        if (file_exists($coversDir . $coverPath) && filesize($coversDir . $coverPath) > 0) {
            return $coverPath;
        }
        $base = pathinfo($coverPath, PATHINFO_FILENAME);
        if (file_exists($coversDir . $base . '.webp') && filesize($coversDir . $base . '.webp') > 0) {
            return $base . '.webp';
        }
        if (file_exists($coversDir . $base . '.jpg') && filesize($coversDir . $base . '.jpg') > 0) {
            return $base . '.jpg';
        }
    }
    
    // 2. Cek kandidat dari nama PDF
    if (!empty($filePath)) {
        $baseName = pathinfo($filePath, PATHINFO_FILENAME);
        $candidates = [
            'cov_' . $baseName . '.webp',
            'cov_' . $baseName . '.jpg',
            'cov_' . $baseName . '.png',
            $baseName . '.webp',
            $baseName . '.jpg',
            $baseName . '.png'
        ];
        foreach ($candidates as $cand) {
            if (file_exists($coversDir . $cand) && filesize($coversDir . $cand) > 0) {
                return $cand;
            }
        }
    }
    
    return '';
}

/**
 * Helper: Mengambil data ranking EduRank secara real-time dengan Smart Caching
 * 
 * @param bool $forceRefresh Paksa refresh data langsung dari EduRank
 * @return array Data ranking Indonesia, Semarang, Asia, Dunia
 */
function getEduRankRankings(bool $forceRefresh = false): array {
    $cacheDir  = __DIR__ . '/../uploads/';
    $cacheFile = $cacheDir . 'cache_edurank.json';
    $cacheTime = 21600; // 6 jam cache
    $url       = getPengaturan('edurank_url', 'https://edurank.org/uni/soegijapranata-catholic-university/rankings/');

    $default = [
        'indonesia' => ['rank' => 65, 'total' => '562', 'formatted' => '#65 of 562'],
        'semarang'  => ['rank' => 3,  'total' => '14',  'formatted' => '#3 of 14'],
        'asia'      => ['rank' => 1242, 'total' => '5,830', 'formatted' => '#1242 of 5,830'],
        'world'     => ['rank' => 3818, 'total' => '14,131', 'formatted' => '#3818 of 14,131'],
        'url'       => $url,
        'updated_at'=> date('Y-m-d H:i:s'),
        'from_cache'=> true
    ];

    if (!$forceRefresh && file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
        $cached = json_decode(@file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['indonesia']['rank'])) {
            return $cached;
        }
    }

    // Fetch live dari EduRank via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $html     = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($html && $httpCode === 200) {
        preg_match('/<span class="ranks__place">(\d+)<\/span>\s*<span class="ranks__of">of\s*([\d,]+)<\/span>\s*<\/td>\s*<th[^>]*>In\s*<a[^>]*>Indonesia<\/a>/i', $html, $mId);
        preg_match('/<span class="ranks__place">(\d+)<\/span>\s*<span class="ranks__of">of\s*([\d,]+)<\/span>\s*<\/td>\s*<th[^>]*>In\s*<a[^>]*>Semarang<\/a>/i', $html, $mSmg);
        preg_match('/<span class="ranks__place">(\d+)<\/span>\s*<span class="ranks__of">of\s*([\d,]+)<\/span>\s*<\/td>\s*<th[^>]*>In\s*<a[^>]*>Asia<\/a>/i', $html, $mAsia);
        preg_match('/<span class="ranks__place">(\d+)<\/span>\s*<span class="ranks__of">of\s*([\d,]+)<\/span>\s*<\/td>\s*<th[^>]*>In\s*<a[^>]*>the World<\/a>/i', $html, $mWorld);

        $idRank  = !empty($mId[1]) ? (int)$mId[1] : 65;
        $idTotal = !empty($mId[2]) ? trim($mId[2]) : '562';

        $smgRank  = !empty($mSmg[1]) ? (int)$mSmg[1] : 3;
        $smgTotal = !empty($mSmg[2]) ? trim($mSmg[2]) : '14';

        $asiaRank  = !empty($mAsia[1]) ? (int)$mAsia[1] : 1242;
        $asiaTotal = !empty($mAsia[2]) ? trim($mAsia[2]) : '5,830';

        $worldRank  = !empty($mWorld[1]) ? (int)$mWorld[1] : 3818;
        $worldTotal = !empty($mWorld[2]) ? trim($mWorld[2]) : '14,131';

        // Parsing Peringkat Per Bidang Studi / Jurusan (Khusus Tingkat Indonesia)
        $topics = [];
        $dom = new DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);

        $topicSections = $xpath->query('//div[contains(@class, "block-cont")]');
        foreach ($topicSections as $section) {
            $h2 = $xpath->query('.//h2', $section)->item(0);
            if (!$h2) continue;
            
            $topicTitle = trim(preg_replace('/\s+rankings$/i', '', $h2->textContent));
            $table = $xpath->query('.//table[contains(@class, "table")]', $section)->item(0);
            if (!$table) continue;

            $rows = $xpath->query('.//tbody/tr', $table);
            $subfields = [];
            foreach ($rows as $row) {
                $th = $xpath->query('.//th', $row)->item(0);
                $tds = $xpath->query('.//td', $row);
                if ($th && $tds->length >= 1) {
                    $subfieldName = trim($th->textContent);
                    $indonesiaRank = trim($tds->item(0)->textContent);
                    if ($subfieldName !== '' && is_numeric($indonesiaRank)) {
                        $subfields[] = [
                            'name'           => $subfieldName,
                            'indonesia_rank' => (int)$indonesiaRank
                        ];
                    }
                }
            }

            if (!empty($subfields)) {
                $topics[] = [
                    'category'  => $topicTitle,
                    'subfields' => $subfields
                ];
            }
        }

        $data = [
            'indonesia' => [
                'rank'      => $idRank,
                'total'     => $idTotal,
                'formatted' => '#' . $idRank . ' of ' . $idTotal
            ],
            'semarang' => [
                'rank'      => $smgRank,
                'total'     => $smgTotal,
                'formatted' => '#' . $smgRank . ' of ' . $smgTotal
            ],
            'asia' => [
                'rank'      => $asiaRank,
                'total'     => $asiaTotal,
                'formatted' => '#' . $asiaRank . ' of ' . $asiaTotal
            ],
            'world' => [
                'rank'      => $worldRank,
                'total'     => $worldTotal,
                'formatted' => '#' . $worldRank . ' of ' . $worldTotal
            ],
            'topics'    => $topics,
            'url'       => $url,
            'updated_at'=> date('Y-m-d H:i:s'),
            'from_cache'=> false
        ];

        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        @file_put_contents($cacheFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Sinkronisasi otomatis ke tabel akreditasi jika ada
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE akreditasi SET peringkat = ? WHERE id = 1");
            $stmt->execute(['#' . $idRank . ' of ' . $idTotal]);

            $stmt = $db->prepare("UPDATE akreditasi SET peringkat = ? WHERE id = 2");
            $stmt->execute(['#' . $smgRank . ' of ' . $smgTotal]);
        } catch (Exception $e) {}

        return $data;
    }

    if (file_exists($cacheFile)) {
        $cached = json_decode(@file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['indonesia']['rank'])) {
            return $cached;
        }
    }

    return $default;
}

/**
 * Menghitung Tahun Akademik berdasarkan tanggal tertentu.
 * Tahun akademik dihitung: 1 September tahun N s/d 31 Agustus tahun N+1.
 * Contoh:
 * 2024-09-01 s/d 2025-08-31 => '2024/2025'
 * 2025-09-01 s/d 2026-08-31 => '2025/2026'
 */
function getTahunAkademik(?string $dateStr): ?string {
    if (!$dateStr) return null;
    $time = strtotime($dateStr);
    if (!$time) return null;
    $year  = (int)date('Y', $time);
    $month = (int)date('n', $time);
    if ($month >= 9) {
        return $year . '/' . ($year + 1);
    } else {
        return ($year - 1) . '/' . $year;
    }
}

/**
 * Mendapatkan rentang tanggal awal dan akhir untuk tahun akademik (YYYY/YYYY+1).
 * Contoh input: '2024/2025'
 * Output: ['start' => '2024-09-01', 'end' => '2025-08-31']
 */
function getTahunAkademikDateRange(string $ta): ?array {
    $parts = explode('/', trim($ta));
    if (count($parts) !== 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
        return null;
    }
    $startYear = (int)$parts[0];
    $endYear   = (int)$parts[1];
    return [
        'start' => sprintf('%04d-09-01', $startYear),
        'end'   => sprintf('%04d-08-31', $endYear)
    ];
}

/**
 * Mengambil daftar Tahun Akademik unik yang ada pada data berita/kegiatan di database.
 * Diurutkan dari tahun akademik terbaru ke terlama.
 */
function getDaftarTahunAkademikBerita(): array {
    $taList = [];
    try {
        $db = getDB();
        $stmt = $db->query("SELECT DISTINCT COALESCE(tanggal_publikasi, created_at) AS tgl FROM berita WHERE COALESCE(tanggal_publikasi, created_at) IS NOT NULL ORDER BY tgl DESC");
        $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($dates as $d) {
            $ta = getTahunAkademik($d);
            if ($ta && !in_array($ta, $taList)) {
                $taList[] = $ta;
            }
        }
    } catch (Exception $e) {}
    
    usort($taList, function($a, $b) {
        $ya = (int)explode('/', $a)[0];
        $yb = (int)explode('/', $b)[0];
        return $yb <=> $ya;
    });

    return $taList;
}

/**
 * Menghapus file unggahan secara fisik dari folder uploads/ beserta kemungkinan thumbnail/preview yang dihasilkan.
 * Mendukung string nama file tunggal, path relatif (misal: 'ami/siklus5/foto.webp'),
 * string format JSON array (misal kolom foto_kegiatan AMI), atau PHP array daftar file.
 *
 * @param string|array|null $filePath Path atau nama file yang akan dihapus
 * @param string $subDir Sub-folder opsional di dalam uploads/ (misal: 'penghargaan', 'tim', 'berita', 'akreditasi_prodi')
 * @return bool True jika setidaknya satu file berhasil dihapus
 */
function deleteUploadedFile($filePath, string $subDir = ''): bool {
    if (empty($filePath)) {
        return false;
    }

    // Jika input berupa array
    if (is_array($filePath)) {
        $anyDeleted = false;
        foreach ($filePath as $single) {
            if (deleteUploadedFile($single, $subDir)) {
                $anyDeleted = true;
            }
        }
        return $anyDeleted;
    }

    if (!is_string($filePath)) {
        return false;
    }

    $raw = trim($filePath);
    if ($raw === '' || filter_var($raw, FILTER_VALIDATE_URL)) {
        return false;
    }

    // Cek apakah data berupa JSON string (misal daftar multiple foto_kegiatan di AMI)
    if (str_starts_with($raw, '[') && str_ends_with($raw, ']')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return deleteUploadedFile($decoded, $subDir);
        }
    }

    // Mencegah directory traversal
    if (str_contains($raw, '..')) {
        return false;
    }

    // Tentukan direktori absolut target
    $subDirClean = trim($subDir, "/\\");
    if (!empty($subDirClean)) {
        $baseDir = rtrim(UPLOAD_PATH, "/\\") . '/' . $subDirClean . '/';
        $fileName = basename($raw);
    } else {
        $clean = preg_replace('#^uploads/#i', '', ltrim($raw, "/\\"));
        $dirPart = dirname($clean);
        $baseDir = rtrim(UPLOAD_PATH, "/\\") . ($dirPart !== '.' && $dirPart !== '' ? '/' . $dirPart : '') . '/';
        $fileName = basename($clean);
    }

    $fullPath = $baseDir . $fileName;
    $deleted = false;

    if (file_exists($fullPath) && is_file($fullPath)) {
        @unlink($fullPath);
        $deleted = true;
    }

    // Hapus juga file preview / thumbnail terkait jika ada (misal hasil konversi PDF ke WebP/JPG)
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $baseName = pathinfo($fileName, PATHINFO_FILENAME);

    $possibleThumbs = [
        $baseDir . 'thumb_' . $baseName . '.webp',
        $baseDir . 'thumb_' . $baseName . '.jpg',
        $baseDir . 'thumb_' . $baseName . '.png',
        $baseDir . $baseName . '.webp',
        $baseDir . $baseName . '.jpg',
        $baseDir . $baseName . '.png',
    ];

    // Jika buletin, cek juga folder covers/
    if (str_contains($baseDir, 'buletin')) {
        $coversDir = rtrim(UPLOAD_PATH, "/\\") . '/buletin/covers/';
        $possibleThumbs[] = $coversDir . $fileName;
        $possibleThumbs[] = $coversDir . 'cov_' . $baseName . '.webp';
        $possibleThumbs[] = $coversDir . 'cov_' . $baseName . '.jpg';
        $possibleThumbs[] = $coversDir . 'thumb_' . $baseName . '.webp';
        $possibleThumbs[] = $coversDir . 'thumb_' . $baseName . '.jpg';
        $possibleThumbs[] = $coversDir . $baseName . '.webp';
        $possibleThumbs[] = $coversDir . $baseName . '.jpg';
    }

    foreach ($possibleThumbs as $thumb) {
        if ($thumb !== $fullPath && file_exists($thumb) && is_file($thumb)) {
            @unlink($thumb);
            $deleted = true;
        }
    }

    return $deleted;
}

/**
 * Mengambil daftar item Capaian Mutu & Sertifikat Akreditasi untuk seksi Beranda.
 * Jika belum ada data multi-item, otomatis fallback membuat item pertama dari pengaturan legacy akred_institusi_*.
 */
function getCapaianMutuItems(): array {
    $raw = getPengaturan('capaian_mutu_items', '');
    $items = [];
    if (!empty($raw)) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && !empty($decoded)) {
            $items = array_values($decoded);
        }
    }

    if (empty($items)) {
        $default_cert = file_exists(UPLOAD_PATH . 'akreditasi/2023_Sertifikat_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf') 
            ? '2023_Sertifikat_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf' : '';
        $items[] = [
            'id'              => 1,
            'badge'           => getPengaturan('akred_institusi_badge', 'Akreditasi Institusi'),
            'judul'           => getPengaturan('akred_institusi_judul', "Capaian Mutu\nUniversitas Katolik Soegijapranata"),
            'deskripsi'       => getPengaturan('akred_institusi_teks', 'Universitas kami terus berkomitmen untuk memberikan standar pendidikan terbaik sesuai dengan pedoman Badan Akreditasi Nasional Perguruan Tinggi (BAN-PT).'),
            'peringkat'       => getPengaturan('akred_institusi_peringkat', 'UNGGUL'),
            'nomor_sk'        => getPengaturan('akred_institusi_sk', 'Nomor SK: -'),
            'file_sertifikat' => getPengaturan('akred_institusi_file', $default_cert),
            'btn_text'        => getPengaturan('akred_institusi_btn_text', 'Lihat Akreditasi Program Studi'),
            'btn_link'        => getPengaturan('akred_institusi_btn_link', 'akreditasi-prodi.php'),
            'urutan'          => 1
        ];
    }

    usort($items, function($a, $b) {
        $ua = (int)($a['urutan'] ?? 1);
        $ub = (int)($b['urutan'] ?? 1);
        if ($ua === $ub) {
            return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
        }
        return $ua <=> $ub;
    });

    return $items;
}

/**
 * Menyimpan daftar item Capaian Mutu & Sertifikat Akreditasi dan mensinkronisasikan item pertama ke legacy keys.
 */
function saveCapaianMutuItems(array $items): bool {
    $id_counter = 1;
    foreach ($items as &$it) {
        if (empty($it['id'])) {
            $it['id'] = $id_counter;
        }
        $id_counter = max($id_counter + 1, (int)$it['id'] + 1);
    }
    unset($it);

    $json = json_encode(array_values($items), JSON_UNESCAPED_UNICODE);
    setPengaturan('capaian_mutu_items', $json);

    // Sinkronkan item pertama ke pengaturan lama agar backward-compatible
    if (!empty($items)) {
        $first = $items[0];
        setPengaturan('akred_institusi_badge', $first['badge'] ?? 'Akreditasi Institusi');
        setPengaturan('akred_institusi_judul', $first['judul'] ?? "Capaian Mutu\nUniversitas Katolik Soegijapranata");
        setPengaturan('akred_institusi_peringkat', $first['peringkat'] ?? 'UNGGUL');
        setPengaturan('akred_institusi_sk', $first['nomor_sk'] ?? '');
        setPengaturan('akred_institusi_teks', $first['deskripsi'] ?? '');
        setPengaturan('akred_institusi_file', $first['file_sertifikat'] ?? '');
        setPengaturan('akred_institusi_btn_text', $first['btn_text'] ?? 'Lihat Akreditasi Program Studi');
        setPengaturan('akred_institusi_btn_link', $first['btn_link'] ?? 'akreditasi-prodi.php');
    }

    return true;
}

/**
 * Menurunkan label periode tahun akademik (misal 2024/2025) dari No SK, nama file, atau masa berlaku.
 */
function deriveAkreditasiPeriodeFromData(?string $no_sk, ?string $file_sk = '', ?string $file_cert = '', ?string $masa_berlaku = ''): string {
    $no_sk = (string)$no_sk;
    if (preg_match_all('/\b(20\d{2})\b/', $no_sk, $m) && !empty($m[1])) {
        $yr = (int)end($m[1]);
        return $yr . '/' . ($yr + 1);
    }
    $filesCombined = (string)$file_sk . ' ' . (string)$file_cert;
    if (preg_match('/(20\d{2})/', $filesCombined, $m)) {
        $yr = (int)$m[1];
        return $yr . '/' . ($yr + 1);
    }
    if (!empty($masa_berlaku) && $masa_berlaku !== '0000-00-00' && preg_match('/^(20\d{2})-/', $masa_berlaku, $m)) {
        $yr = max(2015, (int)$m[1] - 5);
        return $yr . '/' . ($yr + 1);
    }
    $now = (int)date('Y');
    return $now . '/' . ($now + 1);
}

/**
 * Inisialisasi skema multi-periode akreditasi & migrasi non-destruktif revisi konten web LPM.
 */
function ensureLpmRevision2026Schema(PDO $db, bool $force = false): void {
    try {
        if (!$force) {
            $chk = $db->prepare("SELECT nilai FROM pengaturan WHERE kunci = 'lpm_rev_2026_12_v1' LIMIT 1");
            $chk->execute();
            if ($chk->fetchColumn() === '1') {
                return;
            }
        }

        // 1. Tabel Multi-Periode SK & Sertifikat Program Studi
        $db->exec("
            CREATE TABLE IF NOT EXISTS `akreditasi_prodi_periode` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `prodi_id` INT NOT NULL,
                `periode` VARCHAR(50) NOT NULL,
                `peringkat` VARCHAR(50) DEFAULT NULL,
                `lembaga` VARCHAR(100) DEFAULT NULL,
                `no_sk` VARCHAR(150) DEFAULT NULL,
                `masa_berlaku` DATE DEFAULT NULL,
                `file_sk` VARCHAR(255) DEFAULT NULL,
                `file_sertifikat` VARCHAR(255) DEFAULT NULL,
                `urutan` INT NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_prodi_id` (`prodi_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 2. Tabel Multi-Periode SK & Sertifikat Akreditasi Institusi
        $db->exec("
            CREATE TABLE IF NOT EXISTS `akreditasi_institusi_periode` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `periode` VARCHAR(50) NOT NULL,
                `peringkat` VARCHAR(50) DEFAULT 'UNGGUL',
                `no_sk` VARCHAR(150) DEFAULT NULL,
                `masa_berlaku` DATE DEFAULT NULL,
                `file_sk` VARCHAR(255) DEFAULT NULL,
                `file_sertifikat` VARCHAR(255) DEFAULT NULL,
                `urutan` INT NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 3. Seed otomatis akreditasi_prodi_periode dari data akreditasi_prodi yang sudah ada
        $prodiRows = $db->query("SELECT * FROM akreditasi_prodi ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
        $chkPer = $db->prepare("SELECT COUNT(*) FROM akreditasi_prodi_periode WHERE prodi_id = ?");
        $insPer = $db->prepare("
            INSERT INTO akreditasi_prodi_periode
            (prodi_id, periode, peringkat, lembaga, no_sk, masa_berlaku, file_sk, file_sertifikat, urutan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        foreach ($prodiRows as $pr) {
            $hasSk = trim((string)($pr['file_sk'] ?? '')) !== '';
            $hasCert = trim((string)($pr['file_sertifikat'] ?? '')) !== '';
            if (!$hasSk && !$hasCert) continue;
            $chkPer->execute([$pr['id']]);
            if ((int)$chkPer->fetchColumn() === 0) {
                $periode = deriveAkreditasiPeriodeFromData($pr['no_sk'] ?? '', $pr['file_sk'] ?? '', $pr['file_sertifikat'] ?? '', $pr['masa_berlaku'] ?? '');
                $mb = (!empty($pr['masa_berlaku']) && $pr['masa_berlaku'] !== '0000-00-00') ? $pr['masa_berlaku'] : null;
                $insPer->execute([
                    $pr['id'],
                    $periode,
                    $pr['peringkat'] ?? '',
                    $pr['lembaga'] ?? '',
                    $pr['no_sk'] ?? '',
                    $mb,
                    $pr['file_sk'] ?? '',
                    $pr['file_sertifikat'] ?? ''
                ]);
            }
        }

        // 4. Seed otomatis akreditasi_institusi_periode dari pengaturan lama
        $instCount = (int)$db->query("SELECT COUNT(*) FROM akreditasi_institusi_periode")->fetchColumn();
        if ($instCount === 0) {
            $getSettingRaw = function(string $k, string $def = '') use ($db): string {
                $st = $db->prepare("SELECT nilai FROM pengaturan WHERE kunci = ? LIMIT 1");
                $st->execute([$k]);
                $v = $st->fetchColumn();
                return ($v !== false && $v !== null && $v !== '') ? (string)$v : $def;
            };
            $inst_cert = $getSettingRaw('akred_institusi_file', '2023_Sertifikat_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf');
            $inst_sk_f = $getSettingRaw('akred_institusi_sk_file', '2023_SK_Akreditasi_ISK_AIPT_UNIKA_Unggul.pdf');
            $inst_per  = $getSettingRaw('akred_institusi_peringkat', 'UNGGUL');
            $inst_sk   = $getSettingRaw('akred_institusi_sk', '');
            $inst_mb   = $getSettingRaw('akred_institusi_masa_berlaku', '2028-12-31');
            if ($inst_cert !== '' || $inst_sk_f !== '') {
                $periode_inst = deriveAkreditasiPeriodeFromData($inst_sk, $inst_sk_f, $inst_cert, $inst_mb);
                $mb_inst = (!empty($inst_mb) && $inst_mb !== '0000-00-00') ? $inst_mb : null;
                $db->prepare("
                    INSERT INTO akreditasi_institusi_periode (periode, peringkat, no_sk, masa_berlaku, file_sk, file_sertifikat, urutan)
                    VALUES (?, ?, ?, ?, ?, ?, 1)
                ")->execute([$periode_inst, $inst_per, $inst_sk, $mb_inst, $inst_sk_f, $inst_cert]);
            }
        }

        // 5. Migrasi non-destruktif pengaturan konten & header sesuai dokumen revisi LPM
        $upsertSetting = $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
        $selSetting    = $db->prepare("SELECT nilai FROM pengaturan WHERE kunci = ? LIMIT 1");

        $migrateSettingIfDefault = function(string $kunci, array $oldDefaults, string $newValue) use ($selSetting, $upsertSetting) {
            $selSetting->execute([$kunci]);
            $row = $selSetting->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                $upsertSetting->execute([$kunci, $newValue]);
                return;
            }
            $curNorm = str_replace("\r\n", "\n", trim((string)$row['nilai']));
            if ($curNorm === '') {
                $upsertSetting->execute([$kunci, $newValue]);
                return;
            }
            foreach ($oldDefaults as $old) {
                if ($curNorm === str_replace("\r\n", "\n", trim($old))) {
                    $upsertSetting->execute([$kunci, $newValue]);
                    return;
                }
            }
        };

        // Footer & Identitas Lembaga
        $migrateSettingIfDefault('site_title', ['LPM UNIKA'], 'Lembaga Penjaminan Mutu');
        $migrateSettingIfDefault('footer_brand_title', ['LPM UNIKA'], 'Lembaga Penjaminan Mutu');
        $migrateSettingIfDefault('footer_brand_subtitle', [], 'Universitas Katolik Soegijapranata');
        $migrateSettingIfDefault('footer_copyright', [], 'Lembaga Penjaminan Mutu Universitas Katolik Soegijapranata. All rights reserved.');

        // Portal SISTA 1.0, SPMI Kemdiktisaintek, SISTA 2.0
        $migrateSettingIfDefault('portal_sista_name', ['Portal SISTA'], 'Portal SISTA 1.0');
        $migrateSettingIfDefault('portal_spmi_name', ['Portal SPMI Kemendikti'], 'Portal SPMI Kemdiktisaintek');
        $migrateSettingIfDefault('portal_eppepp_name', ['Portal E-PPEPP'], 'Portal SISTA 2.0');
        $migrateSettingIfDefault('portal_eppepp_cs_title', ['Tautan Sistem e-PPEPP Belum Dibuka'], 'Tautan Portal SISTA 2.0 Belum Dibuka');
        $migrateSettingIfDefault('portal_eppepp_cs_desc', ['Pelaksanaan dan evaluasi sistem e-PPEPP akan diaktifkan sesuai jadwal.'], 'Pelaksanaan dan evaluasi sistem SISTA 2.0 akan diaktifkan sesuai jadwal.');

        // Mengenal SPMI
        $newSpmiIntro = "Sistem Penjaminan Mutu Internal (SPMI) merupakan suatu sistem yang dikembangkan dan dilaksanakan secara mandiri oleh perguruan tinggi untuk menjamin dan meningkatkan mutu penyelenggaraan pendidikan tinggi secara terencana, sistematis, dan berkelanjutan.\n\nSPMI dilaksanakan melalui siklus PPEPP yang meliputi Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan Standar Pendidikan Tinggi. Siklus ini menjadi landasan bagi seluruh unit kerja, fakultas, dan program studi dalam memastikan bahwa penyelenggaraan pendidikan tinggi telah memenuhi standar yang ditetapkan serta terus ditingkatkan sesuai dengan perkembangan dan kebutuhan institusi.\n\nMelalui penerapan SPMI, Universitas Katolik Soegijapranata membangun komitmen bersama untuk mewujudkan tata kelola perguruan tinggi yang bermutu, akuntabel, dan berorientasi pada perbaikan berkelanjutan.";
        $migrateSettingIfDefault('spmi_intro_title', ['Mengenal SPMI di UNIKA'], 'Mengenal SPMI di Universitas Katolik Soegijapranata');
        $migrateSettingIfDefault('spmi_intro_text', [
            'Sistem Penjaminan Mutu Internal (SPMI) merupakan kegiatan sistemik penjaminan mutu pendidikan tinggi oleh UNIKA Soegijapranata untuk mengawal dan meningkatkan mutu pendidikan tinggi secara berencana dan berkelanjutan.',
            'Sistem Penjaminan Mutu Internal (SPMI) Universitas Katolik Soegijapranata merupakan kegiatan sistemik penjaminan mutu pendidikan tinggi yang dilaksanakan secara mandiri oleh universitas untuk mengendalikan dan meningkatkan penyelenggaraan pendidikan tinggi secara berencana dan berkelanjutan.'
        ], $newSpmiIntro);
        $migrateSettingIfDefault('spmi_intro_quote', [], 'SPMI bukan sekadar kewajiban memenuhi standar, melainkan komitmen bersama untuk membangun budaya mutu dan mewujudkan keunggulan institusi secara berkelanjutan.');
        $migrateSettingIfDefault('spmi_tujuan_title', [], 'Tujuan Pokok SPMI');
        $migrateSettingIfDefault('spmi_tujuan_intro', [], 'Tujuan pokok SPMI meliputi:');
        $migrateSettingIfDefault('spmi_tujuan_items', [
            'Memelihara dan meningkatkan mutu pendidikan tinggi secara berkelanjutan (continuous improvement).'
        ], "Menjamin pemenuhan standar mutu, yaitu memastikan seluruh penyelenggaraan pendidikan tinggi, baik akademik maupun nonakademik, dilaksanakan sesuai standar yang telah ditetapkan.\nMeningkatkan mutu secara berkelanjutan, melalui pelaksanaan siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan).\nMembangun budaya mutu, dengan menumbuhkan kesadaran dan tanggung jawab seluruh sivitas akademika serta unit kerja terhadap mutu.\nMendorong pencapaian visi dan misi perguruan tinggi, melalui penyelenggaraan tridharma perguruan tinggi dan tata kelola institusi yang bermutu.\nMempersiapkan perguruan tinggi menghadapi akreditasi, melalui pengelolaan mutu yang sistematis, terdokumentasi, dan berbasis bukti.");
        $migrateSettingIfDefault('spmi_regulasi_title', [], 'Landasan Regulasi');
        $migrateSettingIfDefault('spmi_regulasi_items', [
            'UU No. 12/2012 tentang Pendidikan Tinggi dan Permendikbudristek No. 53/2023.'
        ], "Undang-Undang Nomor 12 Tahun 2012 tentang Pendidikan Tinggi.\nPeraturan Menteri Pendidikan Tinggi, Sains, dan Teknologi Nomor 39 Tahun 2025 tentang Penjaminan Mutu Pendidikan Tinggi sebagaimana telah diubah dengan Permendiktisaintek Nomor 10 Tahun 2026.");
        $migrateSettingIfDefault('spmi_regulasi_closing', [], 'Melalui landasan regulasi tersebut, Universitas mengembangkan SPMI berdasarkan siklus PPEPP dengan memperhatikan Standar Nasional Pendidikan Tinggi dan standar pendidikan tinggi yang ditetapkan oleh Universitas sesuai visi, misi, dan karakteristik institusi.');

        // Mengenal AMI
        $migrateSettingIfDefault('header_ami_title', ['Pengantar Audit Mutu Internal (AMI)'], 'Mengenal Audit Mutu Internal (AMI)');
        $migrateSettingIfDefault('nav_sub_ami_mengenal', ['Pengantar AMI'], 'Mengenal AMI');
        $migrateSettingIfDefault('ami_intro_title', [], 'Tentang Audit Mutu Internal (AMI)');
        $migrateSettingIfDefault('ami_intro_text', [
            'Audit Mutu Internal (AMI) Universitas Katolik Soegijapranata merupakan proses pengujian yang sistematik, mandiri, dan terdokumentasi untuk memastikan bahwa pelaksanaan penjaminan mutu di seluruh Program Studi dan Unit Kerja telah sesuai dengan Standar SPMI UNIKA.',
            'Audit Mutu Internal (AMI) di lingkungan Universitas Katolik Soegijapranata diselenggarakan secara periodik setiap tahun akademik oleh auditor internal bersertifikasi.'
        ], "Audit Mutu Internal (AMI) Universitas Katolik Soegijapranata merupakan proses evaluasi yang sistematis, independen, objektif, dan terdokumentasi untuk menilai kesesuaian serta efektivitas pelaksanaan Sistem Penjaminan Mutu Internal (SPMI) pada Program Studi, Fakultas, dan Unit Kerja berdasarkan standar mutu yang telah ditetapkan oleh Universitas.\n\nAMI merupakan bagian penting dari siklus PPEPP, khususnya dalam memastikan bahwa standar yang telah ditetapkan tidak hanya dilaksanakan, tetapi juga dievaluasi efektivitasnya dan ditindaklanjuti melalui upaya pengendalian serta peningkatan mutu secara berkelanjutan.");
        $migrateSettingIfDefault('ami_intro_desc2', [
            'AMI bukan kegiatan mencari kesalahan (audit kepatuhan semata), melainkan proses kolaboratif untuk mengidentifikasi potensi peningkatan mutu (opportunity for improvement), mitigasi risiko akademik, dan kesiapan akreditasi eksternal.'
        ], 'AMI tidak dimaksudkan semata-mata untuk menemukan ketidaksesuaian atau kesalahan, melainkan menjadi sarana evaluasi dan perbaikan bersama (continuous improvement). Melalui proses audit, Universitas dapat mengidentifikasi kekuatan, menemukan area yang memerlukan perbaikan (opportunities for improvement), menilai efektivitas pengendalian risiko, serta memperoleh gambaran mengenai kesiapan Program Studi dan Unit Kerja dalam menghadapi akreditasi eksternal.');
        $migrateSettingIfDefault('ami_prinsip_judul', ['Prinsip Kerja AMI'], 'Prinsip Kerja Audit Mutu Internal (AMI)');
        $migrateSettingIfDefault('ami_prinsip_intro', [], "Audit Mutu Internal (AMI) dilaksanakan berdasarkan prinsip-prinsip yang menjamin proses audit berjalan secara profesional, objektif, independen, dan sistematis. Prinsip-prinsip ini menjadi pedoman bagi auditor dalam melaksanakan tugasnya serta bagi auditee dalam memahami dan berpartisipasi aktif selama proses audit.\n\nDalam pelaksanaannya, AMI tidak hanya berfokus pada penilaian kesesuaian terhadap standar mutu yang telah ditetapkan, tetapi juga mengevaluasi efektivitas penerapannya, mengidentifikasi risiko, serta menemukan peluang peningkatan mutu. Oleh karena itu, proses audit dilakukan melalui komunikasi yang terbuka dan konstruktif dengan tetap berlandaskan bukti yang dapat dipertanggungjawabkan.\n\nPrinsip kerja AMI meliputi:");
        $migrateSettingIfDefault('ami_prinsip_text', [
            'Objektif, profesional, independen, berbasis bukti (evidence-based), dan berorientasi solusi.'
        ], "Independensi: Audit dilaksanakan secara mandiri dan bebas dari konflik kepentingan sehingga auditor dapat memberikan penilaian tanpa dipengaruhi kepentingan pribadi maupun pihak tertentu.\nObjektivitas: Setiap penilaian dan kesimpulan didasarkan pada fakta serta kondisi aktual, bukan asumsi, persepsi, atau pendapat subjektif.\nBerbasis Bukti: Setiap temuan dan kesimpulan audit harus didukung oleh bukti yang relevan, valid, memadai, dan dapat diverifikasi.\nSistematis dan Terencana: Audit dilaksanakan berdasarkan tahapan, kriteria, instrumen, dan prosedur yang jelas serta terdokumentasi.\nProfesional dan Berintegritas: Auditor melaksanakan tugas dengan kompetensi, tanggung jawab, kejujuran, kehati-hatian profesional, serta menjaga kerahasiaan informasi.\nBerorientasi pada Perbaikan Berkelanjutan: Hasil audit digunakan untuk mengidentifikasi ketidaksesuaian, risiko, dan peluang perbaikan sebagai dasar pengendalian dan peningkatan mutu.\nKomunikatif dan Konstruktif: Audit dilaksanakan melalui dialog dan komunikasi terbuka antara auditor dan auditee untuk membangun pemahaman bersama serta merumuskan langkah perbaikan yang tepat.");
        $migrateSettingIfDefault('ami_prinsip_closing', [], 'Dengan menerapkan prinsip-prinsip tersebut, AMI diharapkan tidak hanya menjadi mekanisme evaluasi pemenuhan standar, tetapi juga menjadi instrumen strategis dalam membangun budaya mutu, memperkuat tata kelola, dan mendorong peningkatan kinerja seluruh Program Studi, Fakultas, dan Unit Kerja di lingkungan Universitas Katolik Soegijapranata.');
        $migrateSettingIfDefault('ami_sasaran_judul', ['Sasaran Audit'], 'Sasaran Audit Mutu Internal (AMI)');
        $migrateSettingIfDefault('ami_sasaran_intro', [], "Sasaran Audit Mutu Internal (AMI) mencakup seluruh aspek penyelenggaraan pendidikan tinggi, baik akademik maupun nonakademik, pada Program Studi, Fakultas, dan Unit Kerja di lingkungan Universitas Katolik Soegijapranata.\n\nAMI bertujuan memastikan bahwa standar mutu yang telah ditetapkan tidak hanya terdokumentasi, tetapi benar-benar dilaksanakan, dievaluasi, dan ditingkatkan secara berkelanjutan.\n\nSecara umum, sasaran AMI meliputi:");
        $migrateSettingIfDefault('ami_sasaran_text', [
            'Seluruh Fakultas, Program Studi, Lembaga Penelitian, Pengabdian, dan Unit Pelaksana Teknis.'
        ], "Pemenuhan Standar Mutu: Kesesuaian pelaksanaan kegiatan dengan SN Dikti dan Standar Pendidikan Tinggi yang ditetapkan Universitas.\nPelaksanaan Tridharma: Keterlaksanaan dan ketercapaian mutu pendidikan, penelitian, dan pengabdian kepada masyarakat.\nTata Kelola: Efektivitas pengelolaan dan pencapaian sasaran kinerja Fakultas, Program Studi, dan Unit Kerja.\nImplementasi SPMI: Konsistensi pelaksanaan siklus PPEPP.\nPengelolaan Risiko: Identifikasi, mitigasi, dan pengendalian risiko yang memengaruhi pencapaian sasaran mutu.\nTindak Lanjut Perbaikan: Efektivitas penyelesaian temuan audit dan pelaksanaan peningkatan mutu.");

        // Buletin JAMUS
        $migrateSettingIfDefault('buletin_section_title', ['Rak Pengarsipan Buletin JAMUS'], 'Arsip Buletin JAMUS');
        $migrateSettingIfDefault('buletin_intro_text', [], 'Temukan beragam informasi, wawasan, dan inspirasi seputar penjaminan mutu melalui koleksi Buletin JAMUS. Jelajahi setiap edisi berdasarkan tahun terbit untuk mengikuti perkembangan, praktik baik, dan upaya peningkatan mutu di Universitas Katolik Soegijapranata.');
        $migrateSettingIfDefault('buletin_section_desc', [], 'Pilih tahun terbit untuk memfokuskan koleksi atau jelajahi seluruh edisi Buletin JAMUS Universitas Katolik Soegijapranata.');

        // Menu Layanan & Regulasi Permendiktisaintek (menggantikan Permendikbud)
        $selSetting->execute(['pelatihan_narasi_lengkap']);
        $pelNarasi = $selSetting->fetchColumn();
        if ($pelNarasi !== false && is_string($pelNarasi) && stripos($pelNarasi, 'Permendikbud') !== false) {
            $pelUpdated = str_replace(
                ['Permendikbudristek No. 53 Tahun 2023', 'Permendikbudristek Nomor 53 Tahun 2023', 'Permendikbudristek No. 53/2023', 'Permendikbudristek', 'Permendikbud'],
                ['Permendiktisaintek No. 39 Tahun 2025 sebagaimana telah diubah dengan Permendiktisaintek No. 10 Tahun 2026', 'Permendiktisaintek Nomor 39 Tahun 2025 sebagaimana telah diubah dengan Permendiktisaintek Nomor 10 Tahun 2026', 'Permendiktisaintek No. 39 Tahun 2025 & No. 10 Tahun 2026', 'Permendiktisaintek', 'Permendiktisaintek'],
                $pelNarasi
            );
            $upsertSetting->execute(['pelatihan_narasi_lengkap', $pelUpdated]);
        }

        // Bersihkan referensi Permendikbud di tabel layanan / glosarium / dokumen siklus AMI
        try {
            $db->exec("UPDATE glosarium SET kategori = 'Permendiktisaintek' WHERE kategori IN ('Permendikbud', 'Permendikbudristek')");
            $db->exec("UPDATE glosarium SET sumber = 'Permendiktisaintek No. 39/2025' WHERE sumber IN ('Permendikbud', 'Permendikbudristek')");
        } catch (Exception $e) {}
        foreach (['layanan_pelatihan' => ['deskripsi', 'materi_pokok'], 'layanan_faq' => ['pertanyaan', 'jawaban'], 'layanan_keunggulan' => ['deskripsi'], 'layanan_alur' => ['deskripsi']] as $tbl => $cols) {
            try {
                foreach ($cols as $col) {
                    $db->exec("UPDATE `$tbl` SET `$col` = REPLACE(REPLACE(REPLACE(`$col`, 'Permendikbudristek No. 53 Tahun 2023', 'Permendiktisaintek No. 39 Tahun 2025 sebagaimana telah diubah dengan Permendiktisaintek No. 10 Tahun 2026'), 'Permendikbudristek', 'Permendiktisaintek'), 'Permendikbud', 'Permendiktisaintek') WHERE `$col` LIKE '%Permendikbud%'");
                }
            } catch (Exception $e) {}
        }

        // Perbarui blocks_json pada pages untuk spmi jika masih menggunakan teks default lama
        try {
            $spmiRow = $db->query("SELECT blocks_json FROM pages WHERE slug = 'spmi' LIMIT 1")->fetchColumn();
            if ($spmiRow) {
                $blocks = json_decode($spmiRow, true);
                if (is_array($blocks)) {
                    $changed = false;
                    foreach ($blocks as &$blk) {
                        if (($blk['type'] ?? '') === 'spmi_pengantar') {
                            if (($blk['title'] ?? '') === 'Mengenal SPMI di UNIKA') {
                                $blk['title'] = 'Mengenal SPMI di Universitas Katolik Soegijapranata';
                                $changed = true;
                            }
                            if (strpos($blk['subtitle'] ?? '', 'kegiatan sistemik penjaminan mutu pendidikan tinggi yang dilaksanakan secara mandiri') !== false) {
                                $blk['subtitle'] = $newSpmiIntro;
                                $changed = true;
                            }
                        }
                    }
                    unset($blk);
                    if ($changed) {
                        $db->prepare("UPDATE pages SET blocks_json = ? WHERE slug = 'spmi'")->execute([json_encode($blocks, JSON_UNESCAPED_UNICODE)]);
                    }
                }
            }
        } catch (Exception $e) {}

        // Tandai migrasi selesai
        $upsertSetting->execute(['lpm_rev_2026_12_v1', '1']);
    } catch (Exception $e) {
        // Jangan gagalkan bootstrap aplikasi bila tabel belum siap sepenuhnya
    }
}

/**
 * Cek apakah halaman target untuk pilihan menu navbar berstatus publish / siap ditampilkan.
 */
function isNavbarTargetPagePublished(string $slugOrFile): bool {
    $rec = findPageRecord($slugOrFile);
    if (!$rec) {
        return true;
    }
    return ($rec['status'] ?? 'publish') === 'publish';
}

/**
 * Katalog seluruh halaman & grup dropdown yang siap dipilih sebagai item Bar Navigasi Atas / Sub-Menu.
 */
function getNavbarPagesCatalog(bool $includeDrafts = false): array {
    $site = defined('SITE_URL') ? SITE_URL : '';

    $items = [
        // 1. Menu Utama & Grup Dropdown
        'beranda' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'Beranda',
            'option_label'    => 'Beranda (Halaman Utama)',
            'url'             => $site . '/',
            'icon'            => 'bi-house-door-fill',
            'visibility_slug' => 'beranda',
            'is_ready'        => isNavbarTargetPagePublished('beranda'),
        ],
        'profil' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'Profil',
            'option_label'    => 'Profil (Menu Dropdown Profil)',
            'url'             => $site . '/profil.php',
            'icon'            => 'bi-building',
            'dropdown_group'  => 'profil',
            'visibility_slug' => 'profil',
            'is_ready'        => isNavbarTargetPagePublished('profil'),
        ],
        'spmi' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'SPMI',
            'option_label'    => 'SPMI (Menu Dropdown SPMI)',
            'url'             => $site . '/spmi.php',
            'icon'            => 'bi-diagram-3-fill',
            'dropdown_group'  => 'spmi',
            'visibility_slug' => 'spmi',
            'is_ready'        => isNavbarTargetPagePublished('spmi'),
        ],
        'ami' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'AMI',
            'option_label'    => 'AMI (Menu Dropdown AMI)',
            'url'             => $site . '/ami.php',
            'icon'            => 'bi-shield-check',
            'dropdown_group'  => 'ami',
            'visibility_slug' => 'ami',
            'is_ready'        => isNavbarTargetPagePublished('ami'),
        ],
        'akreditasi' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'Akreditasi',
            'option_label'    => 'Akreditasi (Menu Dropdown Akreditasi)',
            'url'             => $site . '/akreditasi-institusi.php',
            'icon'            => 'bi-patch-check-fill',
            'dropdown_group'  => 'akreditasi',
            'visibility_slug' => 'akreditasi',
            'is_ready'        => isNavbarTargetPagePublished('akreditasi'),
        ],
        'faq_group' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'FAQ',
            'option_label'    => 'FAQ (Menu Dropdown FAQ & Edukasi)',
            'url'             => $site . '/faq.php',
            'icon'            => 'bi-lightbulb-fill',
            'dropdown_group'  => 'faq',
            'visibility_slug' => 'knowledge',
            'is_ready'        => isNavbarTargetPagePublished('knowledge'),
        ],
        'berita' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'Kegiatan',
            'option_label'    => 'Kegiatan (Berita & Agenda)',
            'url'             => $site . '/berita.php',
            'icon'            => 'bi-newspaper',
            'visibility_slug' => 'berita',
            'is_ready'        => isNavbarTargetPagePublished('berita'),
        ],
        'layanan_group' => [
            'group'           => 'Menu Utama & Grup Dropdown',
            'nav_label'       => 'Layanan',
            'option_label'    => 'Layanan (Menu Dropdown Layanan)',
            'url'             => $site . '/layanan.php',
            'icon'            => 'bi-chat-dots-fill',
            'dropdown_group'  => 'layanan',
            'visibility_slug' => 'layanan',
            'is_ready'        => isNavbarTargetPagePublished('layanan'),
        ],

        // 2. Halaman Profil
        'profil_sejarah' => [
            'group'        => 'Halaman Profil',
            'nav_label'    => 'Profil & Sejarah LPM',
            'option_label' => 'Profil & Sejarah LPM',
            'url'          => $site . '/profil.php?view=sejarah',
            'icon'         => 'bi-clock-history',
            'is_ready'     => isNavbarTargetPagePublished('profil'),
        ],
        'profil_visimisi' => [
            'group'        => 'Halaman Profil',
            'nav_label'    => 'Visi dan Misi',
            'option_label' => 'Visi dan Misi',
            'url'          => $site . '/profil.php?view=visi-misi',
            'icon'         => 'bi-compass',
            'is_ready'     => isNavbarTargetPagePublished('profil'),
        ],
        'profil_struktur' => [
            'group'        => 'Halaman Profil',
            'nav_label'    => 'Struktur Organisasi',
            'option_label' => 'Struktur Organisasi',
            'url'          => $site . '/profil.php?view=struktur',
            'icon'         => 'bi-diagram-3',
            'is_ready'     => isNavbarTargetPagePublished('profil'),
        ],

        // 3. Halaman SPMI
        'spmi_mengenal' => [
            'group'        => 'Halaman SPMI',
            'nav_label'    => 'Mengenal SPMI',
            'option_label' => 'Mengenal SPMI',
            'url'          => $site . '/spmi.php?view=mengenal',
            'icon'         => 'bi-info-circle-fill',
            'is_ready'     => isNavbarTargetPagePublished('spmi'),
        ],
        'spmi_ppepp' => [
            'group'        => 'Halaman SPMI',
            'nav_label'    => 'Siklus PPEPP',
            'option_label' => 'Siklus PPEPP',
            'url'          => $site . '/spmi.php?view=ppepp',
            'icon'         => 'bi-arrow-repeat',
            'is_ready'     => isNavbarTargetPagePublished('spmi'),
        ],
        'spmi_dokumen' => [
            'group'        => 'Halaman SPMI',
            'nav_label'    => 'Dokumen SPMI',
            'option_label' => 'Dokumen SPMI',
            'url'          => $site . '/spmi.php?view=dokumen',
            'icon'         => 'bi-file-earmark-check-fill',
            'is_ready'     => isNavbarTargetPagePublished('spmi'),
        ],

        // 4. Halaman AMI
        'ami_mengenal' => [
            'group'        => 'Halaman AMI',
            'nav_label'    => 'Mengenal AMI',
            'option_label' => 'Mengenal AMI',
            'url'          => $site . '/ami.php',
            'icon'         => 'bi-info-circle-fill',
            'is_ready'     => isNavbarTargetPagePublished('ami'),
        ],
        'ami_siklus' => [
            'group'        => 'Halaman AMI',
            'nav_label'    => 'Siklus AMI',
            'option_label' => 'Siklus AMI',
            'url'          => $site . '/siklus-ami.php',
            'icon'         => 'bi-arrow-repeat',
            'is_ready'     => isNavbarTargetPagePublished('ami'),
        ],
        'kalender_ami' => [
            'group'        => 'Halaman AMI',
            'nav_label'    => 'Kalender AMI',
            'option_label' => 'Kalender AMI',
            'url'          => $site . '/kalender-ami.php',
            'icon'         => 'bi-calendar-check-fill',
            'is_ready'     => isNavbarTargetPagePublished('ami'),
        ],

        // 5. Halaman Akreditasi & Pemeringkatan
        'akred_institusi' => [
            'group'        => 'Halaman Akreditasi & Pemeringkatan',
            'nav_label'    => 'Akreditasi Institusi',
            'option_label' => 'Akreditasi Institusi',
            'url'          => $site . '/akreditasi-institusi.php',
            'icon'         => 'bi-award-fill',
            'is_ready'     => isNavbarTargetPagePublished('akreditasi'),
        ],
        'akred_lembaga' => [
            'group'        => 'Halaman Akreditasi & Pemeringkatan',
            'nav_label'    => 'Lembaga Akreditasi',
            'option_label' => 'Lembaga Akreditasi',
            'url'          => $site . '/lembaga-akreditasi.php',
            'icon'         => 'bi-bank2',
            'is_ready'     => isNavbarTargetPagePublished('akreditasi'),
        ],
        'akred_pemeringkatan' => [
            'group'        => 'Halaman Akreditasi & Pemeringkatan',
            'nav_label'    => 'Pemeringkatan',
            'option_label' => 'Pemeringkatan',
            'url'          => $site . '/pemeringkatan.php',
            'icon'         => 'bi-bar-chart-line-fill',
            'is_ready'     => isNavbarTargetPagePublished('akreditasi'),
        ],
        'akred_prodi' => [
            'group'        => 'Halaman Akreditasi & Pemeringkatan',
            'nav_label'    => 'Daftar Program Studi',
            'option_label' => 'Daftar Program Studi',
            'url'          => $site . '/akreditasi-prodi.php',
            'icon'         => 'bi-mortarboard-fill',
            'is_ready'     => isNavbarTargetPagePublished('akreditasi'),
        ],
        'penghargaan' => [
            'group'        => 'Halaman Akreditasi & Pemeringkatan',
            'nav_label'    => 'Capaian & Penghargaan',
            'option_label' => 'Capaian & Penghargaan',
            'url'          => $site . '/penghargaan.php',
            'icon'         => 'bi-trophy-fill',
            'is_ready'     => isNavbarTargetPagePublished('akreditasi'),
        ],

        // 6. Halaman FAQ & Pusat Pengetahuan
        'faq_main' => [
            'group'        => 'Halaman FAQ & Pusat Pengetahuan',
            'nav_label'    => 'Tanya Jawab (FAQ)',
            'option_label' => 'Tanya Jawab (FAQ)',
            'url'          => $site . '/faq.php',
            'icon'         => 'bi-question-circle-fill',
            'is_ready'     => isNavbarTargetPagePublished('knowledge'),
        ],
        'glosarium' => [
            'group'        => 'Halaman FAQ & Pusat Pengetahuan',
            'nav_label'    => 'Glosarium Mutu',
            'option_label' => 'Glosarium Mutu',
            'url'          => $site . '/glosarium.php',
            'icon'         => 'bi-book-fill',
            'is_ready'     => isNavbarTargetPagePublished('knowledge'),
        ],
        'kalender_mutu' => [
            'group'        => 'Halaman FAQ & Pusat Pengetahuan',
            'nav_label'    => 'Kalender Mutu',
            'option_label' => 'Kalender Mutu',
            'url'          => $site . '/kalender-mutu.php',
            'icon'         => 'bi-calendar3-event-fill',
            'is_ready'     => isNavbarTargetPagePublished('knowledge'),
        ],
        'buletin' => [
            'group'        => 'Halaman FAQ & Pusat Pengetahuan',
            'nav_label'    => 'Buletin JAMUS',
            'option_label' => 'Buletin JAMUS',
            'url'          => $site . '/buletin.php',
            'icon'         => 'bi-journal-bookmark-fill',
            'is_ready'     => isNavbarTargetPagePublished('knowledge'),
        ],
        'knowledge_hub' => [
            'group'        => 'Halaman FAQ & Pusat Pengetahuan',
            'nav_label'    => 'Knowledge Center',
            'option_label' => 'Knowledge Center',
            'url'          => $site . '/knowledge.php',
            'icon'         => 'bi-collection-fill',
            'is_ready'     => isNavbarTargetPagePublished('knowledge'),
        ],

        // 7. Halaman Layanan
        'layanan_pelatihan' => [
            'group'        => 'Halaman Layanan',
            'nav_label'    => 'Info Pelatihan',
            'option_label' => 'Info Pelatihan',
            'url'          => $site . '/pelatihan.php',
            'icon'         => 'bi-mortarboard-fill',
            'icon_style'   => 'background:rgba(124,58,237,0.12);color:#7C3AED;',
            'is_ready'     => isNavbarTargetPagePublished('layanan'),
        ],
        'layanan_kunjungan' => [
            'group'        => 'Halaman Layanan',
            'nav_label'    => 'Kunjungan Studi Banding',
            'option_label' => 'Kunjungan Studi Banding',
            'url'          => $site . '/kunjungan.php',
            'icon'         => 'bi-building-fill-check',
            'icon_style'   => 'background:rgba(2,132,199,0.12);color:#0284C7;',
            'is_ready'     => isNavbarTargetPagePublished('layanan'),
        ],
        'layanan_survei' => [
            'group'        => 'Halaman Layanan',
            'nav_label'    => 'Survey Kepuasan Layanan LPM',
            'option_label' => 'Survey Kepuasan Layanan LPM',
            'url'          => $site . '/survei-kepuasan.php',
            'icon'         => 'bi-emoji-smile-fill',
            'icon_style'   => 'background:rgba(16,185,129,0.12);color:#059669;',
            'is_ready'     => isNavbarTargetPagePublished('layanan'),
        ],
        'layanan_evaluasi' => [
            'group'        => 'Halaman Layanan',
            'nav_label'    => 'Evaluasi Kinerja',
            'option_label' => 'Evaluasi Kinerja',
            'url'          => $site . '/evaluasi-kinerja.php',
            'icon'         => 'bi-person-check-fill',
            'icon_style'   => 'background:rgba(106,27,154,0.12);color:var(--purple);',
            'is_ready'     => isNavbarTargetPagePublished('layanan') && getPengaturan('evaluasi_kinerja_aktif', '1') == '1',
        ],
        'layanan_kritik' => [
            'group'        => 'Halaman Layanan',
            'nav_label'    => 'Kritik & Saran',
            'option_label' => 'Kritik & Saran',
            'url'          => $site . '/layanan.php',
            'icon'         => 'bi-chat-left-text-fill',
            'is_ready'     => isNavbarTargetPagePublished('layanan'),
        ],

        // 8. Halaman Lainnya (Siap Ditampilkan)
        'mutu_data' => [
            'group'        => 'Halaman Lainnya (Siap Ditampilkan)',
            'nav_label'    => 'Mutu & Data Statistik',
            'option_label' => 'Mutu & Data Statistik',
            'url'          => $site . '/mutu-data.php',
            'icon'         => 'bi-graph-up-arrow',
            'is_ready'     => isNavbarTargetPagePublished('mutu-data'),
        ],
        'dokumen_pusat' => [
            'group'        => 'Halaman Lainnya (Siap Ditampilkan)',
            'nav_label'    => 'Dokumen Mutu & Regulasi',
            'option_label' => 'Dokumen Mutu & Regulasi',
            'url'          => $site . '/dokumen.php',
            'icon'         => 'bi-folder2-open',
            'is_ready'     => isNavbarTargetPagePublished('dokumen'),
        ],
        'kontak' => [
            'group'        => 'Halaman Lainnya (Siap Ditampilkan)',
            'nav_label'    => 'Kontak LPM',
            'option_label' => 'Kontak LPM',
            'url'          => $site . '/kontak.php',
            'icon'         => 'bi-telephone-fill',
            'is_ready'     => isNavbarTargetPagePublished('kontak'),
        ],
    ];

    // 9. Halaman Dinamis Tambahan dari tabel pages
    try {
        $db = getDB();
        $dynStmt = $db->query("SELECT id, judul, slug, nav_label, status FROM pages WHERE (custom_url IS NULL OR custom_url = '') ORDER BY urutan ASC, judul ASC");
        while ($drow = $dynStmt->fetch(PDO::FETCH_ASSOC)) {
            $slug = trim((string)($drow['slug'] ?? ''));
            if ($slug === '') continue;
            $label = trim((string)($drow['nav_label'] ?: $drow['judul']));
            $items['page_slug:' . $slug] = [
                'group'        => 'Halaman Dinamis Tambahan',
                'nav_label'    => $label,
                'option_label' => $label . ' (/page.php?slug=' . $slug . ')',
                'url'          => $site . '/page.php?slug=' . urlencode($slug),
                'icon'         => 'bi-file-earmark-richtext',
                'slug'         => $slug,
                'is_ready'     => (($drow['status'] ?? 'publish') === 'publish'),
            ];
        }
    } catch (Exception $e) {}

    if (!$includeDrafts) {
        return array_filter($items, static function ($item) {
            return !empty($item['is_ready']);
        });
    }
    return $items;
}

/**
 * Nilai default slot Menu Utama & Sub-Menu Bar Navigasi Atas.
 */
function getNavbarSlotDefaults(): array {
    return [
        // 8 Slot Menu Utama
        'nav_slot_main_1' => 'beranda',
        'nav_slot_main_2' => 'profil',
        'nav_slot_main_3' => 'spmi',
        'nav_slot_main_4' => 'ami',
        'nav_slot_main_5' => 'akreditasi',
        'nav_slot_main_6' => 'faq_group',
        'nav_slot_main_7' => 'berita',
        'nav_slot_main_8' => 'layanan_group',

        // Sub-Menu Profil (4 slot)
        'nav_slot_profil_1' => 'profil_sejarah',
        'nav_slot_profil_2' => 'profil_visimisi',
        'nav_slot_profil_3' => 'profil_struktur',
        'nav_slot_profil_4' => '__none__',

        // Sub-Menu SPMI (4 slot)
        'nav_slot_spmi_1' => 'spmi_mengenal',
        'nav_slot_spmi_2' => 'spmi_ppepp',
        'nav_slot_spmi_3' => 'spmi_dokumen',
        'nav_slot_spmi_4' => '__none__',

        // Sub-Menu AMI (3 slot)
        'nav_slot_ami_1' => 'ami_mengenal',
        'nav_slot_ami_2' => 'ami_siklus',
        'nav_slot_ami_3' => '__none__',

        // Sub-Menu Akreditasi (5 slot)
        'nav_slot_akred_1' => 'akred_institusi',
        'nav_slot_akred_2' => 'akred_lembaga',
        'nav_slot_akred_3' => 'akred_pemeringkatan',
        'nav_slot_akred_4' => 'akred_prodi',
        'nav_slot_akred_5' => '__none__',

        // Sub-Menu FAQ (5 slot)
        'nav_slot_faq_1' => 'faq_main',
        'nav_slot_faq_2' => 'glosarium',
        'nav_slot_faq_3' => 'kalender_mutu',
        'nav_slot_faq_4' => 'buletin',
        'nav_slot_faq_5' => '__none__',

        // Sub-Menu Layanan (5 slot)
        'nav_slot_layanan_1' => 'layanan_pelatihan',
        'nav_slot_layanan_2' => 'layanan_kunjungan',
        'nav_slot_layanan_3' => 'layanan_survei',
        'nav_slot_layanan_4' => 'layanan_evaluasi',
        'nav_slot_layanan_5' => '__none__',
    ];
}

/**
 * Cek apakah item katalog navbar sedang aktif berdasarkan script & query parameter saat ini.
 */
function isNavbarCatalogItemActive(string $key, string $current_page, string $current_slug = ''): bool {
    $view = $_GET['view'] ?? '';
    switch ($key) {
        case 'beranda':
            return $current_page === 'index';
        case 'profil':
            return in_array($current_page, ['profil', 'profil-sejarah', 'visi-misi', 'struktur-organisasi'], true);
        case 'profil_sejarah':
            return ($current_page === 'profil' && $view === 'sejarah') || $current_page === 'profil-sejarah';
        case 'profil_visimisi':
            return ($current_page === 'profil' && $view === 'visi-misi') || $current_page === 'visi-misi';
        case 'profil_struktur':
            return ($current_page === 'profil' && $view === 'struktur') || $current_page === 'struktur-organisasi';
        case 'spmi':
            return $current_page === 'spmi';
        case 'spmi_mengenal':
            return $current_page === 'spmi' && ($view === 'mengenal' || ($view === '' && !isset($_GET['kategori']) && !isset($_GET['tahun'])));
        case 'spmi_ppepp':
            return $current_page === 'spmi' && $view === 'ppepp';
        case 'spmi_dokumen':
            return $current_page === 'spmi' && ($view === 'dokumen' || isset($_GET['kategori']) || isset($_GET['tahun']));
        case 'ami':
            return in_array($current_page, ['ami', 'siklus-ami', 'kalender-ami'], true);
        case 'ami_mengenal':
            return $current_page === 'ami';
        case 'ami_siklus':
            return $current_page === 'siklus-ami';
        case 'kalender_ami':
            return $current_page === 'kalender-ami';
        case 'akreditasi':
            return in_array($current_page, ['akreditasi', 'akreditasi-institusi', 'lembaga-akreditasi', 'pemeringkatan', 'penghargaan', 'akreditasi-prodi'], true);
        case 'akred_institusi':
            return $current_page === 'akreditasi-institusi';
        case 'akred_lembaga':
            return $current_page === 'lembaga-akreditasi';
        case 'akred_pemeringkatan':
            return in_array($current_page, ['pemeringkatan', 'penghargaan'], true);
        case 'akred_prodi':
            return $current_page === 'akreditasi-prodi';
        case 'penghargaan':
            return $current_page === 'penghargaan';
        case 'faq_group':
            return in_array($current_page, ['faq', 'glosarium', 'kalender-mutu', 'buletin', 'knowledge'], true);
        case 'faq_main':
            return $current_page === 'faq';
        case 'glosarium':
            return $current_page === 'glosarium';
        case 'kalender_mutu':
            return $current_page === 'kalender-mutu';
        case 'buletin':
            return $current_page === 'buletin';
        case 'knowledge_hub':
            return $current_page === 'knowledge';
        case 'berita':
            return in_array($current_page, ['berita', 'berita-detail'], true);
        case 'layanan_group':
            return in_array($current_page, ['layanan', 'kunjungan', 'pelatihan-eksternal', 'pelatihan', 'survei-kepuasan', 'feedback-kunjungan', 'kritik-saran', 'evaluasi-kinerja'], true);
        case 'layanan_pelatihan':
            return in_array($current_page, ['pelatihan-eksternal', 'pelatihan'], true);
        case 'layanan_kunjungan':
            return $current_page === 'kunjungan' || ($current_page === 'layanan' && ($_GET['tab'] ?? '') === 'kunjungan');
        case 'layanan_survei':
            return in_array($current_page, ['survei-kepuasan', 'feedback-kunjungan', 'kritik-saran'], true);
        case 'layanan_evaluasi':
            return $current_page === 'evaluasi-kinerja';
        case 'layanan_kritik':
            return $current_page === 'layanan' && ($_GET['tab'] ?? '') !== 'kunjungan';
        case 'mutu_data':
            return $current_page === 'mutu-data';
        case 'dokumen_pusat':
            return $current_page === 'dokumen';
        case 'kontak':
            return $current_page === 'kontak';
    }
    if (strpos($key, 'page_slug:') === 0) {
        $targetSlug = substr($key, 10);
        return $current_page === 'page' && $current_slug === $targetSlug;
    }
    return false;
}

