<?php
/**
 * Jadwal Mengajar - Tutor
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('tutor');

$pageTitle = 'Jadwal Mengajar';

// Get tutor ID
$userId = $_SESSION['user_id'];
$tutor = getRow("SELECT t.id FROM tutors t WHERE t.user_id = $userId");
$tutorId = $tutor['id'] ?? 0;

// Get current day
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$today = date('l');
$hariIni = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
][$today];

// Get filter
$filterHari = $_GET['hari'] ?? '';

// Build query
$whereClause = "WHERE c.tutor_id = $tutorId AND sch.status = 'aktif'";
if ($filterHari) {
    $whereClause .= " AND sch.hari = '" . escape($filterHari) . "'";
}

// Get schedules
$schedules = getRows("
    SELECT sch.*, c.kode as kelas_kode, c.nama as kelas_nama, c.ruangan,
           s.nama as mapel, p.nama as program,
           (SELECT COUNT(*) FROM class_students cs WHERE cs.class_id = c.id AND cs.status = 'aktif') as jumlah_siswa
    FROM schedules sch
    JOIN classes c ON sch.class_id = c.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    LEFT JOIN programs p ON c.program_id = p.id
    $whereClause
    ORDER BY FIELD(sch.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), sch.jam_mulai
");

// Group by day
$schedulesByDay = [];
foreach ($schedules as $sch) {
    $schedulesByDay[$sch['hari']][] = $sch;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_tutor.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Jadwal Mengajar</h1>
            <p class="text-muted mb-0">Kelola jadwal kelas bimbingan Anda</p>
        </div>
        <div>
            <span class="badge bg-primary fs-6"><i class="bi bi-calendar-event me-1"></i> <?= formatTanggal(date('Y-m-d'), 'full') ?></span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="form-label mb-0">Filter Hari:</label>
                </div>
                <div class="col-auto">
                    <select name="hari" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Hari</option>
                        <?php foreach ($hariList as $h): ?>
                        <option value="<?= $h ?>" <?= $filterHari === $h ? 'selected' : '' ?>><?= $h ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($filterHari): ?>
                <div class="col-auto">
                    <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <?php if (empty($schedules)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <p>Tidak ada jadwal mengajar</p>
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
                    <?= count($schedulesByDay[$hari]) ?> jadwal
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
                                <th>Program</th>
                                <th>Ruangan</th>
                                <th>Siswa</th>
                                <th width="150">Aksi</th>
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
                                <td><span class="badge bg-info"><?= htmlspecialchars($sch['program'] ?? '-') ?></span></td>
                                <td><i class="bi bi-geo-alt text-muted me-1"></i><?= htmlspecialchars($sch['ruangan'] ?? '-') ?></td>
                                <td><span class="badge bg-success"><?= $sch['jumlah_siswa'] ?> siswa</span></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/tutor/attendances.php?class_id=<?= $sch['class_id'] ?>" class="btn btn-sm btn-outline-primary" title="Input Absensi">
                                        <i class="bi bi-clipboard-check"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/tutor/grades.php?class_id=<?= $sch['class_id'] ?>" class="btn btn-sm btn-outline-success" title="Input Nilai">
                                        <i class="bi bi-trophy"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/tutor/classes.php?action=view&id=<?= $sch['class_id'] ?>" class="btn btn-sm btn-outline-info" title="Detail Kelas">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
    
    <?php endif; ?>
    
    <!-- Summary -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Ringkasan Jadwal</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <td>Total Jadwal</td>
                            <td class="text-end fw-bold"><?= count($schedules) ?> sesi/minggu</td>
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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>