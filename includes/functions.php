<?php
/**
 * Helper Functions
 * Sistem Informasi Bimbingan Belajar Sekolah
 */

/**
 * Sanitize input data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Escape output for HTML
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Display flash message as HTML
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        $type = $flash['type'];
        $message = $flash['message'];
        $alertClass = match($type) {
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            default => 'alert-info'
        };
        echo "<div class='alert $alertClass alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check user role
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Silakan login terlebih dahulu.');
        redirect(BASE_URL . 'login.php');
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        setFlashMessage('error', 'Sesi Anda telah berakhir. Silakan login kembali.');
        redirect(BASE_URL . 'login.php');
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Require specific role
 */
function requireRole($roles) {
    requireLogin();
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    if (!in_array($_SESSION['role'], $roles)) {
        setFlashMessage('error', 'Anda tidak memiliki akses ke halaman ini.');
        redirect(BASE_URL . getDashboardUrl());
    }
}

/**
 * Get dashboard URL based on role
 */
function getDashboardUrl() {
    if (!isset($_SESSION['role'])) {
        return 'login.php';
    }
    
    return match($_SESSION['role']) {
        'admin' => 'admin/index.php',
        'tutor' => 'tutor/index.php',
        'siswa' => 'siswa/index.php',
        'ortu' => 'ortu/index.php',
        default => 'login.php'
    };
}

/**
 * Format date to Indonesian format
 */
function formatDate($date, $format = 'd F Y') {
    if (empty($date)) return '-';
    
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($date);
    $formatted = date($format, $timestamp);
    
    // Replace month names
    foreach ($bulan as $num => $nama) {
        $formatted = str_replace(date('F', mktime(0, 0, 0, $num, 1)), $nama, $formatted);
    }
    
    return $formatted;
}

/**
 * Format time
 */
function formatTime($time) {
    if (empty($time)) return '-';
    return date('H:i', strtotime($time));
}

/**
 * Format currency (Indonesian Rupiah)
 */
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Get grade letter from score
 */
function getGradeLetter($score) {
    foreach (GRADE_SCALE as $letter => $range) {
        if ($score >= $range['min'] && $score <= $range['max']) {
            return $letter;
        }
    }
    return 'E';
}

/**
 * Get grade label from score
 */
function getGradeLabel($score) {
    $letter = getGradeLetter($score);
    return GRADE_SCALE[$letter]['label'] ?? 'Tidak Diketahui';
}

/**
 * Get grade badge class
 */
function getGradeBadgeClass($score) {
    $letter = getGradeLetter($score);
    return match($letter) {
        'A' => 'bg-success',
        'B' => 'bg-primary',
        'C' => 'bg-warning',
        'D' => 'bg-orange',
        'E' => 'bg-danger',
        default => 'bg-secondary'
    };
}

/**
 * Get attendance badge class
 */
function getAttendanceBadgeClass($status) {
    return match($status) {
        'hadir' => 'bg-success',
        'sakit' => 'bg-warning',
        'izin' => 'bg-info',
        'alpha' => 'bg-danger',
        default => 'bg-secondary'
    };
}

/**
 * Upload file
 */
function uploadFile($file, $destination, $allowedTypes = null, $maxSize = null) {
    $allowedTypes = $allowedTypes ?? ALLOWED_FILE_TYPES;
    $maxSize = $maxSize ?? MAX_FILE_SIZE;
    
    // Check for errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Terjadi kesalahan saat upload file.'];
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal ' . ($maxSize / 1024 / 1024) . 'MB.'];
    }
    
    // Get file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Check file type
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan. Tipe yang diizinkan: ' . implode(', ', $allowedTypes)];
    }
    
    // Generate unique filename
    $filename = generateRandomString(16) . '_' . time() . '.' . $extension;
    $filepath = $destination . $filename;
    
    // Create directory if not exists
    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'extension' => $extension,
            'size' => $file['size']
        ];
    }
    
    return ['success' => false, 'message' => 'Gagal menyimpan file.'];
}

/**
 * Delete file
 */
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Pagination helper
 */
function getPagination($total, $page, $perPage = ITEMS_PER_PAGE) {
    $totalPages = ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $page > 1,
        'has_next' => $page < $totalPages
    ];
}

/**
 * Render pagination HTML
 */
function renderPagination($pagination, $baseUrl) {
    if ($pagination['total_pages'] <= 1) return '';
    
    $html = '<nav><ul class="pagination justify-content-center">';
    
    // Previous button
    $prevDisabled = !$pagination['has_prev'] ? 'disabled' : '';
    $prevPage = $pagination['current_page'] - 1;
    $html .= "<li class='page-item $prevDisabled'>
                <a class='page-link' href='{$baseUrl}?page=$prevPage'>&laquo;</a>
              </li>";
    
    // Page numbers
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    if ($start > 1) {
        $html .= "<li class='page-item'><a class='page-link' href='{$baseUrl}?page=1'>1</a></li>";
        if ($start > 2) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i == $pagination['current_page'] ? 'active' : '';
        $html .= "<li class='page-item $active'>
                    <a class='page-link' href='{$baseUrl}?page=$i'>$i</a>
                  </li>";
    }
    
    if ($end < $pagination['total_pages']) {
        if ($end < $pagination['total_pages'] - 1) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
        $html .= "<li class='page-item'>
                    <a class='page-link' href='{$baseUrl}?page={$pagination['total_pages']}'>{$pagination['total_pages']}</a>
                  </li>";
    }
    
    // Next button
    $nextDisabled = !$pagination['has_next'] ? 'disabled' : '';
    $nextPage = $pagination['current_page'] + 1;
    $html .= "<li class='page-item $nextDisabled'>
                <a class='page-link' href='{$baseUrl}?page=$nextPage'>&raquo;</a>
              </li>";
    
    $html .= '</ul></nav>';
    
    return $html;
}

/**
 * Log activity
 */
function logActivity($userId, $activity, $description = '') {
    $conn = getConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, activity, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userId, $activity, $description, $ip, $userAgent);
    $stmt->execute();
    $stmt->close();
}

/**
 * Get user by ID
 */
function getUserById($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}

/**
 * Get setting value
 */
function getSetting($key, $default = '') {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row ? $row['setting_value'] : $default;
}

/**
 * Update setting value
 */
function updateSetting($key, $value) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                           ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->bind_param("sss", $key, $value, $value);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

/**
 * Calculate attendance percentage
 */
function calculateAttendancePercentage($studentId, $classId = null) {
    $conn = getConnection();
    
    $sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir
            FROM attendances a
            JOIN schedules s ON a.schedule_id = s.id
            WHERE a.student_id = ?";
    
    if ($classId) {
        $sql .= " AND s.class_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $studentId, $classId);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $studentId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    if ($data['total'] == 0) return 0;
    return round(($data['hadir'] / $data['total']) * 100, 1);
}

/**
 * Calculate average grade
 */
function calculateAverageGrade($studentId, $classId = null) {
    $conn = getConnection();
    
    $sql = "SELECT AVG((nilai / nilai_max) * 100) as rata_rata FROM grades WHERE student_id = ?";
    
    if ($classId) {
        $sql .= " AND class_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $studentId, $classId);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $studentId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    return $data['rata_rata'] ? round($data['rata_rata'], 1) : 0;
}

/**
 * CSRF Token generation
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token verification
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF input field
 */
function csrfField() {
    $token = generateCSRFToken();
    return "<input type='hidden' name='csrf_token' value='$token'>";
}
?>
