---
sessionId: session-261213-210525-lf4z
---

# Requirements

### Tujuan
Menyediakan implementasi MongoDB mandiri yang benar-benar dapat dibuat dan diisi, serta materi Bab 4 siap dimasukkan ke laporan sesuai subbab 4.1–4.4 pada template.

### Lingkup
- MongoDB menjadi prototipe akademik untuk domain forum GLOW-IN; aplikasi web dan transaksi yang berjalan tetap memakai MySQL.
- Gunakan data sintetis yang aman, bukan ekspor data pengguna produksi.
- Sertakan pola akses, diagram collection, kamus field BSON, contoh dokumen, skrip setup/seed, query relevan, dan hasil aktual jika layanan MongoDB tersedia.
- Kebutuhan informasi MongoDB harus merujuk ke ID Bab 2 yang benar; jika bagian Bab 2 masih placeholder, tandai keterkaitannya untuk diselaraskan.

### Di luar lingkup
- Memindahkan post, komentar, pesan, booking, akun, atau kredensial dari MySQL.
- Mengubah controller PHP atau menambahkan sinkronisasi MongoDB runtime.
- Mengklaim bukti eksekusi, versi server, atau hasil query yang belum benar-benar diperoleh.

# Technical Design

### Kondisi proyek
`config.php` menyediakan koneksi PDO tunggal ke MySQL. `controllers/postController.php` menyajikan feed dengan informasi penulis, jumlah komentar, dan jumlah like; `commentController.php` mengambil komentar per post; `likeController.php` menjaga like per pasangan pengguna–postingan. Tidak ditemukan konfigurasi, dependency, atau implementasi MongoDB. Template Bab 4 meminta analisis pola akses, rancangan collection, struktur BSON beserta contoh dokumen, dan bukti database/query. File `Laporan_GLOWIN_Revisi.md` yang pernah disebut tidak ada di direktori saat ini; DOCX laporan asli berada di Downloads.

### Keputusan desain
- Gunakan laporan DOCX yang ditunjuk sebagai sumber kebutuhan. Bab 2 menetapkan I-05 untuk feed terbaru, I-06 untuk detail post/komentar, I-08 untuk daftar laporan, dan I-09 untuk rekap status laporan; I-01–I-04 adalah kebutuhan booking, bukan feed atau aktivitas pengguna.
- Buat prototipe terpisah menggunakan `mongosh`; MySQL tetap menjadi sumber data operasional dan identitas pengguna lintas basis data hanya direpresentasikan sebagai ID sumber, bukan disalin sebagai kredensial atau profil sensitif.
- Gunakan empat collection untuk kebutuhan representatif I-05/I-06/I-08/I-09: `posts`, `comments`, `likes`, dan `reports`. `posts` menyimpan snapshot penulis minimum; komentar/like direferensikan dengan `postId`; `reports` menyimpan referensi ID sumber, metadata pelapor minimum, target, status, dan snapshot preview sesuai proses Bab 2.
- Tambahkan validasi field yang relevan dan indeks feed/waktu, indeks komentar berdasarkan post dan waktu, indeks unik like per post/pengguna, serta indeks laporan menurut status dan waktu.
- Query harus sesuai persis dengan kriteria dan keluaran Bab 2: feed memperhitungkan anonimitas pemilik, detail menampilkan seluruh komentar terbaru, daftar laporan memakai status dan preview yang ditentukan, dan rekap menghitung status menunggu/diproses/selesai. Jangan menambah rekap aktivitas pengguna yang tidak tercantum sebagai kebutuhan informasi.

### Artefak dan batas implementasi
Skrip MongoDB berada di direktori `mongodb/` untuk setup, seed idempoten, dan query; `Laporan_GLOWIN_Bab4_MongoDB.md` menjadi materi pendamping. Untuk permintaan revisi terbaru, gunakan `C:\Users\Fyy\Downloads\Laporan Proyek Basis Data II GLOWIN (1).docx` sebagai sumber utama studi kasus: baca Bab 1–3 dan template Bab 4, lalu revisi Bab 4 pada DOCX agar kebutuhan, istilah, dan query dapat ditelusuri ke isi laporan yang benar-benar ada. Pertahankan Bab 1–3. Jangan menambah kebutuhan/ID, keputusan desain, atau bukti hasil yang tidak didukung sumber; tandai kesenjangan yang belum dapat dipastikan. Skrip dan hasil query hanya akan disebut teruji setelah dijalankan terhadap MongoDB lokal; jika server/`mongosh` tidak tersedia, catat bukti eksekusi sebagai terblokir dan jangan mengarang output.

# Testing

