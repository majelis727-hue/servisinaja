# ServisInAja

Website Laravel untuk layanan instalasi ulang laptop di Siantar. Harga instalasi ulang OS Rp100.000 sudah termasuk kunjungan teknisi. Untuk diagnosis, biaya pemeriksaan dan ongkos kunjungan terpisah; total dikonfirmasi sebelum pengerjaan. Biaya pemeriksaan dikenakan jika pemeriksaan dilakukan. Pembatalan sebelum mitra berangkat tidak dikenai ongkos kunjungan; setelah mitra berangkat, ongkos kunjungan tetap dibayar meski pemeriksaan atau pengerjaan batal. Pekerjaan yang selesai, seperti instalasi atau perbaikan, mendapat garansi 1 minggu sejak kunjungan selesai; diagnosis saja tanpa perbaikan tidak termasuk. Jam respons admin adalah pukul 09.00–17.00 WIB. Pesanan tersimpan di MySQL; pelanggan membayar tunai kepada teknisi saat servis. Chat pelanggan-teknisi tidak digunakan.

## Menjalankan di Windows dengan WampServer

PHP CLI WAMP tersedia di mesin ini pada `C:\wamp64\bin\php\php8.3.28\php.exe`. Jika perintah `php` belum dikenali PowerShell, gunakan path lengkap berikut. MySQL WAMP berjalan di port `3306`; database `servisinaja` dan tabel-tabel Laravel sudah dibuat dengan migrasi.

1. Pastikan layanan WAMP dan MySQL berjalan.
2. Jika menyiapkan proyek di lingkungan baru, buat database `servisinaja` melalui phpMyAdmin, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`. Nilai awal memakai `root` tanpa kata sandi.
3. Jika folder `vendor` belum ada, pasang Composer untuk PHP 8.3 atau lebih baru lalu jalankan `composer install`.
4. Dari folder proyek, jalankan:

   ```powershell
   & "C:\wamp64\bin\php\php8.3.28\php.exe" artisan key:generate
   & "C:\wamp64\bin\php\php8.3.28\php.exe" artisan migrate
   & "C:\wamp64\bin\php\php8.3.28\php.exe" artisan serve
   ```

5. Buka `http://127.0.0.1:8000`.

### Dashboard admin dan mitra

1. Buat hash kata sandi berbeda untuk admin dan setiap mitra melalui `php artisan tinker`, lalu jalankan `Illuminate\Support\Facades\Hash::make('kata-sandi-yang-kuat')` di prompt Tinker.
2. Simpan hasilnya di `.env` dengan nama `ADMIN_PASSWORD_HASH`, `PARTNER_PRIME_COM_PASSWORD_HASH`, `PARTNER_SIANTAR_COMPUTER_PASSWORD_HASH`, dan `PARTNER_CREATIVE_COMPUTER_PASSWORD_HASH`. Jangan gunakan kata sandi yang sama untuk semua akun.
3. Admin masuk melalui `/admin/login` untuk mencari pesanan, menugaskan mitra, menjadwalkan kunjungan, mengirim penawaran biaya diagnosis, membatalkan pesanan, dan melihat notifikasi dalam dashboard.
4. Mitra masuk melalui `/mitra/login`, memilih profilnya, lalu melihat tugas yang ditugaskan kepadanya. Untuk diagnosis, mitra baru dapat memulai pengerjaan setelah pelanggan menyetujui penawaran biaya. Mitra juga dapat menolak tugas dan menandai pesanan selesai.
5. Saat memesan, pelanggan dapat menambahkan keterangan gejala opsional untuk diagnosis. Pelanggan mengisi preferensi tanggal dan waktu kunjungan; preferensi ini belum menjadi jadwal terkonfirmasi. Untuk diagnosis, admin mengirim rincian biaya pemeriksaan dan ongkos kunjungan; pelanggan menyetujui atau menolak penawaran melalui tautan pelacakan. Penolakan otomatis membatalkan pesanan. Mitra menandai saat berangkat, lalu pelanggan dapat melihat status, waktu keberangkatan, dan riwayat yang diperbarui otomatis pada tautan pelacakan rahasia; pelacakan ini tidak memakai lokasi GPS. Pelanggan juga dapat meminta perubahan jadwal sebelum mitra berangkat atau meminta pembatalan. Perubahan dan pembatalan hanya berlaku setelah ditinjau admin.
6. Untuk kehilangan tautan, buka `/lacak-pesanan/pulihkan`, minta kode OTP ke nomor WhatsApp yang digunakan saat memesan, lalu verifikasi kode. Tautan baru akan dibuat untuk semua pesanan pada nomor tersebut dan tautan lama untuk pesanan itu akan dinonaktifkan.

### Notifikasi WhatsApp otomatis

1. Aktifkan WhatsApp Cloud API dan isi `WHATSAPP_ACCESS_TOKEN` serta `WHATSAPP_PHONE_NUMBER_ID` di `.env`. Jangan masukkan kredensial ke source code atau membagikannya melalui chat.
2. Buat dan setujui template autentikasi bernama `tracking_recovery_code` dengan bahasa `id`, body kode OTP, dan tombol OTP salin-kode. Buat template Utility `order_update` berbahasa `id` dengan body positional seperti `Pesanan {{1}}: {{2}}. {{3}}.`. Sesuaikan nama template/bahasa melalui variabel WhatsApp di `.env` bila berbeda.
3. Isi `PARTNER_PRIME_COM_WHATSAPP`, `PARTNER_SIANTAR_COMPUTER_WHATSAPP`, dan `PARTNER_CREATIVE_COMPUTER_WHATSAPP` dengan nomor bisnis mitra format internasional (contoh `62812...`).
4. Pelanggan dapat memilih persetujuan notifikasi otomatis pada formulir pesanan. OTP pemulihan hanya dikirim setelah pelanggan meminta kode secara langsung. Template Meta yang disetujui diperlukan untuk pesan di luar jendela layanan WhatsApp.
5. Pastikan `QUEUE_CONNECTION=database`, jalankan migrasi, lalu jalankan worker secara terus-menerus:

   ```powershell
   php artisan migrate
   php artisan queue:work --queue=notifications,default
   ```

Pesan dienkripsi dalam antrean, dicoba ulang jika pengiriman gagal, dan kegagalan akhir dicatat di log Laravel. Tautan pelacakan hanya disimpan sebagai hash di database.

Saat rekening transfer tersedia, metode pembayaran di alur pemesanan dapat diubah dari tunai ke transfer.

Laravel memakai migrasi di `database/migrations` untuk membuat tabel. Jangan impor `database.sql` ke database yang sama sebelum menjalankan migrasi; file tersebut dipertahankan sebagai skema SQL awal.
