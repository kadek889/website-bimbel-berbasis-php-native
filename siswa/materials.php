<?php
/**
 * Materi Pembelajaran - Siswa
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('siswa');

$pageTitle = 'Materi Pembelajaran';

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

$myClassIds = array_column($myClasses, 'id');

// Filter by class
$filterClass = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

// Build where clause
$whereClause = "WHERE c.id IN (" . (empty($myClassIds) ? '0' : implode(',', $myClassIds)) . ")";
if ($filterClass > 0 && in_array($filterClass, $myClassIds)) {
    $whereClause .= " AND m.class_id = $filterClass";
}

// Get materials
$materials = getRows("
    SELECT m.*, c.nama as kelas_nama, c.kode as kelas_kode, s.nama as mapel, u.name as uploader
    FROM materials m
    JOIN classes c ON m.class_id = c.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    LEFT JOIN users u ON m.uploaded_by = u.id
    $whereClause
    ORDER BY m.created_at DESC
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_siswa.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Materi Pembelajaran</h1>
            <p class="text-muted mb-0">Materi dari kelas yang Anda ikuti</p>
        </div>
        <div>
            <span class="badge bg-primary fs-6"><?= count($materials) ?> Materi</span>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="form-label mb-0">Filter Kelas:</label>
                </div>
                <div class="col-auto">
                    <select name="class_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($myClasses as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= $filterClass == $cls['id'] ? 'selected' : '' ?>>
                            <?= $cls['kode'] ?> - <?= $cls['nama'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($filterClass): ?>
                <div class="col-auto">
                    <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <?php if (empty($materials)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="bi bi-folder-x"></i>
                <p>Belum ada materi pembelajaran</p>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <div class="row g-4">
        <?php foreach ($materials as $mat): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-primary"><?= $mat['kelas_kode'] ?></span>
                        <span class="badge bg-info"><?= htmlspecialchars($mat['mapel'] ?? '-') ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded bg-light p-3">
                            <?php 
                            $iconClass = 'bi-file-earmark';
                            if ($mat['file_type'] === 'pdf') $iconClass = 'bi-file-earmark-pdf text-danger';
                            elseif ($mat['file_type'] === 'link') $iconClass = 'bi-link-45deg text-primary';
                            elseif (in_array($mat['file_type'], ['doc', 'docx'])) $iconClass = 'bi-file-earmark-word text-primary';
                            elseif (in_array($mat['file_type'], ['ppt', 'pptx'])) $iconClass = 'bi-file-earmark-ppt text-warning';
                            elseif (in_array($mat['file_type'], ['xls', 'xlsx'])) $iconClass = 'bi-file-earmark-excel text-success';
                            elseif (in_array($mat['file_type'], ['jpg', 'jpeg', 'png', 'gif'])) $iconClass = 'bi-file-earmark-image text-info';
                            elseif (in_array($mat['file_type'], ['mp4', 'avi', 'mov'])) $iconClass = 'bi-file-earmark-play text-danger';
                            ?>
                            <i class="bi <?= $iconClass ?> fs-2"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="card-title mb-1"><?= htmlspecialchars($mat['judul']) ?></h6>
                            <p class="text-muted small mb-2"><?= htmlspecialchars($mat['kelas_nama']) ?></p>
                            <?php if ($mat['deskripsi']): ?>
                            <p class="card-text small"><?= nl2br(htmlspecialchars(substr($mat['deskripsi'], 0, 100))) ?><?= strlen($mat['deskripsi']) > 100 ? '...' : '' ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            <i class="bi bi-calendar me-1"></i><?= formatTanggal($mat['created_at'], 'short') ?>
                        </small>
                        <?php if ($mat['file_path']): ?>
                        <?php if ($mat['file_type'] === 'link'): ?>
                        <a href="<?= htmlspecialchars($mat['file_path']) ?>" target="_blank" class="btn btn-sm btn-primary">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka
                        </a>
                        <?php else: ?>
                        <a href="<?= BASE_URL ?>/assets/uploads/materi/<?= $mat['file_path'] ?>" download class="btn btn-sm btn-primary">
                            <i class="bi bi-download me-1"></i> Download
                        </a>
                        <?php endif; ?>
                        <?php else: ?>
                        <span class="badge bg-secondary">No File</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>