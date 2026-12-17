# BAB 4 | PERANCANGAN DAN IMPLEMENTASI BASIS DATA NONRELASIONAL (MONGODB)

> **Status bukti:** Bab ini merancang prototipe MongoDB mandiri berdasarkan kebutuhan pada Bab 1–3 laporan GLOW-IN. MongoDB tidak tersedia pada pemeriksaan lingkungan: `mongosh` dan `mongod` tidak ditemukan pada `PATH`, dan koneksi ke `127.0.0.1:27017` gagal. Versi server, hasil query aktual, serta tangkapan layar karena itu belum dapat dilaporkan. Dokumen contoh adalah fixture sintetis dari skrip, bukan keluaran database yang telah dijalankan.

## 4.1 Analisis Kebutuhan dan Pola Akses Data

Bab 1–3 menguraikan tiga proses utama: interaksi komunitas, penanganan laporan, dan konsultasi spesialis. Dari kebutuhan informasi pada Tabel 2.2, prototipe ini membahas interaksi komunitas dan moderasi, yaitu I-05, I-06, I-08, dan I-09. Kebutuhan booking (I-01–I-04), leaderboard, pesan, notifikasi, dan kebutuhan lain tetap berada di basis data relasional. Prototipe ini tidak menyalin seluruh skema.

Tabel 2.2 tidak mencantumkan frekuensi baca atau tulis. Karena itu, analisis pola akses berikut bersifat kualitatif dan mengacu pada keluaran yang diminta serta alur Bab 2, bukan pengukuran trafik. Feed mengambil banyak post, mengurutkannya berdasarkan waktu, lalu menghitung interaksi. Detail post mengambil komentar untuk satu post dan mengurutkannya; daftar laporan menampilkan status, pelapor, dan ringkasan target; rekap laporan menghitung data per status.

| ID informasi | Data yang diakses | Pola akses/perubahan | Implikasi desain |
| --- | --- | --- | --- |
| I-05 — postingan terbaru, penulis, isi, gambar, waktu, jumlah like dan komentar | `posts`, `comments`, `likes`, serta snapshot penulis | Baca banyak post dan urutkan terbaru; hitungan interaksi berubah saat komentar/like ditambah atau dihapus. Identitas anonim bergantung pada post, profil, dan pengguna yang melihat. | Simpan post dan snapshot penulis ringkas pada `posts`; simpan komentar/like terpisah; hitung jumlah saat aggregation; proyeksikan `Anonim` atau `Anonim (Anda)` menurut R-06. |
| I-06 — detail satu post, jumlah like, dan seluruh komentar terbaru | Satu dokumen `posts`, like, dan komentar terkait | Cari berdasarkan ID post; komentar untuk post tersebut diurutkan terbaru. | `comments.postId` dan `likes.postId` mereferensikan `posts._id`; indeks komentar mendukung filter post dan urutan waktu. |
| I-08 — daftar laporan terbaru/menurut status dengan nama pelapor dan isi target | `reports` beserta snapshot nama pelapor dan ringkasan target post/komentar | Baca laporan terbaru atau filter status; isi target post dipotong menjadi 100 karakter dan komentar ditampilkan sebagai teks komentar. | Embed nama pelapor dan preview kecil pada dokumen `reports`; simpan jenis dan ID sumber post/komentar untuk rujukan, tanpa menyalin seluruh dokumen target. |
| I-09 — jumlah laporan untuk setiap status | `reports.status` | Kelompokkan laporan pada status `menunggu`, `diproses`, dan `selesai`. | Aggregation `$group` pada status; indeks status mendukung filter/review. |

Pemetaan di atas mengikuti ID dan rumusan dalam laporan DOCX. I-01–I-04 pada Tabel 2.2 membahas jadwal dan booking, bukan feed. Prototipe ini hanya mencakup kebutuhan yang memakai collection di atas; kebutuhan lainnya tetap bagian dari studi kasus, tetapi tidak dibahas melalui MongoDB. Ada dua perbedaan antara Bab 2 dan implementasi yang perlu dicatat. Untuk I-08, Bab 2 meminta nama pelapor, sedangkan `reportController.php` mengirim `reporter_username` dari `users.username`. Controller itu juga memiliki jenis target `user`, sementara Proses 2/R-12 hanya mencakup post dan komentar. Selain itu, `pages/report.php` menyimpan status `pending`, sedangkan Bab 2 dan `database.sql` menggunakan `menunggu`, `diproses`, dan `selesai`. Prototipe mengikuti ketentuan Bab 2; status form dan jenis target perlu diselaraskan sebelum integrasi.

## 4.2 Perancangan Basis Data Nonrelasional