### Validasi
- Jalankan skrip setup/seed lebih dari sekali dan pastikan tidak membuat duplikasi seed atau menghapus database lain.
- Jalankan query yang memetakan kebutuhan informasi Bab 2, verifikasi hasil feed, hitungan interaksi, pengurutan waktu, serta proyeksi anonimitas.
- Periksa indeks, aturan field wajib/tipe BSON, dan referensi `postId` pada data contoh.
- Cocokkan seluruh contoh dokumen, query, keluaran aktual, diagram, dan kamus data di materi Bab 4 dengan skrip yang sama.
- Jika MongoDB lokal tidak tersedia, verifikasi isi skrip secara statis dan tandai command/hasil eksekusi sebagai belum diuji.

# Delivery Steps

### ✓ Step 1: Rancang collection dan skrip setup-seed MongoDB
Struktur data forum GLOW-IN dapat dibuat dan diisi ulang dengan data sintetis tanpa mengubah aplikasi MySQL.
- Tambahkan `mongodb/01_setup_seed.js` untuk membuat database/collection `posts`, `comments`, dan `likes` dengan validasi field yang sesuai.
- Masukkan dokumen contoh sintetis yang mewakili post publik dan anonim, komentar, serta like; gunakan ID sumber MySQL hanya sebagai referensi eksternal.
- Buat indeks untuk urutan feed, pencarian komentar per post, dan keunikan like per post/pengguna.
- Buat seed idempoten agar pemanggilan ulang tidak menggandakan atau menghapus data lain.

### ✓ Step 2: Sediakan query kebutuhan informasi dan validasi hasil
Query `mongosh` menghasilkan keluaran yang dapat dibandingkan dengan kebutuhan informasi Bab 2 dan memeriksa aturan data utama.
- Tambahkan `mongodb/02_queries.js` untuk feed post terbaru dengan ringkasan komentar/like melalui aggregation dan contoh rekap interaksi.
- Terapkan proyeksi hasil publik yang menyamarkan identitas penulis anonim.
- Jalankan skrip pada MongoDB lokal jika tersedia; verifikasi hasil, index, referensi, dan pengulangan seed.
- Catat versi server serta hasil aktual saja; bila MongoDB/`mongosh` tidak tersedia, tandai eksekusi sebagai blocked dan berikan perintah reproduksi tanpa mengarang hasil.

### ✓ Step 3: Tulis materi Bab 4 sesuai template
Tersedia naskah Bab 4 yang mengikuti persyaratan template dan konsisten dengan skrip serta keluaran MongoDB.
- Buat `Laporan_GLOWIN_Bab4_MongoDB.md` dengan bagian 4.1 pola akses, 4.2 diagram dan alasan embed/reference, 4.3 kamus collection serta contoh dokumen, dan 4.4 setup, versi, query dan hasil.
- Hubungkan query ke ID kebutuhan informasi Bab 2 yang tersedia dan nyatakan bila ID tersebut masih perlu diselaraskan.
- Bedakan tegas prototipe MongoDB dari implementasi operasional MySQL serta tandai bukti yang masih menunggu eksekusi lokal.
- Biarkan DOCX laporan asli di Downloads tidak berubah; materi disiapkan agar dapat dimasukkan ke dokumen setelah ditinjau.

### ✓ Step 4: Selaraskan Bab 4 dengan studi kasus pada DOCX
Bab 4 pada laporan yang ditunjuk menjelaskan kebutuhan dan pola akses yang memang didukung Bab 1–3, bukan asumsi dari draf terdahulu.
- Baca Bab 1–3 dan arahan Bab 4 pada `Laporan Proyek Basis Data II GLOWIN (1).docx`.
- Petakan koleksi/query pada skrip ke kebutuhan eksplisit I-05, I-06, I-08, dan I-09; koreksi/hapus pemetaan lama I-01/I-02 dan contoh yang tidak didukung.
- Perbarui setup/seed/query untuk mencerminkan kebutuhan tersebut, kemudian perbarui hanya Bab 4 pada DOCX serta sinkronkan materi `Laporan_GLOWIN_Bab4_MongoDB.md`; pertahankan isi Bab 1–3.
- Verifikasi konsistensi akhir; jangan mengklaim hasil eksekusi MongoDB yang belum tersedia.

### ✓ Step 5: Finalisasi naskah dan CRD subbab 4.2
Tersedia naskah Markdown khusus isi subbab 4.2 dan CRD yang dapat diedit, akurat terhadap skrip serta kamus data MongoDB, dan layak dibaca.
- Buat sumber diagram draw.io yang menunjukkan collection `posts`, `comments`, `likes`, dan `reports`, field kunci, serta arah referensi yang benar.
- Bedakan field snapshot embedded dari referensi antarcollection; jangan gambarkan `reports` sebagai FK langsung ke post/komentar karena target memakai jenis dan ID sumber.
- Buat file Markdown yang hanya berisi materi subbab 4.2; perbarui materi Bab 4 Markdown yang sudah ada agar diagram dan penjelasannya konsisten.
- Ekspor diagram untuk materi Markdown; jangan mengubah DOCX pada permintaan ini.
- Validasi file draw.io, ekspor diagram, dan kecocokannya dengan skrip MongoDB serta teks laporan.