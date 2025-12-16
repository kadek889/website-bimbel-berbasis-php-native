<?php
/**
 * Parents Management - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Data Orang Tua';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get all students for dropdown
$allStudents = getRows("
    SELECT s.id, u.name, s.nis 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE u.status = 'aktif' 
    ORDER BY u.name
");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        $pekerjaan = escape($_POST['pekerjaan']);
        $student_ids = $_POST['student_ids'] ?? [];
        
        $existing = getRow("SELECT id FROM users WHERE email = '$email'");
        if ($existing) {
            setFlash('error', 'Email sudah terdaftar!');
        } else {
            $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$password', 'ortu')";
            if (query($sql)) {
                $userId = lastInsertId();
                
                // Insert parent detail
                query("INSERT INTO parents (user_id, no_telp, alamat, pekerjaan) VALUES ($userId, '$no_telp', '$alamat', '$pekerjaan')");
                $parentId = lastInsertId();
                
                // Link to students
                foreach ($student_ids as $studentId) {
                    $studentId = intval($studentId);
                    query("INSERT INTO parent_student (parent_id, student_id) VALUES ($parentId, $studentId)");
                }
                
                setFlash('success', 'Data orang tua berhasil ditambahkan!');
            } else {
                setFlash('error', 'Gagal menambahkan data!');
            }
        }
        redirect(BASE_URL . '/admin/parents.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $userId = intval($_POST['user_id']);
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        $pekerjaan = escape($_POST['pekerjaan']);
        $student_ids = $_POST['student_ids'] ?? [];
        
        $existing = getRow("SELECT id FROM users WHERE email = '$email' AND id != $userId");
        if ($existing) {
            setFlash('error', 'Email sudah digunakan!');
        } else {
            query("UPDATE users SET name = '$name', email = '$email' WHERE id = $userId");
            query("UPDATE parents SET no_telp = '$no_telp', alamat = '$alamat', pekerjaan = '$pekerjaan' WHERE id = $id");
            
            // Update student links
            query("DELETE FROM parent_student WHERE parent_id = $id");
            foreach ($student_ids as $studentId) {
                $studentId = intval($studentId);
                query("INSERT INTO parent_student (parent_id, student_id) VALUES ($id, $studentId)");
            }
            
            setFlash('success', 'Data orang tua berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/parents.php');
    }
    
    if ($postAction === 'delete') {
        $userId = intval($_POST['user_id']);
        if (query("DELETE FROM users WHERE id = $userId")) {
            setFlash('success', 'Data berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus data!');
        }
        redirect(BASE_URL . '/admin/parents.php');
    }
}

// Get data for edit
$editData = null;
$linkedStudents = [];
if ($action === 'edit' && $id > 0) {
    $editData = getRow("
        SELECT p.*, u.name, u.email, u.foto, u.status
        FROM parents p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.id = $id
    ");
    if (!$editData) {
        setFlash('error', 'Data tidak ditemukan!');
        redirect(BASE_URL . '/admin/parents.php');
    }
    
    $linkedStudents = getRows("SELECT student_id FROM parent_student WHERE parent_id = $id");
    $linkedStudents = array_map(function($r) { return $r['student_id']; }, $linkedStudents);
}

// Get all parents with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = escape($_GET['search'] ?? '');

$whereClause = "WHERE 1=1";
if ($search) {
    $whereClause .= " AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%')";
}

$totalRows = countRows("SELECT p.id FROM parents p JOIN users u ON p.user_id = u.id $whereClause");
$pagination = paginate($totalRows, $page, $perPage);

$parents = getRows("
    SELECT p.*, u.name, u.email, u.foto, u.status,
           (SELECT GROUP_CONCAT(us.name SEPARATOR ', ') 
            FROM parent_student ps 
            JOIN students s ON ps.student_id = s.id 
            JOIN users us ON s.user_id = us.id 
            WHERE ps.parent_id = p.id) as children_names
    FROM parents p 
    JOIN users u ON p.user_id = u.id 
    $whereClause 
    ORDER BY p.created_at DESC 
    LIMIT {$pagination['offset']}, {$pagination['per_page']}
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Data Orang Tua</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Orang Tua</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/admin/parents.php?action=add" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Orang Tua
            </a>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if ($action === 'list'): ?>
    <div class="card">
        <div class="card-header">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" placeholder="Cari nama atau email..." 
                               value="<?= $search ?>" onkeyup="if(event.keyCode===13) window.location='?search='+this.value">
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">Total: <?= $totalRows ?> orang tua</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. Telp</th>
                            <th>Anak</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($parents)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">Tidak ada data</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($parents as $parent): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $parent['foto'] ?? 'default.png' ?>" 
                                         class="avatar-sm rounded-circle" alt="">
                                    <span class="fw-semibold"><?= htmlspecialchars($parent['name']) ?></span>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($parent['email']) ?></td>
                            <td><?= htmlspecialchars($parent['no_telp'] ?? '-') ?></td>
                            <td><small><?= htmlspecialchars($parent['children_names'] ?? '-') ?></small></td>
                            <td>
                                <span class="badge bg-<?= $parent['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($parent['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?action=edit&id=<?= $parent['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus data ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $parent['user_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?= renderPagination($pagination, BASE_URL . '/admin/parents.php') ?>
        </div>
    </div>
    
    <?php elseif ($action === 'add'): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Tambah Orang Tua</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pekerjaan</label>
                        <input type="text" class="form-control" name="pekerjaan">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Hubungkan dengan Siswa</label>
                        <select class="form-select" name="student_ids[]" multiple>
                            <?php foreach ($allStudents as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?> (<?= $s['nis'] ?? '-' ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Tahan Ctrl untuk pilih lebih dari satu</small>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="2"></textarea>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                    <a href="<?= BASE_URL ?>/admin/parents.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php elseif ($action === 'edit' && $editData): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit Orang Tua</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <input type="hidden" name="user_id" value="<?= $editData['user_id'] ?>">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($editData['name']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($editData['email']) ?>" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp" value="<?= htmlspecialchars($editData['no_telp'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pekerjaan</label>
                        <input type="text" class="form-control" name="pekerjaan" value="<?= htmlspecialchars($editData['pekerjaan'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Hubungkan dengan Siswa</label>
                        <select class="form-select" name="student_ids[]" multiple>
                            <?php foreach ($allStudents as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= in_array($s['id'], $linkedStudents) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['name']) ?> (<?= $s['nis'] ?? '-' ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="2"><?= htmlspecialchars($editData['alamat'] ?? '') ?></textarea>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update</button>
                    <a href="<?= BASE_URL ?>/admin/parents.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
