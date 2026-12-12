# HADIR — Aplikasi Presensi Kelas

**HADIR** adalah singkatan dari **Halaman Absensi Digital Interaktif dan Responsif**. Proyek latihan ini memakai nama MA Al Hidayah, Termas, Baron, Nganjuk. **Data dan nama guru, siswa, akun, kelas, serta penugasan di aplikasi hanya contoh fiktif, bukan data resmi sekolah.**

Dibuat memakai **CodeIgniter 3.1.13, PHP, Bootstrap, dan MySQL/MariaDB**. CodeIgniter 3 dan pustaka aplikasi sudah ada dalam folder ini; **tidak perlu download CodeIgniter lagi**.

## 1. Isi folder yang penting

- `application/`, `system/`, `assets/`, `index.php`: aplikasi lengkap.
- `HADIR.sql`: **satu file SQL** untuk menyiapkan database baru atau menambah data contoh ke database HADIR lama.
- `DOKUMENTASI.md`: tahap perencanaan, perancangan, fitur, tabel, pengujian, dan penjelasan MVC untuk dipelajari.
- `SKETSA.html`: storyboard hitam-putih. Klik dua kali file ini untuk membukanya di browser.
- `dokumentasi/`: contoh tangkapan layar aplikasi dengan data fiktif. Ambil juga gambar dari instalasimu sendiri untuk laporan.

### 1. Data contoh

Ada 18 kelas: kelas 10–12, masing-masing MIPA 1–3 dan IPS 1–3. Tiap kelas diberi 5 siswa fiktif: **90 siswa**, ditambah **12 guru dan 1 administrator fiktif**. Ada contoh pembagian guru/mata pelajaran. Semua akun contoh baru mempunyai username dan kata sandi yang dibuat acak dan berbeda.

**Jika kamu sudah punya database HADIR lama:** SQL menambahkan data baru dan mempertahankan akun, password, kelas, sesi, presensi, dan profil lama; akun lama **tidak otomatis diacak**. Jika username atau nomor induk contoh baru sudah dipakai, entri yang bentrok dilewati. Jadi jumlah di database lama bisa lebih dari 90 siswa atau tidak persis sama. Ubah password akun lama dari menu **Kata sandi** atau hapus akun demo yang tidak diperlukan melalui menu yang tersedia sebelum demo online. **Jangan menghapus akun/data yang kamu perlukan.**

## 2. Yang perlu disiapkan di Windows

- **XAMPP** dengan Apache, PHP, dan MySQL/MariaDB. Kalau XAMPP yang lama sudah berjalan, kamu tidak perlu download lagi. Jika belum ada, unduh dari https://www.apachefriends.org/ dan ikuti petunjuk instalasinya. Langkah di bawah menganggap lokasinya `C:\xampp`.
- Browser, misalnya Chrome atau Edge.
- Untuk kamera HP melalui internet: **cloudflared** dan internet. Kalau cloudflared sudah berhasil kamu pakai, tidak perlu download ulang.
- **PowerShell** biasanya sudah tersedia di Windows/Lenovo. Tidak perlu download PowerShell.

## 3. Jika sudah ada aplikasi HADIR lama: backup dulu

> Jangan hapus folder atau database lama. Menggabungkan folder akan mengganti file yang namanya sama. Langkah backup ini penting, terutama jika kamu sudah mencoba scan dan punya data yang ingin disimpan.

1. Di File Explorer, buka `C:\xampp\htdocs\`. Salin folder `hadir` lama ke Desktop. Beri nama misalnya `backup_hadir_lama`.
2. Jalankan XAMPP Control Panel, klik **Start** pada Apache dan MySQL.
3. Buka `http://localhost/phpmyadmin`. Klik database **`hadir_db`** di kiri → **Export / Ekspor** → **Quick / Cepat** → format **SQL** → **Go / Kirim**. Simpan hasilnya di tempat aman. Backup ini bukan file SQL yang perlu kamu impor sekarang.
4. Kalau database yang kamu pakai ternyata **bukan `hadir_db`**, berhenti dan minta bantuan dulu. `HADIR.sql` memang berisi `USE hadir_db`, sehingga tidak mengikuti nama database lain yang dipilih di phpMyAdmin.

## 4. Salin folder lengkap

