# LAPORAN TUGAS PROYEK BASIS DATA II

## GLOW-IN: Forum Komunitas dan Booking Konsultasi Spesialis

**Disusun oleh**<br>
Kelompok [nomor] | Kelas [kelas]

| No. | NIM | Nama Mahasiswa |
| --- | --- | --- |
| 1 | 607012530006 | Rafi Fauzan Hermansah |
| 2 | [NIM anggota 2] | [Nama anggota 2] |
| 3 | [NIM anggota 3] | [Nama anggota 3] |

**Dosen Pengampu:** [Nama dosen]

PROGRAM STUDI D3 SISTEM INFORMASI<br>
FAKULTAS ILMU TERAPAN<br>
UNIVERSITAS TELKOM<br>
Semester Ganjil 2026/2027

> **Status naskah:** draf substantif berdasarkan source code dan `database.sql`. Isian identitas kelompok, ERD visual, bukti eksekusi MySQL, serta implementasi dan bukti MongoDB masih perlu dilengkapi sebelum dikumpulkan. Pembayaran yang tersedia di aplikasi adalah simulasi akademik, bukan transaksi uang sungguhan.

# BAB 1 | PENDAHULUAN

## 1.1 Latar Belakang dan Studi Kasus

GLOW-IN adalah aplikasi web komunitas bertema dukungan kesehatan mental. Aplikasi menyediakan ruang bagi anggota komunitas untuk berbagi tulisan, memberi komentar, berinteraksi melalui fitur sosial, dan menemukan spesialis yang menyediakan jadwal konsultasi. Data akun dan interaksi disimpan secara terstruktur agar konten, pemilik, waktu aktivitas, serta status penanganan laporan dapat ditelusuri.

Pada media sosial umum, cerita dan diskusi mengenai kesehatan mental dapat bercampur dengan berbagai jenis konten lain. Informasi juga tersebar di beberapa kanal sehingga pengguna kesulitan menemukan diskusi yang relevan dan mengelola interaksi secara terpusat. Calon klien yang ingin mencari konsultasi dapat menghadapi kesulitan lain: jadwal dan harga perlu diketahui dari penyedia layanan, sedangkan permintaan yang disampaikan melalui banyak kanal berisiko terlewat atau berbenturan.

GLOW-IN dirancang untuk memusatkan sebagian proses tersebut. Postinger dapat membuat postingan dan komentar, mengikuti akun lain, menyukai postingan, mengirim pesan, mengajukan booking pada jadwal yang tersedia, dan melaporkan konten. Spesialis dapat mengelola jadwal serta menanggapi booking. Admin dapat memantau laporan. Contoh alur yang menjadi dasar rancangan adalah seorang pengguna yang ingin berdiskusi sekaligus mencari waktu konsultasi; permintaan booking dan statusnya perlu tercatat agar kedua pihak mengetahui apakah permintaan masih menunggu, diterima, ditolak, atau sudah terkonfirmasi.

GLOW-IN bukan layanan darurat dan tidak menggantikan layanan kesehatan profesional. Aplikasi tidak menyimpan rekam medis atau diagnosis. Verifikasi izin praktik dan pembayaran nyata tidak termasuk kemampuan aplikasi saat ini.

## 1.2 Tujuan Pengembangan Aplikasi

Tujuan pengembangan GLOW-IN adalah:

1. Memusatkan data akun, profil, postingan, komentar, dan aktivitas sosial komunitas.
2. Mendukung komunikasi pengguna melalui pesan dan notifikasi.
3. Memungkinkan spesialis menyediakan slot jadwal dengan harga dan postinger mengajukan booking.
4. Mencatat status booking serta snapshot harga dan biaya platform untuk keperluan simulasi alur transaksi.
5. Menyediakan mekanisme pelaporan konten dan status tindak lanjut oleh admin.
6. Menyediakan struktur data yang dapat dipakai untuk menghasilkan informasi aktivitas komunitas, booking, dan laporan.

## 1.3 Ruang Lingkup dan Batasan

Ruang lingkup aplikasi meliputi autentikasi berbasis sesi, profil pengguna, postingan, komentar, like, follow, pesan, notifikasi, laporan, daftar spesialisasi, jadwal spesialis, booking, serta pembayaran simulasi.

Peran yang digunakan adalah `postinger`, `spesialis`, dan `admin`. Basis data relasional yang disertakan menggunakan MySQL/InnoDB dan didefinisikan melalui `database.sql`.

Batasan implementasi:

- Pembayaran hanya berupa **mockup/simulasi**. Aksi simulasi mengubah status pembayaran menjadi `paid` dan booking menjadi `confirmed` agar alur chat dapat diuji; tidak ada gateway, pemindahan uang, webhook, pencairan dana, atau refund nyata.
- Chat booking dapat digunakan setelah booking terkonfirmasi dan pembayaran simulasi tercatat berhasil. Aplikasi juga memiliki pesan umum.
- Fee platform 5,5% adalah kebijakan simulasi untuk tugas, bukan komisi yang benar-benar dipungut.
- Tidak ditemukan tabel atau alur pengajuan/verifikasi izin praktik pada skema yang ditelaah; karena itu verifikasi spesialis tidak dinyatakan sebagai fitur terimplementasi.
- Tabel `categories` dan kolom `posts.category_id` tersedia di skema. Form posting yang ditelaah tidak menampilkan pilihan kategori, sehingga penggunaan kategori pada antarmuka perlu dianggap terbatas.
- Aplikasi bukan layanan krisis, tidak mengelola rekam medis, dan tidak menyelenggarakan sesi konsultasi.
- MongoDB belum ditemukan sebagai implementasi pada source code. Bab 4 di bawah merupakan rancangan yang diusulkan, bukan bukti basis data MongoDB yang sudah berjalan.

