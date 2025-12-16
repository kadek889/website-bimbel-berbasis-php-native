<?php
/**
 * Admin Dashboard
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Dashboard Admin';

// Get statistics
$totalSiswa = countRows("SELECT id FROM students");
$totalTutor = countRows("SELECT id FROM tutors");
$totalKelas = countRows("SELECT id FROM classes WHERE status = 'aktif'");
$totalProgram = countRows("SELECT id FROM programs WHERE status = 'aktif'");

// Get recent students
$recentStudents = getRows("
    SELECT s.*, u.name, u.email, u.foto 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    ORDER BY s.created_at DESC 
    LIMIT 5
");

// Get today's schedules
$today = date('l');
$hariIni = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
][$today];

$todaySchedules = getRows("
    SELECT sch.*, c.nama as kelas, c.ruangan, sub.nama as mapel, u.name as tutor
    FROM schedules sch
    JOIN classes c ON sch.class_id = c.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    LEFT JOIN tutors t ON c.tutor_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE sch.hari = '$hariIni' AND sch.status = 'aktif'
    ORDER BY sch.jam_mulai
");

// Get attendance today
$todayDate = date('Y-m-d');
$attendanceToday = getRows("
    SELECT a.status, COUNT(*) as jumlah
    FROM attendances a
    WHERE a.tanggal = '$todayDate'
    GROUP BY a.status
");

$attendanceStats = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
foreach ($attendanceToday as $att) {
    $attendanceStats[$att['status']] = $att['jumlah'];
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </nav>
        </div>
        <div>
            <span class="text-muted"><?= formatTanggal(date('Y-m-d'), 'full') ?></span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= $totalSiswa ?></div>
                <div class="stat-label">Total Siswa</div>
                <i class="bi bi-mortarboard stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card success">
                <div class="stat-value"><?= $totalTutor ?></div>
                <div class="stat-label">Total Tutor</div>
                <i class="bi bi-person-badge stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= $totalKelas ?></div>
                <div class="stat-label">Kelas Aktif</div>
                <i class="bi bi-diagram-3 stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card info">
                <div class="stat-value"><?= $totalProgram ?></div>
                <div class="stat-label">Program Bimbel</div>
                <i class="bi bi-collection stat-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Today's Schedule -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Jadwal Hari Ini (<?= $hariIni ?>)</h5>
                    <a href="<?= BASE_URL ?>/admin/schedules.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($todaySchedules)): ?>
                        <div class="empty-state">
                            <i class="bi bi-calendar-x"></i>
                            <p>Tidak ada jadwal hari ini</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Kelas</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Tutor</th>
                                        <th>Ruangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($todaySchedules as $sch): ?>
                                    <tr>
                                        <td>
                                            <span class="fw-semibold"><?= formatJam($sch['jam_mulai']) ?></span>
                                            <span class="text-muted">- <?= formatJam($sch['jam_selesai']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($sch['kelas']) ?></td>
                                        <td><?= htmlspecialchars($sch['mapel'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($sch['tutor'] ?? '-') ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($sch['ruangan'] ?? '-') ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Attendance Today -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clipboard-check me-2"></i>Kehadiran Hari Ini</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Hadir</span>
                            <span class="fw-semibold text-success"><?= $attendanceStats['hadir'] ?></span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar bg-success" style="width: <?= $attendanceStats['hadir'] > 0 ? min(100, $attendanceStats['hadir'] * 10) : 0 ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Izin</span>
                            <span class="fw-semibold text-warning"><?= $attendanceStats['izin'] ?></span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar bg-warning" style="width: <?= $attendanceStats['izin'] > 0 ? min(100, $attendanceStats['izin'] * 10) : 0 ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Sakit</span>
                            <span class="fw-semibold text-info"><?= $attendanceStats['sakit'] ?></span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar bg-info" style="width: <?= $attendanceStats['sakit'] > 0 ? min(100, $attendanceStats['sakit'] * 10) : 0 ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Alpha</span>
                            <span class="fw-semibold text-danger"><?= $attendanceStats['alpha'] ?></span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar bg-danger" style="width: <?= $attendanceStats['alpha'] > 0 ? min(100, $attendanceStats['alpha'] * 10) : 0 ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Students -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-people me-2"></i>Siswa Terbaru</h5>
                    <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentStudents)): ?>
                        <div class="empty-state">
                            <i class="bi bi-people"></i>
                            <p>Belum ada data siswa</p>
                            <a href="<?= BASE_URL ?>/admin/students.php?action=add" class="btn btn-primary">Tambah Siswa</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Siswa</th>
                                        <th>NIS</th>
                                        <th>Asal Sekolah</th>
                                        <th>Kelas</th>
                                        <th>Tanggal Daftar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStudents as $student): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $student['foto'] ?? 'default.png' ?>" 
                                                     class="avatar-sm rounded-circle" alt="">
                                                <div>
                                                    <div class="fw-semibold"><?= htmlspecialchars($student['name']) ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($student['email']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($student['nis'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($student['asal_sekolah'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($student['kelas_sekolah'] ?? '-') ?></td>
                                        <td><?= formatTanggal($student['created_at']) ?></td>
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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