Rancangan ini memetakan kebutuhan informasi I-05 dan I-06 untuk feed serta detail post, dan I-08 dan I-09 untuk daftar serta rekap laporan. MongoDB dipakai sebagai prototipe terpisah; tabel relasional yang tidak diperlukan untuk empat keluaran tersebut tidak dibuat sebagai collection.

| Skema relasional Bab 3 | Rancangan MongoDB | Pemetaan |
| --- | --- | --- |
| `posts` | `posts` | Isi, gambar, waktu, dan status anonim disimpan sebagai atribut post. Snapshot penulis minimum ditanam di `author`. |
| `users` | Tidak dibuat sebagai collection | Dokumen post dan komentar menyimpan `sourceUserId`, `displayNameSnapshot`, serta penanda anonimitas yang diperlukan. Kredensial dan profil lengkap tidak disalin. |
| `comments` | `comments` | Satu komentar per dokumen. `postId` bertipe `ObjectId` menunjuk ke `posts._id`. |
| `likes` | `likes` | Satu like per dokumen, dengan `postId` ke `posts._id` dan `sourceUserId`; indeks unik membatasi pasangan post/pengguna pada dataset. |
| `reports` | `reports` | Snapshot pelapor, alasan, status, waktu, dan preview target disimpan. Statusnya `menunggu`, `diproses`, atau `selesai`. `reportedTarget` memuat `type`, `sourceId`, dan `contentPreview`; ini rujukan polimorfik, bukan FK langsung. |

### Diagram collection

![CRD MongoDB GLOW-IN](mongodb/CRD_GLOWIN.png)

**Gambar 4.1.** `comments.postId` dan `likes.postId` menyimpan referensi ke `posts._id`; panah mengarah dari collection yang menyimpan referensi ke collection post. Snapshot penulis, pelapor, dan preview berada di dokumennya masing-masing. `reports.reportedTarget` tidak memiliki garis relasi karena target post/komentar diidentifikasi melalui jenis dan ID sumber.

Sumber diagram yang dapat disunting: [mongodb/CRD_GLOWIN.drawio](mongodb/CRD_GLOWIN.drawio). Field `source*Id` merupakan ID sumber pada fixture sintetis; MongoDB tidak memvalidasinya sebagai foreign key ke MySQL dan tidak ada sinkronisasi dengan aplikasi.

### Alasan embed dan reference

- **Snapshot penulis dan pelapor di-embed.** Nama tampilan dan penanda anonimitas dibaca bersama post, komentar, atau laporan. Snapshot menghindari pengambilan dokumen pengguna untuk keluaran tersebut, tetapi dapat berbeda dari data MySQL yang berubah kemudian. Kredensial dan profil lengkap tidak disalin.
- **Komentar dan like memakai reference.** Jumlah interaksi dapat bertambah terpisah dari post. Dokumen tersendiri menghindari array yang terus membesar pada `posts`; indeks komentar mendukung pencarian per post dan pengurutan waktu, sedangkan indeks unik like membatasi satu like per post/pengguna pada fixture.
- **Target laporan tidak memakai FK langsung.** Satu laporan dapat menunjuk post atau komentar. `reportedTarget.type` dan `sourceId` menyatakan jenis serta ID sumber target; `contentPreview` menyediakan ringkasan untuk daftar laporan. MongoDB tidak menjamin bahwa ID sumber itu menunjuk dokumen yang masih ada.
- **Jumlah interaksi dihitung saat query.** `commentCount` dan `likeCount` diperoleh melalui aggregation, bukan counter tersimpan pada post. Dengan demikian, perubahan komentar atau like tidak memerlukan pembaruan counter terpisah.

Diagram dan skrip menggambarkan prototipe akademik. Data operasional, akun, dan relasi lintas sistem tetap berada di MySQL.

### Validasi dan indeks

Skrip `mongodb/01_setup_seed.js` menetapkan validator `$jsonSchema` untuk tipe BSON dan field wajib pada empat collection. Field waktu bertipe `date`, referensi post pada interaksi bertipe `objectId`, ID sumber berupa integer positif, dan status laporan dibatasi pada nilai di Bab 2. Validator memeriksa bentuk dokumen, tetapi tidak memastikan setiap `postId` menunjuk ke post yang ada. MongoDB tidak menyediakan foreign key antar-collection.

