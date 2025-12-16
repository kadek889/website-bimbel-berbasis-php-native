<?php
/**
 * Nilai Saya - Siswa
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('siswa');

$pageTitle = 'Nilai Saya';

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
$filterJenis = $_GET['jenis'] ?? '';

// Build where clause
$whereClause = "WHERE g.student_id = $studentId";
if ($filterClass > 0) {
    $whereClause .= " AND g.class_id = $filterClass";
}
if ($filterJenis) {
    $whereClause .= " AND g.jenis = '" . escape($filterJenis) . "'";
}

// Get grades
$grades = getRows("
    SELECT g.*, c.nama as kelas_nama, c.kode as kelas_kode, s.nama as mapel
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    $whereClause
    ORDER BY g.tanggal DESC, g.created_at DESC
");

// Calculate statistics
$totalGrades = count($grades);
$avgGrade = $totalGrades > 0 ? round(array_sum(array_column($grades, 'nilai')) / $totalGrades, 1) : 0;
$maxGrade = $totalGrades > 0 ? max(array_column($grades, 'nilai')) : 0;
$minGrade = $totalGrades > 0 ? min(array_column($grades, 'nilai')) : 0;

// Group by class for summary
$gradesByClass = [];
foreach ($grades as $g) {
    $classId = $g['class_id'];
    if (!isset($gradesByClass[$classId])) {
        $gradesByClass[$classId] = [
            'kelas_nama' => $g['kelas_nama'],
            'kelas_kode' => $g['kelas_kode'],
            'mapel' => $g['mapel'],
            'grades' => []
        ];
    }
    $gradesByClass[$classId]['grades'][] = $g;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_siswa.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Nilai Saya</h1>
            <p class="text-muted mb-0">Lihat perkembangan nilai Anda</p>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Statistics -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= $totalGrades ?></div>
                <div class="stat-label">Total Nilai</div>
                <i class="bi bi-trophy stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card <?= $avgGrade >= 75 ? 'success' : 'warning' ?>">
                <div class="stat-value"><?= $avgGrade ?></div>
                <div class="stat-label">Rata-rata</div>
                <i class="bi bi-graph-up stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card info">
                <div class="stat-value"><?= $maxGrade ?></div>
                <div class="stat-label">Nilai Tertinggi</div>
                <i class="bi bi-arrow-up-circle stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= $minGrade ?></div>
                <div class="stat-label">Nilai Terendah</div>
                <i class="bi bi-arrow-down-circle stat-icon"></i>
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
                <?php if ($filterClass || $filterJenis): ?>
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
                <p>Belum ada nilai</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <!-- Grades Table -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Daftar Nilai</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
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
                            <td><span class="badge bg-light text-dark"><?= $g['kelas_kode'] ?></span></td>
                            <td><?= htmlspecialchars($g['mapel'] ?? '-') ?></td>
                            <td>
                                <?php
                                $badgeClass = 'secondary';
                                if ($g['jenis'] === 'uts' || $g['jenis'] === 'uas') $badgeClass = 'danger';
                                elseif ($g['jenis'] === 'quiz') $badgeClass = 'warning';
                                elseif ($g['jenis'] === 'tugas') $badgeClass = 'info';
                                elseif ($g['jenis'] === 'praktik') $badgeClass = 'success';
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
    
    <!-- Summary by Class -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Ringkasan Per Kelas</h5>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <?php foreach ($gradesByClass as $classId => $data): ?>
                <?php 
                $classGrades = array_column($data['grades'], 'nilai');
                $classAvg = round(array_sum($classGrades) / count($classGrades), 1);
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="border rounded p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="badge bg-primary"><?= $data['kelas_kode'] ?></span>
                                <h6 class="mb-0 mt-1"><?= htmlspecialchars($data['mapel'] ?? $data['kelas_nama']) ?></h6>
                            </div>
                            <span class="fs-4 fw-bold <?= $classAvg >= 75 ? 'text-success' : 'text-warning' ?>"><?= $classAvg ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-<?= $classAvg >= 75 ? 'success' : ($classAvg >= 60 ? 'warning' : 'danger') ?>" 
                                 style="width: <?= $classAvg ?>%"></div>
                        </div>
                        <small class="text-muted"><?= count($data['grades']) ?> nilai</small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>