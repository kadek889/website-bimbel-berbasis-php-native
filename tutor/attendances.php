<?php
/**
 * Attendance Input - Tutor
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('tutor');

$pageTitle = 'Input Absensi';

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
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = intval($_POST['class_id']);
    $tanggal = escape($_POST['tanggal']);
    $attendances = $_POST['attendance'] ?? [];
    $keterangans = $_POST['keterangan'] ?? [];
    
    $success = true;
    foreach ($attendances as $student_id => $status) {
        $student_id = intval($student_id);
        $status = escape($status);
        $keterangan = escape($keterangans[$student_id] ?? '');
        
        // Check if attendance exists
        $existing = getRow("SELECT id FROM attendances WHERE class_id = $class_id AND student_id = $student_id AND tanggal = '$tanggal'");
        
        if ($existing) {
            // Update
            $sql = "UPDATE attendances SET status = '$status', keterangan = '$keterangan', recorded_by = " . $_SESSION['user_id'] . " 
                    WHERE id = " . $existing['id'];
        } else {
            // Insert
            $sql = "INSERT INTO attendances (class_id, student_id, tanggal, status, keterangan, recorded_by) 
                    VALUES ($class_id, $student_id, '$tanggal', '$status', '$keterangan', " . $_SESSION['user_id'] . ")";
        }
        
        if (!query($sql)) {
            $success = false;
        }
    }
    
    if ($success) {
        setFlash('success', 'Absensi berhasil disimpan!');
    } else {
        setFlash('error', 'Terjadi kesalahan saat menyimpan absensi!');
    }
    redirect(BASE_URL . '/tutor/attendances.php?class_id=' . $class_id . '&date=' . $tanggal);
}

// Get students and existing attendance if class selected
$students = [];
$existingAttendance = [];
if ($selectedClass > 0) {
    $students = getRows("
        SELECT s.id, u.name, s.nis
        FROM class_students cs
        JOIN students s ON cs.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE cs.class_id = $selectedClass AND cs.status = 'aktif'
        ORDER BY u.name
    ");
    
    // Get existing attendance for this date
    $existingRows = getRows("
        SELECT student_id, status, keterangan 
        FROM attendances 
        WHERE class_id = $selectedClass AND tanggal = '$selectedDate'
    ");
    foreach ($existingRows as $row) {
        $existingAttendance[$row['student_id']] = $row;
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_tutor.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Input Absensi</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/tutor/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Absensi</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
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
                    <label class="form-label">Tanggal</label>
                    <input type="date" class="form-control" name="date" value="<?= $selectedDate ?>" onchange="this.form.submit()">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php if ($selectedClass > 0): ?>
    <!-- Attendance Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-clipboard-check me-2"></i>
                Absensi Tanggal <?= formatTanggal($selectedDate) ?>
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($students)): ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <p>Tidak ada siswa di kelas ini</p>
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="class_id" value="<?= $selectedClass ?>">
                    <input type="hidden" name="tanggal" value="<?= $selectedDate ?>">
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">NIS</th>
                                    <th width="25%">Nama Siswa</th>
                                    <th width="30%">Status Kehadiran</th>
                                    <th width="25%">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($students as $student): 
                                    $existing = $existingAttendance[$student['id']] ?? null;
                                    $currentStatus = $existing['status'] ?? '';
                                    $currentKeterangan = $existing['keterangan'] ?? '';
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($student['nis'] ?? '-') ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($student['name']) ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <input type="radio" class="btn-check" name="attendance[<?= $student['id'] ?>]" 
                                                   value="hadir" id="hadir<?= $student['id'] ?>" <?= $currentStatus === 'hadir' ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-success btn-sm" for="hadir<?= $student['id'] ?>">Hadir</label>
                                            
                                            <input type="radio" class="btn-check" name="attendance[<?= $student['id'] ?>]" 
                                                   value="izin" id="izin<?= $student['id'] ?>" <?= $currentStatus === 'izin' ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-warning btn-sm" for="izin<?= $student['id'] ?>">Izin</label>
                                            
                                            <input type="radio" class="btn-check" name="attendance[<?= $student['id'] ?>]" 
                                                   value="sakit" id="sakit<?= $student['id'] ?>" <?= $currentStatus === 'sakit' ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-info btn-sm" for="sakit<?= $student['id'] ?>">Sakit</label>
                                            
                                            <input type="radio" class="btn-check" name="attendance[<?= $student['id'] ?>]" 
                                                   value="alpha" id="alpha<?= $student['id'] ?>" <?= $currentStatus === 'alpha' ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-danger btn-sm" for="alpha<?= $student['id'] ?>">Alpha</label>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" 
                                               name="keterangan[<?= $student['id'] ?>]" 
                                               value="<?= htmlspecialchars($currentKeterangan) ?>"
                                               placeholder="Opsional">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Absensi
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="setAllHadir()">
                            <i class="bi bi-check-all me-1"></i> Set Semua Hadir
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-hand-index"></i>
                <p>Pilih kelas terlebih dahulu untuk input absensi</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function setAllHadir() {
    document.querySelectorAll('input[value="hadir"]').forEach(function(radio) {
        radio.checked = true;
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
