<?php
/**
 * Kelas Saya - Siswa
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('siswa');

$pageTitle = 'Kelas Saya';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get student ID
$userId = $_SESSION['user_id'];
$student = getRow("SELECT s.id FROM students s WHERE s.user_id = $userId");
$studentId = $student['id'] ?? 0;

// Get class detail if viewing
$classDetail = null;
$classStudents = [];
$classSchedules = [];
$myGrades = [];

if ($action === 'view' && $id > 0) {
    // Verify student is in this class
    $inClass = getRow("SELECT id FROM class_students WHERE class_id = $id AND student_id = $studentId AND status = 'aktif'");
    
    if ($inClass) {
        $classDetail = getRow("
            SELECT c.*, s.nama as mapel, p.nama as program, p.tingkat, u.name as tutor_nama, t.no_telp as tutor_telp
            FROM classes c
            LEFT JOIN subjects s ON c.subject_id = s.id
            LEFT JOIN programs p ON c.program_id = p.id
            LEFT JOIN tutors t ON c.tutor_id = t.id
            LEFT JOIN users u ON t.user_id = u.id
            WHERE c.id = $id
        ");
        
        if ($classDetail) {
            // Get students count
            $totalStudents = countRows("SELECT id FROM class_students WHERE class_id = $id AND status = 'aktif'");
            
            // Get schedules
            $classSchedules = getRows("
                SELECT * FROM schedules WHERE class_id = $id AND status = 'aktif'
                ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), jam_mulai
            ");
            
            // Get my grades in this class
            $myGrades = getRows("
                SELECT * FROM grades 
                WHERE class_id = $id AND student_id = $studentId
                ORDER BY tanggal DESC, created_at DESC
            ");
        }
    }
}

// Get all classes for this student
$classes = getRows("
    SELECT c.*, s.nama as mapel, p.nama as program, p.tingkat, u.name as tutor_nama,
           cs.tanggal_gabung,
           (SELECT COUNT(*) FROM class_students WHERE class_id = c.id AND status = 'aktif') as jumlah_siswa,
           (SELECT COUNT(*) FROM schedules sch WHERE sch.class_id = c.id AND sch.status = 'aktif') as jumlah_jadwal
    FROM class_students cs
    JOIN classes c ON cs.class_id = c.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    LEFT JOIN programs p ON c.program_id = p.id
    LEFT JOIN tutors t ON c.tutor_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE cs.student_id = $studentId AND cs.status = 'aktif'
    ORDER BY c.nama
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_siswa.php';
?>

<div class="main-content">
    <?php if ($action === 'list'): ?>
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Kelas Saya</h1>
            <p class="text-muted mb-0">Daftar kelas yang Anda ikuti</p>
        </div>
        <div>
            <span class="badge bg-primary fs-6"><?= count($classes) ?> Kelas</span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if (empty($classes)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-journal-x"></i>
                <p>Anda belum terdaftar di kelas manapun</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <div class="row g-4">
        <?php foreach ($classes as $cls): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="badge bg-<?= $cls['tingkat'] === 'SD' ? 'success' : ($cls['tingkat'] === 'SMP' ? 'info' : 'primary') ?>">
                        <?= $cls['tingkat'] ?? 'Umum' ?>
                    </span>
                    <span class="badge bg-light text-dark"><?= $cls['kode'] ?></span>
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($cls['nama']) ?></h5>
                    <p class="card-text">
                        <i class="bi bi-book text-primary me-1"></i> <?= htmlspecialchars($cls['mapel'] ?? '-') ?><br>
                        <i class="bi bi-person text-info me-1"></i> <?= htmlspecialchars($cls['tutor_nama'] ?? '-') ?><br>
                        <i class="bi bi-geo-alt text-secondary me-1"></i> <?= htmlspecialchars($cls['ruangan'] ?? '-') ?>
                    </p>
                    <div class="d-flex gap-3 mb-3">
                        <div class="text-center">
                            <div class="fs-5 fw-bold text-primary"><?= $cls['jumlah_siswa'] ?></div>
                            <small class="text-muted">Siswa</small>
                        </div>
                        <div class="text-center">
                            <div class="fs-5 fw-bold text-info"><?= $cls['jumlah_jadwal'] ?></div>
                            <small class="text-muted">Jadwal</small>
                        </div>
                    </div>
                    <small class="text-muted">
                        <i class="bi bi-calendar-check me-1"></i>Bergabung: <?= formatTanggal($cls['tanggal_gabung'], 'short') ?>
                    </small>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="?action=view&id=<?= $cls['id'] ?>" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-eye me-1"></i> Lihat Detail
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <?php elseif ($action === 'view' && $classDetail): ?>
    
    <div class="top-navbar">
        <div>
            <h1 class="page-title"><?= htmlspecialchars($classDetail['nama']) ?></h1>
            <p class="text-muted mb-0">
                <span class="badge bg-primary"><?= $classDetail['kode'] ?></span>
                <span class="badge bg-info"><?= $classDetail['program'] ?? '-' ?></span>
            </p>
        </div>
        <a href="<?= BASE_URL ?>/siswa/classes.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row g-4">
        <!-- Class Info -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Info Kelas</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted">Kode</td>
                            <td class="fw-semibold"><?= $classDetail['kode'] ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Mata Pelajaran</td>
                            <td class="fw-semibold"><?= htmlspecialchars($classDetail['mapel'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Program</td>
                            <td class="fw-semibold"><?= htmlspecialchars($classDetail['program'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tingkat</td>
                            <td><span class="badge bg-info"><?= $classDetail['tingkat'] ?? '-' ?></span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Ruangan</td>
                            <td class="fw-semibold"><?= htmlspecialchars($classDetail['ruangan'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Jumlah Siswa</td>
                            <td class="fw-semibold"><?= $totalStudents ?> siswa</td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Tutor Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-person-badge me-2"></i>Tutor</h6>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-person-circle text-primary" style="font-size: 4rem;"></i>
                    </div>
                    <h5 class="mb-1"><?= htmlspecialchars($classDetail['tutor_nama'] ?? '-') ?></h5>
                    <?php if ($classDetail['tutor_telp']): ?>
                    <p class="text-muted mb-0"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($classDetail['tutor_telp']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Schedules -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-calendar-week me-2"></i>Jadwal</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($classSchedules)): ?>
                    <p class="text-muted text-center mb-0">Belum ada jadwal</p>
                    <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($classSchedules as $sch): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <strong><?= $sch['hari'] ?></strong>
                            <span class="badge bg-primary"><?= formatJam($sch['jam_mulai']) ?> - <?= formatJam($sch['jam_selesai']) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- My Grades -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Nilai Saya</h5>
                    <a href="<?= BASE_URL ?>/siswa/grades.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($myGrades)): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-trophy"></i>
                        <p>Belum ada nilai</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Judul</th>
                                    <th>Nilai</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myGrades as $g): ?>
                                <tr>
                                    <td><?= formatTanggal($g['tanggal'], 'short') ?></td>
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
                    
                    <!-- Grade Summary -->
                    <?php 
                    $totalNilai = array_sum(array_column($myGrades, 'nilai'));
                    $avgNilai = count($myGrades) > 0 ? round($totalNilai / count($myGrades), 1) : 0;
                    ?>
                    <div class="p-3 bg-light">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="fs-4 fw-bold text-primary"><?= count($myGrades) ?></div>
                                <small class="text-muted">Total Nilai</small>
                            </div>
                            <div class="col-4">
                                <div class="fs-4 fw-bold <?= $avgNilai >= 75 ? 'text-success' : 'text-warning' ?>"><?= $avgNilai ?></div>
                                <small class="text-muted">Rata-rata</small>
                            </div>
                            <div class="col-4">
                                <div class="fs-4 fw-bold text-info"><?= count($myGrades) > 0 ? max(array_column($myGrades, 'nilai')) : 0 ?></div>
                                <small class="text-muted">Tertinggi</small>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <div class="alert alert-danger">Kelas tidak ditemukan atau Anda tidak memiliki akses.</div>
    <a href="<?= BASE_URL ?>/siswa/classes.php" class="btn btn-primary">Kembali</a>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>