## 1.4 Pengguna dan Fitur Aplikasi

| Pengguna/aktor | Fitur aplikasi | Data/informasi yang dikelola |
| --- | --- | --- |
| Postinger | Mengelola profil; membuat dan mengelola postingan/komentar; like dan follow; mengirim pesan; melihat notifikasi; mencari spesialis dan slot; mengajukan, membatalkan, serta membayar booking secara simulasi; melaporkan konten | `users`, `posts`, `comments`, `likes`, `follows`, `messages`, `notifications`, `schedules`, `bookings`, `reports` |
| Spesialis | Mengelola profil dan spesialisasi; membuat/mengelola slot jadwal; menerima atau menolak booking; menandai booking selesai; berkomunikasi setelah booking terkonfirmasi | `users`, `specialties`, `schedules`, `bookings`, `messages`, `notifications` |
| Admin | Memantau dan menindaklanjuti laporan serta mengelola aktivitas administratif yang tersedia pada antarmuka | `users`, `posts`, `comments`, `reports`, `categories` |

# BAB 2 | ANALISIS KEBUTUHAN DATA DAN INFORMASI

## 2.1 Proses Bisnis Aplikasi

### A. Akun dan aktivitas komunitas

Pengguna mendaftar atau masuk ke aplikasi. Sistem mengidentifikasi pengguna melalui sesi dan perannya. Postinger dapat membuat postingan, memberikan komentar, menyukai postingan, mengikuti akun, serta membaca notifikasi. Postingan menyimpan pemilik, isi, waktu pembuatan, status anonim, dan opsional gambar/kategori. Komentar mengacu ke postingan dan pengguna. Like dan follow dicatat sebagai relasi antar pengguna/postingan.

### B. Booking konsultasi

1. Spesialis membuat slot berisi tanggal, waktu mulai/selesai, dan harga. Slot yang dapat dipesan harus tersedia, harganya valid, waktu mulai minimal tiga jam dari waktu pemesanan, dan waktu selesai setelah waktu mulai.
2. Postinger memilih slot dan mengirim permintaan beserta catatan opsional. Sistem membaca dan mengunci slot dalam transaksi, menghitung fee simulasi 5,5%, menyimpan snapshot harga/fee/total, memberi status `pending_specialist`, dan menahan slot.
3. Spesialis menerima atau menolak permintaan. Respons dibatasi oleh tenggat. Jika ditolak, booking berstatus `rejected` dan slot dibuka kembali. Jika diterima, booking menjadi `pending_payment` dengan tenggat pembayaran.
4. Postinger dapat melakukan pembayaran simulasi sebelum tenggat. Jika berhasil, status menjadi `confirmed` dan `paid`, slot menjadi `booked`, lalu chat antara kedua peserta booking dapat digunakan. Jika tenggat berakhir, booking menjadi `expired` dan slot dapat dibuka kembali.
5. Spesialis dapat menandai booking terkonfirmasi sebagai `completed`. Pembatalan dan refund uang nyata belum didukung; enum `refund_pending`/`refunded` pada skema belum membuktikan adanya proses refund.

### C. Pelaporan konten

Pengguna mengirim laporan terhadap pengguna, postingan, atau komentar dengan alasan. Laporan memiliki status penanganan seperti `menunggu`, `diproses`, dan `selesai`. Target laporan disimpan secara polimorfik melalui `reported_type` dan `reported_id`; pasangan ini tidak memiliki foreign key langsung ke semua tabel target.

## 2.2 Aturan Bisnis (Business Rules)

1. Satu akun memiliki satu `id` unik dan satu `username` unik; peran akun adalah `postinger`, `spesialis`, atau `admin`.
2. Satu spesialisasi dapat direferensikan oleh banyak pengguna; `users.specialty_id` bersifat opsional dan merujuk ke `specialties.id`.
3. Satu pengguna dapat membuat banyak postingan dan komentar. Satu komentar terkait ke satu postingan dan satu pengguna.
4. Satu pasangan pengguna–postingan hanya boleh memiliki satu like (`UNIQUE(user_id, post_id)`). Satu pasangan follower–following hanya boleh memiliki satu relasi follow (`UNIQUE(follower_id, following_id)`).
5. Satu spesialis dapat memiliki banyak jadwal. Jadwal menyimpan harga sesi; harga booking disalin sebagai snapshot sehingga perubahan harga jadwal tidak mengubah booking lama.
6. Satu booking dimiliki satu postinger dan mengacu ke satu jadwal. Slot ditahan ketika booking menunggu keputusan/pembayaran, menjadi `booked` setelah simulasi sukses, dan dibuka kembali jika permintaan ditolak/dibatalkan/kedaluwarsa.
7. Fee simulasi sebesar 550 basis points (5,5%) dari harga sesi, dibulatkan ke atas dengan minimum Rp1. Total pemesan adalah harga sesi ditambah fee. Nilai ini tidak merepresentasikan biaya gateway atau transfer dana nyata.
8. Slot hanya dapat dipesan bila tersedia, harga positif, dan waktu mulai setidaknya tiga jam dari waktu pemesanan. Spesialis memiliki batas respons maksimal 24 jam; setelah menerima booking, tenggat pembayaran maksimal 30 menit, dengan penyesuaian agar pembayaran selesai sebelum waktu sesi.
9. Status booking dan pembayaran disimpan terpisah. Status booking: `pending_specialist`, `pending_payment`, `confirmed`, `completed`, `rejected`, `cancelled`, `expired`, `cancellation_requested`. Status pembayaran: `unpaid`, `pending`, `paid`, `failed`, `expired`, `cancelled`, `refund_pending`, `refunded`.
10. Status jadwal: `available`, `held`, `booked`. Pesan konsultasi hanya dapat dikirim oleh peserta booking yang `confirmed`/`completed` dan berstatus pembayaran `paid`.
11. Status laporan: `menunggu`, `diproses`, `selesai`. `reported_type` menentukan jenis target, sedangkan `reported_id` memuat ID target.

