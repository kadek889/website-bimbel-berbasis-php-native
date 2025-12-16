<?php
/**
 * Application Constants
 * Sistem Informasi Bimbingan Belajar Sekolah
 */

// Application Info
define('APP_NAME', 'EduGuide Bimbel');
define('APP_VERSION', '1.0.0');
define('APP_TAGLINE', 'Sistem Informasi Bimbingan Belajar Sekolah');

// Base URL - adjust according to your setup
define('BASE_URL', '/bimbel/');

// Paths
define('ROOT_PATH', dirname(__DIR__) . '/');
define('UPLOAD_PATH', ROOT_PATH . 'assets/uploads/');
define('MATERI_PATH', UPLOAD_PATH . 'materi/');
define('LAPORAN_PATH', UPLOAD_PATH . 'laporan/');
define('PROFIL_PATH', UPLOAD_PATH . 'profil/');

// Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_TUTOR', 'tutor');
define('ROLE_SISWA', 'siswa');
define('ROLE_ORTU', 'ortu');

// Status
define('STATUS_AKTIF', 'aktif');
define('STATUS_NONAKTIF', 'nonaktif');

// Pagination
define('ITEMS_PER_PAGE', 10);

// File Upload Limits
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx']);
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Session timeout (30 minutes)
define('SESSION_TIMEOUT', 1800);

// Date format
define('DATE_FORMAT', 'd/m/Y');
define('DATETIME_FORMAT', 'd/m/Y H:i');

// Grade scale
define('GRADE_SCALE', [
    'A' => ['min' => 90, 'max' => 100, 'label' => 'Sangat Baik'],
    'B' => ['min' => 80, 'max' => 89, 'label' => 'Baik'],
    'C' => ['min' => 70, 'max' => 79, 'label' => 'Cukup'],
    'D' => ['min' => 60, 'max' => 69, 'label' => 'Kurang'],
    'E' => ['min' => 0, 'max' => 59, 'label' => 'Sangat Kurang']
]);
?>
