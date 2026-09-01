# PRD - Unified Multibranch POS Platform - Modul User, Role & Permission

# [PRD-003] - User, Role & Permission

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| User, Role & Permission | HQ / Central Administrator, Regional Manager, Outlet Manager, Business Owner / Franchise Owner, System Administrator | Web | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Stakeholder, Head of Operations, Finance, Internal Audit |

---

# Background Context

User, Role & Permission merupakan modul yang mengatur siapa yang dapat menggunakan sistem, fungsi apa yang dapat dilakukan, serta cakupan organization, region, atau outlet yang dapat diakses oleh pengguna.

BRD menetapkan bahwa akses sistem harus ditentukan berdasarkan **role dan cakupan entitas organisasi**. BRD juga menetapkan bahwa hak akses ditentukan berdasarkan **fungsi kerja dan cakupan organization, region, atau outlet**.

**Referensi BRD: BR-OPS-01, BR-HQ-12.**

Struktur organization, brand, region, outlet, dan warehouse yang dikelola pada PRD-02 menjadi konteks bagi penentuan organization scope pada modul ini. Pemisahan data antar-brand atau antar-pemilik franchise juga harus mengikuti hak akses pengguna.

**Referensi BRD: BR-HQ-13.**

BRD menetapkan prinsip **least privilege**, sehingga pengguna hanya memperoleh akses yang diperlukan untuk menjalankan tanggung jawabnya. Untuk role tertentu yang berisiko tinggi, akses harus dilindungi dengan authentication berlapis.

**Referensi BRD: NBR-06, BR-OPS-03.**

Modul ini merupakan dependency langsung bagi Authentication & Access karena PRD-01 membutuhkan definisi role, permission, dan organization scope untuk melakukan authorization.

---

# Problem Definition

## Apa problem / job yang dituju?

Sistem membutuhkan mekanisme pengelolaan user, role, permission, dan organization scope yang konsisten agar setiap pengguna hanya dapat menjalankan fungsi dan melihat data sesuai tanggung jawabnya.

Tanpa pembatasan tersebut, role yang terlalu permisif dapat membuka peluang fraud atau kebocoran data.

**Referensi BRD: BR-OPS-01, BR-HQ-12, NBR-06, R-06.**

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Central Administrator.
- Regional Manager.
- Outlet Manager.
- Business Owner / Franchise Owner.
- System Administrator.
- Pengguna operasional yang membutuhkan akses berdasarkan fungsi kerja dan outlet/scope.

Modul ini merupakan **P0 / Must Have** karena access control merupakan bagian dari Security & Access acceptance gate dan menjadi fondasi authorization seluruh modul.

**Referensi BRD: BR-OPS-01, BR-HQ-12, AG-08.**

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak mendefinisikan mekanisme existing yang digunakan sebelum platform. Karena itu, PRD ini tidak mengasumsikan sistem existing tertentu.

Kondisi target yang ditetapkan BRD adalah akses yang dikendalikan berdasarkan role, fungsi kerja, cakupan organization/region/outlet, dan prinsip least privilege.

**Referensi BRD: BR-HQ-12, NBR-06.**

---

# Jobs To Be Done

- Sebagai administrator, saya ingin membuat dan mengelola user agar setiap orang yang menggunakan sistem memiliki identitas yang jelas.
  - **Referensi BRD: BR-HQ-12.**

- Sebagai administrator, saya ingin menetapkan role kepada user agar akses pengguna mengikuti fungsi kerja.
  - **Referensi BRD: BR-HQ-12, BR-OPS-01.**

- Sebagai administrator, saya ingin menentukan permission berdasarkan fungsi yang dibutuhkan user agar akses mengikuti prinsip least privilege.
  - **Referensi BRD: BR-HQ-12, NBR-06.**

- Sebagai administrator, saya ingin menentukan organization scope user agar user hanya dapat mengakses data pada organization, region, atau outlet yang menjadi kewenangannya.
  - **Referensi BRD: BR-OPS-01, BR-HQ-12, BR-HQ-13.**

