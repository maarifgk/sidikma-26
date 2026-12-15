# SIDIKMA Tahap 11 — Kandidat Release

Paket ini berisi delta source produksi dari baseline `0353129` untuk modul pembayaran, kuitansi PDF, keamanan billing, dan rincian IURAN.

## Perubahan inti

- Download kuitansi tersedia untuk lunas, sebagian lunas, dan belum lunas.
- Invoice belum lunas menampilkan total resmi, dibayar Rp 0, sisa tagihan, serta keterangan bahwa dokumen bukan bukti pembayaran yang telah diterima.
- Pembayaran sebagian memakai akumulasi transaksi `paid` yang sah.
- Policy dan school-scope tetap berlaku pada endpoint PDF.
- Desain header HD, watermark, A5 landscape satu halaman, dan footer dipertahankan.
- QRIS Midtrans, service rincian IURAN, dan mapping periode sebelumnya ikut dipaketkan sebagai delta produksi.

## Batas paket

- File preview, database SQLite preview, kredensial, `.env`, cache runtime, dependency, dan hasil render PDF tidak termasuk paket produksi.
- Test tidak termasuk paket produksi; validasi dilakukan terpisah pada environment testing terisolasi.

## Rollback

Sebelum staging, simpan salinan file target produksi. Jika rollback diperlukan, pulihkan file dari backup sebelum perubahan Tahap 11, lalu bersihkan cache aplikasi/view sesuai prosedur server.