| Collection | Indeks | Tujuan |
| --- | --- | --- |
| `posts` | `{ dataset: 1, createdAt: -1, _id: -1 }` (`idx_posts_feed_recent`); `{ dataset: 1, sourcePostId: 1 }` unik (`uq_posts_dataset_source_id`) | Urutan feed terbaru dan pencarian post menurut ID sumber pada I-06 |
| `comments` | `{ dataset: 1, postId: 1, createdAt: -1, _id: -1 }` (`idx_comments_post_recent`) | Pencarian komentar per post dan pengurutan terbaru |
| `likes` | `{ dataset: 1, postId: 1, sourceUserId: 1 }` unik (`uq_likes_post_source_user`) | Satu like per pengguna sumber pada satu post dalam fixture |
| `reports` | `{ dataset: 1, createdAt: -1, _id: -1 }` (`idx_reports_recent`); `{ dataset: 1, status: 1, createdAt: -1, _id: -1 }` (`idx_reports_status`) | Daftar terbaru, filter laporan menurut status dan urutan terbaru, serta rekap status |

Indeks dipilih sesuai filter dalam fixture dan query. Performa pada data produksi belum diukur; pengukuran perlu dilakukan dengan `explain()` pada volume dan pola akses aktual.

## 4.3 Struktur Collection dan Contoh Dokumen

Semua record contoh menggunakan data sintetis. `sourcePostId`, `sourceCommentId`, `sourceUserId`, dan `sourceReportId` hanya ID ilustrasi dari sisi relasional; semuanya bukan foreign key lintas DBMS atau hasil ekspor data pengguna. Nama dan username pada snapshot juga sintetis. Field `dataset` menandai fixture agar seed dan query hanya menyentuh data contoh prototipe.

### Kamus data collection `posts`

| Field | Tipe BSON | Wajib | Keterangan |
| --- | --- | --- | --- |
| `_id` | `objectId` | Ya | ID utama MongoDB untuk post |
| `dataset` | `string` | Ya | Penanda fixture `glowin_bab4_demo_v1` |
| `sourcePostId` | `int` | Ya | ID post sumber sintetis; bukan foreign key MongoDB |
| `content` | `string` | Ya | Isi postingan |
| `imageUrl` | `string` atau `null` | Ya | Pemetaan dari `posts.image`; referensi gambar opsional |
| `isAnonymous` | `bool` | Ya | Menandai post anonim |
| `author.sourceUserId` | `int` | Ya | ID pengguna sumber sintetis untuk referensi internal |
| `author.displayNameSnapshot` | `string` atau `null` | Ya | Snapshot nama tampilan; query menyamarkannya pada hasil publik jika post anonim |
| `author.isAnonymous` | `bool` | Ya | Snapshot `users.is_anonymous`; digabungkan dengan `posts.is_anonymous` saat proyeksi |
| `createdAt` | `date` | Ya | Waktu pembuatan dalam UTC |

Contoh dokumen post publik (nilai mengikuti seed):

```javascript
{
  _id: ObjectId("65a000000000000000000001"),
  dataset: "glowin_bab4_demo_v1",
  sourcePostId: NumberInt(2001),
  content: "Akhir-akhir ini saya mencoba memberi ruang untuk beristirahat saat merasa kewalahan.",
  imageUrl: null,
  isAnonymous: false,
  author: {
    sourceUserId: NumberInt(1001),
    displayNameSnapshot: "Alya",
    isAnonymous: false
  },
  createdAt: ISODate("2026-12-15T10:00:00Z")
}
```

```javascript
{
  _id: ObjectId("65a000000000000000000002"),
  dataset: "glowin_bab4_demo_v1",
  sourcePostId: NumberInt(2002),
  content: "Saya ingin bercerita tanpa menampilkan identitas. Apa cara kecil yang membantu kalian merasa lebih tenang?",
  imageUrl: null,
  isAnonymous: true,
  author: {
    sourceUserId: NumberInt(1002),
    displayNameSnapshot: "Nara",
    isAnonymous: false
  },
  createdAt: ISODate("2026-12-14T08:30:00Z")
}
```

### Kamus data collection `comments`

| Field | Tipe BSON | Wajib | Keterangan |
| --- | --- | --- | --- |
| `_id` | `objectId` | Ya | ID utama MongoDB untuk komentar |
| `dataset` | `string` | Ya | Penanda fixture |
| `sourceCommentId` | `int` | Ya | Pemetaan dari `comments.id` |
| `postId` | `objectId` | Ya | Referensi ke `posts._id` |
| `author.sourceUserId` | `int` | Ya | ID pengguna sumber sintetis |
| `author.displayNameSnapshot` | `string` atau `null` | Ya | Snapshot nama tampilan dari data user sumber; proyeksi mengikuti anonimitas akun |
| `author.isAnonymous` | `bool` | Ya | Snapshot `users.is_anonymous` |
| `content` | `string` | Ya | Pemetaan dari `comments.comment_text` |
| `createdAt` | `date` | Ya | Waktu komentar dalam UTC |