## 2.3 Kebutuhan Data

| Kelompok data | Data yang dibutuhkan | Kegunaan |
| --- | --- | --- |
| Master | Pengguna, peran, profil, spesialisasi, kategori | Identitas, pengelompokan peran, dan referensi dasar aplikasi |
| Konten komunitas | Postingan, komentar, like | Menyimpan diskusi dan reaksi terhadap konten |
| Relasi sosial | Follow | Menghubungkan akun pengikut dan akun yang diikuti |
| Booking | Jadwal, harga sesi, booking, snapshot fee/total, deadline, catatan dan status | Mengelola ketersediaan slot dan tahapan pemesanan |
| Komunikasi | Pesan, penerima/pengirim, status baca, notifikasi | Mendukung percakapan dan pemberitahuan aktivitas |
| Moderasi | Laporan, pelapor, jenis/ID target, alasan dan status | Menelusuri laporan serta progres penanganannya |
| Data pendukung | API key, waktu pembuatan, jumlah poin, gambar, status anonim | Autentikasi API, pengurutan/rekap aktivitas, dan tampilan aplikasi |

## 2.4 Kebutuhan Informasi

| ID | Kebutuhan informasi | Pengguna/tujuan | Kriteria dan keluaran |
| --- | --- | --- | --- |
| I-01 | Apa saja postingan terbaru beserta pemilik tampilan, jumlah komentar, dan reaksi? | Postinger; menjelajahi forum | Urutkan `created_at` menurun; tampilkan isi, gambar, status anonim, jumlah komentar/like |
| I-02 | Berapa jumlah postingan dan interaksi per pengguna? | Admin; memantau aktivitas | Kelompokkan berdasarkan pengguna dan periode; hitung post, komentar, like/follow bila diperlukan |
| I-03 | Slot spesialis mana yang tersedia dan dapat dipesan, beserta total biaya simulasi? | Postinger; memilih konsultasi | Filter slot `available`, harga positif, waktu minimal tiga jam; keluarkan harga sesi, fee, total, tanggal dan jam |
| I-04 | Apa status dan tenggat setiap booking milik postinger atau spesialis? | Kedua peserta booking | Filter berdasarkan pemilik/peran; keluarkan status booking, status pembayaran, waktu sesi, harga snapshot dan deadline |
| I-05 | Berapa booking per status pada rentang tanggal tertentu? | Admin/spesialis; memantau permintaan | Kelompokkan jumlah booking berdasarkan status dan tanggal; pembayaran simulasi dipisahkan dari booking |
| I-06 | Laporan apa yang masih menunggu atau sedang diproses? | Admin; menindaklanjuti moderasi | Filter `reports.status`; keluarkan pelapor, jenis target, ID target, alasan dan tanggal |
| I-07 | Pesan apa yang terdapat pada percakapan antara dua pengguna? | Pengguna; melanjutkan komunikasi | Filter dua peserta; urutkan waktu pesan; chat booking hanya bagi peserta booking terkonfirmasi/selesai dan dibayar secara simulasi |

# BAB 3 | PERANCANGAN DAN IMPLEMENTASI BASIS DATA RELASIONAL

## 3.1 Entity Relationship Diagram (ERD/EERD)

Relasi utama yang diturunkan dari `database.sql`:

```text
specialties 1 ─── 0..N users
users       1 ─── 0..N posts
categories  1 ─── 0..N posts       (category_id pada posts opsional)
users       1 ─── 0..N comments
posts       1 ─── 0..N comments
users       1 ─── 0..N likes       (likes juga mengacu ke posts)
posts       1 ─── 0..N likes
users       1 ─── 0..N follows     (sebagai follower maupun following)
users       1 ─── 0..N schedules   (sebagai spesialis)
users       1 ─── 0..N bookings    (sebagai postinger)
schedules   1 ─── 0..N bookings
users       1 ─── 0..N messages    (sebagai sender maupun receiver)
users       1 ─── 0..N notifications (sebagai pemilik maupun actor)
users       1 ─── 0..N reports     (sebagai reporter)
```

**Gambar 3.1.** Diagram teks di atas merangkum relasi foreign key. Untuk naskah Word final, diagram ERD visual perlu dibuat dan disisipkan dengan atribut, PK/FK, kardinalitas, serta opsionalitas. Tabel `reports` tidak memiliki FK untuk target laporan karena target disimpan sebagai pasangan polimorfik `reported_type`/`reported_id`.

## 3.2 Skema Relasional dan Normalisasi

Skema menggunakan primary key numerik pada setiap entitas. Foreign key menjaga integritas relasi antara akun, postingan, komentar, jadwal, booking, pesan, notifikasi dan laporan. Tabel `likes` dan `follows` mewakili relasi many-to-many; pasangan kolom terkait diberi constraint unik untuk mencegah duplikasi.

Struktur secara umum mendukung 3NF: atribut setiap tabel menggambarkan entitas/relasi yang ditentukan primary key; data spesialisasi dipisah ke `specialties`; komentar, pesan, notifikasi, dan interaksi tidak disimpan sebagai daftar berulang di kolom akun. Booking menyimpan `price_amount`, `platform_fee_rate_bps`, `platform_fee_amount`, dan `total_amount` sebagai snapshot transaksi. Pengulangan nilai harga pada booking merupakan denormalisasi yang disengaja agar nilai yang disetujui tetap dapat ditelusuri jika harga jadwal berubah.

