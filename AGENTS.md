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
- Jangan langsung memperbaiki kode.
- Jangan mengubah, membuat, atau menghapus file.
- Jangan melakukan commit atau push GitHub.
- Jangan mengubah database maupun konfigurasi server.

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
