-- ========================================
-- Database Schema: Sistem Bimbingan Belajar Sekolah
-- ========================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS materials;
DROP TABLE IF EXISTS grades;
DROP TABLE IF EXISTS attendances;
DROP TABLE IF EXISTS schedules;
DROP TABLE IF EXISTS class_students;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS programs;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS parent_student;
DROP TABLE IF EXISTS parents;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS tutors;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;

SET FOREIGN_KEY_CHECKS = 1;

-- ========================================
-- TABEL USERS
-- ========================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'tutor', 'siswa', 'ortu') NOT NULL,
    foto VARCHAR(255) DEFAULT 'default.png',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- TABEL TUTORS
-- ========================================
CREATE TABLE tutors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nip VARCHAR(30),
    no_telp VARCHAR(20),
    alamat TEXT,
    pendidikan VARCHAR(100),
    spesialisasi VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================================
-- TABEL STUDENTS
-- ========================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nis VARCHAR(30),
    tanggal_lahir DATE,
    jenis_kelamin ENUM('L', 'P'),
    no_telp VARCHAR(20),
    asal_sekolah VARCHAR(150),
    kelas_sekolah VARCHAR(20),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================================
-- TABEL PARENTS
-- ========================================
CREATE TABLE parents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    no_telp VARCHAR(20),
    alamat TEXT,
    pekerjaan VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================================