- Sebagai bisnis, saya ingin data antar-brand atau antar-pemilik franchise tetap terpisah sesuai hak akses.
  - **Referensi BRD: BR-HQ-13.**

- Sebagai administrator, saya ingin mengubah atau mencabut akses user ketika tanggung jawabnya berubah.
  - **Referensi BR-HQ-12, NBR-06.**

- Sebagai system, saya ingin menyediakan informasi role dan scope kepada modul Authentication & Access agar authorization dapat dilakukan secara konsisten.
  - **Referensi BRD: BR-OPS-01, BR-HQ-12.**

---

# Scope of Work

## 1. User Management

- Create user.
- View user.
- Update user.
- Menentukan status user.
- Menetapkan role kepada user.
- Menetapkan organization scope kepada user.
- Menonaktifkan user yang tidak lagi membutuhkan akses.

**Referensi BRD: BR-HQ-12, NBR-06.**

### Catatan

BRD menetapkan kebutuhan hak akses berdasarkan fungsi kerja dan scope, tetapi tidak mendefinisikan seluruh field user secara detail. Field teknis final ditentukan pada SRS/FRD dan data model.

---

## 2. Role Management

- Create role.
- View role.
- Update role.
- Menentukan nama dan tujuan role.
- Menentukan permission yang dimiliki role.
- Menentukan apakah role termasuk kategori yang membutuhkan kontrol keamanan tambahan.

**Referensi BRD: BR-OPS-01, BR-HQ-12, BR-OPS-03, NBR-06.**

### Prinsip Role

- Role harus merepresentasikan fungsi kerja.
- Role tidak boleh memberikan akses melebihi kebutuhan fungsi kerja.
- Role harus dapat digunakan bersama organization scope.
- Role berisiko tinggi mengikuti kebijakan authentication berlapis.

**Referensi BRD: BR-HQ-12, NBR-06, BR-OPS-03.**

---

## 3. Permission Management

- Create / define permission.
- View permission.
- Assign permission ke role.
- Remove permission dari role.
- Menentukan fungsi yang dapat dilakukan berdasarkan permission.

Permission digunakan untuk membatasi akses terhadap fungsi atau resource sistem.

**Referensi BRD: BR-HQ-12, NBR-06.**

### Catatan

BRD tidak memberikan daftar permission teknis per menu/API. Oleh karena itu, PRD ini menetapkan konsep permission dan pengelolaannya, bukan daftar endpoint atau permission code final.

---

## 4. Organization Scope Management

- Menetapkan scope user berdasarkan struktur organization.
- Menetapkan scope pada level yang relevan seperti organization, region, dan outlet.
- Mengubah scope user ketika tanggung jawab berubah.
- Mencabut scope yang tidak lagi diperlukan.
- Memastikan akses data mengikuti scope yang diberikan.

**Referensi BRD: BR-OPS-01, BR-HQ-12, BR-HQ-13.**

Struktur scope bergantung pada master data yang dikelola PRD-02:

```text
Organization
    ↓
Brand
    ↓
Region
    ↓
Outlet
```

Catatan: hierarchy di atas menggambarkan konteks scope berdasarkan BRD/PRD-02. Relasi database final belum ditentukan pada BRD.

---

## 5. Role + Scope Authorization Mapping

Sistem harus mampu menggabungkan:

```text
User
  +
Role / Permission
  +
Organization Scope
  ↓
Effective Access
```

Contoh konseptual:

```text
User A
  ↓
Role: Outlet Manager
  ↓
Permission: Manage Order
  ↓
Scope: Outlet A
  ↓
Dapat mengelola order Outlet A
```

User tidak boleh memperoleh akses hanya karena memiliki role apabila scope datanya tidak sesuai.

**Referensi BRD: BR-OPS-01, BR-HQ-12, NBR-06.**

---

## 6. User Access Lifecycle

- User dibuat.
- Role ditetapkan.
- Scope ditetapkan.
- User dapat menggunakan akses sesuai role + permission + scope.
- Role/scope dapat diubah ketika tanggung jawab berubah.
- User dapat dinonaktifkan sehingga aksesnya tidak lagi dapat digunakan.

