<?php
/**
 * Tutors Management - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Data Tutor';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $nip = escape($_POST['nip']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        $pendidikan = escape($_POST['pendidikan']);
        $spesialisasi = escape($_POST['spesialisasi']);
        
        $existing = getRow("SELECT id FROM users WHERE email = '$email'");
        if ($existing) {
            setFlash('error', 'Email sudah terdaftar!');
        } else {
            $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$password', 'tutor')";
            if (query($sql)) {
                $userId = lastInsertId();
                
                $sql2 = "INSERT INTO tutors (user_id, nip, no_telp, alamat, pendidikan, spesialisasi, tgl_bergabung) 
                         VALUES ($userId, '$nip', '$no_telp', '$alamat', '$pendidikan', '$spesialisasi', CURDATE())";
                query($sql2);
                
                setFlash('success', 'Tutor berhasil ditambahkan!');
            } else {
                setFlash('error', 'Gagal menambahkan tutor!');
            }
        }
        redirect(BASE_URL . '/admin/tutors.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $userId = intval($_POST['user_id']);
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $nip = escape($_POST['nip']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        $pendidikan = escape($_POST['pendidikan']);
        $spesialisasi = escape($_POST['spesialisasi']);
        
        $existing = getRow("SELECT id FROM users WHERE email = '$email' AND id != $userId");
        if ($existing) {
            setFlash('error', 'Email sudah digunakan user lain!');
        } else {
            query("UPDATE users SET name = '$name', email = '$email' WHERE id = $userId");
            
            $sql = "UPDATE tutors SET nip = '$nip', no_telp = '$no_telp', alamat = '$alamat', 
                    pendidikan = '$pendidikan', spesialisasi = '$spesialisasi' WHERE id = $id";
            query($sql);
            
            setFlash('success', 'Data tutor berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/tutors.php');
    }
    
    if ($postAction === 'delete') {
        $userId = intval($_POST['user_id']);
        
        if (query("DELETE FROM users WHERE id = $userId")) {
            setFlash('success', 'Tutor berhasil dihapus!');
        } else {
            setFlash('error', 'Gagal menghapus tutor!');
        }
        redirect(BASE_URL . '/admin/tutors.php');
    }
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = getRow("
        SELECT t.*, u.name, u.email, u.foto, u.status
        FROM tutors t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.id = $id
    ");
    if (!$editData) {
        setFlash('error', 'Tutor tidak ditemukan!');
        redirect(BASE_URL . '/admin/tutors.php');
    }
}

// Get all tutors with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = escape($_GET['search'] ?? '');

$whereClause = "WHERE 1=1";
if ($search) {
    $whereClause .= " AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%' OR t.nip LIKE '%$search%')";
}

$totalRows = countRows("SELECT t.id FROM tutors t JOIN users u ON t.user_id = u.id $whereClause");
$pagination = paginate($totalRows, $page, $perPage);

$tutors = getRows("
    SELECT t.*, u.name, u.email, u.foto, u.status
    FROM tutors t 
    JOIN users u ON t.user_id = u.id 
    $whereClause 
    ORDER BY t.created_at DESC 
    LIMIT {$pagination['offset']}, {$pagination['per_page']}
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Data Tutor</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Tutor</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/admin/tutors.php?action=add" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Tutor
            </a>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if ($action === 'list'): ?>
    <!-- Tutors List -->
    <div class="card">
        <div class="card-header">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" placeholder="Cari nama, email, atau NIP..." 
                               value="<?= $search ?>" onkeyup="if(event.keyCode===13) window.location='?search='+this.value">
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">Total: <?= $totalRows ?> tutor</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tutor</th>
                            <th>NIP</th>
                            <th>Pendidikan</th>
                            <th>Spesialisasi</th>
                            <th>No. Telp</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tutors)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    Tidak ada data tutor
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($tutors as $tutor): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $tutor['foto'] ?? 'default.png' ?>" 
                                         class="avatar-sm rounded-circle" alt="">
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($tutor['name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($tutor['email']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($tutor['nip'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($tutor['pendidikan'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($tutor['spesialisasi'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($tutor['no_telp'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-<?= $tutor['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($tutor['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?action=edit&id=<?= $tutor['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus tutor ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $tutor['user_id'] ?>">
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
            
            <?= renderPagination($pagination, BASE_URL . '/admin/tutors.php') ?>
        </div>
    </div>
    
    <?php elseif ($action === 'add'): ?>
    <!-- Add Tutor Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Tambah Tutor Baru</h5>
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
                <h6 class="mb-3 text-primary">Data Tutor</h6>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">NIP</label>
                        <input type="text" class="form-control" name="nip">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pendidikan Terakhir</label>
                        <input type="text" class="form-control" name="pendidikan" placeholder="Contoh: S1 Matematika">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Spesialisasi / Bidang Keahlian</label>
                    <input type="text" class="form-control" name="spesialisasi" placeholder="Contoh: Matematika, Fisika">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="2"></textarea>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                    <a href="<?= BASE_URL ?>/admin/tutors.php" class="btn btn-secondary">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <?php elseif ($action === 'edit' && $editData): ?>
    <!-- Edit Tutor Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit Tutor</h5>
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
                <h6 class="mb-3 text-primary">Data Tutor</h6>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">NIP</label>
                        <input type="text" class="form-control" name="nip" value="<?= htmlspecialchars($editData['nip'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp" value="<?= htmlspecialchars($editData['no_telp'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pendidikan Terakhir</label>
                        <input type="text" class="form-control" name="pendidikan" value="<?= htmlspecialchars($editData['pendidikan'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Spesialisasi / Bidang Keahlian</label>
                    <input type="text" class="form-control" name="spesialisasi" value="<?= htmlspecialchars($editData['spesialisasi'] ?? '') ?>">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="2"><?= htmlspecialchars($editData['alamat'] ?? '') ?></textarea>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Update
                    </button>
                    <a href="<?= BASE_URL ?>/admin/tutors.php" class="btn btn-secondary">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
