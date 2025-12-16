<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="sidebar">
    <div class="logo">
        <h4><i class="bi bi-mortarboard-fill"></i> BIMBEL</h4>
        <span><?= getSetting('nama_lembaga') ?? 'Bimbingan Belajar' ?></span>
    </div>
    
    <div class="user-panel">
        <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $_SESSION['foto'] ?? 'default.png' ?>" alt="User">
        <div class="info">
            <span class="name"><?= $_SESSION['name'] ?? 'Admin' ?></span>
            <span class="role">Administrator</span>
        </div>
    </div>
    
    <nav class="nav-menu">
        <div class="nav-section">Menu Utama</div>
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <div class="nav-section">Manajemen User</div>
        <a href="<?= BASE_URL ?>/admin/users.php" class="nav-link <?= $currentPage == 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Data User
        </a>
        <a href="<?= BASE_URL ?>/admin/students.php" class="nav-link <?= $currentPage == 'students.php' ? 'active' : '' ?>">
            <i class="bi bi-mortarboard"></i> Data Siswa
        </a>
        <a href="<?= BASE_URL ?>/admin/tutors.php" class="nav-link <?= $currentPage == 'tutors.php' ? 'active' : '' ?>">
            <i class="bi bi-person-workspace"></i> Data Tutor
        </a>
        <a href="<?= BASE_URL ?>/admin/parents.php" class="nav-link <?= $currentPage == 'parents.php' ? 'active' : '' ?>">
            <i class="bi bi-person-hearts"></i> Data Orang Tua
        </a>
        
        <div class="nav-section">Akademik</div>
        <a href="<?= BASE_URL ?>/admin/programs.php" class="nav-link <?= $currentPage == 'programs.php' ? 'active' : '' ?>">
            <i class="bi bi-journal-bookmark"></i> Program
        </a>
        <a href="<?= BASE_URL ?>/admin/subjects.php" class="nav-link <?= $currentPage == 'subjects.php' ? 'active' : '' ?>">
            <i class="bi bi-book"></i> Mata Pelajaran
        </a>
        <a href="<?= BASE_URL ?>/admin/classes.php" class="nav-link <?= $currentPage == 'classes.php' ? 'active' : '' ?>">
            <i class="bi bi-diagram-3"></i> Kelas
        </a>
        <a href="<?= BASE_URL ?>/admin/schedules.php" class="nav-link <?= $currentPage == 'schedules.php' ? 'active' : '' ?>">
            <i class="bi bi-calendar-week"></i> Jadwal
        </a>
        
        <div class="nav-section">Pengaturan</div>
        <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-link <?= $currentPage == 'settings.php' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i> Pengaturan
        </a>
        <a href="<?= BASE_URL ?>/admin/profile.php" class="nav-link <?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> Profil
        </a>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </nav>
</div>
