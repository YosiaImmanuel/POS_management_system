# FRD - Unified Multibranch POS Platform - Modul Authentication & Access

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Authentication & Access | PRD-01 (`docs/PRD/PRD-01-authentication-access.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-OPS-01, BR-OPS-03, BR-OPS-04, BR-OPS-05, BR-OPS-06, BR-HQ-12, BR-HQ-13, BR-FIN-14, BRU-08, BRU-12, NBR-06, NBR-11, AG-08, R-06.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk login, logout, session, RBAC, authorization berdasarkan permission & organization scope, proteksi resource, layanan unauthorized/forbidden, dan autentikasi berlapis untuk role berisiko tinggi.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-AUTH-01 | Login Screen | Login / Authentication | Semua pengguna | Web / POS |
| SC-AUTH-02 | Layered Authentication Screen | Autentikasi berlapis role berisiko tinggi | Pengguna role berisiko tinggi | Web / POS |
| SC-AUTH-03 | Session Expired Screen | Session management | Semua pengguna | Web / POS |
| SC-AUTH-04 | Unauthorized Screen (401) | Proteksi resource | Semua pengguna | Web / POS |
| SC-AUTH-05 | Forbidden Screen (403) | Authorization | Semua pengguna | Web / POS |
| SC-AUTH-06 | Logout Confirmation | Logout | Semua pengguna | Web / POS |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-AUTH-01 | Sistem harus menyediakan layar login untuk memasukkan identifier pengguna dan credential. | Must | BR-OPS-01, BR-OPS-03 | BRU-12 | Identifier dan credential wajib diisi sebelum submit. |
| FR-AUTH-02 | Sistem harus memverifikasi credential terhadap akun pengguna yang terdaftar. | Must | BR-OPS-03 | — | Akun harus aktif; credential tidak valid → tolak akses. |
| FR-AUTH-03 | Sistem harus memuat identitas pengguna, role, dan organization scope setelah authentication berhasil. | Must | BR-OPS-01, BR-HQ-12 | — | Scope mengikuti aturan PRD-03 (role/permission). |
| FR-AUTH-04 | Sistem harus membuat/memulihkan session setelah authentication berhasil. | Must | BR-OPS-03 | — | Session tidak boleh dibuat bila authentication gagal. |
| FR-AUTH-05 | Sistem harus menerapkan autentikasi berlapis untuk role yang ditetapkan berisiko tinggi. | Must | BR-OPS-03, NBR-06 | — | Akses tidak diberikan sebelum verifikasi tambahan selesai. |
| FR-AUTH-06 | Sistem harus mengakhiri session pada saat logout. | Must | BR-OPS-03 | — | Session yang diakhiri tidak dapat digunakan kembali. |
| FR-AUTH-07 | Sistem harus melindungi resource/API yang memerlukan authentication (unauthorized → 401). | Must | BR-OPS-01, NBR-06 | — | Akses tanpa session yang valid → 401. |
| FR-AUTH-08 | Sistem harus memverifikasi permission dan cakupan organisasi sebelum memberikan akses fungsi/data. | Must | BR-OPS-01, BR-HQ-12, BR-HQ-13, BRU-12 | BRU-12 | Fungsi/data di luar permission atau scope → 403. |
| FR-AUTH-09 | Sistem harus membatasi ekspor data mengikuti role dan cakupan organisasi yang sama. | Must | BR-FIN-14, BRU-12 | BRU-12 | Export hanya untuk data dalam scope pengguna. |
| FR-AUTH-10 | Sistem harus menyediakan identitas pelaku untuk aktivitas yang memerlukan audit trail. | Must | BR-OPS-05, BRU-08, NBR-11 | BRU-08 | Setiap aktivitas sensitif mencatat identitas pelaku. |
| FR-AUTH-11 | Sistem harus mencegah akses ke resource meskipun diakses langsung melalui URL (bukan hanya menyembunyikan menu). | Must | NBR-06 | — | Proteksi berlaku pada resource/API, tidak hanya UI. |
| FR-AUTH-12 | Sistem harus menampilkan pesan yang sesuai untuk kondisi session expired, unauthorized, dan forbidden. | Must | BR-OPS-03 | — | Sesuai katalog pesan (Bab 6). |

---

## 3. Detail Layar

### SC-AUTH-01 — Login Screen

| Elemen | Tipe | Field / Aksi | Aturan & Validasi | State Tampilan |
| :---- | :---- | :---- | :---- | :---- |
| Identifier Pengguna | Input teks | Wajib diisi | Tidak boleh kosong; merujuk akun terdaftar | Default / Error / Loading / Success |
| Password / Credential | Input password | Wajib diisi | Tidak boleh kosong; diverifikasi sistem | Default / Error |
| Remember Login | Checkbox | Opsional (TBD BRD) | Boolean | Default / Checked |
| Tombol Masuk | Button | Submit credential | Ter-disabled saat loading | Default / Disabled (loading) |
| Tombol "Lupa Password" | Link | Tidak aktif pada rilis ini | Out of scope (PRD-01) | Non-aktif |

Perilaku:
1. Pengguna mengisi identifier dan password.
2. Submit → sistem memvalidasi input → memverifikasi credential.
3. Berhasil → memuat identitas, role, scope → cek role berisiko tinggi.
4. Role berisiko tinggi → alihkan ke SC-AUTH-02.
5. Gagal → tampilkan pesan "Identifier atau password yang Anda masukkan tidak valid."

### SC-AUTH-02 — Layered Authentication Screen

| Elemen | Tipe | Aturan & Validasi |
| :---- | :---- | :---- |
| Instruksi verifikasi tambahan | Text | Ditampilkan bila role berisiko tinggi |
| Kode / faktor verifikasi | Input | Wajib; diverifikasi sebelum akses diberikan |
| Tombol Verifikasi | Button | Submit verifikasi; disabled saat loading |

Perilaku: verifikasi tambahan selesai → buat session → arahkan ke halaman yang diizinkan. Gagal → tetap di layar ini dengan pesan error.

### SC-AUTH-04 / SC-AUTH-05 — Unauthorized & Forbidden

| Kondisi | Kode HTTP | Pesan (microcopy) | Aksi |
| :---- | :---- | :---- | :---- |
| Belum terautentikasi | 401 | "Silakan login untuk melanjutkan." | Redirect ke Login |
| Terautentikasi tanpa hak akses | 403 | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." | Kembali |

### SC-AUTH-06 — Logout Confirmation

| Elemen | Aksi |
| :---- | :---- |
| Konfirmasi logout | Ya → akhiri session → arahkan ke Login; Tidak → batal |
| Toast sukses | "Anda berhasil logout." |

---

## 4. Aturan Bisnis & Perhitungan

- **BRU-12:** akses data dan ekspor mengikuti role serta cakupan organisasi yang sama.
- **BRU-08:** aktivitas sensitif mencatat pelaku, alasan, waktu, nilai, dan pemberi persetujuan bila dipersyaratkan.
- **NBR-06:** prinsip hak akses minimum; autentikasi berlapis untuk role berisiko.
- Tidak ada perhitungan numerik pada modul ini; seluruh aturan bersifat kontrol akses.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Login Success | Toast | "Selamat datang kembali." |
| Invalid Credential | Error | "Identifier atau password yang Anda masukkan tidak valid." |
| Session Expired | Warning | "Sesi Anda telah berakhir. Silakan login kembali." |
| Unauthorized | Info | "Silakan login untuk melanjutkan." |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." |
| Logout Success | Toast | "Anda berhasil logout." |
| Layered Authentication | Info | "Verifikasi tambahan diperlukan untuk melanjutkan." |
| Scope Restricted | Warning | "Data atau fitur ini berada di luar cakupan akses Anda." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-AUTH-01 | Login screen tersedia; identifier dan password wajib; submit tidak berjalan saat kosong. |
| FR-AUTH-02 | Credential tidak valid → tolak akses; credential valid → akses diberikan. |
| FR-AUTH-03 | Setelah login, sistem memuat identitas, role, dan scope; menu mengikuti role/scope. |
| FR-AUTH-04 | Session dibuat setelah login sukses; tidak dibuat bila gagal. |
| FR-AUTH-05 | Role berisiko tinggi selalu melalui verifikasi tambahan sebelum akses. |
| FR-AUTH-06 | Logout mengakhiri session; session lama tidak dapat mengakses resource terproteksi. |
| FR-AUTH-07 | Resource/API tanpa session valid mengembalikan 401. |
| FR-AUTH-08 | Fungsi/data di luar permission/scope mengembalikan 403; akses langsung via URL tetap tertolak. |
| FR-AUTH-09 | Export hanya berisi data dalam scope pengguna. |
| FR-AUTH-10 | Aktivitas sensitif memiliki identitas pelaku yang dapat ditelusuri. |
| FR-AUTH-11 | Proteksi berlaku di level resource/API, bukan hanya penyembunyian menu. |
| FR-AUTH-12 | Pesan session expired / unauthorized / forbidden sesuai katalog. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-AUTH-01, 02, 03, 04, 05 | PRD-01 Login, Layered Auth, Session | BR-OPS-01, BR-OPS-03, BR-HQ-12, NBR-06 |
| FR-AUTH-06 | PRD-01 Logout | BR-OPS-03 |
| FR-AUTH-07, 08, 09, 11 | PRD-01 RBAC, Scope, Export | BR-OPS-01, BR-HQ-12, BR-HQ-13, BR-FIN-14, BRU-12, NBR-06 |
| FR-AUTH-10 | PRD-01 Audit identity | BR-OPS-05, BRU-08, NBR-11 |
| FR-AUTH-12 | PRD-01 Error states | BR-OPS-03 |

---

## 8. Batas & Out of Scope

- Self registration, social login, SSO, forgot/reset password via email.
- Pemilihan provider MFA tertentu.
- Detail teknis JWT/Sanctum, struktur database, endpoint API, middleware.
- Target numerik performa login (mis. ≤ 2 detik) tidak ditetapkan BRD.

*Dokumen ini adalah turunan fungsional dari PRD-01; detail teknis ditentukan pada SRS/Technical Design.*