**Referensi BRD: BR-HQ-12, NBR-06.**

---

## 7. High-Risk Role Governance

- Menandai role yang membutuhkan authentication berlapis.
- Memberikan informasi kepada Authentication & Access bahwa role tersebut memerlukan kontrol tambahan.
- Tidak menentukan provider atau metode MFA tertentu pada PRD ini.

**Referensi BRD: BR-OPS-03, NBR-06.**

---

# Out of Scope

- Login dan credential authentication.
  - Dibahas pada **PRD-01 Authentication & Access**.

- Session/token implementation.
  - Dibahas pada PRD-01 dan dokumen teknis.

- Struktur organization, brand, region, outlet, dan warehouse secara penuh.
  - Dibahas pada **PRD-02 Organization & Outlet Management**.

- Detail permission pada setiap endpoint API.
  - Ditentukan pada SRS/FRD/API contract.

- Implementasi JWT/Sanctum/session store.
  - Dokumen teknis.

- Provider MFA tertentu.
  - BRD hanya menetapkan authentication berlapis untuk role berisiko, bukan provider/teknologi tertentu.

- Approval workflow.
  - Dibahas pada **PRD-16 Approval & Audit**.
  - BRD menetapkan bahwa persetujuan aktivitas tidak boleh dilakukan oleh pelaku aktivitas tersebut.
  - **Referensi BRD: BRU-17.**

- Audit trail detail.
  - Dibahas pada **PRD-16 Approval & Audit**.
  - Identitas pelaku tetap harus tersedia untuk aktivitas yang membutuhkan audit.
  - **Referensi BRD: BR-OPS-05, BRU-08, NBR-11.**

- Device access management.
  - Dibahas pada **PRD-19 Device Management**.
  - **Referensi BRD: BR-HQ-03.**

---

# Spesifikasi Field

## User

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| User Identifier | Text / Email / Identifier | Harus mengidentifikasi user secara unik | Ya | Format final belum ditentukan BRD | BR-HQ-12 |
| Display Name | Text | Nama user yang ditampilkan sistem | Ya | Detail format belum ditentukan | BR-HQ-12 |
| Role | Reference | Harus mengacu pada role yang tersedia | Ya | Role menentukan fungsi kerja | BR-OPS-01, BR-HQ-12 |
| Organization Scope | Reference | Menentukan cakupan data/fungsi user | Ya | Dapat mencakup organization, region, outlet | BR-OPS-01, BR-HQ-12 |
| Status | State | Menentukan apakah user masih aktif | Ya | Enum final belum ditentukan BRD | NBR-06 |
| High-Risk Role Flag | Boolean / Derived | Menentukan apakah role membutuhkan authentication berlapis | System | Mengikuti role policy | BR-OPS-03 |

---

## Role

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Role Name | Text | Menggambarkan fungsi kerja | Ya | Nama final ditentukan bisnis | BR-HQ-12 |
| Description | Textarea | Menjelaskan tujuan role | Tidak | Detail belum ditentukan BRD | BR-HQ-12 |
| Permissions | Reference List | Permission harus sesuai fungsi role | Ya | Mendukung least privilege | BR-HQ-12, NBR-06 |
| High-Risk | Boolean | Menandai role yang membutuhkan authentication berlapis | TBD | Kebijakan role berisiko ditentukan bisnis | BR-OPS-03, NBR-06 |
| Status | State | Menentukan apakah role dapat digunakan | Ya | Enum final TBD | NBR-06 |

---

## Permission

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Permission Code | Text | Identifier permission | Ya | Format teknis belum ditentukan BRD | BR-HQ-12 |
| Permission Name | Text | Nama fungsi yang diizinkan | Ya | Harus merepresentasikan fungsi kerja | BR-HQ-12 |
| Module | Reference | Menunjukkan domain fungsi | Ya | Module list mengikuti PRD lain | BR-HQ-12 |
| Action | Reference | Menunjukkan tindakan yang dapat dilakukan | Ya | CRUD/detail action ditentukan pada FRD | NBR-06 |
| Status | State | Menentukan permission aktif/tidak | Ya | Enum final TBD | NBR-06 |

