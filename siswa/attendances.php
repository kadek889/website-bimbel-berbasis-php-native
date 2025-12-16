<?php
/**
 * Kehadiran Saya - Siswa
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('siswa');

$pageTitle = 'Kehadiran Saya';

// Get student ID
$userId = $_SESSION['user_id'];
$student = getRow("SELECT s.id FROM students s WHERE s.user_id = $userId");
$studentId = $student['id'] ?? 0;

// Get my classes for filter
$myClasses = getRows("
    SELECT c.id, c.kode, c.nama, s.nama as mapel
    FROM class_students cs
    JOIN classes c ON cs.class_id = c.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    WHERE cs.student_id = $studentId AND cs.status = 'aktif'
    ORDER BY c.nama
");

// Filter
$filterClass = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$filterMonth = $_GET['month'] ?? date('Y-m');

// Build where clause
$whereClause = "WHERE a.student_id = $studentId";
if ($filterClass > 0) {
    $whereClause .= " AND a.class_id = $filterClass";
}
if ($filterMonth) {
    $whereClause .= " AND DATE_FORMAT(a.tanggal, '%Y-%m') = '" . escape($filterMonth) . "'";
}

// Get attendances
$attendances = getRows("
    SELECT a.*, c.nama as kelas_nama, c.kode as kelas_kode, s.nama as mapel
    FROM attendances a
    JOIN classes c ON a.class_id = c.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    $whereClause
    ORDER BY a.tanggal DESC
");

// Calculate statistics
$stats = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
foreach ($attendances as $att) {
    $stats[$att['status']]++;
}
$totalAtt = array_sum($stats);
$persenHadir = $totalAtt > 0 ? round(($stats['hadir'] / $totalAtt) * 100, 1) : 0;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_siswa.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Kehadiran Saya</h1>
            <p class="text-muted mb-0">Rekap kehadiran di kelas bimbingan</p>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Statistics -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card success">
                <div class="stat-value"><?= $stats['hadir'] ?></div>
                <div class="stat-label">Hadir</div>
                <i class="bi bi-check-circle stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= $stats['izin'] ?></div>
                <div class="stat-label">Izin</div>
                <i class="bi bi-envelope stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card info">
                <div class="stat-value"><?= $stats['sakit'] ?></div>
                <div class="stat-label">Sakit</div>
                <i class="bi bi-bandaid stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card <?= $stats['alpha'] > 0 ? 'primary' : 'primary' ?>" style="<?= $stats['alpha'] > 0 ? 'background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);' : '' ?>">
                <div class="stat-value"><?= $stats['alpha'] ?></div>
                <div class="stat-label">Alpha</div>
                <i class="bi bi-x-circle stat-icon"></i>
            </div>
        </div>
    </div>
    
    <!-- Attendance Percentage -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-1">Persentase Kehadiran</h5>
                    <p class="text-muted mb-0">Periode: <?= date('F Y', strtotime($filterMonth . '-01')) ?></p>
                </div>
                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-grow-1">
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-<?= $persenHadir >= 80 ? 'success' : ($persenHadir >= 60 ? 'warning' : 'danger') ?>" 
                                     style="width: <?= $persenHadir ?>%">
                                    <?= $persenHadir ?>%
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="fs-3 fw-bold <?= $persenHadir >= 80 ? 'text-success' : ($persenHadir >= 60 ? 'text-warning' : 'text-danger') ?>">
                                <?= $persenHadir ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="form-label mb-0">Filter:</label>
                </div>
                <div class="col-auto">
                    <select name="class_id" class="form-select">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($myClasses as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= $filterClass == $cls['id'] ? 'selected' : '' ?>>
                            <?= $cls['kode'] ?> - <?= $cls['nama'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <input type="month" name="month" class="form-control" value="<?= $filterMonth ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Filter</button>
                </div>
                <?php if ($filterClass || $filterMonth !== date('Y-m')): ?>
                <div class="col-auto">
                    <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <?php if (empty($attendances)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-clipboard-x"></i>
                <p>Belum ada data kehadiran</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <!-- Attendance Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Riwayat Kehadiran</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendances as $att): ?>
                        <tr>
                            <td><?= formatTanggal($att['tanggal'], 'full') ?></td>
                            <td>
                                <span class="badge bg-light text-dark"><?= $att['kelas_kode'] ?></span>
                                <?= htmlspecialchars($att['kelas_nama']) ?>
                            </td>
                            <td><?= htmlspecialchars($att['mapel'] ?? '-') ?></td>
                            <td>
                                <?php
                                $statusBadge = [
                                    'hadir' => ['success', 'check-circle', 'Hadir'],
                                    'izin' => ['warning', 'envelope', 'Izin'],
                                    'sakit' => ['info', 'bandaid', 'Sakit'],
                                    'alpha' => ['danger', 'x-circle', 'Alpha']
                                ];
                                $badge = $statusBadge[$att['status']] ?? ['secondary', 'question', $att['status']];
                                ?>
                                <span class="badge bg-<?= $badge[0] ?>">
                                    <i class="bi bi-<?= $badge[1] ?> me-1"></i><?= $badge[2] ?>
                                </span>
                            </td>
                            <td><small class="text-muted"><?= htmlspecialchars($att['keterangan'] ?? '-') ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>