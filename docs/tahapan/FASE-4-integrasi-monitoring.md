# FASE 4: Integrasi Platform & Monitoring Operasional

> **Fokus Utama:** Menghubungkan sistem POS dengan ekosistem eksternal (Payment Gateway/QRIS dinamis, integrasi aggregator pesan-antar makanan/marketplace, dan software akuntansi eksternal) serta membangun infrastruktur monitoring kesiapan operasional outlet dan penanganan insiden teknis (*Operational Telemetry & Incident Management*).  
> **Modul Terkait:** FRD-18 (Integration Management), FRD-20 (Monitoring & Operational Support).  
> **Prasyarat:** Fase 0, 1, 2, dan 3 telah selesai dan stabil.  
> **Estimasi Prioritas:** P2 (Scale & Operational Excellence).

---

## 1. Arsitektur Integrasi & Pemantauan Sistem

```mermaid
flowchart LR
    subgraph ExternalEcosystem [Layanan Pihak Ketiga]
        PGW["Payment Gateway / QRIS Dinamis<br>(Midtrans / Xendit)"]
        FoodAggregator["Aggregator Online<br>(GoFood / GrabFood / ShopeeFood)"]
        AccountingERP["Software Akuntansi Eksternal<br>(Accurate / Jurnal.id / SAP)"]
    end

    subgraph IntegrationLayer [FRD-18: Integration Engine]
        CredVault["Credential Vault & Webhook Ingestion"]
        RetryQueue["Dead-Letter & Exponential Backoff Queue"]
    end

    subgraph POSCore [Platform POS Multibranch]
        BackendAPI["Laravel Core API"]
        CashierPOS["Nuxt POS Terminals"]
    end

    subgraph MonitoringLayer [FRD-20: Monitoring & Support]
        OutletReadiness["Kesiapan Outlet (Checklist Buka Toko)"]
        TelemetryServer["Realtime Heartbeat & Status Kasir"]
        IncidentTickets["Tiket Gangguan IT & Eskalasi SLA"]
    end

    ExternalEcosystem <--> IntegrationLayer
    IntegrationLayer <--> POSCore
    CashierPOS --> MonitoringLayer
    MonitoringLayer --> BackendAPI
```

---

## 2. Checklist Tugas Per Modul

### 2.1 Modul 4.1: Integration Management (FRD-18)
*Manajemen konektor API eksternal: Payment Gateway, Aggregator pesanan makanan, ekspor sinkronisasi ke software akuntansi, enkripsi kunci rahasia (API credentials), dan pemantauan status webhook.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `integrations` (`id`, `organization_id`, `provider_type [PAYMENT_GATEWAY, FOOD_AGGREGATOR, ACCOUNTING_ERP, LOGISTICS]`, `provider_name [MIDTRANS, XENDIT, GOFOOD, GRABFOOD, ACCURATE, JURNAL]`, `is_active`, `environment [SANDBOX, PRODUCTION]`, `timestamps`).
  - [ ] Tabel `integration_credentials` (`id`, `integration_id`, `outlet_id [nullable, jika per cabang]`, `credential_key`, `credential_value [encrypted text]`, `timestamps`).
  - [ ] Tabel `integration_logs` (`id`, `integration_id`, `direction [INBOUND_WEBHOOK, OUTBOUND_API]`, `endpoint`, `request_payload [JSON]`, `response_payload [JSON]`, `http_status`, `status [SUCCESS, FAILED, RETRYING]`, `error_message [nullable]`, `created_at`).
  - [ ] Tabel `integration_sync_queues` (`id`, `integration_id`, `action [SYNC_ORDER, SYNC_JOURNAL, SYNC_MENU]`, `payload [JSON]`, `attempts`, `max_attempts`, `next_retry_at [nullable]`, `status [PENDING, PROCESSING, FAILED, COMPLETED]`, `timestamps`).
- [ ] **Security & Credential Management**:
  - [ ] Enkripsi kunci API tingkat aplikasi menggunakan Laravel `Crypt` (AES-256-CBC) pada database.
  - [ ] Verifikasi Signature Webhook: Memvalidasi keaslian signature header dari Payment Gateway atau Aggregator untuk mencegah *spoofing* / permintaan palsu.
- [ ] **Integration Services & Adapters**:
  - [ ] **Payment Gateway Connector**: Implementasi pembuatan Dynamic QRIS dan penanganan notifikasi webhook instan (`settlement`, `expire`, `cancel`).
  - [ ] **Aggregator Ingestion Adapter**: Format standar normalisasi pesanan yang masuk dari GrabFood/GoFood ke dalam format pesanan internal POS.
  - [ ] **Accounting Sync Adapter**: Pengiriman otomatis rekap jurnal transaksi harian ke API software akuntansi eksternal.
  - [ ] Background Worker dengan Exponential Backoff: Jika API pihak ketiga down/gagal merespons, sistem mencoba kembali secara otomatis (1 mnt, 5 mnt, 15 mnt, 1 jam) sebelum masuk ke antrean *Dead Letter Queue*.
