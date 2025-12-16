<?php
/**
 * Main Configuration
 * Sistem Informasi Bimbingan Belajar Sekolah
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Base URL - Sesuaikan dengan URL aplikasi Anda
define('BASE_URL', 'http://localhost/bimbel');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_bimbel');
define('DB_USER', 'root');
define('DB_PASS', '');

// Upload paths
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$conn = null;

function getConnection() {
    global $conn;
    
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($conn->connect_error) {
            die("Koneksi database gagal: " . $conn->connect_error);
        }
        
        // Create database if not exists
        $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db(DB_NAME);
        $conn->set_charset("utf8mb4");
        
        // Check if tables exist, if not run setup
        $result = $conn->query("SHOW TABLES LIKE 'users'");
        if ($result->num_rows == 0) {
            setupDatabase();
        }
    }
    
    return $conn;
}

function setupDatabase() {
    global $conn;
    
    // Create all tables
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'tutor', 'siswa', 'ortu') NOT NULL,
        foto VARCHAR(255) DEFAULT 'default.png',
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        last_login DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS tutors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        nip VARCHAR(30),
        no_telp VARCHAR(20),
        alamat TEXT,
        pendidikan VARCHAR(100),
        spesialisasi VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        nis VARCHAR(30),
        tanggal_lahir DATE,
        jenis_kelamin ENUM('L', 'P'),
        no_telp VARCHAR(20),
        asal_sekolah VARCHAR(150),
        kelas_sekolah VARCHAR(20),
        alamat TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS parents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        no_telp VARCHAR(20),
        alamat TEXT,
        pekerjaan VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS parent_student (
        id INT AUTO_INCREMENT PRIMARY KEY,
        parent_id INT NOT NULL,
        student_id INT NOT NULL,
        hubungan ENUM('ayah', 'ibu', 'wali') DEFAULT 'wali',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode VARCHAR(20) NOT NULL UNIQUE,
        nama VARCHAR(100) NOT NULL,
        deskripsi TEXT,
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS programs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode VARCHAR(20) NOT NULL UNIQUE,
        nama VARCHAR(100) NOT NULL,
        deskripsi TEXT,
        tingkat ENUM('SD', 'SMP', 'SMA', 'Umum'),
        durasi INT DEFAULT 60,
        biaya DECIMAL(12,2) DEFAULT 0,
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode VARCHAR(20) NOT NULL UNIQUE,
        nama VARCHAR(100) NOT NULL,
        program_id INT,
        subject_id INT,
        tutor_id INT,
        kapasitas INT DEFAULT 20,
        ruangan VARCHAR(50),
        status ENUM('aktif', 'nonaktif', 'selesai') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS class_students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        student_id INT NOT NULL,
        tanggal_gabung DATE,
        status ENUM('aktif', 'nonaktif', 'lulus') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        hari ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu') NOT NULL,
        jam_mulai TIME NOT NULL,
        jam_selesai TIME NOT NULL,
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS attendances (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        student_id INT NOT NULL,
        tanggal DATE NOT NULL,
        status ENUM('hadir', 'izin', 'sakit', 'alpha') NOT NULL,
        keterangan TEXT,
        recorded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS grades (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        student_id INT NOT NULL,
        jenis ENUM('tugas', 'quiz', 'uts', 'uas', 'praktik') DEFAULT 'tugas',
        judul VARCHAR(150) NOT NULL,
        nilai DECIMAL(5,2) NOT NULL,
        nilai_max DECIMAL(5,2) DEFAULT 100,
        tanggal DATE,
        catatan TEXT,
        recorded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS materials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        judul VARCHAR(200) NOT NULL,
        deskripsi TEXT,
        file_path VARCHAR(255),
        file_type VARCHAR(50),
        uploaded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        class_id INT,
        periode VARCHAR(50),
        catatan TEXT,
        rekomendasi TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    
    CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
    ";
    
    // Execute multi query
    $conn->multi_query($sql);
    while ($conn->next_result()) {;}
    
    // Insert default admin if not exists
    $adminCheck = $conn->query("SELECT id FROM users WHERE email = 'admin@bimbel.com'");
    if ($adminCheck->num_rows == 0) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (name, email, password, role, status) VALUES ('Administrator', 'admin@bimbel.com', '$password', 'admin', 'aktif')");
    }
    
    // Insert default settings
    $conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES 
        ('nama_lembaga', 'Bimbingan Belajar Excellent'),
        ('alamat', 'Jl. Pendidikan No. 123'),
        ('telepon', '021-1234567'),
        ('email', 'info@bimbel.com'),
        ('tahun_ajaran', '2024/2025')");
    
    // Insert sample subjects
    $conn->query("INSERT IGNORE INTO subjects (kode, nama) VALUES 
        ('MTK', 'Matematika'),
        ('IPA', 'IPA'),
        ('IPS', 'IPS'),
        ('BIN', 'Bahasa Indonesia'),
        ('BIG', 'Bahasa Inggris')");
    
    // Insert sample programs
    $conn->query("INSERT IGNORE INTO programs (kode, nama, tingkat, durasi, biaya) VALUES 
        ('REG-SD', 'Reguler SD', 'SD', 90, 500000),
        ('REG-SMP', 'Reguler SMP', 'SMP', 90, 600000),
        ('REG-SMA', 'Reguler SMA', 'SMA', 120, 750000)");
}

// Initialize connection
getConnection();

/**
 * Query helper functions
 */
