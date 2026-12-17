# Foundation SK

Modul ini mengelola template, nomor, upload/import, generate PDF, dan dokumen SK Yayasan.

## Alur kerja

Menu **SK Yayasan**: **Ringkasan → Template SK → Generate SK → Dokumen SK**. Menu Nomor SK sudah digabung ke Generate SK.

1. **Template SK**: desain kop, isi, tanda tangan, dan tembusan. Preview memakai tampilan yang sama dengan PDF.
2. **Generate SK** (satu halaman):
   - **Buat generate baru**: nama, template, sasaran (per periode perpanjangan Januari/Juli, per sekolah, atau per guru), nomor mulai + digit + teks nomor, tanggal SK, dan penandatangan.
   - Sistem **otomatis membuat draft** per guru dengan nomor berurutan. Draft belum memakai nomor resmi dan belum ada PDF.
   - **Tinjau & ubah** nomor, tanggal, dan penandatangan per draft; **Preview** membuka PDF tanpa menyimpan apa pun.
   - **Generate PDF**: seluruh draft dibuat dalam satu transaksi, nomor dikunci di sini. Jika satu nomor bentrok dengan SK lain, semuanya dibatalkan.
3. **Dokumen SK**: daftar dokumen (generate/upload/import) beserta nomor SK dan unduhan.

Logika ada di `App\Services\FoundationSkBatchService`. Tabel: `foundation_sk_batches`, `foundation_sk_drafts`, dan kolom `nomor_sk` (unik) pada `foundation_sk_documents`. Jalankan `php artisan migrate` setelah deploy.

Teks nomor mendukung `{{tahun}}` dan `{{bulan_romawi}}` dari tanggal SK. Tabel lama `foundation_sk_number_settings` tidak lagi dipakai dan tidak dihapus.

## Hak akses

- `sk-yayasan.view`: melihat ringkasan, template, dan dokumen sesuai scope.
- `sk-yayasan.manage`: upload, import, dan mengelola template.
- **Generate SK hanya untuk admin-induk** yang memiliki `sk-yayasan.manage`.
- Admin-sekolah-madrasah dibatasi `accessibleSchoolIds()` untuk melihat dokumen.
- Guru/pegawai dapat mengunduh dokumen **miliknya sendiri** lewat route unduh terotorisasi (`FoundationSkDocumentPolicy::view`).

## Instalasi

```bash
php artisan migrate
php artisan db:seed --class=Database\\Seeders\\FoundationSkSeeder
```

Seeder bersifat idempotent. Disk `documents` menggunakan private storage (`storage/app/private/documents`). Dokumen tidak boleh dibuka melalui URL publik; gunakan controller download terotorisasi.

## Operasional

Upload satu file dan import batch (pencocokan nama file ke guru) tersedia di **Ringkasan**. Hasil generate dapat diunduh per dokumen dari halaman Generate atau Dokumen SK.

## Troubleshooting

Jika muncul `relation foundation_sk_documents does not exist`, jalankan `php artisan migrate` pada database aplikasi, lalu `php artisan optimize:clear`. Pastikan disk `documents` tersedia dan ekstensi ZIP aktif untuk export ZIP.

## Concurrency

Reservasi nomor memakai transaction dan `lockForUpdate()`. Verifikasi concurrency harus menggunakan MySQL/PostgreSQL; SQLite hanya cocok untuk test fungsional dan tidak membuktikan row locking.
