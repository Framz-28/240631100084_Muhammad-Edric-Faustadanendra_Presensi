# Dokumentasi proyek HADIR

**Nama:** isi sendiri  
**NIM:** isi sendiri  
**Mata kuliah:** Pemrograman CMS  
**Video demonstrasi (jika diminta):** isi tautan sendiri

HADIR = **Halaman Absensi Digital Interaktif dan Responsif**. Proyek contoh memakai nama MA Al Hidayah, Termas, Baron, Nganjuk. Seluruh identitas guru dan siswa serta pembagian mengajar dalam paket adalah **data fiktif**, bukan data resmi.

## Tahap 1 — Perencanaan

- **Masalah:** pencatatan kehadiran secara manual dapat memakan waktu dan menyulitkan pencarian catatan pertemuan.
- **Calon pengguna:** administrator sekolah, guru, dan siswa.
- **Tujuan:** membantu mencatat dan mencari kehadiran per kelas dengan data tersimpan di MySQL/MariaDB.
- **Fitur utama:** akun tiga peran; CRUD kelas, siswa, sesi, dan presensi; QR berjangka; profil; pencarian; pemantauan aktivitas perkiraan; dan panduan bawaan.
- **Data contoh:** 18 kelas × 5 siswa = 90 siswa fiktif; 12 guru dan 1 administrator. Data lama tetap ada saat diperbarui sehingga jumlahnya bisa berbeda.
- **Batasan:** proyek pembelajaran, bukan aplikasi produksi. Pengampu dan kelas contoh bukan jadwal resmi. Guru belum dibatasi hanya ke kelas yang ditugaskan. QR tidak menjamin siswa hadir fisik dan tidak mencegah screenshot saat kode aktif.

## Tahap 2 — Perancangan

Lihat `SKETSA.html` di browser untuk storyboard monokrom: halaman sambutan/login dan pilihan peran, beranda, daftar data, QR guru, dan scan HP.

| Tabel | Kolom utama | Fungsi |
|---|---|---|
| `users` | `id` PK, `name`, `username`, `password_hash`, `role` | Akun administrator, guru, dan siswa. |
| `classes` | `id` PK, `name`, `info` | Kelas. |
| `students` | `id` PK, `user_id`, `class_id`, `nis`, `name` | Data siswa dan hubungan akun/kelas. |
| `class_teaching` | `id` PK, `class_id`, `teacher_user_id`, `subject` | Contoh pembagian guru dan mapel untuk kelas. |
| `sessions` | `id` PK, `class_id`, `title`, `subject`, `teacher_user_id`, `meeting_date`, `is_open`, `secret` | Sesi pertemuan dan token QR. |
| `attendance` | `id` PK, `session_id`, `student_id`, `status`, `notes`, `recorded_at` | Catatan presensi siswa. |
| `student_profiles` | `student_id` PK, `bio`, `avatar_filename`, `updated_at` | Profil siswa. |
| `staff_profiles` | `user_id` PK, `bio`, `avatar_filename`, `updated_at` | Profil guru/administrator. |
| `user_activity` | `user_id` PK, `last_seen` | Perkiraan waktu akun terakhir terhubung. |

PK = primary key; beberapa kolom berisi ID yang menghubungkan tabel. `sessions.teacher_user_id` dapat kosong untuk mempertahankan sesi lama.

## Tahap 3 — Implementasi dan alur MVC

- **View** `application/views/hadir/` menampilkan formulir, tabel, login, dan halaman lainnya.
- **Controller** `application/controllers/App.php` menerima permintaan, mengecek peran dan input, lalu memanggil model/database dan memilih view.
- **Model** `application/models/Hadir_model.php` membantu membaca dan menyimpan data dengan query builder.
- Contoh tambah sesi: guru mengisi formulir → controller memvalidasi kelas, tanggal, guru, dan mapel → data disimpan di tabel `sessions` → daftar sesi ditampilkan.
- Contoh scan: guru membuka sesi → server membuat token HMAC yang berganti 15 detik → siswa memindai → controller memeriksa token, kelas, sesi, dan duplikasi → tabel `attendance` diperbarui.
- Aktivitas akun diperbarui saat aplikasi berkomunikasi dengan server. Status “Baru aktif” hanya perkiraan koneksi 90 detik terakhir, bukan kehadiran fisik.

## Tahap 4 — Pengujian

Lakukan dan catat sendiri hasil sebenarnya di laptop dan HP:

| Uji | Yang diperiksa | Hasil di perangkat sendiri |
|---|---|---|
| Login | Pilih peran dan masuk dengan akun yang cocok; peran salah ditolak | Isi sendiri |
| CRUD | Tambah, lihat, ubah, konfirmasi hapus kelas/siswa/sesi/presensi | Isi sendiri |
| Validasi | Kolom wajib, username unik, kelas sesuai, presensi ganda | Isi sendiri |
| Profil | Guru dan siswa mengubah nama/bio/foto | Isi sendiri |
| Admin | Melihat data guru dan siswa, siswa tidak membuka halaman admin | Isi sendiri |
| QR | Guru buka sesi, siswa kelas yang sama scan, scan ulang ditolak | Isi sendiri |
| Tampilan | Laptop, HP, pencarian, gerak dan navigasi | Isi sendiri |

## Contoh tampilan

Gambar dari lingkungan uji dengan data fiktif. Ambil screenshot sendiri untuk bukti instalasimu, termasuk tambah, ubah, dan dialog konfirmasi hapus.

![Halaman masuk](dokumentasi/masuk.png)
![Beranda](dokumentasi/beranda.png)
![Daftar siswa](dokumentasi/siswa.png)
![Tampilan HP](dokumentasi/hp.png)

## Tahap 5 — Pengumpulan dan demonstrasi

1. Isi nama dan NIM, buat screenshot dari aplikasi yang benar-benar kamu uji, dan jika diminta tambahkan tautan video.
2. Jelaskan masalah, peran, struktur tabel dan MVC; tunjukkan CRUD serta scan dalam 3–5 menit atau sesuai arahan dosen.
3. Ikuti langkah GitHub dan keamanan data pada `README.md`. Nama repository/berkas ikuti format `NIM_Nama_TemaProyek` yang ditetapkan dosen, dan kirim tautan melalui LMS.
4. Tulis serta jelaskan bantuan AI dan sumber yang dipakai. Rancangan, kode, dokumentasi, dan gambar awal proyek ini dibantu Notion AI/generasi gambar AI; daftar pustaka ada di README. Pahami dan uji pekerjaanmu sendiri sebelum mengumpulkan.
