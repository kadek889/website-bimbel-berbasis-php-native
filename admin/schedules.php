<?php
/**
 * Schedules Management - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Jadwal Bimbingan';

// Get classes for dropdown
$classes = getRows("
    SELECT c.id, c.nama, c.kode, u.name as tutor_nama 
    FROM classes c 
    LEFT JOIN tutors t ON c.tutor_id = t.id 
    LEFT JOIN users u ON t.user_id = u.id 
    WHERE c.status = 'aktif' 
    ORDER BY c.nama
");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $class_id = intval($_POST['class_id']);
        $hari = escape($_POST['hari']);
        $jam_mulai = escape($_POST['jam_mulai']);
        $jam_selesai = escape($_POST['jam_selesai']);
        
        // Check for conflict
        $conflict = getRow("
            SELECT id FROM schedules 
            WHERE class_id = $class_id AND hari = '$hari' AND status = 'aktif'
            AND (
                (jam_mulai <= '$jam_mulai' AND jam_selesai > '$jam_mulai')
                OR (jam_mulai < '$jam_selesai' AND jam_selesai >= '$jam_selesai')
                OR (jam_mulai >= '$jam_mulai' AND jam_selesai <= '$jam_selesai')
            )
        ");
        
        if ($conflict) {
            setFlash('error', 'Jadwal bentrok dengan jadwal yang sudah ada!');
        } else {
            if (query("INSERT INTO schedules (class_id, hari, jam_mulai, jam_selesai) VALUES ($class_id, '$hari', '$jam_mulai', '$jam_selesai')")) {
                setFlash('success', 'Jadwal berhasil ditambahkan!');
            } else {
                setFlash('error', 'Gagal menambahkan jadwal!');
            }
        }
        redirect(BASE_URL . '/admin/schedules.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $class_id = intval($_POST['class_id']);
        $hari = escape($_POST['hari']);
        $jam_mulai = escape($_POST['jam_mulai']);
        $jam_selesai = escape($_POST['jam_selesai']);
        $status = escape($_POST['status']);
        
        if (query("UPDATE schedules SET class_id = $class_id, hari = '$hari', jam_mulai = '$jam_mulai', jam_selesai = '$jam_selesai', status = '$status' WHERE id = $id")) {
            setFlash('success', 'Jadwal berhasil diupdate!');
        } else {
            setFlash('error', 'Gagal mengupdate jadwal!');
        }
        redirect(BASE_URL . '/admin/schedules.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        if (query("DELETE FROM schedules WHERE id = $id")) {
            setFlash('success', 'Jadwal berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus jadwal!');
        }
        redirect(BASE_URL . '/admin/schedules.php');
    }
}

// Get all schedules
$schedules = getRows("
    SELECT s.*, c.nama as kelas_nama, c.kode as kelas_kode, c.ruangan,
           sub.nama as subject_nama, u.name as tutor_nama
    FROM schedules s
    JOIN classes c ON s.class_id = c.id
    LEFT JOIN subjects sub ON c.subject_id = sub.id
    LEFT JOIN tutors t ON c.tutor_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    ORDER BY FIELD(s.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), s.jam_mulai
");

// Group by day
$schedulesByDay = [];
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
foreach ($days as $day) {
    $schedulesByDay[$day] = [];
}
foreach ($schedules as $sch) {
    $schedulesByDay[$sch['hari']][] = $sch;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Jadwal Bimbingan</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Jadwal</li>
                </ol>
            </nav>
        </div>
        <div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal
            </button>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Schedule Grid -->
    <div class="row">
        <?php foreach ($days as $day): ?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="mb-0">
                        <span class="schedule-badge <?= strtolower($day) ?>"><?= $day ?></span>
                    </h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($schedulesByDay[$day])): ?>
                        <div class="p-3 text-center text-muted">
                            <small>Tidak ada jadwal</small>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($schedulesByDay[$day] as $sch): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($sch['kelas_nama']) ?></div>
                                        <small class="text-muted">
                                            <i class="bi bi-clock me-1"></i><?= formatJam($sch['jam_mulai']) ?> - <?= formatJam($sch['jam_selesai']) ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <i class="bi bi-person me-1"></i><?= htmlspecialchars($sch['tutor_nama'] ?? '-') ?>
                                        </small>
                                        <?php if ($sch['ruangan']): ?>
                                        <br><small class="text-muted">
                                            <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($sch['ruangan']) ?>
                                        </small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light" data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button class="dropdown-item" data-bs-toggle="modal" 
                                                        data-bs-target="#editModal<?= $sch['id'] ?>">
                                                    <i class="bi bi-pencil me-2"></i>Edit
                                                </button>
                                            </li>
                                            <li>
                                                <form method="POST" onsubmit="return confirmDelete('Hapus jadwal ini?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= $sch['id'] ?>">
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="bi bi-trash me-2"></i>Hapus
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?= $sch['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Jadwal</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="edit">
                                                    <input type="hidden" name="id" value="<?= $sch['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Kelas <span class="text-danger">*</span></label>
                                                        <select class="form-select" name="class_id" required>
                                                            <?php foreach ($classes as $c): ?>
                                                            <option value="<?= $c['id'] ?>" <?= $sch['class_id'] == $c['id'] ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($c['nama']) ?> (<?= htmlspecialchars($c['tutor_nama'] ?? 'No Tutor') ?>)
                                                            </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Hari <span class="text-danger">*</span></label>
                                                        <select class="form-select" name="hari" required>
                                                            <?php foreach ($days as $d): ?>
                                                            <option value="<?= $d ?>" <?= $sch['hari'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6 mb-3">
                                                            <label class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                                                            <input type="time" class="form-control" name="jam_mulai" value="<?= $sch['jam_mulai'] ?>" required>
                                                        </div>
                                                        <div class="col-6 mb-3">
                                                            <label class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                                                            <input type="time" class="form-control" name="jam_selesai" value="<?= $sch['jam_selesai'] ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Status</label>
                                                        <select class="form-select" name="status">
                                                            <option value="aktif" <?= $sch['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                                            <option value="nonaktif" <?= $sch['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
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
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Jadwal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Kelas <span class="text-danger">*</span></label>
                        <select class="form-select" name="class_id" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['id'] ?>">
                                <?= htmlspecialchars($c['nama']) ?> (<?= htmlspecialchars($c['tutor_nama'] ?? 'No Tutor') ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Hari <span class="text-danger">*</span></label>
                        <select class="form-select" name="hari" required>
                            <option value="">-- Pilih Hari --</option>
                            <?php foreach ($days as $d): ?>
                            <option value="<?= $d ?>"><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" name="jam_mulai" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" name="jam_selesai" required>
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
