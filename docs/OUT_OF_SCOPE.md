# Registry Fitur Di Luar Scope Dokumen

Dokumen ini adalah daftar resmi fitur yang **sengaja diimplementasikan di luar ruang lingkup PRD/FRD/BRD**. Tujuannya agar fitur non-requirement tetap terlacak dan tidak dianggap bagian dari kontrak dokumen.

## Aturan penandaan

- Setiap fitur OOS memiliki ID unik: `OOS-001`, `OOS-002`, dst.
- Setiap file yang terkait fitur OOS wajib diberi komentar: `[OOS-001] <ringkasan> — lihat docs/OUT_OF_SCOPE.md`.
- Commit yang menambahkan/mengubah fitur OOS sebaiknya memakai prefix `[OOS-001]`.
- Dokumen PRD/FRD/BRD **tidak diubah** hanya untuk mencatat fitur OOS.

## Daftar fitur

| ID | Fitur | Alasan | Tanggal | File Terkait | Status |
| :-- | :---- | :----- | :------ | :----------- | :----- |
| OOS-001 | Role `KDS_DISPLAY` (read-only, tanpa PIN) | Role display-only tidak tercantum di PRD-03/FRD-03; kebutuhan operasional TV dapur | 2026-10-31 | `backend/database/seeders/KdsDisplayRoleSeeder.php`, `backend/routes/api.php`, `frontend/app/middleware/auth.global.ts`, `frontend/app/pages/login/index.vue`, `frontend/app/pages/login/pin.vue`, `frontend/app/pages/admin/users.vue` | Aktif |

## Template entri baru

```md
| OOS-XXX | Nama fitur | Alasan kebutuhan | YYYY-MM-DD | daftar file | Aktif |
```
