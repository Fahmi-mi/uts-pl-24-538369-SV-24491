# ERD - Fitur Pengingat Harga (`price_alerts`)

## Ringkasan Relasi
Setiap record pada tabel `gadgets` dapat memiliki 0 hingga 3 record pada tabel `price_alerts` (relasi one-to-many). Jika sebuah gadget dihapus, seluruh record `price_alerts` terkait ikut terhapus otomatis (`ON DELETE CASCADE`).

```mermaid
erDiagram
    GADGETS ||--o{ PRICE_ALERTS : "has alerts (max 3 in app)"
    GADGETS {
        bigint id PK
        bigint user_id FK
        bigint current_price
        bigint target_price
        enum status
    }
    PRICE_ALERTS {
        bigint id PK
        bigint gadget_id FK
        bigint threshold_price
        varchar note "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

## Definisi Tabel `price_alerts`

| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identifier unik alert |
| `gadget_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> gadgets(id) ON DELETE CASCADE` | Gadget pemilik alert |
| `threshold_price` | `BIGINT UNSIGNED` | `NOT NULL` | Batas harga target alert (Rupiah, bilangan bulat positif) |
| `note` | `VARCHAR(255)` | `NULLABLE` | Catatan singkat opsional untuk target alert |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan terakhir |

## Aturan yang Ditegakkan di Database
1. **Integritas referensial & cascade delete:** `FOREIGN KEY (gadget_id) REFERENCES gadgets(id) ON DELETE CASCADE`.
2. **Keunikan nominal per gadget:** `UNIQUE KEY price_alerts_gadget_id_threshold_price_unique (gadget_id, threshold_price)` agar tidak ada dua alert dengan nilai `threshold_price` identik pada gadget yang sama.
3. **Kolom wajib & opsional:** `gadget_id` dan `threshold_price` wajib terisi (`NOT NULL`), sedangkan `note` bersifat `NULLABLE`.

## Aturan Bisnis yang Ditegakkan di Layer Aplikasi
1. Maksimal 3 baris `price_alerts` per `gadget_id` (diperiksa di `StorePriceAlertRequest` / controller dengan transaction/lock).
2. Status gadget induk pada tabel `gadgets` harus bernilai `wishlist`.
3. Nilai `threshold_price` harus minimal `1` dan lebih kecil dari `gadgets.current_price`.
