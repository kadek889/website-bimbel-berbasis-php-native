<?php
/**
 * Nilai Anak - Orang Tua
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('ortu');

$pageTitle = 'Nilai Anak';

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
$filterJenis = $_GET['jenis'] ?? '';

// Build where clause
$studentFilter = $filterStudent ? [$filterStudent] : $childIds;
$studentFilterStr = empty($studentFilter) ? '0' : implode(',', $studentFilter);

$whereClause = "WHERE g.student_id IN ($studentFilterStr)";
if ($filterJenis) {
    $whereClause .= " AND g.jenis = '" . escape($filterJenis) . "'";
}

// Get grades
$grades = getRows("
    SELECT g.*, c.nama as kelas_nama, c.kode as kelas_kode, sub.nama as mapel, us.name as siswa_nama
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    JOIN students s ON g.student_id = s.id
    JOIN users us ON s.user_id = us.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    $whereClause
    ORDER BY g.tanggal DESC, us.name
");

// Calculate statistics per child
$statsByChild = [];
foreach ($childIds as $childId) {
    $childGrades = array_filter($grades, function($g) use ($childId) { return $g['student_id'] == $childId; });
    $childGradesArr = array_values($childGrades);
    
    $childName = '';
    foreach ($children as $c) {
        if ($c['id'] == $childId) {
            $childName = $c['name'];
            break;
        }
    }
    
    $statsByChild[$childId] = [
        'name' => $childName,
        'total' => count($childGradesArr),
        'avg' => count($childGradesArr) > 0 ? round(array_sum(array_column($childGradesArr, 'nilai')) / count($childGradesArr), 1) : 0,
        'max' => count($childGradesArr) > 0 ? max(array_column($childGradesArr, 'nilai')) : 0,
        'min' => count($childGradesArr) > 0 ? min(array_column($childGradesArr, 'nilai')) : 0
    ];
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_ortu.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Nilai Anak</h1>
            <p class="text-muted mb-0">Pantau perkembangan nilai anak Anda</p>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Statistics per Child -->
    <?php if (count($children) > 0): ?>
    <div class="row g-4 mb-4">
        <?php foreach ($statsByChild as $childId => $stat): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h6 class="text-muted mb-2"><?= htmlspecialchars($stat['name']) ?></h6>
                    <div class="fs-1 fw-bold <?= $stat['avg'] >= 75 ? 'text-success' : ($stat['avg'] >= 60 ? 'text-warning' : 'text-danger') ?>">
                        <?= $stat['avg'] ?>
                    </div>
                    <small class="text-muted">Rata-rata dari <?= $stat['total'] ?> nilai</small>
                    <hr>
                    <div class="d-flex justify-content-around">
                        <div>
                            <small class="text-muted d-block">Tertinggi</small>
                            <span class="fw-bold text-success"><?= $stat['max'] ?></span>
                        </div>
                        <div>
                            <small class="text-muted d-block">Terendah</small>
                            <span class="fw-bold text-danger"><?= $stat['min'] ?></span>
                        </div>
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
                    <label class="form-label mb-0">Jenis:</label>
                </div>
                <div class="col-auto">
                    <select name="jenis" class="form-select">
                        <option value="">Semua Jenis</option>
                        <option value="tugas" <?= $filterJenis === 'tugas' ? 'selected' : '' ?>>Tugas</option>
                        <option value="quiz" <?= $filterJenis === 'quiz' ? 'selected' : '' ?>>Quiz</option>
                        <option value="uts" <?= $filterJenis === 'uts' ? 'selected' : '' ?>>UTS</option>
                        <option value="uas" <?= $filterJenis === 'uas' ? 'selected' : '' ?>>UAS</option>
                        <option value="praktik" <?= $filterJenis === 'praktik' ? 'selected' : '' ?>>Praktik</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Filter</button>
                </div>
                <?php if ($filterStudent || $filterJenis): ?>
                <div class="col-auto">
                    <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <?php if (empty($grades)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-trophy"></i>
                <p>Belum ada data nilai</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <!-- Grades Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Daftar Nilai</h5>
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
                            <th>Jenis</th>
                            <th>Judul</th>
                            <th>Nilai</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grades as $g): ?>
                        <tr>
                            <td><?= formatTanggal($g['tanggal'], 'short') ?></td>
                            <?php if (!$filterStudent && count($children) > 1): ?>
                            <td><span class="badge bg-info"><?= htmlspecialchars($g['siswa_nama']) ?></span></td>
                            <?php endif; ?>
                            <td><span class="badge bg-light text-dark"><?= $g['kelas_kode'] ?></span></td>
                            <td><?= htmlspecialchars($g['mapel'] ?? '-') ?></td>
                            <td>
                                <?php
                                $badgeClass = 'secondary';
                                if ($g['jenis'] === 'uts' || $g['jenis'] === 'uas') $badgeClass = 'danger';
                                elseif ($g['jenis'] === 'quiz') $badgeClass = 'warning';
                                elseif ($g['jenis'] === 'tugas') $badgeClass = 'info';
                                ?>
                                <span class="badge bg-<?= $badgeClass ?>"><?= strtoupper($g['jenis']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($g['judul']) ?></td>
                            <td>
                                <span class="fw-bold fs-5 <?= $g['nilai'] >= 75 ? 'text-success' : ($g['nilai'] >= 60 ? 'text-warning' : 'text-danger') ?>">
                                    <?= $g['nilai'] ?>
                                </span>
                                <small class="text-muted">/ <?= $g['nilai_max'] ?></small>
                            </td>
                            <td><small class="text-muted"><?= htmlspecialchars($g['catatan'] ?? '-') ?></small></td>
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