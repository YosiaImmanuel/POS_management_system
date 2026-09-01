# PRD - Unified Multibranch POS Platform - Modul Authentication & Access

# [PRD-001] - Authentication & Access

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Authentication & Access | Seluruh pengguna sistem, pengguna HQ, pengguna outlet, pengguna dengan role berisiko tinggi | Web | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Stakeholder |

---

# Background Context

Authentication & Access merupakan modul yang menjadi gerbang akses ke Unified Multibranch POS Platform. Modul ini memastikan pengguna hanya dapat mengakses sistem, fungsi, dan data sesuai dengan role serta cakupan entitas organisasi yang dimiliki.

BRD menetapkan bahwa akses sistem harus ditentukan berdasarkan role dan cakupan entitas organisasi. BRD juga menetapkan bahwa akun pengguna harus dilindungi oleh kebijakan keamanan, termasuk autentikasi berlapis untuk role berisiko tinggi.  
**Referensi BRD: BR-OPS-01, BR-OPS-03.**

Selain itu, akses data dan ekspor harus mengikuti role serta cakupan organisasi yang sama.  
**Referensi BRD: BR-FIN-14, BRU-12.**

Modul ini menjadi fondasi keamanan bagi modul-modul lain yang membutuhkan identitas pengguna, authorization, dan pembatasan akses.

---

# Problem Definition

## Apa problem / job yang dituju?

Sistem membutuhkan mekanisme authentication dan authorization yang konsisten agar pengguna hanya dapat mengakses fungsi dan data yang menjadi kewenangannya berdasarkan role dan cakupan organisasi.

Risiko yang harus dikendalikan termasuk role yang terlalu permisif sehingga membuka peluang fraud atau kebocoran data.  
**Referensi BRD: BR-OPS-01, R-06.**

## Siapa yang menghadapi problem ini & seberapa penting?

- Seluruh pengguna sistem.
- Pengguna HQ.
- Pengguna outlet.
- Pengguna dengan role yang memiliki akses terhadap aktivitas atau data sensitif.
- Tim Operations, Finance, Technology, dan Internal Audit.

Modul ini merupakan **P0 / Must Have** karena Security & Access termasuk acceptance gate dan kontrol akses merupakan kebutuhan inti platform.  
**Referensi BRD: BR-OPS-01, BR-OPS-03, AG-08.**

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak mendefinisikan proses atau sistem existing yang digunakan sebelum platform ini. Karena itu, PRD ini tidak mengasumsikan mekanisme existing tertentu.

Kondisi target yang ditetapkan BRD adalah akses sistem yang dikendalikan berdasarkan role, cakupan organisasi, kebijakan keamanan, dan prinsip hak akses minimum.  
**Referensi BRD: BR-OPS-01, NBR-06.**

---

# Jobs To Be Done

- Sebagai pengguna, saya ingin melakukan login agar dapat mengakses sistem sesuai kewenangan saya.
  - **Referensi BRD: BR-OPS-01.**

- Sebagai pengguna, saya ingin logout agar sesi akses saya dapat diakhiri.
  - **Referensi BRD: BR-OPS-03.**

- Sebagai administrator, saya ingin akses pengguna ditentukan berdasarkan role dan cakupan organisasi agar pengguna tidak dapat mengakses data di luar kewenangannya.
  - **Referensi BRD: BR-OPS-01, BR-HQ-12, BRU-12.**

- Sebagai bisnis, saya ingin role berisiko tinggi menggunakan autentikasi berlapis sesuai kebijakan keamanan.
  - **Referensi BRD: BR-OPS-03, NBR-06.**

- Sebagai bisnis, saya ingin akses data dan ekspor mengikuti role serta cakupan organisasi yang sama.
  - **Referensi BRD: BR-FIN-14, BRU-12.**

---

# Scope of Work

- Login / Authentication.
  - **Referensi BRD: BR-OPS-01, BR-OPS-03.**

- Logout / pengakhiran sesi.
  - **Referensi BR-OPS-03.**

- Session Management.
  - **Referensi BR-OPS-03.**
  - Detail mekanisme session belum ditentukan dalam BRD.

- Role Based Access Control (RBAC).
  - **Referensi BRD: BR-OPS-01, BR-HQ-12.**

- Authorization berdasarkan permission dan fungsi kerja.
  - **Referensi BRD: BR-HQ-12.**

- Authorization berdasarkan organization scope.
  - **Referensi BRD: BR-OPS-01, BR-HQ-12, BR-HQ-13.**

- Pembatasan akses data berdasarkan scope.
  - **Referensi BRD: BRU-12, NBR-06.**

- Pembatasan akses export berdasarkan scope.
  - **Referensi BRD: BR-FIN-14, BRU-12.**

- Proteksi resource yang membutuhkan authentication.
  - **Referensi BRD: BR-OPS-01, NBR-06.**

