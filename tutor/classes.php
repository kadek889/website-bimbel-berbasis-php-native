<?php
/**
 * Kelas Saya - Tutor
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('tutor');

$pageTitle = 'Kelas Saya';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get tutor ID
$userId = $_SESSION['user_id'];
$tutor = getRow("SELECT t.id FROM tutors t WHERE t.user_id = $userId");
$tutorId = $tutor['id'] ?? 0;

// Get class detail if viewing
$classDetail = null;
$classStudents = [];
$classSchedules = [];
$classGrades = [];

if ($action === 'view' && $id > 0) {
    $classDetail = getRow("
        SELECT c.*, s.nama as mapel, p.nama as program, p.tingkat
        FROM classes c
        LEFT JOIN subjects s ON c.subject_id = s.id
        LEFT JOIN programs p ON c.program_id = p.id
        WHERE c.id = $id AND c.tutor_id = $tutorId
    ");
    
    if ($classDetail) {
        // Get students in class
        $classStudents = getRows("
            SELECT cs.*, st.nis, u.name, u.email, u.foto, st.no_telp, st.asal_sekolah, st.kelas_sekolah
            FROM class_students cs
            JOIN students st ON cs.student_id = st.id
            JOIN users u ON st.user_id = u.id
            WHERE cs.class_id = $id AND cs.status = 'aktif'
            ORDER BY u.name
        ");
        
        // Get schedules
        $classSchedules = getRows("
            SELECT * FROM schedules WHERE class_id = $id AND status = 'aktif'
            ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), jam_mulai
        ");
        
        // Get recent grades
        $classGrades = getRows("
            SELECT g.*, u.name as student_name
            FROM grades g
            JOIN students st ON g.student_id = st.id
            JOIN users u ON st.user_id = u.id
            WHERE g.class_id = $id
            ORDER BY g.tanggal DESC, g.created_at DESC
            LIMIT 10
        ");
    }
}

// Get all classes for this tutor
$classes = getRows("
    SELECT c.*, s.nama as mapel, p.nama as program, p.tingkat,
           (SELECT COUNT(*) FROM class_students cs WHERE cs.class_id = c.id AND cs.status = 'aktif') as jumlah_siswa,
           (SELECT COUNT(*) FROM schedules sch WHERE sch.class_id = c.id AND sch.status = 'aktif') as jumlah_jadwal
    FROM classes c
    LEFT JOIN subjects s ON c.subject_id = s.id
    LEFT JOIN programs p ON c.program_id = p.id
    WHERE c.tutor_id = $tutorId
    ORDER BY c.status, c.nama
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_tutor.php';
?>

<div class="main-content">
    <?php if ($action === 'list'): ?>
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Kelas Saya</h1>
            <p class="text-muted mb-0">Daftar kelas yang Anda ampu</p>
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
                <p>Anda belum memiliki kelas yang diampu</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <div class="row g-4">
        <?php foreach ($classes as $cls): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 <?= $cls['status'] !== 'aktif' ? 'opacity-75' : '' ?>">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="badge bg-<?= $cls['tingkat'] === 'SD' ? 'success' : ($cls['tingkat'] === 'SMP' ? 'info' : 'primary') ?>">
                        <?= $cls['tingkat'] ?? 'Umum' ?>
                    </span>
                    <span class="badge bg-<?= $cls['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                        <?= ucfirst($cls['status']) ?>
                    </span>
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($cls['nama']) ?></h5>
                    <p class="text-muted mb-2">
                        <span class="badge bg-light text-dark"><?= $cls['kode'] ?></span>
                    </p>
                    <p class="card-text">
                        <i class="bi bi-book text-primary me-1"></i> <?= htmlspecialchars($cls['mapel'] ?? '-') ?><br>
                        <i class="bi bi-collection text-info me-1"></i> <?= htmlspecialchars($cls['program'] ?? '-') ?><br>
                        <i class="bi bi-geo-alt text-secondary me-1"></i> <?= htmlspecialchars($cls['ruangan'] ?? '-') ?>
                    </p>
                    <div class="d-flex gap-3 mb-3">
                        <div class="text-center">
                            <div class="fs-4 fw-bold text-primary"><?= $cls['jumlah_siswa'] ?></div>
                            <small class="text-muted">Siswa</small>
                        </div>
                        <div class="text-center">
                            <div class="fs-4 fw-bold text-info"><?= $cls['jumlah_jadwal'] ?></div>
                            <small class="text-muted">Jadwal</small>
                        </div>
                        <div class="text-center">
                            <div class="fs-4 fw-bold text-success"><?= $cls['kapasitas'] ?></div>
                            <small class="text-muted">Kapasitas</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="d-flex gap-2">
                        <a href="?action=view&id=<?= $cls['id'] ?>" class="btn btn-primary btn-sm flex-fill">
                            <i class="bi bi-eye me-1"></i> Detail
                        </a>
                        <a href="<?= BASE_URL ?>/tutor/attendances.php?class_id=<?= $cls['id'] ?>" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-clipboard-check"></i>
                        </a>
                        <a href="<?= BASE_URL ?>/tutor/grades.php?class_id=<?= $cls['id'] ?>" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-trophy"></i>
                        </a>
                    </div>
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
        <a href="<?= BASE_URL ?>/tutor/classes.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Class Info -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= count($classStudents) ?></div>
                <div class="stat-label">Total Siswa</div>
                <i class="bi bi-people stat-icon"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card success">
                <div class="stat-value"><?= $classDetail['kapasitas'] ?></div>
                <div class="stat-label">Kapasitas</div>
                <i class="bi bi-person-check stat-icon"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card info">
                <div class="stat-value"><?= count($classSchedules) ?></div>
                <div class="stat-label">Jadwal/Minggu</div>
                <i class="bi bi-calendar-week stat-icon"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= count($classGrades) ?></div>
                <div class="stat-label">Nilai Terbaru</div>
                <i class="bi bi-trophy stat-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Students List -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-people me-2"></i>Daftar Siswa</h5>
                    <span class="badge bg-primary"><?= count($classStudents) ?> siswa</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($classStudents)): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-people"></i>
                        <p>Belum ada siswa di kelas ini</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Siswa</th>
                                    <th>NIS</th>
                                    <th>Asal Sekolah</th>
                                    <th>Kelas</th>
                                    <th>No. Telp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($classStudents as $st): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $st['foto'] ?? 'default.png' ?>" 
                                                 class="rounded-circle avatar-sm" alt="">
                                            <div>
                                                <div class="fw-semibold"><?= htmlspecialchars($st['name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($st['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-light text-dark"><?= $st['nis'] ?? '-' ?></span></td>
                                    <td><?= htmlspecialchars($st['asal_sekolah'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($st['kelas_sekolah'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($st['no_telp'] ?? '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Grades -->
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Nilai Terbaru</h5>
                    <a href="<?= BASE_URL ?>/tutor/grades.php?class_id=<?= $id ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i> Input Nilai
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($classGrades)): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-trophy"></i>
                        <p>Belum ada data nilai</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Siswa</th>
                                    <th>Jenis</th>
                                    <th>Judul</th>
                                    <th>Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($classGrades as $g): ?>
                                <tr>
                                    <td><?= formatTanggal($g['tanggal'], 'short') ?></td>
                                    <td><?= htmlspecialchars($g['student_name']) ?></td>
                                    <td><span class="badge bg-secondary"><?= ucfirst($g['jenis']) ?></span></td>
                                    <td><?= htmlspecialchars($g['judul']) ?></td>
                                    <td>
                                        <span class="fw-bold <?= $g['nilai'] >= 75 ? 'text-success' : 'text-danger' ?>">
                                            <?= $g['nilai'] ?>/<?= $g['nilai_max'] ?>
                                        </span>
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
        
        <!-- Sidebar Info -->
        <div class="col-lg-4">
            <!-- Class Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Info Kelas</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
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
                            <td class="text-muted">Status</td>
                            <td><span class="badge bg-<?= $classDetail['status'] === 'aktif' ? 'success' : 'secondary' ?>"><?= ucfirst($classDetail['status']) ?></span></td>
                        </tr>
                    </table>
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
                            <div>
                                <strong><?= $sch['hari'] ?></strong><br>
                                <small class="text-muted"><?= formatJam($sch['jam_mulai']) ?> - <?= formatJam($sch['jam_selesai']) ?></small>
                            </div>
                            <a href="<?= BASE_URL ?>/tutor/attendances.php?class_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-clipboard-check"></i>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <div class="alert alert-danger">Kelas tidak ditemukan atau Anda tidak memiliki akses.</div>
    <a href="<?= BASE_URL ?>/tutor/classes.php" class="btn btn-primary">Kembali</a>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>