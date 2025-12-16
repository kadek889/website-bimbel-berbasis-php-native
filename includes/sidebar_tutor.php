<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="sidebar">
    <div class="logo">
        <h4><i class="bi bi-mortarboard-fill"></i> BIMBEL</h4>
        <span><?= getSetting('nama_lembaga') ?? 'Bimbingan Belajar' ?></span>
    </div>
    
    <div class="user-panel">
        <img src="<?= BASE_URL ?>/assets/uploads/foto/<?= $_SESSION['foto'] ?? 'default.png' ?>" alt="User">
        <div class="info">
            <span class="name"><?= $_SESSION['name'] ?? 'Tutor' ?></span>
            <span class="role">Tutor</span>
        </div>
    </div>
    
    <nav class="nav-menu">
        <div class="nav-section">Menu Utama</div>
        <a href="<?= BASE_URL ?>/tutor/dashboard.php" class="nav-link <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <div class="nav-section">Mengajar</div>
        <a href="<?= BASE_URL ?>/tutor/schedules.php" class="nav-link <?= $currentPage == 'schedules.php' ? 'active' : '' ?>">
            <i class="bi bi-calendar-week"></i> Jadwal Mengajar
        </a>
        <a href="<?= BASE_URL ?>/tutor/classes.php" class="nav-link <?= $currentPage == 'classes.php' ? 'active' : '' ?>">
            <i class="bi bi-diagram-3"></i> Kelas Saya
        </a>
        <a href="<?= BASE_URL ?>/tutor/attendances.php" class="nav-link <?= $currentPage == 'attendances.php' ? 'active' : '' ?>">
            <i class="bi bi-clipboard-check"></i> Input Absensi
        </a>
        <a href="<?= BASE_URL ?>/tutor/grades.php" class="nav-link <?= $currentPage == 'grades.php' ? 'active' : '' ?>">
            <i class="bi bi-trophy"></i> Input Nilai
        </a>
        <a href="<?= BASE_URL ?>/tutor/materials.php" class="nav-link <?= $currentPage == 'materials.php' ? 'active' : '' ?>">
            <i class="bi bi-folder"></i> Materi
        </a>
        
        <div class="nav-section">Akun</div>
        <a href="<?= BASE_URL ?>/tutor/profile.php" class="nav-link <?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> Profil
        </a>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </nav>
</div>
