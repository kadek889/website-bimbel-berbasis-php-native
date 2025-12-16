<?php
/**
 * Laporan Anak - Orang Tua
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('ortu');

$pageTitle = 'Laporan Anak';

// Get parent ID
$userId = $_SESSION['user_id'];
$parent = getRow("SELECT p.id FROM parents p WHERE p.user_id = $userId");
$parentId = $parent['id'] ?? 0;

// Get children with comprehensive stats
$children = getRows("
    SELECT s.*, u.name, u.email, u.foto
    FROM parent_student ps
    JOIN students s ON ps.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE ps.parent_id = $parentId
    ORDER BY u.name
");

// Get detailed stats for each child
$childReports = [];
foreach ($children as $child) {
    $studentId = $child['id'];
    
    // Get classes
    $classes = getRows("
        SELECT c.*, sub.nama as mapel, ut.name as tutor_nama
        FROM class_students cs
        JOIN classes c ON cs.class_id = c.id
        LEFT JOIN subjects sub ON c.subject_id = sub.id
        LEFT JOIN tutors t ON c.tutor_id = t.id
        LEFT JOIN users ut ON t.user_id = ut.id
        WHERE cs.student_id = $studentId AND cs.status = 'aktif'
    ");
    
    // Get grades by class
    $gradesByClass = [];
    foreach ($classes as $cls) {
        $classGrades = getRows("
            SELECT * FROM grades 
            WHERE class_id = {$cls['id']} AND student_id = $studentId
            ORDER BY tanggal DESC
        ");
        
        $gradeValues = array_column($classGrades, 'nilai');
        $gradesByClass[$cls['id']] = [
            'class' => $cls,
            'grades' => $classGrades,
            'avg' => count($gradeValues) > 0 ? round(array_sum($gradeValues) / count($gradeValues), 1) : 0,
            'count' => count($classGrades)
        ];
    }
    
    // Get overall attendance
    $attendance = getRow("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
            SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
            SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
            SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as alpha
        FROM attendances WHERE student_id = $studentId
    ");
    
    // Get overall grades
    $overallGrades = getRow("
        SELECT AVG(nilai) as avg, MAX(nilai) as max, MIN(nilai) as min, COUNT(*) as total
        FROM grades WHERE student_id = $studentId
    ");
    
    $childReports[] = [
        'child' => $child,
        'classes' => $classes,
        'gradesByClass' => $gradesByClass,
        'attendance' => $attendance,
        'overallGrades' => $overallGrades
    ];
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_ortu.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Laporan Anak</h1>
            <p class="text-muted mb-0">Laporan lengkap perkembangan anak Anda</p>
        </div>
        <div>
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Cetak
            </button>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if (empty($childReports)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-file-earmark-x"></i>
                <p>Tidak ada data anak</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <?php foreach ($childReports as $report): ?>
    <?php 
    $child = $report['child'];
    $attendance = $report['attendance'];
    $overallGrades = $report['overallGrades'];
    $persenHadir = ($attendance['total'] > 0) ? round(($attendance['hadir'] / $attendance['total']) * 100, 1) : 0;
    $avgGrade = $overallGrades['avg'] ? round($overallGrades['avg'], 1) : 0;
    ?>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <div class="d-flex align-items-center gap-3">
                <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $child['foto'] ?? 'default.png' ?>" 
                     class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover; border: 2px solid white;">
                <div>
                    <h5 class="mb-0"><?= htmlspecialchars($child['name']) ?></h5>
                    <small><?= htmlspecialchars($child['asal_sekolah'] ?? '-') ?> - Kelas <?= htmlspecialchars($child['kelas_sekolah'] ?? '-') ?></small>
                </div>
            </div>
        </div>
        <div class="card-body">
            <!-- Overview Stats -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center h-100">
                        <i class="bi bi-diagram-3 text-primary fs-2 mb-2 d-block"></i>
                        <div class="fs-3 fw-bold"><?= count($report['classes']) ?></div>
                        <small class="text-muted">Kelas Diikuti</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center h-100">
                        <i class="bi bi-trophy text-warning fs-2 mb-2 d-block"></i>
                        <div class="fs-3 fw-bold <?= $avgGrade >= 75 ? 'text-success' : 'text-warning' ?>"><?= $avgGrade ?></div>
                        <small class="text-muted">Rata-rata Nilai</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center h-100">
                        <i class="bi bi-clipboard-check text-success fs-2 mb-2 d-block"></i>
                        <div class="fs-3 fw-bold <?= $persenHadir >= 80 ? 'text-success' : 'text-warning' ?>"><?= $persenHadir ?>%</div>
                        <small class="text-muted">Kehadiran</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center h-100">
                        <i class="bi bi-journal-check text-info fs-2 mb-2 d-block"></i>
                        <div class="fs-3 fw-bold"><?= $overallGrades['total'] ?? 0 ?></div>
                        <small class="text-muted">Total Nilai</small>
                    </div>
                </div>
            </div>
            
            <!-- Attendance Detail -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <h6 class="mb-3"><i class="bi bi-clipboard-data me-2"></i>Rekap Kehadiran</h6>
                    <div class="progress mb-2" style="height: 25px;">
                        <?php if ($attendance['total'] > 0): ?>
                        <div class="progress-bar bg-success" style="width: <?= ($attendance['hadir']/$attendance['total'])*100 ?>%">
                            Hadir (<?= $attendance['hadir'] ?>)
                        </div>
                        <div class="progress-bar bg-warning" style="width: <?= ($attendance['izin']/$attendance['total'])*100 ?>%">
                            Izin (<?= $attendance['izin'] ?>)
                        </div>
                        <div class="progress-bar bg-info" style="width: <?= ($attendance['sakit']/$attendance['total'])*100 ?>%">
                            Sakit (<?= $attendance['sakit'] ?>)
                        </div>
                        <div class="progress-bar bg-danger" style="width: <?= ($attendance['alpha']/$attendance['total'])*100 ?>%">
                            Alpha (<?= $attendance['alpha'] ?>)
                        </div>
                        <?php else: ?>
                        <div class="progress-bar bg-secondary" style="width: 100%">Belum ada data</div>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted">Total: <?= $attendance['total'] ?? 0 ?> pertemuan</small>
                </div>
                <div class="col-md-6">
                    <h6 class="mb-3"><i class="bi bi-graph-up me-2"></i>Statistik Nilai</h6>
                    <div class="d-flex gap-4">
                        <div class="text-center">
                            <div class="fs-4 fw-bold text-success"><?= $overallGrades['max'] ?? 0 ?></div>
                            <small class="text-muted">Tertinggi</small>
                        </div>
                        <div class="text-center">
                            <div class="fs-4 fw-bold <?= $avgGrade >= 75 ? 'text-primary' : 'text-warning' ?>"><?= $avgGrade ?></div>
                            <small class="text-muted">Rata-rata</small>
                        </div>
                        <div class="text-center">
                            <div class="fs-4 fw-bold text-danger"><?= $overallGrades['min'] ?? 0 ?></div>
                            <small class="text-muted">Terendah</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Performance by Class -->
            <h6 class="mb-3"><i class="bi bi-bar-chart-line me-2"></i>Performa Per Kelas</h6>
            <?php if (empty($report['classes'])): ?>
            <div class="alert alert-info">Belum terdaftar di kelas manapun</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th>Tutor</th>
                            <th>Jumlah Nilai</th>
                            <th>Rata-rata</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['gradesByClass'] as $classData): ?>
                        <tr>
                            <td>
                                <span class="badge bg-light text-dark"><?= $classData['class']['kode'] ?></span>
                                <?= htmlspecialchars($classData['class']['nama']) ?>
                            </td>
                            <td><?= htmlspecialchars($classData['class']['mapel'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($classData['class']['tutor_nama'] ?? '-') ?></td>
                            <td class="text-center"><?= $classData['count'] ?></td>
                            <td class="text-center">
                                <span class="fw-bold <?= $classData['avg'] >= 75 ? 'text-success' : ($classData['avg'] >= 60 ? 'text-warning' : 'text-danger') ?>">
                                    <?= $classData['avg'] ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ($classData['avg'] >= 75): ?>
                                <span class="badge bg-success">Baik</span>
                                <?php elseif ($classData['avg'] >= 60): ?>
                                <span class="badge bg-warning">Cukup</span>
                                <?php elseif ($classData['count'] > 0): ?>
                                <span class="badge bg-danger">Perlu Perhatian</span>
                                <?php else: ?>
                                <span class="badge bg-secondary">Belum Ada Nilai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php endif; ?>
</div>

<style>
@media print {
    .sidebar, .top-navbar .btn, .no-print {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
        page-break-inside: avoid;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>