# FRD - Unified Multibranch POS Platform - Modul Monitoring & Support

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Monitoring & Support | PRD-20 (`docs/PRD/PRD-20-monitoring-support.md`) | P0 / Must Have — Phase 1 Core POS & HQ (operational monitoring & incident handling); SLA & compatibility monitoring = P1 | Draft |

**Sumber BRD:** BR-HQ-11, BR-OPS-13, BR-OPS-16, NBR-01, NBR-04, NBR-08, NBR-10, NBR-11, BRU-01, BRU-08, BRU-12, KPI-01, KPI-05.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk operational visibility dan penanganan insiden — operational monitoring, outlet readiness monitoring (status perangkat, koneksi, versi konfigurasi), device status monitoring, connectivity monitoring, configuration version monitoring, incident management & lifecycle, support & escalation, operational issue tracking, serta monitoring overview.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-MON-01 | Monitoring Dashboard | Monitoring Overview, Status Outlet/Device/Incident | Management / HQ, Operations | Web |
| SC-MON-02 | Outlet Readiness List | Outlet Readiness List, Device Status, Connectivity Status, Configuration Version | Management / HQ, Operations, IT/Support | Web |
| SC-MON-03 | Outlet Readiness Detail | Outlet Readiness Detail, Device Status, Connectivity Status, Configuration Version, Last Updated | Operations, IT/Support, Outlet Manager | Web |
| SC-MON-04 | Incident List | Incident List, Operational Issue Tracking, Active Incident | IT / Support, Management / HQ | Web |
| SC-MON-05 | Incident Detail | Incident Detail, Incident Timeline, Incident Resolution, Incident Closure | IT / Support, Operations | Web |
| SC-MON-06 | Create / Assign / Escalate Incident | Create Incident, Assign Incident, Escalation | IT / Support | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-MON-01 | Sistem harus membatasi akses data monitoring & support sesuai role, permission, dan organization scope. | Must | PRD-01, PRD-03, BRU-12 | BRU-12 | Data monitoring hanya dalam scope; 403 untuk user tanpa hak. |
| FR-MON-02 | Sistem harus menyediakan mekanisme operational monitoring agar kondisi operasional (outlet, device, koneksi, konfigurasi, incident) dapat diketahui. | Must | PRD-20 Operational Monitoring | BR-OPS-16 | Monitoring mechanism tersedia & dapat dikonsumsi user operasional. |
| FR-MON-03 | Sistem harus menampilkan kesiapan outlet minimal dari status perangkat, status koneksi, dan versi konfigurasi. | Must | PRD-20 Outlet Readiness | BR-HQ-11 | Ketiga aspek readiness tampil per outlet. |
| FR-MON-04 | Sistem harus menampilkan status device yang berasal dari PRD-19 Device Management. | Must | PRD-20 Device Status | BR-HQ-11 | Device status mengikuti data PRD-19. |
| FR-MON-05 | Sistem harus menampilkan status konektivitas outlet/device bila informasi tersedia dari mekanisme monitoring. | Must | PRD-20 Connectivity Monitoring | BR-HQ-11 | Status koneksi ditampilkan; cara ukur final di SRS. |
| FR-MON-06 | Sistem harus menampilkan versi konfigurasi yang digunakan outlet untuk mengetahui kesesuaian konfigurasi. | Must | PRD-20 Configuration Version | BR-HQ-11 | Versi konfigurasi outlet ditampilkan & dapat dibandingkan. |
| FR-MON-07 | Sistem harus mendukung pencatatan incident operasional (identitas, sumber/area, waktu, status, severity bila ditentukan, PIC, catatan penanganan). | Must | PRD-20 Incident Management | BR-OPS-16 | Incident memiliki data minimal; detail field TBD. |
| FR-MON-08 | Sistem harus mendukung lifecycle incident (Detected → Reported → Assigned → Investigating → Resolved → Closed). | Must | PRD-20 Incident Lifecycle | BR-OPS-16 | Status diperbarui sesuai lifecycle; enum final disepakati SRS. |
| FR-MON-09 | Sistem harus mendukung proses support & eskalasi incident sesuai model dukungan dan jalur eskalasi yang disepakati. | Must | PRD-20 Support & Escalation | BR-OPS-13 | Incident dapat dieskalasi; PIC/owner diperbarui. |
| FR-MON-10 | Sistem harus menyediakan informasi tingkat layanan yang disepakati (SLA) untuk penanganan incident. | Should | PRD-20 Service Level | BR-OPS-13 | Detail SLA & escalation matrix final TBD. |
| FR-MON-11 | Sistem harus memantau incident yang belum selesai berdasarkan status (Open / In Progress / Escalated / Resolved / Closed). | Must | PRD-20 Issue Tracking | BR-OPS-16 | Active incident tampil dengan status & PIC; enum final TBD. |
| FR-MON-12 | Sistem harus menyediakan monitoring overview (jumlah outlet/device bermasalah, incident aktif & dieskalasi, status konektivitas & konfigurasi). | Must | PRD-20 Monitoring Overview | BR-OPS-16, BR-HQ-11 | Metric overview sesuai kebutuhan monitoring yang disepakati. |
| FR-MON-13 | Sistem harus mendukung pemenuhan availability layanan cloud kritis minimal 99,9% per bulan di luar maintenance terjadwal. | Must | PRD-20 Availability | NBR-01 | Availability terpantau & dilaporkan (NBR-01). |
| FR-MON-14 | Sistem harus mendukung pemantauan perangkat/browser/OS/printer/scanner/KDS/terminal pembayaran yang didukung dan terdokumentasi. | Should | PRD-20 Compatibility Monitoring | NBR-10 | Perangkat didukung terdokumentasi & dapat dipantau. |
| FR-MON-15 | Sistem tidak boleh menjadikan incident log sebagai pengganti audit trail; aktivitas sensitif tetap tercatat sesuai PRD-16 & BRU-08. | Must (kecuali) | PRD-20 Audit Boundary | BRU-08, NBR-11 | Audit trail tetap milik PRD-16; incident hanya konteks support. |

