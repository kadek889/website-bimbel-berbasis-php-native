<?php
/**
 * Jadwal Anak - Orang Tua
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('ortu');

$pageTitle = 'Jadwal Anak';

// Get parent ID
$userId = $_SESSION['user_id'];
$parent = getRow("SELECT p.id FROM parents p WHERE p.user_id = $userId");
$parentId = $parent['id'] ?? 0;

// Get children
$children = getRows("
    SELECT s.id, u.name
    FROM parent_student ps
    JOIN students s ON ps.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE ps.parent_id = $parentId
    ORDER BY u.name
");

$childIds = array_column($children, 'id');

// Filter
$filterStudent = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
if ($filterStudent && !in_array($filterStudent, $childIds)) {
    $filterStudent = 0;
}

// Get days
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$today = date('l');
$hariIni = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
][$today];

// Build where clause
$studentFilter = $filterStudent ? [$filterStudent] : $childIds;
$studentFilterStr = empty($studentFilter) ? '0' : implode(',', $studentFilter);

// Get schedules
$schedules = getRows("
    SELECT sch.*, c.kode as kelas_kode, c.nama as kelas_nama, c.ruangan,
           sub.nama as mapel, p.nama as program, ut.name as tutor_nama, us.name as siswa_nama, s.id as student_id
    FROM schedules sch
    JOIN classes c ON sch.class_id = c.id
    JOIN class_students cs ON cs.class_id = c.id
    JOIN students s ON cs.student_id = s.id
    JOIN users us ON s.user_id = us.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    LEFT JOIN programs p ON c.program_id = p.id
    LEFT JOIN tutors t ON c.tutor_id = t.id
    LEFT JOIN users ut ON t.user_id = ut.id
    WHERE cs.student_id IN ($studentFilterStr) AND cs.status = 'aktif' AND sch.status = 'aktif'
    ORDER BY FIELD(sch.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), sch.jam_mulai, us.name
");

// Group by day
$schedulesByDay = [];
foreach ($schedules as $sch) {
    $schedulesByDay[$sch['hari']][] = $sch;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_ortu.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Jadwal Anak</h1>
            <p class="text-muted mb-0">Jadwal bimbingan belajar anak Anda</p>
        </div>
        <div>
            <span class="badge bg-primary fs-6"><i class="bi bi-calendar-event me-1"></i> <?= formatTanggal(date('Y-m-d'), 'full') ?></span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Filter -->
    <?php if (count($children) > 1): ?>
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="form-label mb-0">Pilih Anak:</label>
                </div>
                <div class="col-auto">
                    <select name="student_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Anak</option>
                        <?php foreach ($children as $child): ?>
                        <option value="<?= $child['id'] ?>" <?= $filterStudent == $child['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($child['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($filterStudent): ?>
                <div class="col-auto">
                    <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (empty($schedules)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <p>Tidak ada jadwal bimbingan</p>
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
                                <?php if (!$filterStudent && count($children) > 1): ?>
                                <th>Anak</th>
                                <?php endif; ?>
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
                                <?php if (!$filterStudent && count($children) > 1): ?>
                                <td><span class="badge bg-info"><?= htmlspecialchars($sch['siswa_nama']) ?></span></td>
                                <?php endif; ?>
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
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>