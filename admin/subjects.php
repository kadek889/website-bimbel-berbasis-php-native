<?php
/**
 * Subjects Management - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Mata Pelajaran';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $kode = escape($_POST['kode']);
        $nama = escape($_POST['nama']);
        $deskripsi = escape($_POST['deskripsi']);
        
        $existing = getRow("SELECT id FROM subjects WHERE kode = '$kode'");
        if ($existing) {
            setFlash('error', 'Kode mata pelajaran sudah digunakan!');
        } else {
            if (query("INSERT INTO subjects (kode, nama, deskripsi) VALUES ('$kode', '$nama', '$deskripsi')")) {
                setFlash('success', 'Mata pelajaran berhasil ditambahkan!');
            } else {
                setFlash('error', 'Gagal menambahkan mata pelajaran!');
            }
        }
        redirect(BASE_URL . '/admin/subjects.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $kode = escape($_POST['kode']);
        $nama = escape($_POST['nama']);
        $deskripsi = escape($_POST['deskripsi']);
        $status = escape($_POST['status']);
        
        $existing = getRow("SELECT id FROM subjects WHERE kode = '$kode' AND id != $id");
        if ($existing) {
            setFlash('error', 'Kode mata pelajaran sudah digunakan!');
        } else {
            if (query("UPDATE subjects SET kode = '$kode', nama = '$nama', deskripsi = '$deskripsi', status = '$status' WHERE id = $id")) {
                setFlash('success', 'Mata pelajaran berhasil diupdate!');
            } else {
                setFlash('error', 'Gagal mengupdate mata pelajaran!');
            }
        }
        redirect(BASE_URL . '/admin/subjects.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        if (query("DELETE FROM subjects WHERE id = $id")) {
            setFlash('success', 'Mata pelajaran berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus mata pelajaran!');
        }
        redirect(BASE_URL . '/admin/subjects.php');
    }
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = getRow("SELECT * FROM subjects WHERE id = $id");
    if (!$editData) {
        setFlash('error', 'Mata pelajaran tidak ditemukan!');
        redirect(BASE_URL . '/admin/subjects.php');
    }
}

// Get all subjects
$subjects = getRows("SELECT * FROM subjects ORDER BY nama");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Mata Pelajaran</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Mata Pelajaran</li>
                </ol>
            </nav>
        </div>
        <div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Mapel
            </button>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Subjects List -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subjects)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4">
                                <div class="text-muted">Tidak ada data mata pelajaran</div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($subjects as $subject): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= htmlspecialchars($subject['kode']) ?></span></td>
                            <td class="fw-semibold"><?= htmlspecialchars($subject['nama']) ?></td>
                            <td><?= htmlspecialchars($subject['deskripsi'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-<?= $subject['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($subject['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" 
                                            data-bs-target="#editModal<?= $subject['id'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus mata pelajaran ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $subject['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?= $subject['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Mata Pelajaran</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="edit">
                                                    <input type="hidden" name="id" value="<?= $subject['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Kode <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="kode" value="<?= htmlspecialchars($subject['kode']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($subject['nama']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Deskripsi</label>
                                                        <textarea class="form-control" name="deskripsi" rows="2"><?= htmlspecialchars($subject['deskripsi'] ?? '') ?></textarea>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Status</label>
                                                        <select class="form-select" name="status">
                                                            <option value="aktif" <?= $subject['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                                            <option value="nonaktif" <?= $subject['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Update</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Mata Pelajaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Kode <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="kode" required placeholder="Contoh: MTK">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama" required placeholder="Contoh: Matematika">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