Contoh komentar dari akun anonim; query tidak menampilkan nama snapshot pada hasil publik:

```javascript
{
  _id: ObjectId("65b000000000000000000002"),
  dataset: "glowin_bab4_demo_v1",
  sourceCommentId: NumberInt(3002),
  postId: ObjectId("65a000000000000000000001"),
  author: {
    sourceUserId: NumberInt(1004),
    displayNameSnapshot: "Citra",
    isAnonymous: true
  },
  content: "Terima kasih sudah berbagi. Saya juga sedang belajar melakukan hal yang sama.",
  createdAt: ISODate("2026-12-15T10:20:00Z")
}
```

### Kamus data collection `likes`

| Field | Tipe BSON | Wajib | Keterangan |
| --- | --- | --- | --- |
| `_id` | `objectId` | Ya | ID utama MongoDB untuk like |
| `dataset` | `string` | Ya | Penanda fixture |
| `postId` | `objectId` | Ya | Referensi ke `posts._id` |
| `sourceUserId` | `int` | Ya | ID pengguna sumber sintetis yang memberi like |
| `createdAt` | `date` | Ya | Waktu like dalam UTC |

Contoh like:

```javascript
{
  _id: ObjectId("65c000000000000000000001"),
  dataset: "glowin_bab4_demo_v1",
  postId: ObjectId("65a000000000000000000001"),
  sourceUserId: NumberInt(1002),
  createdAt: ISODate("2026-12-15T10:21:00Z")
}
```

### Kamus data collection `reports`

| Field | Tipe BSON | Wajib | Keterangan |
| --- | --- | --- | --- |
| `_id` | `objectId` | Ya | Identitas laporan MongoDB |
| `dataset` | `string` | Ya | Penanda fixture |
| `sourceReportId` | `int` | Ya | Pemetaan dari `reports.id` |
| `reporter.sourceUserId` | `int` | Ya | ID sumber pelapor |
| `reporter.displayNameSnapshot` | `string` | Ya | Snapshot nama pelapor untuk daftar admin (I-08) |
| `reportedTarget.type` | `string` | Ya | Salah satu `post` atau `comment`, sesuai Proses 2 dan R-12 |
| `reportedTarget.sourceId` | `int` | Ya | ID sumber objek target menurut tipenya |
| `reportedTarget.contentPreview` | `string` | Ya | 100 karakter awal post atau teks komentar sesuai jenis target |
| `reason` | `string` | Ya | Alasan laporan |
| `status` | `string` | Ya | `menunggu`, `diproses`, atau `selesai` sesuai Bab 2 |
| `createdAt` | `date` | Ya | Waktu laporan dalam UTC |

Contoh laporan post berstatus menunggu (fixture sintetis):

```javascript
{
  _id: ObjectId("65d000000000000000000001"),
  dataset: "glowin_bab4_demo_v1",
  sourceReportId: NumberInt(4001),
  reporter: { sourceUserId: NumberInt(1003), displayNameSnapshot: "Bima" },
  reportedTarget: {
    type: "post",
    sourceId: NumberInt(2001),
    contentPreview: "Akhir-akhir ini saya mencoba memberi ruang untuk beristirahat saat merasa kewalahan."
  },
  reason: "Contoh sintetis: isi perlu ditinjau moderator.",
  status: "menunggu",
  createdAt: ISODate("2026-12-15T11:00:00Z")
}
```

## 4.4 Implementasi, Query, dan Hasil

### Setup prototipe

Skrip yang disediakan:

- `mongodb/01_setup_seed.js` memilih database khusus `glowin_forum_demo`, lalu membuat atau memperbarui validator dan indeks pada `posts`, `comments`, `likes`, serta `reports`. Skrip meng-upsert fixture berdasarkan ID deterministik.
- Setiap seed memakai penanda `glowin_bab4_demo_v1`. Skrip tidak menjalankan `dropDatabase`, `drop()`, atau penghapusan dokumen. Jika dijalankan ulang, skrip memperbarui fixture dengan penanda yang sama, bukan menggandakannya. Jika `_id` bertabrakan dengan record tanpa penanda tersebut, operasi gagal dan tidak menimpa record itu.
- `mongodb/02_queries.js` menyediakan aggregation untuk I-05, I-06, I-08, dan I-09. ID pemirsa (`1002`) adalah parameter sintetis untuk menunjukkan aturan anonimitas bagi pemilik post. Aplikasi operasional tetap mengambil ID pemirsa dari sesi login.

