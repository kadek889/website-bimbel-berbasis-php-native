<?php
/**
 * Profil Orang Tua
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('ortu');

$pageTitle = 'Profil Saya';
$userId = $_SESSION['user_id'];

// Get user and parent data
$user = getRow("SELECT * FROM users WHERE id = $userId");
$parentData = getRow("SELECT * FROM parents WHERE user_id = $userId");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'update_profile') {
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        $pekerjaan = escape($_POST['pekerjaan']);
        
        // Check email uniqueness
        $emailCheck = getRow("SELECT id FROM users WHERE email = '$email' AND id != $userId");
        if ($emailCheck) {
            setFlash('error', 'Email sudah digunakan!');
            redirect(BASE_URL . '/ortu/profile.php');
        }
        
        // Handle photo upload
        $foto = $user['foto'];
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/uploads/foto/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                $newFileName = 'ortu_' . $userId . '_' . time() . '.' . $ext;
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $newFileName)) {
                    // Delete old photo
                    if ($foto && $foto !== 'default.png' && file_exists($uploadDir . $foto)) {
                        unlink($uploadDir . $foto);
                    }
                    $foto = $newFileName;
                }
            }
        }
        
        // Update user
        query("UPDATE users SET name = '$name', email = '$email', foto = '$foto' WHERE id = $userId");
        
        // Update parent
        if ($parentData) {
            query("UPDATE parents SET no_telp = '$no_telp', alamat = '$alamat', pekerjaan = '$pekerjaan' WHERE user_id = $userId");
        } else {
            query("INSERT INTO parents (user_id, no_telp, alamat, pekerjaan) VALUES ($userId, '$no_telp', '$alamat', '$pekerjaan')");
        }
        
        // Update session
        $_SESSION['name'] = $name;
        $_SESSION['foto'] = $foto;
        
        setFlash('success', 'Profil berhasil diupdate!');
        redirect(BASE_URL . '/ortu/profile.php');
    }
    
    if ($postAction === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (!password_verify($current_password, $user['password'])) {
            setFlash('error', 'Password lama salah!');
        } elseif (strlen($new_password) < 6) {
            setFlash('error', 'Password baru minimal 6 karakter!');
        } elseif ($new_password !== $confirm_password) {
            setFlash('error', 'Konfirmasi password tidak cocok!');
        } else {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            query("UPDATE users SET password = '$hashedPassword' WHERE id = $userId");
            setFlash('success', 'Password berhasil diubah!');
        }
        redirect(BASE_URL . '/ortu/profile.php');
    }
}

// Get children count
$parentId = $parentData['id'] ?? 0;
$childrenCount = countRows("SELECT id FROM parent_student WHERE parent_id = $parentId");

// Get children data
$children = getRows("
    SELECT u.name, s.nis, s.asal_sekolah, s.kelas_sekolah, ps.hubungan
    FROM parent_student ps
    JOIN students s ON ps.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE ps.parent_id = $parentId
    ORDER BY u.name
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_ortu.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Profil Saya</h1>
            <p class="text-muted mb-0">Kelola informasi profil Anda</p>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row g-4">
        <!-- Profile Card -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="position-relative d-inline-block mb-3">
                        <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $user['foto'] ?? 'default.png' ?>" 
                             class="rounded-circle" style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #e2e8f0;">
                    </div>
                    <h4 class="mb-1"><?= htmlspecialchars($user['name']) ?></h4>
                    <p class="text-muted mb-2"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="badge bg-warning fs-6">Orang Tua</span>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <div class="fs-3 fw-bold text-primary"><?= $childrenCount ?></div>
                        <small class="text-muted">Anak Terdaftar</small>
                    </div>
                </div>
            </div>
            
            <!-- Info Card -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informasi Akun</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted"><i class="bi bi-telephone me-2"></i>No. Telp</td>
                            <td class="fw-semibold"><?= htmlspecialchars($parentData['no_telp'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-briefcase me-2"></i>Pekerjaan</td>
                            <td class="fw-semibold"><?= htmlspecialchars($parentData['pekerjaan'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-geo-alt me-2"></i>Alamat</td>
                            <td class="fw-semibold"><?= htmlspecialchars($parentData['alamat'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-calendar me-2"></i>Bergabung</td>
                            <td class="fw-semibold"><?= formatTanggal($user['created_at']) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Children List -->
            <?php if (!empty($children)): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-people me-2"></i>Data Anak</h6>
                </div>
                <div class="card-body">
                    <?php foreach ($children as $child): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                        <div>
                            <strong><?= htmlspecialchars($child['name']) ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($child['asal_sekolah'] ?? '-') ?> - Kelas <?= htmlspecialchars($child['kelas_sekolah'] ?? '-') ?></small>
                        </div>
                        <span class="badge bg-info"><?= ucfirst($child['hubungan']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <a href="<?= BASE_URL ?>/ortu/children.php" class="btn btn-outline-primary btn-sm w-100">
                        <i class="bi bi-eye me-1"></i> Lihat Detail
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Edit Forms -->
        <div class="col-lg-8">
            <!-- Edit Profile -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Profil</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Telepon</label>
                                <input type="text" name="no_telp" class="form-control" value="<?= htmlspecialchars($parentData['no_telp'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan</label>
                                <input type="text" name="pekerjaan" class="form-control" value="<?= htmlspecialchars($parentData['pekerjaan'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Alamat</label>
                                <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($parentData['alamat'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Foto Profil</label>
                                <input type="file" name="foto" class="form-control" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG, GIF. Max 2MB</small>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Ubah Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Password Lama <span class="text-danger">*</span></label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-key me-1"></i> Ubah Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>