1. Klik kanan ZIP yang diunduh → **Extract All / Ekstrak Semua**.
2. Di XAMPP, hentikan **Apache** sementara.
3. Salin folder `hadir` hasil ekstrak ke `C:\xampp\htdocs\`.
4. Jika ditanya Windows, pilih **gabungkan folder** dan **ganti file yang namanya sama**. Jangan menghapus folder lama lebih dulu, agar file tambahan seperti foto lama tetap ada.
5. Pastikan ada file `C:\xampp\htdocs\hadir\index.php`. Jangan sampai menjadi `hadir\hadir\index.php`.
6. **Jika kamu memakai aplikasi lama:** dari folder backup, salin kedua file di bawah ke `C:\xampp\htdocs\hadir\application\config\` dan pilih ganti. Ini menjaga pengaturan dan kunci aplikasi lamamu.

```text
backup_hadir_lama\application\config\config.php
backup_hadir_lama\application\config\database.php
```

Jika sebelumnya kamu mengubah pengaturan secara khusus dan aplikasi/tunnel gagal sesudah pembaruan, minta bantuan. Jangan kirim isi file yang memuat kata sandi atau kunci.

## 5. Impor satu SQL

1. Hidupkan lagi **Apache** dan **MySQL** pada XAMPP.
2. Buka `http://localhost/phpmyadmin`.
3. Klik database **`hadir_db`** jika sudah ada. Jika belum ada, pada halaman utama phpMyAdmin pilih tab **Import**; akun MySQL perlu izin membuat database (biasanya tersedia pada root XAMPP).
4. Pilih **Import / Impor** → **Choose File / Pilih File** → pilih:

```text
C:\xampp\htdocs\hadir\HADIR.sql
```

5. Klik **Go / Kirim** dan tunggu sampai muncul pesan berhasil. Jika ada error, **jangan hapus database**. Foto/catat pesan error dan minta bantuan.
6. SQL ini tidak menjalankan `DROP`, `TRUNCATE`, atau `DELETE`. Ia membuat struktur yang belum ada, menambahkan peran administrator dan kolom sesi, serta memasukkan data contoh tanpa sengaja mereset akun lama. Perubahan struktur tetap perlu backup terlebih dahulu.

Untuk instalasi baru, pengaturan bawaan adalah MySQL `localhost`, username `root`, password kosong, database `hadir_db`. Jika XAMPP milikmu berbeda, pengaturan lokal ada di `application/config/database.php`. Jangan mempublikasikan password database.

## 6. Buka dan masuk

1. Di laptop buka `http://localhost/hadir/index.php/app/login`.
2. Pada layar sambutan, klik **Mulai**. Pilih **Administrator**, **Guru**, atau **Siswa** di jendela tengah. Kamu juga bisa mengganti pilihan dengan tombol **Pilih** pada formulir.
3. Cari akun contoh di file:

```text
C:\xampp\htdocs\hadir\application\private_media\AKUN_CONTOH_RAHASIA.txt
```

4. File tersebut berisi `NAMA | USERNAME | PASSWORD | KELAS / MAPEL`. Pilih akun sesuai peran, lalu ketik username dan password-nya. Nama dan gelar guru juga hanya contoh fiktif.
5. Kalau memakai akun lama, tetap gunakan password lama dan pilih peran yang sesuai. Jika kamu sudah pernah mengganti password, password dalam daftar contoh tidak otomatis mengikuti perubahan itu.
6. Jika masih terlihat desain lama, tekan **Ctrl + F5** di laptop atau bersihkan cache browser.

**Penting:** file akun contoh dan password lama yang sudah pernah dibagikan bukan rahasia lagi. Untuk demo internet, ganti password akun yang aktif dan akun lama yang masih bisa digunakan; jangan gunakan data/foto pribadi. Tutup tunnel segera setelah selesai. Ini aplikasi tugas, bukan sistem produksi.

## 7. Apa saja yang bisa dilakukan?

- **Administrator:** ringkasan, melihat daftar/profil guru dan siswa, memantau aktivitas akun, data kelas, pembagian mengajar, sesi dan presensi, serta mengedit profilnya sendiri. Daftar aktivitas diperbarui sekitar 10 detik.
- **Guru:** mengelola kelas, siswa, sesi dan presensi; membuat QR; melihat pembagian mengajar dan mengedit profil/foto sendiri.
- **Siswa:** edit profil/foto, scan QR, dan melihat presensi terbaru.
- Kotak cari di atas mencari menu dan sebagian data sesuai peran. Kotak pencarian pada daftar menyaring baris yang terlihat.
- Saat membuat sesi, pilih kelas dan guru serta isi mata pelajaran. Daftar pembagian mengajar adalah **data contoh**, bukan jadwal resmi. Sistem tugas ini belum membatasi guru hanya pada kelas yang ditugaskan kepadanya.
- Status **Baru aktif** menunjukkan ada koneksi akun dalam 90 detik terakhir; bukan bukti orangnya hadir di kelas.
- Tombol `?` adalah **panduan berbasis jawaban yang sudah disiapkan**, bukan chatbot AI generatif dan tidak butuh API key.
- QR berganti sekitar 15 detik. QR tidak dapat menjamin siswa tidak bolos, tidak bisa mencegah foto/screenshot saat kode masih aktif, dan tidak mencegah titip absen.

### Alur scan contoh