function query($sql) {
    global $conn;
    return $conn->query($sql);
}

function escape($string) {
    global $conn;
    return $conn->real_escape_string($string);
}

function getRow($sql) {
    $result = query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

function getRows($sql) {
    $result = query($sql);
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function countRows($sql) {
    $result = query($sql);
    return $result ? $result->num_rows : 0;
}

function lastInsertId() {
    global $conn;
    return $conn->insert_id;
}

/**
 * Authentication functions
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/login.php');
    }
    
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        setFlash('error', 'Akses ditolak!');
        redirect(BASE_URL . '/index.php');
    }
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function displayFlash() {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);
        
        $alertClass = $type == 'success' ? 'alert-success' : ($type == 'error' ? 'alert-danger' : 'alert-info');
        
        return '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">
                    ' . htmlspecialchars($message) . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
    }
    return '';
}

/**
 * Format functions
 */
function formatTanggal($date, $format = 'long') {
    if (empty($date)) return '-';
    
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
             'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    
    $timestamp = strtotime($date);
    
    if ($format == 'long') {
        return date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    } elseif ($format == 'full') {
        return $hari[date('l', $timestamp)] . ', ' . date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    } elseif ($format == 'datetime') {
        return date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y H:i', $timestamp);
    } else {
        return date('d/m/Y', $timestamp);
    }
}

function formatJam($time) {
    return date('H:i', strtotime($time));
}

function formatRupiah($amount, $prefix = true) {
    $formatted = number_format($amount, 0, ',', '.');
    return $prefix ? 'Rp ' . $formatted : $formatted;
}

/**
 * User functions
 */
function getUserInfo($userId = null) {
    if ($userId === null) {
        $userId = $_SESSION['user_id'] ?? 0;
    }
    return getRow("SELECT * FROM users WHERE id = " . intval($userId));
}

/**
 * Settings
 */
function getSetting($key) {
    $result = getRow("SELECT setting_value FROM settings WHERE setting_key = '" . escape($key) . "'");
    return $result ? $result['setting_value'] : null;
}

function updateSetting($key, $value) {
    $key = escape($key);
    $value = escape($value);
    $existing = getRow("SELECT id FROM settings WHERE setting_key = '$key'");
    
    if ($existing) {
        return query("UPDATE settings SET setting_value = '$value' WHERE setting_key = '$key'");
    } else {
        return query("INSERT INTO settings (setting_key, setting_value) VALUES ('$key', '$value')");
    }
}

/**
 * Pagination
 */
function paginate($totalRows, $currentPage, $perPage = 10) {
    $totalPages = ceil($totalRows / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages ?: 1));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total_rows' => $totalRows,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'per_page' => $perPage,
        'offset' => $offset
    ];
}

function renderPagination($pagination, $baseUrl) {
    if ($pagination['total_pages'] <= 1) return '';
    
    $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
    
    $html = '<nav><ul class="pagination justify-content-center mb-0">';
    
    if ($pagination['current_page'] > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . $separator . 'page=' . ($pagination['current_page'] - 1) . '">«</a></li>';
    }
    
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i == $pagination['current_page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $baseUrl . $separator . 'page=' . $i . '">' . $i . '</a></li>';
    }
    
    if ($pagination['current_page'] < $pagination['total_pages']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . $separator . 'page=' . ($pagination['current_page'] + 1) . '">»</a></li>';
    }
    
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Status badge
 */
function getStatusBadge($status) {
    $badges = [
        'hadir' => 'success',
        'izin' => 'warning',
        'sakit' => 'info',
        'alpha' => 'danger',
        'aktif' => 'success',
        'nonaktif' => 'secondary'
    ];
    return $badges[$status] ?? 'secondary';
}
?>
