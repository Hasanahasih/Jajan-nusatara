JAJAN NUSANTARA (PHP + MySQL)
=============================
CARA PALING MUDAH (Windows + XAMPP sudah terinstall):
1. Extract zip, lalu klik 2x file  jalankan.bat
2. Browser terbuka otomatis di http://localhost:8000
   (MySQL dinyalakan otomatis, database dibuat otomatis saat pertama dibuka.)
3. Biarkan jendela hitam tetap terbuka selama website dipakai.

CARA LAIN (lewat Apache XAMPP):
1. Start Apache dan MySQL di XAMPP Control Panel.
2. Taruh folder ini di C:\xampp\htdocs\ dengan nama: jajannusantara
3. Buka http://localhost/jajannusantara/

Kalau muncul "Not Found" di localhost:8000, artinya server dijalankan dari folder yang salah.
Pakai jalankan.bat (otomatis masuk ke folder yang benar).

Akun demo:
  Pembeli : pembeli@jajan.id / pembeli123
  Penjual : sari@jajan.id / sari123  (juga dedi@jajan.id / dedi123, official@jajan.id / official123)
  Admin   : admin@jajan.id / admin123

Fitur: 16 kategori, varian produk, ulasan pembeli, pembayaran QRIS / Virtual Account / e-wallet / COD (simulasi),
status pesanan + lacak resi, voucher, gratis ongkir, upload foto produk.
Kalau MySQL punya password, ubah di config.php (DB_PASS).
