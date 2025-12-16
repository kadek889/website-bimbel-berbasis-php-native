<?php
/**
 * Settings - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Pengaturan Sistem';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lembaga = escape($_POST['nama_lembaga']);
    $alamat = escape($_POST['alamat']);
    $telepon = escape($_POST['telepon']);
    $email = escape($_POST['email']);
    $tahun_ajaran = escape($_POST['tahun_ajaran']);
    
    updateSetting('nama_lembaga', $nama_lembaga);
    updateSetting('alamat', $alamat);
    updateSetting('telepon', $telepon);
    updateSetting('email', $email);
    updateSetting('tahun_ajaran', $tahun_ajaran);
    
    setFlash('success', 'Pengaturan berhasil disimpan!');
    redirect(BASE_URL . '/admin/settings.php');
}

// Get current settings
$settings = [
    'nama_lembaga' => getSetting('nama_lembaga') ?? '',
    'alamat' => getSetting('alamat') ?? '',
    'telepon' => getSetting('telepon') ?? '',
    'email' => getSetting('email') ?? '',
    'tahun_ajaran' => getSetting('tahun_ajaran') ?? ''
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Pengaturan Sistem</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pengaturan</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-gear me-2"></i>Informasi Lembaga</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nama Lembaga</label>
                            <input type="text" class="form-control" name="nama_lembaga" 
                                   value="<?= htmlspecialchars($settings['nama_lembaga']) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" rows="2"><?= htmlspecialchars($settings['alamat']) ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Telepon</label>
                                <input type="text" class="form-control" name="telepon" 
                                       value="<?= htmlspecialchars($settings['telepon']) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?= htmlspecialchars($settings['email']) ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Tahun Ajaran</label>
                            <input type="text" class="form-control" name="tahun_ajaran" 
                                   value="<?= htmlspecialchars($settings['tahun_ajaran']) ?>" placeholder="Contoh: 2024/2025">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Pengaturan
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informasi Sistem</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Versi Sistem</span>
                            <span class="badge bg-primary">1.0.0</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>PHP Version</span>
                            <span class="text-muted"><?= phpversion() ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Server</span>
                            <span class="text-muted">Apache</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Database</span>
                            <span class="text-muted">MySQL</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-database me-2"></i>Statistik Database</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Total User</span>
                            <span class="badge bg-info"><?= countRows("SELECT id FROM users") ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Total Siswa</span>
                            <span class="badge bg-info"><?= countRows("SELECT id FROM students") ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Total Tutor</span>
                            <span class="badge bg-info"><?= countRows("SELECT id FROM tutors") ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Total Kelas</span>
                            <span class="badge bg-info"><?= countRows("SELECT id FROM classes") ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
