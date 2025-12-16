<?php
/**
 * Student Dashboard
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('siswa');

$pageTitle = 'Dashboard Siswa';

// Get student data
$student = getRow("SELECT s.* FROM students s JOIN users u ON s.user_id = u.id WHERE u.id = " . $_SESSION['user_id']);
$studentId = $student['id'] ?? 0;

// Get student's classes
$myClasses = getRows("
    SELECT c.*, sub.nama as subject_nama, p.nama as program_nama, u.name as tutor_nama
    FROM class_students cs
    JOIN classes c ON cs.class_id = c.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    LEFT JOIN programs p ON c.program_id = p.id
    LEFT JOIN tutors t ON c.tutor_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE cs.student_id = $studentId AND cs.status = 'aktif'
    ORDER BY c.nama
");

// Get today's schedules
$today = date('l');
$hariIni = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
][$today];

$classIds = array_map(function($c) { return $c['id']; }, $myClasses);
$classIdsStr = !empty($classIds) ? implode(',', $classIds) : '0';

$todaySchedules = getRows("
    SELECT sch.*, c.nama as kelas, c.ruangan, sub.nama as mapel, u.name as tutor_nama
    FROM schedules sch
    JOIN classes c ON sch.class_id = c.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    LEFT JOIN tutors t ON c.tutor_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE sch.class_id IN ($classIdsStr) AND sch.hari = '$hariIni' AND sch.status = 'aktif'
    ORDER BY sch.jam_mulai
");

// Get recent grades
$recentGrades = getRows("
    SELECT g.*, c.nama as kelas_nama, sub.nama as subject_nama
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    WHERE g.student_id = $studentId
    ORDER BY g.tanggal DESC
    LIMIT 5
");

// Get attendance stats
$attendanceStats = getRow("
    SELECT 
        SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
        SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
        SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
        SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as alpha,
        COUNT(*) as total
    FROM attendances
    WHERE student_id = $studentId
");

$totalAttendance = $attendanceStats['total'] ?? 0;
$attendancePercentage = $totalAttendance > 0 ? round(($attendanceStats['hadir'] / $totalAttendance) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_siswa.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item active">Dashboard Siswa</li>
                </ol>
            </nav>
        </div>
        <div>
            <span class="text-muted"><?= formatTanggal(date('Y-m-d'), 'full') ?></span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Welcome Message -->
    <div class="alert alert-info mb-4">
        <h5 class="alert-heading mb-1">
            <i class="bi bi-emoji-smile me-2"></i>Halo, <?= htmlspecialchars($_SESSION['name']) ?>!
        </h5>
        <p class="mb-0">Semangat belajar hari ini!</p>
    </div>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= count($myClasses) ?></div>
                <div class="stat-label">Kelas Diikuti</div>
                <i class="bi bi-diagram-3 stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card success">
                <div class="stat-value"><?= count($todaySchedules) ?></div>
                <div class="stat-label">Jadwal Hari Ini</div>
                <i class="bi bi-calendar-event stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= $attendancePercentage ?>%</div>
                <div class="stat-label">Kehadiran</div>
                <i class="bi bi-clipboard-check stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card info">
                <div class="stat-value"><?= count($recentGrades) ?></div>
                <div class="stat-label">Nilai Terbaru</div>
                <i class="bi bi-trophy stat-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Today's Schedule -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Jadwal Hari Ini</h5>
                    <a href="<?= BASE_URL ?>/siswa/schedules.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($todaySchedules)): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-calendar-x"></i>
                            <p>Tidak ada jadwal bimbel hari ini</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($todaySchedules as $sch): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1"><?= htmlspecialchars($sch['kelas']) ?></h6>
                                        <small class="text-muted">
                                            <i class="bi bi-person me-1"></i><?= htmlspecialchars($sch['tutor_nama'] ?? '-') ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-primary"><?= formatJam($sch['jam_mulai']) ?> - <?= formatJam($sch['jam_selesai']) ?></span>
                                        <?php if ($sch['ruangan']): ?>
                                        <br><small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($sch['ruangan']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Grades -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Nilai Terbaru</h5>
                    <a href="<?= BASE_URL ?>/siswa/grades.php" class="btn btn-sm btn-primary">Lihat Semua</a>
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
                                        <th>Tanggal</th>
                                        <th>Mapel</th>
                                        <th>Judul</th>
                                        <th>Nilai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentGrades as $grade): ?>
                                    <tr>
                                        <td><?= formatTanggal($grade['tanggal'], 'short') ?></td>
                                        <td><?= htmlspecialchars($grade['subject_nama'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($grade['judul']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $grade['nilai'] >= 70 ? 'success' : ($grade['nilai'] >= 50 ? 'warning' : 'danger') ?>">
                                                <?= $grade['nilai'] ?>/<?= $grade['nilai_max'] ?>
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
    
    <!-- My Classes -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-diagram-3 me-2"></i>Kelas Saya</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($myClasses)): ?>
                        <div class="empty-state">
                            <i class="bi bi-folder-x"></i>
                            <p>Belum terdaftar di kelas manapun</p>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($myClasses as $class): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card border">
                                    <div class="card-body">
                                        <h6 class="card-title"><?= htmlspecialchars($class['nama']) ?></h6>
                                        <p class="card-text text-muted mb-2">
                                            <i class="bi bi-book me-1"></i><?= htmlspecialchars($class['subject_nama'] ?? '-') ?>
                                        </p>
                                        <p class="card-text text-muted mb-0">
                                            <i class="bi bi-person me-1"></i><?= htmlspecialchars($class['tutor_nama'] ?? 'Belum ada tutor') ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>