- Unauthorized dan Forbidden Access Handling.
  - **Referensi BRD: BR-OPS-01, NBR-06.**

- Layered Authentication untuk role berisiko tinggi.
  - **Referensi BRD: BR-OPS-03, NBR-06.**

- Penyediaan identitas pengguna untuk aktivitas yang membutuhkan audit trail.
  - **Referensi BRD: BR-OPS-05, BRU-08, NBR-11.**

---

# Out of Scope

- Self Registration.
- Social Login.
- Single Sign-On (SSO).
- Pemilihan provider MFA tertentu.
- Forgot Password.
- Reset Password melalui Email.
- Detail implementasi JWT/Sanctum/token.
- Struktur database final.
- Detail endpoint API.
- Detail implementasi middleware.

**Catatan:** BRD tidak secara eksplisit menyatakan seluruh item di atas sebagai larangan. Item tersebut ditempatkan di luar scope PRD-001 karena detail tersebut belum ditetapkan sebagai kebutuhan pada BRD.

---

# Spesifikasi Field

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Identifier Pengguna | Text | Harus merujuk ke akun pengguna yang terdaftar | Ya | Jenis identifier login belum ditentukan pada BRD | BR-OPS-01 |
| Password / Credential | Password | Harus diverifikasi oleh mekanisme authentication | Ya | Detail kebijakan password belum ditentukan pada BRD | BR-OPS-03 |
| Remember Login | Checkbox | Boolean | TBD | Tidak ditentukan dalam BRD | — |
| Role | Reference | Digunakan untuk menentukan hak akses | System | Dikelola melalui PRD-03 User, Role & Permission | BR-OPS-01, BR-HQ-12 |
| Organization Scope | Reference | Menentukan cakupan data/fungsi yang dapat diakses | System | Dapat terkait organization, brand, region, dan/atau outlet | BR-OPS-01, BR-HQ-12, BR-HQ-13 |
| Authentication Status | State | Menunjukkan status authentication pengguna | System | Dikelola oleh sistem | BR-OPS-03 |

### Catatan

- Hak akses harus mengikuti prinsip hak akses minimum.
  - **Referensi BRD: NBR-06.**
- Akses data dan export harus mengikuti role dan cakupan organisasi yang sama.
  - **Referensi BRD: BRU-12, BR-FIN-14.**
- Credential pengguna harus dilindungi sesuai kebijakan keamanan.
  - **Referensi BRD: BR-OPS-03, BR-OPS-06.**
- Detail format field, password policy, token, dan session belum ditentukan pada BRD.

---

# State Authentication & Access

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Login Form | Pengguna belum login | Menampilkan form login | Submit credential | BR-OPS-01 |
| Loading | Sedang melakukan authentication | Menunggu proses verifikasi | Menunggu respons | BR-OPS-03 |
| Success | Authentication berhasil | Memuat identitas, role, dan scope | Masuk ke halaman yang diizinkan | BR-OPS-01 |
| Invalid Credential | Credential tidak valid | Menolak akses | Coba kembali | BR-OPS-03 |
| Session Expired / Ended | Session tidak lagi valid | Mengakhiri akses terproteksi | Login kembali | BR-OPS-03 |
| Unauthorized | Belum terautentikasi | Menolak akses | Login | BR-OPS-01 |
| Forbidden | Terautentikasi tetapi tidak memiliki hak akses | Menolak akses ke fungsi/data | Kembali | BR-OPS-01, NBR-06 |
| High-Risk Authentication | Role termasuk role berisiko tinggi | Meminta authentication berlapis | Selesaikan verifikasi | BR-OPS-03, NBR-06 |

---

# Forecasted Impact Metrics

- **100% akses sistem** mengikuti role dan cakupan entitas organisasi yang ditetapkan.
  - **Referensi BRD: BR-OPS-01.**

- **100% akses data dan export** mengikuti role serta cakupan organisasi pengguna.
  - **Referensi BRD: BR-FIN-14, BRU-12.**

- **100% role berisiko tinggi** menerapkan autentikasi berlapis setelah kebijakan role berisiko tinggi ditetapkan.
  - **Referensi BRD: BR-OPS-03.**

- **Security & Access acceptance gate terpenuhi** untuk role, persetujuan, cakupan data, akses perangkat, dan jejak audit.
  - **Referensi BRD: AG-08.**

- Aktivitas sensitif dapat ditelusuri berdasarkan pelaku, waktu, nilai, alasan, dan pemberi persetujuan apabila dipersyaratkan.
  - **Referensi BRD: BR-OPS-05, BRU-08, NBR-11.**

Catatan: target numerik seperti waktu login ≤ 2 detik tidak ditetapkan pada BRD, sehingga tidak dimasukkan sebagai requirement PRD-001.

---