1. Guru memilih **Sesi & QR** → **Buat sesi** → pilih salah satu kelas, misalnya `10 MIPA 1` → isi mata pelajaran, guru, dan tanggal → simpan.
2. Cari sesi tersebut → klik **Buka & tampilkan QR** dan biarkan tampil di laptop.
3. Di HP, masuk sebagai siswa **dari kelas yang sama** → **Scan presensi** → **Mulai kamera** → izinkan kamera → arahkan ke QR terbaru di laptop.
4. Guru atau administrator memeriksa **Data presensi**. Tutup sesi setelah selesai. Jika kamera tidak dapat dipakai, guru bisa memasukkan catatan presensi secara manual.

## 8. Menjalankan scan di HP: PowerShell dan HTTPS

HP biasanya membutuhkan halaman **HTTPS** untuk menggunakan kamera. `localhost` di HP bukan laptop. Cara demo berikut menggunakan Cloudflare Quick Tunnel, layanan pihak ketiga yang butuh internet dan bisa mengalami gangguan. Jangan gunakan untuk produksi.

### Cara membuka PowerShell di Lenovo

Tekan tombol bergambar **Windows**, ketik `PowerShell`, lalu klik **Windows PowerShell**. Tidak perlu memilih Run as administrator.

### PowerShell pertama — server HADIR

Pastikan MySQL XAMPP sudah aktif. Ketik perintah berikut satu per satu, tekan Enter setiap baris:

```powershell
cd C:\xampp\htdocs\hadir
& "C:\xampp\php\php.exe" -S 127.0.0.1:8088 router-demo.php
```

Biarkan jendela pertama tetap terbuka. Di browser laptop, tes `http://127.0.0.1:8088/index.php/app/login`.

### PowerShell kedua — cloudflared

Kalau belum punya cloudflared, buka panduan resmi https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/downloads/ . Pilih Windows sesuai jenis sistem di **Settings → System → About → System type**; kebanyakan laptop Intel/AMD 64-bit memakai AMD64. Buat folder `C:\hadir-tools`, pindahkan file ke situ, dan beri nama `cloudflared.exe` (jangan sampai namanya menjadi `.exe.exe`).

Buka **PowerShell kedua**, lalu ketik:

```powershell
cd C:\hadir-tools
.\cloudflared.exe tunnel --url http://127.0.0.1:8088
```

Tunggu alamat `https://...trycloudflare.com` dan baris `Registered tunnel connection`. Pada HP, buka alamat itu lalu tambahkan `/index.php/app/login` — **tidak ada `/hadir`** dalam alamat tunnel ini. Jika belum bisa dibuka, tunggu sebentar lalu muat ulang.

Jika muncul `context deadline exceeded`, coba lagi atau coba internet lain/hotspot. Jika pre-check gagal tetapi kemudian muncul **Registered tunnel connection**, coba alamatnya: pemeriksaan awal tidak selalu menggambarkan koneksi akhirnya. Jangan mematikan firewall atau antivirus. Minta bantuan pengelola jaringan jika koneksi diblokir.

Alamat tunnel membuka aplikasi demo ke internet bagi siapa saja yang tahu alamatnya. Gunakan data fiktif, ubah password akun contoh dan akun lama yang aktif, jangan bagikan alamat sembarangan, dan tutup tunnel setelah selesai. Server `router-demo.php` membatasi jalur yang tersedia; **jangan** men-tunnel seluruh Apache/XAMPP port 80 atau phpMyAdmin.

**Selesai demo:** tekan `Ctrl + C` di masing-masing PowerShell, lalu jendelanya boleh ditutup. Saat mau demo lagi, jalankan kedua perintah kembali; alamat tunnel biasanya berubah.



## 9. Jika ada masalah

- **Database gagal:** pastikan MySQL hidup, `HADIR.sql` diimpor tanpa error, dan nama database `hadir_db`. Jangan menghapus database tanpa backup.
- **Salah username/password:** pilih peran yang benar. Periksa file akun contoh; akun lama tetap memakai password lama. Jika akun baru bentrok dengan username/NIS lama, SQL melewatinya.
- **Foto profil gagal:** JPG/PNG maksimal 2 MB dan PHP GD harus aktif. Pada XAMPP, buka Apache → Config → `php.ini`, cari `extension=gd`; jika masih diawali `;`, aktifkan, simpan dan restart Apache. Jangan ubah bagian lain bila tidak yakin.
- **Kamera tidak terbuka:** gunakan HTTPS pada HP, izinkan kamera, dan pastikan siswa serta sesi berada di kelas yang sama. Scan QR terbaru.
- **Tautan HP malah kembali ke localhost:** konfigurasi `config.php` lama mungkin memakai alamat tetap. Minta bantuan menyesuaikan base URL; jangan kirim isi kunci atau password.
- **Data atau jumlah lama berbeda:** SQL menambahkan data dan tidak menghapus data lama. Jika kelas/siswa contoh sudah pernah ada, jumlahnya bisa bertambah.