# Execution Plan - Fitur Pengingat Harga (Price Alerts)

Rencana implementasi terdiri atas 5 langkah berurutan. Setiap langkah dapat diverifikasi selesai atau gagal secara independen dan dipetakan tepat menjadi satu commit pada branch `feature/price-alerts`.

## Langkah 1: Spesifikasi, ERD, Kontrak API, dan Rencana Kerja
- **File:** `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`
- **Target commit:** `docs: add prd, erd, openapi contract, and execution plan for price alerts`
- **Kriteria selesai:** Keempat file dokumen tersedia di root repository, `PRD.md` maksimal satu halaman dengan empat bagian lengkap serta minimal tiga acceptance criteria yang dapat gagal, `erd.md` selaras dengan migrasi yang akan dibuat, dan `openapi.yaml` mendefinisikan endpoint beserta seluruh status respons (`200`, `201`, `401`, `404`, `422`).
- **Kriteria gagal:** Dokumen belum lengkap, kontrak endpoint/field ambigu, atau langkah pada `plan.md` masih bergantung satu sama lain.

## Langkah 2: Migrasi Database dan Model `PriceAlert`
- **File:** `backend/database/migrations/2026_11_29_000001_create_price_alerts_table.php`, `backend/app/Models/PriceAlert.php`, `backend/app/Models/Gadget.php`
- **Target commit:** `feat: add price_alerts migration and PriceAlert model`
- **Kriteria selesai:** `php artisan migrate` berjalan tanpa error; tabel `price_alerts` memiliki foreign key `gadget_id` (`cascadeOnDelete`), constraint `unique(['gadget_id', 'threshold_price'])`, dan kolom `note` nullable sesuai `erd.md`.
- **Kriteria gagal:** Migrasi error atau constraint database pada `erd.md` tidak ditegakkan di skema.

## Langkah 3: Feature Test Acceptance Criteria (Fase Red / TDD)
- **File:** `backend/tests/Feature/PriceAlertTest.php`
- **Target commit:** `test: add acceptance criteria feature tests for price alerts`
- **Kriteria selesai:** Seluruh skenario acceptance criteria (tambah sukses `201`, penolakan alert ke-4 `422`, penolakan gadget non-wishlist `422`, penolakan `threshold_price >= current_price` `422`, penolakan duplikat `422`, list, hapus, auth `401`, isolasi user `404`) tertulis selaras dengan `openapi.yaml`. Menjalankan `cd backend && php artisan test --filter=PriceAlertTest` terbukti **MERAH** karena endpoint belum diimplementasikan.
- **Kriteria gagal:** Test tidak mencakup acceptance criteria, gagal karena syntax error, atau sudah hijau sebelum implementasi backend ditulis.

## Langkah 4: Implementasi Endpoint Backend API (Fase Green)
- **File:** `backend/app/Http/Controllers/PriceAlertController.php`, `backend/app/Http/Requests/StorePriceAlertRequest.php`, `backend/app/Http/Resources/PriceAlertResource.php`, `backend/routes/api.php`
- **Target commit:** `feat: implement price alerts api controller, validation, and routes`
- **Kriteria selesai:** Menjalankan `cd backend && php artisan test` (termasuk `PriceAlertTest.php`) menghasilkan status **HIJAU** seluruhnya tanpa mengubah file `PriceAlertTest.php` sedikit pun dari Langkah 3.
- **Kriteria gagal:** Ada test yang gagal, validasi aturan bisnis tidak mengembalikan `422`, atau file test harus dimodifikasi agar lulus.

## Langkah 5: Integrasi Frontend dan Verifikasi Docker Compose
- **File:** `frontend/src/views/GadgetDetail.vue`
- **Target commit:** `feat: integrate price alerts management into gadget detail view`
- **Kriteria selesai:** Daftar price alert tampil pada halaman detail gadget, form tambah alert dan tombol hapus berfungsi terhubung ke API beserta tampilan pesan error validasi `422`, `cd frontend && npm run build` lulus tanpa error, dan seluruh container berjalan normal via `docker compose up -d --build`.
- **Kriteria gagal:** Build frontend gagal, error API tidak ditampilkan di UI, atau aplikasi gagal berjalan melalui Docker Compose.