---

## 3. Detail Layar

### SC-MON-02/03 — Outlet Readiness List & Detail

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Outlet | Reference | Mengacu outlet valid (PRD-02) | Ya |
| Device Status | Status | Mengikuti PRD-19 | Ya |
| Connectivity Status | Enum | Status koneksi; enum final TBD | Ya |
| Configuration Version | Version | Versi konfigurasi outlet | Ya |
| Overall Readiness | Status | Formula final TBD | Tidak |
| Last Updated | Datetime | Timestamp monitoring | Ya |

### SC-MON-04 — Incident List

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Incident ID | Identifier | Unik | Ya |
| Title / Description | Text | Ringkas & jelas | Ya |
| Source | Enum / Reference | Outlet / Device / Integration / System / TBD | Ya |
| Status | Enum | Mengikuti lifecycle incident | Ya |
| Priority / Severity | Enum | Final TBD | Kondisional |
| Assigned To | Reference | PIC support/owner | Kondisional |

### SC-MON-05 — Incident Detail

- Timeline: Detected → Reported → Assigned → Investigating → Resolved → Closed.
- Resolution: input catatan penanganan → Resolved → Closed (reopen jika policy mengizinkan).

### SC-MON-06 — Create / Assign / Escalate Incident

- Create → Classify/Prioritize → Assign Support → Investigate → Escalate bila tidak dapat diselesaikan → Resolve → Close (BR-OPS-16, BR-OPS-13).

---

## 4. Aturan Bisnis & Perhitungan

