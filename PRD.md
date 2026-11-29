# PRD - Pengingat Harga Bertingkat (Price Alerts)

## Masalah
Di WishRadar saat ini, setiap gadget hanya menyimpan satu kolom `target_price` statis. Saat memantau harga gadget, pengguna sering memiliki beberapa tingkat target harga (misalnya target diskon awal, target promo tanggal kembar, dan target harga terendah). Mengubah `target_price` menimpa target sebelumnya sehingga pengguna tidak dapat menyimpan lebih dari satu patokan harga per gadget.

## Penggunanya siapa
Pengguna terdaftar WishRadar yang sudah login (menggunakan token Sanctum) dan sedang memantau gadget pada daftar wishlist miliknya sendiri melalui halaman detail gadget.

## Out of scope
1. Pengiriman notifikasi otomatis melalui email, WhatsApp, Telegram, atau push notification.
2. Pengambilan (scraping) harga otomatis dari toko/marketplace eksternal.
3. Fitur ubah/edit alert; jika ingin mengganti batas harga, pengguna menghapus alert lama lalu membuat yang baru.
4. Pengaturan alert lintas pengguna atau berbagi alert ke pengguna lain.

## Acceptance criteria
1. **Batas maksimal 3 alert per gadget (aturan bisnis non-tabel):** Pengguna yang sudah login dapat menambahkan `threshold_price` (integer > 0) dan `note` (opsional) ke gadget miliknya yang berstatus `wishlist` dan menerima status `201`. Permintaan penambahan alert ke-4 untuk gadget yang sama wajib ditolak dengan status `422`.
2. **Hanya berlaku untuk gadget berstatus `wishlist` (aturan bisnis non-tabel):** Permintaan penambahan alert pada gadget berstatus `purchased` atau `dropped` wajib ditolak dengan status `422`.
3. **Nilai batas harga harus lebih rendah dari harga terkini:** Permintaan penambahan alert dengan `threshold_price >= current_price` gadget wajib ditolak dengan status `422`.
4. **Anti-duplikat per gadget dan isolasi kepemilikan:** Penambahan alert dengan `threshold_price` yang sudah tercatat pada gadget yang sama ditolak `422`; permintaan tanpa token ditolak `401`; permintaan `GET`/`POST`/`DELETE` pada gadget atau alert milik pengguna lain ditolak `404`.
