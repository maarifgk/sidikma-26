# SK Yayasan: Alur, Penyebab Error, dan Perbaikan

Branch: `perbaikan-sk-yayasan` (dibuat dari `main`, `main` tidak diubah).
Akses: hanya **Admin Induk** yang boleh membuat/generate SK. Guru hanya boleh melihat dan mengunduh SK miliknya sendiri.

## 1. Alur kerja sekarang

```
Template SK (editor)  ->  Generate SK baru  ->  Draft otomatis  ->  Tinjau/ubah draft  ->  Generate PDF  ->  Dokumen SK
```

1. **Template SK** — isi, kop, dan tanda tangan diatur di editor template. Placeholder: `{{nama_lengkap}}` dan gaya lama `<<Nama>>`.
2. **Generate SK baru** (satu halaman, nomor SK sudah menyatu):
   - Nama generate dan template.
   - Sasaran: per guru, per sekolah, atau per periode (Januari/Juli).
   - Nomor mulai, jumlah digit, teks nomor (`{{tahun}}`, `{{bulan_romawi}}`).
   - Tanggal SK, masa berlaku (mulai/sampai), penandatangan.
3. **Draft otomatis** — satu draft per guru dengan nomor berurutan. Data guru diambil dari data induk.
4. **Tinjau draft** — nomor, tanggal, masa berlaku, dan penandatangan bisa diubah per baris. Bisa **Preview** PDF, **menambah** guru, atau **menghapus** draft.
5. **Generate PDF** — satu transaksi database. Nomor SK dikunci, PDF disimpan, draft menjadi terkunci. Guru yang sudah punya SK dilewati kecuali opsi "Ganti SK yang sudah ada" dinyalakan.
6. **Dokumen SK** — daftar hasil. Guru mengunduh SK miliknya sendiri.

Preview draft dan PDF final memakai satu view yang sama (`resources/views/foundation-sk/pdf.blade.php`), jadi tampilannya identik.

## 2. Masalah awal (hasil audit) dan perbaikannya

| # | Masalah | Penyebab | Perbaikan |
|---|---|---|---|
| 1 | Hasil generate berbeda dengan preview | Ada beberapa jalur pembuat PDF (renderer lama + view baru) | Dijadikan satu jalur: `FoundationSkPdfService` + satu view |
| 2 | Nomor SK terpisah dari generate, alur tidak jelas | Menu "Nomor SK" dan "Generate" terpisah, ada menu ganda | Nomor SK digabung ke halaman Generate; menu dirapikan menjadi Ringkasan, Template, Generate, Dokumen |
| 3 | Generate langsung membuat PDF tanpa tinjauan | Tidak ada tahap draft | Ditambah alur batch -> draft -> tinjau -> PDF |
| 4 | Nomor ganda / tabrakan | Counter nomor tidak dilindungi | Nomor dicek unik per batch dan terhadap dokumen yang ada; gagal = rollback seluruhnya |
| 5 | File setengah jadi jika gagal | PDF ditulis sebelum database aman | File baru dihapus bila transaksi gagal; file lama dihapus hanya setelah commit |
| 6 | Guru tidak bisa mengunduh SK sendiri | Policy tidak mengizinkan pemilik dokumen | `FoundationSkDocumentPolicy::view` mengizinkan `user_id` yang sama |
| 7 | Kode mati/duplikat | Service, kontrak, view, dan resource lama masih ada | Dihapus (lihat bagian 4) |

## 3. Error yang muncul saat pengujian di server dan penyebabnya