- [ ] **API Endpoints**:
  - [ ] CRUD `/api/v1/integrations` (konfigurasi penyedia layanan).
  - [ ] `PUT /api/v1/integrations/{id}/credentials` (simpan API Key / Secret / Merchant ID).
  - [ ] `POST /api/v1/webhooks/payments/{provider}` (endpoint publik penerima notifikasi webhook pembayaran).
  - [ ] `POST /api/v1/webhooks/aggregators/{provider}` (endpoint webhook pesanan masuk dari aggregator).
  - [ ] `GET /api/v1/integrations/logs` (log aktivitas integrasi dan status sinkronisasi).
  - [ ] `POST /api/v1/integrations/queues/{id}/retry` (trigger ulang antrean yang sempat gagal).

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice Integrasi)**:
  - [ ] `pages/admin/integrations/index.vue`: Hub katalog integrasi dengan kartu-kartu penyedia (Midtrans, Xendit, GoFood, Accurate) beserta tombol toggle status aktif.
  - [ ] `pages/admin/integrations/[provider]/setup.vue`: Form input API Key, Secret Token, Merchant ID, dan tombol uji koneksi (*Test Connection*).
  - [ ] `pages/admin/integrations/logs.vue`: Tampilan riwayat transmisi webhook, payload inspeksi JSON, dan tombol eksekusi ulang (*Retry Failed*).

---

### 2.2 Modul 4.2: Monitoring & Operational Support (FRD-20)
*Kesiapan operasional toko sebelum melayani pembeli, telemetri kesehatan perangkat kasir, pemantauan latensi, serta tiket pengaduan insiden teknis toko ke tim IT support pusat.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `outlet_readiness_checklists` (`id`, `outlet_id`, `check_date`, `shift_id [nullable]`, `checked_by`, `status [PASSED, FAILED, WARNING]`, `checks_data [JSON]`, `notes [nullable]`, `created_at`).
  - [ ] Tabel `support_incidents` (`id`, `organization_id`, `outlet_id`, `register_id [nullable]`, `ticket_number`, `category [HARDWARE_PRINTER, NETWORK, POS_CRASH, PAYMENT_FAILURE, INVENTORY_ERROR, OTHER]`, `priority [LOW, MEDIUM, HIGH, CRITICAL]`, `reported_by`, `assigned_to [nullable]`, `title`, `description`, `status [OPEN, INVESTIGATING, ESCALATED, RESOLVED, CLOSED]`, `resolution_notes [nullable]`, `resolved_at [nullable]`, `timestamps`).
  - [ ] Tabel `support_incident_updates` (`id`, `support_incident_id`, `user_id`, `message`, `attachment_url [nullable]`, `created_at`).
- [ ] **Business Logic & Automated Health Checkers**:
  - [ ] **Readiness Evaluator**: Pengecekan otomatis di sistem: apakah shift kasir sudah dibuka? apakah printer terhubung? apakah ada transaksi offline yang belum tersinkron?
  - [ ] **Device Telemetry Collector**: Mengagregasi status sinyal ping perangkat kasir untuk mendeteksi cabang yang mengalami mati listrik / putus koneksi internet secara massal.
  - [ ] **SLA Escalation Alert**: Pengiriman notifikasi email/webhook ke Lead IT Support jika tiket prioritas `CRITICAL` belum ditangani dalam waktu 15 menit.
- [ ] **API Endpoints**:
  - [ ] `GET /api/v1/monitoring/outlets/status` (dashboard status seluruh cabang: Hijau = Siap Operasi, Kuning = Peringatan, Merah = Gangguan).
  - [ ] `POST /api/v1/pos/readiness/submit` (kasir mengonfirmasi daftar kesiapan buka toko).
  - [ ] CRUD `/api/v1/support/incidents` (pelaporan dan penanganan tiket insiden kendala teknis).
  - [ ] `POST /api/v1/support/incidents/{id}/comments` (percakapan riwayat penanganan kendala).

#### Checklist Frontend (Nuxt.js)
- [ ] **Komponen Kasir POS**:
  - [ ] `components/pos/StoreReadinessChecklistModal.vue`: Panduan interaktif pembukaan toko di pagi hari (Cek fisik laci uang, kertas printer, kebersihan area, tes koneksi).
  - [ ] `components/pos/ReportIssueModal.vue`: Tombol "Lapor Masalah IT" langsung di layar kasir untuk membuat tiket gangguan darurat dengan lampiran log perangkat otomatis.
- [ ] **Halaman Web (Backoffice HQ IT Operations)**:
  - [ ] `pages/admin/monitoring/readiness.vue`: Peta status kesiapan buka seluruh cabang nasional secara sekilas.
  - [ ] `pages/admin/monitoring/telemetry.vue`: Status mesin kasir live (CPU, penggunaan memori, versi aplikasi kasir yang terpasang).
  - [ ] `pages/admin/support/incidents/index.vue` & `[id].vue`: Papan Kanban / Tabel tiket pengaduan teknis cabang dengan filter tingkat urgensi dan SLA timer.

---

## 3. Kriteria Selesai Fase 4 (Definition of Done)

- [ ] Pembayaran Dynamic QRIS dari Payment Gateway dapat diterbitkan di layar kasir dan otomatis mendeteksi pelunasan via webhook tanpa perlu klik manual kasir.
- [ ] Pesanan online yang dikirim melalui simulator aggregator makanan dapat masuk langsung ke sistem kasir dan tiket KDS.
- [ ] Kredensial API eksternal tersimpan dalam keadaan terenkripsi aman di database.
- [ ] Seluruh insiden webhook yang gagal memiliki mekanisme retry otomatis dan log transaksi yang dapat diaudit.
- [ ] Kasir dapat menjalankan checklist pembukaan toko dan melaporkan kendala teknis langsung dari terminal POS.
- [ ] Tim IT di kantor pusat dapat memantau cabang mana saja yang sedang online, offline, atau mengalami kendala printer/jaringan.