Batasan desain yang perlu dipertimbangkan: tabel `reports` hanya mengunci relasi ke pelapor, bukan ke baris objek yang dilaporkan; integritas target harus dijaga oleh aplikasi. Selain itu, `categories.name` tidak memiliki constraint unik pada DDL saat ini. Status transaksi dibatasi oleh ENUM, sehingga nilai aplikasi harus sama persis dengan nilai skema.

## 3.3 Struktur Tabel / Kamus Data

Ringkasan berikut berasal dari deklarasi pada `database.sql`; panjang dan tipe data harus dicocokkan kembali dengan hasil `SHOW CREATE TABLE` pada database yang benar-benar digunakan.

### Tabel `users` — akun dan profil

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID pengguna |
| `username` | VARCHAR(50) | - | NOT NULL, UNIQUE | Nama akun |
| `password` | VARCHAR(255) | - | NOT NULL | Hash kata sandi |
| `name` | VARCHAR(100) | - | NULL | Nama tampilan |
| `bio` | TEXT | - | NULL | Biografi |
| `location` | VARCHAR(100) | - | NULL | Lokasi profil |
| `profile_pic` | VARCHAR(255) | - | NULL/default | Lokasi foto profil |
| `header_pic` | VARCHAR(255) | - | NULL/default | Lokasi gambar header |
| `role` | ENUM | - | Default `postinger` | `postinger`, `spesialis`, `admin` |
| `specialty_id` | INT | FK | NULL | Referensi `specialties.id`, ON DELETE SET NULL |
| `points` | INT | - | Default 0 | Poin pengguna |
| `is_anonymous` | BOOLEAN | - | Default FALSE | Preferensi anonimitas |
| `profile_pos` | VARCHAR(50) | - | Default | Posisi foto profil |
| `header_pos` | VARCHAR(50) | - | Default | Posisi gambar header |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu pembuatan akun |
| `api_key` | VARCHAR(64) | - | NULL, UNIQUE | Kolom tambahan pada bagian akhir SQL |

### Tabel `categories` — kategori diskusi

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID kategori |
| `name` | VARCHAR(100) | - | NOT NULL | Nama kategori |
| `description` | TEXT | - | NULL | Deskripsi |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu pembuatan |

### Tabel `posts` — postingan

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID postingan |
| `user_id` | INT | FK | NOT NULL | Referensi `users.id`, ON DELETE CASCADE |
| `category_id` | INT | FK | NULL | Referensi `categories.id`, ON DELETE SET NULL |
| `content` | TEXT | - | NOT NULL | Isi postingan |
| `image` | VARCHAR(255) | - | NULL | Referensi/lokasi gambar |
| `is_anonymous` | BOOLEAN | - | Default FALSE | Penanda posting anonim |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu posting |

### Tabel `comments` — komentar

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID komentar |
| `post_id` | INT | FK | NOT NULL | Referensi `posts.id`, ON DELETE CASCADE |
| `user_id` | INT | FK | NOT NULL | Referensi `users.id`, ON DELETE CASCADE |
| `comment_text` | TEXT | - | NOT NULL | Isi komentar |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu komentar |

### Tabel `specialties` — spesialisasi

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID spesialisasi |
| `name` | VARCHAR(100) | - | NOT NULL | Nama bidang |
| `description` | TEXT | - | NULL | Deskripsi bidang |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu pembuatan |

### Tabel `schedules` — jadwal spesialis

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID slot |
| `spesialis_id` | INT | FK | NOT NULL | Referensi `users.id`, ON DELETE CASCADE |
| `available_date` | DATE | - | NOT NULL | Tanggal konsultasi |
| `start_time` | TIME | - | NOT NULL | Waktu mulai |
| `end_time` | TIME | - | NOT NULL | Waktu selesai |
| `price_amount` | BIGINT UNSIGNED | - | NOT NULL, default 0 | Harga sesi dalam rupiah |
| `status` | ENUM | - | NOT NULL, default `available` | `available`, `held`, `booked` |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: `idx_schedules_availability(status, available_date, start_time)`.

### Tabel `bookings` — pemesanan

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID booking |
| `postinger_id` | INT | FK | NOT NULL | Pemesan; referensi `users.id` |
| `schedule_id` | INT | FK | NOT NULL | Referensi `schedules.id` |
| `status` | ENUM | - | NOT NULL | Status booking sesuai aturan bisnis 2.2 |
| `payment_status` | ENUM | - | NOT NULL | Status pembayaran terpisah dari status booking |
| `price_amount` | BIGINT UNSIGNED | - | NOT NULL | Snapshot harga sesi |
| `platform_fee_rate_bps` | SMALLINT UNSIGNED | - | NOT NULL | Snapshot tarif fee dalam basis points |
| `platform_fee_amount` | BIGINT UNSIGNED | - | NOT NULL | Snapshot nominal fee |
| `total_amount` | BIGINT UNSIGNED | - | NOT NULL | Harga sesi ditambah fee |
| `specialist_response_deadline` | DATETIME | - | NULL | Batas respons spesialis |
| `payment_deadline` | DATETIME | - | NULL | Tenggat pembayaran simulasi |
| `notes` | TEXT | - | NULL | Catatan pemesan |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu permintaan |

Indeks: `idx_bookings_expiry(status, specialist_response_deadline, payment_deadline)` dan `idx_bookings_schedule_status(schedule_id, status)`.

### Tabel `reports` — laporan konten/pengguna

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID laporan |
| `reporter_id` | INT | FK | NOT NULL | Referensi `users.id`, ON DELETE CASCADE |
| `reported_type` | ENUM | - | NOT NULL | `user`, `post`, `comment` |
| `reported_id` | INT | - | NOT NULL | ID target sesuai `reported_type`; bukan FK |
| `reason` | TEXT | - | NOT NULL | Alasan laporan |
| `status` | ENUM | - | Default `menunggu` | `menunggu`, `diproses`, `selesai` |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu laporan |