---

## Organization Scope

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Scope Type | Select | Organization / Region / Outlet atau scope yang disetujui | Ya | Mengikuti struktur organisasi | BR-HQ-12 |
| Scope Reference | Reference | Harus mengacu pada entity yang valid | Ya | Entity dikelola PRD-02 | BR-OPS-01, BR-HQ-12 |
| User / Role Assignment | Reference | Scope dikaitkan ke user atau role sesuai kebijakan | Ya | Model assignment final TBD | BR-HQ-12 |
| Status | State | Menentukan scope aktif/tidak | Ya | Enum final TBD | NBR-06 |

### Catatan

BRD tidak menetapkan secara eksplisit seluruh field di atas maupun model assignment `user-to-scope` atau `role-to-scope`. Field tersebut merupakan struktur produk yang diturunkan dari requirement access scope dan harus dikonfirmasi pada SRS/FRD.

---

# State User, Role & Permission

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| User Active | User dapat menggunakan akses | User dapat login/authenticate dan mengakses resource sesuai role/scope | Manage Access | BR-HQ-12 |
| User Inactive | User tidak lagi memiliki akses aktif | Akses user tidak dapat digunakan | Activate / Review | NBR-06 |
| Role Active | Role tersedia untuk assignment | Role dapat diberikan kepada user | Assign | BR-HQ-12 |
| Role Inactive | Role tidak tersedia untuk assignment | Role tidak dapat digunakan | Activate / Review | NBR-06 |
| Permission Assigned | Permission menjadi bagian role | Fungsi diberikan sesuai role | Remove / Review | BR-HQ-12 |
| Permission Removed | Permission tidak lagi dimiliki role | Fungsi tidak dapat diakses melalui role tersebut | Assign / Review | NBR-06 |
| Scope Assigned | User memiliki cakupan organisasi | Data/fungsi dibatasi sesuai scope | Change Scope | BR-OPS-01, BR-HQ-12 |
| Scope Removed | Scope dicabut | User tidak dapat mengakses resource pada scope tersebut | Assign Scope | BR-HQ-12 |
| High-Risk Role | Role membutuhkan authentication tambahan | Authentication & Access meminta proses berlapis | Verify | BR-OPS-03, NBR-06 |

---

# Forecasted Impact Metrics

- **100% akses sistem** mengikuti role dan cakupan entitas organisasi yang ditetapkan.
  - **Referensi BRD: BR-OPS-01.**

- **100% hak akses user** dapat ditelusuri ke role/permission dan scope yang diberikan.
  - Turunan dari **BR-HQ-12, NBR-06**.

- **100% data yang diakses user** mengikuti organization scope yang berlaku.
  - **Referensi BRD: BR-OPS-01, BR-HQ-12, BR-HQ-13, BRU-12.**

- **100% role berisiko tinggi** dapat diidentifikasi untuk penerapan authentication berlapis.
  - **Referensi BRD: BR-OPS-03, NBR-06.**

- Tidak terdapat role yang memberikan akses melebihi kebutuhan fungsi kerja berdasarkan policy yang disetujui.
  - **Referensi BRD: NBR-06.**

- **Security & Access acceptance gate** terpenuhi untuk role, permission, cakupan data, dan kontrol akses.
  - **Referensi BRD: AG-08.**

Catatan: BRD tidak menetapkan target numerik untuk waktu pengelolaan user/role/permission. Karena itu PRD ini tidak menambahkan SLA performa yang tidak terdapat pada sumber.

---

# User Flow

### Alur Create User

1. Administrator membuka User Management.
2. Administrator memilih Create User.
3. Administrator memasukkan identitas user.
4. Administrator menentukan role.
5. Administrator menentukan organization scope.
6. Sistem melakukan validasi role dan scope.
7. Sistem menyimpan user.
8. User menjadi eligible untuk authentication sesuai role dan scope.

