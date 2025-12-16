<?php
/**
 * Profile - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Profil Saya';
$user = getUserInfo();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        
        $existing = getRow("SELECT id FROM users WHERE email = '$email' AND id != " . $_SESSION['user_id']);
        if ($existing) {
            setFlash('error', 'Email sudah digunakan!');
        } else {
            query("UPDATE users SET name = '$name', email = '$email' WHERE id = " . $_SESSION['user_id']);
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            setFlash('success', 'Profil berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/profile.php');
    }
    
    if ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user['password'])) {
            setFlash('error', 'Password lama salah!');
        } elseif ($new !== $confirm) {
            setFlash('error', 'Konfirmasi password tidak cocok!');
        } elseif (strlen($new) < 6) {
            setFlash('error', 'Password minimal 6 karakter!');
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            query("UPDATE users SET password = '$hashed' WHERE id = " . $_SESSION['user_id']);
            setFlash('success', 'Password berhasil diubah!');
        }
        redirect(BASE_URL . '/admin/profile.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Profil Saya</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Profil</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $user['foto'] ?? 'default.png' ?>" 
                         class="avatar-xl rounded-circle mb-3" alt="">
                    <h5 class="mb-1"><?= htmlspecialchars($user['name']) ?></h5>
                    <p class="text-muted mb-2"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="badge bg-primary"><?= ucfirst($user['role']) ?></span>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person me-2"></i>Update Profil</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label class="form-label">Nama</label>
                            <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-key me-2"></i>Ubah Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <input type="password" class="form-control" name="new_password" required minlength="6">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-key me-1"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