### Tabel `messages` — pesan

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID pesan |
| `sender_id` | INT | FK | NOT NULL | Pengirim; referensi `users.id` |
| `receiver_id` | INT | FK | NOT NULL | Penerima; referensi `users.id` |
| `message` | TEXT | - | NOT NULL | Isi pesan |
| `is_read` | BOOLEAN | - | Default FALSE | Status dibaca |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu pesan |

### Tabel `notifications` — notifikasi

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID notifikasi |
| `user_id` | INT | FK | NOT NULL | Penerima; referensi `users.id` |
| `actor_id` | INT | FK | NOT NULL | Pengguna pemicu; referensi `users.id` |
| `type` | ENUM | - | NOT NULL | `like`, `comment`, `follow`, `system` |
| `reference_id` | INT | - | NULL | ID objek terkait, tanpa FK umum |
| `is_read` | BOOLEAN | - | Default FALSE | Status dibaca |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu notifikasi |

### Tabel `likes` — reaksi suka

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID like |
| `user_id` | INT | FK | NOT NULL | Referensi `users.id` |
| `post_id` | INT | FK | NOT NULL | Referensi `posts.id` |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu like |

Constraint unik: `(user_id, post_id)`.

### Tabel `follows` — relasi mengikuti

| Atribut | Tipe data | PK/FK | Constraint | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | INT | PK | AUTO_INCREMENT | ID relasi |
| `follower_id` | INT | FK | NOT NULL | Akun yang mengikuti; referensi `users.id` |
| `following_id` | INT | FK | NOT NULL | Akun yang diikuti; referensi `users.id` |
| `created_at` | TIMESTAMP | - | Default CURRENT_TIMESTAMP | Waktu mengikuti |

Constraint unik: `(follower_id, following_id)`.

## 3.4 Implementasi Basis Data

DDL basis data relasional terdapat pada `database.sql` dan memilih engine InnoDB. Nama database yang dibuat oleh skrip adalah `glowin_db`. Skrip mendefinisikan 12 tabel: `users`, `categories`, `posts`, `comments`, `specialties`, `schedules`, `bookings`, `reports`, `messages`, `notifications`, `likes`, dan `follows`.

Source code mengakses database melalui konfigurasi PDO pada `config.php`. Pengujian kebijakan booking tersedia pada `tests/booking_policy_test.php`; pengujian tersebut memvalidasi fungsi kebijakan, bukan bukti bahwa seluruh DDL berhasil diterapkan pada server MySQL.

**Bukti yang perlu ditambahkan untuk versi pengumpulan:** versi MySQL/MariaDB aktual; hasil `SHOW TABLES`; hasil `SHOW CREATE TABLE` atau tangkapan layar relasi; serta sampel data aman yang cukup untuk menjalankan query I-01–I-07. Jangan menyatakan hasil query atau versi server sebelum benar-benar dijalankan.

**Catatan impor:** `CREATE TABLE IF NOT EXISTS` tidak memperbarui tabel yang sudah ada. `database.sql` berisi `ALTER TABLE` untuk foreign key `fk_user_specialty` dan kolom `api_key`; karena itu skrip ditujukan untuk instalasi baru dan tidak aman diasumsikan dapat dijalankan berulang tanpa pemeriksaan. Buat backup sebelum mengubah database yang telah berisi data.

# BAB 4 | PERANCANGAN DAN IMPLEMENTASI BASIS DATA NONRELASIONAL (MONGODB)

> Bab ini adalah rancangan konseptual. Source code dan berkas proyek yang diperiksa belum menunjukkan implementasi MongoDB; versi MongoDB, database, collection aktual, hasil query, dan tangkapan layar belum dapat dicantumkan sebagai fakta.

## 4.1 Analisis Kebutuhan dan Pola Akses Data

| ID informasi | Data yang diakses | Pola akses/perubahan | Implikasi desain |
| --- | --- | --- | --- |
| I-01 | Postingan, pemilik tampilan, komentar, jumlah reaksi | Feed sering membaca postingan terbaru; komentar dan like berubah lebih sering | Simpan postingan per dokumen; pisahkan komentar/like agar daftar tidak tumbuh tanpa batas |
| I-03 | Spesialis, jadwal, harga | Slot dibaca saat pencarian dan berubah saat ditahan/dipesan | Jadwal menjadi dokumen terpisah dengan referensi spesialis dan indeks status/waktu |
| I-04/I-05 | Booking, status, snapshot harga, peserta | Status berubah sepanjang proses booking; riwayat perlu tetap konsisten | Simpan satu dokumen per booking, snapshot nilai transaksi dan status terpisah |
| I-06 | Laporan dan target | Admin membaca laporan berdasarkan status dan waktu | Dokumen laporan terpisah dengan field target bertipe serta ID target |
| I-07 | Pesan dan peserta percakapan | Pesan bertambah terus dan ditampilkan berurutan | Simpan satu dokumen per pesan; indeks percakapan dan waktu |

## 4.2 Perancangan Basis Data Nonrelasional

Rancangan awal menggunakan collection `users`, `specialties`, `categories`, `posts`, `comments`, `likes`, `follows`, `schedules`, `bookings`, `messages`, `notifications`, dan `reports`. Nilai spesialisasi dapat direferensikan ke collection `specialties` karena satu spesialisasi berpotensi dipakai banyak akun. Komentar, pesan, notifikasi, dan relasi sosial dipisah dari dokumen induk agar dokumen postingan/pengguna tidak terus membesar.