**Referensi BRD: BR-HQ-12, BR-OPS-01.**

Flow:

```text
User Management
      ↓
Create User
      ↓
Input User
      ↓
Assign Role
      ↓
Assign Organization Scope
      ↓
Validate
      ↓
Save User
      ↓
User Ready for Authentication
```

---

### Alur Assign / Change Role

1. Administrator memilih user.
2. Administrator membuka Access Management.
3. Sistem menampilkan role saat ini.
4. Administrator memilih role baru.
5. Sistem menampilkan permission yang terkait role.
6. Sistem memvalidasi perubahan.
7. Sistem menyimpan role baru.
8. Effective access user diperbarui.

**Referensi BRD: BR-OPS-01, BR-HQ-12, NBR-06.**

Flow:

```text
User
 ↓
Access Management
 ↓
Select Role
 ↓
Load Permissions
 ↓
Validate
 ↓
Save
 ↓
Effective Access Updated
```

---

### Alur Assign / Change Organization Scope

1. Administrator memilih user.
2. Administrator memilih organization/region/outlet yang menjadi scope.
3. Sistem memvalidasi scope.
4. Sistem menyimpan assignment.
5. Effective access user diperbarui.
6. User hanya dapat mengakses data sesuai scope terbaru.

**Referensi BRD: BR-OPS-01, BR-HQ-12, BR-HQ-13.**

Flow:

```text
User
 ↓
Select Organization Scope
 ↓
Validate Scope
 ↓
Save Scope
 ↓
Recalculate Effective Access
 ↓
Access Follows Scope
```

---

### Alur Permission Evaluation

1. User melakukan request ke sistem.
2. Authentication & Access memverifikasi identitas user.
3. Sistem mengambil role user.
4. Sistem mengambil permission role.
5. Sistem mengambil organization scope.
6. Sistem mengevaluasi permission terhadap resource.
7. Sistem mengevaluasi resource terhadap scope.
8. Jika valid, akses diberikan.
9. Jika tidak valid, akses ditolak.

**Referensi BRD: BR-OPS-01, BR-HQ-12, BR-HQ-13, NBR-06.**

Flow:

```text
Request
  ↓
Authenticated User
  ↓
Load Role
  ↓
Load Permission
  ↓
Load Organization Scope
  ↓
Check Function Permission
  ↓
Check Data Scope
  ↓
Allowed?
 ├── No → Forbidden
 └── Yes → Allow
```

---

### Alur Deactivate User

1. Administrator memilih user.
2. Administrator memilih Deactivate.
3. Sistem meminta konfirmasi.
4. Sistem mengubah status user menjadi inactive.
5. User tidak lagi dapat menggunakan akses aktif.
6. Role dan scope user tetap tersimpan sebagai histori/konfigurasi sampai ada perubahan lebih lanjut.

**Referensi BRD: NBR-06.**

