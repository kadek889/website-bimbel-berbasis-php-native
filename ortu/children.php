<?php
/**
 * Data Anak - Orang Tua
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('ortu');

$pageTitle = 'Data Anak';

// Get parent ID
$userId = $_SESSION['user_id'];
$parent = getRow("SELECT p.id FROM parents p WHERE p.user_id = $userId");
$parentId = $parent['id'] ?? 0;

// Get children
$children = getRows("
    SELECT s.*, u.name, u.email, u.foto, u.status as user_status, ps.hubungan
    FROM parent_student ps
    JOIN students s ON ps.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE ps.parent_id = $parentId
    ORDER BY u.name
");

// Get statistics for each child
foreach ($children as &$child) {
    $studentId = $child['id'];
    
    // Count classes
    $child['total_kelas'] = countRows("SELECT id FROM class_students WHERE student_id = $studentId AND status = 'aktif'");
    
    // Average grade
    $avgGrade = getRow("SELECT AVG(nilai) as avg FROM grades WHERE student_id = $studentId");
    $child['rata_nilai'] = $avgGrade ? round($avgGrade['avg'], 1) : 0;
    
    // Attendance percentage
    $att = getRow("
        SELECT COUNT(*) as total, SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir
        FROM attendances WHERE student_id = $studentId
    ");
    $child['persen_hadir'] = ($att && $att['total'] > 0) ? round(($att['hadir'] / $att['total']) * 100, 1) : 0;
}
unset($child);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_ortu.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Data Anak</h1>
            <p class="text-muted mb-0">Informasi lengkap anak Anda yang terdaftar</p>
        </div>
        <div>
            <span class="badge bg-primary fs-6"><?= count($children) ?> Anak</span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if (empty($children)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <p>Belum ada data anak yang terhubung dengan akun Anda</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <div class="row g-4">
        <?php foreach ($children as $child): ?>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="badge bg-<?= $child['user_status'] === 'aktif' ? 'success' : 'secondary' ?>">
                        <?= ucfirst($child['user_status']) ?>
                    </span>
                    <span class="badge bg-info"><?= ucfirst($child['hubungan']) ?></span>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-3 mb-4">
                        <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $child['foto'] ?? 'default.png' ?>" 
                             class="rounded-circle" style="width: 80px; height: 80px; object-fit: cover;">
                        <div>
                            <h4 class="mb-1"><?= htmlspecialchars($child['name']) ?></h4>
                            <p class="text-muted mb-1"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($child['email']) ?></p>
                            <p class="text-muted mb-0"><i class="bi bi-card-text me-1"></i>NIS: <?= htmlspecialchars($child['nis'] ?? '-') ?></p>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-4 text-center">
                            <div class="border rounded p-2">
                                <div class="fs-4 fw-bold text-primary"><?= $child['total_kelas'] ?></div>
                                <small class="text-muted">Kelas</small>
                            </div>
                        </div>
                        <div class="col-4 text-center">
                            <div class="border rounded p-2">
                                <div class="fs-4 fw-bold <?= $child['rata_nilai'] >= 75 ? 'text-success' : 'text-warning' ?>"><?= $child['rata_nilai'] ?></div>
                                <small class="text-muted">Rata-rata</small>
                            </div>
                        </div>
                        <div class="col-4 text-center">
                            <div class="border rounded p-2">
                                <div class="fs-4 fw-bold <?= $child['persen_hadir'] >= 80 ? 'text-success' : 'text-warning' ?>"><?= $child['persen_hadir'] ?>%</div>
                                <small class="text-muted">Kehadiran</small>
                            </div>
                        </div>
                    </div>
                    
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" width="40%"><i class="bi bi-building me-1"></i>Asal Sekolah</td>
                            <td><?= htmlspecialchars($child['asal_sekolah'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-mortarboard me-1"></i>Kelas</td>
                            <td><?= htmlspecialchars($child['kelas_sekolah'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-gender-ambiguous me-1"></i>Jenis Kelamin</td>
                            <td><?= ($child['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : (($child['jenis_kelamin'] ?? '') === 'P' ? 'Perempuan' : '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-calendar me-1"></i>Tanggal Lahir</td>
                            <td><?= $child['tanggal_lahir'] ? formatTanggal($child['tanggal_lahir']) : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="bi bi-telephone me-1"></i>No. Telp</td>
                            <td><?= htmlspecialchars($child['no_telp'] ?? '-') ?></td>
                        </tr>
                    </table>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="d-flex gap-2">
                        <a href="<?= BASE_URL ?>/ortu/grades.php?student_id=<?= $child['id'] ?>" class="btn btn-outline-success btn-sm flex-fill">
                            <i class="bi bi-trophy me-1"></i> Nilai
                        </a>
                        <a href="<?= BASE_URL ?>/ortu/attendances.php?student_id=<?= $child['id'] ?>" class="btn btn-outline-primary btn-sm flex-fill">
                            <i class="bi bi-clipboard-check me-1"></i> Kehadiran
                        </a>
                        <a href="<?= BASE_URL ?>/ortu/schedules.php?student_id=<?= $child['id'] ?>" class="btn btn-outline-info btn-sm flex-fill">
                            <i class="bi bi-calendar-week me-1"></i> Jadwal
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>