Untuk `bookings`, simpan referensi peserta dan jadwal disertai snapshot waktu sesi, harga, tarif fee, fee nominal, dan total. Snapshot diperlukan agar riwayat tidak berubah bila slot diedit. Gunakan indeks unik/validasi aplikasi untuk mencegah dua booking aktif pada slot yang sama; konsistensi transaksi MongoDB perlu ditentukan setelah versi/konfigurasi replica set dipastikan.

Target laporan dapat direpresentasikan sebagai objek `{type, id}`. Struktur ini tetap memerlukan validasi aplikasi karena referensi polimorfik tidak otomatis menjadi foreign key.

**Diagram collection yang diusulkan:**

```text
users ──< posts ──< comments
  │         │
  ├──< schedules ──< bookings >── users (postinger)
  ├──< messages (sender/receiver)
  ├──< reports (reporter)
  └──< likes / follows
users ──> specialties
posts ──> categories (opsional; sesuai penggunaan kategori pada aplikasi)
```

## 4.3 Struktur Collection dan Document

Contoh berikut adalah rancangan JSON, bukan dokumen yang telah dimasukkan ke MongoDB.

### Collection `users`

| Field | Tipe BSON | Wajib? | Struktur | Keterangan |
| --- | --- | --- | --- | --- |
| `_id` | ObjectId | Ya | Skalar | ID akun |
| `username` | String | Ya | Skalar unik | Nama akun |
| `role` | String | Ya | Enum aplikasi | `postinger`, `spesialis`, `admin` |
| `profile` | Object | Tidak | Embedded | Nama, bio, lokasi, foto |
| `specialtyId` | ObjectId | Tidak | Reference | ID spesialisasi |
| `createdAt` | Date | Ya | Skalar | Waktu pembuatan |

```json
{
  "_id": { "$oid": "665000000000000000000001" },
  "username": "spesialis_demo",
  "role": "spesialis",
  "profile": { "name": "Spesialis Demo", "bio": "Profil contoh", "location": "Bandung" },
  "specialtyId": { "$oid": "665000000000000000000010" },
  "createdAt": { "$date": "2026-12-14T10:00:00Z" }
}
```

### Collection `posts`

| Field | Tipe BSON | Wajib? | Struktur | Keterangan |
| --- | --- | --- | --- | --- |
| `_id` | ObjectId | Ya | Skalar | ID postingan |
| `userId` | ObjectId | Ya | Reference | Pemilik |
| `content` | String | Ya | Skalar | Isi postingan |
| `image` | String/null | Tidak | Skalar | Gambar opsional |
| `isAnonymous` | Boolean | Ya | Skalar | Penanda anonim |
| `categoryId` | ObjectId/null | Tidak | Reference | Opsional; pemakaian UI terbatas |
| `createdAt` | Date | Ya | Skalar | Waktu dibuat |

```json
{
  "_id": { "$oid": "665000000000000000000101" },
  "userId": { "$oid": "665000000000000000000001" },
  "content": "Contoh postingan untuk data uji.",
  "image": null,
  "isAnonymous": true,
  "categoryId": null,
  "createdAt": { "$date": "2026-12-14T10:15:00Z" }
}
```

### Collection `specialties` dan `categories`

Kedua collection menyimpan data referensi berukuran relatif kecil. `categories` bersifat opsional mengikuti penggunaan kategori pada antarmuka.

| Collection | Field | Tipe BSON | Wajib? | Keterangan |
| --- | --- | --- | --- | --- |
| `specialties` | `_id`, `name` | ObjectId, String | Ya | ID dan nama bidang spesialisasi |
| `specialties` | `description`, `createdAt` | String, Date | Tidak/Ya | Deskripsi dan waktu pembuatan |
| `categories` | `_id`, `name` | ObjectId, String | Ya | ID dan nama kategori |
| `categories` | `description`, `createdAt` | String, Date | Tidak/Ya | Deskripsi dan waktu pembuatan |

```json
{
  "_id": { "$oid": "665000000000000000000010" },
  "name": "Konseling",
  "description": "Contoh bidang spesialisasi",
  "createdAt": { "$date": "2026-12-14T10:00:00Z" }
}
```

Contoh dokumen kategori menggunakan bentuk yang sama dengan field `name`, `description`, dan `createdAt`, tetapi collection-nya bernama `categories`.

### Collection `comments`

Satu dokumen per komentar agar jumlah komentar tidak membuat dokumen postingan tak terbatas.

| Field | Tipe BSON | Wajib? | Struktur | Keterangan |
| --- | --- | --- | --- | --- |
| `_id` | ObjectId | Ya | Skalar | ID komentar |
| `postId`, `userId` | ObjectId | Ya | Reference | Postingan dan pemilik komentar |
| `commentText` | String | Ya | Skalar | Isi komentar |
| `createdAt` | Date | Ya | Skalar | Waktu komentar |

```json
{
  "_id": { "$oid": "665000000000000000000201" },
  "postId": { "$oid": "665000000000000000000101" },
  "userId": { "$oid": "665000000000000000000001" },
  "commentText": "Contoh komentar.",
  "createdAt": { "$date": "2026-12-14T10:20:00Z" }
}
```

### Collection `schedules`

| Field | Tipe BSON | Wajib? | Struktur | Keterangan |
| --- | --- | --- | --- | --- |
| `_id`, `specialistId` | ObjectId | Ya | ID dan reference | Slot dan spesialis pemilik |
| `availableDate` | String/Date | Ya | ISO date | Tanggal konsultasi |
| `startTime`, `endTime` | String | Ya | HH:mm | Rentang waktu |
| `priceAmount` | Int64/Decimal128 | Ya | Skalar | Harga dalam rupiah |
| `status` | String | Ya | Enum aplikasi | `available`, `held`, `booked` |
| `createdAt` | Date | Ya | Skalar | Waktu pembuatan |

