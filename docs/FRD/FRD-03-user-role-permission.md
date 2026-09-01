# FRD - Unified Multibranch POS Platform - Modul User, Role & Permission

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| User, Role & Permission | PRD-03 (`docs/PRD/PRD-03-user-role-permission.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-OPS-01, BR-OPS-03, BR-HQ-12, BR-HQ-13, BRU-12, NBR-06, NBR-11, AG-08, R-06, BRU-17.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk user management, role management, permission management, organization scope, mapping role+permission+scope (effective access), lifecycle akses pengguna, dan governance role berisiko tinggi.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-URP-01 | User List | User Management | Administrator | Web |
| SC-URP-02 | User Detail / Edit User | User Management | Administrator | Web |
| SC-URP-03 | Create User | User Management | Administrator | Web |
| SC-URP-04 | User Access Summary | Role + Scope Mapping | Administrator | Web |
| SC-URP-05 | Role List | Role Management | Administrator | Web |
| SC-URP-06 | Create / Edit Role | Role Management | Administrator | Web |
| SC-URP-07 | Permission Matrix | Permission Management | Administrator | Web |
| SC-URP-08 | Role Permission Assignment | Permission Management | Administrator | Web |
| SC-URP-09 | Organization Scope Assignment | Organization Scope | Administrator | Web |
| SC-URP-10 | Deactivate User Confirmation | User Access Lifecycle | Administrator | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-URP-01 | Sistem harus menyediakan pengelolaan user (buat, lihat, ubah, status, nonaktifkan). | Must | BR-HQ-12 | — | Identifier unik; field wajib terisi. |
| FR-URP-02 | Sistem harus mewajibkan penentuan role dan organization scope sebelum user memperoleh effective access. | Must | BR-OPS-01, BR-HQ-12 | — | User tanpa role/scope tidak mendapatkan akses. |
| FR-URP-03 | Sistem harus menyediakan pengelolaan role (buat, lihat, ubah, status, high-risk flag). | Must | BR-OPS-01, BR-HQ-12 | NBR-06 | Role tidak boleh memberikan akses melebihi fungsi kerja. |
| FR-URP-04 | Sistem harus menyediakan pengelolaan permission dan penugasan permission ke role. | Must | BR-HQ-12, NBR-06 | NBR-06 | Permission sesuai fungsi; dapat ditambah/dicabut. |
| FR-URP-05 | Sistem harus menetapkan organization scope pada level organization, region, atau outlet. | Must | BR-OPS-01, BR-HQ-12, BR-HQ-13 | — | Scope harus mengacu entity yang valid (PRD-02). |
| FR-URP-06 | Sistem harus mengevaluasi effective access = role + permission + organization scope. | Must | BR-OPS-01, BR-HQ-12, NBR-06 | — | User tidak boleh mendapat akses hanya dari role bila scope tidak sesuai. |
| FR-URP-07 | Sistem harus memisahkan data antar-brand/franchise sesuai hak akses. | Must | BR-HQ-13 | — | Data brand di luar scope tidak dapat diakses. |
| FR-URP-08 | Sistem harus mendukung siklus hidup akses user (dibuat, role/scope diubah, dinonaktifkan). | Must | BR-HQ-12, NBR-06 | — | User inactive tidak dapat menggunakan akses. |
| FR-URP-09 | Sistem harus menandai role berisiko tinggi untuk autentikasi berlapis. | Must | BR-OPS-03, NBR-06 | — | Flag high-risk menjadi masukan modul authentication. |
| FR-URP-10 | Sistem harus menjaga identitas pelaku perubahan akses untuk kebutuhan audit. | Must | BR-OPS-05, NBR-11 | BRU-08 | Perubahan role/scope mencatat pelaku. |
| FR-URP-11 | Sistem harus mencegah persetujuan atas aktivitas oleh pelaku aktivitas itu sendiri (diteruskan ke PRD-16). | Must | BR-OPS-02, BRU-17 | BRU-17 | Self-approval ditolak. |

---

## 3. Detail Layar

### SC-URP-01 — User List

| Elemen | Tipe | Aturan & Validasi | State Tampilan |
| :---- | :---- | :---- | :---- |
| Daftar user | Tabel | Menampilkan identifier, nama, role, scope, status | Default / Empty / Loading |
| Pencarian user | Input teks | Filter nama/identifier | — |
| Tombol Create User | Button | Buka SC-URP-03 | — |
| Aksi per baris | Button (View/Edit/Deactivate) | Buka detail / nonaktifkan | — |
| Indikator High-Risk Role | Badge | Ditampilkan bila role berisiko tinggi | — |

### SC-URP-03 — Create User

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| User Identifier | Text/Email | Unik; format final TBD | Ya |
| Display Name | Text | Nama tampilan | Ya |
| Role | Select | Harus role aktif | Ya |
| Organization Scope | Select | Organization/Region/Outlet valid | Ya |
| Status | Select | Active default | Ya |

Perilaku: simpan → validasi role+scope → user eligible authentication. User tanpa role/scope tidak dapat di-save.

### SC-URP-05 / SC-URP-06 — Role List / Create-Edit Role

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Role Name | Text | Menggambarkan fungsi kerja | Ya |
| Description | Textarea | Penjelasan tujuan role | Tidak |
| Permissions | Multi-select | Permission sesuai fungsi role | Ya |
| High-Risk | Switch | Menandai autentikasi berlapis | TBD |
| Status | Select | Active/Inactive | Ya |

### SC-URP-07 — Permission Matrix

Menampilkan matriks permission per role per modul; perubahan permission langsung memperbarui effective access role.

### SC-URP-09 — Organization Scope Assignment

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Scope Type | Organization / Region / Outlet |
| Scope Reference | Harus entity valid dari PRD-02 |
| Simpan | Perbarui effective access user |

### SC-URP-10 — Deactivate User Confirmation

Konfirmasi → status user menjadi inactive → akses tidak dapat digunakan; role & scope tetap tersimpan sebagai histori.

---

## 4. Aturan Bisnis & Perhitungan

- **NBR-06:** least privilege; role tidak memberikan akses melebihi fungsi kerja.
- **BRU-12:** akses data dan ekspor mengikuti role dan cakupan organisasi yang sama.
- **BRU-17:** persetujuan tidak boleh dilakukan oleh pelaku aktivitas.
- Evaluasi akses: `Effective Access = Permission(role) AND OrganizationScope(user)`.
- Tidak ada perhitungan numerik lain; seluruh aturan bersifat kontrol akses.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| User Created | Toast | "User berhasil dibuat." |
| User Updated | Toast | "Data user berhasil diperbarui." |
| User Deactivated | Toast | "User berhasil dinonaktifkan." |
| Role Created / Updated | Toast | "Role berhasil dibuat/diperbarui." |
| Permission Assigned | Toast | "Permission berhasil diperbarui." |
| Scope Assigned | Toast | "Cakupan akses berhasil diperbarui." |
| High-Risk Role | Warning | "Role ini memerlukan autentikasi tambahan sesuai kebijakan keamanan." |
| Permission Conflict | Validation | "Permission ini melebihi cakupan kewenangan yang diizinkan." |
| Scope Required | Validation | "Cakupan organisasi wajib ditentukan." |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-URP-01 | User dapat dibuat/lihat/ubah/dinonaktifkan oleh administrator berwenang. |
| FR-URP-02 | User tanpa role atau scope tidak memperoleh akses aktif. |
| FR-URP-03 | Role dapat dibuat/ubah; akses role tidak melebihi fungsi kerja. |
| FR-URP-04 | Permission dapat ditugaskan ke role; perubahan mengubah effective access. |
| FR-URP-05 | Scope dapat ditetapkan di level organization/region/outlet. |
| FR-URP-06 | Akses hanya diberikan bila role+permission+scope memenuhi. |
| FR-URP-07 | Data brand di luar scope pengguna tidak dapat diakses. |
| FR-URP-08 | User inactive tidak dapat menggunakan akses; histori role/scope tersimpan. |
| FR-URP-09 | Role berisiko tinggi dikenai autentikasi berlapis. |
| FR-URP-10 | Perubahan akses mencatat identitas pelaku. |
| FR-URP-11 | Self-approval ditolak sesuai BRU-17. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-URP-01 s.d. 04 | PRD-03 User, Role, Permission | BR-HQ-12, NBR-06 |
| FR-URP-05, 06, 07 | PRD-03 Scope & Mapping | BR-OPS-01, BR-HQ-12, BR-HQ-13 |
| FR-URP-08, 10 | PRD-03 Lifecycle & Audit | BR-HQ-12, NBR-06, BR-OPS-05, BRU-08, NBR-11 |
| FR-URP-09 | PRD-03 High-Risk Role | BR-OPS-03, NBR-06 |
| FR-URP-11 | PRD-03 Self-approval context | BR-OPS-02, BRU-17 |

---

## 8. Batas & Out of Scope

- Login/credential dan session (PRD-01).
- Struktur organization/brand/region/outlet (PRD-02).
- Approval workflow & audit trail detail (PRD-16).
- Device access management (PRD-19).
- Daftar permission per endpoint API, implementasi JWT/Sanctum, provider MFA (SRS/Technical Design).

*Dokumen ini adalah turunan fungsional dari PRD-03; detail teknis ditentukan pada SRS/Technical Design.*
