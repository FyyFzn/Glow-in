## 4.2 Perancangan Basis Data Nonrelasional

Rancangan MongoDB ini mencakup kebutuhan informasi I-05 dan I-06 untuk feed serta detail post, dan I-08 dan I-09 untuk daftar serta rekap laporan. MongoDB menjadi prototipe terpisah; data operasional aplikasi tetap berada di MySQL.

| Skema relasional Bab 3 | Rancangan MongoDB | Pemetaan |
| --- | --- | --- |
| `posts` | `posts` | Isi, gambar, waktu, dan status anonim menjadi atribut post. Snapshot penulis minimum ditanam di `author`. |
| `users` | Tidak dibuat sebagai collection | Dokumen post dan komentar menyimpan `sourceUserId`, `displayNameSnapshot`, dan penanda anonimitas yang diperlukan. Kredensial dan profil lengkap tidak disalin. |
| `comments` | `comments` | Satu komentar per dokumen; `postId` bertipe `ObjectId` menunjuk ke `posts._id`. |
| `likes` | `likes` | Satu like per dokumen; `postId` menunjuk ke `posts._id`, sedangkan `sourceUserId` mengidentifikasi pengguna sumber pada fixture. |
| `reports` | `reports` | Snapshot pelapor, alasan, status, waktu, dan preview target disimpan. Statusnya `menunggu`, `diproses`, atau `selesai`. `reportedTarget` memuat `type`, `sourceId`, dan `contentPreview`; ini rujukan polimorfik, bukan FK langsung. |

### Diagram collection

![CRD MongoDB GLOW-IN](CRD_GLOWIN.png)

**Gambar 4.1.** Referensi `comments.postId` dan `likes.postId` mengarah ke `posts._id`. Snapshot penulis, pelapor, dan preview disimpan di dokumen terkait. `reportedTarget` tidak ditarik sebagai relasi karena target post atau komentar diidentifikasi melalui jenis dan ID sumber.

### Alasan embed dan reference

- **Snapshot penulis dan pelapor di-embed.** Nama tampilan serta penanda anonimitas dibaca bersama post, komentar, atau laporan. Cara ini menghindari pengambilan dokumen pengguna untuk keluaran tersebut, tetapi snapshot dapat berbeda dari data MySQL yang berubah kemudian. Kredensial dan profil lengkap tidak disalin.
- **Komentar dan like memakai reference.** Jumlah interaksi dapat bertambah terpisah dari post. Dokumen tersendiri menghindari array komentar atau like yang terus membesar pada `posts`. Indeks komentar mendukung pencarian per post dan pengurutan waktu; indeks unik like membatasi satu like per post/pengguna pada fixture.
- **Target laporan memakai rujukan polimorfik.** `reportedTarget.type` dan `sourceId` menyatakan jenis serta ID sumber target, sementara `contentPreview` menyediakan ringkasan untuk daftar laporan. MongoDB tidak memastikan bahwa ID tersebut menunjuk ke dokumen yang masih ada.
- **Jumlah interaksi dihitung saat query.** `commentCount` dan `likeCount` diperoleh melalui aggregation, bukan counter tersimpan di dokumen post. Perubahan komentar atau like tidak memerlukan pembaruan counter terpisah.

Field `source*Id` pada diagram adalah ID sumber dalam fixture sintetis, bukan foreign key lintas basis data. Prototipe ini tidak disinkronkan dengan aplikasi MySQL.