Catatan: BRD tidak menentukan mekanisme teknis pencabutan session secara detail. Implementasi tersebut ditentukan pada SRS/FRD.

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- User List.
- User Detail.
- Create User.
- Edit User.
- Role List.
- Role Detail.
- Create Role.
- Edit Role.
- Permission Matrix.
- Role Permission Assignment.
- Organization Scope Assignment.
- User Access Summary.
- High-Risk Role Indicator.
- Active / Inactive State.
- Empty State.
- Validation Error.
- Success State.
- Forbidden State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai administrator saya ingin membuat user agar pengguna memiliki identitas yang dapat dikelola. | - User dapat dibuat.<br>- User memiliki role/scope sebelum mendapatkan effective access.<br>- Data user dapat dikelola oleh administrator yang berwenang. | TBD | High — BR-HQ-12 |
| Sebagai administrator saya ingin menetapkan role kepada user agar akses mengikuti fungsi kerja. | - Role dapat diberikan kepada user.<br>- Effective permission berasal dari role yang ditetapkan.<br>- Role tidak memberikan akses di luar fungsi yang ditetapkan. | TBD | High — BR-OPS-01, BR-HQ-12 |
| Sebagai administrator saya ingin mengelola permission pada role agar akses mengikuti prinsip least privilege. | - Permission dapat dikaitkan dengan role.<br>- Permission dapat ditambah/dicabut.<br>- Effective access berubah sesuai permission role. | TBD | High — BR-HQ-12, NBR-06 |
| Sebagai administrator saya ingin menetapkan organization scope agar user hanya dapat mengakses data yang menjadi kewenangannya. | - Scope dapat ditetapkan.<br>- Scope dapat mencakup entity organisasi yang didukung.<br>- Data di luar scope ditolak. | TBD | High — BR-OPS-01, BR-HQ-12 |
| Sebagai bisnis saya ingin memisahkan data antar-brand/franchise sesuai hak akses. | - User hanya dapat melihat data brand yang termasuk scope.<br>- Data brand lain tidak dapat diakses jika tidak memiliki kewenangan. | TBD | High — BR-HQ-13 |
| Sebagai administrator saya ingin mencabut akses user agar user yang tidak lagi berwenang tidak dapat menggunakan sistem. | - User dapat dinonaktifkan.<br>- User inactive tidak memperoleh akses aktif.<br>- Perubahan access dapat ditelusuri pada modul audit sesuai kebutuhan. | TBD | High — NBR-06, BR-OPS-05 |
| Sebagai bisnis saya ingin role berisiko tinggi dapat dikenali agar authentication berlapis dapat diterapkan. | - Role dapat ditandai sebagai role yang membutuhkan authentication berlapis.<br>- Authentication & Access dapat menggunakan informasi tersebut. | TBD | High — BR-OPS-03, NBR-06 |
| Sebagai system saya ingin menghasilkan effective access berdasarkan role, permission, dan scope. | - Effective access merupakan hasil evaluasi role + permission + scope.<br>- Resource di luar hasil evaluasi ditolak. | TBD | High — BR-OPS-01, BR-HQ-12, NBR-06 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| User Created | "User berhasil dibuat." | Toast |
| User Updated | "Data user berhasil diperbarui." | Toast |
| User Deactivated | "User berhasil dinonaktifkan." | Toast |
| Role Created | "Role berhasil dibuat." | Toast |
| Role Updated | "Role berhasil diperbarui." | Toast |
| Permission Assigned | "Permission berhasil diperbarui." | Toast |
| Scope Assigned | "Cakupan akses berhasil diperbarui." | Toast |
| Access Restricted | "Akses user dibatasi berdasarkan role dan cakupan organisasi." | Info |
| High-Risk Role | "Role ini memerlukan autentikasi tambahan sesuai kebijakan keamanan." | Warning |
| Permission Conflict | "Permission ini melebihi cakupan kewenangan yang diizinkan." | Validation |
| Scope Required | "Cakupan organisasi wajib ditentukan." | Validation |
| Forbidden | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." | 403 |

---

# Dependency

## Dependency dari PRD-03

- **PRD-01 Authentication & Access**
  - Membutuhkan role, permission, dan organization scope dari PRD-03 untuk melakukan authorization.
  - **Referensi BRD: BR-OPS-01, BR-HQ-12.**

- **PRD-02 Organization & Outlet Management**
  - Menyediakan organization, brand, region, outlet, dan warehouse yang menjadi konteks scope.
  - **Referensi BRD: BR-HQ-01, BR-HQ-02, BR-HQ-12, BR-HQ-13.**

## Modul yang bergantung pada PRD-03

- **PRD-04 Product & Catalog Management**
  - Memerlukan access control untuk pengelolaan katalog dan harga.

- **PRD-06 POS & Order Management**
  - Memerlukan role dan permission berdasarkan fungsi operasional.

- **PRD-07 Payment Management**
  - Memerlukan pembatasan akses terhadap aktivitas/payment data.

- **PRD-08 Shift & Cash Management**
  - Memerlukan role-based access terhadap shift dan cash.

