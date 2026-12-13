# LAPORAN AUDIT MENYELURUH DAN MASTER RECOVERY PLAN APLIKASI SIDIKMA 26 (SIDAMAR)

Tanggal finalisasi: 13 Desember 2026 (Asia/Jakarta)

## Navigasi laporan final

- [BAB I — Ringkasan Eksekutif](#bab-i--ringkasan-eksekutif)
- [BAB II — Profil dan Arsitektur](#bab-ii--profil-dan-arsitektur-aplikasi)
- [BAB III — Kondisi Database](#bab-iii--kondisi-database)
- [BAB IV — Kondisi Menu dan Fitur](#bab-iv--kondisi-seluruh-menu-dan-fitur)
- [BAB V — Backend dan Frontend](#bab-v--kondisi-backend-dan-frontend)
- [BAB VI — Keamanan dan Integrasi](#bab-vi--keamanan-dan-integrasi)
- [BAB VII — Kondisi Pengujian](#bab-vii--kondisi-pengujian)
- [BAB VIII — Analisis Akar Permasalahan](#bab-viii--analisis-akar-permasalahan)
- [BAB IX — Master Defect Register](#bab-ix--master-defect-register)
- [BAB X — Target Arsitektur](#bab-x--target-arsitektur-sidikma)
- [BAB XI — Master Recovery Roadmap](#bab-xi--master-recovery-roadmap)
- [BAB XII — Daftar Pekerjaan Perbaikan](#bab-xii--daftar-pekerjaan-perbaikan)
- [BAB XIII — Protokol Wajib AI Agent](#bab-xiii--protokol-wajib-ai-agent)
- [BAB XIV — System Acceptance Criteria](#bab-xiv--system-acceptance-criteria)
- [BAB XV — Dashboard Pemulihan](#bab-xv--dashboard-pemulihan)
- [BAB XVI — Keterbatasan Audit](#bab-xvi--keterbatasan-audit)
- [BAB XVII — Kesimpulan Akhir](#bab-xvii--kesimpulan-akhir)
- [Lampiran teknis Tahap 1–7](#audit-tahap-1--sidikma-26--sidamar)

Dokumen ini adalah ringkasan final dan pedoman pemulihan. Seluruh bukti teknis, lokasi file, nomor baris, defect register historis, schema, dan hasil audit Tahap 1–7 dipertahankan pada bagian rinci setelah bab final dan tidak dihapus.

## BAB I — RINGKASAN EKSEKUTIF

SIDIKMA memiliki implementasi aplikasi yang luas dan nyata: 38 resource, 25 halaman khusus, 114 page class, 194 action UI, 62 model, 20 controller, 32 service, 35 policy, dan 137 migration. Namun, ketersediaan class/menu tidak sama dengan fungsi yang terbukti berjalan. Test runtime yang dijalankan dalam audit adalah **0** dan seluruh fungsi runtime masih memerlukan validasi.

Masalah paling penting bukan satu menu tertentu, melainkan kontrak inti yang tersebar antara schema, migration, model, service, connection, identity, policy, settings, route, dan dependency. Schema production-only berisi 76 tabel, 126 foreign key, dan 38 relasi cascade. Perbandingan statis menemukan 8 ketidaksesuaian/potensi ketidaksesuaian, terutama payment/Midtrans, batas waktu presensi, dokumen SK, fallback presensi, dan atribut legacy users.

Aplikasi masih layak dipulihkan bertahap. Rebuild total belum didukung bukti dan berisiko menghilangkan aturan bisnis, relasi, dokumen, dan histori. Strategi terbaik adalah memperbaiki foundation contract terlebih dahulu, lalu identity/school-scope/authorization, legacy boundary, modul presensi/SK/mutasi/payment, dan baru regression gate/deployment.

Risiko operasional tertinggi: data keuangan tidak konsisten, scope sekolah salah, presensi tidak dapat menyimpan atau membaca pengaturan, workflow SK/mutasi terputus, dan perubahan satu komponen menyebabkan regresi lintas modul. Kesimpulan production tetap terbatas: source deployment, log production, migration history, dependency production, runtime, dan integritas isi database belum tersedia.

### Prioritas pemulihan

1. **P1 — Foundation contract:** source/deployment baseline, connection boundary, identity/school scope, schema/migration matrix, dan authorization.
2. **P1 — Fungsi inti:** pembayaran manual/tagihan, presensi, SK, dan mutasi setelah contract stabil.
3. **P2 — Boundary pendukung:** legacy adapter, storage/PDF/ZIP, route, import/export, observability.
4. **P3 — Technical debt:** formatting, traceability, artifact hygiene, dan optimasi setelah stabil.

Recovery task pertama yang direkomendasikan: **REC-01 — Bekukan baseline source, schema, migration, dependency, log, dan release artifact**. Task ini tidak mengubah aplikasi; tujuannya memastikan perbaikan berikutnya menyentuh source/schema/deployment yang benar dan memiliki rollback.

## BAB II — PROFIL DAN ARSITEKTUR APLIKASI

Project lokal adalah aplikasi Laravel dengan manifest lokal yang mendeklarasikan PHP `^8.3`, Laravel Framework `^13.8`, Filament `^5.0`, Livewire melalui dependency Filament, Dompdf wrapper, Spatie Activitylog/Permission, Midtrans PHP, PHPUnit, Faker, dan tool development. Manifest/dependency lokal bukan bukti versi production. Audit Tahap 1–2 menemukan lock/vendor Laravel lokal tidak sinkron (`AUD-002`, `AUD2-004`).

Struktur utama: `app/Models`, `app/Http/Controllers`, `app/Services`, `app/Policies`, Filament resources/pages, views, `routes/web.php`, migrations, factories/seeders, dan tests. Arsitektur memakai model Eloquent + Filament/Livewire UI, service workflow, policy/Gate, storage/PDF/ZIP, serta lebih dari satu connection yang dipilih melalui konfigurasi/environment.

Peta dependency inti: authentication/user → membership/school scope → policy; employee → attendance/SK/mutation; school/foundation → attendance/SK/payment; settings → panel/provider/attendance/payment; payment/SK → reports/storage. Legacy snapshot/fallback masih menyentuh attendance, SK, mutation, dan payment. Peta detail ada pada Bagian 34 dan Bagian 98.

## BAB III — KONDISI DATABASE

### Ringkasan struktur production

Schema `C:\SIDIKMA_AUDIT_PRIVATE\SIDIKMA_PRODUCTION_SCHEMA.sql` tervalidasi sebagai schema-only: 99.828 byte, 2.114 baris, 76 tabel, 126 foreign key, 38 `ON DELETE CASCADE`, tanpa `INSERT INTO`, `REPLACE INTO`, atau `LOAD DATA`. SQL tidak diimpor/dieksekusi.

Inventaris 76 tabel: `academic_years`, `activity_log`, `activity_requirements`, `application_settings`, `approval_requests`, `attendance_events`, `attendance_leave_requests`, `attendance_records`, `attendance_settings`, `audit_logs`, `batik_orders`, `batik_products`, `cache`, `cache_locks`, `complaints`, `correspondence_requests`, `correspondence_types`, `decree_correction_requests`, `decree_proposals`, `decree_requirements`, `decree_submissions`, `decree_submission_status_histories`, `decree_submission_types`, `decree_templates`, `documents`, `educator_recaps`, `employees`, `employee_activity_requests`, `employee_assignments`, `employee_mutations`, `employee_positions`, `failed_import_rows`, `failed_jobs`, `foundations`, `foundation_annual_reports`, `foundation_board_members`, `foundation_sk_documents`, `foundation_sk_number_settings`, `foundation_sk_templates`, `foundation_work_programs`, `imports`, `job_batches`, `jobs`, `learning_modules`, `legacy_migration_records`, `memberships`, `midtrans_transactions`, `migrations`, `model_has_permissions`, `model_has_roles`, `mutation_requirements`, `notifications`, `password_reset_tokens`, `payment_fee_items`, `payment_invoices`, `payment_transactions`, `payment_types`, `permissions`, `proposal_requests`, `roles`, `role_has_permissions`, `schools`, `school_head_achievements`, `school_head_certificates`, `school_head_job_histories`, `school_head_trainings`, `school_heads`, `school_origins`, `secretariat_agendas`, `sessions`, `sipinter_requirements`, `sipinter_updates`, `student_enrollments`, `treasury_transactions`, dan `users`.

Schema tidak membuktikan isi data, migration batch yang dijalankan, orphan, duplicate, atau source deployment. `ON DELETE CASCADE` adalah risiko struktural; tidak ada bukti penghapusan aktual.

### Delapan ketidaksesuaian schema/source

| ID | Temuan | Bukti utama | Status |
|---|---|---|---|
| AUD5B1-001 | `midtrans_transactions.snap_token` dipakai source tetapi tidak ada pada schema | `MidtransPaymentService.php:58,74,82`; schema `:762-779`; migration `2026_10_28_060000...:16,35` | Statis terverifikasi; runtime production belum |
| AUD5B1-002 | `application_settings.midtrans_is_production` dipakai source tetapi tidak ada pada schema | Payment service/gateway/settings page; schema `:48-63` | Statis terverifikasi; runtime belum |
| AUD5B1-003 | `payment_transactions.midtrans_transaction_id` dipakai sebagai key tetapi tidak ada pada schema | `MidtransPaymentService.php:169`; model; schema `:861-880` | Statis terverifikasi; runtime belum |
| AUD5B1-004 | `payment_transactions.legacy_payment_id` production `NOT NULL`, callback tidak mengisi | Schema `:866`; service `:169-178` | Statis terverifikasi; runtime belum |
| AUD5B1-005 | `check_in_end`/`check_out_end` dipakai source tetapi tidak tampak pada `attendance_settings` | Schema `:163-184`; model/page presensi; repair migration | Statis terverifikasi; runtime belum |
| AUD5B1-006 | `foundation_sk_documents.sk_template_id` production `NOT NULL`, migration lokal menjadikannya nullable | Schema `:625`; migration nullable `:10-17` | Drift statis terverifikasi |
| AUD5B1-007 | `attendance_permissions` dirujuk fallback tetapi tidak ada dalam 76 tabel | `AttendanceDashboard.php:130-131`; inventaris schema | Potensi fallback; runtime belum |
| AUD5B1-008 | Service masih membentuk atribut legacy users yang tidak ada pada schema normalized | `DecreeProposalApprovalService.php:62-73`; schema users; guarded create pages | Statis terverifikasi; jalur runtime belum |

### Risiko integritas dan kehilangan data

Konflik `user_id`/`employee_id`/`school_id`, orphan, duplicate, status tidak valid, dan cascade aktual memerlukan query agregat production yang belum tersedia. Identity target tetap memisahkan account `users`, person/employee `employees`, membership, assignment, school, foundation, dan mutation history. Tidak ada rekomendasi untuk menggabungkan atau menghapus users/employees.

## BAB IV — KONDISI SELURUH MENU DAN FITUR

Inventaris 38 resource, 25 halaman khusus, 114 page class, dan 194 action UI dipertahankan pada Bagian 4, 20, 96, dan 97. Semua fungsi runtime berstatus **BELUM TERVERIFIKASI** karena test dijalankan 0. Matriks Bagian 97 mengelompokkan seluruh kelompok menu tanpa menganggap setiap action sebagai menu unik; setiap action harus dipetakan satu per satu saat recovery.

Resource mencakup academic years, activities, approval, arrears, batik, billing, complaints, correspondence, decree, educator recap, employee/activity/position/mutation, finance, foundation, learning, invoice, payment, proposal, school/head/origin/profile, secretariat, Sipinter, SK, student, treasury, dan users. Halaman khusus mencakup dashboard, settings, presensi, audit/decree/payment/foundation SK, app pages, auth pages, webhook/local payment/download/file/map/selfie/attachment endpoints.

Tidak ada menu yang dinyatakan normal hanya karena class/action ada. Risiko menu terberat adalah identity/school scope, presensi, SK/mutasi, billing/payment, download/storage, settings, dan authorization.

## BAB V — KONDISI BACKEND DAN FRONTEND

Backend memiliki model, controller, service, policy, middleware, observer/event/queue yang saling terhubung. Defect utama adalah contract yang tersebar: service status SK, payment callback, attendance fallback, connection khusus, schema guard, dan policy/scope.

Frontend Filament/Livewire memiliki action, form, table, tab, modal, upload, download, dan page surface yang luas. Static action tidak membuktikan request berhasil, policy backend benar, data tersimpan, file aman, atau pesan error sesuai. Route collision (`AUD-005`) dan shared provider/settings (`AUD3-006`) dapat membuat perubahan UI berdampak lintas modul.

Technical debt: 137 migration dengan repair/legacy/alter tersebar, artifact/testing data bercampur (`AUD-008`), dependency lock/vendor mismatch lokal (`AUD-002`), duplicate callback, exception masking (`AUD3-007`), query dashboard kompleks (`AUD-010`), dan traceability Git (`AUD-013`).

## BAB VI — KEAMANAN DAN INTEGRASI

Authentication dan permission memiliki kontrol positif melalui Filament/policy, tetapi boundary masih tersebar antara menu visibility, policy, controller, query scope, membership, dan assignment (`AUD4-010`). School isolation memerlukan role × school × record × action matrix; belum ada validasi runtime.

Database connection boundary adalah risiko P1: default, `sidikma_induk`, `mysql_sidikma`, fallback environment, dan dynamic selection harus memiliki contract eksplisit. Shared settings/global-school precedence mempengaruhi presensi, payment, panels, PDF, dan navigation. Transaction database tidak otomatis membuat storage/PDF/ZIP/external gateway atomik (`AUD4-006`, RCA-010).

Blast radius terbesar: `User`/`Employee`, membership/assignment, connection config, migration/schema, panel providers, policies, payment service, attendance settings, SK status/storage, dan dependency artifact. Change impact matrix lengkap dipertahankan pada Bagian 36 dan dirangkum pada Bagian 77/98.

## BAB VII — KONDISI PENGUJIAN

Terdapat 107 file `*Test.php`, 489 method `test_*`, 111 file PHP pada `tests`, 81 file memakai database/testing trait, dan test lintas modul untuk sebagian identity, presensi, SK, payment, import/export, policy, dan resource. Namun:

- Test dijalankan: **0**.
- Tahap 6B: **TERBLOKIR sebelum eksekusi** dan tidak dilanjutkan atas keputusan pemilik.
- Tidak ada status PASS/FAIL yang boleh disimpulkan.
- SQLite testing belum tentu merepresentasikan MySQL/MariaDB production.
- `sidikma_induk`/legacy connection belum terbukti aman untuk test.

Regression wajib mencakup identity, school scope, authorization, connection, settings, presensi, SK, mutasi, payment manual, reports, export, storage, route, migration, dan dependency. Matrix lengkap ada di Bagian 77 dan 6A.

## BAB VIII — ANALISIS AKAR PERMASALAHAN

Root cause register resmi adalah RCA-001 sampai RCA-012 pada Bagian 93. Akar paling kuat secara statis: schema drift, identity fragmentation, connection boundary, legacy core path, payment duplication, shared settings/provider, school-scope authorization, dependency parity, dan regression/observability gap.

Fakta dibedakan dari hipotesis: schema/source mismatch dan duplicate route adalah defect statis; gejala production, data inconsistency, error frequency, dan active deployment path masih memerlukan bukti production/runtime. Diagram sebab-akibat dan dependency map ada pada Bagian 98.

## BAB IX — MASTER DEFECT REGISTER

### Rekap konsolidasi

Audit mempertahankan 33 ID defect heading historis (`AUD-001..013`, `AUD2-001..007`, `AUD2A-001`, `AUD3-001..008`, dan ID Tahap 4 yang tercatat), ditambah 8 ID schema `AUD5B1-001..008`. Alias lintas tahap tidak dihitung sebagai defect baru. Severity register sebelumnya memuat P0=0 production terverifikasi, P1=10 source/potential, P2=8 source/maintainability, P3=4 quality/environment; tambahan Tahap 5B-1 adalah P1=6 dan P2=2. Angka tersebut adalah baris severity/register, bukan klaim jumlah defect production unik.

| Rekap prioritas | Jumlah register | Status |
|---|---:|---|
| P0 | 0 | Tidak ada P0 production terverifikasi |
| P1 | 16 minimum pada register gabungan | Source/potential; production belum terbukti |
| P2 | 10 minimum pada register gabungan | Source/maintainability/schema potential |
| P3 | 4 | Quality/environment/traceability |
| Recovery root cause | 12 | RCA-001 sampai RCA-012 |
| Recovery task | 12 | REC-01 sampai REC-12, seluruhnya belum dikerjakan |

Rincian ID, file, nomor baris, status, dampak, dan rekomendasi tetap ada pada Bagian 6, 20, 47, 57, 64, 69, dan 93. Master register tidak menaikkan temuan menjadi defect production tanpa log/source hash/runtime.

## BAB X — TARGET ARSITEKTUR SIDIKMA

Target boundary yang direkomendasikan:

| Domain | Sumber kebenaran yang disarankan | Keputusan yang memerlukan konfirmasi |
|---|---|---|
| Login/account | `users` | aturan akun tanpa employee dan login phone/email |
| Pegawai | `employees` | field wajib, account linkage, status aktif |
| Sekolah induk/organisasi | `schools` + `foundations` | definisi sekolah induk versus assignment |
| Penugasan | `employee_assignments` | effective date, multi-school, active assignment |
| Membership/scope | `memberships` | precedence terhadap assignment/role |
| Histori mutasi | `employee_mutations` + assignment/history | kapan perubahan efektif dan audit |
| Hak akses | roles/permissions + policy contract | role versus membership dan deny-by-default |
| Presensi | attendance records/events/settings/leave | sumber school_id dan precedence settings |
| SK | decree proposal/submission/document/status history | lifecycle dan employee linkage |
| Tagihan | `payment_invoices` | manual payment status/amount/source |
| Pembayaran | canonical payment transaction/state machine | Midtrans disabled/aktif dan reconciliation |
| Settings | application + school-scoped settings | global-school-user precedence |
| Connection | satu explicit primary boundary; legacy adapter terisolasi | apakah production memiliki DB terpisah |
| Compatibility | adapter/read-only migration boundary | kapan legacy path boleh dihapus |

Keputusan bisnis pada kolom terakhir harus disetujui pemilik sebelum implementasi.

## BAB XI — MASTER RECOVERY ROADMAP

Roadmap resmi terdiri dari 6 fase dan 12 task: REC-01 sampai REC-12 pada Bagian 100. Urutan: baseline → connection → identity/scope → schema contract → authorization/settings/legacy → presensi/SK/mutasi/payment → dependency/route → regression gate → traceability. Seluruh task berstatus **BELUM DIKERJAKAN**.

| Fase | Scope | Task |
|---|---|---|
| Fase 1 — System Foundation Stabilization | baseline, connection, schema, dependency/route | REC-01, REC-02, REC-04, REC-10 |
| Fase 2 — Identity, School Scope, Authorization | identity mapping, membership, policy | REC-03, REC-05 |
| Fase 3 — Shared Component/Legacy | settings, legacy adapter, attendance boundary | REC-06, REC-08 |
| Fase 4 — Functional Recovery | payment manual, SK, mutation, document | REC-07, REC-09 |
| Fase 5 — Regression/Production Readiness | sandbox, test, observability | REC-11 |
| Fase 6 — Maintenance/Technical Debt | release traceability | REC-12 |

Detail file, prasyarat, risiko, rollback, acceptance criteria, dan pengujian wajib dipertahankan pada Bagian 100.

## BAB XII — DAFTAR PEKERJAAN PERBAIKAN

Pekerjaan pertama yang paling aman adalah **REC-01**: kumpulkan source hash deployment, schema production yang sudah tersedia, migration table production, dependency manifest, versi runtime, route list, dan log tersanitasi; jangan mengubah aplikasi. Masalah yang diselesaikan adalah ketidakpastian baseline, bukan defect fungsional.

Ruang lingkup REC-01 hanya artifact/bukti dan change-control. `.env`, credential, upload, data personal, database, vendor, source, dan deployment tidak boleh diubah. Acceptance criteria: semua artifact diberi versi/hash, source lokal tidak diasumsikan production, bukti rahasia disanitasi, owner menyetujui baseline, dan rollback berupa kembali ke artifact baseline.

Pekerjaan setelahnya wajib memakai satu REC ID per paket, menyebut file yang boleh/terlarang, dampak DB, modul terdampak, prasyarat, test, acceptance criteria, rollback, serta stop condition. Tidak ada pekerjaan yang dinyatakan selesai sebelum test dan verifikasi.

## BAB XIII — PROTOKOL WAJIB AI AGENT

AI Agent wajib membaca laporan, memilih Recovery Task ID, memeriksa source/dependency/impact, menjelaskan rencana, menyiapkan backup/rollback, memperoleh persetujuan untuk perubahan berisiko, mengubah satu kelompok kecil, menjalankan test pada environment aman, melakukan regression, mencatat perubahan, dan meminta persetujuan deployment. Dilarang memperbaiki seluruh defect sekaligus, menghapus fallback tanpa analisis, menjalankan migration destructive, mengubah data production, mengaktifkan Midtrans tanpa persetujuan, atau menyebut selesai hanya karena syntax valid.

## BAB XIV — SYSTEM ACCEPTANCE CRITERIA

SIDIKMA hanya dapat dinyatakan stabil setelah fungsi kritis lulus aturan bisnis; source kompatibel schema production; identity, school scope, authorization, presensi, SK, mutasi, tagihan, pembayaran manual, reports/export, storage, dan audit konsisten; tidak ada P0/P1 aktif yang menghalangi operasional; regression fungsi terdampak berhasil; backup/rollback/deployment tervalidasi; serta tidak ada kehilangan data/pelanggaran akses dalam pemeriksaan yang memadai.

Kriteria ini belum tercapai dan tidak boleh dianggap tercapai berdasarkan audit statis.

## BAB XV — DASHBOARD PEMULIHAN

| Fase | Total task | Belum dikerjakan | Dalam pengerjaan | Terblokir | Menunggu validasi | Selesai terverifikasi |
|---|---:|---:|---:|---:|---:|---:|
| Fase 1 | 4 | 4 | 0 | 0 | 0 | 0 |
| Fase 2 | 2 | 2 | 0 | 0 | 0 | 0 |
| Fase 3 | 2 | 2 | 0 | 0 | 0 | 0 |
| Fase 4 | 2 | 2 | 0 | 0 | 0 | 0 |
| Fase 5 | 1 | 1 | 0 | 0 | 0 | 0 |
| Fase 6 | 1 | 1 | 0 | 0 | 0 | 0 |
| **Total** | **12** | **12** | **0** | **0** | **0** | **0** |

Dashboard defect: P0=0 production terverifikasi; P1=16 minimum register gabungan; P2=10 minimum; P3=4; root cause=12; recovery task=12; test runtime=0; fungsi terinventarisasi=194 action UI plus 63 resource/page surfaces; seluruh fungsi runtime belum terverifikasi. Defect yang memerlukan bukti production mencakup seluruh temuan yang statusnya runtime/production blocked, termasuk identity, connection, authorization, schema migration status, 8 schema findings, payment, presensi, SK, mutasi, dan integritas data. Karena alias lintas tahap, angka itu tidak dihitung sebagai defect tambahan.

## BAB XVI — KETERBATASAN AUDIT

- Source production belum terbukti identik dengan source lokal.
- Log production belum tersedia.
- Migration history production belum tersedia.
- Dependency dan versi PHP/database production belum terverifikasi.
- Integritas isi database production belum terverifikasi.
- Test runtime tidak dijalankan.
- Tahap 5B-2 selesai sebagian.
- Tahap 6B terblokir sebelum eksekusi dan tidak dilanjutkan atas keputusan pemilik.
- Tidak ada defect production terverifikasi.
- Schema-only tidak membuktikan data, migration batch, deployment, atau runtime.
- SQLite testing tidak boleh dianggap setara MySQL/MariaDB production.
- Tidak ada persentase kesehatan aplikasi yang sah untuk diberikan.

## BAB XVII — KESIMPULAN AKHIR

SIDIKMA saat ini adalah aplikasi besar yang secara source memiliki banyak modul, tetapi belum memiliki kontrak inti dan baseline runtime yang cukup kuat untuk disebut stabil. Kerusakan berulang paling mungkin terjadi karena schema drift, identity/school scope yang tersebar, connection/fallback berbeda, legacy path yang masih berada di core workflow, payment callback ganda, shared settings/provider, dependency parity, dan regression gate yang belum berjalan.

Aplikasi tidak perlu langsung dibangun ulang. Pemulihan bertahap dengan refactoring terbatas adalah pilihan paling aman. Bagian paling berisiko adalah schema/migration contract, identity/school scope, connection boundary, payment, presensi, authorization, dan shared settings. Pekerjaan pertama adalah REC-01 untuk membekukan baseline; setelah itu REC-02/03/04 sebelum perubahan fungsional.

Sebelum perubahan berisiko atau deployment, pemilik harus menyediakan/menyetujui source hash, migration history, dependency/runtime manifest, log tersanitasi, agregat integritas, business rules identity/scope/payment, backup/rollback, dan environment testing terisolasi. Audit dan seluruh tahap analisis berakhir di sini. Tidak ada perbaikan aplikasi dilakukan.

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

Status: SELESAI untuk Tahap 1 — Analisis awal read-only. Tidak ada source code, database, konfigurasi, dependency, atau riwayat Git yang sengaja diubah. File yang dibuat hanya laporan ini. Beberapa perintah Artisan diagnostik menulis error ke `storage/logs/laravel.log` yang sudah ada; entry audit tersebut ditandai dan tidak dipakai sebagai bukti defect fungsional.

## 1. Metode dan batasan

Pemeriksaan dilakukan dengan:

- inspeksi filesystem dan struktur folder;
- pembacaan `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `.env` secara tersanitasi, konfigurasi, migration, seeder, route, model, controller, service, policy, middleware, Filament page/resource, view, test, dan log;
- `php artisan about`, `php artisan route:list`, `php artisan db:show` (read-only), `php -l`, Composer validation/platform check, npm dependency inspection, Git status/history, dan Pint mode `--test`;
- tidak menjalankan migration, seeder, reset, rollback, test suite, build, install/update dependency, atau operasi yang menulis ke database.

Rahasia tidak ditampilkan. Nilai password, token, API key, APP_KEY, username, dan secret pada `.env` disamarkan.

## 2. Kondisi awal aplikasi

| Area | Hasil terverifikasi |
|---|---|
| Git | Branch `main`, bersih sebelum laporan dibuat, `main...origin/main` (`+0 -0`), HEAD `283e8ad` tanggal 10 Desember 2026. |
| PHP | PHP 8.3.30; ekstensi platform Composer yang diperlukan terdeteksi sukses. |
| Laravel runtime | Laravel Framework 13.24.0; `php artisan about` berhasil boot. |
| Filament/Livewire | Filament 5.7.6; Livewire 4.3.5; Spatie Permission 8.3.0. |
| Frontend | Vite 8.2.2, Tailwind 4.3.3, Laravel Vite Plugin 3.2.0, Leaflet 1.9.4, Concurrently 9.2.4. |
| Environment | `APP_ENV=local`, debug OFF, URL `https://app.sidikma.id`, timezone Asia/Jakarta. Driver aktif: MySQL, file cache/session, database queue, mail log. |
| Route registration | Berhasil; 194 route terdaftar: 111 admin, 56 app, 27 controller/external. |
| Syntax | 702 file PHP pada `app`, `bootstrap`, `config`, `database`, `routes`, dan `tests` diperiksa; 0 syntax failure. |
| Composer | `composer.json` valid; platform requirements pada vendor sukses. Composer executable tidak ada di PATH, tetapi bundled `composer.phar` tersedia. |
| DB lokal | TERBLOKIR: TCP `127.0.0.1:3306` gagal dan `php artisan db:show --database=mysql` mendapat `SQLSTATE[HY000] [2002] ... target machine actively refused it`. |
| Test | Discovery saja berhasil menampilkan suite; test tidak dijalankan untuk menjaga read-only. |
| Log | `storage/logs/laravel.log` sekitar 5.88 MB, log lama sekitar 7.44 MB; terdapat error berulang yang dijelaskan pada Temuan. |

Catatan: dua error pada timestamp 13 Desember 2026 pukul 16:56–16:58 di log berasal dari pemeriksaan audit ini (`--columns` tidak didukung dan koneksi DB ditolak); error tersebut tidak dipakai sebagai bukti defect fungsional selain fakta DB memang tidak tersedia.

## 3. Arsitektur dan struktur

| Lapisan | Implementasi |
|---|---|
| Framework | Laravel 13, bootstrap modern di `bootstrap/app.php`. |
| UI/admin | Filament Panel `admin` di `app/Providers/Filament/AdminPanelProvider.php` dan Panel `app` di `app/Providers/Filament/AppPanelProvider.php`. |
| UI rendering | Blade/Livewire; 73 view files, custom vendor override pada `resources/views/vendor/filament-panels`. |
| Frontend custom | `resources/js/app.js` dan `resources/css/app.css`; fungsi utama UI berasal dari Filament/Blade. Leaflet dipakai untuk peta presensi. |
| HTTP | `routes/web.php` dan `routes/console.php`; 20 controller files termasuk base controller. |
| Domain logic | 32 service files, termasuk attendance, workflow SK, dokumen, geocoding, dan payment. |
| Authorization | 35 policy files, role/permission melalui Spatie, panel middleware, dan policy checks pada resource/controller. |
| Data | 62 model files, termasuk 61 domain model dan concern `AddsAuditContext`; 137 migration dan 3 seeder. |
| Storage | Disk local/private, disk dokumen/attendance/complaint dan modul lain; `public/storage` adalah junction yang terhubung ke `storage/app/public`. |
| Integrasi | Midtrans, geocoding/map tile, PDF/Dompdf, import/migrasi legacy SIDIKMA, notification, file download. |

`bootstrap/app.php:19-21` mempercayai semua proxy (`trustProxies('*')`), memasang `SecurityHeaders`, dan mengecualikan hanya endpoint webhook Midtrans dari CSRF. Panel app menggunakan ulang beberapa halaman presensi dari namespace admin; contohnya `app/Providers/Filament/AppPanelProvider.php:5-8,261-264`.

## 4. Daftar modul aplikasi

### Modul resource/admin yang terdaftar

Academic Years, Activities, Approval Requests, Arrears/Tunggakan, Batik Orders, Batik Products, Billings, Complaints, Correspondence Requests, Decree Correction Requests, Decree Proposals, Decree Submissions, Educator Recaps, Employee Activity Requests, Employee Mutations, Employee Positions, Employees, Financial Reports, Foundation Annual Reports, Foundations, Foundation SK Documents, Foundation SK Number Settings, Foundation SK Templates, Foundation Work Programs, Invoice Schools, Learning Modules, Payment Types, Proposal Requests, School Heads, School Origins, School Profiles, Schools, Secretariat Agendas, Sipinter Updates, SK Yayasan Documents, Student Enrollments, Treasury Transactions, dan Users.

### Modul halaman khusus

- Admin: dashboard, application settings, attendance dashboard/leave/report/settings, audit logs, decree dashboard, payment page, institution profile, foundation decree dashboard, foundation SK dashboard/generate, edit payment information.
- App: dashboard, presensi saya, pengajuan izin, pengaduan saya, SK saya, pembayaran saya, profil saya, school decrees.
- Auth: integrated login, request password reset, reset password.
- Endpoint non-resource: webhook Midtrans, local payment, file/document download, dokumen SK/proposal, template administrasi/Sipinter/mutasi, peta dan pencarian lokasi presensi, selfie/attachment presensi, attachment pengaduan, gambar produk batik.

## 5. Peta komponen kode

- Model: 62 file di `app/Models`; model mencakup user/role/permission, organisasi/foundation/school/membership, employee, attendance, decree/workflow, document, payment, finance, learning, complaint, batik, student, dan secretariat.
- Controller: 20 file di `app/Http/Controllers`; seluruh controller selain `Controller` muncul pada referensi route atau panel/service. Heuristik referensi tidak menemukan controller tanpa referensi.
- Service: 32 file di `app/Services`, dengan subnamespace `Payments` berisi `LocalPaymentGateway`, `LocalPaymentService`, `SafeLocalPaymentService`, `MidtransGateway`, dan `MidtransPaymentService`.
- Middleware: `SecurityHeaders` dan `RedirectAdminIndukToAdminPanel`.
- Policy: 35 file, termasuk policy user, organization, employee, school, document, decree, attendance-related resources, payment, complaint, dan foundation SK.
- Filament: 38 resource directory, 14 admin page file, 8 app page file, 3 auth page file, plus relation managers, schemas, tables, concerns, widgets, imports, dan page base classes.
- View: 73 file; direktori utama `components`, `filament`, `foundation-sk`, `livewire`, `payments`, dan `vendor`.
- Frontend: hanya satu entry JS dan satu entry CSS pada `resources`; asset hasil build/vendor dan 2.292 tile peta berada di `public`.
- Route: sumber route utama `routes/web.php` (7.347 bytes) dan `routes/console.php`; route registration berjalan tetapi belum membuktikan setiap endpoint dapat dipakai karena DB offline.

## 6. Temuan teridentifikasi

### AUD-001 — Database lokal tidak tersedia

- Risiko: **TINGGI** — status **TERBLOKIR**.
- Bukti: `.env` tersanitasi menunjukkan MySQL pada `127.0.0.1:3306`, database `yayasan_mysql`; `Test-NetConnection` mengembalikan `False`; `php artisan db:show --database=mysql` gagal dengan connection refused.
- Dampak: login, menu dengan badge/query, presensi, pembayaran, approval, file metadata, queue database, dan hampir seluruh alur bisnis tidak dapat diverifikasi atau dijalankan secara lokal.
- Rekomendasi paling sederhana: verifikasi service MySQL/port dan kredensial melalui prosedur environment yang disetujui; jangan mengubah database sebagai bagian dari audit ini.

### AUD-002 — `composer.lock` dan vendor runtime tidak sinkron

- Risiko: **TINGGI**.
- Bukti: `composer.lock` mengunci `laravel/framework v13.43.0`, sedangkan `php artisan --version`, runtime class `Illuminate\Foundation\Application::VERSION`, dan `composer show` dari vendor menunjukkan `v13.24.0`. `composer.lock` bertimestamp 23 November 2026, sementara `vendor/composer/installed.php` bertimestamp 30 Oktober 2026.
- Dampak: local, CI, dan deploy bersih dapat menjalankan API framework berbeda; error Filament/framework dapat muncul setelah dependency install atau deploy meskipun lokal tampak normal.
- Rekomendasi paling sederhana: tetapkan satu sumber kebenaran dependency, rebuild vendor dalam environment terkontrol dari lock yang telah disepakati, lalu validasi route dan test.

### AUD-003 — Risiko schema drift akibat migration repair/legacy yang sangat banyak

- Risiko: **TINGGI** — verifikasi target DB **TERBLOKIR** oleh AUD-001.
- Bukti: terdapat 137 migration; 39 di antaranya bernama/berfungsi sebagai `repair`, `legacy`, `allow`, `ensure`, `normalize`, `harden`, `recovery`, atau `quarantine`. Log historis memuat tabel PostgreSQL/MySQL yang tidak ada, antara lain `treasury_transactions`, `foundation_sk_documents`, dan `attendance_events`.
- Dampak: database fresh dan database lama dapat memiliki struktur berbeda; menu atau workflow tertentu dapat gagal saat tabel/kolom belum sesuai.
- Rekomendasi paling sederhana: bandingkan status migration dan schema aktual pada database target dalam sesi terpisah yang disetujui; buat matriks baseline schema sebelum perubahan.

### AUD-004 — Log menunjukkan regresi framework, class, route, dan data yang berulang

- Risiko: **TINGGI** untuk stabilitas fitur; sebagian bukti bersifat historis.
- Bukti log `storage/logs/laravel.log`: 12 kejadian class `ListFoundationSkTemplates` tidak ditemukan, 10 `ListSchoolHeads` tidak ditemukan, 10 tipe `$navigationGroup` tidak cocok, 9 `Filament\Tables\Actions\Action` tidak ditemukan, 9 `FoundationSkDashboard` tidak ditemukan, 8 `Filament\Panel::globalSearchProvider` tidak ada, 7 undefined constant `nomor_sk`, 12 missing parameter route `foundation-sk.templates.preview`, 15 `Employee creation failed`, serta 13 `Database hosts array is empty`. Log lama juga memuat connection refused, missing driver, dan class/method not found.
- Dampak: menu dapat blank/error, halaman tidak bisa dibuka, dan perubahan pada satu versi dependency dapat mengaktifkan kembali kode lama yang tidak kompatibel.
- Rekomendasi paling sederhana: kelompokkan error berdasarkan release/commit, tentukan error yang masih reproduktif setelah DB pulih, lalu tambahkan smoke test per menu sebelum perubahan berikutnya.

### AUD-005 — Definisi route identik dan shadowing

- Risiko: **SEDANG**.
- Bukti: `routes/web.php:42-60` mendefinisikan `/sidikma-assets/illustration` dua kali dengan nama route sama. `routes/web.php:119-125` mendefinisikan `/learning-module-files/{learningModule}/download` dua kali dengan handler dan nama sama. `route:list --name=...` hanya menampilkan satu route efektif, menunjukkan definisi sebelumnya tertimpa/diabaikan pada registry akhir.
- Dampak: perubahan pada definisi pertama tidak berefek; refactor atau middleware berbeda dapat mengubah route yang aktif secara tidak sengaja.
- Rekomendasi paling sederhana: pertahankan satu definisi per URI/nama dan tambahkan assertion route count/name pada smoke test.

### AUD-006 — Implementasi pembayaran lokal bercabang dan berpotensi salah sasaran saat hotfix

- Risiko: **TINGGI** karena menyentuh status transaksi.
- Bukti: route `routes/web.php:66-68` memakai `LocalPaymentController` untuk show/create tetapi `SafeLocalPaymentController` untuk callback. `LocalPaymentController.php:4` masih memiliki method `callback()` dan `LocalPaymentService.php:4` memiliki callback lain, sementara `SafeLocalPaymentService.php:4` juga mengimplementasikan callback dengan transaksi dan validasi tambahan. `LocalPaymentController.php`, `SafeLocalPaymentController.php`, `LocalPaymentService.php`, dan `SafeLocalPaymentService.php` ditulis hampir seluruhnya satu baris.
- Dampak: perbaikan pada callback lama tidak memengaruhi endpoint aktif; aturan idempotensi/validasi dapat berbeda antara jalur create dan callback, meningkatkan risiko status pembayaran salah atau debugging buntu.
- Rekomendasi paling sederhana: dokumentasikan satu jalur aktif, tandai implementasi lama sebagai kandidat penghapusan setelah bukti route/test, dan pertahankan satu service callback dengan kontrak yang jelas.

### AUD-007 — Kegagalan Pint dan kepadatan kode tinggi

- Risiko: **SEDANG**.
- Bukti: `php vendor/bin/pint --test` melaporkan 192 file perlu fixer: 106 file `app`, 41 file `deployment`, 26 file `tests`, dan 1 file `routes`. Contoh file sangat panjang: `resources/views/filament/shared/decree-proposal-detail-styles.blade.php` 811 baris, `app/Console/Commands/MigrateSidikmaUsers.php` 800, `app/Filament/Admin/Pages/FoundationDecrees.php` 788, `app/Providers/Filament/AdminPanelProvider.php` 653. Payment controller/service di AUD-006 adalah contoh kode satu baris.
- Dampak: review sulit, perubahan kecil lebih mudah menyentuh logika lain, dan konflik antara source aktif dengan snapshot deployment lebih mungkin terjadi.
- Rekomendasi paling sederhana: jadikan Pint gate untuk source aktif, pecah file domain besar secara bertahap, dan keluarkan snapshot deployment dari lint scope.

### AUD-008 — Source snapshot, hotfix archive, test database, dan asset cache bercampur dengan project aktif

- Risiko: **SEDANG**.
- Bukti Git melacak 24 archive, 2.400 image, 53 file `storage/testing`, dan 2.292 tile `public/map-tiles`. Root memiliki beberapa ZIP `sidikma26-hotfix-*`; `deployment` memiliki 8 snapshot aplikasi; `storage/testing` menyimpan `employee-sync-backup-20261117.sql` (218.957 bytes), `employee-ui.sqlite` (1.458.176 bytes), dan `visual-ui.sqlite` (1.830.912 bytes).
- Dampak: repository membesar, source snapshot berpotensi terbaca sebagai implementasi aktif, hasil test lama dapat disalahartikan sebagai data aktual, dan data uji yang tidak ditinjau dapat meningkatkan risiko privasi.
- Rekomendasi paling sederhana: pisahkan artefak release/test dari source aktif, audit isi file berdata, dan gunakan storage artifact di luar repository.

### AUD-009 — Environment lokal memakai identitas URL produksi dan cache tidak seragam

- Risiko: **SEDANG**.
- Bukti: `php artisan about` menunjukkan environment `local` tetapi URL `app.sidikma.id`; config/routes/events tidak cached sementara views cached. `.env` menggunakan queue database dan database MySQL.
- Dampak: URL file/signed URL dapat menunjuk domain yang tidak sesuai lokal, debugging lebih sulit karena debug OFF, dan queue tidak dapat diproses ketika DB offline.
- Rekomendasi paling sederhana: gunakan konfigurasi lokal yang konsisten dan checklist cache per environment; jangan menyalin secret produksi ke lokal.

### AUD-010 — Dashboard presensi melakukan banyak query dan fallback legacy dalam satu request

- Risiko: **SEDANG**.
- Bukti: `app/Filament/Admin/Pages/AttendanceDashboard.php:45-176` melakukan query employee, attendance record, leave request, event, setting, map data, dan agregasi berulang. Pada `:100-103` record periode diambil ke memory dengan `get()` lalu dikelompokkan; pada `:129-143` ada fallback query ke koneksi `sidikma_induk` ketika data lokal kosong.
- Dampak: dashboard dapat melambat atau kehabisan memory saat volume presensi besar; hasil dapat berbeda bergantung ketersediaan database legacy.
- Rekomendasi paling sederhana: ukur query/time/memory pada dataset produksi tersanitasi, batasi agregasi di database, dan dokumentasikan kapan fallback legacy boleh aktif.

### AUD-011 — Script setup project memiliki operasi migration destruktif/berdampak database

- Risiko: **TINGGI** secara operasional.
- Bukti: `composer.json:47-56` pada script `setup` menjalankan `php artisan migrate --force`; script project creation juga menjalankan migration graceful. Ini tidak dijalankan selama audit.
- Dampak: operator dapat mengubah schema database hanya dengan menjalankan setup di environment yang salah.
- Rekomendasi paling sederhana: pisahkan bootstrap dependency dari operasi database dan beri langkah database eksplisit dengan environment guard.

### AUD-012 — Trust proxy wildcard memerlukan boundary deployment yang ketat

- Risiko: **SEDANG** bersyarat.
- Bukti: `bootstrap/app.php:19` menggunakan `$middleware->trustProxies('*')`; komentar menyatakan aplikasi berada di belakang TLS reverse proxy.
- Dampak: bila aplikasi dapat diakses langsung atau proxy tidak sepenuhnya tepercaya, host/protocol forwarded header dapat memengaruhi URL/signed URL dan perilaku request.
- Rekomendasi paling sederhana: batasi trusted proxy pada jaringan/proxy yang benar atau dokumentasikan bahwa origin tidak boleh diakses langsung; verifikasi signed upload URL di deployment nyata.

### AUD-013 — Riwayat commit kurang dapat ditelusuri

- Risiko: **RENDAH**.
- Bukti: 8 commit terbaru pada `main` sebagian besar memakai subject `.` dan beberapa memakai nama author generik; commit terakhir `283e8ad` juga bersubject `.`.
- Dampak: sulit menghubungkan hotfix, migration, dan perubahan UI dengan defect log saat terjadi regresi.
- Rekomendasi paling sederhana: gunakan subject commit yang menjelaskan modul dan alasan perubahan, serta rujukan issue/temuan audit.

## 7. Review awal autentikasi, hak akses, database, presensi, pembayaran

### Autentikasi dan hak akses

Tidak ditemukan bukti langsung bypass autentikasi pada pemeriksaan statis awal. Route file memakai middleware `auth` untuk endpoint privat; policy dan `canAccess()` tersedia pada resource/page. Contoh: `AttendanceDashboard.php:59-62` memeriksa kemampuan attendance management dan `attendance.view`; `DocumentPolicy.php:24-29` memeriksa permission download dan scope sekolah; `PaymentInvoicePolicy.php:15-26` membedakan admin induk, admin sekolah, dan pemilik invoice. Verifikasi end-to-end tetap **TERBLOKIR** oleh database offline dan test tidak dijalankan.

### Database

Boot aplikasi dan route registry berjalan tanpa query bisnis, tetapi koneksi MySQL gagal. Status migration aktual, tabel, index, foreign key, dan data consistency tidak boleh disimpulkan dari file test/SQLite.

### Presensi

Struktur presensi cukup luas: event, record, leave request, setting, GPS/geofence, selfie, report/XLSX, dan legacy fallback. Risiko awal yang terverifikasi adalah kompleksitas query/fallback AUD-010, serta ketergantungan DB AUD-001/AUD-003. Test yang tersedia mencakup scope sekolah, GPS, geofence, selfie, report, dan role, tetapi belum dieksekusi.

### Pembayaran

Tersedia Midtrans production/sandbox dan local mock. `MidtransPaymentService.php:112-183` memverifikasi signature, status server-to-server, nominal, lock transaksi, dan update invoice/payment transaction. Namun callback local bercabang seperti AUD-006 membuat pemeliharaan dan pelacakan hotfix berisiko tinggi. Integrasi eksternal tidak diuji dalam audit ini.

## 8. Hal yang belum dapat dinyatakan selesai / TERBLOKIR

- status migration dan schema database aktual;
- jumlah/isi data production atau database lokal;
- end-to-end login, presensi, pembayaran, queue, upload/download, dan workflow approval;
- verifikasi external Midtrans, geocoding, dan reverse proxy;
- hasil pass/fail seluruh test suite. Test hanya didiscover, tidak dieksekusi karena aturan read-only dan potensi penggunaan database/testing artifact.

## 9. Prioritas tindak lanjut setelah laporan disetujui

1. Pulihkan atau sediakan koneksi DB yang benar tanpa mengubah data, lalu ambil baseline schema/migration secara read-only.
2. Selaraskan `composer.lock` dengan vendor runtime melalui proses dependency yang disetujui.
3. Kelompokkan error log berdasarkan release dan verifikasi ulang error class/API/schema yang masih reproduktif.
4. Kunci satu jalur pembayaran local callback dan uji idempotensi/status transition.
5. Bersihkan duplikasi route dan pisahkan artifact/snapshot dari source aktif.
6. Jalankan test suite dan smoke test menu hanya setelah database/testing environment dinyatakan aman.

Audit tahap pertama berhenti di sini sesuai instruksi. Tidak ada perbaikan kode yang dilakukan.

---

# TAHAP 2 — DATABASE AND CORE SYSTEM DIAGNOSTIC

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 10. Metode dan batasan Tahap 2

Pemeriksaan dilakukan read-only terhadap filesystem, konfigurasi yang disanitasi, metadata Git, manifest dependency, source migration/model/query, dan log yang sudah ada. Tidak dilakukan start/stop/restart service, koneksi tulis, migration, seeder, rollback, reset, test suite, cache clear, update dependency, atau perubahan source/configuration/database. `AUDIT_SIDIKMA_2026.md` adalah satu-satunya file proyek yang diperbarui.

Catatan penting: beberapa pemeriksaan Artisan pada Tahap 1 telah menghasilkan entri error diagnostik pada `storage/logs/laravel.log`; entri tersebut tidak dipakai sebagai bukti regresi aplikasi aktif. Tahap 2 tidak menjalankan Artisan lagi. Log historis dipisahkan dari hasil yang dapat direproduksi saat ini.

## 11. Status database dan environment lokal

| Pemeriksaan | Hasil | Status |
|---|---|---|
| Service Windows yang terdeteksi | `LaragonApacheYayasan` berstatus `Stopped`; tidak ditemukan service bernama MySQL/MariaDB pada hasil query service | TERVERIFIKASI |
| Proses database | Tidak ditemukan proses `mysqld`, `mariadbd`, atau `mysql` | TERVERIFIKASI |
| Listener port | Tidak ada listener pada port 3306, 3307, 3308, atau 5432 | TERVERIFIKASI |
| PHP CLI | PHP 8.3.30 dari `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe` | TERVERIFIKASI |
| Extension DB CLI | `PDO`, `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`, `mysqli`, dan `mysqlnd` tersedia | TERVERIFIKASI |
| Koneksi aplikasi | MySQL `127.0.0.1:3306`, database `yayasan_mysql`; koneksi ditolak | TERVERIFIKASI; silang dengan AUD-001 |
| Web PHP | Tidak dapat diverifikasi melalui HTTP karena Apache Laragon berhenti; tidak diasumsikan sama dengan CLI | TERBLOKIR |

### AUD2-001 — Tidak ada instance database/listener lokal untuk baseline schema

- Lokasi: environment Laragon; konfigurasi aplikasi `\.env:23-34`, `config/database.php:47-64`.
- Bukti: tidak ada proses `mysqld`/`mariadbd`, tidak ada listener port 3306, dan `Test-NetConnection 127.0.0.1:3306` serta `php artisan db:show` pada Tahap 1 gagal dengan connection refused.
- Dampak: status migration, tabel, kolom, foreign key, index, data integrity, dan migration batch aktual tidak dapat dibuktikan. Audit database aktual berstatus **TERBLOKIR**.
- Severity: **P0**. Confidence: **tinggi**. Verifikasi: **TERVERIFIKASI**.
- Rekomendasi: pulihkan instance/database yang memang ditetapkan untuk environment audit, lalu ambil metadata read-only sebelum diagnosis aplikasi lanjutan.
- Dependensi: keputusan environment DB dan akses read-only. Risiko jika diperbaiki secara terburu-buru: aplikasi dapat menunjuk ke instance/database yang salah atau data tidak sesuai.

### AUD2-002 — Environment web dan service runtime belum dapat disamakan

- Lokasi: `\.env:2-46`, `bootstrap/app.php`, konfigurasi Laragon.
- Bukti: PHP CLI dan extension dapat diverifikasi, tetapi service Apache Laragon berstatus stopped sehingga PHP SAPI/web server, document root aktif, dan extension web tidak bisa diverifikasi.
- Dampak: keberhasilan CLI tidak membuktikan halaman web, upload, session, queue worker, atau konfigurasi PHP web akan berjalan.
- Severity: **P1**. Confidence: **tinggi**. Verifikasi: **TERBLOKIR** untuk sisi web.
- Rekomendasi: inspeksi web SAPI secara read-only setelah service disediakan oleh operator; jangan menyamakan hasil CLI dengan web tanpa bukti.
- Dependensi: web server hidup dan endpoint lokal tersedia. Risiko perubahan: perbedaan PHP SAPI dapat memunculkan error extension, memory limit, atau upload.

### AUD2-003 — Dua nomenklatur koneksi SIDIKMA hidup bersamaan

- Lokasi: `config/database.php:88-99` dan `:117-154`; `\.env:30-34`; `\.env.example:35-43`; `\.env.production.example:38-42`.
- Bukti: koneksi `sidikma` memakai `SIDIKMA_DB_*`, koneksi `mysql_sidikma` memakai `SIDIKMA_OLD_DB_*`; environment aktif hanya memperlihatkan `SIDIKMA_OLD_DB_*` untuk host/database legacy. File contoh lain memakai nomenklatur `SIDIKMA_DB_*`.
- Dampak: modul yang memilih connection name berbeda dapat menunjuk ke database berbeda atau fallback ke `DB_*`; migrasi/import/legacy read dapat gagal secara tidak konsisten.
- Severity: **P1**. Confidence: **tinggi**. Verifikasi: **TERVERIFIKASI** secara statis; target DB tidak dapat diuji.
- Rekomendasi: inventaris semua pemanggilan connection name dan tetapkan satu kontrak konfigurasi per environment sebelum perubahan dilakukan.
- Dependensi: baseline schema dan keputusan apakah `sidikma` atau `mysql_sidikma` adalah sumber yang benar. Risiko perubahan: salah arah baca data legacy atau import ke database yang tidak dimaksud.

## 12. Rekonsiliasi dependency dan runtime

| Package | Lock | Installed/vendor | Status | Dampak/evidence |
|---|---:|---:|---|---|
| `laravel/framework` | v13.43.0 | v13.24.0 | MISMATCH | API/runtime berbeda; vendor `installed.php` menunjukkan v13.24.0, lock menunjukkan v13.43.0 |
| `filament/filament` | v5.7.6 | v5.7.6 | MATCH | Tidak ada mismatch versi yang ditemukan |
| `livewire/livewire` | v4.3.5 | v4.3.5 | MATCH | Tidak ada mismatch versi yang ditemukan |
| `spatie/laravel-permission` | 8.3.0 | 8.3.0 | MATCH | Tidak ada mismatch versi yang ditemukan |
| `midtrans/midtrans-php` | 2.6.2 | 2.6.2 | MATCH | Tidak ada mismatch versi yang ditemukan |
| `phpunit/phpunit` | 12.5.33 | 12.5.33 | MATCH | Tidak dieksekusi |
| `laravel/pint` | v1.30.4 | v1.30.4 | MATCH | Pemeriksaan format Tahap 1 melaporkan 192 file |

### AUD2-004 — Lock file tidak merepresentasikan framework yang sedang dijalankan

- Lokasi: `composer.lock` package `laravel/framework`; `vendor/composer/installed.json`; `vendor/composer/installed.php`; `composer.json`; runtime `php artisan --version` pada Tahap 1.
- Bukti: perbandingan JSON lock dengan `vendor/composer/installed.json` menghasilkan hanya `laravel/framework` mismatch pada paket inti yang diperiksa: lock `v13.43.0`, vendor `v13.24.0`. `composer validate --no-check-publish` dan `composer check-platform-reqs` lulus, tetapi keduanya tidak membuktikan sinkronisasi versi.
- Dampak: patch framework yang diharapkan lock belum tersedia di runtime; API behavior, bug fix, dan kompatibilitas package dapat berbeda. Ini berkorelasi dengan error framework/API historis, tetapi tidak membuktikan seluruh error sekarang berasal dari mismatch.
- Severity: **P1**. Confidence: **tinggi**. Verifikasi: **TERVERIFIKASI**.
- Rekomendasi: lakukan rekonsiliasi dependency melalui prosedur yang disetujui dan review lock/vendor sebagai satu unit; jangan melakukan update pada tahap audit.
- Dependensi: backup, window perubahan, dan verifikasi test. Risiko perubahan: upgrade framework dapat memunculkan breaking change pada route, Filament, Livewire, dan custom provider.

## 13. Audit statis migration dan risiko schema drift

Inventaris menemukan **137 migration**. Dari hitungan statis: 100 deklarasi `Schema::create` pada 69 file, 154 pemakaian `Schema::table` pada 70 file, 57 `dropColumn` pada 45 file, 26 `change` pada 12 file, 106 `foreignId` pada 41 file, 90 `constrained` pada 35 file, dan 6 `DB::statement` pada 4 file. Terdapat **39 file** yang bernama/berpola legacy, repair, normalize, atau patch; sebagian besar repair terkonsentrasi pada 24–27 Oktober 2026.

### AUD2-005 — Migration repair/legacy menjadi lapisan koreksi schema yang besar

- Lokasi: `database/migrations/2026_10_24_*`, `2026_10_25_*`, `2026_10_26_*`, `2026_10_27_*`, `2026_12_03_010000_make_legacy_attendance_kelas_nullable.php`.
- Bukti: banyak migration repair memakai `Schema::hasTable`/`Schema::hasColumn` lalu membuat atau menambah kolom secara kondisional. Contoh `2026_10_24_000000_repair_employee_mutation_tables.php:11-67`, `2026_10_25_000000_repair_payment_invoice_tables.php:11-55`, dan `2026_10_27_130000_repair_users_is_active_column.php:11-17`.
- Dampak: fresh install, database yang berhenti di batch berbeda, atau schema yang sebagian sudah terpasang dapat menghasilkan keadaan berbeda walaupun migration dianggap berhasil. Ini juga menyulitkan penentuan schema canonical.
- Severity: **P1**. Confidence: **tinggi**. Verifikasi: **TERINDIKASI** secara statis; schema aktual **TERBLOKIR** oleh AUD2-001.
- Rekomendasi: buat baseline schema/migration matrix read-only dan tetapkan migration canonical sebelum perubahan. Jangan menjalankan migration sebagai bagian audit.
- Dependensi: akses metadata DB dan keputusan kompatibilitas legacy. Risiko perubahan: drop/alter tidak kompatibel, kehilangan kolom, atau foreign key gagal pada instalasi lama.

### AUD2-006 — Operasi alter/destructive tersebar dan memiliki dependensi urutan

- Lokasi: `database/migrations` seluruhnya; contoh `2026_08_07_151908_add_event_column_to_activity_log_table.php:11-19`, `2026_08_10_030000_add_school_asset_details_to_sipinter_updates_table.php:11-35`, `2026_08_13_161000_add_legacy_invoice_id_to_payment_invoices.php:11-19`, dan `2026_12_03_010000_make_legacy_attendance_kelas_nullable.php:13-17`.
- Bukti: terdapat `dropColumn`, `change`, `renameColumn`, `dropIndex`, raw `DB::statement`, dan foreign key constraint di banyak migration. Beberapa repair membuat tabel bila belum ada tetapi tidak menyediakan satu definisi schema canonical untuk semua jalur historis.
- Dampak: urutan migration, driver database, keberadaan tabel sebelumnya, dan kondisi partial schema memengaruhi hasil; fresh install belum dapat dinyatakan aman tanpa simulasi terisolasi yang tidak dilakukan di audit ini.
- Severity: **P1**. Confidence: **tinggi**. Verifikasi: **TERINDIKASI**.
- Rekomendasi: susun dependency graph dan uji fresh install/upgrade pada database disposable setelah tahap audit disetujui.
- Dependensi: baseline migration table aktual. Risiko perubahan: gagal deploy atau perubahan data/struktur yang irreversibel.

Pemeriksaan static tidak dapat membuktikan orphan foreign key, duplicate data, missing index, atau schema aktual-versus-model. Status aspek tersebut: **TERBLOKIR**, bukan dinyatakan sehat.

## 14. Korelasi log error

Log yang dibaca: `storage/logs/laravel.log` (31.639 baris), `storage/logs/laravel-20260814-140702.log`, dan `storage/testing/logs/laravel.log`. Hitungan di bawah adalah pencocokan teks dan dapat overlap antar kategori; stack trace juga dapat mengulang pesan. Timestamp lama tidak dianggap sebagai error aktif tanpa reproduksi.

| Kategori | Hitungan indikatif | Rentang/representasi bukti | Kesimpulan |
|---|---:|---|---|
| DB connection | 246 | `storage/logs/laravel.log`, mulai 2026-08-21; termasuk `mysql_sidikma`/connection refused | Selaras dengan AUD-001 dan dapat direproduksi pada konfigurasi saat ini |
| Schema/column | 81 | Mulai 2026-08-27; contoh `decree_kind` tidak ada | Historis; schema drift terindikasi, target DB aktif tidak dapat diverifikasi |
| Class not found | 40 | 2026-09-01–2026-09-17; contoh `ListSchoolHeads` | Historis; perlu korelasi release dan autoload saat reproduksi |
| Method/API | 12 | 2026-08-21–2026-09-21; contoh `Filament\\Panel::globalSearchProvider` | Historis; kompatibilitas API perlu dicocokkan dengan runtime |
| Route/dispatch | 3.065 pencocokan teks | Banyak berasal dari stack trace `Route.php`, bukan 3.065 defect unik | Tidak boleh dipakai sebagai frekuensi defect tanpa parser event yang lebih ketat |
| Auth/credential | 14 | Termasuk error PostgreSQL password authentication pada 2026-10-22 | Historis/environment-specific; rahasia tidak ditampilkan |
| Authorization/permission | 11 | 2026-10-29; sebagian overlap dengan database constraint | Indikasi perlu triage, bukan bukti bypass |
| Dependency/Filament/Livewire | 8.852 pencocokan teks | Dominan dari `Undefined variable $assignmentSearch` di view testing/historis | Hitungan sangat terkontaminasi stack trace/overlap; bukan 8.852 error unik |
| Payment/transaction | 70 | 2026-09-21; termasuk command migration dan transaction stack | Historis; belum membuktikan callback payment aktif rusak |

### AUD2-007 — Log historis menunjukkan beberapa kelas kegagalan lintas lapisan

- Lokasi: `storage/logs/laravel.log`; sumber aktif yang berkorelasi antara lain `app/Filament`, `app/Services`, migration, dan route/controller.
- Bukti: kategori DB, schema, class, method/API, auth, authorization, dan payment muncul dengan timestamp berbeda. Contoh API `globalSearchProvider` selaras dengan konfigurasi/provider Filament; error schema `decree_kind` selaras dengan risiko migration/model drift.
- Dampak: perbaikan lokal per menu berisiko menutupi akar masalah dependency/schema/runtime dan memunculkan regresi di modul lain.
- Severity: **P1**. Confidence: **sedang**. Verifikasi: **TERINDIKASI** untuk error historis; error aktif hanya DB connection yang terverifikasi.
- Rekomendasi: kelompokkan log berdasarkan release/commit dan buat reproduksi minimal setelah environment DB/runtime stabil.
- Dependensi: baseline deployment, DB, dan runtime. Risiko perubahan: hotfix berbasis log lama dapat memperbaiki gejala yang sudah tidak aktif.

## 15. Jawaban sementara akar masalah

1. **Mengapa banyak menu/fitur gagal?** Belum dapat dipastikan sebagai satu akar tunggal. Bukti paling kuat adalah DB tidak tersedia, runtime framework berbeda dari lock, schema dibangun melalui banyak repair migration, dan log menunjukkan kegagalan lintas lapisan.
2. **Apakah database rusak?** Tidak dapat dinyatakan. Koneksi aktual tidak tersedia; yang dapat dinyatakan adalah risiko schema drift tinggi dari struktur migration dan error historis.
3. **Apakah dependency rusak?** Ada mismatch terverifikasi pada `laravel/framework`; package utama lain yang diperiksa match. Dampak runtime nyata perlu verifikasi setelah rekonsiliasi yang disetujui.
4. **Apakah error log masih aktif?** Hanya koneksi DB yang berhasil direproduksi pada kondisi audit ini. Error lain berstatus historis/terindikasi sampai diuji ulang.
5. **Apakah source siap untuk audit fungsional?** Belum. Foundation health berstatus **TIDAK SIAP / TERBLOKIR**, karena DB dan web runtime tidak tersedia serta lock/vendor tidak selaras.

## 16. Temuan Tahap 2 yang perlu dilacak

| ID | Severity | Confidence | Status |
|---|---|---|---|
| AUD2-001 | P0 | Tinggi | TERVERIFIKASI |
| AUD2-002 | P1 | Tinggi | TERBLOKIR untuk web SAPI |
| AUD2-003 | P1 | Tinggi | TERVERIFIKASI statis |
| AUD2-004 | P1 | Tinggi | TERVERIFIKASI |
| AUD2-005 | P1 | Tinggi | TERINDIKASI; schema aktual TERBLOKIR |
| AUD2-006 | P1 | Tinggi | TERINDIKASI |
| AUD2-007 | P1 | Sedang | TERINDIKASI historis |

## 17. Penutupan Tahap 2

Pemeriksaan Tahap 2 berhenti di sini sesuai instruksi. Tidak ada source code, file konfigurasi, `.env`, database, dependency, vendor, atau Git history yang diubah. Status Git setelah pemeriksaan tetap menunjukkan hanya `AUDIT_SIDIKMA_2026.md` sebagai file untracked yang dibuat oleh audit; tidak ada commit/push. Tidak ada service yang dinyalakan/dimatikan oleh audit. Keterbatasan utama tetap koneksi database dan web server yang tidak tersedia. Tahap berikutnya memerlukan persetujuan eksplisit setelah laporan ini ditinjau.

---

# TAHAP 2A — ENVIRONMENT CORRECTION

## 18. Koreksi konteks lingkungan

Pemilik aplikasi mengonfirmasi bahwa aplikasi pengguna berjalan online di Hostinger dengan database MySQL Hostinger melalui phpMyAdmin. Laragon adalah environment pengembangan lokal dan tidak terhubung ke database Hostinger. Dengan demikian, hasil berikut harus dibaca sebagai berikut:

| Temuan lama | Koreksi klasifikasi |
|---|---|
| MySQL Laragon tidak aktif / port 3306 refused | Kondisi environment lokal; bukan defect produksi yang terverifikasi. Koneksi database produksi belum diaudit. |
| Apache Laragon berhenti | Kondisi environment lokal; bukan bukti aplikasi Hostinger rusak. |
| `composer.lock` Laravel v13.43.0 vs vendor lokal v13.24.0 | Ketidaksesuaian dependency lokal yang terverifikasi; kondisi produksi belum diketahui. |
| Log `storage/logs` dan `storage/testing/logs` | Log lokal/test artifact; bukan log produksi Hostinger. |
| 137 migration | Temuan source-code/migration tetap berlaku sebagai risiko desain dan kompatibilitas; status migration produksi belum diketahui. |
| Duplikasi route dan callback pembayaran | Defect statis pada source lokal yang diperiksa; tidak boleh diasumsikan sudah ter-deploy ke Hostinger. |
| `.env` lokal memakai URL produksi | Risiko konfigurasi lokal dan potensi kebingungan operasional; bukan bukti koneksi ke produksi. |

### AUD2A-001 — Bukti produksi belum tersedia untuk mengonfirmasi defect runtime

- Lokasi: batas audit antara source lokal dan Hostinger; source lokal `composer.json`, `composer.lock`, `vendor/composer/installed.php`, `storage/logs/*`.
- Bukti: tidak ada akses Hostinger, phpMyAdmin produksi, log produksi, artifact deployment, atau manifest dependency produksi yang diberikan.
- Dampak: tidak boleh menyatakan source lokal identik dengan production, tidak boleh memindahkan status error lokal menjadi defect produksi, dan tidak boleh menghitung kesehatan produksi.
- Severity: **P1** untuk proses diagnosis. Confidence: **tinggi**. Verifikasi: **TERVERIFIKASI** sebagai keterbatasan audit.
- Rekomendasi: minta artifact produksi read-only sesuai daftar pada Bagian 21.
- Dependensi: izin pemilik dan pengambilan artifact oleh operator Hostinger. Risiko perubahan: tanpa pemisahan ini, hotfix dapat diarahkan ke masalah lokal yang tidak ada di production.

### Evaluasi ulang severity temuan sebelumnya

- AUD-001: diturunkan dari defect aplikasi P0 menjadi **P3/Informasional environment lokal**; tetap menjadi blocker audit lokal, bukan blocker produksi.
- AUD-002: tetap **P1 lokal**; belum ada severity produksi.
- AUD-003: **P1 potensi source/migration**; belum terverifikasi pada schema produksi.
- AUD-004: **P2 indikasi historis lokal**; bukan bukti error produksi.
- AUD-005: **P2 defect statis lokal**; perlu konfirmasi versi source yang deployed.
- AUD-006: **P1 defect statis lokal** karena dua jalur service/callback; dampak produksi belum terverifikasi.
- AUD-007: **P3 technical debt lokal**.
- AUD-008: **P2 maintainability/deployment hygiene lokal**.
- AUD-009: **P2 risiko konfigurasi lokal**.
- AUD-010: **P2 risiko performa source**; runtime production belum diuji.
- AUD-011: **P1 operational risk source** karena setup script dapat menjalankan migration; tidak dieksekusi.
- AUD-012: **P2 conditional deployment risk**; bergantung reverse proxy Hostinger.
- AUD-013: **P3 traceability**.
- AUD2-001/AUD2-002: diklasifikasikan sebagai **TERBLOKIR lokal**, bukan defect produksi.
- AUD2-003 s.d. AUD2-007: tetap defect/risk source lokal sesuai bukti statis, dengan status produksi belum diketahui.

## 19. Status pemeriksaan lintas environment

| Area | Lokal | Testing artifact | Produksi Hostinger |
|---|---|---|---|
| Database | MySQL dikonfigurasi tetapi instance lokal tidak aktif | SQLite/testing files ada di project | Tidak diakses; status tidak diketahui |
| Dependency | Vendor lokal Laravel v13.24.0; lock v13.43.0 | Tidak dipisahkan sebagai environment runtime | Tidak diketahui |
| Error log | `storage/logs` dan `storage/testing/logs` | Ada log testing | Belum diberikan |
| Source deployed | Tidak dapat dibuktikan identik dengan Hostinger | N/A | Versi/commit tidak diberikan |
| PHP/Laravel/MySQL | PHP CLI 8.3.30; Laravel runtime lokal 13.24.0; MySQL tidak aktif | Tidak dijalankan | Tidak diketahui |

---

# TAHAP 3 — COMPREHENSIVE FUNCTIONAL AUDIT

## 20. Metode audit statis Tahap 3

Audit ini menelusuri deklarasi navigasi/resource/page, route, controller, policy, service, model, migration, form schema, table schema, action, query, validasi, upload/download/import/export, status transition, dan relasi `users`/`employees`. Tidak ada fungsi yang dipanggil melalui browser, HTTP, Livewire, queue, database, atau test runner. Karena itu seluruh status runtime adalah **BELUM DIUJI** atau **TERBLOKIR**, tidak pernah **LULUS** berdasarkan source saja.

Definisi statistik: “menu” adalah 38 resource + 25 halaman khusus yang terdaftar pada Filament; “submenu/page surface” adalah 114 page class resource; “fungsi UI terhitung” adalah 194 deklarasi `Action::make(...)` yang dapat ditelusuri statis. 257 method publik dan 632 referensi query dicatat sebagai supporting inventory, bukan ditambahkan lagi ke total fungsi agar tidak dihitung ganda. Angka ini adalah inventaris source, bukan jumlah tombol yang tampil pada setiap role.

## 20.1 Statistik inventaris aktual

| Metrik | Nilai | Dasar bukti |
|---|---:|---|
| Modul bisnis utama | 15 kelompok | Pengelompokan dari resource, page, service, controller, dan model |
| Menu/resource/page surfaces | 63 | 38 resource + 14 admin page + 8 app page + 3 auth page |
| Submenu/page class resource | 114 | File pada `app/Filament/Resources/*/Pages` |
| Fungsi UI terhitung | 194 | Deklarasi `Action::make` pada `app/Filament`/`resources` |
| Method publik supporting | 257 | `public function` pada Filament, service, controller |
| Fungsi dengan defect statis terverifikasi | 3 surface | 2 route duplicate + 1 split callback route/service |
| Fungsi terindikasi bermasalah | 7 cluster | Identity duality, migration/schema, API mismatch history, status/payment, error masking, performance, deployment contract |
| Implementasi tidak lengkap | 0 dapat dibuktikan secara eksplisit | Tidak ada marker `TODO`, `FIXME`, `NotImplemented`, atau HTTP 501/503 pada area yang dipindai; bukan bukti seluruh fitur lengkap |
| Fungsi belum diuji runtime | 194 | Tidak ada runtime functional test pada tahap ini |
| Fungsi terblokir runtime | 194 | Database/web/production access tidak tersedia |
| Temuan P0 | 0 produksi terverifikasi | P0 lokal Tahap 2 dikoreksi menjadi environment blocker |
| Temuan P1 | 10 source/potential | AUD-002, AUD-003, AUD-006, AUD-011, AUD2-003 s.d. AUD2-006, AUD2A-001, dan cluster utama Tahap 3 |
| Temuan P2 | 8 source/maintainability | Temuan route/log/performance/security-conditional dan cluster indikasi |
| Temuan P3 | 4 quality/environment | Format, traceability, artifact, local environment |

Catatan: status “0 implementasi tidak lengkap” hanya berarti tidak ditemukan marker eksplisit yang dicari. Fitur dapat tetap salah secara alur, karena runtime dan data produksi tidak tersedia.

## 20.2 Matriks audit fungsi/menu

| ID fungsi | Modul / menu | Fungsi dan alur statis | Role | Implementasi | Runtime | Bukti/lokasi | Defect/dampak |
|---|---|---|---|---|---|---|---|
| F-001 | Authentication | Login, reset password, integrated auth | Guest/authenticated | TERSEDIA secara source | TERBLOKIR | `app/Filament/Auth/Pages/IntegratedLogin.php`, `RequestPasswordReset.php`, `ResetPassword.php` | DB/web/production belum tersedia; AUD2A-001 |
| F-002 | Dashboard | Widget/count/list dashboard admin dan app | Admin, school, employee | TERSEDIA | TERBLOKIR | `app/Filament/Admin/Pages/Dashboard.php`, `app/Filament/App/Pages/Dashboard.php` | Banyak query dan relasi; AUD-010 |
| F-003 | User & role | List/create/edit/delete user, role/status | Admin | TERSEDIA | TERBLOKIR | `app/Filament/Resources/Users/*`, `app/Policies/UserPolicy.php` | Dual identity dengan employee perlu data production; AUD3-001 |
| F-004 | Foundation/school | CRUD foundation, school, origin, profile, head | Admin | TERSEDIA | TERBLOKIR | `app/Filament/Resources/Foundations`, `Schools`, `SchoolOrigins`, `SchoolProfiles`, `SchoolHeads` | FK/schema dan policy belum dapat runtime diverifikasi |
| F-005 | Employee | CRUD, account linkage, import, assignment | Admin | TERSEDIA | TERBLOKIR | `app/Filament/Resources/Employees/*`, `app/Filament/Imports/EmployeeImporter.php` | `user_id`/`employee_id`, legacy columns, connection switching; AUD3-001 |
| F-006 | Attendance | Check-in/out, leave, location, selfie, report/export | Employee/admin | TERSEDIA | TERBLOKIR | `app/Filament/App/Pages/MyAttendance.php:80,155`; `app/Filament/Admin/Pages/AttendanceReport.php:89,126` | Legacy fallback dan DB schema dependency; AUD-010/AUD3-002 |
| F-007 | SK proposal/submission | Create, review, approve/reject, correction, status history | School/admin | TERSEDIA | TERBLOKIR | `DecreeProposalsTable.php:233,295`; `DecreeProposalApprovalService.php:31`; `DecreeProposalRejectionService.php:12` | Status/legacy snapshot multi-layer; AUD3-003 |
| F-008 | SK document/PDF/ZIP | Upload, generate PDF, batch ZIP, download, archive | Admin/school | TERSEDIA | TERBLOKIR | `FoundationSkTemplateController.php:18-24`; `FoundationSkDashboard.php:16`; download controllers | Storage, PDF, user-employee matching belum runtime diverifikasi |
| F-009 | Mutation | Create/list, approval workflow, legacy migration | Admin | TERSEDIA | TERBLOKIR | `EmployeeMutations`, `EmployeeMutationPolicy.php`, repair migration | Schema repair dan employee relation; AUD2-005/AUD3-004 |
| F-010 | Payment/billing | Billing, invoice, local checkout, Midtrans notification, transaction history | Admin/user | TERSEDIA | TERBLOKIR | `routes/web.php:25,66-68`; `LocalPaymentController.php`; `SafeLocalPaymentController.php`; payment services | Split callback/business logic; AUD-006/AUD3-005 |
| F-011 | Finance/report | Treasury, financial reports, Excel export | Admin | TERSEDIA | TERBLOKIR | `TreasuryTransactions`, `FinancialReports`, `ListFinancialReports.php:60` | DB totals/export not executable |
| F-012 | Import/export | Employee import, billing/attendance/financial exports, templates | Admin | TERSEDIA | TERBLOKIR | `EmployeeImporter.php`; export methods in resource/page classes | Validation/large file/permission behavior belum runtime |
| F-013 | Learning/batik/complaint | Module files, batik products/orders, complaints/attachments | Role-dependent | TERSEDIA | TERBLOKIR | Corresponding resources and download/view controllers | Duplicate learning download route; AUD-005 |
| F-014 | Settings | Application, institution, attendance, payment settings | Admin | TERSEDIA | TERBLOKIR | `ApplicationSettings.php`, `InstitutionProfile.php`, `AttendanceSettings.php`, `EditPaymentInfo.php` | Shared configuration can affect many modules; AUD3-006 |
| F-015 | Audit/log/approval | Activity log, approval requests, notifications, policies | Admin/authorized role | TERSEDIA | TERBLOKIR | `AuditLogs.php`, `ApprovalRequests`, `ApprovalWorkflow.php`, `app/Policies/*` | Policy/guard scope and DB activity log belum runtime diverifikasi |

Resource CRUD coverage yang terdeteksi: 38 list surfaces, 34 create pages, 27 edit pages, 14 view pages, dan 1 custom management page. “Tersedia” di matriks berarti ada deklarasi route/class/action, bukan fungsi terbukti berjalan.

## 20.3 Defect statis dan cluster lintas modul

### AUD3-001 — Identitas `User` dan `Employee` memiliki dua arah referensi serta fallback legacy

- Bukti: `app/Models/User.php:101` memiliki `employee()`; `app/Models/Employee.php:124` memiliki `user()`; banyak model memakai `user_id` dan `employee_id` bersamaan; `EmployeeCreateForm.php:189,288-327`, `CreateEmployee.php:93-137,250-296`, dan `EditEmployee.php:76-143,208-230` menangani schema `name`/`nama_lengkap` serta account linkage.
- Dampak: satu perubahan pada identitas, email, atau account linkage dapat memengaruhi presensi, SK, pembayaran, import, dan laporan.
- Severity: **P1**. Confidence: **tinggi**. Status: **TERINDIKASI BERMASALAH** sebagai kompleksitas/risiko, bukan bukti data production rusak.
- Runtime: **TERBLOKIR**. Rekomendasi: buat identity contract dan mapping data production read-only sebelum perubahan.

### AUD3-002 — Presensi memakai model inti baru dan fallback tabel legacy dalam alur yang sama

- Bukti: `AttendanceDashboard.php:130-131` fallback ke `attendance_permissions`; `AttendanceReport.php:99-100` memeriksa `attendance_events.attendance_id`; `MyAttendance.php:80-403` memakai event, record, geofence, GPS, dan transaksi.
- Dampak: hasil dashboard/report dapat berbeda jika hanya sebagian tabel legacy tersedia; perubahan schema attendance berpotensi memengaruhi check-in, leave, report, dan audit log.
- Severity: **P1**. Confidence: **tinggi**. Status: **TERINDIKASI BERMASALAH**. Runtime **TERBLOKIR**.

### AUD3-003 — Workflow SK memiliki beberapa service status/approval/archive dan legacy snapshot

- Bukti: `DecreeProposalApprovalService.php:31`, `DecreeProposalRejectionService.php:12`, `DecreeProposalStatusService.php:12`, `DecreeProposalArchiveService.php:13`, serta `DecreeProposalEditService.php:20-261`; model `DecreeProposal.php:35,62-145` menggunakan `sidikma_induk` dan `legacy_snapshot`.
- Dampak: status, approval, archive/restore, employee linkage, dan dokumen dapat tidak konsisten bila satu jalur memperbarui snapshot/relasi berbeda.
- Severity: **P1**. Confidence: **sedang**. Status: **TERINDIKASI BERMASALAH**. Runtime **TERBLOKIR**.

### AUD3-004 — Jalur mutasi bergantung pada schema repair dan relasi employee

- Bukti: `EmployeeMutationForm.php:24,52`, `CreateEmployeeMutation.php:65`, `2026_10_24_000000_repair_employee_mutation_tables.php:11-67`, model `EmployeeMutation.php:39`.
- Dampak: menu mutasi dapat gagal pada schema yang berhenti sebelum migration repair atau pada relasi employee yang tidak lengkap.
- Severity: **P1**. Confidence: **tinggi**. Status: **TERINDIKASI BERMASALAH**. Runtime **TERBLOKIR**.

### AUD3-005 — Payment create dan callback tidak memakai service yang sama

- Bukti: route `routes/web.php:66-68` memakai `LocalPaymentController` untuk show/create dan `SafeLocalPaymentController` untuk callback. Kedua service memiliki callback berbeda: `app/Services/Payments/LocalPaymentService.php:4` dan `SafeLocalPaymentService.php:4`; `LocalPaymentController.php:4` masih menyimpan callback lama.
- Dampak: aturan validasi nominal/invoice/idempotency/status dapat berbeda antara create dan callback; hotfix satu service belum tentu memperbaiki jalur aktual.
- Severity: **P1**. Confidence: **tinggi**. Status: **DEFECT STATIS TERVERIFIKASI**. Runtime **TERBLOKIR**.

### AUD3-006 — Settings dan shared service menjadi titik perubahan berdampak luas

- Bukti: `AdminPanelProvider.php`, `AppPanelProvider.php`, `AttendanceSettings.php:258`, `PaymentPage.php:75-171`, `FoundationSkDashboard.php:16`, `MidtransPaymentService.php:112-145`, serta service geocoding/map/storage dipakai lintas halaman.
- Dampak: perubahan provider, permission, database connection, payment settings, geofence, atau storage dapat memengaruhi banyak modul secara bersamaan.
- Severity: **P1**. Confidence: **tinggi**. Status: **TERINDIKASI BERMASALAH**. Runtime **TERBLOKIR**.

### AUD3-007 — Exception handling berpotensi menyamarkan akar error pada beberapa alur

- Bukti: `InteractsWithMidtransCheckout.php:18-23`, `DecreeProposalEditService.php:83-97`, `DecreeProposalApprovalService.php:128-130`, `UsersTable.php:62-88`, dan beberapa halaman menangkap `Throwable`; beberapa jalur hanya mengirim notifikasi/cleanup sementara detail root cause ditulis melalui report/log.
- Dampak: pengguna dapat melihat kegagalan umum sementara sumber kerusakan hanya ada di log lokal/production; memperbesar risiko perbaikan berdasarkan gejala.
- Severity: **P2**. Confidence: **sedang**. Status: **TERINDIKASI BERMASALAH**. Runtime **TERBLOKIR**.

### AUD3-008 — Action UI banyak, tetapi coverage runtime per role belum dapat dibuktikan

- Bukti: 194 `Action::make`, 35 policy, 63 menu/page surfaces, dan 111 test files terinventarisasi; tidak ada automated test yang dijalankan dan tidak ada akses production.
- Dampak: tombol yang tampak tersedia belum membuktikan request, policy, query, response, modal, upload, atau pesan error bekerja pada setiap role.
- Severity: **P2**. Confidence: **tinggi**. Status: **TERBLOKIR** untuk pengujian runtime.

## 20.4 Area perhatian berdasarkan bukti

Prioritas source review berikutnya adalah: (1) database connection/schema contract dan migration repair, (2) identity `users`–`employees`, (3) presensi dengan fallback legacy, (4) workflow SK/status/approval, (5) payment callback/service split, (6) shared providers/settings/policies, dan (7) pemisahan source lokal, artifact testing, dan deployment production. Area tersebut memiliki paling banyak dependensi lintas modul dan risiko regression.

## 21. Informasi production Hostinger yang dibutuhkan

Pengambilan harus dilakukan oleh pemilik/operator melalui export atau screenshot yang sudah disanitasi. Jangan memberikan password, token, API key, cookie, private key, atau credential kepada AI.

1. Dari phpMyAdmin: nama database boleh diganti placeholder; export struktur saja/no data untuk tabel, kolom, index, foreign key, dan engine; daftar migration table bila ada.
2. Dari Hostinger: versi PHP web, extension aktif, versi MySQL/MariaDB, dan document root.
3. Dari source deployment: commit/tag/hash yang benar-benar di-upload, timestamp deployment, serta daftar file changed dibanding source lokal.
4. Dari production dependency: `composer.lock` yang di-deploy dan daftar package/version vendor; jangan mengirim `.env`.
5. Dari log Laravel: salinan periode error yang sudah direduksi dan disanitasi; pertahankan timestamp, level, exception class, file/line, dan message tanpa payload rahasia.
6. Dari konfigurasi aplikasi: hanya nama driver/host placeholder/port/database placeholder; username, password, key, token, dan secret harus dihapus.
7. Jika perlu verifikasi route: daftar route hasil command pada server, tanpa session/cookie/query yang mengandung data pribadi.

Kondisi yang wajib dipenuhi sebelum menganggap bukti production valid: artifact berasal dari Hostinger aktif, timestamp jelas, source hash dapat dicocokkan, dan data rahasia sudah dihapus.

## 22. Kesimpulan Tahap 3 dan penutupan

Source lokal menunjukkan breadth fitur yang besar dan banyak jalur implementasi tersedia, tetapi tidak ada bukti runtime yang dapat diberi status **LULUS**. Defect statis paling kuat adalah duplikasi route, split payment callback, dan kompleksitas identity/schema legacy yang berdampak lintas modul. Tidak ditemukan marker eksplisit implementasi kosong; hal itu tidak sama dengan semua fungsi lengkap.

Audit Tahap 2A dan Tahap 3 berhenti di sini. Tidak ada source code, database, `.env`, konfigurasi, dependency, vendor, service, deployment, atau Git yang diubah. Tidak ada automated test, migration, seeder, reset, rollback, atau akses Hostinger yang dilakukan. Efek samping yang sudah dicatat dari Tahap 1 tetap berlaku: beberapa pemeriksaan Artisan sebelumnya menulis entri diagnostik pada log lokal; Tahap 2 dan Tahap 3 tidak menjalankan Artisan tambahan. Tidak ada klaim defect produksi tanpa bukti production. Tidak melanjutkan ke tahap berikutnya tanpa instruksi pemilik aplikasi.

---

# TAHAP 4 — DEEP ARCHITECTURE, CROSS-MODULE DEPENDENCY, SECURITY AND REGRESSION AUDIT

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 23. Ringkasan eksekutif

Audit Tahap 4 memvalidasi hubungan sebab-akibat yang membuat perubahan pada satu menu berpotensi merusak menu lain. Penyebab paling kuat secara source adalah coupling pada identity/connection/schema compatibility dan duplikasi workflow pembayaran. Belum ada bukti production Hostinger, sehingga semua kesimpulan production tetap **TERBLOKIR**.

Temuan yang benar-benar terbukti statis:

1. Dua route identik terdaftar dua kali dengan URI, method, name, middleware, dan action sama (`routes/web.php:42-60` dan `:119-125`).
2. Route pembayaran local memakai `LocalPaymentController` untuk create tetapi `SafeLocalPaymentController` untuk callback (`routes/web.php:66-68`), sementara dua service callback berbeda.
3. Model dan workflow memakai beberapa connection (`sidikma_induk`, default, `pgsql`, `mysql_sidikma`) dan beberapa lapisan identity (`user_id`, `employee_id`, `school_id`) secara nyata.
4. Fallback schema/legacy tersebar pada application code dan migration, khususnya attendance, users, payment, SK, dan mutation.

Temuan yang masih berupa risiko/indikasi: inkonsistensi data identity production, hasil berbeda akibat fallback yang aktif, authorization gap pada role tertentu, dan regression production. Hal tersebut memerlukan schema, log, source hash, dan dependency production.

## 24. Validasi temuan Tahap 3

| Temuan | Bukti source dan lokasi | Modul terdampak | Kondisi pemicu | Konsekuensi | Klasifikasi |
|---|---|---|---|---|---|
| Duplikasi route illustration | `routes/web.php:42-60`, same GET URI and route name | Login/asset UI | Route registry membaca dua deklarasi | Route shadowing/duplicate name resolution; hasil efektif bergantung registrasi | **DEFECT STATIS TERVERIFIKASI**, AUD-005 |
| Duplikasi route learning download | `routes/web.php:119-125`, same GET URI/name/controller/middleware | Learning module | Request download | Route collision dan pemeliharaan ambigu | **DEFECT STATIS TERVERIFIKASI**, AUD-005 |
| Split local payment callback | `routes/web.php:66-68`; `LocalPaymentService.php:4`; `SafeLocalPaymentService.php:4` | Payment, invoice, transaction, reporting | Local payment callback | Validasi amount/invoice/idempotency dan transaction handling berbeda | **DEFECT STATIS TERVERIFIKASI**, AUD-006/AUD3-005 |
| Users/employees complexity | `User.php:101`, `Employee.php:124`; employee create/edit/import | Auth, employee, attendance, SK, payment, report | Account linkage, legacy columns, employee status change | ID atau sumber nama/sekolah dapat berbeda | **RISIKO ARSITEKTUR TERINDIKASI**, AUD3-001 |
| Attendance legacy fallback | `AttendanceDashboard.php:130-131`, `AttendanceReport.php:99-100`, `MyAttendance.php:80-403` | Attendance, leave, report, audit | New table kosong/tidak ada dan legacy table tersedia | Dashboard/report dapat memakai sumber berbeda | **RISIKO ARSITEKTUR TERINDIKASI**, AUD3-002 |
| SK legacy snapshot/fallback | `DecreeProposal*.php`, `DecreeProposal.php:62-145`, `FoundationSk*` | Proposal, approval, archive, PDF, document | Employee/school relation null atau legacy record | Status/identity/document dapat dibentuk dari snapshot berbeda | **RISIKO ARSITEKTUR TERINDIKASI**, AUD3-003 |
| Mutation repair/legacy | `repair_employee_mutation_tables.php:11-67`, `EmployeeMutationForm.php:24-52` | Mutation, employee, approval | Schema partial/repair migration belum sama | Form/query dapat gagal atau memakai kolom berbeda | **RISIKO ARSITEKTUR TERINDIKASI**, AUD3-004 |
| Shared settings/services | `AdminPanelProvider.php`, `AppPanelProvider.php`, `AttendanceSettings.php:258`, payment/storage services | Hampir seluruh panel | Provider, connection, role, setting berubah | Blast radius luas dan regression sulit dilokalisasi | **RISIKO ARSITEKTUR TERINDIKASI**, AUD3-006 |

## 25. Cross-module dependency dan blast radius

| Komponen | Lokasi | Fungsi | Modul pengguna | Dampak | ID |
|---|---|---|---|---:|---|
| `User` model/authenticatable | `app/Models/User.php` | Login, role, membership, account, invoice/document owner | Auth, user, employee, attendance, SK, payment, complaint | Sangat luas | AUD4-001 |
| `Employee` model | `app/Models/Employee.php` | Profil pegawai, school/foundation, user link, assignment | Employee, attendance, SK, mutation, payment, report | Sangat luas | AUD4-001 |
| `accessibleSchoolIds()`/membership | `User.php`, `Membership.php`, `SchoolAdminMembershipService.php` | School data isolation | Panel app/admin, policies, documents, payment, SK | Sangat luas | AUD4-002 |
| `sidikma_induk` connection | `config/database.php`, model/service references | Reads/writes domain SIDIKMA | Employee, school, attendance, SK, mutation | Sangat luas | AUD4-003 |
| `config('database.default')` | `DecreeProposalApproval/Status/RejectionService.php`, employee pages | Dynamic connection selection | Employee, SK workflow, migration/import | Tinggi | AUD4-003 |
| `Schema::hasTable/hasColumn` | `app/Filament`, `app/Models`, migrations | Compatibility branching | Users, attendance, SK, payment, mutation | Tinggi | AUD4-004 |
| `ApprovalWorkflow`/`ApprovalRequest` | `app/Services/ApprovalWorkflow.php`, model/policy | Create/lock/approve/reject workflow | SK, proposals, activity and notifications | Tinggi | AUD4-005 |
| `DocumentStorage`/document policies | `app/Services/DocumentStorage.php`, `DocumentPolicy.php` | Private file storage and cleanup | SK, decree, complaints, administration | Tinggi | AUD4-006 |
| `MidtransPaymentService` | `app/Services/Payments/MidtransPaymentService.php` | Signature, status sync, invoice/payment transaction | Payment, billing, financial report | Tinggi | AUD4-007 |
| Local payment services | `LocalPaymentService.php`, `SafeLocalPaymentService.php` | Local mock create/callback | Payment testing/local checkout | Menengah-tinggi | AUD3-005 |
| Attendance event/location services | `AttendanceEventService.php`, `AttendanceLocationService.php` | Event audit, GPS/geofence | Check-in/out, report, audit | Tinggi | AUD4-008 |
| Filament panel providers | `AdminPanelProvider.php`, `AppPanelProvider.php` | Navigation, middleware, role visibility, widgets | All menus | Sangat luas | AUD4-009 |
| Policies and `Gate` registration | `app/Policies/*`, `AppServiceProvider.php:100-127` | Backend authorization | All CRUD/download/approval | Sangat luas | AUD4-010 |
| `FoundationSkPdfService`/writers | `app/Services/FoundationSk*` | PDF rendering, number/document generation | SK template, upload, batch, download | Tinggi | AUD4-011 |
| `DashboardMetrics` | `app/Services/DashboardMetrics.php` | Shared counts/scope labels | Admin/app dashboard/widgets | Menengah-tinggi | AUD4-012 |

Komponen dengan blast radius terbesar adalah `User`, `Employee`, membership/school scope, database connection selection, panel providers, policy registration, dan schema compatibility layer. Komponen tersebut tidak boleh diubah tanpa regression testing lintas modul.

## 26. Identity Mapping Matrix

| Modul | Login identity | Domain identity | School relation | Sumber kebenaran yang terlihat | Risiko |
|---|---|---|---|---|---|
| Authentication | `users.id` / `User` | `users` | indirect membership/employee | User account | Employee record dapat tidak ada |
| User & role | `users.id`, Spatie role | `User` | `memberships.school_id` | User + membership | Role dan membership bisa tidak selaras |
| Employee | `employees.id` | `Employee` | `employees.school_id`, assignments | Employee + optional `user_id` | Dua identifier untuk orang yang sama |
| Attendance | authenticated user, `employee_id`, `user_id` | `Employee`/attendance record | `school_id` | Attendance record/event + current employee | User/employee mismatch atau old fallback |
| SK proposal | `submitted_by`, `employee_id`, legacy snapshot | `DecreeProposal` | employee/candidate school/snapshot | Relation atau snapshot | Snapshot dapat menjadi sumber kedua |
| SK document | `user_id`, employee through user | `FoundationSkDocument` | owner employee school/membership | Document owner user | School scope bergantung nested relation |
| Mutation | `employee_id`, actor user | `EmployeeMutation` | origin/destination school | Employee + mutation | Mutasi dapat mengubah current assignment tanpa semua consumer ikut berubah |
| Payment invoice | `user_id`, `employee_id`, `school_id` | `PaymentInvoice` | invoice school | Invoice + employee fallback | Nominal/owner/report dapat berbeda |
| Payment transaction | `user_id`, `school_id`, invoice | `PaymentTransaction`/`MidtransTransaction` | copied school id | Transaction snapshot | Copy dapat stale setelah mutation |
| Reports | user scope + employee/school query | Aggregated models | accessible school IDs | Query-specific | Scope logic dapat berbeda per report |

### AUD4-001 — Tidak ada satu sumber identity yang konsisten di seluruh alur

- Bukti: `User` memiliki `employee()` (`app/Models/User.php:101`), `Employee` memiliki `user()` (`app/Models/Employee.php:124`), sementara invoice, attendance, SK, mutation, dan transaction menyimpan kombinasi `user_id`, `employee_id`, dan `school_id`.
- Dampak: perubahan nama/status/sekolah atau unlink account berpotensi tidak ikut mengubah snapshot/copy field di modul lain.
- Status: **TERINDIKASI BERMASALAH**, bukan bukti orphan data production. Severity **P1**, confidence **tinggi**.
- Verifikasi yang diperlukan: schema production, FK, unique constraint, orphan counts, dan contoh anonymized linkage.

### AUD4-002 — School isolation diimplementasikan melalui banyak policy/scope, bukan satu boundary tunggal

- Bukti: `User::accessibleSchoolIds()`, `School::scopeAccessibleTo`, `DecreeSubmission::scopeAccessibleTo`, `DecreeCorrectionRequestPolicy`, `FoundationSkDocumentPolicy`, `PaymentInvoicePolicy`, serta controller attachment memakai pengecekan masing-masing.
- Dampak: perubahan definisi membership atau status aktif dapat berdampak pada menu, download, invoice, dan approval secara berbeda.
- Status: **RISIKO ARSITEKTUR TERINDIKASI**, Severity **P1**, confidence **sedang**.

## 27. Fallback schema dan legacy code matrix

| Fallback | Tujuan awal | Pemicu | Struktur lama/baru | Perbedaan hasil | Modul | Risiko penghapusan | DB production diperlukan |
|---|---|---|---|---|---|---|---|
| `attendance_permissions` fallback | Membaca izin legacy bila approval baru kosong | Query approval count zero dan table exists | Old `attendance_permissions` vs `attendance_leave_requests` | Status/kolom reviewer dapat berbeda | Attendance/dashboard | Kehilangan data izin lama | Table/column inventory + row counts |
| `attendance_events.attendance_id` | Mengambil detail event lama/relasi record | Table dan column exists | Event legacy vs record baru | Rekap rejection/GPS bisa berbeda | Attendance/report | Report legacy hilang | Schema + sample null/non-null |
| `users.name` / `nama_lengkap` | Menulis ke schema user baru/legacy | Column inspection pada create/import/edit | `name` vs `nama_lengkap` | Nama account dan employee bisa berbeda | User/employee/import/SK/payment | Gagal insert legacy atau kehilangan nama | Users columns + deployed commit |
| `user_id` / `employee_id` invoice | Kompatibilitas invoice lama | Model/query fallback | Owner account vs employee | Scope/payment identity berbeda | Payment/report | Invoice lama tidak bisa diproses | FK/orphan/duplicate mapping |
| `legacy_snapshot` SK/proposal | Preserve data tanpa relation | Relation null/legacy record | Snapshot JSON vs normalized relations | School/employee/status display berbeda | SK/approval/archive | Legacy documents lose context | JSON shape + affected rows |
| `Schema::hasTable/hasColumn` migration | Repair partial schema | Table/column absent | Migration path-dependent | Same migration batch can create different schema | All repaired modules | Removing may break old installs | Migration table + schema dump |
| `sidikma_induk` vs default/pgsql/mysql legacy | Separate old/new source/target | Model/command/service selection | Local/legacy/new target | Query/write destination differs | Import, employee, SK, attendance | Reads/writes wrong DB | Deployed database connection names only |

Fallback yang jelas masih memiliki tujuan compatibility adalah file download/legacy snapshot dan schema guards pada migration. Fallback yang paling berisiko menghasilkan inkonsistensi adalah `user_id`/`employee_id`, attendance old/new, dan connection selection. Relevansinya tidak dapat ditentukan tanpa production schema dan deployed code.

## 28. Business logic audit

| Aturan | Implementasi yang ditemukan | Konflik/risiko | Status |
|---|---|---|---|
| Sekolah yang boleh diakses | `accessibleSchoolIds`, model scopes, banyak policies, controller checks | Boundary bisa berbeda antar modul | MEMERLUKAN KONFIRMASI + runtime |
| Status aktif pegawai | `Employee::is_active`, `employment_status`, current assignment, user `is_active` | Empat representasi status dapat berpisah | RISIKO TERINDIKASI |
| Presensi masuk/pulang | `MyAttendance.php`, `AttendanceEventService`, setting schedule/geofence | DB event/record dan legacy fallback | RISIKO TERINDIKASI |
| Keterlambatan/jadwal | `AttendanceSetting`, schedule/time settings, `late_after` | Global vs school settings perlu precedence jelas | MEMERLUKAN KONFIRMASI PEMILIK |
| GPS/geofence | `AttendanceLocationService`, page validation, version check | Client version, accuracy, fake GPS, radius tersebar | RISIKO TERINDIKASI |
| Approval SK | approval/status/rejection/archive services dan policies | Beberapa service mengelola state yang sama | P1 TERINDIKASI |
| Nomor SK | `FoundationSkNumberService`, number settings page, PDF services | Lock/transaksi ada, scope periode/sekolah perlu data | MEMERLUKAN KONFIRMASI |
| Nominal/tagihan | Billing create, payment service, invoice model | Local dan Midtrans memiliki validation berbeda | P1 TERINDIKASI |
| Lunas | `PaymentInvoice::STATUS_PAID`, gateway synchronize, manual billing edit | Manual edit dan callback punya jalur berbeda | P1 TERINDIKASI |
| Rekap/export | Dashboard/report/XLSX/financial report queries | Query scope dan fallback tidak satu service | P2 TERINDIKASI |
| Archive/restore | SoftDeletes, resource overrides, proposal archive service | `withTrashed`/restore policy berbeda per resource | P2 TERINDIKASI |

Aturan organisasi seperti apakah pegawai boleh memiliki beberapa sekolah aktif, apakah invoice mengikuti user atau employee setelah mutasi, dan apakah SK legacy boleh diproses ulang belum dapat disimpulkan dari source. Statusnya **MEMERLUKAN KONFIRMASI PEMILIK APLIKASI**.

## 29. Shared settings dan konfigurasi

| Setting | Sumber/default | Pemanggil | Risiko perubahan |
|---|---|---|---|
| Default database/connection | `.env` + `config/database.php` | Model/service/import/migration | Salah DB untuk read/write; sangat tinggi |
| `sidikma_induk` | `config/database.php` | Employee, attendance, SK, mutation | Cross-module destination mismatch |
| Attendance timezone/schedule/radius | `config/attendance.php`, `AttendanceSetting` | Check-in/out, report, admin settings | Presensi dan rekap berubah serentak |
| Application settings/payment keys | `ApplicationSetting`, `MidtransGateway` | Payment checkout/notification/settings | Gateway mode/status dan payment flow berubah |
| Foundation/school settings | Foundation, membership, school models | Dashboard, policy, billing, SK | Scope dan default foundation berubah |
| Filesystem disks | `config/filesystems.php`, DocumentStorage | Upload/download/PDF/import | File inaccessible atau data exposure |
| Filament navigation/middleware | `AdminPanelProvider`, `AppPanelProvider` | Semua menu/panel | Menu visibility dan auth boundary berubah |
| Cache/session/queue | `.env`/config | Auth, notification, jobs | Runtime behavior berbeda lokal/production |

Tidak ditemukan bukti seluruh setting memiliki satu precedence formal. `AttendanceSettings.php:194-260` menyimpan setting per school, sedangkan service/page lain memakai config/global values. Precedence global–school–user harus dikonfirmasi dan diuji.

## 30. Route collision dan payment audit

| URI/method/name | Declarasi | Middleware | Action | Penilaian |
|---|---|---|---|---|
| `GET /sidikma-assets/illustration` / `sidikma.assets.illustration` | `web.php:42-50` dan `:52-60` | none | identical closure | Collision terverifikasi; bukan intentional duplicate |
| `GET /learning-module-files/{learningModule}/download` / `learning-module.download` | `web.php:119-121` dan `:123-125` | `auth` | identical controller | Collision terverifikasi |

Route payment `POST /payments/midtrans/notification` (`web.php:25-26`) tidak memakai auth middleware dan menggunakan signature validation di `MidtransPaymentService.php:112-116`; ini sesuai pola webhook server-to-server secara statis. Local callback memakai auth plus `foundation.update` permission di `SafeLocalPaymentController.php:4`.

Alur payment yang terverifikasi secara source:

`PaymentInvoice` → `MidtransPaymentService::checkout()` membuat/menemukan `MidtransTransaction` → gateway Snap → notification signature → `synchronize()` server status → lock invoice/transaction → update invoice paid → `PaymentTransaction::updateOrCreate()` → reporting queries.

Risiko: local mock create menggunakan `LocalPaymentService`, tetapi callback route menggunakan `SafeLocalPaymentService`; keduanya berbeda pada transaction wrapper, amount/invoice checks, terminal-state behavior, logging, dan lookup missing transaction. Midtrans flow memiliki signature, amount check, lock, dan updateOrCreate, tetapi runtime/integrity production belum diuji. Tidak ada transaksi payment dijalankan.

### AUD4-007 — Payment state machine memiliki dua implementasi local dan satu jalur gateway

- Status: **DEFECT STATIS TERVERIFIKASI** untuk split implementation; severity **P1**, confidence **tinggi**.
- Bukti: `routes/web.php:66-68`, `LocalPaymentService.php:4`, `SafeLocalPaymentService.php:4`, `MidtransPaymentService.php:112-177`.
- Risiko: status invoice/payment transaction dapat tidak sinkron bila local callback dipakai; dampak production belum dapat dikonfirmasi.
- Wajib diuji nanti: duplicate callback, out-of-order status, amount mismatch, terminal-state transition, sandbox/production source isolation, dan report reconciliation.

## 31. Security dan authorization audit statis

Role yang terlihat dari `User.php`: `admin-induk`, `admin-sekolah-madrasah`, `guru-pegawai`. Policy registration terpusat pada `AppServiceProvider.php:100-127`, dengan 35 policy terdeteksi. Download controllers umumnya memakai Gate/policy atau explicit school scope. File uploads umumnya memiliki disk private, MIME allowlist, dan max size.

### Bukti positif

- `DownloadDocumentController.php:12-31` memakai Gate `download`, private disk, existence check, dan `nosniff`.
- `DecreeProposalDocumentController.php:14-68` membatasi field, policy, realpath root boundary, MIME, dan no-store.
- `ViewAttendanceSelfieController.php:17-37` dan `ViewAttendanceLeaveAttachmentController.php:17-31` melakukan auth/school checks.
- `MidtransPaymentService.php:115` memakai `hash_equals`, dan callback memperbarui status berdasarkan server status gateway.
- `routes/web.php` memakai auth pada resource download/utility routes yang sensitif.

### AUD4-010 — Authorization boundary tersebar pada policy, panel visibility, dan controller

- Bukti: `AppPanelProvider.php:99-232`, `AdminPanelProvider.php:125-138`, `app/Policies/*`, dan controller attachment/download memakai pola pengecekan berbeda.
- Risiko: menu hiding tidak cukup sebagai authorization; perubahan role/permission atau accessible school logic harus konsisten pada backend.
- Status: **RISIKO TERINDIKASI**, severity **P1**, confidence **sedang**; tidak ada exploit dijalankan dan tidak ada bypass production yang terbukti.
- Wajib diverifikasi: matrix role × action × school scope melalui test HTTP terisolasi setelah production artifact tersedia.

Risiko tambahan yang perlu ditinjau sebelum perubahan: `FoundationSkDocumentPolicy::update()` memiliki kombinasi `create($user) && ($user->isAdminInduk() || ...)`, yang secara statis tampak membuat non-admin school update sulit/tidak mungkin bila `create()` hanya admin induk. Ini adalah **indikasi policy behavior**, bukan defect runtime terverifikasi.

## 32. Transaction dan data consistency audit

| Proses | Transaction/lock | Risiko partial update | Penilaian |
|---|---|---|---|
| Attendance check-in/out | `MyAttendance.php:117-188`, lock employee/record | Rendah untuk DB rows; event/storage side effects perlu verifikasi | Terindikasi guarded |
| Leave submission | `MyAttendanceLeaveRequests.php:103-123`, firstOrCreate | Duplicate/idempotency bergantung key/schema | Perlu DB constraint |
| SK proposal create/edit/approval | Multiple DB transactions and locks | Cross-connection/file side effects may escape transaction | Risiko tinggi |
| SK document upload | DB transaction plus storage cleanup | Storage and DB atomicity berbeda | Risiko partial file/row |
| Mutation bulk actions | Transaction wrappers in list page | Related assignments/membership effects perlu inspect production | Risiko tinggi |
| Payment gateway | DB lock/transaction; external gateway outside DB transaction | Reserved order/Snap call can timeout after DB reservation | Designed but needs reconciliation |
| Invoice billing | `CreateBilling.php:131-150`, firstOrCreate | Bulk invoice and existing rows depend on unique constraints | Need schema/constraint proof |
| Archive/restore | Service transactions and SoftDeletes | Files/relations may not restore together | Risiko sedang |
| Import | Several transactions, some source/target DB separation | External files and multi-DB operations not atomic globally | Risiko tinggi |

`FoundationSkDocumentService` and batch generation explicitly delete stored files on some exceptions, but filesystem is not transactional. Import commands use source `mysql_sidikma` and target `pgsql`/`sidikma_induk`; a DB transaction on the target cannot roll back source reads or file writes. Status: **RISIKO ARSITEKTUR TERINDIKASI**, not data loss proof.

## 33. Regression investigation via Git

Git history was read-only. Recent commits are often titled `.` and therefore have poor causal traceability (AUD-013). Relevant evidence:

| Commit | Evidence | Possible modules | Confidence |
|---|---|---|---|
| `ca53800` — `fix: master data employee NUPTK normalization V2` | Changed importer, Create/Edit Employee forms/pages, table, support helper; 391 insertions/63 deletions | Employee, user linkage, SK/payment/report consumers | Medium as regression candidate; no before/after runtime proof |
| `283e8ad` — `.` | Changed `CreateEmployee.php` and shared administration feedback concern; 90 insertions/9 deletions | Employee forms and shared feedback consumers | Low-medium; broad change but message opaque |
| `0fcce74` — `fix: stabilize attendance report pagination and export tests` | Changed AttendanceReport, Blade view, tests; 519 insertions/124 deletions | Attendance report/export | Medium candidate for report behavior; no runtime comparison |
| `1f076e6` — `Fix attendance settings database connection` | Changed attendance repair migration by 2 lines | Attendance schema/connection | Medium candidate; later repair migrations suggest ongoing schema evolution |
| `d61ffab` — `.` | Recent employee edit change visible in path history | Employee/account linkage | Low due opaque message |
| `a3916c5` / `a7b49d6` | Explicit migration target/connection fixes | Import, employee migration, DB boundaries | Medium candidate for connection regression |

`git log -S` links legacy snapshot and connection changes to several repair/migration commits, but no causal proof exists because tests were not run, production source is unknown, and many intervening commits have opaque messages. No checkout, diff overwrite, reset, revert, commit, or push was performed.

## 34. Dependency map

```mermaid
flowchart LR
  Auth[Authentication / User] --> Membership[Membership & school scope]
  Membership --> Policy[Policies & Gate]
  User[User model] --> Employee[Employee model]
  Employee --> School[School / Foundation]
  User --> Payment[Invoice / Payment / Transaction]
  Employee --> Attendance[Attendance / GPS / Leave]
  Employee --> SK[SK Proposal / Submission / Document]
  Employee --> Mutation[Mutation / Assignment]
  School --> Attendance
  School --> SK
  School --> Payment
  Settings[Global & school settings] --> Attendance
  Settings --> Payment
  Settings --> Panels[Filament panel providers]
  Panels --> Policy
  Attendance --> Reports[Attendance & financial reports]
  Payment --> Reports
  SK --> Documents[Private document storage / PDF / ZIP]
  Mutation --> Employee
  DB[(Database connections)] --> User
  DB --> Employee
  DB --> Attendance
  DB --> SK
  DB --> Mutation
  DB --> Payment
  Legacy[Legacy schema / snapshot / fallback] -.-> Attendance
  Legacy -.-> SK
  Legacy -.-> Mutation
  Legacy -.-> Payment
```

Dasar hubungan: model relations pada `User.php`/`Employee.php`, `accessibleSchoolIds` dan policies, `DB::connection` references pada services/pages, attendance fallback pada `AttendanceDashboard.php`/`AttendanceReport.php`, SK services, payment services, dan report queries. Garis dotted menunjukkan compatibility paths, bukan asumsi adanya satu database production tertentu.

## 35. Root cause hypotheses

| Hipotesis | Bukti pendukung | Bukti berlawanan/keterbatasan | Dampak | Confidence | Verifikasi wajib |
|---|---|---|---|---|---|
| Identity inconsistency | User/Employee bidirectional relation; mixed IDs/snapshots | Belum ada orphan data production | Auth, attendance, SK, payment, reports | Tinggi source / sedang root cause | FK/orphan/linkage audit production |
| Schema drift | 137 migrations, 39 repair/legacy-like, many guards | Production migration state unknown | Semua domain DB | Tinggi source / sedang root cause | Schema dump + migration table |
| Legacy compatibility conflict | Old tables, snapshots, name/column fallbacks | Bisa masih diperlukan untuk migration period | Attendance, SK, mutation, payment | Tinggi source | Trace active rows and deployed version |
| Tight coupling | Shared models, panel providers, settings, connection | Shared components may be intentional | Broad regression | Tinggi | Dependency-aware test matrix |
| Duplicated business logic | Local services/callbacks; policies/query scopes repeated | Midtrans main path has centralized service | Payment and access | Tinggi | Compare behavior with contract tests |
| Dependency mismatch | Lock Laravel 13.43 vs vendor 13.24 locally | Production version unknown | Framework/API behavior | Tinggi local / rendah production | Production lock/vendor manifest |
| Authorization inconsistency | Many policy/controller/scope checks | Several strong positive controls found | Cross-school/file access | Sedang | Role × route × record matrix |
| Route collision | Exact duplicate URI/name declarations | Same implementation makes impact likely but runtime not run | Asset/download | Tinggi static | Route list from deployed artifact |
| Transaction inconsistency | DB transactions plus filesystem/external gateway/multi-DB | Many core paths use locks/transactions | Partial state | Sedang | Failure injection in disposable environment |
| Insufficient regression testing | 111 test files, no tests run; opaque commits | Tests exist for attendance/report areas | Repeated regressions | Tinggi process | Execute approved isolated test matrix |

Tidak ada hipotesis di atas yang dinyatakan sebagai root cause production terbukti. Sebelum perbaikan diperlukan production source hash, schema, logs, dependency, dan organisasi business rules. Setiap perubahan wajib disertai tests sebelum/sesudah untuk auth, identity, attendance, SK, mutation, payment, download, report, dan scope.

## 36. Change impact matrix

| Komponen yang diubah | Dampak langsung | Modul tidak langsung | Risiko regression | Pengujian wajib | Pengamanan |
|---|---|---|---|---|---|
| `User`/`Employee` relation/fields | Login/profile/account linkage | Attendance, SK, mutation, payment, reports | Sangat tinggi | Identity, role, orphan, mutation tests | Backward-compatible mapping + data audit |
| `accessibleSchoolIds`/Membership | Scope list/detail/download | All school-scoped modules | Sangat tinggi | Role × school × record matrix | Central contract and deny-by-default |
| `sidikma_induk`/default connection | DB target for queries/writes | Employee, attendance, SK, mutation, imports | Sangat tinggi | Connection routing and schema tests | Explicit connection contract |
| Schema guards/fallback | Compatibility behavior | Attendance, SK, payment, mutation | Tinggi | Old/new schema fixtures | Keep fallback until evidence proves removal |
| Panel providers/middleware | Menu visibility/auth boundary | All menus | Tinggi | HTTP/auth/navigation smoke tests | Snapshot routes/permissions |
| Policies/Gate registration | CRUD/download/approval access | All protected features | Sangat tinggi | Negative authorization tests | Backend checks independent of UI |
| Payment services/callback route | Transaction and invoice status | Billing, finance reports | Sangat tinggi | Idempotency/signature/state-machine tests | One canonical callback contract |
| Attendance settings/service | Check-in/out and reports | Audit, leave, dashboards | Tinggi | GPS/timezone/concurrency tests | Versioned settings and fixtures |
| SK approval/status services | Proposal/document lifecycle | Notifications, PDF, archive | Tinggi | State transition and rollback tests | State machine contract |
| Document storage/controllers | File access and cleanup | SK, complaints, attendance, admin docs | Tinggi | Authorization/path/MIME tests | Private disk, no-store, audit logs |
| Migration repair files | Schema availability | All dependent models/pages | Sangat tinggi | Disposable fresh/upgrade migrations | Never execute on production without backup/approval |

## 37. Prioritas Tahap 4

- **P0:** Tidak ada defect production P0 terverifikasi pada tahap ini.
- **P1:** AUD4-001 identity/relationship contract; AUD4-003 connection boundary; AUD4-004 schema compatibility; AUD4-007 payment split/state; AUD4-010 authorization boundary; source/deployment mismatch AUD2A-001.
- **P2:** AUD4-002 distributed school scope; AUD4-005 approval workflow coupling; AUD4-006 document storage coupling; AUD4-008 attendance shared services; AUD4-009 panel providers; transaction/file atomicity; route collision remains statically verified but production deployment unknown.
- **P3:** Git traceability, formatting/complexity, local artifact/environment hygiene.

## 38. Informasi produksi yang diperlukan

Sebelum menyatakan root cause production: (1) source commit/hash Hostinger, (2) deployed `composer.lock` dan vendor versions, (3) PHP/web SAPI/extensions, (4) MySQL version, (5) schema-only export termasuk FK/index, (6) migration table, (7) sanitized Laravel error logs, (8) route list deployed, (9) role/permission names tanpa user secrets, (10) anonymized counts for users/employees/memberships/invoices/attendance/SK, dan (11) business decision untuk identity, school scope, status, invoice owner, dan legacy behavior. Pengambilan dilakukan operator; AI tidak mengakses Hostinger.

## 39. Rencana pengujian lintas modul setelah izin diberikan

1. Smoke/auth: login tiap role, reset password, panel redirect, session/CSRF.
2. Identity: create/edit/link/unlink user-employee, status active, school assignment, mutation, soft delete/restore.
3. Scope/security: positive/negative access per role, school, download, export, bulk action, direct URL.
4. Attendance: check-in/out, duplicate/concurrency, GPS accuracy/geofence, leave, legacy fallback, report/export.
5. SK: proposal, correction, approval/rejection, status history, PDF, batch ZIP, archive/restore, document scope.
6. Mutation: create, approval/status, origin/destination school, employee assignment and rollback behavior.
7. Payment: local mock isolated, Midtrans sandbox only, signature invalid, amount mismatch, duplicate/out-of-order callback, paid/refund/report reconciliation.
8. Schema/dependency: fresh migration in disposable DB, upgrade from production schema copy, lock/vendor alignment, route collision check.
9. Failure/rollback: DB failure, storage failure, gateway timeout, partial import, notification retry, queue failure.
10. Regression: run impacted tests before/after each approved change and full cross-module suite before deployment.

## 40. Kesimpulan sementara dan penutupan Tahap 4

Arsitektur lokal memiliki banyak protection yang baik—policy registration, private document checks, signature validation, database locks, dan transactions—namun boundary identity, connection, fallback schema, settings, dan payment state belum menjadi kontrak tunggal yang mudah diverifikasi. Itulah mekanisme paling masuk akal yang menjelaskan mengapa perbaikan lokal dapat menimbulkan masalah pada menu lain, tetapi hubungan sebab-akibat production belum terbukti.

Pemeriksaan Tahap 4 selesai dan dihentikan. Seluruh pemeriksaan read-only; tidak ada source code, database, `.env`, konfigurasi, dependency, vendor, service, deployment, atau Git yang diubah. Tidak ada automated test, migration, seeder, rollback, reset, transaksi pembayaran, atau akses Hostinger. Efek samping Tahap 1 tetap dicatat: pemeriksaan Artisan sebelumnya menulis entri diagnostik pada log lokal; Tahap 4 tidak menjalankan Artisan. Tidak ada perbaikan dilakukan dan tidak melanjutkan ke tahap berikutnya tanpa instruksi pemilik aplikasi.

---

# TAHAP 5A — PRODUCTION ENVIRONMENT AUDIT AND DATABASE SCHEMA VALIDATION

Tanggal persiapan audit: 13 Desember 2026 (Asia/Jakarta)

## 41. Status Tahap 5A

Bukti production Hostinger belum tersedia dan audit tidak memiliki izin untuk mengakses server, hPanel, phpMyAdmin, SSH, atau log production. Oleh karena itu Tahap 5B belum dikerjakan dan tidak ada defect yang dinaikkan menjadi **DEFECT PRODUKSI TERVERIFIKASI**. Tahap ini berhenti setelah persiapan bukti, panduan pengambilan data, dan query read-only selesai.

Status saat ini:

- Source lokal: tersedia dan telah diaudit Tahap 1–4.
- Database lokal Laragon: tidak digunakan dan tidak diaktifkan.
- Database production Hostinger: **BELUM DIVERIFIKASI**.
- Source deployed Hostinger: **BELUM DIVERIFIKASI**.
- Log production: **BELUM DITERIMA**.
- Schema comparison: **TERBLOKIR**.
- Migration production comparison: **TERBLOKIR**.
- Identity single source of truth production: **TERBLOKIR**.

## 42. Production evidence checklist

| Prioritas | Bukti yang diperlukan | Bentuk aman | Temuan yang diverifikasi | Status |
|---:|---|---|---|---|
| 1 | Commit/hash atau archive source yang benar-benar deployed | Hash, tag, atau daftar file; tanpa `.env` | Semua defect statis, route collision, callback | BELUM ADA |
| 2 | `composer.lock` production dan daftar package vendor | File lock + package/version; hapus path/credential | AUD-002/AUD2-004 | BELUM ADA |
| 3 | PHP web version/extensions, Laravel/Filament/Livewire versions | Output versi saja | Runtime compatibility | BELUM ADA |
| 4 | MySQL/MariaDB version dan database engine | Output versi saja | Schema/query compatibility | BELUM ADA |
| 5 | Schema-only export dari phpMyAdmin | Struktur tanpa rows/data | AUD-003/AUD2-005/AUD4-003/004 | BELUM ADA |
| 6 | Isi agregat `migrations` bila ada | Nama batch/migration saja | Migration drift | BELUM ADA |
| 7 | Daftar tabel/kolom/index/FK | Hasil query metadata | Identity, attendance, SK, mutation, payment | BELUM ADA |
| 8 | Log Laravel 7–30 hari | Potongan tersanitasi sekitar waktu gagal | AUD-004/AUD2-007 | BELUM ADA |
| 9 | Konfigurasi runtime non-rahasia | Driver/port placeholder/cache/session/queue | Connection/settings mismatch | BELUM ADA |
| 10 | Route list production | URI/method/name/middleware, tanpa cookie | AUD-005/AUD3-005 | BELUM ADA |
| 11 | Hasil agregat integrity query | COUNT/duplicate/orphan only | Identity/data consistency | BELUM ADA |
| 12 | Business-rule answers pemilik | Jawaban tertulis tanpa data pribadi | Single source of truth | BELUM ADA |

## 43. Panduan pengambilan bukti Hostinger secara aman

Pemilik/operator mengambil bukti sendiri. Jangan mengirim password, token, API key, session cookie, private key, password hash, full `.env`, nama guru, NIK, NUPTK, alamat, nomor telepon, atau isi dokumen.

### 43.1 hPanel/File Manager

1. Catat domain/subdomain dan waktu pengambilan.
2. Di File Manager, identifikasi document root aplikasi dan timestamp deployment terakhir.
3. Ambil `composer.lock` dari deployment aktif; jangan mengambil `.env`.
4. Catat apakah `vendor/` ada dan ambil daftar package/version bila tersedia; jangan mengirim seluruh vendor.
5. Catat lokasi `storage/logs` atau log Laravel yang aktif.
6. Jika tersedia terminal/SSH, jalankan hanya perintah versi/listing read-only yang disetujui operator; simpan output tanpa environment secrets.

### 43.2 phpMyAdmin

1. Pilih database production yang benar dan pastikan nama database dapat diganti menjadi placeholder pada hasil.
2. Jalankan **Kelompok 1** di bawah satu per satu, bukan seluruh script sekaligus jika phpMyAdmin membatasi statement.
3. Kirim hasil metadata: tabel, kolom, tipe, key, index, foreign key, dan versi database.
4. Setelah struktur terbukti ada, jalankan query agregat **Kelompok 2** yang sesuai saja.
5. Jangan memakai export “full data”; pilih structure-only atau hasil agregat.
6. Hindari `SHOW CREATE TABLE` pada tabel yang berisi definisi sensitif bila output akan dibagikan tanpa sanitasi; metadata `information_schema` sudah cukup untuk tahap awal.

### 43.3 Log production

1. Ambil 7–30 hari terakhir, atau rentang sekitar waktu pengguna melaporkan menu gagal.
2. Sertakan timestamp, level, exception class, file/line, route/module, dan message.
3. Hapus credential, token, cookie, SQL literal berisi data pribadi, email/telepon, path rahasia, dan payload payment.
4. Bila file besar, ambil blok sekitar error dan maksimal beberapa contoh per exception, bukan seluruh file.
5. Jangan mengubah atau menghapus log production.

## 44. Query SQL READ ONLY — Kelompok 1: metadata

Query berikut hanya untuk dijalankan manual oleh operator pada phpMyAdmin setelah database production dipilih. Audit ini **tidak menjalankannya**. Semua query bersifat metadata/SELECT; tidak ada INSERT, UPDATE, DELETE, ALTER, DROP, TRUNCATE, CREATE, migration, atau transaksi.

### 44.1 Versi dan daftar objek

```sql
SELECT VERSION() AS mysql_version, @@version_comment AS version_comment,
       @@character_set_database AS database_charset,
       @@collation_database AS database_collation;

SELECT TABLE_NAME, ENGINE, TABLE_ROWS, CREATE_TIME, UPDATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, TABLE_TYPE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;
```

`TABLE_ROWS` pada engine tertentu dapat berupa estimasi. Jangan menggunakannya sebagai jumlah bisnis final; gunakan `COUNT(*)` hanya pada tabel yang telah dikonfirmasi dan untuk query ringan.

### 44.2 Daftar kolom dan key

```sql
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX,
       COLUMN_NAME, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME,
       REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION;
```

### 44.3 Tabel/kolom prioritas source lokal

Query ini hanya meminta metadata untuk nama tabel yang sudah ditemukan pada source/migration lokal. Bila tabel belum ada, query tidak menganggapnya error; operator harus mencatat absence dari hasil.

```sql
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE,
       COLUMN_KEY, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'migrations','users','employees','foundations','schools','memberships',
    'employee_assignments','employee_positions','attendance_settings',
    'attendance_records','attendance_events','attendance_leave_requests',
    'attendance_permissions','decree_proposals','decree_submissions',
    'decree_correction_requests','approval_requests','documents',
    'foundation_sk_templates','foundation_sk_number_settings',
    'foundation_sk_documents','employee_mutations','mutation_requirements',
    'payment_types','payment_fee_items','payment_invoices',
    'midtrans_transactions','payment_transactions','treasury_transactions',
    'application_settings','audit_logs'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;
```

### 44.4 Migration production dan schema target

```sql
SELECT migration, batch
FROM information_schema.TABLES t
JOIN (SELECT 1 AS present) x ON 1=1
WHERE t.TABLE_SCHEMA = DATABASE()
  AND t.TABLE_NAME = 'migrations';
```

Statement di atas hanya memastikan tabel metadata ada; jangan mengeksekusi query kolom sebelum `migrations` terbukti memiliki kolom `migration` dan `batch`. Setelah metadata membuktikan kolom tersebut:

```sql
SELECT migration, batch
FROM migrations
ORDER BY batch, migration;
```

Bandingkan hasil ini dengan 137 nama file migration lokal. Jangan menyimpulkan migration belum dijalankan hanya dari ketiadaan tabel bisnis; migration dapat bersifat conditional.

## 45. Query SQL READ ONLY — Kelompok 2: integritas agregat bersyarat

Kelompok 2 hanya dijalankan setelah Kelompok 1 membuktikan tabel dan kolom yang dipakai benar-benar ada. Jika nama/kolom berbeda, hentikan query tersebut dan kirim metadata aktual untuk pemetaan ulang. Semua query memakai agregat dan tidak menampilkan data pribadi.

### 45.1 Jumlah baris dan soft-delete

```sql
SELECT 'users' AS table_name, COUNT(*) AS total_rows FROM users
UNION ALL SELECT 'employees', COUNT(*) FROM employees
UNION ALL SELECT 'schools', COUNT(*) FROM schools
UNION ALL SELECT 'memberships', COUNT(*) FROM memberships;

SELECT COUNT(*) AS users_deleted FROM users WHERE deleted_at IS NOT NULL;
SELECT COUNT(*) AS employees_deleted FROM employees WHERE deleted_at IS NOT NULL;
SELECT COUNT(*) AS schools_deleted FROM schools WHERE deleted_at IS NOT NULL;
```

Jalankan soft-delete query hanya jika metadata membuktikan kolom `deleted_at` ada.

### 45.2 Identity dan relasi school agregat

```sql
SELECT COUNT(*) AS employees_without_user
FROM employees e
LEFT JOIN users u ON u.id = e.user_id
WHERE e.user_id IS NOT NULL AND u.id IS NULL;

SELECT COUNT(*) AS users_without_employee
FROM users u
LEFT JOIN employees e ON e.user_id = u.id
WHERE e.id IS NULL;

SELECT COUNT(*) AS employees_without_school
FROM employees
WHERE school_id IS NULL;

SELECT COUNT(*) AS memberships_without_user
FROM memberships m
LEFT JOIN users u ON u.id = m.user_id
WHERE u.id IS NULL;

SELECT COUNT(*) AS memberships_without_school
FROM memberships m
LEFT JOIN schools s ON s.id = m.school_id
WHERE m.school_id IS NOT NULL AND s.id IS NULL;
```

Query di atas harus disesuaikan bila FK/kolom tidak tersedia. Hasil `0` tidak membuktikan business identity benar; hasil non-zero adalah kandidat untuk audit agregat lanjutan.

### 45.3 Duplicate identity tanpa menampilkan nilai pribadi

```sql
SELECT COUNT(*) AS duplicate_employee_codes
FROM (
  SELECT employee_code FROM employees
  WHERE employee_code IS NOT NULL AND employee_code <> ''
  GROUP BY employee_code HAVING COUNT(*) > 1
) d;

SELECT COUNT(*) AS duplicate_user_emails
FROM (
  SELECT LOWER(TRIM(email)) AS email_key FROM users
  WHERE email IS NOT NULL AND email <> ''
  GROUP BY LOWER(TRIM(email)) HAVING COUNT(*) > 1
) d;

SELECT COUNT(*) AS duplicate_employee_user_links
FROM (
  SELECT user_id FROM employees
  WHERE user_id IS NOT NULL
  GROUP BY user_id HAVING COUNT(*) > 1
) d;
```

Gunakan query hanya setelah kolom dikonfirmasi. Jangan mengirim nilai email/kode; cukup count.

### 45.4 Status dan relasi presensi

```sql
SELECT status, COUNT(*) AS total
FROM attendance_records
GROUP BY status
ORDER BY status;

SELECT COUNT(*) AS attendance_without_employee
FROM attendance_records a
LEFT JOIN employees e ON e.id = a.employee_id
WHERE e.id IS NULL;

SELECT COUNT(*) AS attendance_without_school
FROM attendance_records a
LEFT JOIN schools s ON s.id = a.school_id
WHERE s.id IS NULL;

SELECT event_type, event_status, COUNT(*) AS total
FROM attendance_events
GROUP BY event_type, event_status
ORDER BY event_type, event_status;
```

Query status hanya valid bila kolom `status`/`event_status` benar-benar ada. Jangan menggabungkan hasil old `attendance_permissions` dengan new leave table tanpa mapping kolom yang disetujui.

### 45.5 Status SK dan mutation

```sql
SELECT status, COUNT(*) AS total
FROM decree_proposals
GROUP BY status ORDER BY status;

SELECT status, COUNT(*) AS total
FROM decree_submissions
GROUP BY status ORDER BY status;

SELECT status, COUNT(*) AS total
FROM employee_mutations
GROUP BY status ORDER BY status;

SELECT COUNT(*) AS proposals_with_missing_employee
FROM decree_proposals p
LEFT JOIN employees e ON e.id = p.employee_id
WHERE p.employee_id IS NOT NULL AND e.id IS NULL;
```

Jika proposal memang mendukung candidate/snapshot tanpa employee, missing employee tidak otomatis defect; bandingkan dengan aturan organisasi dan kolom snapshot.

### 45.6 Payment, invoice, transaction, dan status reconciliation

```sql
SELECT status, COUNT(*) AS total
FROM payment_invoices
GROUP BY status ORDER BY status;

SELECT transaction_status, source, COUNT(*) AS total
FROM midtrans_transactions
GROUP BY transaction_status, source
ORDER BY source, transaction_status;

SELECT status, COUNT(*) AS total
FROM payment_transactions
GROUP BY status ORDER BY status;

SELECT COUNT(*) AS paid_invoice_without_payment_transaction
FROM payment_invoices i
LEFT JOIN payment_transactions p ON p.payment_invoice_id = i.id
WHERE i.status = 'paid' AND p.id IS NULL;

SELECT COUNT(*) AS paid_transaction_for_unpaid_invoice
FROM payment_transactions p
JOIN payment_invoices i ON i.id = p.payment_invoice_id
WHERE p.status = 'paid' AND i.status <> 'paid';
```

Query payment hanya dijalankan setelah metadata membuktikan tabel/kolom. Query tidak melakukan transaksi gateway dan tidak mengubah status.

### 45.7 Settings dan index review

```sql
SELECT COUNT(*) AS application_settings_rows
FROM application_settings;

SELECT COUNT(*) AS attendance_settings_rows
FROM attendance_settings;

SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME, NON_UNIQUE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('users','employees','memberships','attendance_records',
                     'payment_invoices','midtrans_transactions','payment_transactions')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
```

## 46. Rencana perbandingan setelah bukti diterima

1. Cocokkan source hash production dengan commit lokal; jika berbeda, buat defect register production berdasarkan artifact production saja.
2. Cocokkan PHP/Laravel/Filament/Livewire/MySQL dan lock/vendor; jangan memakai versi lokal sebagai proxy production.
3. Cocokkan metadata schema production dengan model/query dan 137 migration lokal.
4. Cocokkan migration production dengan timestamp/batch dan tandai migration repair yang benar-benar relevan.
5. Cocokkan identity mapping: users–employees–memberships–schools–attendance–SK–mutation–payment.
6. Jalankan hanya agregat integrity query yang kolomnya telah terbukti tersedia.
7. Kelompokkan log production 7–30 hari ke dalam database, schema, class/API, route, auth, authorization, validation, storage/PDF/Excel, payment, session/cache, timeout/memory, dependency, dan lainnya.
8. Perbarui setiap ID defect menjadi salah satu status: `DEFECT PRODUKSI TERVERIFIKASI`, `DEFECT STATIS TERVERIFIKASI`, `POTENSI DEFECT PRODUKSI`, `MASALAH KHUSUS ENVIRONMENT LOKAL`, `ERROR HISTORIS BELUM TERVERIFIKASI ULANG`, `TIDAK TERBUKTI`, atau `TERBLOKIR`.

## 47. Defect register sementara Tahap 5A

| ID | Masalah | Bukti lokal | Bukti production dibutuhkan | Cara mendapatkan | Status |
|---|---|---|---|---|---|
| AUD4-001 | Identity users/employees multi-sumber | Model/queries lokal | FK, orphan/duplicate aggregate, deployed source | phpMyAdmin Kelompok 1–2 + hash source | TERBLOKIR |
| AUD4-002 | School scope tersebar | Policies/scopes lokal | Role/permission/membership/schema production | metadata + anonymized counts + route list | TERBLOKIR |
| AUD4-003 | Connection selection | `config/database.php`, services | Runtime config names/driver production | sanitized runtime config/operator | TERBLOKIR |
| AUD4-004 | Schema fallback/migration repair | 137 migrations + guards | schema/migrations production | phpMyAdmin metadata | TERBLOKIR |
| AUD-005 | Duplicate routes | `routes/web.php:42-60,119-125` | deployed route list/source hash | route list production | DEFECT STATIS TERVERIFIKASI; production TERBLOKIR |
| AUD3-005/AUD4-007 | Split local payment callback | route + two services | deployed source, logs/payment config, schema | source hash + sanitized logs | DEFECT STATIS TERVERIFIKASI; production TERBLOKIR |
| AUD2-004 | Laravel lock/vendor mismatch | local lock/vendor | production lock/vendor/runtime | composer.lock + version output | LOCAL TERVERIFIKASI; production TERBLOKIR |
| AUD-003/AUD2-005 | Migration repair/schema drift | 137 migrations | migration table + schema metadata | phpMyAdmin | TERBLOKIR |
| AUD4-010 | Authorization boundary | policies/controllers | deployed route/middleware + role matrix + sanitized logs | route list + owner-approved role checks | TERBLOKIR |
| AUD-004/AUD2-007 | Error categories | local logs only | production logs 7–30 hari | sanitized log excerpts | HISTORIS LOKAL; production TERBLOKIR |

## 48. Prioritas dan keterbatasan

Tidak ada P0 production yang dapat ditetapkan. P1 source/potential tetap mencakup identity, connection/schema boundary, payment callback, authorization, dan migration drift. P2/P3 mencakup route/maintainability/logging/environment hygiene sesuai Tahap 1–4. Severity production menunggu bukti.

Keterbatasan utama: tidak ada akses Hostinger, tidak ada schema production, tidak ada migration batch production, tidak ada source hash deployed, tidak ada dependency manifest production, tidak ada PHP/MySQL production version, dan tidak ada error log production. Query SQL di atas tidak dijalankan oleh audit dan tidak dapat dianggap sebagai hasil database aktual.

## 49. Penutupan Tahap 5A

Tahap 5A selesai. Tahap 5B belum dimulai dan menunggu pemilik aplikasi mengirim bukti yang sudah disanitasi sesuai urutan Bagian 43–45. Tidak ada source code, database lokal/production, konfigurasi, `.env`, dependency, vendor, service, deployment, atau Git yang diubah. Laragon tidak diaktifkan dan tidak dihubungkan ke Hostinger. Tidak ada query production, migration, test, transaksi pembayaran, atau akses server production yang dilakukan. Audit berhenti di sini sesuai instruksi.

---

# TAHAP 5B-1 — PRODUCTION DATABASE SCHEMA VALIDATION

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 50. Status pemeriksaan

Status: **TERBLOKIR**.

File `SIDIKMA_PRODUCTION_SCHEMA.sql` tidak ditemukan pada:

- root project `C:\laragon\www\yayasan-app`;
- folder attachment yang tersedia untuk sesi ini;
- folder pengguna umum `Downloads`, `Desktop`, dan `Documents`.

Karena file schema-only export tidak tersedia, tidak ada inventarisasi tabel, kolom, index, primary key, foreign key, perbandingan migration/model/query, atau penilaian schema production yang dapat dilakukan secara sah. Tidak ada SQL yang diimpor atau dieksekusi. Tidak ada kesimpulan tentang integritas isi data, status migration production, atau defect production yang dibuat.

## 51. Bukti yang masih diperlukan

Pemilik aplikasi perlu menyediakan ulang file dengan nama tepat `SIDIKMA_PRODUCTION_SCHEMA.sql` sebagai schema-only export dari phpMyAdmin Hostinger. File harus berisi struktur database saja, misalnya `CREATE TABLE`, key, index, constraint, dan metadata yang relevan; tidak boleh berisi `INSERT`, dump data pribadi, password hash, token, credential, atau secret.

Setelah file tersedia, pemeriksaan yang akan dilakukan read-only adalah:

1. validasi bahwa file hanya schema dan tidak menampilkan data rahasia;
2. inventaris seluruh tabel, kolom, tipe, primary key, index, dan foreign key;
3. perbandingan terhadap 137 migration lokal;
4. perbandingan terhadap model dan query aplikasi;
5. pemetaan konflik `user_id`, `employee_id`, `school_id`, fallback legacy, settings, presensi, SK, mutasi, payment, billing, dan report;
6. pembaruan defect register dengan bukti schema production.

## 52. Dampak terhadap hasil audit sebelumnya

Temuan Tahap 1–4 tetap dipertahankan, tetapi belum dapat dikorelasikan dengan schema production. Status production untuk AUD-003, AUD2-003, AUD2-005, AUD2-006, AUD3-001 sampai AUD3-006, AUD4-001 sampai AUD4-010, dan AUD2A-001 tetap **TERBLOKIR** atau **BELUM TERVERIFIKASI** sesuai konteks masing-masing. Duplikasi route dan split callback tetap merupakan defect statis source lokal, tetapi deployment production belum terbukti.

## 53. Penutupan Tahap 5B-1

Tahap 5B-1 dihentikan sesuai instruksi karena bukti schema production belum tersedia. Tidak ada source code, database, SQL, konfigurasi, dependency, vendor, service, deployment, atau Git yang diubah. Tidak ada SQL dijalankan, database diimpor, migration, test, atau akses Hostinger dilakukan. Jangan melanjutkan tahap berikutnya sebelum file schema production disediakan dan diverifikasi sebagai schema-only export.

---

# TAHAP 5B-1 — PRODUCTION DATABASE SCHEMA VALIDATION (LANJUTAN)

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 54. Verifikasi bukti schema produksi dan metode

File yang diverifikasi menggunakan absolute path:

`C:\SIDIKMA_AUDIT_PRIVATE\SIDIKMA_PRODUCTION_SCHEMA.sql`

Hasil verifikasi read-only:

| Pemeriksaan | Hasil |
|---|---|
| File tersedia | YA |
| Ukuran | 99.828 byte |
| Jumlah baris | 2.114 |
| `CREATE TABLE` | 76 |
| Foreign key | 126 |
| Foreign key `ON DELETE CASCADE` | 38 |
| `INSERT INTO` | 0 |
| `REPLACE INTO` | 0 |
| `LOAD DATA` | 0 |
| Status artefak | Schema-only berdasarkan pemeriksaan tekstual |

File tidak diimpor, tidak dieksekusi, dan tidak digunakan untuk menghubungkan database. Pemeriksaan hanya membandingkan teks schema dengan source code dan migration lokal. Oleh karena itu, hasil berikut adalah **ketidaksesuaian statis/schema** atau **potensi defect produksi**; bukan bukti bahwa defect telah terjadi pada runtime Hostinger. Isi data, orphan record, duplikasi data, dan status migration production tidak dapat disimpulkan dari schema-only export.

## 55. Cakupan dan statistik pemeriksaan

- Tabel produksi yang diinventarisasi: **76**.
- Foreign key yang diinventarisasi: **126**.
- Relasi `ON DELETE CASCADE`: **38**.
- Migration lokal yang menjadi acuan: **137**.
- Resource Filament yang telah terinventarisasi dari Tahap 3: **38**.
- Halaman khusus: **25**.
- Kelas resource page: **114**.
- Action Filament `Action::make`: **194**.
- Public method pendukung: **257**.
- File test yang terinventarisasi: **111**.
- Fungsi/aksi yang dapat dibandingkan secara statis terhadap schema pada tahap ini: **257 public method pendukung + query/action yang terdeteksi dalam resource, controller, service, model, dan page**.
- Fungsi yang diverifikasi runtime: **0**.
- Fungsi yang belum diverifikasi runtime: **seluruh fungsi aplikasi**.

Angka fungsi di atas adalah inventarisasi source, bukan jumlah fungsi yang dinyatakan lulus. Tidak ada pengujian runtime, koneksi database, atau eksekusi aplikasi dilakukan.

## 56. Inventarisasi struktur produksi

Schema produksi memuat kelompok tabel berikut:

- Identity dan authorization: `users`, `employees`, `memberships`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
- Organisasi: `foundations`, `schools`, `school_origins`, `academic_years`, `employee_positions`, `employee_assignments`.
- Presensi: `attendance_settings`, `attendance_records`, `attendance_events`, `attendance_leave_requests`, `educator_recaps`.
- SK dan dokumen: `decree_proposals`, `decree_submissions`, `decree_submission_types`, `decree_submission_status_histories`, `decree_templates`, `decree_requirements`, `decree_correction_requests`, `documents`.
- Mutasi: `employee_mutations`, `mutation_requirements`.
- Keuangan: `payment_invoices`, `payment_transactions`, `midtrans_transactions`, `payment_types`, `payment_fee_items`, `treasury_transactions`.
- Foundation/sekretariat: `foundation_sk_documents`, `foundation_sk_templates`, `foundation_sk_number_settings`, `foundation_board_members`, `foundation_annual_reports`, `foundation_work_programs`, `secretariat_agendas`.
- Lainnya: notification, cache, queue, import, audit/activity log, learning, complaint, correspondence, proposal, batik, student enrollment, dan settings.

Nama tabel bisnis utama yang dibutuhkan source lokal ditemukan dalam schema produksi. Tidak ditemukan bukti sah bahwa tabel bisnis utama secara keseluruhan hilang. Namun, tabel legacy `attendance_permissions` yang dirujuk sebagai fallback source tidak terdapat dalam inventaris schema produksi.

## 57. Matriks ketidaksesuaian schema/source

| ID Temuan | Tabel | Kolom | Struktur Produksi | Kebutuhan Source Code Lokal | Ketidaksesuaian | Modul Terdampak | Bukti | Prioritas | Status Verifikasi |
|---|---|---|---|---|---|---|---|---|---|
| AUD5B1-001 | `midtrans_transactions` | `snap_token` | Kolom tidak terdapat pada CREATE TABLE produksi | Service membaca, menguji, mengisi, dan mengembalikan `snap_token` | Source checkout mengandalkan kolom yang tidak tersedia pada schema produksi | Pembayaran, checkout Midtrans | `app/Services/Payments/MidtransPaymentService.php:58,74,82`; schema `SIDIKMA_PRODUCTION_SCHEMA.sql:762-779`; migration lokal menambahkan lalu menghapus kolom pada `database/migrations/2026_10_28_060000_add_midtrans_checkout_settings.php:16,35` | P1 | Ketidaksesuaian schema/source terverifikasi statis; defect runtime production belum terverifikasi |
| AUD5B1-002 | `application_settings` | `midtrans_is_production` | Kolom tidak terdapat pada CREATE TABLE produksi | Service, gateway, model, dan page settings membaca/menyimpan atribut ini | Konfigurasi mode sandbox/production yang dipakai source tidak tersedia pada schema produksi | Pembayaran, settings | `app/Services/Payments/MidtransPaymentService.php:22,85,123`; `app/Services/Payments/MidtransGateway.php:25,37,46`; `app/Filament/Admin/Pages/ApplicationSettings.php:123,176`; schema `SIDIKMA_PRODUCTION_SCHEMA.sql:48-63`; migration `2026_10_28_060000_add_midtrans_checkout_settings.php:13,36` | P1 | Ketidaksesuaian schema/source terverifikasi statis; nilai runtime dan source deployed belum terverifikasi |
| AUD5B1-003 | `payment_transactions` | `midtrans_transaction_id` | Kolom tidak terdapat pada CREATE TABLE produksi | `updateOrCreate` memakai kolom ini sebagai key | Query callback pembayaran berpotensi gagal karena kolom key tidak tersedia | Pembayaran, rekonsiliasi | `app/Services/Payments/MidtransPaymentService.php:169`; `app/Models/PaymentTransaction.php:10`; schema `SIDIKMA_PRODUCTION_SCHEMA.sql:861-880`; migration `2026_10_28_060000_add_midtrans_checkout_settings.php:20,32` | P1 | Ketidaksesuaian schema/source terverifikasi statis; defect runtime production belum terverifikasi |
| AUD5B1-004 | `payment_transactions` | `legacy_payment_id` | `bigint UNSIGNED NOT NULL` | Callback `updateOrCreate` tidak mengisi kolom tersebut | Insert transaksi pembayaran baru berpotensi gagal karena kolom wajib tidak memiliki default; migration lokal justru mengubahnya nullable | Pembayaran, invoice, callback | Schema `SIDIKMA_PRODUCTION_SCHEMA.sql:861-880`; `app/Services/Payments/MidtransPaymentService.php:169-178`; migration `2026_10_28_060000_add_midtrans_checkout_settings.php:19,28-34` | P1 | Ketidaksesuaian schema/source terverifikasi statis; isi data dan runtime belum diverifikasi |
| AUD5B1-005 | `attendance_settings` | `check_in_end`, `check_out_end` | Kedua kolom tidak terdapat pada CREATE TABLE produksi | Model, admin page, dan halaman presensi membaca serta menyimpan kedua kolom | Pengaturan batas waktu presensi yang dipakai source tidak tersedia pada schema produksi | Presensi, settings | Schema `SIDIKMA_PRODUCTION_SCHEMA.sql:163-184`; `app/Models/AttendanceSetting.php:15,17,93-126`; `app/Filament/Admin/Pages/AttendanceSettings.php:192-207,252-305`; `app/Filament/App/Pages/MyAttendance.php:102,173,229-231`; migration repair `2026_10_26_120000_repair_attendance_time_columns.php:17-26` | P1 | Ketidaksesuaian schema/source terverifikasi statis; perilaku runtime belum terverifikasi |
| AUD5B1-006 | `foundation_sk_documents` | `sk_template_id` | `bigint UNSIGNED NOT NULL` | Migration lokal membuat kolom nullable untuk dokumen tanpa template | Schema produksi tampak belum menerapkan migration repair yang dimaksud; upload tanpa template dapat ditolak oleh database | SK foundation, dokumen | Schema `SIDIKMA_PRODUCTION_SCHEMA.sql:622-637`; `database/migrations/2026_10_27_140000_allow_foundation_sk_documents_without_template.php:10-17` | P2 | Ketidaksesuaian schema/migration terverifikasi statis; jalur upload production belum diuji |
| AUD5B1-007 | `attendance_permissions` | seluruh tabel | Tabel tidak ada dalam 76 tabel produksi | Dashboard memiliki fallback/query legacy bersyarat terhadap tabel ini | Fallback legacy tidak dapat aktif berdasarkan schema produksi; source harus memakai jalur `attendance_leave_requests` atau jalur lain yang tersedia | Presensi, izin | Inventaris schema produksi tidak memuat `attendance_permissions`; `app/Filament/Admin/Pages/AttendanceDashboard.php:130-131` | P2 | Potensi fallback tidak tersedia; bukan bukti defect runtime |
| AUD5B1-008 | `users` | kolom legacy seperti `nama_lengkap`, `no_tlp`, `ptt_lulus`, `p_studi` | Kolom tidak terdapat pada tabel `users` produksi | Sebagian service dan compatibility layer masih membentuk atau membaca atribut legacy | Jalur yang tidak memakai guard/schema introspection dapat mengirim atribut yang tidak tersedia; jalur guarded belum dapat dinyatakan aman secara menyeluruh | Identity, employee, SK, pembayaran | Schema `users` produksi sekitar `SIDIKMA_PRODUCTION_SCHEMA.sql:1140+`; `app/Services/DecreeProposalApprovalService.php:62-73`; compatibility guard pada `app/Filament/Resources/Users/Pages/CreateUser.php:96-133` dan `app/Filament/Resources/Employees/Pages/CreateEmployee.php:93,194,250-289` | P1 | Ketidaksesuaian schema/legacy contract terverifikasi statis; runtime tergantung jalur eksekusi |

## 58. Relasi, identity, dan cascade delete

Relasi produksi menyediakan `employees.user_id` unik, serta relasi `users`, `employees`, `memberships`, `schools`, dan `foundations`. Ini mendukung desain identity baru, tetapi tidak membuktikan bahwa seluruh data lama telah dipetakan dengan benar. Konflik `user_id`/`employee_id`/`school_id`, orphan, duplicate, dan membership salah scope memerlukan agregat data production sehingga statusnya tetap **TERBLOKIR**.

Schema memiliki 38 relasi `ON DELETE CASCADE`. Contoh area berisiko adalah record/event/leave presensi terhadap user, employee, dan school; membership terhadap user; invoice/payment fee terhadap foundation; serta dokumen SK terhadap template/user. Ini adalah risiko struktural kehilangan data turunan bila parent dihapus, bukan bukti bahwa penghapusan telah terjadi. Tidak ada data production yang dibaca.

Relasi SK dan mutasi secara umum memiliki foreign key yang sesuai terhadap employee/school/submission, dengan beberapa `SET NULL` atau perilaku default. Kesesuaian kardinalitas, orphan, dan efek transaksi tetap tidak dapat dipastikan tanpa data dan runtime.

## 59. Korelasi dengan defect Tahap 1–4

- `AUD3-001/AUD4-001` identity: diperkuat oleh schema users/employees/memberships, tetapi integritas isi data tetap TERBLOKIR.
- `AUD3-002/AUD4-004`: diperkuat oleh hilangnya `check_in_end`/`check_out_end` dan tidak adanya `attendance_permissions`; production runtime belum terverifikasi.
- `AUD3-003`: schema `decree_proposals`, `decree_submissions`, dan `foundation_sk_documents` tersedia, tetapi nullable/template drift teridentifikasi pada `AUD5B1-006`.
- `AUD3-004`: struktur `employee_mutations` tersedia; tidak ditemukan bukti schema-only yang cukup untuk menyatakan jalur mutasi runtime lulus.
- `AUD-006/AUD3-005/AUD4-007`: diperkuat secara langsung oleh tiga ketidaksesuaian payment (`AUD5B1-001` sampai `AUD5B1-004`).
- `AUD3-006/AUD4-003`: settings table produksi tidak memuat `midtrans_is_production`, sehingga kontrak settings lokal dan schema production tidak selaras.
- `AUD-003/AUD2-005/AUD2-006`: migration repair lokal belum dapat dianggap telah dijalankan production hanya karena migration tersedia atau sebagian tabel ada.

Komponen yang paling berpotensi menyebabkan regression lintas modul adalah kontrak schema/migration yang tidak konsisten dengan service pembayaran, model settings yang memakai kolom yang tidak ada, dan repair migration presensi yang tampaknya belum tercermin pada schema produksi. Ketiganya dapat memengaruhi beberapa page/service sekaligus.

## 60. Migration repair relevan — tidak dijalankan

Migration yang relevan untuk ditinjau oleh pemilik aplikasi, tanpa eksekusi dalam audit ini:

1. `2026_10_28_060000_add_midtrans_checkout_settings.php` — kontrak `midtrans_is_production`, `snap_token`, dan `midtrans_transaction_id` serta perubahan nullable `legacy_payment_id`.
2. `2026_10_26_000000_add_check_in_end_to_attendance_settings.php`.
3. `2026_10_26_100000_add_check_out_end_to_attendance_settings.php`.
4. `2026_10_26_120000_repair_attendance_time_columns.php`.
5. `2026_10_27_140000_allow_foundation_sk_documents_without_template.php`.

Daftar tersebut adalah rekomendasi investigasi/reconciliation migration. Tidak ada migration dijalankan dan tidak ada perubahan schema dilakukan.

## 61. Kesimpulan Tahap 5B-1

Schema produksi telah diverifikasi sebagai schema-only berdasarkan artefak yang disediakan. Terdapat **8 ketidaksesuaian/potensi ketidaksesuaian utama** yang terbukti secara statis dari perbandingan schema, migration, model, page, dan service lokal. Empat temuan pembayaran berprioritas P1 menunjukkan kontrak source lokal yang memakai kolom yang tidak ada atau tidak mengisi kolom wajib pada schema produksi. Temuan presensi P1 menunjukkan kolom batas waktu yang dipakai source tidak terlihat pada schema produksi. Temuan SK dan fallback legacy diberi P2.

Tidak ada temuan yang boleh diberi label **DEFECT PRODUKSI TERVERIFIKASI**, karena source deployed, migration batch production, log production, dan runtime Hostinger tidak diperiksa. Status yang tepat adalah **KETIDAKSESUAIAN STATIS TERVERIFIKASI** atau **POTENSI DEFECT PRODUKSI**.

Tahap 5B-1 selesai. Tidak ada source code, database, konfigurasi, dependency, service, deployment, atau Git yang diubah. SQL tidak diimpor/dieksekusi, Laragon tidak diaktifkan, dan audit berhenti sesuai instruksi.

---

# TAHAP 5B-2 — PRODUCTION ERROR INVESTIGATION, DATA INTEGRITY AND DEFECT VALIDATION

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 62. Status dan bukti yang tersedia

Status: **SEBAGIAN SELESAI — PEMERIKSAAN ERROR PRODUKSI DAN DATA INTEGRITAS TERBLOKIR**.

Pemeriksaan `C:\SIDIKMA_AUDIT_PRIVATE` menunjukkan hanya satu artefak:

| Bukti | Tersedia | Status |
|---|---:|---|
| `SIDIKMA_PRODUCTION_SCHEMA.sql` | Ya | Sudah divalidasi pada Tahap 5B-1 |
| Log Laravel produksi tersanitasi | Tidak | TERBLOKIR |
| Riwayat migration produksi | Tidak | TERBLOKIR |
| `composer.json`, `composer.lock`, `installed.json` produksi | Tidak | TERBLOKIR |
| Versi PHP/database produksi | Tidak | TERBLOKIR |
| Source hash/versi deployment produksi | Tidak | TERBLOKIR |
| Route list produksi | Tidak | TERBLOKIR |
| Hasil query agregat integritas | Tidak | TERBLOKIR |

Schema tidak membuktikan source deployed, error runtime, status migration, atau isi data. Tidak ada koneksi Hostinger, Laragon, Midtrans, import SQL, migration, test produksi, atau operasi tulis dilakukan.

## 63. Analisis error log produksi

Tidak ada log produksi, sehingga waktu error pertama/terakhir, frekuensi, grouping exception/SQLSTATE, korelasi release, dan pembedaan error historis versus aktif tidak dapat dihitung. Semua kategori error yang diminta—database, table/column, FK, duplicate/NOT NULL, class/method/property, Livewire/Filament, route/auth/authorization, presensi/GPS, SK/PDF/ZIP, mutasi, pembayaran/tagihan, Excel/import, storage, session/cache, timeout, memory, dan lainnya—berstatus **TERBLOKIR**.

Tidak adanya log bukan bukti fungsi berjalan normal. Temuan `AUD5B1-001` sampai `AUD5B1-008` tetap merupakan temuan statis/schema, bukan hasil observasi produksi.

## 64. Validasi delapan temuan Tahap 5B-1

| ID | Bukti source dan schema | Kondisi pemicu/dampak | Status 5B-2 | Prioritas |
|---|---|---|---|---:|
| AUD5B1-001 | `MidtransPaymentService.php:58,74,82` memakai `snap_token`; schema `:762-779` tidak memuat kolom tersebut | Checkout dapat gagal jika source deployed dan jalur aktif | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P1 |
| AUD5B1-002 | Service/gateway/page memakai `midtrans_is_production`; `application_settings` schema `:48-63` tidak memuatnya | Mode gateway/settings dapat gagal jika fitur aktif | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P1 |
| AUD5B1-003 | `MidtransPaymentService.php:169` memakai key `midtrans_transaction_id`; `payment_transactions` schema `:861-880` tidak memuatnya | Sinkronisasi transaksi paid dapat gagal | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P1 |
| AUD5B1-004 | Callback `:169-178` tidak mengisi `legacy_payment_id`; schema `:866` mewajibkan `NOT NULL` | Insert transaksi baru dapat ditolak | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P1 |
| AUD5B1-005 | Model/page memakai `check_in_end`/`check_out_end`; `attendance_settings` schema `:163-184` tidak memuatnya | Penyimpanan/evaluasi batas waktu dapat gagal | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P1 |
| AUD5B1-006 | Migration `2026_10_27_140000_allow_foundation_sk_documents_without_template.php:10-17` membuat template nullable; schema `:625` masih `NOT NULL` | Upload tanpa template dapat ditolak | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P2 |
| AUD5B1-007 | `AttendanceDashboard.php:130-131` merujuk fallback `attendance_permissions`; tabel tidak ada pada 76 tabel produksi | Fallback legacy tidak tersedia; dampak bergantung guard/jalur baru | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P2 |
| AUD5B1-008 | `DecreeProposalApprovalService.php:62-73` membentuk atribut users legacy; schema `users` tidak memuatnya | Jalur tanpa guard dapat gagal/menyisakan atribut | POTENSI DEFECT PRODUKSI; runtime TERBLOKIR | P1 |

Tidak ada temuan yang dapat dinaikkan menjadi **DEFECT PRODUKSI TERVERIFIKASI** tanpa source deployment dan bukti error/runtime.

## 65. Midtrans dan pembayaran manual

Source lokal masih memanggil `MidtransPaymentService`, `MidtransGateway`, settings Midtrans, dan page konfigurasi. Tidak tersedia feature flag, konfigurasi production, route deployment, atau log untuk membuktikan apakah Midtrans sengaja dinonaktifkan, masih dikembangkan, atau aktif. Status fitur Midtrans: **MEMERLUKAN KONFIRMASI**. Tidak ada gateway yang diaktifkan.

Dampak terhadap pembayaran manual, pencatatan tagihan, rekap transaksi, dan laporan keuangan belum dapat dibuktikan. Temuan payment hanya menunjukkan kontrak source/schema yang berisiko jika jalurnya aktif; pembayaran manual tidak boleh dinyatakan rusak tanpa bukti runtime.

## 66. Presensi, SK, mutasi, dan integritas data

Tanpa log dan hasil query agregat, tidak dapat dibuktikan apakah kegagalan terjadi pada validasi, business logic, database, settings, frontend, identity, atau relasi sekolah. Secara statis, kolom batas waktu presensi tidak tampak, fallback `attendance_permissions` tidak tersedia, dan nullable dokumen SK berbeda dari migration repair.

Orphan, duplicate, soft-delete, status tidak valid, konflik `user_id`/`employee_id`/`school_id`, invoice tanpa transaksi, atau risiko cascade aktual tidak dapat disimpulkan dari schema-only. Seluruh validasi isi data berstatus **TERBLOKIR**.

Query agregat prioritas yang aman dijalankan manual oleh pemilik—tanpa nama, email, telepon, path, token, password, atau credential—adalah:

1. Hitung employee dengan `user_id` null/duplikat dan employee tanpa membership aktif.
2. Hitung employee/school/membership yang menunjuk parent hilang atau soft-deleted.
3. Hitung attendance record/event dengan user, employee, atau school tidak cocok.
4. Hitung invoice/payment berstatus tidak valid, payment tanpa invoice, invoice paid tanpa transaksi, dan referensi transaksi duplikat.
5. Hitung decree/mutation tanpa employee/school valid atau dengan status tidak dikenal.
6. Hitung parent yang memiliki child pada 38 relasi cascade, hanya sebagai agregat.

## 67. Migration dan dependency produksi

Validasi migration batch production TERBLOKIR karena tidak tersedia export/tabel riwayat migration. Schema menunjukkan bentuk artefak, bukan migration yang telah dijalankan. Validasi dependency TERBLOKIR karena tidak tersedia manifest produksi, PHP/database version, atau source hash deployment. File lokal tidak dianggap sebagai bukti production.

Migration yang perlu direkonsiliasi tanpa dieksekusi: `2026_10_28_060000_add_midtrans_checkout_settings.php`, tiga migration repair waktu presensi (`2026_10_26_000000`, `2026_10_26_100000`, `2026_10_26_120000`), dan `2026_10_27_140000_allow_foundation_sk_documents_without_template.php`.

## 68. Pemetaan fungsi terdampak

Inventaris sebelumnya berisi 38 resource, 25 halaman khusus, 114 page class, dan 194 action UI. Tanpa log production, tidak ada menu yang dapat dinyatakan lulus. Pemetaan statis utama:

| ID Fungsi | Modul/Menu | Bukti | Status | Prioritas | Defect |
|---|---|---|---|---:|---|
| FN-5B2-PAY-001 | Checkout/callback Midtrans | Service/model/migration/schema | MEMERLUKAN PENGUJIAN RUNTIME | P1 | AUD5B1-001..004 |
| FN-5B2-PAY-002 | Tagihan, pembayaran manual, rekap, laporan | Belum ada log/query | TERBLOKIR | P1 | AUD5B1-001..004 |
| FN-5B2-ATT-001 | Presensi masuk/pulang dan settings | Model/page/migration/schema | MEMERLUKAN PENGUJIAN RUNTIME | P1 | AUD5B1-005 |
| FN-5B2-ATT-002 | Izin/fallback presensi | Dashboard/schema | MEMERLUKAN KONFIRMASI JALUR | P2 | AUD5B1-007 |
| FN-5B2-SK-001 | Upload/penerbitan SK | Migration/schema | MEMERLUKAN PENGUJIAN RUNTIME | P2 | AUD5B1-006 |
| FN-5B2-SK-002 | Approval SK/pembuatan akun | Service/model/schema | MEMERLUKAN PENGUJIAN RUNTIME | P1 | AUD5B1-008 |
| FN-5B2-MUT-001 | Mutasi masuk/keluar | Tidak ada bukti production | TERBLOKIR | P2 | AUD3-004/AUD4-001 |

## 69. Defect register dan prioritas sementara

| ID | Status bukti | Prioritas | Akar yang didukung bukti | Verifikasi berikutnya |
|---|---|---:|---|---|
| AUD5B1-001..004 | Ketidaksesuaian statis; runtime production terbuka | P1 | Kontrak source/migration tidak sama dengan schema | Source hash, migration batch, log SQLSTATE, uji non-production |
| AUD5B1-005 | Ketidaksesuaian statis | P1 | Source memakai kolom waktu yang tidak tampak di schema | Schema runtime dan log presensi |
| AUD5B1-008 | Potensi defect | P1 | Service masih membentuk atribut users legacy | Jalur approval deployed dan error insert |
| AUD5B1-006 | Schema/migration drift | P2 | Nullable repair tidak tercermin pada schema | Migration batch dan uji upload terisolasi |
| AUD5B1-007 | Potensi fallback tidak tersedia | P2 | Tabel legacy tidak ada | Konfirmasi jalur baru dan log dashboard |
| AUD3-001/AUD4-001 | TERBLOKIR | P1 | Memerlukan agregat production | Query agregat anonim |
| AUD4-010 | TERBLOKIR | P1 | Memerlukan route/middleware/role production | Route list dan matriks role tersanitasi |

Tidak ada P0 yang dapat ditetapkan dari bukti tersedia. P1/P2 di atas adalah prioritas risiko statis, bukan frekuensi production.

## 70. Bukti yang masih diperlukan dan rencana Tahap 6

Diperlukan: log production tersanitasi; export tabel `migrations` berisi nama/batch; manifest dependency dan versi runtime; source hash/route list deployment; hasil query agregat anonim; serta konfirmasi status Midtrans. Jangan mengirim credential, token, session, password, data personal, atau payload sensitif.

Jika diinstruksikan setelah bukti tersedia, Tahap 6 dapat melakukan reproduksi terbatas pada environment non-production yang disamakan schema/dependency-nya, validasi route/middleware, serta pengujian presensi, SK, mutasi, tagihan, pembayaran manual, dan callback menggunakan fixture sintetis. Tidak ada pengujian production atau transaksi Midtrans.

## 71. Penutupan Tahap 5B-2

Tahap 5B-2 selesai dalam cakupan yang dapat dibuktikan. Investigasi error production, migration production, dependency production, integritas data, dan status runtime seluruh menu **TERBLOKIR** karena bukti belum tersedia. Temuan statis Tahap 5B-1 telah dihubungkan dengan source/schema tanpa dinaikkan menjadi defect production terverifikasi.

Hanya `AUDIT_SIDIKMA_2026.md` yang diperbarui. Tidak ada source code, database, konfigurasi, dependency, service, deployment, Git, log, SQL, migration, test production, koneksi Hostinger, Laragon, atau Midtrans yang dijalankan. Audit berhenti setelah Tahap 5B-2.

---

# TAHAP 6A — COMPREHENSIVE TEST COVERAGE AND REGRESSION AUDIT

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 72. Status dan metode

Status: **SELESAI UNTUK PEMERIKSAAN STATIS; EKSEKUSI TEST TERBLOKIR/DITUNDA**.

Pemeriksaan dilakukan dengan inventarisasi file, pencarian statis nama test/assertion/trait/dependency, pembacaan konfigurasi testing, dan pemetaan terhadap inventaris fungsi Tahap 3–4. Tidak ada PHPUnit, Pest, browser test, artisan command, migration, seeder, database aktual, service eksternal, email, notifikasi, storage production, atau Midtrans yang dijalankan. Tidak ada test file yang dibuat atau diubah.

## 73. Inventaris test aktual

| Jenis artefak | Jumlah/hasil | Catatan |
|---|---:|---|
| File `*Test.php` | 107 | 91 Feature, 11 Unit, 5 di subtree `Feature/FoundationSk` |
| Seluruh file PHP di `tests` | 111 | Termasuk `TestCase.php`, helper, dan file integrasi |
| Method `public function test_*` | 489 | Hitungan statis nama method, bukan test yang berhasil dijalankan |
| File dengan `RefreshDatabase`, `DatabaseMigrations`, atau `DatabaseTransactions` | 81 | Menunjukkan potensi operasi schema/data bila dieksekusi |
| File yang menggunakan Livewire atau komponen Livewire test | 56 | Tidak membuktikan interaksi browser penuh |
| File terkait database/schema/assert database/factory | 46 | Tidak membuktikan kecocokan schema production |
| File terkait external API, payment, mail/notification/queue, atau storage | 35 | Perlu isolasi sebelum eksekusi |
| File tanpa token assertion yang terdeteksi | 1 | `tests/Integration/FoundationSk/FoundationSkBatchConcurrencyTest.php`; perlu review manual, bukan otomatis dianggap tanpa verifikasi |
| Browser/JS helper | Ada | `tests/browser/*`, `tests/js/*`; tidak dihitung sebagai PHPUnit test |

Tidak ditemukan `Pest.php` atau `phpunit.xml.dist`. Tersedia `phpunit.xml` dan `.env.testing`.

## 74. Konfigurasi dan keamanan environment testing

Temuan statis:

- `phpunit.xml` menetapkan `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=database/testing-usulan-sk-v9.sqlite`, `SIDIKMA_DB_CONNECTION=sqlite`, dan database SIDIKMA yang sama.
- `.env.testing` menetapkan SQLite pada `storage/testing/employee-ui.sqlite` untuk koneksi utama dan SIDIKMA.
- `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, dan `MAIL_MAILER=array` mengurangi risiko external side effect, tetapi tidak menggantikan verifikasi runtime.
- `config/database.php` memiliki koneksi `mysql_sidikma` dan `sidikma_induk`; `sidikma_induk` fallback ke environment DB utama apabila variabel SIDIKMA tidak tersedia. Ini adalah risiko konfigurasi sekunder yang harus dibuktikan aman sebelum test dijalankan.
- `composer.json` script `test` menjalankan `config:clear` lalu `artisan test`; command tersebut tidak dijalankan karena dapat mengubah cache konfigurasi dan menyentuh database testing.
- Keberadaan SQLite tidak membuktikan schema testing sama dengan schema production. `RefreshDatabase`/migration trait berpotensi membuat atau mengubah database testing.

Status keamanan eksekusi pada repository/environment saat ini: **MEMERLUKAN VERIFIKASI TERISOLASI**. Tahap 6B tidak dijalankan.

## 75. Kualitas test dan risiko false positive/negative

Kekuatan statis yang terlihat:

- Ada test lintas modul untuk presensi, SK, employee, school, users, payment, authorization, import, export, dan foundation SK.
- Banyak test memeriksa assertion domain seperti `assertDatabaseHas`, `assertDatabaseMissing`, form error, policy/Gate, status workflow, dan hasil relasi.
- Terdapat test khusus payment lokal dan Midtrans, serta test schema migration recovery.

Kekurangan/risiko:

- File test tersedia bukan bukti test lulus; tidak ada eksekusi pada tahap ini.
- Test yang memakai `RefreshDatabase` atau schema migration dapat lulus terhadap schema hasil migration lokal tetapi gagal pada schema production yang berbeda, khususnya temuan `AUD5B1-001` sampai `AUD5B1-006`.
- Test SQLite tidak otomatis menangkap perbedaan MySQL/MariaDB, strict mode, tipe decimal/time, index, foreign key, engine, dan perilaku cascade production.
- Assertion HTTP/Livewire atau tampilan menu dapat lulus tanpa memverifikasi efek lintas modul, export file, persistence production-like, authorization lintas sekolah, atau rollback konsistensi.
- Test yang memakai mock/fake untuk payment, storage, queue, mail, notification, atau gateway dapat menyembunyikan kontrak runtime yang sebenarnya.
- Test tanpa assertion token terdeteksi pada `FoundationSkBatchConcurrencyTest`; perlu review isi dan tujuan sebelum menilai kualitasnya.
- Tidak ditemukan bukti statis bahwa seluruh 194 action UI memiliki test positif, test negatif, dan test authorization yang seimbang.

## 76. Coverage map terhadap fungsi aplikasi

Inventaris Tahap 3 berisi 38 resource, 25 halaman khusus, 114 page class resource, dan 194 action UI. Pemetaan lengkap satu-per-satu memerlukan pembacaan setiap action dan test terkait; hasil yang dapat dipastikan dari inventaris statis ini adalah:

| Kelompok fungsi | Test relevan terdeteksi | Status coverage | Risiko regression |
|---|---|---|---|
| Authentication, panel access, users, roles/permission | `SidikmaAuthenticationTest`, `PanelAccessTest`, `RolePermissionTest`, `UserManagementTest`, `UserResourceScaffoldTest`, `SecurityHardeningTest` | TERCAKUP SEBAGIAN; runtime belum diverifikasi | Tinggi pada identity/authorization |
| Users–employees–school/membership/assignment | Test model/resource/scope tersedia | TERCAKUP SEBAGIAN | Tinggi pada perubahan identity dan school scope |
| Presensi masuk/pulang, dashboard, report, export | `AttendanceIntegrationTest`, `AttendanceDashboardFeatureTest`, `AttendanceReportExportFeatureTest`, `AttendanceXlsxExportTest`, unit location tests | TERCAKUP SEBAGIAN | Tinggi; schema time-column drift belum dipastikan |
| GPS, akurasi, radius, fake GPS, selfie | Unit/location dan sebagian feature tersedia | TERCAKUP SEBAGIAN | Tinggi; browser/device behavior belum setara runtime |
| Izin/koreksi/jadwal Jumat dan lintas sekolah | Sebagian ditemukan dalam feature tests | MEMERLUKAN VERIFIKASI | Tinggi |
| SK proposal/submission/approval/correction/PDF/ZIP | Banyak feature/service tests FoundationSk dan Decree | TERCAKUP SEBAGIAN | Tinggi; schema production drift masih terbuka |
| Mutasi dan histori penugasan | `EmployeeMutationResourceTest`, assignment/relation tests | TERCAKUP SEBAGIAN | Tinggi; dampak presensi/SK/hak akses belum menyeluruh |
| Tagihan/invoice/payment manual | `BillingAccountIntegrationTest`, `InvoiceSchoolResourceTest`, `LocalPaymentPersistenceTest`, `PaymentPageTest`, finance report tests | TERCAKUP SEBAGIAN | Tinggi; integrasi schema production belum tercakup |
| Midtrans/callback/idempotency | `MidtransCheckoutTest`, `MidtransMigrationRecoveryTest`, unit gateway test | TERCAKUP SEBAGIAN; fitur aktif belum terkonfirmasi | Tinggi pada schema mismatch 5B-1 |
| Foundation, school, academic year, learning, complaint, correspondence, batik, treasury, student, secretariat | Resource/model tests tersebar | TERCAKUP SEBAGIAN | Sedang–tinggi, tergantung perubahan shared model/policy |
| Import/export umum | Importer/export tests dan helper Xlsx | TERCAKUP SEBAGIAN | Sedang; file/storage/large data belum runtime-tested |
| Seluruh 194 action UI | Tidak ada bukti satu-per-satu seluruh action memiliki test | TIDAK TERCAKUP MEMADAI | Tinggi |

Status coverage di atas bukan code coverage percentage dan tidak menyatakan LULUS.

## 77. Regression test matrix

| Komponen yang diubah | Modul terdampak | Fungsi wajib diuji | Test tersedia | Test belum tersedia | Kriteria kelulusan |
|---|---|---|---|---|---|
| User/Employee/School/Membership | identity, school scope, presensi, SK, mutasi, payment | relasi, policy, active/soft delete, lintas sekolah | Sebagian | orphan, multi-assignment, seluruh action | data relasi konsisten dan akses lintas sekolah ditolak |
| Database connection | semua modul | default, `sidikma_induk`, legacy fallback, transaction | Sebagian | production-like connection safety | tidak ada koneksi tak sengaja ke DB aktual |
| Global/school settings | presensi, payment, PDF, navigation | scope settings, fallback, cache | Sebagian | invalid/missing-column paths | settings tersimpan dan dibaca pada scope tepat |
| Authorization/middleware | semua menu | role, policy, direct URL, action authorization | Sebagian | negative matrix semua role/action | unauthorized request ditolak tanpa data leak |
| Presensi/shared service | mobile, dashboard, report, export | check-in/out, GPS, schedule, duplicate, identity | Sebagian | schema-compatible MySQL path | record/status/identity/report konsisten |
| SK/decree service | proposal, approval, PDF, ZIP, archive | state transition, numbering, storage, permissions | Sebagian | end-to-end cross module | status, file, audit, dan relasi konsisten |
| Mutasi | employee, school, presensi, SK, access | inbound/outbound, history, effective date | Sebagian | cross-module after mutation | scope dan histori berubah sesuai aturan |
| Payment/invoice | billing, manual payment, reports, Midtrans boundary | amount/status/idempotency/reconciliation | Sebagian | production schema contract | tidak ada duplicate/partial inconsistency |
| Route/migration/dependency | semua modul terkait | route resolution, schema contract, autoload/API | Terbatas | deployment parity | source/schema/dependency versions compatible |

## 78. Skenario manual seluruh menu sebelum perbaikan

Setiap resource/page/action perlu minimal satu skenario positif, satu skenario validasi gagal, satu skenario authorization, dan bila relevan satu skenario lintas sekolah. Kelompok manual wajib: login/logout/reset; users/roles; foundation/school/academic year; employee/assignment/membership; presensi/settings/GPS/izin/koreksi/report/export; SK proposal/submission/approval/correction/numbering/PDF/ZIP/archive; mutasi; invoice/payment/manual reconciliation/report; foundation programs/board/reports; import/export; notification/audit; complaint/correspondence; learning; student; batik; treasury; secretariat; global search dan navigation.

Skenario ini adalah rencana, bukan hasil pengujian. Tidak ada menu yang dinyatakan lulus.

## 79. Hubungan dengan defect register

- `AUD5B1-001..004`: test Midtrans/payment yang tersedia mungkin hanya menguji kontrak lokal/fake; wajib ditambah parity test terhadap schema production-like sebelum perubahan.
- `AUD5B1-005`: test presensi yang memakai SQLite/migration lokal belum membuktikan schema production memiliki kolom waktu.
- `AUD5B1-006`: Foundation SK tests tersedia, tetapi nullable `sk_template_id` harus diuji terhadap schema yang benar-benar digunakan.
- `AUD5B1-007`: fallback legacy perlu test eksplisit ketika tabel tidak ada dan jalur `attendance_leave_requests` digunakan.
- `AUD5B1-008`: approval/identity tests perlu memeriksa insert terhadap users schema normalized, bukan hanya factory/schema testing lokal.
- `AUD4-010`: policy tests ada, tetapi coverage action UI dan direct URL seluruh role belum terbukti lengkap.

## 80. Rencana aman Tahap 6B

Tahap 6B hanya boleh dimulai setelah ada salinan project terpisah, database SQLite/MySQL khusus test yang dapat dihapus, data sintetis, storage sementara, queue/mail/notification fakes, external HTTP blocked, Midtrans disabled, dan verifikasi bahwa seluruh koneksi database menunjuk ke environment tersebut. Jalankan subset bertahap: unit murni; feature identity/policy; schema-compatible integration; presensi; SK/mutasi; payment manual; lalu browser smoke. Simpan hanya agregat hasil dan exception tersanitasi.

## 81. Risiko memperbaiki tanpa regression testing

Perubahan pada User/Employee, connection, settings, middleware, migration, payment, atau shared service berisiko memperbaiki satu menu tetapi merusak school scope, presensi, SK, mutasi, invoice, report, atau authorization. Risiko terbesar berasal dari schema drift, dua koneksi database, fallback legacy, cascade relation, dan test environment SQLite yang tidak identik dengan production. Tidak ada bukti kuantitatif yang sah untuk menyatakan persentase kesehatan aplikasi.

## 82. Penutupan Tahap 6A

Tahap 6A selesai untuk inventarisasi dan audit keselamatan test secara statis. Terdapat 107 file `*Test.php`, 489 method `test_*`, dan coverage lintas modul yang umumnya **TERCAKUP SEBAGIAN**, bukan memadai penuh. Eksekusi test ditunda karena aturan melarang perubahan/akses database aktual dan belum ada environment terisolasi yang diverifikasi.

Hanya `AUDIT_SIDIKMA_2026.md` yang diperbarui. Tidak ada source code, test file, database, konfigurasi, dependency, vendor, Git, service, deployment, email, notifikasi, external API, atau payment gateway yang diubah/dijalankan. Tahap 6B tidak dijalankan. Audit berhenti setelah Tahap 6A.

---

# TAHAP 6B — ISOLATED FUNCTIONAL TEST EXECUTION AND REGRESSION DIAGNOSTIC

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 83. Safety gate

Keputusan: **BLOCKED — NOT SAFE TO RUN**.

Alasan:

1. Sandbox terpisah yang diwajibkan (`C:\SIDIKMA_AUDIT_PRIVATE\testing-sandbox`) tidak tersedia.
2. Dua file SQLite berada di project asli: `database/testing-usulan-sk-v9.sqlite` dan `storage/testing/employee-ui.sqlite`. Isolasi, isi, dan status penggunaannya tidak dapat diasumsikan aman tanpa pemeriksaan/otorisasi tambahan.
3. Project asli memiliki `.env`; file tersebut tidak dibaca atau ditampilkan untuk mencegah paparan rahasia.
4. Tidak ada bukti bahwa seluruh model, queue, observer, service provider, dynamic connection, dan secondary connection akan selalu menunjuk ke database sandbox.
5. `RefreshDatabase`, `DatabaseMigrations`, dan trait database lain terdeteksi pada 81 file test; menjalankannya pada database yang belum terbukti terisolasi berisiko mengubah database aktual.
6. Pemilik aplikasi melarang perubahan database aktual, konfigurasi project asli, dependency, dan layanan eksternal.

Dengan safety gate gagal, tidak ada test yang dijalankan. Tidak dibuat salinan project, tidak dibuat database sandbox, dan tidak ada file di luar laporan yang dibuat atau diubah.

## 84. Konfigurasi yang dapat diverifikasi secara statis

| Item | Hasil | Status |
|---|---|---|
| Project asli | `C:\laragon\www\yayasan-app` | Tidak diubah |
| Sandbox | Tidak ada | BLOCKED |
| Test file `*Test.php` | 107 | Inventaris statis |
| Method `test_*` | 489 | Bukan jumlah case yang dijalankan |
| Test PHP di `tests` | 111 | Inventaris statis |
| PHP/Laravel/Filament/Livewire aktual runtime | Tidak dijalankan | BLOCKED |
| Database testing terisolasi | Tidak terbukti | BLOCKED |
| Default test connection | SQLite menurut `phpunit.xml` | Belum dieksekusi |
| Secondary `sidikma_induk`/legacy connection | Ada di config | Belum dibuktikan aman |
| Queue/cache/session/mail | Diarahkan ke sync/array pada config test | Belum dieksekusi |
| External API/payment | Tidak diblokir/diuji melalui sandbox | BLOCKED |
| Source/dependency baseline | Tidak diubah | Dipertahankan |

## 85. Hasil pengujian aktual

| Statistik | Hasil aktual |
|---|---:|
| Test case terdeteksi dari runner | Tidak diperoleh; runner tidak dijalankan |
| Test case dijalankan | 0 |
| PASS | 0 |
| FAIL | 0 |
| ERROR | 0 |
| SKIPPED | 0 |
| BLOCKED | Seluruh test yang membutuhkan eksekusi |
| Assertion terhitung dari runner | Tidak tersedia |
| Durasi | Tidak tersedia |
| Modul dengan kegagalan terbanyak | Tidak dapat ditentukan |

Angka 489 sebelumnya adalah jumlah method yang cocok dengan pola `test_*`, bukan jumlah test case aktual dan bukan hasil PASS/FAIL.

## 86. Dampak terhadap audit fungsi dan regression

Tidak ada fungsi yang dapat diberi status `PASS DALAM SANDBOX`, `FAIL DALAM SANDBOX`, atau `ERROR ENVIRONMENT TESTING`. Seluruh fungsi yang membutuhkan eksekusi tetap `TERBLOKIR`, `TERCAKUP SEBAGIAN`, `MEMERLUKAN PENGUJIAN BROWSER`, atau `MEMERLUKAN VALIDASI PRODUKSI` sesuai hasil Tahap 6A.

Kelompok yang wajib diuji setelah sandbox aman:

- identity users/employees, membership, assignment, school scope, role/permission, soft delete/restore;
- presensi masuk/pulang, duplicate, GPS/accuracy/radius, schedule, Jumat, izin, koreksi, report/export;
- SK proposal/submission/approval/rejection/correction, numbering, PDF, ZIP, storage, archive/restore;
- mutasi masuk/keluar, school change, employment history, dampak ke presensi/SK/access;
- invoice, pembayaran manual, status, partial/full payment, duplicate, reconciliation, report/export;
- Midtrans hanya sebagai mock/fake boundary dan tidak diaktifkan;
- seluruh action UI yang belum memiliki test langsung serta browser behavior.

## 87. Validasi schema dan regression

Perbandingan schema production dengan test database tidak dilakukan karena database testing aman belum tersedia. Oleh sebab itu hasil SQLite lokal tidak boleh dipakai untuk membantah atau membuktikan `AUD5B1-001` sampai `AUD5B1-008`. Secara khusus, test lokal berpotensi PASS walaupun production gagal pada kolom Midtrans, kolom waktu presensi, nullable dokumen SK, atau constraint MySQL/MariaDB.

Tidak ada regression failure baru yang dapat ditetapkan. Defect register Tahap 5B-1 dan 5B-2 dipertahankan sebagai temuan statis/potensi defect; tidak ada defect sandbox atau defect production baru.

## 88. Rencana persiapan aman sebelum eksekusi

1. Buat salinan project terpisah di luar repository asli tanpa `.env`, credential, cache, upload, dan database aktual.
2. Verifikasi bahwa tidak ada symbolic link/junction ke project asli atau lokasi data pribadi.
3. Buat database khusus test dengan data sintetis dan storage sementara.
4. Paksa seluruh koneksi termasuk `sidikma_induk` dan legacy ke database sandbox atau blokir koneksi tersebut.
5. Gunakan APP_KEY khusus test, fake mail/notification/queue/storage, dan mock payment.
6. Blokir network eksternal dan verifikasi konfigurasi sebelum migration/seed sandbox.
7. Catat hash source/dependency baseline tanpa menyinkronkan atau mengubah dependency.
8. Jalankan unit test murni terlebih dahulu, kemudian kelompok feature secara bertahap; simpan output tersanitasi.

Langkah-langkah tersebut belum dilakukan pada tahap ini.

## 89. Penutupan Tahap 6B

Tahap 6B **TERBLOKIR sebelum eksekusi** karena environment testing terisolasi belum tersedia dan keamanan database testing tidak dapat dibuktikan. Tidak ada test yang dijalankan, sehingga tidak ada PASS, FAIL, ERROR, SKIPPED, assertion runner, durasi, atau defect runtime yang boleh dilaporkan.

Hanya `AUDIT_SIDIKMA_2026.md` yang diperbarui. Project asli, test, database, `.env`, konfigurasi, dependency, vendor, Git, service, deployment, email, notifikasi, external API, dan payment gateway tidak diubah atau dijalankan. Audit berhenti setelah Tahap 6B.

---

# TAHAP 7 — MASTER ROOT CAUSE ANALYSIS SIDIKMA 26 (SIDAMAR)

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## 90. Ringkasan eksekutif

Kesimpulan utama audit bukan bahwa setiap menu rusak secara terpisah. Bukti source, migration, schema production, konfigurasi, route, dan test menunjukkan beberapa akar masalah bersama yang memiliki blast radius lintas modul:

1. **Kontrak schema–migration–source tidak terkendali secara tunggal.** Sebanyak 137 migration, 39 migration repair/legacy-like, guard kolom, fallback, dan schema production yang berbeda dari beberapa kontrak source memungkinkan satu jalur memakai struktur baru sementara jalur lain masih mengharapkan struktur lama.
2. **Identitas terpecah antara akun login, pegawai, membership, penugasan, dan sekolah.** `users`, `employees`, `memberships`, `employee_assignments`, `schools`, dan `foundations` memiliki peran berbeda, tetapi banyak alur membawa `user_id`, `employee_id`, dan `school_id` sekaligus serta masih memiliki fallback legacy.
3. **Koneksi database dan sumber data tidak memiliki boundary yang cukup tegas.** `sidikma_induk`, `mysql_sidikma`, default connection, dynamic selection, dan fallback environment membuat hasil query bergantung pada connection path yang dipilih.
4. **Aturan bisnis tersebar di service, page, policy, controller, model, fallback, dan settings.** Perubahan satu komponen shared dapat mengubah presensi, SK, mutasi, payment, laporan, dan authorization sekaligus.
5. **Payment memiliki jalur manual, local callback, safe callback, dan Midtrans dengan kontrak berbeda.** Ini menjelaskan mengapa hotfix pada satu callback berpotensi tidak menyentuh endpoint yang benar; schema production juga tidak selaras dengan kontrak Midtrans lokal.
6. **Regression safety belum memadai.** 107 file test dan 489 method test tersedia, tetapi 0 test dijalankan; 194 action UI belum dapat dibuktikan melalui runtime, role matrix, atau schema production-like.
7. **Observabilitas dan error handling tidak cukup untuk membedakan akar masalah dari gejala.** Beberapa jalur menangkap `Throwable` dan menampilkan pesan generik; error production juga belum tersedia.

Dengan bukti saat ini, SIDIKMA paling layak **diperbaiki bertahap dengan refactoring terbatas pada boundary inti**, bukan langsung dibangun ulang. Rebuild total baru layak dipertimbangkan apabila source deployment, data integrity, migration history, dan biaya pemulihan membuktikan kontrak inti tidak dapat distabilkan.

Tidak ada root cause yang dinyatakan sebagai root cause production terverifikasi. Label yang digunakan adalah verifikasi statis, hipotesis berbasis bukti, atau memerlukan validasi runtime/production.

## 91. Konsolidasi kondisi aplikasi

Angka berikut diverifikasi terhadap laporan aktual dan diperlakukan sebagai inventaris, bukan jumlah menu unik atau code coverage:

| Artefak | Jumlah | Makna |
|---|---:|---|
| Resource Filament | 38 | Resource/admin surface |
| Halaman khusus | 25 | Admin, app, auth, dan endpoint terkait |
| Page class resource | 114 | Submenu/page implementation |
| Action UI | 194 | Deklarasi `Action::make`, bukan seluruh tombol visual |
| Migration lokal | 137 | Sumber schema evolution lokal |
| Tabel schema production | 76 | Schema-only export |
| Foreign key | 126 | Struktur relasi production |
| `ON DELETE CASCADE` | 38 | Risiko struktural child deletion |
| File `*Test.php` | 107 | Test inventory |
| Method `test_*` | 489 | Method statis; tidak dijalankan |
| File database/testing trait | 81 | Berisiko menyentuh database bila dieksekusi |
| Test dijalankan | 0 | Tahap 6B blocked |

`AUD-005` route collision dan `AUD3-005` split payment callback merupakan defect statis source. `AUD5B1-001` sampai `AUD5B1-008` merupakan ketidaksesuaian schema/source atau potensi defect yang belum menjadi defect production terverifikasi. Seluruh status runtime tetap terbatas oleh Tahap 5B-2 dan 6B.

## 92. Rantai sebab-akibat utama

### 92.1 Schema drift → query/insert gagal → menu tampak tidak berfungsi

Migration repair tidak otomatis berarti telah dijalankan production. Schema production menunjukkan beberapa kontrak berbeda dari source lokal: `snap_token`, `midtrans_is_production`, `midtrans_transaction_id`, `legacy_payment_id` nullable, `check_in_end`, `check_out_end`, dan nullable `sk_template_id`. Bila source yang memakai kolom tersebut deployed pada schema yang diberikan, kegagalan dapat muncul pada query, insert, update, atau pembacaan setting. Tanpa log/source hash, mekanisme ini adalah risiko statis kuat, bukan bukti error production.

### 92.2 Identity duality → scope/relasi berbeda → data tidak muncul atau salah konteks

User login bukan selalu employee; employee dapat memiliki school/foundation; membership dan assignment menentukan konteks; attendance, SK, mutation, dan payment dapat memakai kombinasi ID berbeda. Jika satu jalur mengambil `auth()->id()` dan jalur lain employee/school assignment tanpa contract yang sama, hasil list, policy, report, dan transaksi dapat berbeda. Data production belum tersedia untuk membuktikan orphan atau salah mapping.

### 92.3 Connection selection → sumber data berbeda → perubahan satu menu tidak terlihat di menu lain

Model/service dengan connection khusus `sidikma_induk`, legacy `mysql_sidikma`, atau default/fallback dapat membaca database yang berbeda. Perubahan pada connection config atau fallback dapat memperbaiki satu page tetapi membuat mobile, import, SK, mutation, atau report memakai sumber lain. Ini adalah root cause konfigurasi yang perlu validasi production, bukan bukti bahwa dua database aktif di production.

### 92.4 Shared settings/provider/policy → blast radius besar

Settings aplikasi/sekolah, panel provider, policy, middleware, storage, geofence, dan payment service dipakai banyak halaman. Perubahan nama kolom, precedence global–school, panel visibility, atau policy registration dapat mempengaruhi menu lain tanpa perubahan pada menu tersebut.

### 92.5 Payment callback bercabang → status invoice/transaksi tidak konsisten

Create/show local payment, callback local, safe callback, dan Midtrans memiliki service/route berbeda. Jika aturan nominal, idempotency, signature, atau status transition tidak identik, satu endpoint dapat menulis state yang tidak dipahami endpoint lain. Schema payment production menambah risiko karena kontrak kolom Midtrans tidak cocok dengan source lokal.

### 92.6 Test environment berbeda → false confidence → regresi berulang

Test SQLite dengan migration lokal dapat lulus walaupun production schema MySQL/MariaDB berbeda pada `NOT NULL`, index, FK, cascade, JSON, time, decimal, collation, atau connection. Karena test tidak dijalankan dan environment terisolasi belum tersedia, belum ada baseline untuk memilih perbaikan paling aman.

## 93. Root cause register

| Root Cause ID | Nama | Gejala | Penyebab langsung/mendasar | Defect terkait dan bukti | Modul terdampak | Severity/confidence/status |
|---|---|---|---|---|---|---|
| RCA-001 | Schema–migration–source drift | Column/table not found, insert ditolak, menu blank atau status tidak berubah | Evolution schema tersebar pada 137 migration, repair/legacy layer, dan guard yang tidak memiliki satu contract production | `AUD-003`, `AUD2-005/006`, `AUD5B1-001..006`; schema production `:48-63,163-184,622-637,762-880`; 137 migration | Presensi, SK, payment, reports, employee | P1; confidence tinggi secara statis, production memerlukan validasi |
| RCA-002 | Identity contract terfragmentasi | Data user/employee/school tidak konsisten, scope atau report berbeda | `users`, `employees`, `memberships`, assignments, school, foundation digunakan bersama dengan IDs/fallback berbeda | `AUD3-001`, `AUD4-001`; `User.php:101`, `Employee.php:116,124`, form employee/user, schema users/employees/memberships | Auth, employee, presensi, SK, mutasi, payment, report | P1; confidence tinggi source, data production belum terbukti |
| RCA-003 | Database connection boundary ambigu | Data menu berbeda antar jalur, perubahan tidak terlihat, legacy data muncul kembali | `sidikma_induk`, `mysql_sidikma`, default dan fallback env/dynamic selection | `AUD2-003`, `AUD4-003`; `config/database.php`, `Employee.php:46`, `DecreeProposal.php` connection | Semua modul yang memakai model/service khusus | P1; confidence tinggi source, production config blocked |
| RCA-004 | Legacy compatibility aktif di core workflow | Hasil berbeda tergantung tabel/kolom legacy, fallback tidak tersedia | Legacy snapshot, guards, `attendance_permissions`, legacy user columns dan repair migrations masuk ke alur baru | `AUD3-002/003/004`, `AUD4-004`, `AUD5B1-007/008`; `AttendanceDashboard.php:130-131`, approval service | Presensi, SK, mutasi, identity, payment | P1; confidence tinggi source, active path blocked |
| RCA-005 | Payment state machine dan callback terduplikasi | Callback salah sasaran, invoice/transaksi tidak sinkron, hotfix tidak efektif | LocalPaymentController/Service dan SafeLocal variants terpisah; Midtrans boundary berbeda | `AUD-006`, `AUD3-005`, `AUD4-007`, `AUD5B1-001..004`; `routes/web.php:66-68`, payment services | Payment, billing, finance reports, audit | P1; confidence tinggi statis, runtime blocked |
| RCA-006 | Shared settings/provider terlalu terdistribusi | Perubahan setting/panel mempengaruhi banyak menu, precedence tidak jelas | Global/school settings, Filament providers, policies, storage, geofence, payment config dipakai lintas modul | `AUD3-006`, `AUD4-009`; `AttendanceSettings.php:194-260`, `ApplicationSettings.php`, providers | Presensi, payment, SK, navigation, auth | P1; confidence tinggi source |
| RCA-007 | School-scope dan authorization tersebar | User dapat melihat/menjalankan scope yang tidak diharapkan; menu hidden berbeda dari backend | Policy, Gate, panel visibility, query scopes, membership/assignment tidak satu boundary | `AUD4-002`, `AUD4-010`; 35 policy dan resource/page checks | Semua modul school-scoped, download, approval | P1; confidence sedang–tinggi, runtime blocked |
| RCA-008 | Dependency/deployment parity tidak terjamin | API/class/method berbeda, route/menu error setelah deploy | Local `composer.lock` dan vendor mismatch; production manifest/source hash tidak tersedia | `AUD-002`, `AUD2-004`, `AUD2A-001`; composer/vendor evidence Tahap 1–2 | Semua framework/Filament/Livewire/PDF/Excel | P1 local, production confidence rendah |
| RCA-009 | Regression safety dan observability kurang | Perbaikan satu menu memunculkan kerusakan lain; root cause sulit dibedakan | 0 test runtime, 194 action belum role-tested, exception generik, no production logs | `AUD3-007/008`, Tahap 6A/6B; 107 test files/489 methods, 0 executed | Semua modul | P1 proses; confidence tinggi |
| RCA-010 | Transaction/file/external side effect tidak atomik lintas boundary | DB berubah tetapi file/status/notification tidak sejalan | Workflow memakai DB transaction bersama storage/PDF/ZIP/external gateway/multi-connection | `AUD4-006`, transaction/file analysis Tahap 4; SK/payment/storage services | SK, documents, payment, complaint, imports | P2; confidence sedang, perlu failure injection |
| RCA-011 | Route shadowing dan endpoint contract ganda | Tombol/URL mengarah handler berbeda atau endpoint tidak sesuai | URI/name/method duplicate dan endpoint legacy berdampingan | `AUD-005`, route audit Tahap 1/4; `routes/web.php:42-60,119-125` | Learning/download, payment, external endpoints | P2; confidence tinggi statis |
| RCA-012 | Repository/deployment traceability lemah | Sulit mengetahui source yang sedang diperbaiki/deploy; rollback tidak deterministik | Archive/snapshot/artifact tercampur, history commit kurang traceable | `AUD-008`, `AUD-013`; Git/artifact audit Tahap 1/4 | Semua modul dan operasional | P2/P3; confidence tinggi lokal |

### Faktor pendukung, bukan root cause terpisah

Kepadatan code/Pint, query dashboard yang banyak, cache/session berbeda, fallback error generic, local artifact, dan kurangnya browser test memperbesar dampak RCA-001 sampai RCA-009. Faktor ini tidak boleh diperbaiki satu per satu tanpa kontrak inti.

## 94. Analisis identity dan rancangan Single Source of Truth

Tabel `users` dan `employees` tidak harus digabungkan atau dihapus. Pemisahan yang sehat adalah:

| Entitas | Sumber kebenaran yang disarankan | Kunci dan tanggung jawab |
|---|---|---|
| Account/login | `users` | credential, email/phone login, active status, role/permission |
| Person/employee | `employees` | employee code, NIK/NIP/NUPTK, employment status, profile pegawai, `user_id` opsional/unik sesuai aturan |
| Membership organisasi | `memberships` | hubungan user/foundation/school dan periode/status |
| Penugasan | `employee_assignments` | penempatan employee pada school/role/periode |
| Sekolah | `schools` | identitas dan scope sekolah |
| Yayasan | `foundations` | organisasi induk |
| Riwayat | assignments/mutations/history | perubahan sekolah/status efektif, bukan overwrite identitas login |

Contract yang perlu ditetapkan sebelum perbaikan: kapan `user_id` wajib; bagaimana employee tanpa akun diakses; bagaimana akun tanpa employee diperlakukan; school aktif versus school assignment; effective date mutation; role versus membership; dan sumber `school_id` untuk attendance/SK/payment. Sampai contract itu disepakati, perbaikan lokal berisiko membuat satu modul benar dan modul lain berbeda.

## 95. Analisis backend, frontend, routing, dan dependency

### Backend

Source menunjukkan 62 model, 20 controller, 32 service, 35 policy, middleware security/redirect, dan banyak Filament page/resource. Risiko utama bukan ketiadaan kelas, melainkan aturan yang terduplikasi pada service/policy/page dan connection/fallback berbeda. Bukti konkretnya adalah payment service split, SK service family, attendance fallback, dan schema guards. `Throwable` catch pada `InteractsWithMidtransCheckout.php:18-23`, `DecreeProposalEditService.php:83-97`, `DecreeProposalApprovalService.php:128-130`, dan `UsersTable.php:62-88` dapat mengubah error teknis menjadi pesan umum; ini bukan bukti pesan sukses palsu tanpa runtime, tetapi mengurangi diagnosability.

### Frontend/Filament/Livewire

Deklarasi action dan form tersedia, tetapi static presence tidak membuktikan backend action, policy, persistence, modal, upload, or response. Risiko tertinggi ada pada action yang memanggil shared service/settings, field yang mengikuti schema repair, tab yang bergantung status workflow, dan button download yang memakai route/storage authorization. Status UI aktual tidak dapat dinyatakan gagal tanpa browser/runtime. Rujukan utama: `app/Filament/App/Pages/MyAttendance.php`, `app/Filament/Admin/Pages/AttendanceSettings.php`, `app/Filament/Resources/DecreeProposals`, `app/Filament/Resources/EmployeeMutations`, payment pages/resources, dan download controllers.

### Routing

`AUD-005` adalah defect statis route collision; route registration lokal pernah berhasil, tetapi endpoint yang benar saat deployment belum diverifikasi. `AUD3-005` menunjukkan payment endpoint create/callback menggunakan handler/service berbeda. Perbaikan route harus didahului route snapshot dan contract test, bukan perubahan pada satu URI secara terisolasi.

### Dependency

Mismatch Laravel lock/vendor lokal (`AUD-002`, `AUD2-004`) membuat perilaku framework lokal tidak dapat dipakai sebagai proxy production. Laravel, Filament, Livewire, mPDF/Dompdf, Excel/helper, Spatie, dan Midtrans harus dipetakan terhadap artifact deployment sebelum root cause dependency production ditetapkan. Tidak ada dependency yang diubah.

## 96. Status seluruh modul dan fungsi

Tabel berikut menjadikan seluruh kelompok modul/resource yang diinventarisasi memiliki status jelas. Nama resource dikelompokkan agar tidak menyamakan 38 resource, 25 page, 114 page class, dan 194 action sebagai 194 menu unik.

| Modul/menu dan resource terkait | Akar dominan | Fungsi berisiko | Status verifikasi | Prioritas |
|---|---|---|---|---:|
| Dashboard/admin/app | RCA-003, RCA-006, RCA-007, RCA-009 | count/list/widget, scope, navigation | BELUM TERVERIFIKASI runtime | P1 |
| Authentication, Users, Roles, Permissions | RCA-002, RCA-007, RCA-008 | login, reset, CRUD user, role, direct URL | BELUM TERVERIFIKASI runtime | P1 |
| Foundations, Foundation Annual Reports, Foundation Board, Foundation Work Programs | RCA-002, RCA-007, RCA-010 | CRUD foundation, report, board, program, approval | BELUM TERVERIFIKASI runtime | P1/P2 |
| Schools, School Profiles, School Heads, School Origins | RCA-002, RCA-007, RCA-003 | school scope, profile, head, origin | BELUM TERVERIFIKASI runtime | P1 |
| Academic Years, Student Enrollments, Educator Recaps | RCA-001, RCA-007 | academic period, enrollment, recap | BELUM TERVERIFIKASI runtime | P2 |
| Employees, Employee Positions, Employee Assignments, Employee Activity Requests | RCA-002, RCA-003, RCA-004 | employee CRUD, account linkage, position, assignment, activity | BELUM TERVERIFIKASI runtime | P1 |
| Memberships and school authorization | RCA-002, RCA-007 | membership status/date, accessible schools | BELUM TERVERIFIKASI runtime | P1 |
| Attendance Dashboard, My Attendance, Attendance Settings, Leave, Recap, Reports/Exports | RCA-001, RCA-002, RCA-003, RCA-004, RCA-006 | check-in/out, GPS, schedule, Friday, leave, report/export | BELUM TERVERIFIKASI runtime; schema risk statis | P1 |
| Decree Proposals, Decree Submissions, Correction Requests, Approval Requests | RCA-001, RCA-002, RCA-004, RCA-006 | submit, review, approve/reject, correction/status | BELUM TERVERIFIKASI runtime | P1 |
| Foundation SK Documents/Templates/Number Settings and SK Yayasan | RCA-001, RCA-002, RCA-010 | upload, numbering, PDF/ZIP, archive/restore | BELUM TERVERIFIKASI runtime; nullable drift statis | P1/P2 |
| Employee Mutations | RCA-001, RCA-002, RCA-003, RCA-004 | incoming/outgoing, school change, history | BELUM TERVERIFIKASI runtime | P1 |
| Billings, Arrears, Invoice Schools, Payment Types, Payment Page | RCA-001, RCA-005, RCA-006 | invoice, arrears, nominal, manual payment, status | BELUM TERVERIFIKASI runtime; payment schema risk | P1 |
| Local payment and Midtrans endpoint | RCA-005, RCA-008 | create, callback, idempotency, notification | BELUM TERVERIFIKASI runtime; Midtrans status unknown | P1 |
| Payment Transactions, Treasury, Financial Reports | RCA-001, RCA-005, RCA-010 | reconciliation, reports, export, treasury | BELUM TERVERIFIKASI runtime | P1/P2 |
| Documents, learning, correspondence, complaints, attachment/download | RCA-007, RCA-010, RCA-011 | private file access, MIME/path, downloads | BELUM TERVERIFIKASI runtime | P1/P2 |
| Imports/exports, employee importer, XLSX/PDF/ZIP | RCA-001, RCA-008, RCA-010 | validation, large files, persistence, output | BELUM TERVERIFIKASI runtime | P2 |
| Batik Products/Orders | RCA-002, RCA-007, RCA-010 | catalog, order, foundation scope, image | BELUM TERVERIFIKASI runtime | P2 |
| Learning Modules, Sipinter Updates, Proposal Requests | RCA-007, RCA-011 | content, updates, request workflow | BELUM TERVERIFIKASI runtime | P2 |
| Secretariat Agendas, Complaints, Correspondence Requests | RCA-007, RCA-010 | role scope, attachment, workflow | BELUM TERVERIFIKASI runtime | P2 |
| Application/Institution/Attendance/Payment Settings | RCA-001, RCA-003, RCA-006 | global/school precedence, credentials fields, runtime flags | BELUM TERVERIFIKASI runtime | P1 |
| Notifications, Activity/Audit Logs, Global Search, navigation | RCA-006, RCA-007, RCA-009 | visibility, actor, target, query scope | BELUM TERVERIFIKASI runtime | P2 |

Seluruh 194 action UI tetap berstatus minimal **BELUM TERVERIFIKASI**; action yang berada pada kelompok di atas mewarisi risiko root cause terkait. Tidak ada action yang dinyatakan normal hanya karena class atau test file tersedia.

## 97. Matriks fungsi/menu bermasalah dan belum terverifikasi

Matriks berikut adalah pemetaan operasional seluruh 15 kelompok fungsi pada inventaris Tahap 3. Ini sengaja tidak mengarang 194 nama tombol yang tidak tersedia sebagai daftar semantik terpisah; setiap action `Action::make` harus di-resolve ke file/page saat remediation.

| No | Modul | Menu/submenu | Nama fungsi | Permasalahan/penyebab | Root Cause | Defect | Lokasi bukti | Prioritas | Status |
|---:|---|---|---|---|---|---|---|---:|---|
| 1 | Auth | Login/reset | login, reset, panel access | DB/connection, dependency, policy belum runtime | RCA-002/003/007/008 | AUD2A-001/AUD4-010 | `IntegratedLogin.php`, auth pages, policies | P1 | BELUM TERVERIFIKASI |
| 2 | Dashboard | Admin/app dashboard | widget, counts, lists | multi-query, scope, settings, DB | RCA-003/006/007/009 | AUD-010/AUD4-002 | dashboard pages | P1 | BELUM TERVERIFIKASI |
| 3 | User | Users/roles | CRUD, role, status | dual identity/legacy fields/authorization | RCA-002/007 | AUD3-001/AUD5B1-008 | Users resource, User.php | P1 | BELUM TERVERIFIKASI |
| 4 | Organization | Foundation/school | CRUD/profile/head/origin | scope/FK/connection | RCA-002/003/007 | AUD4-001/002/003 | organization resources | P1 | BELUM TERVERIFIKASI |
| 5 | Employee | Employee/position | CRUD/account/import | user linkage, legacy columns, source connection | RCA-002/003/004 | AUD3-001/AUD4-001 | Employees resource/forms | P1 | BELUM TERVERIFIKASI |
| 6 | Assignment | Assignment/membership | placement/scope/status | competing identity/school source | RCA-002/007 | AUD4-001/002 | assignment/membership models | P1 | BELUM TERVERIFIKASI |
| 7 | Presensi | My Attendance | check-in/out/GPS/selfie | missing time columns, identity, fallback | RCA-001/002/004/006 | AUD3-002/AUD5B1-005/007 | `MyAttendance.php`, AttendanceSetting | P1 | BELUM TERVERIFIKASI |
| 8 | Presensi | Dashboard/leave/report | leave, recap, export | legacy table path, scope, report relation | RCA-001/004/007 | AUD3-002/AUD5B1-007 | AttendanceDashboard/Report | P1 | BELUM TERVERIFIKASI |
| 9 | SK | Proposal/submission | create/review/approval/rejection | multiple status services, legacy snapshot | RCA-002/004/006 | AUD3-003/AUD5B1-008 | decree services/resources | P1 | BELUM TERVERIFIKASI |
| 10 | SK | Document/template | upload/generate/PDF/ZIP | nullable drift, storage atomicity | RCA-001/010 | AUD5B1-006 | `foundation_sk_documents`, SK services | P1/P2 | BELUM TERVERIFIKASI |
| 11 | Mutasi | Employee mutations | incoming/outgoing/school change | repair migration, effective relation | RCA-001/002/003/004 | AUD3-004 | mutation resource/migration | P1 | BELUM TERVERIFIKASI |
| 12 | Billing | Billings/arrears/invoices | create, amount, due/status | payment state and schema contract | RCA-001/005 | AUD-006/AUD5B1-004 | payment resources/services | P1 | BELUM TERVERIFIKASI |
| 13 | Payment | Local/manual | checkout/callback/history | duplicate service/callback | RCA-005 | AUD3-005/AUD4-007 | routes/payment services | P1 | BELUM TERVERIFIKASI |
| 14 | Payment | Midtrans | token/status/notification | missing production columns/settings | RCA-001/005/008 | AUD5B1-001..004 | Midtrans service/schema | P1 | BELUM TERVERIFIKASI |
| 15 | Finance | Treasury/reports | reconciliation/export | invoice/transaction relation and scope | RCA-001/005/007 | AUD4-007 | finance resources | P1/P2 | BELUM TERVERIFIKASI |
| 16 | Documents | Downloads/attachments | private file/PDF/ZIP | route/storage/auth atomicity | RCA-007/010/011 | AUD4-006/AUD-005 | controllers/storage | P1/P2 | BELUM TERVERIFIKASI |
| 17 | Import/export | Employee/XLSX/PDF | import, export, template | DB/schema/large file/permission | RCA-001/008/010 | AUD2-005/AUD3-008 | importer/export classes | P2 | BELUM TERVERIFIKASI |
| 18 | Foundation | reports/program/board | CRUD and approval | organization scope/transaction | RCA-002/007/010 | AUD4-001/002 | foundation resources | P2 | BELUM TERVERIFIKASI |
| 19 | School support | academic/student/recap | period/enrollment/recap | FK/status/scope | RCA-001/007 | AUD3-008 | related resources | P2 | BELUM TERVERIFIKASI |
| 20 | Content | learning/Sipinter/proposals | content/update/request | route collision/scope | RCA-007/011 | AUD-005 | resources/controllers | P2 | BELUM TERVERIFIKASI |
| 21 | Operations | complaints/correspondence/secretariat | request, attachment, agenda | auth/storage/workflow | RCA-007/010 | AUD4-006/010 | resources/controllers | P2 | BELUM TERVERIFIKASI |
| 22 | Batik | products/orders | catalog/order/image | foundation scope/storage | RCA-007/010 | no runtime evidence | batik resources | P2 | BELUM TERVERIFIKASI |
| 23 | Settings | application/institution | global config/profile | shared precedence/schema | RCA-001/003/006 | AUD3-006/AUD5B1-002 | settings pages/schema | P1 | BELUM TERVERIFIKASI |
| 24 | Audit | activity/audit/approval | actor/log/status | DB, authorization, generic errors | RCA-006/007/009 | AUD4-010 | audit/approval resources | P2 | BELUM TERVERIFIKASI |
| 25 | Navigation | search/sidebar/panels | menu visibility/action route | provider/policy/route | RCA-006/007/011 | AUD-005/AUD4-009 | panel providers/navigation | P2 | BELUM TERVERIFIKASI |

Matriks ini mencakup seluruh kelompok menu dan resource yang terinventarisasi; 194 action UI adalah unit implementasi yang harus diturunkan dari baris menu terkait saat perbaikan. Status tidak boleh dibaca sebagai bukti bahwa setiap action gagal.

## 98. Diagram sebab-akibat dan dependency map

```mermaid
flowchart LR
  RCA1[RCA-001 Schema/migration drift] --> C1[Missing/required columns and repair order]
  RCA2[RCA-002 Identity fragmentation] --> C2[User/employee/school scope contract]
  RCA3[RCA-003 Connection boundary] --> C3[Default/legacy/sidikma_induk selection]
  RCA4[RCA-004 Legacy paths] --> C4[Fallbacks and snapshots]
  RCA5[RCA-005 Payment duplication] --> C5[Local/manual/Midtrans callbacks]
  RCA6[RCA-006 Shared settings/providers] --> C6[Panels, settings, services]
  RCA7[RCA-007 Distributed authorization] --> C7[Policy/action/download scope]
  RCA8[RCA-008 Dependency parity] --> C8[Framework/API behavior]
  RCA9[RCA-009 Regression gap] --> C9[No runtime baseline]
  C1 --> D1[Presensi/SK/payment query or persistence risk]
  C2 --> D2[Wrong identity/school/status risk]
  C3 --> D3[Different data source/result]
  C4 --> D4[Inconsistent legacy/new behavior]
  C5 --> D5[Invoice/transaction state risk]
  C6 --> D6[Cross-module configuration regression]
  C7 --> D7[Unauthorized/hidden/incorrect action]
  C8 --> D8[Local/deployed behavior mismatch]
  C9 --> D9[Repeated regression after hotfix]
  D1 --> M1[Presensi, SK, mutation, payment, reports]
  D2 --> M2[Login, employee, school, attendance, SK]
  D3 --> M3[Dashboard, import, SK, mutation]
  D4 --> M4[Presensi, SK, payment, mutation]
  D5 --> M5[Billing and finance reports]
  D6 --> M6[All shared settings/panels]
  D7 --> M7[All protected menus/downloads]
  D8 --> M8[All deployment-sensitive modules]
  D9 --> M9[All modules changed by hotfix]
```

Hubungan RCA-001, RCA-002, RCA-003, RCA-005, dan RCA-009 didukung kuat oleh source/schema/inventory. Hubungan terhadap gejala pengguna production masih hipotesis sampai log, source deployment, dan runtime tersedia.

Dependency map prioritas sebelum perbaikan:

```mermaid
flowchart TD
  Contract[Identity + schema + connection contract] --> Auth[Auth/roles/policies]
  Contract --> Employee[Employee/assignment/membership]
  Employee --> Attendance[Attendance/GPS/leave/report]
  Employee --> SK[SK/proposal/document/PDF]
  Employee --> Mutation[Mutation/history/school change]
  Contract --> Payment[Invoice/manual payment/transaction]
  Payment --> Finance[Reconciliation/reports/export]
  Settings[Global/school settings] --> Attendance
  Settings --> Payment
  Settings --> Panels[Filament panels/navigation]
  Panels --> Auth
  Storage[Private storage/file atomicity] --> SK
  Storage --> Documents[Complaint/attendance/downloads]
  TestGate[Isolated test + MySQL parity] --> Contract
  TestGate --> Attendance
  TestGate --> SK
  TestGate --> Mutation
  TestGate --> Payment
```

## 99. Komponen paling berisiko

1. Schema/migration contract dan migration repair ordering.
2. `User`–`Employee`–`Membership`–`Assignment` identity/scope contract.
3. Database connection selection, terutama `sidikma_induk` dan legacy fallback.
4. Payment callback/service/state machine.
5. Attendance settings/model/service/fallback.
6. SK approval/status/document storage service family.
7. Shared panel providers, settings, middleware, and policies.
8. Dependency/deployment artifact parity.
9. Test and observability baseline.

## 100. Master Recovery Roadmap

Roadmap ini adalah rencana, bukan tindakan yang dilakukan dalam audit.

| Task ID | Root cause/defect | Tujuan dan scope | Prasyarat | Risiko/backup/rollback | Pengujian wajib dan acceptance criteria |
|---|---|---|---|---|---|
| REC-01 | RCA-009, AUD2A-001 | Bekukan baseline source/deployment/schema/migration/log dan tetapkan change control | Bukti production tersanitasi | Backup artifact dan report; rollback via release artifact | Semua artifact memiliki hash/versi dan owner approval |
| REC-02 | RCA-003 | Tetapkan connection contract; petakan setiap model/service ke DB | Source hash, runtime config tanpa secret, schema | Snapshot config; rollback config release | Tidak ada test query yang keluar sandbox; semua path terdeteksi |
| REC-03 | RCA-002/RCA-007 | Tetapkan identity/school scope contract dan role matrix | Aggregate integrity, business decision | Backup data mapping; reversible mapping | User/employee/membership/assignment consistency dan deny-by-default |
| REC-04 | RCA-001 | Buat schema contract matrix dan migration reconciliation; jangan langsung execute | Migration batch production + schema | Full DB backup/restore plan; migration rollback plan | Fresh/upgrade disposable DB cocok dengan schema target |
| REC-05 | RCA-006/RCA-007 | Sentralisasi precedence settings dan authorization boundary secara terbatas | Contract identity/connection | Feature flag/reversible service boundary | Global/school settings, direct URL, action, download, role matrix |
| REC-06 | RCA-004 | Isolasi legacy adapter dari core path; pertahankan read-only compatibility hingga tervalidasi | Data inventory dan active path evidence | Preserve snapshot/adapter; rollback feature flag | New path dan legacy fixture menghasilkan contract sama |
| REC-07 | RCA-005 | Jadikan satu canonical payment state machine; manual payment diprioritaskan, Midtrans tetap disabled | Business rules, invoice/payment data aggregate | Reconciliation backup; replay/idempotency plan | Manual create/status/reconciliation/duplicate/cancel tests |
| REC-08 | RCA-001/RCA-006 | Selaraskan attendance settings/schema dan perjelas global-school precedence | Schema target and rules | Backup settings; versioned settings rollback | check-in/out, GPS, Friday, leave, report/export, identity |
| REC-09 | RCA-002/RCA-004 | Stabilkan SK/mutation workflow dan document storage boundary | Identity/schema contract | Preserve documents and statuses; reversible state migration | approval/rejection/correction/number/PDF/ZIP/mutation cross-module |
| REC-10 | RCA-008/RCA-011 | Rekonsiliasi dependency artifact dan route contract | Production manifest/source hash | Release artifact rollback | route collision eliminated in target artifact; dependency API checks |
| REC-11 | RCA-009/RCA-010 | Bangun isolated regression gate dan observability | Dedicated sandbox, synthetic fixtures, external blocked | Disposable DB/storage; test artifact retention | Unit → feature → integration → browser smoke; no external side effect |
| REC-12 | RCA-012 | Bersihkan proses release/traceability setelah stabil | Approved release workflow | Keep immutable audit/archive | commit/tag/build/source/schema traceable and rollbackable |

Urutan dependency yang disarankan: REC-01 → REC-02 → REC-03 → REC-04 → REC-05/06 → REC-07/08/09 → REC-10 → REC-11 → REC-12. Paket dapat dipecah menjadi release kecil; jangan menggabungkan identity, schema, payment, dan UI hotfix tanpa gate.

## 101. Prioritas perbaikan

- **P0:** Tidak ada P0 production terverifikasi. Cascade FK adalah risiko struktural, bukan bukti kehilangan data.
- **P1:** Schema contract/drift; identity/school scope; connection boundary; payment state/callback; attendance time/settings; authorization; dependency/deployment parity; regression gate.
- **P2:** Legacy adapter isolation; SK/document atomicity; route collision cleanup; import/export and report hardening; observability/error taxonomy.
- **P3:** Formatting/Pint, Git traceability, artifact hygiene, query performance, and maintainability setelah P1/P2 stabil.

Prioritas P1 tidak berarti semua fungsi production sedang gagal; itu menunjukkan risiko dampak dan blast radius berdasarkan bukti statis.

## 102. Protokol perbaikan untuk AI Agent

1. Baca laporan dan defect/root-cause IDs sebelum menyentuh source.
2. Tetapkan satu task REC kecil dengan scope file dan acceptance criteria.
3. Jangan mengubah schema, identity, connection, payment, atau policy tanpa impact matrix.
4. Buat/ubah test hanya di salinan repository dan database disposable yang terbukti terisolasi.
5. Catat baseline sebelum perubahan; jangan menimpa `.env`, credential, upload, atau database aktual.
6. Jalankan test bertahap dan simpan output tersanitasi; 0 test runtime saat ini tidak boleh diganti dengan asumsi.
7. Review migration dengan backup/rollback plan; tidak boleh menjalankan destructive change langsung ke production.
8. Verifikasi role × school × record × action, bukan hanya menu visibility.
9. Untuk payment, prioritaskan manual payment; Midtrans tetap disabled sampai owner mengaktifkan dengan release terpisah.
10. Setelah setiap paket, lakukan regression pada identity, attendance, SK, mutation, payment, reports, download, dan authorization.
11. Hentikan perubahan jika source/schema/dependency production tidak sama dengan asumsi task.
12. Update defect register dan audit log sebelum melanjutkan paket berikutnya.

## 103. Evaluasi kelayakan SIDIKMA

| Opsi | Kesesuaian bukti | Risiko | Kesimpulan |
|---|---|---|---|
| A. Perbaikan bertahap | Paling sesuai karena sistem memiliki banyak modul aktif, model/service/resource dan sebagian test | Memerlukan disiplin contract/regression; data legacy harus dijaga | **Rekomendasi utama** |
| B. Refactoring terbatas komponen inti | Perlu untuk identity, connection, schema contract, payment state, settings, authorization | Risiko menengah–tinggi bila boundary belum disepakati | **Dilakukan sebagai paket A setelah baseline** |
| C. Rebuild menyeluruh | Belum didukung bukti; akan memindahkan risiko data/migrasi dan menunda operasi | Risiko biaya, kehilangan behavior, migration, dan business rule tinggi | **Tidak direkomendasikan sekarang** |

Rekomendasi: pilih **A dengan B terbatas**. Stabilkan boundary dan kontrak inti terlebih dahulu, pertahankan tabel users/employees terpisah, prioritaskan pembayaran manual dan presensi/identity, kemudian workflow SK/mutasi, reports, dan modul pendukung. Rebuild ulang hanya dipertimbangkan setelah audit production/data dan spike migrasi membuktikan sistem tidak dapat distabilkan.

## 104. Keterbatasan dan kesimpulan Tahap 7

Pertanyaan pemilik dapat dijawab secara evidence-based sebagai berikut:

- Banyak menu berisiko tidak berfungsi karena contract schema/connection/identity/authorization dan shared service tersebar, bukan karena satu tombol saja.
- Data dapat tidak muncul atau tidak konsisten ketika query berjalan pada identity, school scope, connection, atau legacy path yang berbeda.
- Perbaikan satu menu dapat merusak menu lain karena model, settings, provider, policy, migration, payment service, dan connection digunakan lintas modul tanpa regression baseline.
- Database/schema adalah sumber risiko paling konkret pada Tahap 5B-1; backend boundary, identity, payment, shared settings, dependency parity, dan testing adalah faktor penguat.
- Tidak ada defect production yang boleh dinyatakan terverifikasi tanpa log, source deployment, migration history, dependency manifest, runtime, dan data aggregate production.

Tahap 5B-2 selesai sebagian; Tahap 6B terblokir sebelum eksekusi; pemilik memutuskan tidak melanjutkan pengujian pada audit ini; test dijalankan **0**; log dan runtime production masih belum tersedia. Tidak ada source code, database, configuration, dependency, vendor, Git, service, deployment, test, sandbox, atau Midtrans yang diubah/dijalankan. Audit berhenti setelah analisis akar permasalahan Tahap 7.

---

# MASTER SYSTEM RECOVERY — REC-01 BASELINE DAN SOURCE INTEGRITY CHECK

Tanggal pekerjaan: 13 Desember 2026 (Asia/Jakarta)

## Status pekerjaan

| Item | Status | Bukti |
|---|---|---|
| Recovery Task | `REC-01` | Baseline source/dependency/schema lokal dibuat/dicatat |
| Root Cause terkait | `RCA-009`, `RCA-012`, `AUD2A-001` | Traceability dan baseline deployment |
| Defect yang ditangani | Belum memperbaiki defect fungsional | Tidak ada source defect syntax/character terbukti |
| Git HEAD | `283e8adf898d0b758f22b4708915318a04f982a9` | Branch `main` |
| Git status awal/akhir | Bersih selain `AUDIT_SIDIKMA_2026.md` untracked | Tidak ada perubahan source pengguna |
| Backup baseline | Tersedia di `C:\SIDIKMA_AUDIT_PRIVATE\baseline` | Arsip source HEAD dan manifest metadata |
| Database production | Tidak disalin/diakses | Hanya hash schema-only yang dicatat |
| Source code | Tidak diubah | Tidak ada syntax/logic modification |
| Konfigurasi/`.env` | Tidak diubah/dibaca untuk isi | Nama file saja diperiksa |
| Dependency/vendor | Tidak diubah | Hash manifest dicatat |
| Deployment | Tidak dilakukan | Tidak ada service/network/payment dijalankan |

## Manifest hash baseline

| Artefak | SHA-256 |
|---|---|
| `composer.json` | `EDF0756B23A54B3B4CAA56A9727F3A94E4BC0B7CBA838EE87C89D0C417FB0331` |
| `composer.lock` | `E1B24E0AAF62C14BEF0FC1D2ED8C95732567852A3E4ECB5832F1BB7F093E8D5F` |
| `vendor/composer/installed.json` | `38064723D31F1708F1D3E3F43774E6369BFCB62D47BDE2CED1C0F5BC31E983F1` |
| `SIDIKMA_PRODUCTION_SCHEMA.sql` | `D1CB21D21669BB2633213F3A18F8A77D8E96E8F15476A7E3A4CBD9FFBF8587C4` |
| `source-head.zip` | `2C1D000073D01E91C062EDD110AD34E3B2FE138A02D0C6C365605124FB5BED1B` |

Arsip `source-head.zip` dibuat dari Git HEAD untuk baseline non-rahasia. File production `.env`, database aktual, storage pengguna, upload, vendor, session, credential, token, dan API key tidak menjadi bagian baseline. Manifest berada di `C:\SIDIKMA_AUDIT_PRIVATE\baseline\metadata\baseline-manifest.json`.

## AGENTS.md dan aturan permanen

`AGENTS.md` telah diperbarui dengan protokol Recovery Task ID/Root Cause ID/Defect ID, standar encoding dan quote, pemeriksaan Unicode/escaping, syntax lint, analisis dampak, serta larangan mengklaim fungsi berhasil tanpa bukti. Perubahan ini adalah perubahan dokumentasi instruksi, bukan perubahan aplikasi.

## Source code character integrity

Pemeriksaan byte/code point dilakukan pada 698 file relevan di `app`, `routes`, `config`, `database`, dan `tests`, dengan vendor, node_modules, cache, storage pengguna, database aktual, dan credential tidak menjadi target.

| Pemeriksaan | Hasil |
|---|---:|
| File diperiksa | 698 |
| UTF-8 BOM | 0 ditemukan |
| Zero-width/control character berbahaya | 0 ditemukan |
| Bidi control/homoglyph yang terdeteksi oleh pola pemeriksaan | 0 |
| Replace-all atau normalisasi massal | Tidak dilakukan |
| Unicode sah pada isi domain/dokumen | Tidak diubah |

Hasil 0 berarti tidak ada karakter berbahaya yang terdeteksi oleh pemeriksaan statis yang dijalankan; bukan bukti seluruh business logic benar.

## Syntax integrity

PHP lint dijalankan secara statis terhadap 698 file PHP pada `app`, `routes`, `config`, `database`, dan `tests`. Lint tidak melakukan bootstrap Laravel, tidak membuka koneksi database, tidak menjalankan migration, dan tidak mengirim request eksternal.

| Pemeriksaan | Hasil |
|---|---:|
| File PHP dilint | 698 |
| Syntax error | 0 |
| File diubah karena lint | 0 |
| Automated test | 0 |
| Functional/regression test | 0 |

Tidak ada syntax error atau karakter rusak yang terbukti sehingga tidak ada alasan aman untuk melakukan perubahan source pada task ini. PHP lint PASS bukan bukti fungsi aplikasi PASS.

## Keputusan recovery berikutnya

`REC-01` selesai pada tingkat baseline dan verifikasi integritas source. `REC-02` — database connection boundary — adalah task berikutnya secara roadmap, tetapi **BELUM DAPAT DIMULAI** karena memerlukan source hash deployment, konfigurasi runtime yang disanitasi, dan konfirmasi connection production. `REC-02` berisiko tinggi dan tidak boleh ditebak dari `.env` lokal atau langsung diubah.

Status Recovery Task:

- `REC-01`: **SELESAI TERVERIFIKASI** untuk baseline lokal dan static source integrity.
- `REC-02` sampai `REC-12`: **BELUM DIKERJAKAN**.
- Defect fungsional yang memerlukan schema/runtime: **MENUNGGU VALIDASI RUNTIME**.
- Migration/schema/payment/authorization/dependency change: **TIDAK DILAKUKAN**.

## Rollback dan dampak

Tidak ada perubahan source, database, konfigurasi, dependency, vendor, service, deployment, atau Git yang perlu di-rollback. Perubahan dokumentasi hanya pada `AGENTS.md` dan `AUDIT_SIDIKMA_2026.md`; baseline eksternal berada di direktori privat yang ditentukan. Jika dokumentasi perlu dibatalkan, gunakan salinan baseline dokumentasi/patch secara manual setelah persetujuan; jangan menimpa perubahan pengguna.

## Keterbatasan dan rekomendasi pemilik

Baseline lokal tidak membuktikan source production sama. Sebelum REC-02, pemilik perlu menyediakan source hash deployment, daftar connection runtime tanpa secret, migration batch production, dan keputusan apakah `sidikma_induk` memang database terpisah. Setelah bukti itu tersedia, rencana perubahan harus diajukan dan disetujui sebelum source/config/database disentuh.

---

# REC-02 — DATABASE CONNECTION BOUNDARY INVESTIGATION

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## Status REC-02

Status: **SELESAI SEBAGIAN — MENUNGGU VALIDASI PRODUCTION DAN KONFIRMASI KONTRAK KONEKSI**.

REC-02 tidak melakukan perubahan source/config/database. Tidak ada koneksi database yang dibuka, tidak ada query, migration, seeder, transaction runtime, service, atau deployment yang dijalankan.

## 1. Perlindungan working tree

Selain baseline Git HEAD, perubahan lokal yang belum di-commit juga dicadangkan secara non-rahasia:

| Artefak | Lokasi backup | Keterangan |
|---|---|---|
| `AGENTS.md` | `C:\SIDIKMA_AUDIT_PRIVATE\baseline\working-tree-20261213\AGENTS.md` | Aturan recovery, tanpa credential |
| `AUDIT_SIDIKMA_2026.md` | `C:\SIDIKMA_AUDIT_PRIVATE\baseline\working-tree-20261213\AUDIT_SIDIKMA_2026.md` | Laporan audit |
| Diff `AGENTS.md` | `C:\SIDIKMA_AUDIT_PRIVATE\baseline\working-tree-20261213\AGENTS.diff` | Perubahan dokumentasi instruksi |

Git status tetap menunjukkan `AGENTS.md` modified dan `AUDIT_SIDIKMA_2026.md` untracked; tidak ada source code lain yang berubah. Isi `.env`, database aktual, storage pengguna, session, credential, token, API key, dan upload tidak disalin.

## 2. Pemetaan connection lokal

| Connection | Definisi | Penggunaan terdeteksi | Risiko/status |
|---|---|---|---|
| `default`/`DB_CONNECTION` | Connection utama environment | Banyak `DB::transaction`, service, resource, dan model tanpa connection tetap | Target production belum terbukti |
| `sidikma_induk` | Driver/host/database mengikuti `SIDIKMA_DB_*` lalu fallback ke `DB_*` | Model School, Employee, EmployeePosition, DecreeProposal, dan attendance; beberapa service/page | Boundary ambigu jika variabel SIDIKMA tidak eksplisit |
| `mysql_sidikma` | Legacy MySQL memakai `SIDIKMA_OLD_DB_*` lalu fallback ke `DB_*` | Import/migration/legacy commands | Seharusnya source legacy; tidak boleh dipakai alur normal tanpa kontrak |
| `pgsql` | Connection migration/target lama yang dirujuk command | Command migration/import tertentu | Tidak boleh diasumsikan production target |
| Activity log connection | `config('activitylog.database_connection')` | Migration activity log dan guard create employee | Perlu disamakan dengan domain write bila audit harus atomik |

Bukti utama: `config/database.php:117-162`; `app/Models/School.php:36`, `Employee.php:46`, `EmployeePosition.php:24`, `DecreeProposal.php:35`, `AttendanceSetting.php:40`, `AttendanceRecord.php:35`, `AttendanceLeaveRequest.php:25`, `AttendanceEvent.php:8`.

## 3. Temuan REC-02

### REC02-001 / AUD4-003 — Proposal memakai connection tidak konsisten antar-service

- `DecreeProposal` menetapkan `protected $connection = 'sidikma_induk'` pada `app/Models/DecreeProposal.php:35`.
- `DecreeProposalEditService` memakai transaction dan query lock `sidikma_induk` pada `app/Services/DecreeProposalEditService.php:20-22`.
- `CreateDecreeProposal` memakai `DB::connection('sidikma_induk')->transaction` pada `app/Filament/Resources/DecreeProposals/Pages/CreateDecreeProposal.php:36`.
- `DecreeProposalStatusService` memilih `config('database.default')` dan `DecreeProposal::on($connection)` pada `app/Services/DecreeProposalStatusService.php:26-28`.
- `DecreeProposalRejectionService` dan `DecreeProposalApprovalService` juga memilih default pada `:17-19` dan `:34-36`.

**Mekanisme risiko:** proposal dapat dibaca, dikunci, atau diubah pada database berbeda menurut action. Jika `default` dan `sidikma_induk` berbeda, pengguna dapat melihat data pada satu path tetapi status/approval berjalan pada path lain; transaction lock tidak melindungi database yang berbeda. Ini adalah **defect statis terverifikasi**, tetapi dampak production dan koneksi bisnis yang benar memerlukan source hash/config production.

- Modul: SK proposal, approval, rejection, status, employee linkage, audit.
- Prioritas: P1.
- Kategori: A — defect lokal terbukti; B/C/D — solusi belum aman tanpa bukti kontrak production.
- Perbaikan: **tidak dilakukan** karena memilih `default` atau `sidikma_induk` dapat sama-sama salah tanpa keputusan owner dan bukti runtime.

### REC02-002 / RCA-003 — Fallback `sidikma_induk` ke DB utama menyamarkan boundary

`config/database.php:134-162` membuat `sidikma_induk` fallback ke `DB_*` bila `SIDIKMA_*` tidak tersedia. Komentar konfigurasi menyatakan fallback dimaksudkan untuk lokal/test, tetapi source model inti secara permanen memakai connection tersebut. Tanpa verifikasi environment, fallback dapat berarti shared database yang disengaja atau mengarahkan modul ke database yang tidak dimaksud.

- Status: **MEMERLUKAN BUKTI KONFIGURASI PRODUCTION**.
- Prioritas: P1.
- Tidak ada perubahan konfigurasi dilakukan.

### REC02-003 / RCA-003 — Koneksi legacy digunakan oleh command migrasi/import

`mysql_sidikma` dipakai oleh command `MigrateSidikma*` untuk membaca legacy; beberapa command menulis target ke `pgsql` atau `sidikma_induk`. Ini konsisten dengan fungsi migrasi, tetapi parameter target dan fallback perlu diperlakukan sebagai boundary berisiko tinggi. Command tersebut tidak dijalankan.

- Bukti: `MigrateSidikmaUsers.php:69,91,746-752`, `MigrateSidikmaSchools.php:66-67,164-172`, `MigrateSidikmaEmployees.php:65-66,182-223`, `MigrateSidikmaFinance.php:82-84,377-378`, `MigrateSidikmaWorkflows.php:47,103-104`, dan `MigrateSidikmaRemainingData.php:32,43`.
- Status: **MEMERLUKAN VALIDASI PRODUCTION/OPERASIONAL**.
- Prioritas: P1; tidak ada perubahan.

### REC02-004 / RCA-003 — Transaction tidak selalu mengikuti connection model secara eksplisit

Sebagian alur menggunakan `DB::transaction()` default, sementara model tertentu menetapkan `sidikma_induk`; sebagian lain menggunakan `DB::connection(...)->transaction()` dan `Model::on(...)`. Contoh review: `DecreeProposalStatusService.php:26-28`, `DecreeProposalRejectionService.php:17-19`, `DecreeProposalApprovalService.php:34-36`, `DecreeProposalEditService.php:20-22`, `FoundationSkDocumentService.php:13`, dan `FoundationSkDocumentWriterImplementation.php:4`.

Ini belum membuktikan rollback salah pada runtime karena beberapa model mungkin sengaja berada pada default yang sama secara konfigurasi. Namun, jika connection berbeda, database transaction tidak menjamin atomicity lintas connection; filesystem/storage juga tidak otomatis rollback. Prioritas P1/P2, status **MEMERLUKAN VALIDASI RUNTIME**.

### REC02-005 / RCA-002/RCA-003 — Employee create memiliki guard, tetapi tidak membuktikan seluruh alur konsisten

`CreateEmployee.php:82-135` memilih default connection, memeriksa kesamaan default dan `sidikma_induk`, lalu menetapkan connection yang sama pada User, Employee, Membership, dan EmployeeAssignment. Guard pada `:341-365` adalah kontrol positif untuk create. Namun, edit, approval SK, import, attendance, dan command migrasi memiliki pemilihan connection berbeda. Guard ini tidak dapat digeneralisasikan sebagai jaminan seluruh aplikasi.

- Status: kontrol lokal terdeteksi; cakupan lintas modul belum terbukti.
- Prioritas: P1.
- Tidak diubah karena perubahan shared connection dapat mempengaruhi identity, school, presensi, SK, mutasi, payment, dan report.

## 4. Klasifikasi pekerjaan

### A. Defect lokal terbukti dan aman diperbaiki

Tidak ada perubahan source yang memenuhi seluruh syarat aman pada sesi ini. `REC02-001` terbukti sebagai inconsistency statis, tetapi pilihan koneksi canonical memerlukan bukti production dan keputusan bisnis; karena itu tidak memenuhi syarat aman tanpa asumsi.

### B. Memerlukan bukti konfigurasi production

- Connection `default` aktual production dan driver/database name yang disanitasi.
- Keberadaan (bukan nilai) variabel `SIDIKMA_DB_*`, `SIDIKMA_OLD_DB_*`, dan `DB_*` yang relevan.
- `activitylog.database_connection` production.
- Apakah `sidikma_induk` sengaja database terpisah atau alias ke database utama.

### C. Memerlukan bukti source deployment

- Source hash deployment untuk memastikan model/service connection path sama dengan lokal.
- Route/controller/service yang aktif pada production.
- Dependency/runtime manifest production.

### D. Perubahan berisiko tinggi dan memerlukan persetujuan owner

- Mengubah `$connection` pada model.
- Mengganti `DB::transaction()` menjadi connection eksplisit secara massal.
- Mengubah fallback `sidikma_induk`/legacy.
- Memindahkan data atau menjalankan migration untuk menyatukan connection.
- Menghapus connection legacy.
- Mengubah policy, identity, atau transaction boundary lintas modul.

## 5. Dampak modul dan perlindungan

| Modul | Risiko connection ambiguity | Status |
|---|---|---|
| Login/users/employees | Account dan employee dapat ditulis pada connection berbeda | Belum terverifikasi |
| School/membership/assignment | Scope sekolah dan relasi user/employee dapat berbeda | Belum terverifikasi |
| Presensi | Record/event/settings/report dapat membaca sumber berbeda | Belum terverifikasi |
| SK | Proposal create/edit/status/approval dapat tidak memakai database yang sama | Potensi kuat, runtime belum |
| Mutasi | Employee/school history dapat berbeda dengan master employee | Belum terverifikasi |
| Payment manual/tagihan | Invoice/transaction/report dapat memiliki sumber berbeda | Belum terverifikasi |
| Export/laporan | Query report dapat membaca connection berbeda dari write path | Belum terverifikasi |
| Authorization | Policy scope dapat memakai model/connection berbeda | Belum terverifikasi |
| Audit log | Log dapat berada pada connection berbeda dari data domain | Memerlukan config/runtime |

## 6. Bukti production yang diperlukan

Pemilik/operator Hostinger cukup memberikan artefak tersanitasi berikut, bukan `.env` penuh dan bukan credential:

1. `REC02-production-connection-summary.txt`: nama connection, driver, host anonim, port, database name disamarkan, dan apakah `sidikma_induk` sama atau terpisah dari default. Jangan sertakan username/password/token.
2. `REC02-production-runtime-versions.txt`: PHP, Laravel, database engine/version, Filament/Livewire/dependency utama.
3. `REC02-production-source-hash.txt`: commit/tag/hash source yang benar-benar deployed.
4. `REC02-production-migrations.txt`: daftar `migration,batch` dari tabel `migrations`, tanpa data bisnis.
5. `REC02-production-route-list.txt`: route name, method, URI, middleware, action/class; hapus query token dan parameter pribadi.
6. Log tersanitasi bila tersedia: timestamp, exception class, SQLSTATE, table/column, file/baris; hapus query value, email, phone, credential, token, session, dan payload personal.

Pengambilan dilakukan pemilik melalui Hostinger/phpMyAdmin/File Manager. Jangan mengirim password, API key, cookie, private key, atau seluruh `.env`.

### Prosedur pengambilan bukti yang disarankan

SSH read-only, dijalankan oleh pemilik di root deployment dan hasilnya disanitasi sebelum dibagikan:

```text
php artisan about --only=environment
php artisan route:list --json
git rev-parse HEAD
php -r "echo PHP_VERSION, PHP_EOL;"
```

Untuk connection summary, pemilik dapat membuat artefak yang hanya memuat `connection name`, `driver`, label anonim `DATABASE-A`/`DATABASE-B`, dan boolean apakah `default` sama dengan `sidikma_induk`. Nilai host, port, nama database, username, password, dan seluruh nilai environment harus dihapus atau diganti label sebelum dikirim. Jika config cache aktif, hasil konfigurasi efektif harus diambil dari runtime/config cache, bukan hanya membaca `.env`.

Jika SSH tidak tersedia:

1. File Manager: gunakan file diagnostik sementara yang hanya mencetak metadata aman seperti nama connection, driver, label database anonim, dan status config cache; hapus file diagnostik setelah pemilik menyimpan hasilnya. Jangan mengunggah `.env` atau source dump.
2. phpMyAdmin: ambil hanya daftar `migration,batch` dari tabel `migrations` dan, bila diperlukan, metadata struktur koneksi yang telah dianonimkan. Jangan melakukan import/export data bisnis dan jangan menyertakan row pengguna, pegawai, email, nomor telepon, token, atau credential.
3. Hostinger panel: gunakan informasi versi PHP/database dan status deployment/config cache yang tersedia di panel, lalu tulis ke artefak yang sama.

Tidak ada perintah Hostinger yang dijalankan oleh audit ini. Bukti production tetap membutuhkan tindakan pemilik/operator dan tidak boleh digantikan oleh konfigurasi lokal.

## 6A. Matriks transaction boundary workflow SK

| Workflow | Boundary lokal yang ditemukan | Model/operasi terkait | Penilaian statis | Verifikasi yang masih diperlukan |
|---|---|---|---|---|
| Create proposal | `DB::connection('sidikma_induk')->transaction` | `DecreeProposal` | Selaras dengan connection model | Pastikan `sidikma_induk` adalah database canonical production |
| Edit proposal | `DB::connection('sidikma_induk')->transaction` | `DecreeProposal::on('sidikma_induk')`, employee/user lookup | Selaras secara lokal | Source hash dan runtime config |
| Update status | `DB::connection(config('database.default'))->transaction` | `DecreeProposal::on($connection)` | Tidak konsisten dengan deklarasi model | Apakah default sama dengan `sidikma_induk` |
| Rejection | Transaction pada default | Proposal pada default eksplisit | Sama-sama berbeda potensial dari model | Apakah default adalah boundary yang disetujui |
| Approval | Transaction default; User/Employee/Membership/Assignment diberi default | Proposal model dideklarasikan `sidikma_induk` | Risiko lintas identity/proposal | Source deployment, config, runtime failure test |
| Archive | Mengambil `$proposal->getConnectionName()` lalu transaction | Proposal instance | Lebih konsisten | Pastikan relasi dan audit log memakai boundary yang sama |
| Account/employee creation | Transaction default + guard shared connection | User, Employee, Membership, EmployeeAssignment | Ada kontrol positif lokal | Cakupan edit/import/approval tetap belum terjamin |
| Document/PDF/storage | DB transaction pada beberapa service; storage/PDF di luar DB | SK document/template/file | Tidak atomik lintas DB dan filesystem | Failure injection pada environment disposable |
| Audit log | Connection mengikuti konfigurasi activity log/service | Activity log dan domain write | Belum terbukti atomik dengan domain | Nilai `activitylog.database_connection` production |

Transaction pada `DATABASE-A` tidak otomatis melakukan rollback terhadap operasi yang sudah berhasil pada `DATABASE-B`, filesystem, queue, atau gateway eksternal. Karena itu status DB, akun, assignment, dokumen, dan audit log harus diperlakukan sebagai boundary terpisah sampai dibuktikan sebaliknya.

## 6B. Rencana per kondisi koneksi

| Kondisi | Rencana | Source yang mungkin terdampak | Batasan |
|---|---|---|---|
| A. `default` = `sidikma_induk` | Pertahankan tujuan database, lalu normalkan kontrak eksplisit secara bertahap dan uji seluruh SK/identity | `DecreeProposal*`, `CreateEmployee`, model inti, `config/database.php` | Jangan mengubah hanya demi gaya; buktikan config cache dan source deployment |
| B. `default` berbeda dari `sidikma_induk` | Tetapkan boundary domain berdasarkan keputusan owner; audit setiap write/read, lock, relation, dan audit log sebelum patch | Model dengan `$connection`, `DecreeProposal*`, attendance, school/employee, report | Tidak boleh menyatukan atau memindahkan data tanpa persetujuan dan rencana migrasi |
| C. Legacy masih digunakan | Pertahankan `mysql_sidikma` sebagai adapter/source terisolasi; larang pemakaian pada request normal; dokumentasikan arah baca/tulis | `MigrateSidikma*`, `config/database.php`, import commands | Jangan menghapus connection atau mengubah fallback tanpa bukti penggunaan |
| D. Legacy tidak digunakan | Tandai deprecation setelah source/deployment/log scan; hapus hanya melalui change terpisah dengan backup dan approval | `config/database.php`, command migrasi, scheduler/deployment | Belum aman dilakukan pada REC-02 |

## 6C. Statistik pemeriksaan REC-02

- Fungsi/service/page/command yang diperiksa secara statis: seluruh hasil pencarian connection dan transaction yang relevan pada source lokal; tidak ada angka runtime yang dapat diklaim.
- Workflow SK yang dipetakan: 9 boundary/kelompok operasi (create, edit, status, rejection, approval, archive, account/employee, document/storage, audit log).
- File sumber yang diidentifikasi sebagai bukti langsung: minimal 20 file pada `config`, model, service, Filament page, report, dan command migrasi.
- Fungsi yang belum diperiksa: seluruh jalur yang memerlukan runtime production, koneksi Hostinger, queue/worker aktif, scheduled task, dan failure injection. Tidak ada fungsi yang dinyatakan lulus tanpa pengujian runtime.

## 6D. Klasifikasi defect dan keputusan perubahan

| Kategori | Hasil REC-02 |
|---|---|
| A. Defect lokal aman diperbaiki | Tidak ada. `REC02-001` terbukti statis, tetapi patch harus memilih canonical connection sehingga belum aman tanpa bukti production. |
| B. Memerlukan config production | `REC02-002`, activity-log boundary, config cache, kesamaan/beda tujuan `default` dan `sidikma_induk`. |
| C. Memerlukan source deployment | `REC02-001`, `REC02-003`, dan seluruh kesimpulan tentang path yang benar-benar aktif. |
| D. Persetujuan owner | Perubahan model connection, transaction massal, fallback, legacy, schema/data, identity, authorization, atau audit-log atomicity. |

Tidak ada file source yang berhasil atau boleh diperbaiki pada REC-02. Lint/source integrity REC-01 tetap menjadi bukti baseline; validasi implementasi REC-02 belum dilakukan karena tidak ada patch. Automated test tidak dijalankan dan tidak ada environment isolated yang digunakan.

## 7. Keputusan REC-02

`REC-02` tidak boleh ditutup sebagai `SELESAI TERVERIFIKASI` hanya karena source lint PASS. Setelah bukti tersedia, buat connection contract matrix per model/service/page/command dan tentukan canonical boundary; baru ajukan patch kecil untuk REC02-001.

- `REC-01`: SELESAI TERVERIFIKASI.
- `REC-02`: **SELESAI SEBAGIAN / MENUNGGU VALIDASI PRODUCTION**.
- Source fix REC-02: **0 file**.
- Database/config/dependency/deployment: **tidak diubah**.
- Automated/functional/regression test: **0**.
- `REC-03` sampai `REC-12`: BELUM DIKERJAKAN.

---

# REC-03 — IDENTITY, SCHOOL SCOPE, DAN ROLE CONTRACT

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## Status REC-03

Status: **TERBLOKIR — BELUM ADA PERUBAHAN SOURCE**.

REC-03 ditinjau sesuai roadmap (`RCA-002/RCA-007`) tanpa mengulang full system audit. REC-02 tidak diulang; statusnya tetap menunggu validasi production. Penelusuran REC-03 menunjukkan bahwa perubahan identity atau school scope tidak dapat dianggap aman hanya dari source lokal karena aturan bisnis, isi membership, dan source deployment belum terbukti.

## 1. Recovery traceability

| Item | Nilai |
|---|---|
| Recovery Task ID | `REC-03` |
| Root Cause ID | `RCA-002` identity fragmentation; `RCA-007` distributed authorization |
| Defect/risiko terkait | `AUD3-001`, `AUD4-001`, `AUD4-002`, `AUD4-010` |
| Scope | User, Employee, Membership, EmployeeAssignment, school scope, policy/role matrix |
| Dependency REC-02 | Connection canonical production belum terbukti; tidak dilakukan perubahan yang memilih atau mengubah database |
| Backup | Baseline Git HEAD dan working-tree backup REC-01/REC-02 tetap tersedia; tidak ada file source yang ditimpa |

## 2. Bukti source yang diperiksa

- `app/Models/User.php:101,237-281`: relasi `employee()`, `accessibleFoundationIds()`, dan `accessibleSchoolIds()`.
- `app/Models/Employee.php:124`: relasi balik `user()`.
- `app/Models/Membership.php`: relasi user/foundation/school dan scope `active()`.
- `app/Services/SchoolAdminMembershipService.php`: pembentukan membership melalui role, status aktif, nama/email, dan fallback ketika hanya ada satu sekolah.
- `app/Models/School.php:129`, `app/Models/Foundation.php:157`, `app/Models/DecreeSubmission.php:43`, dan `app/Models/DecreeCorrectionRequest.php:36`: scope akses yang tersebar.
- `app/Policies/*` serta `app/Services/SchoolAdminMembershipService.php`: authorization dan membership tidak berada pada satu boundary tunggal.

Temuan ini membuktikan kompleksitas dan jalur scope yang tersebar secara statis. Temuan ini **tidak membuktikan** adanya orphan user/employee, membership salah, akses lintas sekolah, atau pelanggaran authorization pada production.

## 3. Pemisahan pekerjaan

### A. Defect terbukti dan independen dari REC-02

Tidak ada defect kategori A yang aman diperbaiki pada sesi ini. `AUD3-001` dan `AUD4-001/002/010` adalah risiko kontrak/arsitektur atau indikasi perilaku policy; memperbaikinya membutuhkan keputusan bisnis tentang source of truth, status aktif, precedence membership versus assignment, serta hak akses setiap role.

Tidak ditemukan bukti aman untuk mengubah `User`, `Employee`, `Membership`, `EmployeeAssignment`, `accessibleSchoolIds()`, policy, atau membership auto-sync tanpa mengubah kemungkinan hasil akses pengguna.

### B. Bergantung pada bukti production atau keputusan canonical

- Agregat anonymized: user tanpa employee, employee tanpa user, duplicate linkage, membership aktif tanpa `school_id`, membership aktif lintas foundation, assignment aktif ganda, dan school yang tidak aktif tetapi masih menjadi scope.
- Role matrix owner-approved untuk `admin-induk`, `admin-sekolah-madrasah`, dan `guru-pegawai`.
- Precedence resmi: membership versus employee assignment versus `school_id` snapshot.
- Source hash production dan connection contract dari REC-02 agar query integrity tidak membaca boundary yang salah.
- Bukti bahwa `SchoolAdminMembershipService` memang intended sebagai repair/auto-provisioning, bukan fallback yang dapat memberi scope keliru.

### C. Perubahan berisiko tinggi yang memerlukan persetujuan

- Mengubah `accessibleSchoolIds()` atau seluruh policy menjadi satu helper.
- Mengubah atau menghapus fallback nama/email/single-school pada `SchoolAdminMembershipService`.
- Menggabungkan atau memindahkan `user_id`, `employee_id`, `school_id`, membership, atau assignment.
- Menambahkan unique constraint, mengubah status aktif, atau menjalankan mapping/migration data.
- Mengubah role/permission, panel access, direct URL authorization, download scope, atau approval scope.

## 4. Dampak lintas modul

Identity/school-scope change akan berdampak pada login dan panel access, data pegawai, membership/assignment, presensi, SK dan approval, mutasi, invoice/payment, laporan/export, download dokumen, audit log, dan authorization. Karena itu tidak ada patch kecil yang dapat dinyatakan aman sebelum role matrix dan agregat integrity tersedia.

## 5. Validasi dan perubahan

- File source diubah: **0**.
- File konfigurasi/database/dependency/deployment diubah: **0**.
- PHP syntax lint pasca-perubahan: **N/A**, karena tidak ada source change.
- Unicode/encoding/diff check source pasca-perubahan: **N/A**, karena tidak ada source change.
- Automated test dan functional test: **belum dijalankan**; environment aman/terisolasi belum terbukti.
- Status runtime: **MENUNGGU VALIDASI RUNTIME**.

## 6. Paket independen yang mungkin dikerjakan berikutnya

Paket berikut tidak dijalankan otomatis dan tidak menutup REC-03:

1. **REC-04 — Schema contract/reconciliation**: dapat berjalan setelah migration batch production tersedia; tetap read-only pada tahap persiapan.
2. **REC-10 — Dependency/route contract**: dapat dianalisis secara lokal, tetapi perubahan route/dependency memerlukan scope dan approval terpisah.
3. **REC-11 — Isolated regression gate**: dapat disiapkan setelah sandbox disposable, dependency parity, dan fixture sintetis tersedia.

REC-04, REC-10, atau REC-11 tidak dimulai pada sesi ini sesuai instruksi pemilik.

## 7. Kesimpulan dan rollback plan

Tidak ada source fix REC-03 yang memenuhi seluruh syarat kategori A. Status REC-03 tetap **TERBLOKIR**, bukan selesai dan bukan defect production terverifikasi. Rollback plan untuk perubahan mendatang adalah memulihkan file dari backup working tree/baseline release sebelum perubahan dan membatalkan mapping hanya pada environment disposable; tidak ada rollback database yang dijalankan.

REC-03 berhenti di sini. REC-04 dan task berikutnya belum dimulai.

---

# IMPLEMENTASI REC-04, REC-10, DAN REC-11

Tanggal pemeriksaan/implementasi: 13 Desember 2026 (Asia/Jakarta)

## Ringkasan status

Pemilik menyetujui pelaksanaan REC-04, REC-10, dan REC-11. REC-02 dan REC-03 ditunda sesuai instruksi. Dari ketiga paket, hanya satu defect REC-10 yang memiliki bukti source terverifikasi dan perbaikan minimal yang independen dari connection canonical, identity contract, dan database production.

## REC-10 — Dependency/route contract

### Traceability

- Recovery Task ID: `REC-10`
- Root Cause ID: `RCA-011`
- Defect ID: `AUD-005`
- Defect: deklarasi route ganda dengan URI, method, action, middleware, dan name yang sama.

### Perubahan

File diubah: `routes/web.php`.

1. Menghapus deklarasi kedua `GET /sidikma-assets/illustration` dengan name `sidikma.assets.illustration`.
2. Menghapus deklarasi kedua `GET /learning-module-files/{learningModule}/download` dengan name `learning-module.download`.
3. Deklarasi pertama pada masing-masing route dipertahankan; URI, middleware `auth`, action controller, dan nama route efektif tidak diubah.

Penyebab masalah adalah route collision statis: endpoint yang sama terdaftar dua kali sehingga registrasi, URL generation, dan pemeliharaan route menjadi ambigu. Perbaikan tidak mengubah authorization atau aturan bisnis.

### Backup dan rollback

Backup sebelum perubahan dibuat di temporary directory lokal:

`C:\Users\ASUS\AppData\Local\Temp\sidikma-rec-04-10-11-20261213\web.php.before`

SHA-256 backup: `0F037C3532F4ECF1411079AB14C643A552595B87AA3CFCBE6C128317970E9010`.

Rollback dilakukan dengan memulihkan file backup tersebut pada working tree yang sama, tanpa menjalankan Git reset atau menimpa perubahan lain.

### Validasi REC-10

- PHP syntax lint `routes/web.php`: **PASS**, tidak ada syntax error.
- UTF-8/BOM: **PASS**, BOM tidak ditemukan.
- Suspicious control character: **PASS**, 0 ditemukan.
- `git diff --check`: **PASS**.
- Pemeriksaan route target: masing-masing string route dan route name tersisa satu deklarasi secara statis.
- Parser route Laravel/runtime: **BELUM DIJALANKAN** untuk menghindari bootstrap environment dan side effect lokal.
- Functional/browser test: **MENUNGGU VALIDASI RUNTIME**.

### Dampak lintas modul

Perubahan hanya menghilangkan deklarasi identik. Endpoint asset login dan download modul learning tetap memakai action, middleware, URI, dan route name yang sama. Tidak ada perubahan model, database, storage, payment, authorization, atau connection.

## REC-04 — Schema contract/reconciliation

Status: **TERTUNDA / TIDAK ADA SOURCE FIX AMAN**.

Temuan schema/source seperti `AUD5B1-001..008` tidak boleh diperbaiki dengan perubahan source spekulatif karena sebagian membutuhkan keputusan schema canonical, migration batch production, atau perubahan database. Tidak ada migration, seeder, import, reset, rollback, atau perubahan model/schema dilakukan. Paket REC-04 tetap menunggu bukti migration production dan disposable database yang kompatibel.

## REC-11 — Isolated regression gate dan observability

Status: **TERTUNDA / PRASYARAT BELUM TERSEDIA**.

Automated test tidak dijalankan karena environment terisolasi, database disposable, storage disposable, dan external side-effect blocking belum terbukti. Tidak ada fixture, log, konfigurasi, atau dependency yang diubah. REC-11 dapat dilanjutkan setelah sandbox dan test contract disediakan.

## Rekap perubahan dan risiko tersisa

| Recovery Task | Status | File diubah | Hasil |
|---|---|---:|---|
| REC-04 | Tertunda | 0 | Menunggu schema/migration proof dan sandbox |
| REC-10 | Perbaikan source selesai secara statis | 1 | Dua route collision dihapus |
| REC-11 | Tertunda | 0 | Menunggu isolated regression environment |

Risiko yang masih tersisa: route yang benar-benar ter-deploy belum diverifikasi, dependency parity production belum terbukti, seluruh fungsi runtime belum diuji, connection/identity contract tetap tertunda, dan defect schema/payment/attendance/SK belum boleh dianggap selesai.

Tidak ada deployment dilakukan. Tidak ada database, `.env`, credential, dependency, connection, atau aturan bisnis yang diubah.

---

# IMPLEMENTASI REC-05 SAMPAI REC-09

Tanggal pemeriksaan: 13 Desember 2026 (Asia/Jakarta)

## Status paket

REC-01 tetap selesai terverifikasi. REC-02 tetap selesai sebagian dan REC-03 tetap terblokir. Perbaikan REC-10 dipertahankan. Pemeriksaan implementasi REC-05 sampai REC-09 dilakukan tanpa mengulang audit sebelumnya dan tanpa mengakses database/runtime production.

| Recovery Task | Scope | Hasil sesi | Status |
|---|---|---|---|
| REC-05 | Shared settings dan authorization boundary | Tidak ada patch aman; school scope/role precedence memerlukan keputusan bisnis dan bukti integrity production | TERTUNDA |
| REC-06 | Isolasi legacy adapter | Guard/schema fallback sudah bersyarat; menghapus atau mengubah fallback tanpa active-path evidence berisiko | TERTUNDA |
| REC-07 | Payment manual/state machine | Route callback aktif sudah memakai `SafeLocalPaymentController`; dua service masih menjadi risiko desain, tetapi penyatuan/removal dapat mengubah state transaksi | TERTUNDA |
| REC-08 | Attendance settings dan legacy boundary | Kolom waktu dan fallback legacy tidak dapat diperbaiki dari source saja tanpa migration/schema target | TERTUNDA |
| REC-09 | SK/mutation/document workflow | Identity, connection, nullable schema, dan status workflow masih memiliki dependency terblokir | TERTUNDA |

## 1. Temuan yang diperiksa dan keputusan perubahan

### REC-05 — `RCA-006/RCA-007`

`User::accessibleSchoolIds()`, membership active scope, panel visibility, policies, dan controller checks menggunakan beberapa boundary. Mengubahnya sekarang dapat mengubah siapa yang dapat melihat, mengubah, mengunduh, atau menyetujui data. Tidak ada role matrix owner-approved atau agregat membership/assignment anonymized yang dapat dijadikan dasar. **Tidak ada source fix dilakukan.**

### REC-06 — `RCA-004`

Fallback `attendance_permissions` sudah dilindungi `hasTable()` dan hanya dipakai ketika query leave baru kosong. Menghapus fallback atau menggantinya dengan asumsi bahwa tabel baru selalu tersedia dapat memutus kompatibilitas legacy. **Tidak ada source fix dilakukan.**

### REC-07 — `RCA-005`, `AUD-006/AUD3-005`

Route aktif pada `routes/web.php:66-68` menggunakan `LocalPaymentController` untuk show/create dan `SafeLocalPaymentController` untuk callback. Callback aktif memakai `SafeLocalPaymentService`, yang memiliki transaction, lock, validasi nominal, validasi invoice, dan terminal-state handling. `LocalPaymentController::callback()` dan `LocalPaymentService::callback()` masih merupakan jalur kode terpisah, tetapi tidak ditemukan pemanggilan route aktif terhadapnya selain endpoint safe.

Menghapus method/service lama atau memaksa create dan callback memakai satu class akan menjadi perubahan API internal dan dapat mempengaruhi test/caller tersembunyi. Karena payment state adalah data-sensitive, **tidak ada source fix REC-07 dilakukan** tanpa contract test dan persetujuan state machine.

### REC-08 — `RCA-001/RCA-006`

`AttendanceSettings` menulis `check_in_end` dan `check_out_end`, sementara schema production yang tersedia tidak menampilkan kolom tersebut. Perbaikan source dengan menghilangkan field atau menambah fallback akan mengubah aturan waktu presensi; migration/schema production juga dilarang pada sesi ini. Fallback `attendance_permissions` sudah dijaga keberadaan tabelnya. **Tidak ada source fix dilakukan.**

### REC-09 — `RCA-002/RCA-004`, `AUD3-003/AUD3-004/AUD5B1-006/AUD5B1-008`

Workflow SK/mutasi masih bergantung pada identity, connection, status, dan schema nullable/legacy. `DecreeProposalApprovalService` menyaring atribut User berdasarkan kolom runtime melalui `Schema`, sehingga penghapusan atribut legacy tanpa runtime contract tidak terbukti aman. Perubahan transaction connection juga menunggu REC-02. **Tidak ada source fix dilakukan.**

## 2. Backup permanen sebelum perubahan

Tidak ada file source yang diubah, tetapi file payment yang menjadi objek pemeriksaan dicadangkan sebelum keputusan implementasi:

`C:\SIDIKMA_AUDIT_PRIVATE\recovery\REC-05-09-20261213\`

| File backup | SHA-256 |
|---|---|
| `LocalPaymentService.php.before` | `3D0AE9D636B589D8906DD2808D93D0CDE5B1C53958AFB6047D8EBF12A4C3825D` |
| `LocalPaymentController.php.before` | `2FD00058B0E7CE1CB9AE4683A7F32B89C22EE0649BB5DAA446F1F679B01F8BB7` |
| `SafeLocalPaymentService.php.before` | `A870DA04275858AA2305C7157BC6633C3106640EA54127B202B9EA00DF62E1F4` |

## 3. Validasi dan dampak

- Source file baru diubah pada REC-05 sampai REC-09: **0**.
- PHP syntax lint pasca-perubahan: **N/A**, tidak ada source change.
- UTF-8/BOM/control character/delimiter/diff check pasca-perubahan: **N/A**, tidak ada source change.
- REC-10 tetap tervalidasi dengan PHP lint PASS, BOM/control character PASS, dan `git diff --check` PASS.
- Functional/runtime test: **belum dijalankan**.
- Tidak ada database, migration, seeder, `.env`, dependency, credential, connection, Midtrans, atau deployment yang disentuh.

## 4. Bukti minimum untuk membuka hambatan

1. REC-05: role × action × school-scope matrix yang disetujui owner serta agregat anonymized user/employee/membership/assignment.
2. REC-06: bukti active path legacy dari source hash production dan log tersanitasi; keputusan apakah adapter tetap read-only.
3. REC-07: payment state-machine contract, fixture disposable, dan test idempotency/amount/terminal status tanpa gateway eksternal.
4. REC-08: schema/migration batch production untuk `attendance_settings`, keputusan precedence global/sekolah, dan fixture presensi terisolasi.
5. REC-09: source hash production, connection contract REC-02, identity mapping REC-03, migration/schema proof REC-04, serta fixture SK/mutasi/document disposable.

## 5. Kesimpulan

Tidak ada defect REC-05 sampai REC-09 yang memenuhi seluruh syarat perubahan aman dan independen. Keputusan untuk tidak memaksakan patch mencegah perubahan akses sekolah, state pembayaran, aturan presensi, status SK, dan data mutasi berdasarkan asumsi. Paket-paket ini berstatus **TERTUNDA / MENUNGGU BUKTI**, bukan lulus runtime dan bukan defect production terverifikasi.

Status seluruh REC-01 sampai REC-12 pada sesi ini: REC-01 selesai terverifikasi; REC-02 selesai sebagian; REC-03 terblokir; REC-04 tertunda; REC-05 sampai REC-09 tertunda; REC-10 memiliki perbaikan source route; REC-11 tertunda; REC-12 belum dimulai.

---

# UNBLOCK RECOVERY DAN PREPARE SAFE TESTING

Tanggal: 13 Desember 2026 (Asia/Jakarta)

## A. Checklist bukti production minimum

Pengambilan dilakukan hanya oleh pemilik/operator melalui Hostinger. Audit tidak mengakses Hostinger secara otomatis. Semua hasil harus disanitasi; jangan mengirim password, API key, token, cookie, private key, username, hostname privat, data pribadi, atau seluruh `.env`.

| Artefak/informasi | Lokasi dan langkah pengambilan | Membuka task |
|---|---|---|
| `REC02-production-connection-summary.txt` | Hostinger File Manager/SSH: ambil metadata runtime connection efektif dari aplikasi/config cache; tulis hanya nama connection, driver, label anonim `DATABASE-A/B`, dan boolean apakah `default` sama dengan `sidikma_induk`. phpMyAdmin hanya untuk konfirmasi label tujuan, tanpa credential. | REC-02, REC-05, REC-08, REC-09 |
| `REC02-production-source-hash.txt` | SSH di root deployment: `git rev-parse HEAD` bila repository tersedia, atau hash manifest file deployment; catat timestamp deployment. Jangan mengirim source bundle atau `.env`. | REC-02, REC-03, REC-04, REC-07–09, REC-10 |
| `REC02-production-runtime-versions.txt` | Hostinger panel/SSH: versi PHP web, extension, database engine/version, Laravel/Filament/Livewire dan dependency utama dari artifact deployment. | REC-04, REC-10, REC-11 |
| `REC02-production-migrations.txt` | phpMyAdmin: ekspor hanya `migration,batch` dari tabel `migrations`, atau SSH query read-only yang menghasilkan dua kolom itu. Tidak ada row bisnis. | REC-04, REC-08, REC-09 |
| `REC02-production-schema-metadata.txt` | phpMyAdmin: metadata tabel/kolom/index/FK untuk users, employees, memberships, employee_assignments, schools, attendance, decree/SK, mutation, invoice/payment, settings. Schema-only; jangan ekspor data. | REC-04, REC-07–09 |
| `REC03-identity-integrity-summary.txt` | phpMyAdmin/SSH: hanya COUNT agregat anonymized untuk orphan/duplicate user-employee, active membership tanpa school, assignment aktif ganda, school inactive yang masih menjadi scope. Jangan mengirim ID/nama/email. | REC-03, REC-05, REC-09 |
| `REC03-role-scope-matrix.txt` | Dokumen owner-approved yang memetakan role × action × school scope untuk admin-induk, admin-sekolah-madrasah, guru-pegawai, termasuk membership versus assignment precedence. | REC-03, REC-05, REC-09 |
| `REC06-legacy-active-path.txt` | Source hash production, route/command list, dan log tersanitasi untuk membuktikan apakah `mysql_sidikma`/legacy attendance/SK/mutation aktif. | REC-06, REC-08, REC-09 |
| `REC07-payment-state-contract.txt` | Keputusan owner tentang manual payment state machine: allowed transitions, idempotency, amount check, terminal states, reconciliation; Midtrans tetap disabled sampai disetujui terpisah. | REC-07 |
| `REC02-production-route-list.txt` | SSH `php artisan route:list --json` atau panel deployment; sanitasi query/cookie/token. Simpan method, URI, name, middleware, action/class. | REC-10, REC-11 |
| `REC02-production-log-sanitized.txt` | Hostinger log Laravel periode error: timestamp, exception class, SQLSTATE, table/column, file:line; hapus payload, email, phone, token, session, credential. | REC-04–11 sesuai error |

Prosedur SSH yang dapat dijalankan pemilik secara read-only dan disanitasi sebelum dibagikan:

```text
php artisan about --only=environment
php artisan route:list --json
git rev-parse HEAD
php -r "echo PHP_VERSION, PHP_EOL;"
```

Jika SSH tidak tersedia, gunakan Hostinger panel untuk versi/runtime, File Manager untuk hash/metadata file yang aman, dan phpMyAdmin untuk schema metadata serta agregat COUNT tanpa menampilkan row pribadi. Jangan menjalankan migration, seeder, import, reset, rollback, atau query write.

## B. Isolated testing sandbox

Sandbox dibuat di:

`C:\SIDIKMA_AUDIT_PRIVATE\testing-sandbox`

Salinan dibuat dari working tree saat ini agar perbaikan REC-10 ikut terbawa, dengan pengecualian eksplisit: `.git`, `database`, `vendor`, `node_modules`, `storage`, `bootstrap/cache`, artifact/release directories, `.env*` asli, zip/png/xlsx, cache, dan direktori metadata lokal.

File sandbox yang dibuat:

- `.env.testing`: konfigurasi testing terisolasi; tidak berasal dari `.env` project asli.
- `SANDBOX_ISOLATION.md`: batasan dan aturan isolation.

Konfigurasi sandbox menetapkan database testing in-memory dan host placeholder `blocked.invalid`/port 1 untuk named secondary connections, tanpa tujuan production. Mail memakai array driver, cache/session array, dan Midtrans disabled. SQLite in-memory diperlakukan sebagai target isolated sementara, bukan bukti parity MySQL/MariaDB production.

Verifikasi awal:

- `database` directory: **TIDAK DISALIN**.
- `.env` production/local: **TIDAK DISALIN**.
- `vendor`, `node_modules`, `storage`, `.git`: **TIDAK DISALIN**.
- `.env.testing`: **ADA** dan dibuat khusus sandbox.
- Akses Hostinger: **TIDAK DILAKUKAN**.
- Migration/seeder/reset/rollback: **TIDAK DIJALANKAN**.

Safety gate belum lengkap untuk menjalankan test: dependency vendor tidak disalin, database schema disposable belum dibuat, external network blocking belum diuji, dan command test belum diaudit satu per satu. Oleh sebab itu tidak ada test REC-10, unit, payment, identity, attendance, SK, mutation, atau seluruh suite yang dijalankan pada sesi ini.

## C. Backup REC-10 permanen

Backup temporary REC-10 masih tersedia dan telah disalin ke:

`C:\SIDIKMA_AUDIT_PRIVATE\recovery\REC-04-10-11-20261213\web.php.before`

SHA-256 source temporary dan backup permanen sama:

`0F037C3532F4ECF1411079AB14C643A552595B87AA3CFCBE6C128317970E9010`

## D. Status unblock

- Production evidence: **MENUNGGU PEMILIK**.
- Sandbox source preparation: **SELESAI TERBATAS**.
- Isolation verification: **BELUM LENGKAP**.
- Test execution: **TIDAK DIJALANKAN**.
- Project asli: tidak diubah pada sesi persiapan ini; perbaikan REC-10 tetap dipertahankan.
- REC-02 sampai REC-09: tetap tertunda sesuai dependency masing-masing.
- REC-11: persiapan sandbox dimulai, tetapi belum memenuhi safety gate untuk test.

Task berikutnya yang aman adalah menerima artefak production tersanitasi dan melengkapi isolation gate; tidak ada recovery task lanjutan yang dijalankan otomatis pada sesi ini.

---

# REC-11 — COMPLETE ISOLATED TEST ENVIRONMENT

Tanggal: 13 Desember 2026 (Asia/Jakarta)

## 1. Dependency sandbox

Sandbox: `C:\SIDIKMA_AUDIT_PRIVATE\testing-sandbox`.

- `vendor` project lokal diperiksa secara read-only dan disalin ke sandbox tanpa symbolic link/junction.
- Composer update/install tidak dijalankan.
- `composer.lock` SHA-256 project asli: `E1B24E0AAF62C14BEF0FC1D2ED8C95732567852A3E4ECB5832F1BB7F093E8D5F`.
- `vendor/composer/installed.php` SHA-256 project asli: `BD93AED92A2B59D096259C3B40784A44513939199AB9E9561187402B6085929B`.
- Vendor sandbox berisi 13.975 file setelah pengecualian test/example package yang tidak diperlukan.
- Pemeriksaan nama file yang cocok dengan pola secret menemukan class/token umum framework dan CA certificate package, bukan credential aplikasi; tidak ada `.env` atau file credential aplikasi yang disalin.
- Perbandingan penuh versi `composer.lock` versus metadata vendor belum dinyatakan selesai karena pembacaan metadata vendor melalui command helper gagal; tidak ada perubahan dependency dilakukan.

Status dependency: **TERSEDIA SEBAGAI BASELINE, PARITY BELUM TERVERIFIKASI**.

## 2. Database testing sandbox

Yang disalin hanya source database:

- 137 migration.
- 8 factory.
- 3 seeder.
- Tidak ada file `.sqlite`, `.db`, `.sql`, dump, backup, atau database aktual yang disalin.

`SANDBOX_ISOLATION.md` dan `.env.testing` berada di sandbox. `DB_CONNECTION`, `SIDIKMA_DB_CONNECTION`, dan legacy connection diarahkan ke konfigurasi testing terisolasi/placeholder, bukan database Laragon atau Hostinger. SQLite in-memory/file testing tidak dianggap setara dengan MySQL/MariaDB production.

Status database testing: **SOURCE SIAP; DATABASE DISPOSABLE BELUM DIBUAT/DI-MIGRATE**.

## 3. Pemeriksaan bootstrap dan efek samping

Pemeriksaan statis menemukan:

- `phpunit.xml` memakai `vendor/autoload.php`, `APP_ENV=testing`, `DB_CONNECTION=sqlite`, dan path relatif `database/testing-usulan-sk-v9.sqlite`.
- `tests/TestCase.php:9-34` memiliki guard yang menolak database selain SQLite testing yang dikenal, lalu memetakan `sidikma_induk` ke konfigurasi SQLite testing.
- Banyak feature test memakai `RefreshDatabase`; beberapa test menyentuh storage fake, queue/mail/config, dan ada jalur yang eksplisit membuka transaction pada named connection.
- `AppServiceProvider` mendaftarkan observer dan policy; bootstrap Laravel belum dijalankan pada sandbox.
- Tidak ada test yang dijalankan, sehingga tidak ada database file yang dibuat oleh test.

## 4. Safety gate

Status: **BLOCKED — JANGAN MENJALANKAN TEST**.

Alasan konkret:

1. Network egress blocking tidak dapat diverifikasi dari environment saat ini tanpa mengubah firewall global atau menjalankan probe jaringan yang tidak diperlukan.
2. Sandbox belum memiliki database disposable yang sudah diverifikasi; menjalankan migration pertama kali akan membuat schema dan file state baru sehingga memerlukan gate tambahan.
3. Dependency vendor sudah disalin, tetapi parity versi `composer.lock` versus vendor belum berhasil diverifikasi penuh.
4. `phpunit.xml` masih memiliki konfigurasi testing sendiri dan perlu audit final agar seluruh path database/storage/cache/queue benar-benar berada di sandbox sebelum eksekusi.
5. External API blocking, email/WhatsApp blocking, dan Midtrans blocking belum dibuktikan melalui harness terisolasi.

Karena safety gate belum terpenuhi, tidak ada Laravel bootstrap, Artisan, PHPUnit, Pest, migration, seeder, browser test, atau functional test yang dijalankan.

## 5. Test inventory dan hasil eksekusi

| Metrik | Nilai |
|---|---:|
| File test PHP terdeteksi | 111 |
| Method `test*` terdeteksi | 489 |
| Test dijalankan | 0 |
| PASS | 0 |
| FAIL | 0 |
| ERROR | 0 |
| SKIPPED | 0 |
| BLOCKED | 489 (belum dieksekusi karena safety gate) |

Tidak ada defect aplikasi yang boleh ditetapkan dari hasil test, karena tidak ada test run. Tidak ada assertion yang diubah.

## 6. Status REC-11 dan langkah pembukaan gate

REC-11: **SELESAI PERSIAPAN, BLOCKED UNTUK EKSEKUSI**.

Sebelum test dapat dijalankan, diperlukan:

1. Harness atau policy execution yang dapat membuktikan network deny untuk sandbox tanpa mengubah firewall global.
2. Database disposable baru yang identitas dan lokasinya diverifikasi berada di sandbox, atau SQLite testing yang dibuat hanya di sandbox setelah command/migration scope diaudit.
3. Verifikasi penuh dependency metadata terhadap `composer.lock` menggunakan tool lokal tanpa install/update.
4. Audit final `phpunit.xml`, `tests/TestCase.php`, config cache, filesystem disk, queue, mail, observer/listener, dan external client.
5. Manifest path sandbox dan pemeriksaan tidak ada symlink/junction ke project asli.

REC-10 tetap dipertahankan. REC-02 sampai REC-09 tetap tertunda sesuai dependency; tidak ada recovery task lain yang dimulai otomatis.

---

# REC-11 — FINAL SAFETY GATE DAN HASIL EKSEKUSI

Tanggal: 13 Desember 2026 (Asia/Jakarta)

## 1. Metode isolasi yang diperiksa

- Docker: **tidak tersedia**.
- Podman: **tidak tersedia**.
- QEMU: **tidak tersedia**.
- VirtualBox: **tidak tersedia**.
- WSL: executable tersedia, tetapi tidak ada distro yang dapat digunakan; tidak ada instalasi distro atau download yang dilakukan.
- Windows firewall/global security policy: **tidak diubah**.
- Sandbox filesystem: direktori terpisah, tanpa `.git`, `database` aktual, credential, storage project asli, atau symlink/junction yang terdeteksi.

Kesimpulan network isolation: **TIDAK TERBUKTI**. Folder terpisah dan environment testing tidak cukup untuk membuktikan network egress blocking. Tidak ada probe ke layanan eksternal yang dijalankan.

## 2. Dependency parity offline

| Komponen | `composer.lock` | Vendor aktual | Status |
|---|---|---|---|
| PHP CLI | constraint project `^8.3` | `8.3.30` | Kompatibel secara versi utama; runtime production belum diketahui |
| Laravel Framework | `v13.43.0` | `v13.24.0` | **MISMATCH** |
| Filament | `v5.7.6` | `v5.7.6` | Cocok |
| Livewire | `v4.3.5` | `v4.3.5` | Cocok |
| PHPUnit | `12.5.33` | `12.5.33` | Cocok |
| Pest | Tidak terdeteksi sebagai package lock utama | Tidak digunakan sebagai runner yang terbukti | Tidak dinilai lulus |

Hash baseline:

- `composer.lock`: `E1B24E0AAF62C14BEF0FC1D2ED8C95732567852A3E4ECB5832F1BB7F093E8D5F`.
- `vendor/composer/installed.php`: `BD93AED92A2B59D096259C3B40784A44513939199AB9E9561187402B6085929B`.

Tidak ada Composer update/install dan tidak ada perubahan dependency. Baseline test dengan vendor aktual tidak boleh diklaim mewakili lock atau production karena mismatch Laravel.

## 3. Disposable database

Migration/factory/seeder source tersedia di sandbox: 137 migration, 8 factory, 3 seeder. Tidak ada database aktual atau dump yang disalin. Konfigurasi test mengarah ke target SQLite testing relatif terhadap sandbox dan named connection menggunakan placeholder terisolasi.

Status disposable database: **BELUM DIBUAT/DI-MIGRATE**. Pembuatan schema melalui migration ditahan karena safety gate network dan dependency belum lulus; tidak ada command Laravel/Artisan yang dijalankan.

## 4. Safety gate final

Status: **BLOCKED**.

Syarat yang belum terpenuhi:

1. Network egress blocking tidak tersedia dan tidak dapat diverifikasi tanpa fasilitas container/VM atau kebijakan sandbox eksternal.
2. Laravel vendor aktual berbeda dari `composer.lock` pada framework inti.
3. Database disposable belum boleh dibuat sebelum execution boundary dan dependency baseline disetujui.
4. Email/WhatsApp/external API blocking belum dibuktikan melalui harness yang dapat diverifikasi.

Syarat yang terpenuhi secara statis: sandbox terpisah, credential production tidak disalin, database aktual tidak disalin, REC-10 tetap ada, vendor baseline disalin tanpa installation script, dan source database hanya migration/factory/seeder.

## 5. Hasil test

| Kategori | Jumlah |
|---|---:|
| Test terdeteksi | 489 method pada 111 file |
| Test dijalankan | 0 |
| PASS | 0 |
| FAIL | 0 |
| ERROR | 0 |
| SKIPPED | 0 |
| BLOCKED | 489 |

Tidak ada defect aplikasi baru yang dapat dibuktikan dari eksekusi karena tidak ada test dijalankan. Tidak ada assertion, source code project asli, dependency, database, atau konfigurasi production yang diubah.

## 6. Tindakan konkret pemilik komputer

Sediakan satu execution environment disposable yang memiliki network namespace `deny-all` yang dapat diverifikasi (container engine dengan image PHP/dependency lokal yang sudah ada, atau VM offline dengan snapshot), lalu berikan hanya path sandbox dan dependency baseline tanpa mount project asli, database aktual, Docker socket, credential, atau akses Hostinger. Setelah itu safety gate dapat diulang sekali pada environment tersebut; tidak perlu mengulang audit source.

REC-11 berstatus **SELESAI PERSIAPAN / BLOCKED UNTUK EKSEKUSI**. REC-02 sampai REC-09 tetap menunggu bukti dan test yang sesuai. Tidak ada deployment dilakukan.
