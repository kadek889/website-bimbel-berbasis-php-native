<?php
/**
 * Users Management - Admin
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Manajemen User';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = escape($_POST['role']);
        
        // Check if email exists
        $existing = getRow("SELECT id FROM users WHERE email = '$email'");
        if ($existing) {
            setFlash('error', 'Email sudah terdaftar!');
        } else {
            $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$password', '$role')";
            if (query($sql)) {
                $userId = lastInsertId();
                
                // Create related record based on role
                if ($role === 'tutor') {
                    query("INSERT INTO tutors (user_id, tgl_bergabung) VALUES ($userId, CURDATE())");
                } elseif ($role === 'siswa') {
                    query("INSERT INTO students (user_id, tgl_daftar) VALUES ($userId, CURDATE())");
                } elseif ($role === 'ortu') {
                    query("INSERT INTO parents (user_id) VALUES ($userId)");
                }
                
                setFlash('success', 'User berhasil ditambahkan!');
            } else {
                setFlash('error', 'Gagal menambahkan user!');
            }
        }
        redirect(BASE_URL . '/admin/users.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $name = escape($_POST['name']);
        $email = escape($_POST['email']);
        $role = escape($_POST['role']);
        $status = escape($_POST['status']);
        
        // Check if email exists for other users
        $existing = getRow("SELECT id FROM users WHERE email = '$email' AND id != $id");
        if ($existing) {
            setFlash('error', 'Email sudah digunakan user lain!');
        } else {
            $sql = "UPDATE users SET name = '$name', email = '$email', role = '$role', status = '$status' WHERE id = $id";
            if (query($sql)) {
                setFlash('success', 'User berhasil diupdate!');
            } else {
                setFlash('error', 'Gagal mengupdate user!');
            }
        }
        redirect(BASE_URL . '/admin/users.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        
        // Don't allow delete self
        if ($id == $_SESSION['user_id']) {
            setFlash('error', 'Tidak dapat menghapus akun sendiri!');
        } else {
            if (query("DELETE FROM users WHERE id = $id")) {
                setFlash('success', 'User berhasil dihapus!');
            } else {
                setFlash('error', 'Gagal menghapus user!');
            }
        }
        redirect(BASE_URL . '/admin/users.php');
    }
    
    if ($postAction === 'reset_password') {
        $id = intval($_POST['id']);
        $newPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        
        if (query("UPDATE users SET password = '$newPassword' WHERE id = $id")) {
            setFlash('success', 'Password berhasil direset!');
        } else {
            setFlash('error', 'Gagal mereset password!');
        }
        redirect(BASE_URL . '/admin/users.php');
    }
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = getRow("SELECT * FROM users WHERE id = $id");
    if (!$editData) {
        setFlash('error', 'User tidak ditemukan!');
        redirect(BASE_URL . '/admin/users.php');
    }
}

// Get all users with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = escape($_GET['search'] ?? '');
$filterRole = escape($_GET['role'] ?? '');

$whereClause = "WHERE 1=1";
if ($search) {
    $whereClause .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
}
if ($filterRole) {
    $whereClause .= " AND role = '$filterRole'";
}

$totalRows = countRows("SELECT id FROM users $whereClause");
$pagination = paginate($totalRows, $page, $perPage);

$users = getRows("
    SELECT * FROM users 
    $whereClause 
    ORDER BY created_at DESC 
    LIMIT {$pagination['offset']}, {$pagination['per_page']}
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Manajemen User</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Users</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/admin/users.php?action=add" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah User
            </a>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if ($action === 'list'): ?>
    <!-- Users List -->
    <div class="card">
        <div class="card-header">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" id="searchInput" 
                               placeholder="Cari nama atau email..." value="<?= $search ?>"
                               onkeyup="if(event.keyCode===13) window.location='?search='+this.value">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" onchange="window.location='?role='+this.value">
                        <option value="">Semua Role</option>
                        <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="tutor" <?= $filterRole === 'tutor' ? 'selected' : '' ?>>Tutor</option>
                        <option value="siswa" <?= $filterRole === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                        <option value="ortu" <?= $filterRole === 'ortu' ? 'selected' : '' ?>>Orang Tua</option>
                    </select>
                </div>
                <div class="col-md-5 text-end">
                    <span class="text-muted">Total: <?= $totalRows ?> user</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Login Terakhir</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    Tidak ada data user
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $user['foto'] ?? 'default.png' ?>" 
                                         class="avatar-sm rounded-circle" alt="">
                                    <span class="fw-semibold"><?= htmlspecialchars($user['name']) ?></span>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <?php
                                $roleColors = ['admin' => 'primary', 'tutor' => 'success', 'siswa' => 'info', 'ortu' => 'warning'];
                                $roleLabels = ['admin' => 'Admin', 'tutor' => 'Tutor', 'siswa' => 'Siswa', 'ortu' => 'Orang Tua'];
                                ?>
                                <span class="badge bg-<?= $roleColors[$user['role']] ?>">
                                    <?= $roleLabels[$user['role']] ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $user['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($user['status']) ?>
                                </span>
                            </td>
                            <td><?= $user['last_login'] ? formatTanggal($user['last_login']) : '-' ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?action=edit&id=<?= $user['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-info" title="Reset Password"
                                            data-bs-toggle="modal" data-bs-target="#resetModal<?= $user['id'] ?>">
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus user ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Reset Password Modal -->
                                <div class="modal fade" id="resetModal<?= $user['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reset Password</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Reset password untuk: <strong><?= htmlspecialchars($user['name']) ?></strong></p>
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Password Baru</label>
                                                        <input type="password" class="form-control" name="new_password" required minlength="6">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Reset Password</button>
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
            
            <?= renderPagination($pagination, BASE_URL . '/admin/users.php') ?>
        </div>
    </div>
    
    <?php elseif ($action === 'add'): ?>
    <!-- Add User Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Tambah User Baru</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                        <small class="text-muted">Minimal 6 karakter</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="admin">Admin</option>
                            <option value="tutor">Tutor</option>
                            <option value="siswa">Siswa</option>
                            <option value="ortu">Orang Tua</option>
                        </select>
                    </div>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <?php elseif ($action === 'edit' && $editData): ?>
    <!-- Edit User Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit User</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                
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
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" required>
                            <option value="admin" <?= $editData['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="tutor" <?= $editData['role'] === 'tutor' ? 'selected' : '' ?>>Tutor</option>
                            <option value="siswa" <?= $editData['role'] === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                            <option value="ortu" <?= $editData['role'] === 'ortu' ? 'selected' : '' ?>>Orang Tua</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select" name="status" required>
                            <option value="aktif" <?= $editData['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $editData['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Update
                    </button>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
