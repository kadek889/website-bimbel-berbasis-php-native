# Sistem Informasi Bimbingan Belajar Sekolah

Aplikasi web untuk manajemen bimbingan belajar sekolah dengan sistem multi-role.

## 📌 Fitur Utama

### 👑 Admin
- Dashboard statistik (jumlah siswa, tutor, kelas)
- Manajemen User (CRUD Admin, Tutor, Siswa, Orang Tua)
- Manajemen Program Bimbel & Mata Pelajaran
- Manajemen Kelas & Jadwal
- Monitoring Kehadiran & Nilai
- Pengaturan Sistem

### 👨‍🏫 Tutor/Guru
- Dashboard Tutor
- Lihat Jadwal Mengajar
- Input Absensi Siswa
- Input Nilai & Evaluasi
- Upload Materi Bimbingan

### 🎓 Siswa
- Dashboard Siswa
- Lihat Jadwal Bimbingan
- Lihat Materi
- Lihat Nilai & Absensi
- Perkembangan Belajar

### 👨‍👩‍👧 Orang Tua/Wali
- Dashboard Orang Tua
- Monitoring Nilai Anak
- Monitoring Absensi Anak
- Laporan Perkembangan

## 🛠️ Teknologi

- **Backend:** PHP Native
- **Frontend:** HTML, CSS, Bootstrap 5
- **Database:** MySQL
- **Server:** Apache (Laragon/XAMPP)

## 📦 Instalasi

1. **Clone/Download** project ke folder `htdocs` atau `www`
   ```
   /laragon/www/bimbel/
   atau
   /xampp/htdocs/bimbel/
   ```

2. **Import Database**
   - Buka phpMyAdmin
   - Buat database baru: `db_bimbel`
   - Import file: `config/database.sql`

3. **Konfigurasi**
   - Edit `config/config.php`
   - Sesuaikan `BASE_URL` dengan URL aplikasi Anda
   - Edit `config/database.php` jika perlu ubah kredensial database

4. **Akses Aplikasi**
   ```
   http://localhost/bimbel/
   ```

## 🔐 Login Default

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@bimbel.com | admin123 |

## 📁 Struktur Folder

```
bimbel/
├── admin/              # Halaman admin
│   ├── dashboard.php
│   ├── users.php
│   ├── students.php
│   ├── tutors.php
│   ├── parents.php
│   ├── programs.php
│   ├── subjects.php
│   ├── classes.php
│   ├── schedules.php
│   ├── settings.php
│   └── profile.php
├── tutor/              # Halaman tutor
│   ├── dashboard.php
│   ├── attendances.php
│   └── grades.php
├── siswa/              # Halaman siswa
│   └── dashboard.php
├── ortu/               # Halaman orang tua
│   └── dashboard.php
├── assets/
│   ├── css/
│   │   └── style.css
│   └── uploads/
│       ├── foto/
│       └── materi/
├── config/
│   ├── config.php
│   ├── database.php
│   ├── database.sql
│   └── functions.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── sidebar_admin.php
│   ├── sidebar_tutor.php
│   ├── sidebar_siswa.php
│   └── sidebar_ortu.php
├── index.php
├── login.php
├── logout.php
└── README.md
```

## 🔒 Keamanan

- Password di-hash menggunakan `password_hash()`
- Session-based authentication
- Role-based access control
- Input sanitization

## 📝 Catatan

- Pastikan folder `assets/uploads/` memiliki permission write
- Untuk production, ubah `display_errors` ke `0`
- Backup database secara berkala

## 📄 License

MIT License

---

Dibuat dengan ❤️ untuk kemajuan pendidikan Indonesia