# User Flow

### Alur Login

1. Pengguna membuka halaman Login.
2. Pengguna memasukkan credential.
3. Sistem melakukan validasi input.
4. Sistem memverifikasi credential.
5. Sistem memuat identitas pengguna.
6. Sistem membaca role dan organization scope.
7. Jika pengguna termasuk role berisiko tinggi, sistem menerapkan authentication berlapis sesuai kebijakan keamanan.
8. Sistem membuat/memulihkan session.
9. Pengguna diarahkan ke halaman yang sesuai dengan role dan scope.

**Referensi BRD: BR-OPS-01, BR-OPS-03, BR-HQ-12.**

Flow:

```text
Login
  ↓
Input Credential
  ↓
Validation
  ↓
Authentication
  ↓
Load User Identity
  ↓
Load Role & Organization Scope
  ↓
High-Risk Role?
  ├── Ya → Layered Authentication
  └── Tidak
          ↓
Create / Restore Session
          ↓
Authorized Page
```

---

### Alur Authorization

1. Pengguna mengakses halaman, fungsi, atau data.
2. Sistem memeriksa authentication.
3. Sistem membaca role dan permission pengguna.
4. Sistem membaca organization scope pengguna.
5. Sistem memeriksa kewenangan terhadap fungsi yang diminta.
6. Sistem memeriksa cakupan terhadap data yang diminta.
7. Jika seluruh aturan terpenuhi, akses diberikan.
8. Jika tidak terpenuhi, akses ditolak.

**Referensi BRD: BR-OPS-01, BR-HQ-12, BR-HQ-13, BRU-12, NBR-06.**

Flow:

```text
Request
  ↓
Authenticated?
  ├── Tidak → Unauthorized
  └── Ya
       ↓
Load Role & Permission
       ↓
Load Organization Scope
       ↓
Check Permission
       ↓
Check Data Scope
       ↓
Authorized?
  ├── Tidak → Forbidden
  └── Ya → Allow Access
```

---

### Alur Logout

1. Pengguna memilih Logout.
2. Sistem mengakhiri session pengguna.
3. Session yang telah diakhiri tidak dapat digunakan untuk mengakses resource terproteksi.
4. Pengguna diarahkan kembali ke Login.

**Referensi BRD: BR-OPS-03.**

Flow:

```text
Dashboard / Modul
        ↓
Logout
        ↓
End Session
        ↓
Login Page
```

---

### Catatan

- Authorization tidak hanya diterapkan pada tampilan/menu, tetapi juga pada resource dan fungsi yang dilindungi.
- Akses data dan export mengikuti role serta cakupan organisasi yang sama.
  - **Referensi BRD: BRU-12.**
- Aktivitas sensitif yang dilakukan setelah authentication harus dapat dikaitkan dengan identitas pelaku untuk kebutuhan audit.
  - **Referensi BRD: BR-OPS-05, BRU-08.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Login Page.
- Loading State.
- Invalid Credential.
- Session Expired / Ended.
- Unauthorized.
- Forbidden Access (403).
- Layered Authentication untuk role berisiko tinggi.
- Logout interaction.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai User saya ingin login agar dapat mengakses sistem. | - Credential wajib divalidasi.<br>- User dengan credential tidak valid tidak mendapatkan akses.<br>- User yang berhasil login mendapatkan session.<br>- Akses selanjutnya mengikuti role dan scope. | TBD | High — BR-OPS-01, BR-OPS-03 |
| Sebagai User saya ingin logout agar sesi akses saya berakhir. | - Session diakhiri.<br>- Session yang telah berakhir tidak dapat digunakan untuk mengakses resource terproteksi. | TBD | Medium — BR-OPS-03 |
| Sebagai Administrator saya ingin membatasi hak akses pengguna. | - Akses diverifikasi berdasarkan role/permission.<br>- User tidak dapat mengakses fungsi di luar kewenangannya.<br>- Resource tetap terlindungi meskipun diakses secara langsung. | TBD | High — BR-OPS-01, BR-HQ-12 |
| Sebagai Administrator saya ingin membatasi akses data berdasarkan organisasi. | - Data mengikuti organization scope user.<br>- User tidak dapat mengakses data di luar scope.<br>- Export mengikuti scope yang sama. | TBD | High — BR-OPS-01, BR-FIN-14, BRU-12 |
| Sebagai Bisnis saya ingin role berisiko tinggi menggunakan authentication berlapis. | - Role yang ditetapkan berisiko tinggi dikenakan authentication berlapis.<br>- Akses tidak diberikan sebelum authentication tambahan berhasil. | TBD | High — BR-OPS-03, NBR-06 |
| Sebagai System saya ingin aktivitas sensitif dapat dikaitkan dengan pengguna. | - Identitas pelaku tersedia untuk aktivitas sensitif.<br>- Aktivitas dapat diteruskan ke audit trail sesuai kebutuhan. | TBD | High — BR-OPS-05, BRU-08, NBR-11 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Login Success | "Selamat datang kembali." | Toast |
| Invalid Credential | "Identifier atau password yang Anda masukkan tidak valid." | Error |
| Session Expired | "Sesi Anda telah berakhir. Silakan login kembali." | Warning |
| Unauthorized | "Silakan login untuk melanjutkan." | Unauthorized |
| Forbidden | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." | 403 |
| Logout Success | "Anda berhasil logout." | Toast |
| Layered Authentication | "Verifikasi tambahan diperlukan untuk melanjutkan." | Role berisiko tinggi |
| Scope Restricted | "Data atau fitur ini berada di luar cakupan akses Anda." | Scope restriction |

