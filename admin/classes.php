<?php
require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Manajemen Kelas';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$programs = getRows("SELECT * FROM programs WHERE status = 'aktif' ORDER BY nama");
$subjects = getRows("SELECT * FROM subjects WHERE status = 'aktif' ORDER BY nama");
$tutors = getRows("SELECT t.id, u.name FROM tutors t JOIN users u ON t.user_id = u.id WHERE u.status = 'aktif' ORDER BY u.name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add' || $postAction === 'edit') {
        $kode = escape($_POST['kode']);
        $nama = escape($_POST['nama']);
        $program_id = intval($_POST['program_id']) ?: 'NULL';
        $subject_id = intval($_POST['subject_id']) ?: 'NULL';
        $tutor_id = intval($_POST['tutor_id']) ?: 'NULL';
        $kapasitas = intval($_POST['kapasitas']) ?: 20;
        $ruangan = escape($_POST['ruangan']);
        
        if ($postAction === 'add') {
            query("INSERT INTO classes (kode, nama, program_id, subject_id, tutor_id, kapasitas, ruangan) VALUES ('$kode', '$nama', $program_id, $subject_id, $tutor_id, $kapasitas, '$ruangan')");
            setFlash('success', 'Kelas berhasil ditambahkan!');
        } else {
            $id = intval($_POST['id']);
            $status = escape($_POST['status']);
            query("UPDATE classes SET kode='$kode', nama='$nama', program_id=$program_id, subject_id=$subject_id, tutor_id=$tutor_id, kapasitas=$kapasitas, ruangan='$ruangan', status='$status' WHERE id=$id");
            setFlash('success', 'Kelas berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/classes.php');
    }
    
    if ($postAction === 'delete') {
        query("DELETE FROM classes WHERE id = " . intval($_POST['id']));
        setFlash('success', 'Kelas berhasil dihapus!');
        redirect(BASE_URL . '/admin/classes.php');
    }
}

$editData = null;
if (($action === 'edit' || $action === 'view') && $id > 0) {
    $editData = getRow("SELECT c.*, p.nama as program_nama, s.nama as subject_nama, u.name as tutor_nama FROM classes c LEFT JOIN programs p ON c.program_id = p.id LEFT JOIN subjects s ON c.subject_id = s.id LEFT JOIN tutors t ON c.tutor_id = t.id LEFT JOIN users u ON t.user_id = u.id WHERE c.id = $id");
}

$classes = getRows("SELECT c.*, p.nama as program_nama, s.nama as subject_nama, u.name as tutor_nama, (SELECT COUNT(*) FROM class_students WHERE class_id = c.id AND status = 'aktif') as jumlah_siswa FROM classes c LEFT JOIN programs p ON c.program_id = p.id LEFT JOIN subjects s ON c.subject_id = s.id LEFT JOIN tutors t ON c.tutor_id = t.id LEFT JOIN users u ON t.user_id = u.id ORDER BY c.nama");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div><h1 class="page-title">Manajemen Kelas</h1></div>
        <a href="?action=add" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Kelas</a>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if ($action === 'list'): ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Kode</th><th>Nama</th><th>Program</th><th>Mapel</th><th>Tutor</th><th>Siswa</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($classes as $c): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $c['kode'] ?></span></td>
                            <td class="fw-semibold"><?= htmlspecialchars($c['nama']) ?></td>
                            <td><?= $c['program_nama'] ?? '-' ?></td>
                            <td><?= $c['subject_nama'] ?? '-' ?></td>
                            <td><?= $c['tutor_nama'] ?? '-' ?></td>
                            <td><span class="badge bg-info"><?= $c['jumlah_siswa'] ?>/<?= $c['kapasitas'] ?></span></td>
                            <td><span class="badge bg-<?= $c['status'] === 'aktif' ? 'success' : 'secondary' ?>"><?= ucfirst($c['status']) ?></span></td>
                            <td>
                                <a href="?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <div class="card">
        <div class="card-header"><h5 class="mb-0"><?= $action === 'add' ? 'Tambah' : 'Edit' ?> Kelas</h5></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="<?= $action ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Kode *</label>
                        <input type="text" class="form-control" name="kode" value="<?= $editData['kode'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Nama *</label>
                        <input type="text" class="form-control" name="nama" value="<?= $editData['nama'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Ruangan</label>
                        <input type="text" class="form-control" name="ruangan" value="<?= $editData['ruangan'] ?? '' ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Program</label>
                        <select class="form-select" name="program_id">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($programs as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($editData['program_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= $p['nama'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Mapel</label>
                        <select class="form-select" name="subject_id">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= ($editData['subject_id'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= $s['nama'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Tutor</label>
                        <select class="form-select" name="tutor_id">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($tutors as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= ($editData['tutor_id'] ?? '') == $t['id'] ? 'selected' : '' ?>><?= $t['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Kapasitas</label>
                        <input type="number" class="form-control" name="kapasitas" value="<?= $editData['kapasitas'] ?? 20 ?>">
                    </div>
                </div>
                <?php if ($editData): ?>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="aktif" <?= $editData['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $editData['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            <option value="selesai" <?= $editData['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                <a href="<?= BASE_URL ?>/admin/classes.php" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
