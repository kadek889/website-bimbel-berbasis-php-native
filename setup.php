<?php
/**
 * Setup / Install Page
 * Sistem Informasi Bimbingan Belajar Sekolah
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST', 'localhost');
define('DB_NAME', 'db_bimbel');
define('DB_USER', 'root');
define('DB_PASS', '');

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Connect to MySQL
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($conn->connect_error) {
            throw new Exception("Koneksi gagal: " . $conn->connect_error);
        }
        
        // Create database
        $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db(DB_NAME);
        
        // Read and execute SQL file
        $sqlFile = __DIR__ . '/config/database.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            $conn->multi_query($sql);
            
            // Process all results
            while ($conn->next_result()) {;}
            
            $success = true;
            $message = 'Database berhasil dibuat! Silakan <a href="login.php">login</a> dengan:<br>
                        <strong>Email:</strong> admin@bimbel.com<br>
                        <strong>Password:</strong> admin123';
        } else {
            throw new Exception("File database.sql tidak ditemukan!");
        }
        
        $conn->close();
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}

// Check if already installed
$installed = false;
try {
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) {
        $result = $conn->query("SELECT COUNT(*) as cnt FROM users");
        if ($result && $result->fetch_assoc()['cnt'] > 0) {
            $installed = true;
        }
        $conn->close();
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Sistem Bimbingan Belajar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #4361ee 0%, #7209b7 100%); min-height: 100vh; display: flex; align-items: center; }
        .setup-box { background: #fff; border-radius: 20px; padding: 40px; max-width: 500px; margin: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
    </style>
</head>
<body>
    <div class="container">
        <div class="setup-box">
            <div class="text-center mb-4">
                <i class="bi bi-mortarboard-fill text-primary" style="font-size: 3rem;"></i>
                <h3 class="mt-2">Setup Sistem Bimbel</h3>
            </div>
            
            <?php if ($installed): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i>
                    Sistem sudah terinstall! Silakan <a href="login.php">login</a>.
                </div>
            <?php elseif ($message): ?>
                <div class="alert alert-<?= $success ? 'success' : 'danger' ?>">
                    <?= $message ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    Klik tombol di bawah untuk membuat database dan tabel yang diperlukan.
                </div>
                
                <h6>Konfigurasi Database:</h6>
                <table class="table table-sm">
                    <tr><td>Host</td><td><code><?= DB_HOST ?></code></td></tr>
                    <tr><td>Database</td><td><code><?= DB_NAME ?></code></td></tr>
                    <tr><td>User</td><td><code><?= DB_USER ?></code></td></tr>
                </table>
                
                <form method="POST">
                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                        <i class="bi bi-database-add me-2"></i>Install Database
                    </button>
                </form>
            <?php endif; ?>
            
            <hr class="my-4">
            <div class="text-center text-muted small">
                <p>Pastikan MySQL/MariaDB sudah berjalan</p>
            </div>
        </div>
    </div>
</body>
</html>
