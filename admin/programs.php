<?php
/**
 * Programs Management - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Program Bimbel';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $kode = escape($_POST['kode']);
        $nama = escape($_POST['nama']);
        $deskripsi = escape($_POST['deskripsi']);
        $tingkat = escape($_POST['tingkat']);
        $durasi = intval($_POST['durasi']) ?: 60;
        $biaya = floatval($_POST['biaya']) ?: 0;
        
        $existing = getRow("SELECT id FROM programs WHERE kode = '$kode'");
        if ($existing) {
            setFlash('error', 'Kode program sudah digunakan!');
        } else {
            if (query("INSERT INTO programs (kode, nama, deskripsi, tingkat, durasi, biaya) VALUES ('$kode', '$nama', '$deskripsi', '$tingkat', $durasi, $biaya)")) {
                setFlash('success', 'Program berhasil ditambahkan!');
            } else {
                setFlash('error', 'Gagal menambahkan program!');
            }
        }
        redirect(BASE_URL . '/admin/programs.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $kode = escape($_POST['kode']);
        $nama = escape($_POST['nama']);
        $deskripsi = escape($_POST['deskripsi']);
        $tingkat = escape($_POST['tingkat']);
        $durasi = intval($_POST['durasi']) ?: 60;
        $biaya = floatval($_POST['biaya']) ?: 0;
        $status = escape($_POST['status']);
        
        $existing = getRow("SELECT id FROM programs WHERE kode = '$kode' AND id != $id");
        if ($existing) {
            setFlash('error', 'Kode program sudah digunakan!');
        } else {
            if (query("UPDATE programs SET kode = '$kode', nama = '$nama', deskripsi = '$deskripsi', tingkat = '$tingkat', durasi = $durasi, biaya = $biaya, status = '$status' WHERE id = $id")) {
                setFlash('success', 'Program berhasil diupdate!');
            } else {
                setFlash('error', 'Gagal mengupdate program!');
            }
        }
        redirect(BASE_URL . '/admin/programs.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        if (query("DELETE FROM programs WHERE id = $id")) {
            setFlash('success', 'Program berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus program!');
        }
        redirect(BASE_URL . '/admin/programs.php');
    }
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = getRow("SELECT * FROM programs WHERE id = $id");
}

// Get all programs
$programs = getRows("SELECT * FROM programs ORDER BY nama");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Program Bimbel</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Program</li>
                </ol>
            </nav>
        </div>
        <div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Program
            </button>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Programs List -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Program</th>
                            <th>Tingkat</th>
                            <th>Durasi</th>
                            <th>Biaya</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($programs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">Tidak ada data program</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($programs as $program): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= htmlspecialchars($program['kode']) ?></span></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($program['nama']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($program['deskripsi'] ?? '') ?></small>
                            </td>
                            <td><?= htmlspecialchars($program['tingkat'] ?? '-') ?></td>
                            <td><?= $program['durasi'] ?> menit</td>
                            <td><?= formatRupiah($program['biaya']) ?></td>
                            <td>
                                <span class="badge bg-<?= $program['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($program['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" 
                                            data-bs-target="#editModal<?= $program['id'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus program ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $program['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?= $program['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Program</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="edit">
                                                    <input type="hidden" name="id" value="<?= $program['id'] ?>">
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">Kode <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" name="kode" value="<?= htmlspecialchars($program['kode']) ?>" required>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">Tingkat</label>
                                                            <select class="form-select" name="tingkat">
                                                                <option value="">-- Pilih --</option>
                                                                <option value="SD" <?= $program['tingkat'] === 'SD' ? 'selected' : '' ?>>SD</option>
                                                                <option value="SMP" <?= $program['tingkat'] === 'SMP' ? 'selected' : '' ?>>SMP</option>
                                                                <option value="SMA" <?= $program['tingkat'] === 'SMA' ? 'selected' : '' ?>>SMA</option>
                                                                <option value="Umum" <?= $program['tingkat'] === 'Umum' ? 'selected' : '' ?>>Umum</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($program['nama']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Deskripsi</label>
                                                        <textarea class="form-control" name="deskripsi" rows="2"><?= htmlspecialchars($program['deskripsi'] ?? '') ?></textarea>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-4 mb-3">
                                                            <label class="form-label">Durasi (menit)</label>
                                                            <input type="number" class="form-control" name="durasi" value="<?= $program['durasi'] ?>">
                                                        </div>
                                                        <div class="col-md-4 mb-3">
                                                            <label class="form-label">Biaya</label>
                                                            <input type="number" class="form-control" name="biaya" value="<?= $program['biaya'] ?>">
                                                        </div>
                                                        <div class="col-md-4 mb-3">
                                                            <label class="form-label">Status</label>
                                                            <select class="form-select" name="status">
                                                                <option value="aktif" <?= $program['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                                                <option value="nonaktif" <?= $program['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                                            </select>
                                                        </div>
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
                    <h5 class="modal-title">Tambah Program</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kode <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="kode" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tingkat</label>
                            <select class="form-select" name="tingkat">
                                <option value="">-- Pilih --</option>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                                <option value="Umum">Umum</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Durasi (menit)</label>
                            <input type="number" class="form-control" name="durasi" value="60">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Biaya</label>
                            <input type="number" class="form-control" name="biaya" value="0">
                        </div>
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
