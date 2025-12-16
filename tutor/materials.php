<?php
/**
 * Materi Pembelajaran - Tutor
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('tutor');

$pageTitle = 'Materi Pembelajaran';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get tutor ID
$userId = $_SESSION['user_id'];
$tutor = getRow("SELECT t.id FROM tutors t WHERE t.user_id = $userId");
$tutorId = $tutor['id'] ?? 0;

// Get classes for this tutor
$myClasses = getRows("
    SELECT c.id, c.kode, c.nama, s.nama as mapel
    FROM classes c
    LEFT JOIN subjects s ON c.subject_id = s.id
    WHERE c.tutor_id = $tutorId AND c.status = 'aktif'
    ORDER BY c.nama
");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $class_id = intval($_POST['class_id']);
        $judul = escape($_POST['judul']);
        $deskripsi = escape($_POST['deskripsi']);
        $file_type = escape($_POST['file_type']);
        $file_path = null;
        
        // Verify class belongs to tutor
        $classCheck = getRow("SELECT id FROM classes WHERE id = $class_id AND tutor_id = $tutorId");
        if (!$classCheck) {
            setFlash('error', 'Kelas tidak valid!');
            redirect(BASE_URL . '/tutor/materials.php');
        }
        
        // Handle file upload
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/uploads/materi/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['file']['name']);
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadPath)) {
                $file_path = $fileName;
                $file_type = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
            }
        } elseif (!empty($_POST['link_url'])) {
            $file_path = escape($_POST['link_url']);
            $file_type = 'link';
        }
        
        $sql = "INSERT INTO materials (class_id, judul, deskripsi, file_path, file_type, uploaded_by) 
                VALUES ($class_id, '$judul', '$deskripsi', " . ($file_path ? "'$file_path'" : "NULL") . ", '$file_type', $userId)";
        
        if (query($sql)) {
            setFlash('success', 'Materi berhasil ditambahkan!');
        } else {
            setFlash('error', 'Gagal menambahkan materi!');
        }
        redirect(BASE_URL . '/tutor/materials.php');
    }
    
    if ($postAction === 'delete') {
        $matId = intval($_POST['id']);
        // Verify material belongs to tutor's class
        $mat = getRow("
            SELECT m.* FROM materials m
            JOIN classes c ON m.class_id = c.id
            WHERE m.id = $matId AND c.tutor_id = $tutorId
        ");
        
        if ($mat) {
            // Delete file if exists
            if ($mat['file_path'] && $mat['file_type'] !== 'link') {
                $filePath = __DIR__ . '/../assets/uploads/materi/' . $mat['file_path'];
                if (file_exists($filePath)) unlink($filePath);
            }
            query("DELETE FROM materials WHERE id = $matId");
            setFlash('success', 'Materi berhasil dihapus!');
        }
        redirect(BASE_URL . '/tutor/materials.php');
    }
}

// Filter by class
$filterClass = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

// Get materials
$whereClause = "WHERE c.tutor_id = $tutorId";
if ($filterClass > 0) {
    $whereClause .= " AND m.class_id = $filterClass";
}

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
require_once __DIR__ . '/../includes/sidebar_tutor.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Materi Pembelajaran</h1>
            <p class="text-muted mb-0">Kelola materi untuk kelas Anda</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMaterialModal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Materi
        </button>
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
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMaterialModal">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Materi
                </button>
            </div>
        </div>
    </div>
    <?php else: ?>
    
    <div class="row g-4">
        <?php foreach ($materials as $mat): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-start">
                    <div>
                        <span class="badge bg-primary"><?= $mat['kelas_kode'] ?></span>
                        <span class="badge bg-info"><?= htmlspecialchars($mat['mapel'] ?? '-') ?></span>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light" data-bs-toggle="dropdown">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($mat['file_path']): ?>
                            <?php if ($mat['file_type'] === 'link'): ?>
                            <li><a class="dropdown-item" href="<?= htmlspecialchars($mat['file_path']) ?>" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Buka Link</a></li>
                            <?php else: ?>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/assets/uploads/materi/<?= $mat['file_path'] ?>" download><i class="bi bi-download me-2"></i>Download</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li>
                                <form method="POST" onsubmit="return confirmDelete('Hapus materi ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $mat['id'] ?>">
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Hapus</button>
                                </form>
                            </li>
                        </ul>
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

<!-- Add Material Modal -->
<div class="modal fade" id="addMaterialModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Tambah Materi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select name="class_id" class="form-select" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($myClasses as $cls): ?>
                                <option value="<?= $cls['id'] ?>"><?= $cls['kode'] ?> - <?= $cls['nama'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Judul <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Jenis Materi</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="material_type" id="typeFile" value="file" checked>
                                <label class="btn btn-outline-primary" for="typeFile"><i class="bi bi-file-earmark me-1"></i> Upload File</label>
                                <input type="radio" class="btn-check" name="material_type" id="typeLink" value="link">
                                <label class="btn btn-outline-primary" for="typeLink"><i class="bi bi-link-45deg me-1"></i> Link URL</label>
                            </div>
                        </div>
                        <div class="col-12" id="fileInput">
                            <label class="form-label">Upload File</label>
                            <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.mp4,.zip,.rar">
                            <small class="text-muted">Format: PDF, Word, PPT, Excel, Gambar, Video, ZIP (Max 10MB)</small>
                        </div>
                        <div class="col-12 d-none" id="linkInput">
                            <label class="form-label">URL Link</label>
                            <input type="url" name="link_url" class="form-control" placeholder="https://...">
                            <small class="text-muted">Contoh: Link Google Drive, YouTube, dll</small>
                        </div>
                        <input type="hidden" name="file_type" id="fileType" value="file">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('input[name="material_type"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        if (this.value === 'link') {
            document.getElementById('fileInput').classList.add('d-none');
            document.getElementById('linkInput').classList.remove('d-none');
            document.getElementById('fileType').value = 'link';
        } else {
            document.getElementById('fileInput').classList.remove('d-none');
            document.getElementById('linkInput').classList.add('d-none');
            document.getElementById('fileType').value = 'file';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>