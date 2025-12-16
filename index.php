<?php
/**
 * Landing Page
 * Sistem Informasi Bimbingan Belajar Sekolah
 */

require_once __DIR__ . '/config/config.php';

// If logged in, redirect to dashboard
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    redirect(BASE_URL . "/$role/dashboard.php");
}

$namaLembaga = getSetting('nama_lembaga') ?? 'Bimbingan Belajar';
$alamat = getSetting('alamat') ?? '';
$telepon = getSetting('telepon') ?? '';
$email = getSetting('email') ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($namaLembaga) ?> - Sistem Informasi Bimbingan Belajar</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --gradient: linear-gradient(135deg, #4361ee 0%, #7209b7 100%);
        }
        
        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        
        body {
            background: #f8f9fa;
        }
        
        /* Navbar */
        .navbar {
            background: #fff;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            padding: 15px 0;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--primary) !important;
        }
        
        .nav-link {
            font-weight: 500;
            color: #333 !important;
            margin: 0 10px;
        }
        
        .nav-link:hover {
            color: var(--primary) !important;
        }
        
        .btn-login {
            background: var(--gradient);
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            color: #fff;
            font-weight: 600;
        }
        
        .btn-login:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(67, 97, 238, 0.4);
        }
        
        /* Hero Section */
        .hero {
            background: var(--gradient);
            padding: 100px 0;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: 300px;
        }
        
        .hero h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
        }
        
        .hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 30px;
        }
        
        .btn-hero {
            background: #fff;
            color: var(--primary);
            padding: 15px 40px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            border: none;
            transition: all 0.3s;
        }
        
        .btn-hero:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            color: var(--primary);
        }
        
        /* Features */
        .features {
            padding: 80px 0;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-weight: 800;
            font-size: 2.5rem;
            color: #333;
        }
        
        .section-title p {
            color: #666;
            font-size: 1.1rem;
        }
        
        .feature-card {
            background: #fff;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            box-shadow: 0 5px 30px rgba(0,0,0,0.08);
            transition: all 0.3s;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }
        
        .feature-icon i {
            font-size: 2rem;
            color: #fff;
        }
        
        .feature-card h4 {
            font-weight: 700;
            margin-bottom: 15px;
            color: #333;
        }
        
        .feature-card p {
            color: #666;
            margin: 0;
        }
        
        /* Programs */
        .programs {
            padding: 80px 0;
            background: #fff;
        }
        
        .program-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%);
            border-radius: 20px;
            padding: 30px;
            height: 100%;
            transition: all 0.3s;
        }
        
        .program-card:hover {
            transform: scale(1.03);
        }
        
        .program-card .badge {
            background: var(--gradient);
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: 600;
        }
        
        .program-card h5 {
            font-weight: 700;
            margin: 15px 0;
        }
        
        .program-card .price {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
        }
        
        /* CTA */
        .cta {
            background: var(--gradient);
            padding: 80px 0;
            text-align: center;
            color: #fff;
        }
        
        .cta h2 {
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        /* Footer */
        footer {
            background: #1a1a2e;
            color: #fff;
            padding: 50px 0 20px;
        }
        
        footer h5 {
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        footer a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
        }
        
        footer a:hover {
            color: #fff;
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 20px;
            margin-top: 30px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            .hero {
                padding: 60px 0;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="bi bi-mortarboard-fill me-2"></i><?= htmlspecialchars($namaLembaga) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto me-3">
                <li class="nav-item"><a class="nav-link" href="#features">Fitur</a></li>
                <li class="nav-item"><a class="nav-link" href="#programs">Program</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Kontak</a></li>
            </ul>
            <a href="<?= BASE_URL ?>/login.php" class="btn btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login
            </a>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1>Raih Prestasi Terbaikmu Bersama Kami</h1>
                <p>Sistem informasi bimbingan belajar modern untuk membantu siswa mencapai kesuksesan akademik dengan bimbingan tutor profesional.</p>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-hero">
                    Mulai Sekarang <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
            <div class="col-lg-6 text-center mt-5 mt-lg-0">
                <img src="https://illustrations.popsy.co/amber/student-going-to-school.svg" alt="Student" style="max-width: 100%; height: auto;">
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section class="features" id="features">
    <div class="container">
        <div class="section-title">
            <h2>Fitur Unggulan</h2>
            <p>Sistem yang dirancang untuk kemudahan proses belajar mengajar</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <h4>Jadwal Terstruktur</h4>
                    <p>Kelola jadwal bimbingan dengan mudah dan terorganisir</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <h4>Pantau Perkembangan</h4>
                    <p>Lacak kemajuan belajar siswa secara real-time</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <h4>Tutor Profesional</h4>
                    <p>Dibimbing oleh tutor berpengalaman dan berkompeten</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h4>Akses Orang Tua</h4>
                    <p>Orang tua dapat memantau perkembangan anak</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Programs -->
<section class="programs" id="programs">
    <div class="container">
        <div class="section-title">
            <h2>Program Bimbingan</h2>
            <p>Pilih program yang sesuai dengan kebutuhanmu</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="program-card">
                    <span class="badge">SD</span>
                    <h5>Program Reguler SD</h5>
                    <p class="text-muted">Bimbingan untuk siswa SD kelas 1-6 dengan materi sesuai kurikulum</p>
                    <p class="price">Rp 500.000<small>/bulan</small></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="program-card">
                    <span class="badge">SMP</span>
                    <h5>Program Reguler SMP</h5>
                    <p class="text-muted">Persiapan optimal untuk siswa SMP menghadapi ujian</p>
                    <p class="price">Rp 600.000<small>/bulan</small></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="program-card">
                    <span class="badge">SMA</span>
                    <h5>Program Intensif SMA</h5>
                    <p class="text-muted">Program intensif persiapan UTBK dan ujian masuk PTN</p>
                    <p class="price">Rp 1.200.000<small>/bulan</small></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta">
    <div class="container">
        <h2>Siap Meningkatkan Prestasimu?</h2>
        <p class="mb-4">Bergabung sekarang dan rasakan pengalaman belajar yang berbeda</p>
        <a href="<?= BASE_URL ?>/login.php" class="btn btn-hero">
            Daftar Sekarang <i class="bi bi-arrow-right ms-2"></i>
        </a>
    </div>
</section>

<!-- Footer -->
<footer id="contact">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5><i class="bi bi-mortarboard-fill me-2"></i><?= htmlspecialchars($namaLembaga) ?></h5>
                <p class="text-muted">Mencetak generasi berprestasi dengan bimbingan berkualitas.</p>
            </div>
            <div class="col-lg-4 mb-4">
                <h5>Kontak</h5>
                <p class="mb-2"><i class="bi bi-geo-alt me-2"></i><?= htmlspecialchars($alamat) ?></p>
                <p class="mb-2"><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($telepon) ?></p>
                <p class="mb-2"><i class="bi bi-envelope me-2"></i><?= htmlspecialchars($email) ?></p>
            </div>
            <div class="col-lg-4 mb-4">
                <h5>Akses Cepat</h5>
                <p><a href="<?= BASE_URL ?>/login.php">Login Siswa</a></p>
                <p><a href="<?= BASE_URL ?>/login.php">Login Tutor</a></p>
                <p><a href="<?= BASE_URL ?>/login.php">Login Orang Tua</a></p>
            </div>
        </div>
        <div class="footer-bottom text-center">
            <p class="mb-0">&copy; <?= date('Y') ?> <?= htmlspecialchars($namaLembaga) ?>. All rights reserved.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