- **Outlet readiness (BR-HQ-11):** monitoring kesiapan outlet mencakup status perangkat, koneksi, dan versi konfigurasi.
- **Operational monitoring (BR-OPS-16):** operasional dipantau melalui mekanisme monitoring dan proses penanganan insiden yang disepakati.
- **Support & escalation (BR-OPS-13):** tersedia model dukungan, jalur eskalasi, dan tingkat layanan yang disepakati; SLA & escalation matrix final TBD.
- **Availability (NBR-01):** layanan cloud kritis ≥ 99,9% per bulan di luar maintenance terjadwal.
- **Supportability (NBR-10):** perangkat/browser/OS/printer/scanner/KDS/terminal pembayaran yang didukung didokumentasikan & dapat dipantau.
- **Boundary:** PRD-20 hanya lapisan monitoring/support; owner data tetap pada modul sumber (outlet PRD-02, device PRD-19, sync PRD-17, integration PRD-18, audit PRD-16). Incident log tidak menggantikan audit trail.
- Detail teknis: teknologi monitoring (APM, log, uptime, metrics, heartbeat, alerting, observability), monitoring interval, severity/priority enum, SLA angka, escalation level, support team structure → SRS / FRD / Solution Architecture / Technical Design / operational support policy.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Monitoring Healthy | Dashboard | "Semua kondisi operasional terpantau normal." |
| Outlet Ready | Status | "Outlet siap beroperasi." |
| Device Issue | Warning | "Terdapat perangkat yang memerlukan perhatian." |
| Connection Issue | Warning | "Koneksi outlet mengalami gangguan." |
| Configuration Issue | Warning | "Versi konfigurasi outlet perlu diperiksa." |
| Incident Created | Toast | "Incident berhasil dibuat." |
| Incident Assigned | Toast | "Incident berhasil ditugaskan." |
| Incident Escalated | Toast | "Incident berhasil dieskalasikan." |
| Incident Resolved | Toast | "Incident ditandai sebagai selesai." |
| Incident Closed | Toast | "Incident berhasil ditutup." |
| No Incident | Empty | "Tidak ada incident aktif." |
| No Monitoring Data | Empty | "Data monitoring belum tersedia." |
| Monitoring Error | Error | "Data monitoring tidak dapat dimuat." |
| Access Restricted | Error | "Anda tidak memiliki hak akses untuk melihat data monitoring ini." |
| Support Escalation | Warning | "Incident ini memerlukan penanganan lebih lanjut." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-MON-01 | Akses monitoring hanya untuk user berwenang dalam scope. |
| FR-MON-02 | Kondisi operasional (outlet/device/koneksi/konfigurasi/incident) dapat dipantau. |
| FR-MON-03 | Kesiapan outlet menampilkan status perangkat, koneksi, & versi konfigurasi. |
| FR-MON-04 | Status device ditampilkan sesuai data PRD-19. |
| FR-MON-05 | Status konektivitas ditampilkan bila tersedia. |
| FR-MON-06 | Versi konfigurasi outlet ditampilkan & dapat dibandingkan. |
| FR-MON-07 | Incident dapat dibuat dengan data minimal (ID, deskripsi, status, PIC). |
| FR-MON-08 | Status incident mengikuti lifecycle sampai Closed. |
| FR-MON-09 | Incident dapat dieskalasi sesuai jalur eskalasi; PIC/owner diperbarui. |
| FR-MON-10 | Informasi tingkat layanan (SLA) tersedia sesuai kesepakatan. |
| FR-MON-11 | Active incident dapat dipantau dengan status & PIC. |
| FR-MON-12 | Monitoring overview menampilkan ringkasan outlet/device bermasalah & incident aktif. |
| FR-MON-13 | Availability layanan kritis ≥ 99,9% per bulan (NBR-01). |
| FR-MON-14 | Perangkat didukung terdokumentasi & dapat dipantau (NBR-10). |
| FR-MON-15 | Incident log tidak menggantikan audit trail; aktivitas sensitif tetap di PRD-16. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-MON-01 | PRD-20 Dependency (PRD-01/03) | BRU-12 |
| FR-MON-02 | PRD-20 Operational Monitoring | BR-OPS-16 |
| FR-MON-03 | PRD-20 Outlet Readiness Monitoring | BR-HQ-11 |
| FR-MON-04 | PRD-20 Device Status Monitoring | BR-HQ-11 |
| FR-MON-05 | PRD-20 Connectivity Monitoring | BR-HQ-11 |
| FR-MON-06 | PRD-20 Configuration Version Monitoring | BR-HQ-11 |
| FR-MON-07 | PRD-20 Incident Management | BR-OPS-16 |
| FR-MON-08 | PRD-20 Incident Lifecycle | BR-OPS-16 |
| FR-MON-09 | PRD-20 Support & Escalation | BR-OPS-13 |
| FR-MON-10 | PRD-20 Service Level | BR-OPS-13 |
| FR-MON-11 | PRD-20 Operational Issue Tracking | BR-OPS-16 |
| FR-MON-12 | PRD-20 Monitoring Overview | BR-OPS-16, BR-HQ-11 |
| FR-MON-13 | PRD-20 Availability | NBR-01 |
| FR-MON-14 | PRD-20 Compatibility Monitoring | NBR-10 |
| FR-MON-15 | PRD-20 Audit Boundary | BRU-08, NBR-11 |

---

## 8. Batas & Out of Scope

- Login, session, authentication — PRD-01; CRUD organization/brand/region/outlet — PRD-02; user/role/permission — PRD-03.
- Approval workflow & audit trail platform — PRD-16; device registration/activation & lifecycle — PRD-19; offline transaction & sync engine — PRD-17; provider integration & credential — PRD-18.
- Remote hardware repair, remote desktop/control device, penggantian hardware, asset procurement, network engineering, infrastruktur cloud detail, teknologi observability/incident automation tertentu — tidak termasuk.
- Automated alerting, remote device control, advanced observability, AI incident detection → TBD (bukan requirement BRD).
- Detail teknis: teknologi monitoring (application/log/uptime/metrics/heartbeat/alerting/APM/observability), monitoring interval, severity/priority enum, SLA angka, escalation level, support team structure, ticket numbering, uptime formula, alert threshold → SRS / FRD / Solution Architecture / Technical Design / operational support policy.

*Dokumen ini adalah turunan fungsional dari PRD-20; detail teknis ditentukan pada SRS/Technical Design.*