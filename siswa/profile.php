<?php
/**
 * Profil Siswa
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('siswa');

$pageTitle = 'Profil Saya';
$userId = $_SESSION['user_id'];

// Get user and student data
$user = getRow("SELECT * FROM users WHERE id = $userId");
$studentData = getRow("SELECT * FROM students WHERE user_id = $userId");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'update_profile') {
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        
        // Check email uniqueness
        $emailCheck = getRow("SELECT id FROM users WHERE email = '$email' AND id != $userId");
        if ($emailCheck) {
            setFlash('error', 'Email sudah digunakan!');
            redirect(BASE_URL . '/siswa/profile.php');
        }
        
        // Handle photo upload
        $foto = $user['foto'];
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/uploads/foto/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                $newFileName = 'siswa_' . $userId . '_' . time() . '.' . $ext;
                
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
        
        // Update student
        if ($studentData) {
            query("UPDATE students SET no_telp = '$no_telp', alamat = '$alamat' WHERE user_id = $userId");
        }
        
        // Update session
        $_SESSION['name'] = $name;
        $_SESSION['foto'] = $foto;
        
        setFlash('success', 'Profil berhasil diupdate!');
        redirect(BASE_URL . '/siswa/profile.php');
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
        redirect(BASE_URL . '/siswa/profile.php');
    }
}

// Get statistics
$studentId = $studentData['id'] ?? 0;
$totalClasses = countRows("SELECT id FROM class_students WHERE student_id = $studentId AND status = 'aktif'");
$totalGrades = countRows("SELECT id FROM grades WHERE student_id = $studentId");

// Get average grade
$avgGrade = getRow("SELECT AVG(nilai) as avg FROM grades WHERE student_id = $studentId");
$avgGradeValue = $avgGrade ? round($avgGrade['avg'], 1) : 0;

// Get attendance stats
$attStats = getRow("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir
    FROM attendances WHERE student_id = $studentId
");
$persenHadir = ($attStats && $attStats['total'] > 0) ? round(($attStats['hadir'] / $attStats['total']) * 100, 1) : 0;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_siswa.php';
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
                    <span class="badge bg-success fs-6">Siswa</span>
                    
                    <hr class="my-4">
                    
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="fs-4 fw-bold text-primary"><?= $totalClasses ?></div>
                            <small class="text-muted">Kelas</small>
                        </div>
                        <div class="col-4">
                            <div class="fs-4 fw-bold <?= $avgGradeValue >= 75 ? 'text-success' : 'text-warning' ?>"><?= $avgGradeValue ?></div>
                            <small class="text-muted">Rata-rata</small>
                        </div>
                        <div class="col-4">
                            <div class="fs-4 fw-bold <?= $persenHadir >= 80 ? 'text-success' : 'text-warning' ?>"><?= $persenHadir ?>%</div>
                            <small class="text-muted">Kehadiran</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Info Card -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informasi Siswa</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted"><i class="bi bi-card-text me-2"></i>NIS</td>
                            <td class="fw-semibold"><?= htmlspecialchars($studentData['nis'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-building me-2"></i>Asal Sekolah</td>
                            <td class="fw-semibold"><?= htmlspecialchars($studentData['asal_sekolah'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-mortarboard me-2"></i>Kelas</td>
                            <td class="fw-semibold"><?= htmlspecialchars($studentData['kelas_sekolah'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-gender-ambiguous me-2"></i>Jenis Kelamin</td>
                            <td class="fw-semibold"><?= ($studentData['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : (($studentData['jenis_kelamin'] ?? '') === 'P' ? 'Perempuan' : '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-calendar me-2"></i>Tanggal Lahir</td>
                            <td class="fw-semibold"><?= $studentData['tanggal_lahir'] ? formatTanggal($studentData['tanggal_lahir']) : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-telephone me-2"></i>No. Telp</td>
                            <td class="fw-semibold"><?= htmlspecialchars($studentData['no_telp'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-clock me-2"></i>Bergabung</td>
                            <td class="fw-semibold"><?= formatTanggal($user['created_at']) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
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
                                <input type="text" name="no_telp" class="form-control" value="<?= htmlspecialchars($studentData['no_telp'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Foto Profil</label>
                                <input type="file" name="foto" class="form-control" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG, GIF. Max 2MB</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Alamat</label>
                                <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($studentData['alamat'] ?? '') ?></textarea>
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