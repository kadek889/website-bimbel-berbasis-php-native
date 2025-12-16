<?php
/**
 * Tutor Dashboard
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('tutor');

$pageTitle = 'Dashboard Tutor';

// Get tutor data
$tutor = getRow("SELECT t.* FROM tutors t JOIN users u ON t.user_id = u.id WHERE u.id = " . $_SESSION['user_id']);
$tutorId = $tutor['id'] ?? 0;

// Get statistics
$totalKelas = countRows("SELECT id FROM classes WHERE tutor_id = $tutorId AND status = 'aktif'");
$totalSiswa = countRows("
    SELECT DISTINCT cs.student_id 
    FROM class_students cs 
    JOIN classes c ON cs.class_id = c.id 
    WHERE c.tutor_id = $tutorId AND cs.status = 'aktif'
");

// Get today's schedules
$today = date('l');
$hariIni = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
][$today];

$todaySchedules = getRows("
    SELECT sch.*, c.nama as kelas, c.ruangan, sub.nama as mapel
    FROM schedules sch
    JOIN classes c ON sch.class_id = c.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    WHERE c.tutor_id = $tutorId AND sch.hari = '$hariIni' AND sch.status = 'aktif'
    ORDER BY sch.jam_mulai
");

// Get my classes
$myClasses = getRows("
    SELECT c.*, sub.nama as subject_nama, p.nama as program_nama,
           (SELECT COUNT(*) FROM class_students WHERE class_id = c.id AND status = 'aktif') as jumlah_siswa
    FROM classes c
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    LEFT JOIN programs p ON c.program_id = p.id
    WHERE c.tutor_id = $tutorId AND c.status = 'aktif'
    ORDER BY c.nama
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_tutor.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item active">Dashboard Tutor</li>
                </ol>
            </nav>
        </div>
        <div>
            <span class="text-muted"><?= formatTanggal(date('Y-m-d'), 'full') ?></span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Welcome Message -->
    <div class="alert alert-primary mb-4">
        <h5 class="alert-heading mb-1">
            <i class="bi bi-emoji-smile me-2"></i>Selamat datang, <?= htmlspecialchars($_SESSION['name']) ?>!
        </h5>
        <p class="mb-0">Semangat mengajar hari ini!</p>
    </div>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= $totalKelas ?></div>
                <div class="stat-label">Kelas Diampu</div>
                <i class="bi bi-diagram-3 stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card success">
                <div class="stat-value"><?= $totalSiswa ?></div>
                <div class="stat-label">Total Siswa</div>
                <i class="bi bi-mortarboard stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= count($todaySchedules) ?></div>
                <div class="stat-label">Jadwal Hari Ini</div>
                <i class="bi bi-calendar-event stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card info">
                <div class="stat-value"><?= $hariIni ?></div>
                <div class="stat-label">Hari Ini</div>
                <i class="bi bi-calendar-date stat-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Today's Schedule -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Jadwal Hari Ini</h5>
                    <a href="<?= BASE_URL ?>/tutor/schedules.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($todaySchedules)): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-calendar-x"></i>
                            <p>Tidak ada jadwal mengajar hari ini</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($todaySchedules as $sch): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1"><?= htmlspecialchars($sch['kelas']) ?></h6>
                                        <small class="text-muted"><?= htmlspecialchars($sch['mapel'] ?? '-') ?></small>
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
        
        <!-- My Classes -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-diagram-3 me-2"></i>Kelas Saya</h5>
                    <a href="<?= BASE_URL ?>/tutor/classes.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($myClasses)): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-folder-x"></i>
                            <p>Belum ada kelas yang diampu</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Kelas</th>
                                        <th>Mapel</th>
                                        <th>Siswa</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myClasses as $class): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($class['nama']) ?></td>
                                        <td><?= htmlspecialchars($class['subject_nama'] ?? '-') ?></td>
                                        <td><span class="badge bg-info"><?= $class['jumlah_siswa'] ?></span></td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/tutor/attendances.php?class_id=<?= $class['id'] ?>" 
                                               class="btn btn-sm btn-success" title="Input Absensi">
                                                <i class="bi bi-clipboard-check"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/tutor/grades.php?class_id=<?= $class['id'] ?>" 
                                               class="btn btn-sm btn-warning" title="Input Nilai">
                                                <i class="bi bi-trophy"></i>
                                            </a>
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
    
    <!-- Quick Actions -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Aksi Cepat</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>/tutor/attendances.php" class="btn btn-outline-success w-100 py-3">
                                <i class="bi bi-clipboard-check d-block fs-3 mb-2"></i>
                                Input Absensi
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>/tutor/grades.php" class="btn btn-outline-warning w-100 py-3">
                                <i class="bi bi-trophy d-block fs-3 mb-2"></i>
                                Input Nilai
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>/tutor/materials.php" class="btn btn-outline-primary w-100 py-3">
                                <i class="bi bi-folder-plus d-block fs-3 mb-2"></i>
                                Upload Materi
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>/tutor/reports.php" class="btn btn-outline-info w-100 py-3">
                                <i class="bi bi-file-earmark-text d-block fs-3 mb-2"></i>
                                Buat Laporan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>