| Gejala | Penyebab | Perbaikan |
|---|---|---|
| `php artisan migrate`: "Table 'users' already exists" | Tabel `migrations` di server tidak sinkron dengan tabel yang ada (sudah ada sebelum perubahan ini) | Jalankan hanya file migrasi tertentu: `migrate --force --path=...`. Jangan `migrate` penuh di server |
| Migrasi gagal `errno: 150 Foreign key constraint is incorrectly formed` | Foreign key ke `users.id` tidak cocok tipe/engine di server | Migrasi ditulis ulang tanpa foreign key (kolom + index biasa) |
| 500 di lokal: "No application encryption key" | Tidak ada file `.env` | `cp .env.example .env`, `php artisan key:generate` (tanpa perubahan kode) |
| Nama, sekolah, data lain tidak tampil di preview | Peta placeholder tidak sama dengan kamus editor; preview template memakai data kosong | Peta placeholder ditulis ulang mengikuti kamus editor; preview template memakai data guru nyata |
| `<<Nama>>`, `<<TempatLahir>>`, dst tampil mentah | Renderer hanya mengenal `{{...}}`, template memakai `<<...>>` | Ditambah dukungan `<<Token>>` (huruf besar-kecil/spasi tidak berpengaruh) dan alias penanda lama |
| "Ditetapkan di : Ditetapkan di : Gunungkidul" | Isi field template berupa teks lengkap; PDF tidak membersihkannya seperti editor | Lokasi dan label tanggal dibersihkan dengan aturan yang sama seperti editor |
| Tanda tangan dan tembusan loncat ke halaman 2 | Aturan CSS memaksa tanda tangan dan tembusan menyatu | Aturan dilonggarkan |
| PDF error pada template bertembusan tanpa judul | Kunci `title` tidak ada | Diberi nilai bawaan |
| Nama/tempat lahir/sekolah kapital semua | Data sumber huruf besar | `App\Support\TextFormat`: huruf awal kapital, gelar dan singkatan (MI, MTs, NU, YAPPI, PGMI) dipertahankan |
| Tanggal berakhir tampil "-" | "Berlaku sampai" kosong, lalu jatuh ke tanggal penugasan yang kosong | Masa berlaku bisa diisi di generate/draft; saat diisi, tanggal penugasan lama tidak dicampur |
| Tembusan nomor 1 selalu Kemenag | Tidak membedakan jenis sekolah | `<<Induk Instansi>>`: MI/MTs/MA/RA = Kantor Kementerian Agama; SD/SMP/SMA/SMK/TK = Dinas Pendidikan |
| SK 2 halaman padahal hanya tembusan yang tumpah | Tidak ada pemadatan | PDF dipadatkan bertahap (minimal 80%) sampai muat 1 halaman |

## 4. Perubahan kode

**Ditambah:** `FoundationSkBatchService`, model `FoundationSkBatch` dan `FoundationSkDraft`, halaman `FoundationSkGenerate`, `App\Support\TextFormat`, migrasi batch/draft dan masa berlaku (tanpa foreign key).

**Diubah:** `FoundationSkPdfService`, `FoundationSkDocumentService` (`storeContents`), `FoundationSkDocumentPolicy`, `AdminPanelProvider` (menu), form usulan (batas berkas).

**Dihapus:** `FoundationSkBatchGenerationService`, `FoundationSkGenerationService`, `FoundationSkNumberService`, writer/kontrak PDF lama, resource Pengaturan Nomor SK, dan tiga test lama yang menguji jalur yang dihapus. Model, tabel, policy, dan seeder `FoundationSkNumberSetting` dibiarkan (tidak dipakai lagi).

## 5. Migrasi di server

Jalankan file satu per satu (bukan `migrate` penuh):

```bash
git pull origin perbaikan-sk-yayasan
php artisan migrate --force --path=database/migrations/2026_12_17_100000_create_foundation_sk_batches_and_drafts.php
php artisan migrate --force --path=database/migrations/2026_12_17_110000_add_masa_berlaku_to_foundation_sk_batches_and_drafts.php
php artisan optimize:clear
```

## 6. Usulan SK Baru (pemeriksaan)

- Batas ukuran berkas unggahan pada form pengajuan diperbaiki dari ~1 GB menjadi 10 MB, sama dengan form edit.
- Beberapa test usulan gagal karena lingkungan SQLite (dua koneksi menulis bersamaan: "database is locked") dan karena test usang (mengasumsikan Admin Induk mengajukan langsung). Aplikasinya sendiri tidak ditemukan salah pada alur persetujuan. Pengajuan sungguhan perlu dicoba langsung di server.

## 7. Asumsi dan keterbatasan

- `<<Tahun Pelajaran>>` dihitung dari tanggal SK (Juli-Desember: tahun/tahun+1; Januari-Juni: tahun-1/tahun).
- `<<Tanggal Berlaku/Berakhir>>` memakai masa berlaku yang diisi di batch/draft; bila kosong memakai tanggal penugasan guru.
- Tahun lulus tidak tersimpan, jadi `<<Pendidikan dan Tahun Lulus>>` memakai isi pendidikan terakhir apa adanya.
- Pemadatan satu halaman dibatasi 80%; dokumen yang jauh lebih panjang tetap lebih dari satu halaman.
- Field "Teks Keputusan" (`sections.memutuskan`) di editor belum berpengaruh pada PDF.
- Tabel `migrations` di server tidak sinkron; perbaikannya belum dilakukan dan harus dengan persetujuan pemilik server.
- Test dengan dua koneksi database pada SQLite (`database is locked`) adalah masalah lingkungan test yang sudah ada sebelumnya.