```json
{
  "_id": { "$oid": "665000000000000000000301" },
  "specialistId": { "$oid": "665000000000000000000001" },
  "availableDate": "2026-12-20",
  "startTime": "10:00",
  "endTime": "11:00",
  "priceAmount": 200000,
  "status": "available",
  "createdAt": { "$date": "2026-12-14T10:00:00Z" }
}
```

### Collection `bookings`

| Field | Tipe BSON | Wajib? | Struktur | Keterangan |
| --- | --- | --- | --- | --- |
| `_id`, `postingerId`, `specialistId`, `scheduleId` | ObjectId | Ya | ID/reference | Identitas booking dan peserta |
| `session` | Object | Ya | Embedded snapshot | Tanggal dan waktu slot saat booking |
| `status`, `paymentStatus` | String | Ya | Enum aplikasi | Status booking dan simulasi pembayaran |
| `priceAmount`, `platformFeeAmount`, `totalAmount` | Int64/Decimal128 | Ya | Snapshot | Harga, fee, total saat booking |
| `platformFeeRateBps` | Int32 | Ya | Snapshot | Tarif fee basis points |
| `paymentDeadline`, `createdAt` | Date | Tidak/Ya | Skalar | Tenggat dan waktu pembuatan |

```json
{
  "_id": { "$oid": "665000000000000000000401" },
  "postingerId": { "$oid": "665000000000000000000002" },
  "specialistId": { "$oid": "665000000000000000000001" },
  "scheduleId": { "$oid": "665000000000000000000301" },
  "session": { "date": "2026-12-20", "startTime": "10:00", "endTime": "11:00" },
  "status": "pending_payment",
  "paymentStatus": "pending",
  "priceAmount": 200000,
  "platformFeeRateBps": 550,
  "platformFeeAmount": 11000,
  "totalAmount": 211000,
  "paymentDeadline": { "$date": "2026-12-14T10:50:00Z" },
  "createdAt": { "$date": "2026-12-14T10:20:00Z" }
}
```

### Collection `messages`

| Field | Tipe BSON | Wajib? | Struktur | Keterangan |
| --- | --- | --- | --- | --- |
| `_id`, `senderId`, `receiverId` | ObjectId | Ya | ID/reference | Pesan dan peserta |
| `bookingId` | ObjectId/null | Tidak | Reference | Booking terkait; null untuk pesan umum |
| `message` | String | Ya | Skalar | Isi pesan |
| `isRead`, `createdAt` | Boolean, Date | Ya | Skalar | Status baca dan waktu |

```json
{
  "_id": { "$oid": "665000000000000000000501" },
  "senderId": { "$oid": "665000000000000000000002" },
  "receiverId": { "$oid": "665000000000000000000001" },
  "bookingId": { "$oid": "665000000000000000000401" },
  "message": "Contoh pesan konsultasi.",
  "isRead": false,
  "createdAt": { "$date": "2026-12-14T11:00:00Z" }
}
```

### Collection `reports`

| Field | Tipe BSON | Wajib? | Struktur | Keterangan |
| --- | --- | --- | --- | --- |
| `_id`, `reporterId` | ObjectId | Ya | ID/reference | ID laporan dan pelapor |
| `target` | Object | Ya | Embedded `{type, id}` | Jenis dan ID objek yang dilaporkan |
| `reason`, `status` | String | Ya | Skalar/enum aplikasi | Alasan dan status penanganan |
| `createdAt` | Date | Ya | Skalar | Waktu laporan |

```json
{
  "_id": { "$oid": "665000000000000000000601" },
  "reporterId": { "$oid": "665000000000000000000002" },
  "target": { "type": "post", "id": { "$oid": "665000000000000000000101" } },
  "reason": "Contoh alasan laporan",
  "status": "menunggu",
  "createdAt": { "$date": "2026-12-14T11:10:00Z" }
}
```

### Collection relasi sosial dan notifikasi

Relasi sosial disimpan sebagai dokumen edge agar dapat diberi indeks unik pada pasangan ID. Notifikasi disimpan per dokumen supaya status baca dan waktu tiap notifikasi dapat diperbarui tanpa mengubah dokumen pengguna.

| Collection | Field utama | Tipe BSON | Keterangan |
| --- | --- | --- | --- |
| `likes` | `_id`, `userId`, `postId`, `createdAt` | ObjectId, ObjectId, ObjectId, Date | Beri indeks unik pada pasangan `userId` + `postId` |
| `follows` | `_id`, `followerId`, `followingId`, `createdAt` | ObjectId, ObjectId, ObjectId, Date | Beri indeks unik pada pasangan `followerId` + `followingId` |
| `notifications` | `_id`, `userId`, `actorId`, `type`, `referenceId`, `isRead`, `createdAt` | ObjectId/String/Boolean/Date | `referenceId` merujuk ke objek terkait; validasi dilakukan aplikasi |

Contoh dokumen interaksi dan notifikasi:

```json
{
  "_id": { "$oid": "665000000000000000000701" },
  "userId": { "$oid": "665000000000000000000002" },
  "postId": { "$oid": "665000000000000000000101" },
  "createdAt": { "$date": "2026-12-14T11:15:00Z" }
}
```

Dokumen follow memakai `followerId` dan `followingId` menggantikan `userId` dan `postId`. Contoh notifikasi:

```json
{
  "_id": { "$oid": "665000000000000000000702" },
  "userId": { "$oid": "665000000000000000000002" },
  "actorId": { "$oid": "665000000000000000000001" },
  "type": "comment",
  "referenceId": { "$oid": "665000000000000000000201" },
  "isRead": false,
  "createdAt": { "$date": "2026-12-14T11:20:00Z" }
}
```

