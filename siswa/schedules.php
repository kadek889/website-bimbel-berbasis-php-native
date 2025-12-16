<?php
/**
 * Jadwal Belajar - Siswa
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('siswa');

$pageTitle = 'Jadwal Belajar';

// Get student ID
$userId = $_SESSION['user_id'];
$student = getRow("SELECT s.id FROM students s WHERE s.user_id = $userId");
$studentId = $student['id'] ?? 0;

// Get days
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$today = date('l');
$hariIni = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
][$today];

// Get schedules for this student
$schedules = getRows("
    SELECT sch.*, c.kode as kelas_kode, c.nama as kelas_nama, c.ruangan,
           s.nama as mapel, p.nama as program, u.name as tutor_nama
    FROM schedules sch
    JOIN classes c ON sch.class_id = c.id
    JOIN class_students cs ON cs.class_id = c.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    LEFT JOIN programs p ON c.program_id = p.id
    LEFT JOIN tutors t ON c.tutor_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE cs.student_id = $studentId AND cs.status = 'aktif' AND sch.status = 'aktif'
    ORDER BY FIELD(sch.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), sch.jam_mulai
");

// Group by day
$schedulesByDay = [];
foreach ($schedules as $sch) {
    $schedulesByDay[$sch['hari']][] = $sch;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_siswa.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Jadwal Belajar</h1>
            <p class="text-muted mb-0">Jadwal kelas bimbingan Anda</p>
        </div>
        <div>
            <span class="badge bg-primary fs-6"><i class="bi bi-calendar-event me-1"></i> <?= formatTanggal(date('Y-m-d'), 'full') ?></span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if (empty($schedules)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <p>Anda belum terdaftar di kelas manapun</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <!-- Schedule Cards by Day -->
    <?php foreach ($hariList as $hari): ?>
        <?php if (isset($schedulesByDay[$hari])): ?>
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2 <?= $hari === $hariIni ? 'bg-primary text-white' : '' ?>">
                <i class="bi bi-calendar3"></i>
                <h5 class="mb-0"><?= $hari ?></h5>
                <?php if ($hari === $hariIni): ?>
                <span class="badge bg-warning text-dark ms-2">Hari Ini</span>
                <?php endif; ?>
                <span class="badge <?= $hari === $hariIni ? 'bg-light text-primary' : 'bg-secondary' ?> ms-auto">
                    <?= count($schedulesByDay[$hari]) ?> kelas
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="120">Waktu</th>
                                <th>Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Tutor</th>
                                <th>Ruangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedulesByDay[$hari] as $sch): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold text-primary"><?= formatJam($sch['jam_mulai']) ?></span>
                                    <span class="text-muted">-</span>
                                    <span><?= formatJam($sch['jam_selesai']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark"><?= $sch['kelas_kode'] ?></span>
                                    <span class="fw-semibold"><?= htmlspecialchars($sch['kelas_nama']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($sch['mapel'] ?? '-') ?></td>
                                <td><i class="bi bi-person text-muted me-1"></i><?= htmlspecialchars($sch['tutor_nama'] ?? '-') ?></td>
                                <td><i class="bi bi-geo-alt text-muted me-1"></i><?= htmlspecialchars($sch['ruangan'] ?? '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
    
    <!-- Summary -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Ringkasan Jadwal</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr>
                            <td>Total Jadwal Mingguan</td>
                            <td class="text-end fw-bold"><?= count($schedules) ?> sesi</td>
                        </tr>
                        <tr>
                            <td>Jadwal Hari Ini (<?= $hariIni ?>)</td>
                            <td class="text-end fw-bold text-primary"><?= count($schedulesByDay[$hariIni] ?? []) ?> sesi</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>