---

# Dependency

Modul ini menjadi dependensi utama bagi:

- PRD-02 Organization & Outlet Management.
- PRD-03 User, Role & Permission.
- PRD-04 Product & Catalog Management.
- PRD-05 Customer Management.
- PRD-06 POS & Order Management.
- PRD-07 Payment Management.
- PRD-08 Shift & Cash Management.
- PRD-09 Inventory Management.
- PRD-10 Reporting & Dashboard.
- PRD-11 Promotion & Discount.
- PRD-12 Loyalty Management.
- PRD-13 F&B Operations.
- PRD-14 Purchasing & Supplier.
- PRD-15 Finance & Reconciliation.
- PRD-16 Approval & Audit.
- PRD-17 Offline & Synchronization.
- PRD-18 Integration Management.
- PRD-19 Device Management.
- PRD-20 Monitoring & Support.

### Dependency Utama

**PRD-03 User, Role & Permission**  
Menjadi dependency langsung untuk definisi role, permission, dan organization scope.

**PRD-16 Approval & Audit**  
Berkaitan dengan pencatatan aktivitas sensitif dan identitas pelaku.

**PRD-19 Device Management**  
Berkaitan dengan kontrol perangkat transaksi yang harus terdaftar dan dapat dinonaktifkan.

**Referensi BRD:** BR-OPS-04, BR-OPS-05, BRU-08, NBR-11.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-OPS-01 | Akses sistem berdasarkan role dan cakupan entitas organisasi | Background, Scope, State, User Flow, Acceptance Criteria |
| BR-OPS-03 | Akun pengguna dilindungi kebijakan keamanan termasuk authentication berlapis untuk role berisiko tinggi | Background, Scope, State, User Flow, Acceptance Criteria |
| BR-OPS-04 | Perangkat yang digunakan bertransaksi harus terdaftar dan dapat dinonaktifkan | Dependency |
| BR-OPS-05 | Aktivitas sensitif harus terekam pada jejak audit yang tidak dapat diubah | Scope, Metrics, User Story, Dependency |
| BR-OPS-06 | Kerahasiaan data pelanggan, transaksi, dan keuangan harus dijaga | Field / Security Notes |
| BR-HQ-12 | Hak akses berdasarkan fungsi kerja dan cakupan organisasi/region/outlet | Scope, User Flow, Acceptance Criteria |
| BR-HQ-13 | Pemisahan data antar-brand atau pemilik franchise sesuai hak akses | Scope, User Flow |
| BR-FIN-14 | Export laporan hanya dapat dilakukan sesuai hak akses dan cakupan data pengguna | Scope, Metrics, Acceptance Criteria |
| BRU-08 | Aktivitas sensitif wajib mencatat pelaku, alasan, waktu, nilai, dan pemberi persetujuan bila dipersyaratkan | Scope, Metrics, User Story |
| BRU-12 | Akses data dan export mengikuti role serta cakupan organisasi yang sama | Scope, Metrics, User Flow, Acceptance Criteria |
| NBR-06 | Data dan akses mengikuti prinsip hak akses minimum serta authentication berlapis untuk role tertentu | Background, Scope, State, Acceptance Criteria |
| NBR-11 | Jejak audit aktivitas sensitif dapat ditelusuri | Scope, Metrics, User Story |
| R-06 | Risiko role terlalu permisif dapat membuka peluang fraud atau kebocoran data | Problem Definition |
| AG-08 | Security & Access harus diuji dan disetujui sebagai acceptance gate | Priority, Metrics |

---

Dokumen ini merupakan turunan dari **BRD — Unified Multibranch POS Platform**. PRD-001 menetapkan kebutuhan produk untuk Authentication & Access berdasarkan requirement yang relevan pada BRD.

Detail implementasi seperti JWT/Sanctum, struktur database, API contract, middleware, hashing credential, session store, dan mekanisme teknis authentication berlapis belum ditetapkan pada BRD dan akan ditentukan pada SRS, FRD, solution architecture, serta dokumen teknis implementasi.