Jalankan dari root proyek pada mesin yang memiliki MongoDB Server dan `mongosh`:

```powershell
mongosh --version
mongosh --eval "db.version()"
mongosh --file mongodb\01_setup_seed.js
mongosh --file mongodb\01_setup_seed.js
mongosh --file mongodb\02_queries.js
```

Jalankan perintah setup dua kali untuk memeriksa idempotensi. Jika database target pernah digunakan, periksa isinya terlebih dahulu. Skrip tidak menghapus data, tetapi `collMod` memasang validator pada collection bernama sama di `glowin_forum_demo`.

### Query dan pemetaan kebutuhan informasi

1. **I-05 — feed terbaru:** `feedPipeline` mengurutkan post berdasarkan `createdAt`, menghitung komentar dan like melalui `$lookup`, lalu memproyeksikan penulis sesuai R-06. Hasil feed tidak memuat ID sumber.
2. **I-06 — detail satu post:** `postDetailPipeline` mencari post berdasarkan `sourcePostId` dan menghitung jumlah like. Query terpisah mengambil komentar berdasarkan `postId`, lalu mengurutkannya dari yang terbaru. Cara ini tidak membentuk satu array komentar yang terus membesar di dokumen hasil. Nama penulis komentar diproyeksikan sesuai anonimitas dan identitas pengguna yang melihat.
3. **I-08 — daftar laporan:** `reportListPipeline` mengurutkan laporan dari yang terbaru atau memfilter status yang dipilih. Hasilnya memuat nama pelapor, jenis dan ID target post/komentar, preview target sesuai Proses 2, alasan, status, serta waktu. Bab 2 membatasi target laporan pada post dan komentar (R-12); tipe `user` tidak dimasukkan, meskipun implementasi sumber memiliki cabang target tambahan.
4. **I-09 — jumlah laporan per status:** `reportStatusPipeline` mengelompokkan fixture dan menampilkan tiga status dari Bab 2, termasuk nilai nol jika belum ada laporan pada suatu status. Fixture memuat satu laporan per status agar ketiganya terlihat. Angka ini bukan statistik aplikasi.

### Versi dan hasil pengujian

Versi MongoDB belum diketahui. `mongosh` dan `mongod` tidak ditemukan, sedangkan koneksi lokal ke port 27017 gagal. Skrip setup dan aggregation **belum dijalankan**, sehingga belum ada hasil aktual untuk jumlah dokumen, urutan feed, hitungan interaksi, masking anonim, daftar dan rekap laporan, indeks server, validasi dokumen, maupun pengulangan seed. Naskah ini tidak menyajikan keluaran query yang belum diperoleh.

Validasi yang sudah dilakukan terbatas pada sintaks statis. Perintah `node --check mongodb\01_setup_seed.js`, `node --check mongodb\02_queries.js`, dan `git diff --check` berhasil. Pemeriksaan sintaks tidak membuktikan bahwa aggregation kompatibel dengan versi server MongoDB tertentu.

Setelah server tersedia, catat versi melalui `db.version()`, hasil dari dua kali pemanggilan setup, dan output query I-05, I-06, I-08, serta I-09. Jalankan juga pemeriksaan berikut:

```javascript
const demo = db.getSiblingDB("glowin_forum_demo");
demo.getCollectionNames();
demo.posts.getIndexes();
demo.comments.getIndexes();
demo.likes.getIndexes();
demo.reports.getIndexes();
demo.posts.countDocuments({ dataset: "glowin_bab4_demo_v1" });
demo.comments.countDocuments({ dataset: "glowin_bab4_demo_v1" });
demo.likes.countDocuments({ dataset: "glowin_bab4_demo_v1" });
demo.reports.countDocuments({ dataset: "glowin_bab4_demo_v1" });
```

Periksa apakah setiap `postId` pada komentar dan like merujuk ke `_id` post. Uji bahwa indeks unik menolak like ganda pada pasangan post/pengguna yang sama, nilai field dan status laporan diterima validator, serta dokumen invalid ditolak. Catat hanya keluaran yang benar-benar diperoleh.

### Batas prototipe

MongoDB pada Bab 4 ini merupakan prototipe akademik untuk kebutuhan I-05, I-06, I-08, dan I-09, bukan penyimpanan operasional. Aplikasi tetap memakai MySQL untuk controller PHP, akun, booking, pembayaran, pesan, dan data lainnya. Prototipe tidak menyinkronkan atau memigrasikan data, dan fixture tidak memakai data pengguna nyata. Integrasi aplikasi, pengukuran performa, hasil server, serta tangkapan layar MongoDB belum tersedia sebagai bukti.