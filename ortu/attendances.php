<?php
/**
 * Kehadiran Anak - Orang Tua
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('ortu');

$pageTitle = 'Kehadiran Anak';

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
$filterMonth = $_GET['month'] ?? date('Y-m');

// Build where clause
$studentFilter = $filterStudent ? [$filterStudent] : $childIds;
$studentFilterStr = empty($studentFilter) ? '0' : implode(',', $studentFilter);

$whereClause = "WHERE a.student_id IN ($studentFilterStr)";
if ($filterMonth) {
    $whereClause .= " AND DATE_FORMAT(a.tanggal, '%Y-%m') = '" . escape($filterMonth) . "'";
}

// Get attendances
$attendances = getRows("
    SELECT a.*, c.nama as kelas_nama, c.kode as kelas_kode, sub.nama as mapel, us.name as siswa_nama
    FROM attendances a
    JOIN classes c ON a.class_id = c.id
    JOIN students s ON a.student_id = s.id
    JOIN users us ON s.user_id = us.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    $whereClause
    ORDER BY a.tanggal DESC, us.name
");

// Calculate statistics per child
$statsByChild = [];
foreach ($childIds as $childId) {
    $childAtt = array_filter($attendances, function($a) use ($childId) { return $a['student_id'] == $childId; });
    
    $childName = '';
    foreach ($children as $c) {
        if ($c['id'] == $childId) {
            $childName = $c['name'];
            break;
        }
    }
    
    $stats = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
    foreach ($childAtt as $att) {
        $stats[$att['status']]++;
    }
    $total = array_sum($stats);
    
    $statsByChild[$childId] = [
        'name' => $childName,
        'stats' => $stats,
        'total' => $total,
        'persen' => $total > 0 ? round(($stats['hadir'] / $total) * 100, 1) : 0
    ];
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_ortu.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Kehadiran Anak</h1>
            <p class="text-muted mb-0">Pantau kehadiran anak di kelas bimbingan</p>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Statistics per Child -->
    <?php if (count($children) > 0): ?>
    <div class="row g-4 mb-4">
        <?php foreach ($statsByChild as $childId => $data): ?>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="mb-0"><?= htmlspecialchars($data['name']) ?></h6>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-5 text-center">
                            <div class="fs-1 fw-bold <?= $data['persen'] >= 80 ? 'text-success' : ($data['persen'] >= 60 ? 'text-warning' : 'text-danger') ?>">
                                <?= $data['persen'] ?>%
                            </div>
                            <small class="text-muted">Kehadiran</small>
                        </div>
                        <div class="col-7">
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="bi bi-check-circle text-success me-1"></i>Hadir</span>
                                <span class="fw-bold"><?= $data['stats']['hadir'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="bi bi-envelope text-warning me-1"></i>Izin</span>
                                <span class="fw-bold"><?= $data['stats']['izin'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="bi bi-bandaid text-info me-1"></i>Sakit</span>
                                <span class="fw-bold"><?= $data['stats']['sakit'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><i class="bi bi-x-circle text-danger me-1"></i>Alpha</span>
                                <span class="fw-bold"><?= $data['stats']['alpha'] ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="progress mt-3" style="height: 8px;">
                        <div class="progress-bar bg-<?= $data['persen'] >= 80 ? 'success' : ($data['persen'] >= 60 ? 'warning' : 'danger') ?>" 
                             style="width: <?= $data['persen'] ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <?php if (count($children) > 1): ?>
                <div class="col-auto">
                    <label class="form-label mb-0">Anak:</label>
                </div>
                <div class="col-auto">
                    <select name="student_id" class="form-select">
                        <option value="">Semua Anak</option>
                        <?php foreach ($children as $child): ?>
                        <option value="<?= $child['id'] ?>" <?= $filterStudent == $child['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($child['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-auto">
                    <label class="form-label mb-0">Bulan:</label>
                </div>
                <div class="col-auto">
                    <input type="month" name="month" class="form-control" value="<?= $filterMonth ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Filter</button>
                </div>
                <?php if ($filterStudent || $filterMonth !== date('Y-m')): ?>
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
                            <?php if (!$filterStudent && count($children) > 1): ?>
                            <th>Anak</th>
                            <?php endif; ?>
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
                            <?php if (!$filterStudent && count($children) > 1): ?>
                            <td><span class="badge bg-info"><?= htmlspecialchars($att['siswa_nama']) ?></span></td>
                            <?php endif; ?>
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