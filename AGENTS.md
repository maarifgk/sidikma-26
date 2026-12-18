Lakukan audit kualitas kode pada proyek Laravel ini untuk mengurangi AI Slop dan risiko kerusakan fitur.

**Tahap 1 — Analisis**
1. Pelajari arsitektur dan struktur proyek.
2. Periksa kesesuaian kode dengan standar dan konvensi Laravel yang digunakan proyek.
3. Identifikasi duplikasi kode, fungsi tidak terpakai, logika berlebihan, serta potensi bug.
4. Periksa risiko pada autentikasi, hak akses pengguna, database, presensi, pembayaran, dan modul lainnya.
5. Periksa apakah ada implementasi baru yang sebenarnya sudah tersedia dalam proyek.

**Tahap 2 — Laporan**

Tampilkan:
- Temuan masalah dan lokasi file.
- Bukti masalah yang ditemukan.
- Tingkat risiko: tinggi, sedang, atau rendah.
- Rekomendasi perbaikan paling sederhana.
- Potensi dampak terhadap fitur yang sudah berjalan.

**ATURAN PENTING:**
- Mode default audit adalah read-only.
- Setelah persetujuan eksplisit pemilik untuk Recovery Task tertentu, controlled repair boleh mengubah hanya file source atau testing yang berada dalam scope task tersebut.
- Setiap controlled repair wajib memiliki Recovery Task ID, Root Cause ID, dan Defect ID, serta backup file sebelum perubahan.
- Jangan melakukan commit atau push GitHub.
- Jangan mengubah database maupun konfigurasi server.
- Controlled repair tidak boleh menyentuh modul presensi, `AttendanceSetting.php`, database asli atau production, migration production, `.env`, dependency, credential, deployment, image, container, volume, atau backup Docker.

Saya ingin memeriksa laporan audit terlebih dahulu sebelum memutuskan perubahan yang akan dilakukan.

## Protokol Pemulihan SIDIKMA

- Baca `AUDIT_SIDIKMA_2026.md` sebelum setiap perubahan.
- Setiap perubahan wajib memiliki Recovery Task ID, Root Cause ID, dan Defect ID.
- Gunakan UTF-8 tanpa BOM untuk source code, kecuali format file memerlukan format lain.
- Gunakan delimiter string ASCII U+0027 dan U+0022 sesuai bahasa; jangan gunakan smart quotes sebagai delimiter kode.
- Gunakan backtick U+0060 hanya pada konteks sintaks yang benar.
- Periksa karakter tersembunyi, Unicode homoglyph, escaping, interpolation, dan delimiter sebelum/ sesudah perubahan.
- Pertahankan Unicode sah pada nama, tulisan Arab, dan isi dokumen.
- Lakukan syntax lint terhadap seluruh file yang diubah dan analisis dampak terhadap shared component.
- Jalankan functional/regression testing hanya pada environment aman dan terisolasi.
- Jangan mengklaim fungsi berhasil tanpa bukti test dan verifikasi.
- Jangan memperbaiki seluruh defect sekaligus; ikuti urutan REC-01 sampai REC-12 dan hentikan pekerjaan bila prasyarat belum terpenuhi.

## Kebijakan Pemulihan — Implementation First

Mulai 14 Desember 2026, prioritaskan implementasi perbaikan source code aplikasi yang
telah terbukti diperlukan. Testing digunakan sebagai alat validasi berbasis risiko,
bukan sebagai tujuan untuk mengejar jumlah test PASS atau menyempurnakan testing
infrastructure tanpa kebutuhan.

- Gunakan targeted testing secukupnya; jangan mengulang audit, full regression, setup
  Docker, atau perbaikan fixture yang tidak relevan.
- Untuk satu masalah yang sama, batasi percobaan testing tambahan dan hentikan proses
  yang hang atau tidak memberi bukti dalam timeout yang wajar. Catat hambatan spesifik
  dan gunakan validasi alternatif yang sah bila tersedia.
- Setiap file PHP yang diubah tetap wajib melalui PHP lint, pemeriksaan encoding,
  karakter tersembunyi, `git diff --check`, dan analisis dampak shared component.
- Setiap paket perbaikan independen yang memenuhi quality gate disiapkan sebagai paket
  incremental 1–5 file, maksimal normal 10 file, untuk deployment manual oleh pemilik.
- Status `SIAP DITINJAU` harus dipisahkan dari `READY TO DEPLOY`. Jangan menyatakan
  siap production bila keamanan transaksi, kompatibilitas runtime, atau gate penting
  belum terbukti.
- Perubahan database production, `.env`, dependency, deployment, dan akses Hostinger
  tetap memerlukan persetujuan khusus dan tidak dilakukan otomatis.
- Modul presensi tetap dibekukan sepenuhnya. Jangan mengubah `AttendanceSetting.php`
  atau source presensi.

Traceability kebijakan: Recovery Task `REC-12-IMPLEMENTATION-FIRST`, Root Cause
`RCA-012-RECOVERY-EFFICIENCY`, Defect `DEF-POLICY-001`.

## Otomasi testing Docker SIDIKMA 26

Gunakan PowerShell berikut dari root proyek:

```powershell
.\scripts\test-docker.ps1
```

Runner ini menggunakan context `desktop-linux` melalui `--context`, sehingga
context global pengguna tidak diubah. Jika Docker Engine belum aktif, runner
mencoba menjalankan `docker desktop start`, lalu menunggu Engine dan database
testing sampai siap. Aplikasi memakai PHP 8.3 dan MariaDB 11.4 dengan database
terisolasi `sidikma_testing` serta volume bernama `sidikma_testing_mysql_data`.

`APP_URL` dan `ASSET_URL` testing diarahkan ke `http://127.0.0.1:8003` dan
tidak membaca `.env` utama. Container dan volume dipertahankan untuk pemakaian
berikutnya; runner tidak menjalankan `down -v`, reset database, migrasi produksi,
atau fallback ke Laragon/SQLite. Browser smoke test dijalankan melalui container
Playwright. Untuk sementara melewati smoke test browser:

```powershell
.\scripts\test-docker.ps1 -SkipBrowser
```

Jika Docker Engine tidak tersedia setelah batas waktu, runner berhenti dengan
pesan BLOCKED yang jelas. Jangan mengganti runner ini dengan pengujian native
tanpa persetujuan task.
