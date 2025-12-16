<?php
/**
 * Parent Dashboard
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('ortu');

$pageTitle = 'Dashboard Orang Tua';

// Get parent data
$parent = getRow("SELECT p.* FROM parents p JOIN users u ON p.user_id = u.id WHERE u.id = " . $_SESSION['user_id']);
$parentId = $parent['id'] ?? 0;

// Get children
$children = getRows("
    SELECT s.*, u.name, u.email, u.foto
    FROM parent_student ps
    JOIN students s ON ps.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE ps.parent_id = $parentId
    ORDER BY u.name
");

// Get overall stats for all children
$childIds = array_map(function($c) { return $c['id']; }, $children);
$childIdsStr = !empty($childIds) ? implode(',', $childIds) : '0';

// Attendance stats
$attendanceStats = getRow("
    SELECT 
        SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
        SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
        SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
        SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as alpha,
        COUNT(*) as total
    FROM attendances
    WHERE student_id IN ($childIdsStr)
");

// Recent grades for all children
$recentGrades = getRows("
    SELECT g.*, c.nama as kelas_nama, sub.nama as subject_nama, u.name as student_name
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    JOIN students s ON g.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE g.student_id IN ($childIdsStr)
    ORDER BY g.tanggal DESC
    LIMIT 10
");

// Recent attendance
$recentAttendances = getRows("
    SELECT a.*, c.nama as kelas_nama, u.name as student_name
    FROM attendances a
    JOIN classes c ON a.class_id = c.id
    JOIN students s ON a.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE a.student_id IN ($childIdsStr)
    ORDER BY a.tanggal DESC
    LIMIT 10
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_ortu.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item active">Dashboard Orang Tua</li>
                </ol>
            </nav>
        </div>
        <div>
            <span class="text-muted"><?= formatTanggal(date('Y-m-d'), 'full') ?></span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Welcome Message -->
    <div class="alert alert-success mb-4">
        <h5 class="alert-heading mb-1">
            <i class="bi bi-house-heart me-2"></i>Selamat datang, <?= htmlspecialchars($_SESSION['name']) ?>!
        </h5>
        <p class="mb-0">Pantau perkembangan belajar anak Anda di sini.</p>
    </div>
    
    <?php if (empty($children)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <p>Belum ada data anak yang terhubung dengan akun Anda</p>
                <p class="text-muted">Silakan hubungi admin untuk menghubungkan data anak</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= count($children) ?></div>
                <div class="stat-label">Jumlah Anak</div>
                <i class="bi bi-people stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card success">
                <div class="stat-value"><?= $attendanceStats['hadir'] ?? 0 ?></div>
                <div class="stat-label">Total Hadir</div>
                <i class="bi bi-check-circle stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= ($attendanceStats['izin'] ?? 0) + ($attendanceStats['sakit'] ?? 0) ?></div>
                <div class="stat-label">Izin/Sakit</div>
                <i class="bi bi-exclamation-circle stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card danger" style="background: linear-gradient(135deg, #ef476f 0%, #d32f2f 100%);">
                <div class="stat-value"><?= $attendanceStats['alpha'] ?? 0 ?></div>
                <div class="stat-label">Alpha</div>
                <i class="bi bi-x-circle stat-icon"></i>
            </div>
        </div>
    </div>
    
    <!-- Children Cards -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-people me-2"></i>Data Anak</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach ($children as $child): 
                    // Get child's attendance percentage
                    $childAttendance = getRow("
                        SELECT 
                            SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                            COUNT(*) as total
                        FROM attendances WHERE student_id = " . $child['id']
                    );
                    $childPercentage = ($childAttendance['total'] ?? 0) > 0 
                        ? round(($childAttendance['hadir'] / $childAttendance['total']) * 100) 
                        : 0;
                    
                    // Get average grade
                    $avgGrade = getRow("SELECT AVG(nilai) as avg_nilai FROM grades WHERE student_id = " . $child['id']);
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $child['foto'] ?? 'default.png' ?>" 
                                     class="avatar rounded-circle me-3" alt="">
                                <div>
                                    <h6 class="mb-0"><?= htmlspecialchars($child['name']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($child['asal_sekolah'] ?? '-') ?></small>
                                </div>
                            </div>
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="border-end">
                                        <h5 class="mb-0 text-success"><?= $childPercentage ?>%</h5>
                                        <small class="text-muted">Kehadiran</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <h5 class="mb-0 text-primary"><?= round($avgGrade['avg_nilai'] ?? 0, 1) ?></h5>
                                    <small class="text-muted">Rata-rata Nilai</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent">
                            <a href="<?= BASE_URL ?>/ortu/children.php?id=<?= $child['id'] ?>" class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-eye me-1"></i> Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Recent Grades -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Nilai Terbaru</h5>
                    <a href="<?= BASE_URL ?>/ortu/grades.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentGrades)): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-trophy"></i>
                            <p>Belum ada data nilai</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Anak</th>
                                        <th>Mapel</th>
                                        <th>Judul</th>
                                        <th>Nilai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($recentGrades, 0, 5) as $grade): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($grade['student_name']) ?></td>
                                        <td><?= htmlspecialchars($grade['subject_nama'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($grade['judul']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $grade['nilai'] >= 70 ? 'success' : 'warning' ?>">
                                                <?= $grade['nilai'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Attendance -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-clipboard-check me-2"></i>Absensi Terbaru</h5>
                    <a href="<?= BASE_URL ?>/ortu/attendances.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentAttendances)): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-clipboard"></i>
                            <p>Belum ada data absensi</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Anak</th>
                                        <th>Kelas</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($recentAttendances, 0, 5) as $att): ?>
                                    <tr>
                                        <td><?= formatTanggal($att['tanggal'], 'short') ?></td>
                                        <td><?= htmlspecialchars($att['student_name']) ?></td>
                                        <td><?= htmlspecialchars($att['kelas_nama']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= getStatusBadge($att['status']) ?>">
                                                <?= ucfirst($att['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