## 4.4 Implementasi Basis Data MongoDB

MongoDB belum diimplementasikan pada source code/berkas proyek yang ditelaah. Oleh sebab itu, versi MongoDB, nama database aktual, collection aktual, validasi dokumen, indeks, hasil query, dan bukti MongoDB Compass/mongosh belum tersedia. Contoh JSON pada bagian 4.3 hanya rancangan.

Contoh query yang dapat diuji setelah implementasi:

```javascript
db.posts.find({ isAnonymous: true }).sort({ createdAt: -1 })

db.bookings.aggregate([
  { $match: { status: { $in: ["confirmed", "completed"] } } },
  { $group: { _id: "$status", jumlah: { $sum: 1 }, total: { $sum: "$totalAmount" } } }
])

db.reports.find({ status: "menunggu" }).sort({ createdAt: 1 })
```

Query dan hasil di atas belum dieksekusi. Untuk memenuhi template, implementasikan collection serta data contoh, jalankan query, lalu tambahkan versi server dan tangkapan layar hasil aktual.

# BAB 5 | PENUTUP

## 5.1 Kesimpulan

GLOW-IN telah memiliki rancangan dan implementasi relasional yang mencakup akun, konten komunitas, aktivitas sosial, komunikasi, jadwal, booking, dan laporan. Skema menyimpan relasi dengan primary key/foreign key, memakai tabel penghubung untuk like/follow, serta memisahkan status pembayaran dari status booking. Harga dan fee disimpan sebagai snapshot untuk mempertahankan nilai transaksi simulasi.

Alur pembayaran yang tersedia hanya simulasi akademik: keberhasilan simulasi mengonfirmasi booking dan membuka chat yang dibatasi bagi peserta terkait. Implementasi tidak memproses uang nyata atau refund. Rancangan MongoDB dalam laporan ini menunjukkan alternatif dokumen berdasarkan pola akses, tetapi belum menjadi implementasi kedua yang dapat dibandingkan melalui hasil query. Karena itu, laporan belum dapat menyimpulkan hasil implementasi MongoDB sampai basis data dan bukti aktual tersedia.

## 5.2 Keterbatasan dan Rencana Perbaikan

1. Implementasikan MongoDB sesuai rancangan, tambahkan data representatif, indeks, query, hasil aktual, dan bukti versi server.
2. Buat ERD visual dan validasi seluruh kardinalitas terhadap `SHOW CREATE TABLE` pada database yang digunakan.
3. Lengkapi data uji aman untuk kebutuhan informasi I-01–I-07 dan sertakan hasil query SQL yang benar-benar dijalankan.
4. Rapikan skrip instalasi agar penambahan constraint dan kolom tidak menyebabkan error saat diimpor ulang; untuk database lama sediakan perubahan skema yang eksplisit dan terdokumentasi.
5. Jika pembayaran nyata akan dikembangkan di luar lingkup tugas, diperlukan gateway, verifikasi notifikasi server, kebijakan pembatalan/refund, serta peninjauan keamanan dan aturan yang berlaku. Mockup saat ini tidak boleh dipresentasikan sebagai pembayaran nyata.
6. Jika verifikasi izin praktik menjadi kebutuhan, tambahkan proses dan struktur data yang sesuai sebelum fitur tersebut dinyatakan tersedia.

# LAMPIRAN

## A. Pembagian Kontribusi Anggota

Lengkapi tabel berdasarkan kontribusi nyata setiap anggota. Jangan menyimpulkan pembagian tugas tanpa konfirmasi kelompok.

| NIM / Nama | Kontribusi pada proyek | Bukti / bagian laporan |
| --- | --- | --- |
| 607012530006 / Rafi Fauzan Hermansah | [Kontribusi aktual] | [Bab / berkas / artefak] |
| [NIM / Nama anggota 2] | [Kontribusi aktual] | [Bab / berkas / artefak] |
| [NIM / Nama anggota 3] | [Kontribusi aktual] | [Bab / berkas / artefak] |

## B. Berkas Pendukung

| Berkas | Isi / status |
| --- | --- |
| `database.sql` | DDL skema MySQL dan akun contoh; ditujukan untuk instalasi baru. |
| `tests/booking_policy_test.php` | Tes kebijakan fee dan simulasi booking; bukan tes integrasi seluruh database. |
| `includes/bookingPolicy.php` | Kebijakan fee, deadline, dan kedaluwarsa booking. |
| ERD visual | Belum tersedia; perlu dibuat berdasarkan skema aktual. |
| Skrip/data MongoDB (`.js`/JSON) | Belum tersedia; perlu dibuat jika Bab 4 akan dinyatakan terimplementasi. |
| Bukti implementasi MySQL/MongoDB | Belum dilampirkan; tambahkan tangkapan layar/hasil query aktual. |

## C. Hal yang wajib dilengkapi sebelum pengumpulan

- Isi nomor kelompok, kelas, nama/NIM semua anggota, dosen pengampu, dan kontribusi aktual.
- Ubah naskah ini ke template DOCX resmi dan pertahankan format kampus; sisipkan logo resmi sesuai template.
- Buat dan sisipkan ERD visual, serta validasi struktur dengan database MySQL yang dipakai.
- Lengkapi Bab 4 dengan implementasi MongoDB dan bukti query, atau konsultasikan kepada dosen bila ruang lingkup proyek tidak mewajibkan MongoDB.
- Jalankan query SQL untuk kebutuhan informasi dengan data uji yang aman dan sertakan hasil aktual.
- Pastikan semua klaim fitur pada dokumen sama dengan kemampuan aplikasi saat demo.