-- TABEL PARENT_STUDENT
-- ========================================
CREATE TABLE parent_student (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    student_id INT NOT NULL,
    hubungan ENUM('ayah', 'ibu', 'wali') DEFAULT 'wali',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================================
-- TABEL SUBJECTS
-- ========================================
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- TABEL PROGRAMS
-- ========================================
CREATE TABLE programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    tingkat ENUM('SD', 'SMP', 'SMA', 'Umum'),
    durasi INT DEFAULT 60 COMMENT 'Durasi dalam menit',
    biaya DECIMAL(12,2) DEFAULT 0,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- TABEL CLASSES
-- ========================================
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    program_id INT,
    subject_id INT,
    tutor_id INT,
    kapasitas INT DEFAULT 20,
    ruangan VARCHAR(50),
    status ENUM('aktif', 'nonaktif', 'selesai') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY (tutor_id) REFERENCES tutors(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL CLASS_STUDENTS
-- ========================================
CREATE TABLE class_students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    tanggal_gabung DATE,
    status ENUM('aktif', 'nonaktif', 'lulus') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================================
-- TABEL SCHEDULES
-- ========================================
CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    hari ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu') NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================================
-- TABEL ATTENDANCES
-- ========================================
CREATE TABLE attendances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    tanggal DATE NOT NULL,
    status ENUM('hadir', 'izin', 'sakit', 'alpha') NOT NULL,
    keterangan TEXT,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL GRADES
-- ========================================
CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    jenis ENUM('tugas', 'quiz', 'uts', 'uas', 'praktik') DEFAULT 'tugas',
    judul VARCHAR(150) NOT NULL,
    nilai DECIMAL(5,2) NOT NULL,
    nilai_max DECIMAL(5,2) DEFAULT 100,
    tanggal DATE,
    catatan TEXT,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL MATERIALS
-- ========================================
CREATE TABLE materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    judul VARCHAR(200) NOT NULL,
    deskripsi TEXT,
    file_path VARCHAR(255),
    file_type VARCHAR(50),
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL REPORTS
-- ========================================
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT,
    periode VARCHAR(50),
    catatan TEXT,
    rekomendasi TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL SETTINGS
-- ========================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- INSERT DATA DEFAULT
-- ========================================

-- Admin (password: admin123)
INSERT INTO users (name, email, password, role, status) VALUES
('Administrator', 'admin@bimbel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'aktif');

-- Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('nama_lembaga', 'Bimbingan Belajar Excellent'),
('alamat', 'Jl. Pendidikan No. 123'),
('telepon', '021-1234567'),
('email', 'info@bimbel.com'),
('tahun_ajaran', '2024/2025');

-- Sample Subjects
INSERT INTO subjects (kode, nama, deskripsi) VALUES
('MTK', 'Matematika', 'Pelajaran Matematika'),
('IPA', 'IPA', 'Ilmu Pengetahuan Alam'),
('IPS', 'IPS', 'Ilmu Pengetahuan Sosial'),
('BIN', 'Bahasa Indonesia', 'Pelajaran Bahasa Indonesia'),
('BIG', 'Bahasa Inggris', 'Pelajaran Bahasa Inggris');

-- Sample Programs
INSERT INTO programs (kode, nama, tingkat, durasi, biaya) VALUES
('REG-SD', 'Reguler SD', 'SD', 90, 500000),
('REG-SMP', 'Reguler SMP', 'SMP', 90, 600000),
('REG-SMA', 'Reguler SMA', 'SMA', 120, 750000),
('INT-SMP', 'Intensif SMP', 'SMP', 120, 900000),
('INT-SMA', 'Intensif SMA', 'SMA', 150, 1200000);

-- ========================================
-- DATA DUMMY - Sistem Bimbingan Belajar
-- ========================================

-- ========================================
-- USERS - TUTOR (5 tutor sesuai mapel)
-- Password: tutor123
-- ========================================
INSERT INTO users (name, email, password, role, status) VALUES
('Budi Santoso', 'budi.mtk@bimbel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tutor', 'aktif'),
('Siti Rahayu', 'siti.ipa@bimbel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tutor', 'aktif'),
('Ahmad Hidayat', 'ahmad.ips@bimbel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tutor', 'aktif'),
('Dewi Lestari', 'dewi.bin@bimbel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tutor', 'aktif'),
('Ricky Wijaya', 'ricky.big@bimbel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tutor', 'aktif');

-- TUTORS Detail
INSERT INTO tutors (user_id, nip, no_telp, alamat, pendidikan, spesialisasi) VALUES
((SELECT id FROM users WHERE email='budi.mtk@bimbel.com'), 'NIP001', '081234567801', 'Jl. Merdeka No. 10, Jakarta', 'S2 Matematika UI', 'Matematika'),
((SELECT id FROM users WHERE email='siti.ipa@bimbel.com'), 'NIP002', '081234567802', 'Jl. Sudirman No. 25, Jakarta', 'S2 Fisika ITB', 'IPA/Fisika'),
((SELECT id FROM users WHERE email='ahmad.ips@bimbel.com'), 'NIP003', '081234567803', 'Jl. Gatot Subroto No. 15, Jakarta', 'S2 Sejarah UGM', 'IPS/Sejarah'),
((SELECT id FROM users WHERE email='dewi.bin@bimbel.com'), 'NIP004', '081234567804', 'Jl. Thamrin No. 30, Jakarta', 'S2 Sastra Indonesia UI', 'Bahasa Indonesia'),
((SELECT id FROM users WHERE email='ricky.big@bimbel.com'), 'NIP005', '081234567805', 'Jl. Kuningan No. 45, Jakarta', 'S2 Linguistik UI', 'Bahasa Inggris');

-- ========================================
-- USERS - SISWA (20 siswa)
-- Password: siswa123
-- ========================================
INSERT INTO users (name, email, password, role, status) VALUES
('Andi Pratama', 'andi.pratama@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Bella Safitri', 'bella.safitri@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Candra Wijaya', 'candra.wijaya@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Dina Marlina', 'dina.marlina@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Eko Saputra', 'eko.saputra@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Fitri Handayani', 'fitri.handayani@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Galih Ramadhan', 'galih.ramadhan@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Hana Pertiwi', 'hana.pertiwi@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Ivan Gunawan', 'ivan.gunawan@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Jasmine Putri', 'jasmine.putri@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Kevin Hartono', 'kevin.hartono@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Lisa Permata', 'lisa.permata@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Mario Danuarta', 'mario.danuarta@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Nadia Kusuma', 'nadia.kusuma@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Oscar Firmansyah', 'oscar.firmansyah@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Putri Anggraini', 'putri.anggraini@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Rizky Maulana', 'rizky.maulana@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Sarah Amelia', 'sarah.amelia@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Taufik Hidayat', 'taufik.hidayat@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif'),
('Umi Kalsum', 'umi.kalsum@siswa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'aktif');

-- STUDENTS Detail
INSERT INTO students (user_id, nis, tanggal_lahir, jenis_kelamin, no_telp, asal_sekolah, kelas_sekolah, alamat) VALUES
((SELECT id FROM users WHERE email='andi.pratama@siswa.com'), 'NIS2024001', '2008-03-15', 'L', '081300000001', 'SMP Negeri 1 Jakarta', '9', 'Jl. Mawar No. 1, Jakarta'),
((SELECT id FROM users WHERE email='bella.safitri@siswa.com'), 'NIS2024002', '2008-05-22', 'P', '081300000002', 'SMP Negeri 2 Jakarta', '9', 'Jl. Melati No. 2, Jakarta'),
((SELECT id FROM users WHERE email='candra.wijaya@siswa.com'), 'NIS2024003', '2008-07-10', 'L', '081300000003', 'SMP Negeri 3 Jakarta', '9', 'Jl. Anggrek No. 3, Jakarta'),
((SELECT id FROM users WHERE email='dina.marlina@siswa.com'), 'NIS2024004', '2008-01-28', 'P', '081300000004', 'SMP Negeri 1 Jakarta', '8', 'Jl. Dahlia No. 4, Jakarta'),
((SELECT id FROM users WHERE email='eko.saputra@siswa.com'), 'NIS2024005', '2009-04-05', 'L', '081300000005', 'SMP Negeri 4 Jakarta', '8', 'Jl. Tulip No. 5, Jakarta'),
((SELECT id FROM users WHERE email='fitri.handayani@siswa.com'), 'NIS2024006', '2009-06-18', 'P', '081300000006', 'SMP Negeri 2 Jakarta', '8', 'Jl. Kenanga No. 6, Jakarta'),
((SELECT id FROM users WHERE email='galih.ramadhan@siswa.com'), 'NIS2024007', '2007-09-25', 'L', '081300000007', 'SMA Negeri 1 Jakarta', '10', 'Jl. Cempaka No. 7, Jakarta'),
((SELECT id FROM users WHERE email='hana.pertiwi@siswa.com'), 'NIS2024008', '2007-11-12', 'P', '081300000008', 'SMA Negeri 2 Jakarta', '10', 'Jl. Flamboyan No. 8, Jakarta'),
((SELECT id FROM users WHERE email='ivan.gunawan@siswa.com'), 'NIS2024009', '2007-02-08', 'L', '081300000009', 'SMA Negeri 3 Jakarta', '10', 'Jl. Bougenville No. 9, Jakarta'),
((SELECT id FROM users WHERE email='jasmine.putri@siswa.com'), 'NIS2024010', '2006-08-30', 'P', '081300000010', 'SMA Negeri 1 Jakarta', '11', 'Jl. Sakura No. 10, Jakarta'),
((SELECT id FROM users WHERE email='kevin.hartono@siswa.com'), 'NIS2024011', '2006-10-17', 'L', '081300000011', 'SMA Negeri 4 Jakarta', '11', 'Jl. Teratai No. 11, Jakarta'),
((SELECT id FROM users WHERE email='lisa.permata@siswa.com'), 'NIS2024012', '2006-12-03', 'P', '081300000012', 'SMA Negeri 2 Jakarta', '11', 'Jl. Kamboja No. 12, Jakarta'),
((SELECT id FROM users WHERE email='mario.danuarta@siswa.com'), 'NIS2024013', '2005-05-20', 'L', '081300000013', 'SMA Negeri 5 Jakarta', '12', 'Jl. Wijaya No. 13, Jakarta'),
((SELECT id FROM users WHERE email='nadia.kusuma@siswa.com'), 'NIS2024014', '2005-07-14', 'P', '081300000014', 'SMA Negeri 1 Jakarta', '12', 'Jl. Harmoni No. 14, Jakarta'),
((SELECT id FROM users WHERE email='oscar.firmansyah@siswa.com'), 'NIS2024015', '2005-09-08', 'L', '081300000015', 'SMA Negeri 3 Jakarta', '12', 'Jl. Sentosa No. 15, Jakarta'),
((SELECT id FROM users WHERE email='putri.anggraini@siswa.com'), 'NIS2024016', '2010-02-25', 'P', '081300000016', 'SD Negeri 1 Jakarta', '6', 'Jl. Merdeka No. 16, Jakarta'),
((SELECT id FROM users WHERE email='rizky.maulana@siswa.com'), 'NIS2024017', '2010-04-11', 'L', '081300000017', 'SD Negeri 2 Jakarta', '6', 'Jl. Pahlawan No. 17, Jakarta'),
((SELECT id FROM users WHERE email='sarah.amelia@siswa.com'), 'NIS2024018', '2011-06-29', 'P', '081300000018', 'SD Negeri 3 Jakarta', '5', 'Jl. Diponegoro No. 18, Jakarta'),
((SELECT id FROM users WHERE email='taufik.hidayat@siswa.com'), 'NIS2024019', '2011-08-16', 'L', '081300000019', 'SD Negeri 1 Jakarta', '5', 'Jl. Sudirman No. 19, Jakarta'),
((SELECT id FROM users WHERE email='umi.kalsum@siswa.com'), 'NIS2024020', '2012-01-04', 'P', '081300000020', 'SD Negeri 4 Jakarta', '4', 'Jl. Thamrin No. 20, Jakarta');

-- ========================================
-- USERS - ORANG TUA (20 orang tua)
-- Password: ortu123
-- ========================================
INSERT INTO users (name, email, password, role, status) VALUES
('Hendra Pratama', 'hendra.pratama@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Yuliana Safitri', 'yuliana.safitri@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Bambang Wijaya', 'bambang.wijaya@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Susi Marlina', 'susi.marlina@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Joko Saputra', 'joko.saputra@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Rina Handayani', 'rina.handayani@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Agus Ramadhan', 'agus.ramadhan@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Wati Pertiwi', 'wati.pertiwi@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Dedi Gunawan', 'dedi.gunawan@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Maya Putri', 'maya.putri@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Benny Hartono', 'benny.hartono@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Ratna Permata', 'ratna.permata@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Surya Danuarta', 'surya.danuarta@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Lina Kusuma', 'lina.kusuma@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Denny Firmansyah', 'denny.firmansyah@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Ani Anggraini', 'ani.anggraini@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Fajar Maulana', 'fajar.maulana@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Diana Amelia', 'diana.amelia@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Herman Hidayat', 'herman.hidayat@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif'),
('Kartini Kalsum', 'kartini.kalsum@ortu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ortu', 'aktif');

-- PARENTS Detail
INSERT INTO parents (user_id, no_telp, alamat, pekerjaan) VALUES
((SELECT id FROM users WHERE email='hendra.pratama@ortu.com'), '081400000001', 'Jl. Mawar No. 1, Jakarta', 'Wiraswasta'),
((SELECT id FROM users WHERE email='yuliana.safitri@ortu.com'), '081400000002', 'Jl. Melati No. 2, Jakarta', 'Guru'),
((SELECT id FROM users WHERE email='bambang.wijaya@ortu.com'), '081400000003', 'Jl. Anggrek No. 3, Jakarta', 'PNS'),
((SELECT id FROM users WHERE email='susi.marlina@ortu.com'), '081400000004', 'Jl. Dahlia No. 4, Jakarta', 'Dokter'),
((SELECT id FROM users WHERE email='joko.saputra@ortu.com'), '081400000005', 'Jl. Tulip No. 5, Jakarta', 'Pengacara'),
((SELECT id FROM users WHERE email='rina.handayani@ortu.com'), '081400000006', 'Jl. Kenanga No. 6, Jakarta', 'Akuntan'),
((SELECT id FROM users WHERE email='agus.ramadhan@ortu.com'), '081400000007', 'Jl. Cempaka No. 7, Jakarta', 'Insinyur'),
((SELECT id FROM users WHERE email='wati.pertiwi@ortu.com'), '081400000008', 'Jl. Flamboyan No. 8, Jakarta', 'Ibu Rumah Tangga'),
((SELECT id FROM users WHERE email='dedi.gunawan@ortu.com'), '081400000009', 'Jl. Bougenville No. 9, Jakarta', 'Polisi'),
((SELECT id FROM users WHERE email='maya.putri@ortu.com'), '081400000010', 'Jl. Sakura No. 10, Jakarta', 'Perawat'),
((SELECT id FROM users WHERE email='benny.hartono@ortu.com'), '081400000011', 'Jl. Teratai No. 11, Jakarta', 'Pilot'),
((SELECT id FROM users WHERE email='ratna.permata@ortu.com'), '081400000012', 'Jl. Kamboja No. 12, Jakarta', 'Arsitek'),
((SELECT id FROM users WHERE email='surya.danuarta@ortu.com'), '081400000013', 'Jl. Wijaya No. 13, Jakarta', 'Direktur'),
((SELECT id FROM users WHERE email='lina.kusuma@ortu.com'), '081400000014', 'Jl. Harmoni No. 14, Jakarta', 'Marketing'),
((SELECT id FROM users WHERE email='denny.firmansyah@ortu.com'), '081400000015', 'Jl. Sentosa No. 15, Jakarta', 'Tentara'),
((SELECT id FROM users WHERE email='ani.anggraini@ortu.com'), '081400000016', 'Jl. Merdeka No. 16, Jakarta', 'Pedagang'),
((SELECT id FROM users WHERE email='fajar.maulana@ortu.com'), '081400000017', 'Jl. Pahlawan No. 17, Jakarta', 'Dosen'),
((SELECT id FROM users WHERE email='diana.amelia@ortu.com'), '081400000018', 'Jl. Diponegoro No. 18, Jakarta', 'Apoteker'),
((SELECT id FROM users WHERE email='herman.hidayat@ortu.com'), '081400000019', 'Jl. Sudirman No. 19, Jakarta', 'Programmer'),
((SELECT id FROM users WHERE email='kartini.kalsum@ortu.com'), '081400000020', 'Jl. Thamrin No. 20, Jakarta', 'Konsultan');

-- ========================================
-- PARENT_STUDENT (Relasi Orang Tua - Anak)
-- ========================================
INSERT INTO parent_student (parent_id, student_id, hubungan) VALUES
(1, 1, 'ayah'), (2, 2, 'ibu'), (3, 3, 'ayah'), (4, 4, 'ibu'), (5, 5, 'ayah'),
(6, 6, 'ibu'), (7, 7, 'ayah'), (8, 8, 'ibu'), (9, 9, 'ayah'), (10, 10, 'ibu'),
(11, 11, 'ayah'), (12, 12, 'ibu'), (13, 13, 'ayah'), (14, 14, 'ibu'), (15, 15, 'ayah'),
(16, 16, 'ibu'), (17, 17, 'ayah'), (18, 18, 'ibu'), (19, 19, 'ayah'), (20, 20, 'ibu');

-- ========================================
-- CLASSES (Kelas Bimbel)
-- ========================================
INSERT INTO classes (kode, nama, program_id, subject_id, tutor_id, kapasitas, ruangan, status) VALUES
-- Kelas SD
('SD-MTK-A', 'Matematika SD Kelas A', 1, 1, 1, 15, 'Ruang 101', 'aktif'),
('SD-IPA-A', 'IPA SD Kelas A', 1, 2, 2, 15, 'Ruang 102', 'aktif'),
-- Kelas SMP
('SMP-MTK-A', 'Matematika SMP Kelas A', 2, 1, 1, 20, 'Ruang 201', 'aktif'),
('SMP-IPA-A', 'IPA SMP Kelas A', 2, 2, 2, 20, 'Ruang 202', 'aktif'),
('SMP-IPS-A', 'IPS SMP Kelas A', 2, 3, 3, 20, 'Ruang 203', 'aktif'),
('SMP-BIN-A', 'B. Indonesia SMP Kelas A', 2, 4, 4, 20, 'Ruang 204', 'aktif'),
('SMP-BIG-A', 'B. Inggris SMP Kelas A', 2, 5, 5, 20, 'Ruang 205', 'aktif'),
-- Kelas SMA
('SMA-MTK-A', 'Matematika SMA Kelas A', 3, 1, 1, 20, 'Ruang 301', 'aktif'),
('SMA-IPA-A', 'IPA SMA Kelas A', 3, 2, 2, 20, 'Ruang 302', 'aktif'),
('SMA-IPS-A', 'IPS SMA Kelas A', 3, 3, 3, 20, 'Ruang 303', 'aktif'),
('SMA-BIN-A', 'B. Indonesia SMA Kelas A', 3, 4, 4, 20, 'Ruang 304', 'aktif'),
('SMA-BIG-A', 'B. Inggris SMA Kelas A', 3, 5, 5, 20, 'Ruang 305', 'aktif');

-- ========================================
-- CLASS_STUDENTS (Siswa di Kelas)
-- ========================================
INSERT INTO class_students (class_id, student_id, tanggal_gabung, status) VALUES
-- SD (siswa 16-20)
(1, 16, '2024-07-15', 'aktif'), (1, 17, '2024-07-15', 'aktif'),
(2, 18, '2024-07-15', 'aktif'), (2, 19, '2024-07-15', 'aktif'), (2, 20, '2024-07-15', 'aktif'),
-- SMP (siswa 1-6)
(3, 1, '2024-07-15', 'aktif'), (3, 2, '2024-07-15', 'aktif'), (3, 3, '2024-07-15', 'aktif'),
(4, 1, '2024-07-15', 'aktif'), (4, 4, '2024-07-15', 'aktif'), (4, 5, '2024-07-15', 'aktif'),
(5, 2, '2024-07-15', 'aktif'), (5, 3, '2024-07-15', 'aktif'), (5, 6, '2024-07-15', 'aktif'),
(6, 4, '2024-07-15', 'aktif'), (6, 5, '2024-07-15', 'aktif'), (6, 6, '2024-07-15', 'aktif'),
(7, 1, '2024-07-15', 'aktif'), (7, 2, '2024-07-15', 'aktif'), (7, 3, '2024-07-15', 'aktif'),
-- SMA (siswa 7-15)
(8, 7, '2024-07-15', 'aktif'), (8, 8, '2024-07-15', 'aktif'), (8, 9, '2024-07-15', 'aktif'),
(8, 10, '2024-07-15', 'aktif'), (8, 11, '2024-07-15', 'aktif'),
(9, 7, '2024-07-15', 'aktif'), (9, 12, '2024-07-15', 'aktif'), (9, 13, '2024-07-15', 'aktif'),
(10, 8, '2024-07-15', 'aktif'), (10, 9, '2024-07-15', 'aktif'), (10, 14, '2024-07-15', 'aktif'),
(11, 10, '2024-07-15', 'aktif'), (11, 11, '2024-07-15', 'aktif'), (11, 15, '2024-07-15', 'aktif'),
(12, 12, '2024-07-15', 'aktif'), (12, 13, '2024-07-15', 'aktif'), (12, 14, '2024-07-15', 'aktif'), (12, 15, '2024-07-15', 'aktif');

-- ========================================
-- SCHEDULES (Jadwal Senin - Jumat)
-- ========================================
INSERT INTO schedules (class_id, hari, jam_mulai, jam_selesai, status) VALUES
-- SENIN
(1, 'Senin', '14:00:00', '15:30:00', 'aktif'),  -- SD MTK
(3, 'Senin', '14:00:00', '15:30:00', 'aktif'),  -- SMP MTK
(8, 'Senin', '16:00:00', '18:00:00', 'aktif'),  -- SMA MTK
(4, 'Senin', '16:00:00', '17:30:00', 'aktif'),  -- SMP IPA

-- SELASA
(2, 'Selasa', '14:00:00', '15:30:00', 'aktif'),  -- SD IPA
(5, 'Selasa', '14:00:00', '15:30:00', 'aktif'),  -- SMP IPS
(9, 'Selasa', '16:00:00', '18:00:00', 'aktif'),  -- SMA IPA
(10, 'Selasa', '16:00:00', '18:00:00', 'aktif'), -- SMA IPS

-- RABU
(1, 'Rabu', '14:00:00', '15:30:00', 'aktif'),   -- SD MTK
(6, 'Rabu', '14:00:00', '15:30:00', 'aktif'),   -- SMP B.Indo
(11, 'Rabu', '16:00:00', '18:00:00', 'aktif'),  -- SMA B.Indo
(3, 'Rabu', '16:00:00', '17:30:00', 'aktif'),   -- SMP MTK

-- KAMIS
(2, 'Kamis', '14:00:00', '15:30:00', 'aktif'),  -- SD IPA
(7, 'Kamis', '14:00:00', '15:30:00', 'aktif'),  -- SMP B.Inggris
(12, 'Kamis', '16:00:00', '18:00:00', 'aktif'), -- SMA B.Inggris
(4, 'Kamis', '16:00:00', '17:30:00', 'aktif'),  -- SMP IPA

-- JUMAT
(5, 'Jumat', '14:00:00', '15:30:00', 'aktif'),  -- SMP IPS
(6, 'Jumat', '14:00:00', '15:30:00', 'aktif'),  -- SMP B.Indo
(8, 'Jumat', '16:00:00', '18:00:00', 'aktif'),  -- SMA MTK
(9, 'Jumat', '16:00:00', '18:00:00', 'aktif');  -- SMA IPA

-- ========================================
-- ATTENDANCES (Data Kehadiran Sample)
-- ========================================
INSERT INTO attendances (class_id, student_id, tanggal, status, keterangan, recorded_by) VALUES
-- Kehadiran Kelas SMP MTK (class_id=3) - Senin & Rabu minggu ini
(3, 1, CURDATE() - INTERVAL 7 DAY, 'hadir', NULL, 2),
(3, 2, CURDATE() - INTERVAL 7 DAY, 'hadir', NULL, 2),
(3, 3, CURDATE() - INTERVAL 7 DAY, 'izin', 'Acara keluarga', 2),
(3, 1, CURDATE() - INTERVAL 5 DAY, 'hadir', NULL, 2),
(3, 2, CURDATE() - INTERVAL 5 DAY, 'sakit', 'Demam', 2),
(3, 3, CURDATE() - INTERVAL 5 DAY, 'hadir', NULL, 2),
-- Kehadiran Kelas SMA MTK (class_id=8)
(8, 7, CURDATE() - INTERVAL 7 DAY, 'hadir', NULL, 2),
(8, 8, CURDATE() - INTERVAL 7 DAY, 'hadir', NULL, 2),
(8, 9, CURDATE() - INTERVAL 7 DAY, 'hadir', NULL, 2),
(8, 10, CURDATE() - INTERVAL 7 DAY, 'alpha', NULL, 2),
(8, 11, CURDATE() - INTERVAL 7 DAY, 'hadir', NULL, 2);

-- ========================================
-- GRADES (Data Nilai Sample)
-- ========================================
INSERT INTO grades (class_id, student_id, jenis, judul, nilai, nilai_max, tanggal, catatan, recorded_by) VALUES
-- Nilai SMP MTK
(3, 1, 'tugas', 'Tugas 1 - Aljabar', 85, 100, CURDATE() - INTERVAL 14 DAY, 'Bagus', 2),
(3, 1, 'quiz', 'Quiz 1 - Persamaan Linear', 78, 100, CURDATE() - INTERVAL 7 DAY, NULL, 2),
(3, 2, 'tugas', 'Tugas 1 - Aljabar', 90, 100, CURDATE() - INTERVAL 14 DAY, 'Sangat Bagus', 2),
(3, 2, 'quiz', 'Quiz 1 - Persamaan Linear', 82, 100, CURDATE() - INTERVAL 7 DAY, NULL, 2),
(3, 3, 'tugas', 'Tugas 1 - Aljabar', 75, 100, CURDATE() - INTERVAL 14 DAY, 'Perlu ditingkatkan', 2),
(3, 3, 'quiz', 'Quiz 1 - Persamaan Linear', 70, 100, CURDATE() - INTERVAL 7 DAY, NULL, 2),
-- Nilai SMA MTK
(8, 7, 'tugas', 'Tugas 1 - Trigonometri', 88, 100, CURDATE() - INTERVAL 14 DAY, NULL, 2),
(8, 7, 'uts', 'UTS Matematika', 85, 100, CURDATE() - INTERVAL 21 DAY, NULL, 2),
(8, 8, 'tugas', 'Tugas 1 - Trigonometri', 92, 100, CURDATE() - INTERVAL 14 DAY, 'Excellent', 2),
(8, 8, 'uts', 'UTS Matematika', 90, 100, CURDATE() - INTERVAL 21 DAY, NULL, 2),
(8, 9, 'tugas', 'Tugas 1 - Trigonometri', 80, 100, CURDATE() - INTERVAL 14 DAY, NULL, 2),
(8, 10, 'tugas', 'Tugas 1 - Trigonometri', 78, 100, CURDATE() - INTERVAL 14 DAY, NULL, 2),
(8, 11, 'tugas', 'Tugas 1 - Trigonometri', 85, 100, CURDATE() - INTERVAL 14 DAY, NULL, 2);

-- ========================================
-- MATERIALS (Materi Pembelajaran Sample)
-- ========================================
INSERT INTO materials (class_id, judul, deskripsi, file_path, file_type, uploaded_by) VALUES
(3, 'Modul Aljabar Dasar', 'Materi dasar aljabar untuk SMP', NULL, 'pdf', 2),
(3, 'Latihan Soal Persamaan Linear', 'Kumpulan soal latihan', NULL, 'pdf', 2),
(8, 'Modul Trigonometri', 'Materi trigonometri lengkap untuk SMA', NULL, 'pdf', 2),
(8, 'Video Pembelajaran Sin Cos Tan', 'Link video pembelajaran', NULL, 'link', 2),
(4, 'Modul Fisika Dasar', 'Materi fisika untuk SMP', NULL, 'pdf', 3),
(9, 'Modul Kimia Organik', 'Materi kimia organik SMA', NULL, 'pdf', 3);
