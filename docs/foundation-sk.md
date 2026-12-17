# Foundation SK

Modul ini mengelola template, nomor, upload/import, generate PDF, dan dokumen SK Yayasan.

## Alur kerja

Menu **SK Yayasan** mengikuti urutan kerja: **Ringkasan → Template SK → Nomor SK → Generate SK → Dokumen SK**.

1. **Template SK**: desain kop, isi, tanda tangan, dan tembusan. Preview memakai tampilan yang sama dengan PDF hasil generate.
2. **Nomor SK**: buat periode, pola nomor, dan rentang nomor. Sasaran nomor bisa dibatasi per sekolah atau per guru.
3. **Generate SK**: pilih periode, template, dan sekolah/guru. Nomor, PDF, dan dokumen disimpan dalam satu transaksi; jika gagal, nomor tidak terpakai. Guru yang sudah punya SK pada template dan tahun yang sama dilewati kecuali opsi "Buat ulang" dinyalakan.
4. **Dokumen SK**: daftar seluruh dokumen (hasil generate, upload, atau import) dan unduhan.

Seluruh generate melewati satu service: `App\Services\FoundationSkGenerationService`.

## Hak akses

- `sk-yayasan.view`: melihat ringkasan, template, dan dokumen sesuai scope.
- `sk-yayasan.manage`: upload, import, dan mengelola template.
- **Generate SK dan Nomor SK hanya untuk admin-induk** yang memiliki `sk-yayasan.manage`.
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