- **PRD-09 Inventory Management**
  - Memerlukan scope organization/region/outlet/warehouse.

- **PRD-10 Reporting & Dashboard**
  - Memerlukan pembatasan data sesuai scope.

- **PRD-11 Promotion & Discount**
  - Memerlukan role dan scope untuk pengelolaan promotion.

- **PRD-14 Purchasing & Supplier**
  - Memerlukan role dan scope untuk procurement.

- **PRD-15 Finance & Reconciliation**
  - Memerlukan pembatasan akses terhadap data finansial.

- **PRD-16 Approval & Audit**
  - Memerlukan role/permission untuk menentukan siapa yang dapat mengajukan, menyetujui, dan meninjau aktivitas.

- **PRD-18 Integration Management**
  - Memerlukan role dan permission untuk pengelolaan integration.

- **PRD-19 Device Management**
  - Memerlukan role dan scope untuk pengelolaan device/register.

- **PRD-20 Monitoring & Support**
  - Memerlukan role dan scope untuk operational monitoring/support.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-OPS-01 | Akses sistem berdasarkan role dan cakupan entitas organisasi | Background, Scope, User Flow, Acceptance Criteria |
| BR-OPS-03 | Akun pengguna dilindungi kebijakan keamanan termasuk authentication berlapis untuk role berisiko tinggi | Role Management, High-Risk Role, State, Acceptance Criteria |
| BR-OPS-05 | Aktivitas sensitif harus memiliki jejak audit | Dependency, User Story |
| BR-OPS-06 | Kerahasiaan data pelanggan, transaksi, dan keuangan harus dijaga | Access principle / Dependency |
| BR-HQ-12 | Hak akses berdasarkan fungsi kerja dan cakupan organization, region, atau outlet | Background, Scope, Field, User Flow, Acceptance Criteria |
| BR-HQ-13 | Sistem harus dapat memisahkan data antar-brand atau antar-pemilik franchise sesuai hak akses | Organization Scope, User Flow, Acceptance Criteria |
| BR-HQ-03 | Register dan perangkat terdaftar pada setiap outlet | Out of Scope / Dependency PRD-19 |
| BRU-08 | Aktivitas sensitif mencatat pelaku dan informasi yang dipersyaratkan | Out of Scope / Dependency PRD-16 |
| BRU-12 | Akses data dan export mengikuti role serta cakupan organisasi yang sama | Organization Scope / Acceptance Criteria |
| BRU-17 | Persetujuan aktivitas tidak boleh dilakukan oleh pelaku aktivitas | Out of Scope / Dependency PRD-16 |
| NBR-06 | Data dilindungi dan akses mengikuti prinsip least privilege serta authentication berlapis untuk role tertentu | Problem, Scope, Role, Permission, State, Metrics |
| NBR-11 | Jejak audit aktivitas sensitif dapat ditelusuri | Dependency PRD-16 |
| R-06 | Risiko role terlalu permisif dapat membuka peluang fraud atau kebocoran data | Problem Definition |
| AG-08 | Security & Access harus diuji dan disetujui sebagai acceptance gate | Priority, Metrics |

---

# Catatan Penutup

PRD-003 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu**, khususnya requirement yang berkaitan dengan user access, role, function-based access, organization scope, least privilege, dan pemisahan data antar-brand/franchise.

PRD ini menetapkan kebutuhan produk untuk:

- User Management.
- Role Management.
- Permission Management.
- Organization Scope Management.
- Role + Permission + Scope mapping.
- User access lifecycle.
- High-risk role governance.

PRD ini **tidak menetapkan detail teknis** seperti database schema PostgreSQL, endpoint Laravel, middleware implementation, token/session mechanism, permission code final, atau provider MFA.

Detail tersebut akan ditentukan pada SRS/FRD, solution architecture, API contract, data model, dan dokumen teknis implementasi.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu, terutama BR-OPS-01, BR-OPS-03, BR-HQ-12, BR-HQ-13, BRU-12, NBR-06, NBR-11, R-06, dan AG-08.
