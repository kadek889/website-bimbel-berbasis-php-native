<?php
/**
 * Grades Input - Tutor
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('tutor');

$pageTitle = 'Input Nilai';

// Get tutor data
$tutor = getRow("SELECT t.* FROM tutors t JOIN users u ON t.user_id = u.id WHERE u.id = " . $_SESSION['user_id']);
$tutorId = $tutor['id'] ?? 0;

// Get tutor's classes
$myClasses = getRows("
    SELECT c.*, sub.nama as subject_nama
    FROM classes c
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    WHERE c.tutor_id = $tutorId AND c.status = 'aktif'
    ORDER BY c.nama
");

$selectedClass = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$action = $_GET['action'] ?? 'list';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add_grade') {
        $class_id = intval($_POST['class_id']);
        $jenis = escape($_POST['jenis']);
        $judul = escape($_POST['judul']);
        $tanggal = escape($_POST['tanggal']);
        $nilai_max = floatval($_POST['nilai_max']) ?: 100;
        $grades = $_POST['nilai'] ?? [];
        $catatans = $_POST['catatan'] ?? [];
        
        $success = true;
        foreach ($grades as $student_id => $nilai) {
            $student_id = intval($student_id);
            $nilai = floatval($nilai);
            $catatan = escape($catatans[$student_id] ?? '');
            
            $sql = "INSERT INTO grades (class_id, student_id, jenis, judul, nilai, nilai_max, tanggal, catatan, recorded_by) 
                    VALUES ($class_id, $student_id, '$jenis', '$judul', $nilai, $nilai_max, '$tanggal', '$catatan', " . $_SESSION['user_id'] . ")";
            
            if (!query($sql)) {
                $success = false;
            }
        }
        
        if ($success) {
            setFlash('success', 'Nilai berhasil disimpan!');
        } else {
            setFlash('error', 'Terjadi kesalahan saat menyimpan nilai!');
        }
        redirect(BASE_URL . '/tutor/grades.php?class_id=' . $class_id);
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        $class_id = intval($_POST['class_id']);
        
        if (query("DELETE FROM grades WHERE id = $id")) {
            setFlash('success', 'Nilai berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus nilai!');
        }
        redirect(BASE_URL . '/tutor/grades.php?class_id=' . $class_id);
    }
}

// Get students if class selected
$students = [];
$grades = [];
if ($selectedClass > 0) {
    $students = getRows("
        SELECT s.id, u.name, s.nis
        FROM class_students cs
        JOIN students s ON cs.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE cs.class_id = $selectedClass AND cs.status = 'aktif'
        ORDER BY u.name
    ");
    
    // Get grades for this class
    $grades = getRows("
        SELECT g.*, u.name as student_name
        FROM grades g
        JOIN students s ON g.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE g.class_id = $selectedClass
        ORDER BY g.tanggal DESC, g.judul
    ");
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_tutor.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Input Nilai</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/tutor/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Nilai</li>
                </ol>
            </nav>
        </div>
        <?php if ($selectedClass > 0): ?>
        <div>
            <a href="?class_id=<?= $selectedClass ?>&action=add" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Nilai
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label class="form-label">Pilih Kelas</label>
                    <select class="form-select" name="class_id" onchange="this.form.submit()">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($myClasses as $class): ?>
                        <option value="<?= $class['id'] ?>" <?= $selectedClass == $class['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['nama']) ?> - <?= htmlspecialchars($class['subject_nama'] ?? '') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php if ($selectedClass > 0 && $action === 'add'): ?>
    <!-- Add Grade Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-plus-lg me-2"></i>Tambah Nilai Baru</h5>
        </div>
        <div class="card-body">
            <?php if (empty($students)): ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <p>Tidak ada siswa di kelas ini</p>
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="add_grade">
                    <input type="hidden" name="class_id" value="<?= $selectedClass ?>">
                    
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <label class="form-label">Jenis <span class="text-danger">*</span></label>
                            <select class="form-select" name="jenis" required>
                                <option value="tugas">Tugas</option>
                                <option value="quiz">Quiz</option>
                                <option value="uts">UTS</option>
                                <option value="uas">UAS</option>
                                <option value="praktik">Praktik</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Judul <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="judul" required placeholder="Contoh: Quiz Bab 1">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" class="form-control" name="tanggal" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Nilai Maksimal</label>
                            <input type="number" class="form-control" name="nilai_max" value="100">
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">NIS</th>
                                    <th width="30%">Nama Siswa</th>
                                    <th width="20%">Nilai</th>
                                    <th width="30%">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($students as $student): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($student['nis'] ?? '-') ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($student['name']) ?></td>
                                    <td>
                                        <input type="number" class="form-control" name="nilai[<?= $student['id'] ?>]" 
                                               min="0" max="100" step="0.01" placeholder="0-100">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="catatan[<?= $student['id'] ?>]" 
                                               placeholder="Opsional">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Nilai
                        </button>
                        <a href="?class_id=<?= $selectedClass ?>" class="btn btn-secondary">
                            <i class="bi bi-x-lg me-1"></i> Batal
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <?php elseif ($selectedClass > 0): ?>
    <!-- Grades List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Daftar Nilai</h5>
        </div>
        <div class="card-body">
            <?php if (empty($grades)): ?>
                <div class="empty-state">
                    <i class="bi bi-trophy"></i>
                    <p>Belum ada data nilai</p>
                    <a href="?class_id=<?= $selectedClass ?>&action=add" class="btn btn-primary">Tambah Nilai</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table" id="gradesTable">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Judul</th>
                                <th>Siswa</th>
                                <th>Nilai</th>
                                <th>Catatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grades as $grade): ?>
                            <tr>
                                <td><?= formatTanggal($grade['tanggal'], 'short') ?></td>
                                <td><span class="badge bg-secondary"><?= ucfirst($grade['jenis']) ?></span></td>
                                <td><?= htmlspecialchars($grade['judul']) ?></td>
                                <td><?= htmlspecialchars($grade['student_name']) ?></td>
                                <td>
                                    <span class="fw-semibold"><?= $grade['nilai'] ?></span>
                                    <small class="text-muted">/ <?= $grade['nilai_max'] ?></small>
                                </td>
                                <td><?= htmlspecialchars($grade['catatan'] ?? '-') ?></td>
                                <td>
                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus nilai ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $grade['id'] ?>">
                                        <input type="hidden" name="class_id" value="<?= $selectedClass ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-hand-index"></i>
                <p>Pilih kelas terlebih dahulu untuk melihat atau input nilai</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
