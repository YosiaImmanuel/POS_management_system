# FRD - Unified Multibranch POS Platform - Modul Approval & Audit

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Approval & Audit | PRD-16 (`docs/PRD/PRD-16-approval-audit.md`) | P0 / Must Have — Phase 3 Finance, Omnichannel & CRM (governance approval & audit trail) | Draft |

**Sumber BRD:** BR-OPS-02, BR-OPS-05, BR-POS-25, BR-POS-26, BR-INV-12, BRU-08, BRU-17, BRU-12, NBR-11, KPI-05, AG-08.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk lapisan governance lintas modul — approval workflow (approval request, review, approve/reject, self-approval prevention, approval matrix, approval history) dan audit trail aktivitas sensitif (immutable audit trail, sensitive activity context, audit search & review, exception reporting context).

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-AUD-01 | Approval Inbox | Approval, Approval Status | Approver, Outlet Manager | Web / POS |
| SC-AUD-02 | Approval Detail & Context | Approval Detail, Approval Context (activity, actor, value, reason, source reference) | Approver, Outlet Manager | Web / POS |
| SC-AUD-03 | Approve / Reject Confirmation | Approve Confirmation, Reject Confirmation | Approver | Web / POS |
| SC-AUD-04 | Approval History | Approval History | Approver, Internal Audit, Administrator | Web |
| SC-AUD-05 | Audit Trail List | Audit Trail List, Activity Timeline | Internal Audit, Administrator | Web |
| SC-AUD-06 | Audit Detail | Audit Detail, Actor Information, Source Reference, Approval Reference | Internal Audit, Administrator | Web |
| SC-AUD-07 | Sensitive Activity Reason Input | Reason Input, Approval Required State (Refund / Void / Discount Override / Cash Payout / Stock Variance) | User / Cashier / Ops | Web / POS |
| SC-AUD-08 | Self-Approval Blocked | Self-Approval Blocked, Forbidden | Approver | Web / POS |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-AUD-01 | Sistem harus menyediakan mekanisme approval request ketika aktivitas membutuhkan persetujuan, dengan referensi terhadap aktivitas sumber (actor, source reference, scope, value, alasan bila wajib). | Must | PRD-16 Approval Request | BRU-08, BR-POS-25 | Approval request status menjadi Pending Approval. |
| FR-AUD-02 | Sistem harus menampilkan kepada approver approval request yang menjadi kewenangannya dengan informasi yang cukup untuk mengambil keputusan (aktivitas, actor, nilai, alasan, waktu, source reference, status). | Must | PRD-16 Approval Review | BRU-08 | Hanya request dalam scope & kewenangan approver. |
| FR-AUD-03 | Sistem harus memungkinkan approver berwenang menyetujui request; keputusan approve tercatat (approver, decision, timestamp). | Must | PRD-16 Approve | BRU-17, BRU-12 | Approver divalidasi kewenangannya; bukan actor aktivitas. |
| FR-AUD-04 | Sistem harus memungkinkan approver menolak request; keputusan reject tercatat (approver, decision, timestamp, alasan bila diperlukan) dan aktivitas sumber tidak difinalisasi bila approval wajib. | Must | PRD-16 Reject | BRU-08 | Reject direkam; alasan wajib/opsional sesuai policy (TBD SRS). |
| FR-AUD-05 | Sistem wajib mencegah pelaku aktivitas menyetujui aktivitasnya sendiri (self-approval prevention). | Must | PRD-16 Self-Approval | BRU-17 | Actor ≠ approver; percobaan self-approve ditolak (Forbidden). |
| FR-AUD-06 | Sistem harus mendukung matriks persetujuan yang menentukan siapa berwenang menyetujui jenis aktivitas tertentu. | Must | PRD-16 Approval Matrix | BR-OPS-02 | Matrix dikonfigurasi sesuai kewenangan role & scope. |
| FR-AUD-07 | Sistem harus menentukan siapa dapat mengajukan, menyetujui, dan meninjau aktivitas berdasarkan role & permission yang berasal dari PRD-03 (tanpa mendefinisikan role baru). | Must | PRD-16 Approval Authority | BRU-12 | Scope approval mengikuti organization scope. |
| FR-AUD-08 | Sistem harus mencatat aktivitas sensitif dengan minimal actor, activity, timestamp, value`, reason, approval, dan source reference. | Must | PRD-16 Sensitive Activity Audit Trail | BRU-08 | Traceability lengkap untuk aktivitas sensitif. |
| FR-AUD-09 | Sistem harus merekam jejak audit aktivitas sensitif yang dapat ditelusuri dan tidak dapat diubah secara sembarangan (immutable). | Must | PRD-16 Immutable Audit Trail | BR-OPS-05, NBR-11 | Audit record tidak dapat diedit; mekanisme teknis di technical design. |
| FR-AUD-10 | Sistem harus menerima konteks aktivitas sensitif dari modul lain: refund, void, discount override, cash payout (PRD-06/08) dan approval variance stock opname sebelum posting (PRD-09). | Must | PRD-16 Sensitive Activity Context | BR-POS-25, BR-INV-12 | Aktivitas sumber tetap dimiliki modul masing-masing; PRD-16 menyediakan approval/audit layer. |
| FR-AUD-11 | Sistem harus menyimpan histori keputusan approval (request → submitted → reviewed → approved/rejected) beserta siapa, kapan, decision, dan source request. | Must | PRD-16 Approval History | BRU-08 | Histori lengkap & dapat ditelusuri. |
| FR-AUD-12 | Sistem harus memungkinkan Internal Audit & role berwenang menelusuri audit trail dengan filter (actor, activity, source reference, organization, outlet, date/time, approval status). | Must | PRD-16 Audit Search | BR-OPS-05, BRU-12 | Filter final sesuai SRS; data hanya dalam scope. |
| FR-AUD-13 | Sistem harus menyediakan konteks aktivitas sensitif untuk exception reporting (PRD-10) dan Audit & Exception Report. | Must | PRD-16 Exception Context | BR-POS-26 | Aktivitas sensitif dapat ditandai & masuk report. |
| FR-AUD-14 | Sistem harus mendukung pemenuhan kontrol 100% refund, void, discount override, cash payout, dan adjustment memiliki actor, alasan, dan approval. | Must | PRD-16 KPI-05 | KPI-05 | Coverage aktivitas sensitif terukur; tanpa celah governance. |

---

## 3. Detail Layar

### SC-AUD-02 — Approval Detail & Context

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Activity Type | Enum / Reference | Jenis aktivitas sumber (Refund/Void/etc.) | Ya |
| Source Reference | Reference | Mengacu aktivitas sumber | Ya |
| Actor | Reference | Pelaku aktivitas | Ya |
| Organization Scope | Reference | Mengikuti source activity | Ya |
| Value | Numeric | Nilai aktivitas bila relevan | Kondisional |
| Reason | Text | Alasan aktivitas bila policy mensyaratkan | Kondisional |
| Status | Enum | Lifecycle approval; enum final TBD | Ya |

### SC-AUD-03 — Approve / Reject Confirmation

- Approve → validasi approver → validasi self-approval rule → rekam decision + timestamp.
- Reject → rekam decision (+ alasan bila policy) → aktivitas sumber tidak difinalisasi bila approval wajib.

### SC-AUD-05 — Audit Trail List

- Daftar audit event aktivitas sensitif dalam scope (BRU-12).
- Filter: actor, activity, source reference, organization, outlet, date/time, approval status (filter final SRS).

### SC-AUD-06 — Audit Detail

| Section | Isi | Aturan |
| :---- | :---- | :---- |
| Activity | Jenis aktivitas, timestamp, nilai | Dari BRU-08 |
| Actor | Pelaku aktivitas | Trace |
| Source Reference | Transaksi/request sumber | Trace |
| Approval Reference | Jika membutuhkan approval | Dari PRD-16 |
| Timeline | Alur aktivitas | Dari audit event |

### SC-AUD-07 — Sensitive Activity Reason Input (Source Modules)

- Refund / Void / Discount Override (PRD-06): input reason & approval required state.
- Cash Payout (PRD-08): input reason → approval request.
- Stock Variance (PRD-09): approval sebelum posting (BR-INV-12).

### SC-AUD-08 — Self-Approval Blocked

- Menampilkan pesan "Anda tidak dapat menyetujui aktivitas yang Anda lakukan sendiri." (BRU-17).

---

## 4. Aturan Bisnis & Perhitungan

- **Self-approval (BRU-17):** persetujuan aktivitas tidak boleh dilakukan oleh pelaku aktivitas tersebut.
- **Traceability (BRU-08):** aktivitas sensitif mencatat pelaku, alasan, waktu, nilai, dan approval.
- **Audit trail immutable (BR-OPS-05, NBR-11):** rekaman aktivitas sensitif dapat ditelusuri dan tidak dapat diubah; mekanisme (append-only, event log, hash chain, event sourcing, dll.) → technical design.
- **Approval matrix (BR-OPS-02):** bisnis menetapkan matriks persetujuan untuk setiap aktivitas sensitif; menjadi dasar konfigurasi approval.
- **Otoritas (PRD-03, BRU-12):** siapa yang dapat mengajukan/menyetujui/meninjau mengikuti role, permission, dan organization scope; PRD-16 tidak mendefinisikan role baru.
- **KPI-05:** 100% refund, void, discount override, cash payout, adjustment memiliki actor, alasan, approval.
- **Boundary:** PRD-16 hanya menangani approval/audit context; eksekusi transaksi (refund/void/cash movement/stock opname) tetap pada modul sumber. Multi-level approval, approval by nominal/route, delegation, escalation, SLA, auto-approval, notification, signature → TBD (bukan requirement BRD).

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Approval Required | Warning | "Aktivitas ini memerlukan persetujuan." |
| Approval Submitted | Success | "Permintaan persetujuan berhasil diajukan." |
| Approval Pending | Pending | "Menunggu persetujuan." |
| Approval Approved | Success | "Permintaan berhasil disetujui." |
| Approval Rejected | Error | "Permintaan ditolak." |
| Self Approval | Validation | "Anda tidak dapat menyetujui aktivitas yang Anda lakukan sendiri." |
| Missing Reason | Validation | "Alasan wajib diisi untuk aktivitas ini." |
| Unauthorized Approval | Error | "Anda tidak memiliki kewenangan untuk menyetujui aktivitas ini." |
| Audit Recorded | System | "Aktivitas berhasil dicatat pada audit trail." |
| Audit Detail | Page | "Detail aktivitas" |
| No Approval | Empty | "Tidak ada permintaan persetujuan." |
| No Audit | Empty | "Belum ada aktivitas yang dapat ditampilkan." |
| Approval Error | Error | "Permintaan persetujuan tidak dapat diproses." |
| Source Not Found | Error | "Aktivitas sumber tidak ditemukan." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-AUD-01 | Approval request dibuat dengan actor, source reference, scope, value (jika relevan); status Pending Approval. |
| FR-AUD-02 | Approver melihat request dalam kewenangannya beserta informasi keputusan yang cukup. |
| FR-AUD-03 | Approve tercatat; hanya approver berwenang & bukan actor yang dapat menyetujui. |
| FR-AUD-04 | Reject tercatat; aktivitas sumber tidak difinalisasi bila approval wajib. |
| FR-AUD-05 | Actor tidak dapat menyetujui aktivitasnya sendiri; sistem menolak. |
| FR-AUD-06 | Matriks persetujuan tersedia & menjadi dasar konfigurasi kewenangan. |
| FR-AUD-07 | Determinan ajukan/approve/review mengikuti role & permission PRD-03 beserta scope. |
| FR-AUD-08 | Audit event mencatat actor, activity, timestamp, value, reason, approval, source reference. |
| FR-AUD-09 | Audit trail dapat ditelusuri & tidak dapat diubah secara sembarangan. |
| FR-AUD-10 | Konteks refund/void/discount override/cash payout/stock variance diterima; PRD-16 bukan pemilik transaksi sumber. |
| FR-AUD-11 | Histori keputusan approval dapat ditelusuri (siapa, kapan, decision, source request). |
| FR-AUD-12 | Audit trail dapat dicari/difilter sesuai filter yang disepakati & dalam scope. |
| FR-AUD-13 | Aktivitas sensitif dapat ditandai & masuk exception report (PRD-10). |
| FR-AUD-14 | 100% aktivitas sensitif memiliki actor, alasan, approval (KPI-05). |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-AUD-01 | PRD-16 Approval Request | BRU-08, BR-POS-25 |
| FR-AUD-02 | PRD-16 Approval Review | BRU-08 |
| FR-AUD-03 | PRD-16 Approve | BRU-17, BRU-12 |
| FR-AUD-04 | PRD-16 Reject | BRU-08 |
| FR-AUD-05 | PRD-16 Self-Approval Prevention | BRU-17 |
| FR-AUD-06 | PRD-16 Approval Matrix | BR-OPS-02 |
| FR-AUD-07 | PRD-16 Approval Authority | BRU-12 |
| FR-AUD-08 | PRD-16 Sensitive Activity Audit Trail | BRU-08 |
| FR-AUD-09 | PRD-16 Immutable Audit Trail | BR-OPS-05, NBR-11 |
| FR-AUD-10 | PRD-16 Sensitive Activity Context | BR-POS-25, BR-INV-12 |
| FR-AUD-11 | PRD-16 Approval History | BRU-08 |
| FR-AUD-12 | PRD-16 Audit Search & Review | BR-OPS-05, BRU-12 |
| FR-AUD-13 | PRD-16 Exception Reporting Context | BR-POS-26 |
| FR-AUD-14 | PRD-16 KPI-05 Coverage | KPI-05 |

---

## 8. Batas & Out of Scope

- User/role/permission master & organization scope definition — PRD-03.
- Login, session, authentication — PRD-01.
- Eksekusi refund, void, discount calculation, cash payout, stock opname/adjustment — modul sumber (PRD-06, PRD-08, PRD-09).
- Settlement, reconciliation, accounting posting — PRD-15.
- Device registration & lifecycle — PRD-19.
- Dashboard, report generation & presentation — PRD-10 (PRD-16 menyediakan data audit/approval sebagai source).
- Advanced routing, multi-level approval, approval by nominal, delegation, escalation, SLA, auto-approval, sequential/parallel approval, notification (email/WhatsApp/push), digital signature → TBD (bukan requirement BRD).
- Detail teknis: enum final status approval/decision, format audit payload/schema JSON, hashing, event sourcing, retention, partitioning, API contract → SRS/Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-16; detail teknis ditentukan pada SRS/Technical Design.*