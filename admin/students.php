<?php
/**
 * Students Management - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Data Siswa';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $nis = escape($_POST['nis']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        $tgl_lahir = escape($_POST['tgl_lahir']);
        $jenis_kelamin = escape($_POST['jenis_kelamin']);
        $asal_sekolah = escape($_POST['asal_sekolah']);
        $kelas_sekolah = escape($_POST['kelas_sekolah']);
        
        // Check if email exists
        $existing = getRow("SELECT id FROM users WHERE email = '$email'");
        if ($existing) {
            setFlash('error', 'Email sudah terdaftar!');
        } else {
            // Insert user
            $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$password', 'siswa')";
            if (query($sql)) {
                $userId = lastInsertId();
                
                // Insert student detail
                $sql2 = "INSERT INTO students (user_id, nis, no_telp, alamat, tgl_lahir, jenis_kelamin, asal_sekolah, kelas_sekolah, tgl_daftar) 
                         VALUES ($userId, '$nis', '$no_telp', '$alamat', " . ($tgl_lahir ? "'$tgl_lahir'" : "NULL") . ", '$jenis_kelamin', '$asal_sekolah', '$kelas_sekolah', CURDATE())";
                query($sql2);
                
                setFlash('success', 'Siswa berhasil ditambahkan!');
            } else {
                setFlash('error', 'Gagal menambahkan siswa!');
            }
        }
        redirect(BASE_URL . '/admin/students.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $userId = intval($_POST['user_id']);
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $nis = escape($_POST['nis']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        $tgl_lahir = escape($_POST['tgl_lahir']);
        $jenis_kelamin = escape($_POST['jenis_kelamin']);
        $asal_sekolah = escape($_POST['asal_sekolah']);
        $kelas_sekolah = escape($_POST['kelas_sekolah']);
        
        // Check if email exists for other users
        $existing = getRow("SELECT id FROM users WHERE email = '$email' AND id != $userId");
        if ($existing) {
            setFlash('error', 'Email sudah digunakan user lain!');
        } else {
            // Update user
            query("UPDATE users SET name = '$name', email = '$email' WHERE id = $userId");
            
            // Update student detail
            $sql = "UPDATE students SET nis = '$nis', no_telp = '$no_telp', alamat = '$alamat', 
                    tgl_lahir = " . ($tgl_lahir ? "'$tgl_lahir'" : "NULL") . ", jenis_kelamin = '$jenis_kelamin', 
                    asal_sekolah = '$asal_sekolah', kelas_sekolah = '$kelas_sekolah' WHERE id = $id";
            query($sql);
            
            setFlash('success', 'Data siswa berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/students.php');
    }
    
    if ($postAction === 'delete') {
        $userId = intval($_POST['user_id']);
        
        if (query("DELETE FROM users WHERE id = $userId")) {
            setFlash('success', 'Siswa berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus siswa!');
        }
        redirect(BASE_URL . '/admin/students.php');
    }
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = getRow("
        SELECT s.*, u.name, u.email, u.foto, u.status
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = $id
    ");
    if (!$editData) {
        setFlash('error', 'Siswa tidak ditemukan!');
        redirect(BASE_URL . '/admin/students.php');
    }
}

// Get view data
$viewData = null;
if ($action === 'view' && $id > 0) {
    $viewData = getRow("
        SELECT s.*, u.name, u.email, u.foto, u.status, u.last_login
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = $id
    ");
    if (!$viewData) {
        setFlash('error', 'Siswa tidak ditemukan!');
        redirect(BASE_URL . '/admin/students.php');
    }
    
    // Get student's classes
    $studentClasses = getRows("
        SELECT c.*, p.nama as program_nama, sub.nama as subject_nama, u.name as tutor_nama
        FROM class_students cs
        JOIN classes c ON cs.class_id = c.id
        LEFT JOIN programs p ON c.program_id = p.id
        LEFT JOIN subjects sub ON c.subject_id = sub.id
        LEFT JOIN tutors t ON c.tutor_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE cs.student_id = $id AND cs.status = 'aktif'
    ");
}

// Get all students with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = escape($_GET['search'] ?? '');

$whereClause = "WHERE 1=1";
if ($search) {
    $whereClause .= " AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%' OR s.nis LIKE '%$search%')";
}

$totalRows = countRows("SELECT s.id FROM students s JOIN users u ON s.user_id = u.id $whereClause");
$pagination = paginate($totalRows, $page, $perPage);

$students = getRows("
    SELECT s.*, u.name, u.email, u.foto, u.status
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    $whereClause 
    ORDER BY s.created_at DESC 
    LIMIT {$pagination['offset']}, {$pagination['per_page']}
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Data Siswa</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Siswa</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/admin/students.php?action=add" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Siswa
            </a>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if ($action === 'list'): ?>
    <!-- Students List -->
    <div class="card">
        <div class="card-header">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" id="searchInput" 
                               placeholder="Cari nama, email, atau NIS..." value="<?= $search ?>"
                               onkeyup="if(event.keyCode===13) window.location='?search='+this.value">
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">Total: <?= $totalRows ?> siswa</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>NIS</th>
                            <th>Asal Sekolah</th>
                            <th>Kelas</th>
                            <th>No. Telp</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    Tidak ada data siswa
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $student['foto'] ?? 'default.png' ?>" 
                                         class="avatar-sm rounded-circle" alt="">
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($student['name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($student['email']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($student['nis'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($student['asal_sekolah'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($student['kelas_sekolah'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($student['no_telp'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-<?= $student['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($student['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?action=view&id=<?= $student['id'] ?>" class="btn btn-sm btn-info" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="?action=edit&id=<?= $student['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus siswa ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $student['user_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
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
            
            <?= renderPagination($pagination, BASE_URL . '/admin/students.php') ?>
        </div>
    </div>
    
    <?php elseif ($action === 'add'): ?>
    <!-- Add Student Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Tambah Siswa Baru</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                
                <h6 class="mb-3 text-primary">Data Akun</h6>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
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
                
                <hr class="my-4">
                <h6 class="mb-3 text-primary">Data Siswa</h6>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">NIS</label>
                        <input type="text" class="form-control" name="nis">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" class="form-control" name="tgl_lahir">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Jenis Kelamin</label>
                        <select class="form-select" name="jenis_kelamin">
                            <option value="">-- Pilih --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Asal Sekolah</label>
                        <input type="text" class="form-control" name="asal_sekolah">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Kelas</label>
                        <input type="text" class="form-control" name="kelas_sekolah" placeholder="Contoh: 10 IPA 1">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="2"></textarea>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                    <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-secondary">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <?php elseif ($action === 'edit' && $editData): ?>
    <!-- Edit Student Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit Siswa</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <input type="hidden" name="user_id" value="<?= $editData['user_id'] ?>">
                
                <h6 class="mb-3 text-primary">Data Akun</h6>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($editData['name']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($editData['email']) ?>" required>
                    </div>
                </div>
                
                <hr class="my-4">
                <h6 class="mb-3 text-primary">Data Siswa</h6>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">NIS</label>
                        <input type="text" class="form-control" name="nis" value="<?= htmlspecialchars($editData['nis'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" class="form-control" name="tgl_lahir" value="<?= $editData['tgl_lahir'] ?? '' ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Jenis Kelamin</label>
                        <select class="form-select" name="jenis_kelamin">
                            <option value="">-- Pilih --</option>
                            <option value="L" <?= ($editData['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= ($editData['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp" value="<?= htmlspecialchars($editData['no_telp'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Asal Sekolah</label>
                        <input type="text" class="form-control" name="asal_sekolah" value="<?= htmlspecialchars($editData['asal_sekolah'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Kelas</label>
                        <input type="text" class="form-control" name="kelas_sekolah" value="<?= htmlspecialchars($editData['kelas_sekolah'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="2"><?= htmlspecialchars($editData['alamat'] ?? '') ?></textarea>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Update
                    </button>
                    <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-secondary">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <?php elseif ($action === 'view' && $viewData): ?>
    <!-- View Student Detail -->
    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $viewData['foto'] ?? 'default.png' ?>" 
                         class="avatar-xl rounded-circle mb-3" alt="">
                    <h5 class="mb-1"><?= htmlspecialchars($viewData['name']) ?></h5>
                    <p class="text-muted mb-2"><?= htmlspecialchars($viewData['email']) ?></p>
                    <span class="badge bg-<?= $viewData['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                        <?= ucfirst($viewData['status']) ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Informasi Siswa</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-4 text-muted">NIS</div>
                        <div class="col-8"><?= htmlspecialchars($viewData['nis'] ?? '-') ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4 text-muted">Tanggal Lahir</div>
                        <div class="col-8"><?= $viewData['tgl_lahir'] ? formatTanggal($viewData['tgl_lahir']) . ' (' . calculateAge($viewData['tgl_lahir']) . ')' : '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4 text-muted">Jenis Kelamin</div>
                        <div class="col-8"><?= ($viewData['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : (($viewData['jenis_kelamin'] ?? '') === 'P' ? 'Perempuan' : '-') ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4 text-muted">No. Telepon</div>
                        <div class="col-8"><?= htmlspecialchars($viewData['no_telp'] ?? '-') ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4 text-muted">Asal Sekolah</div>
                        <div class="col-8"><?= htmlspecialchars($viewData['asal_sekolah'] ?? '-') ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4 text-muted">Kelas</div>
                        <div class="col-8"><?= htmlspecialchars($viewData['kelas_sekolah'] ?? '-') ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4 text-muted">Alamat</div>
                        <div class="col-8"><?= htmlspecialchars($viewData['alamat'] ?? '-') ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4 text-muted">Tanggal Daftar</div>
                        <div class="col-8"><?= formatTanggal($viewData['tgl_daftar']) ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Student Classes -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Kelas yang Diikuti</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($studentClasses)): ?>
                        <p class="text-muted text-center mb-0">Belum terdaftar di kelas manapun</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Kelas</th>
                                        <th>Program</th>
                                        <th>Mapel</th>
                                        <th>Tutor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($studentClasses as $class): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($class['nama']) ?></td>
                                        <td><?= htmlspecialchars($class['program_nama'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($class['subject_nama'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($class['tutor_nama'] ?? '-') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
