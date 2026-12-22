# Peran pengguna Saji Baik

Saji Baik mencatat jumlah porsi makanan terjangkau yang benar-benar diambil pelanggan. Setiap dapur memantau stok dan hasil pengambilan sendiri. Admin dapat melihat capaian SDG 2 gabungan seluruh outlet.

| Kegiatan | Pelanggan | Manager Outlet | Admin |
| --- | --- | --- | --- |
| Melihat katalog dan memesan makanan | Ya | Ya | Ya |
| Melihat riwayat pesanan pribadi | Sendiri | Sendiri | Sendiri |
| Mengatur menu harian, stok, dan jadwal pengambilan | Tidak | Outlet tugas | Semua outlet |
| Memproses pengambilan dan mencatat pembayaran | Tidak | Outlet tugas | Semua outlet |
| Melihat ringkasan dan mengunduh laporan SDG 2 | Tidak | Outlet tugas | Semua outlet |
| Mengelola akun, data master outlet, dan tim creator | Tidak | Tidak | Ya |

## Menugaskan manager

1. Masuk sebagai Admin melalui `/admin/masuk`.
2. Buka **Data akun** dan pilih **Tambah akun** atau **Edit**.
3. Pilih peran **Manager Outlet**, tentukan satu outlet aktif, lalu simpan.
4. Manager masuk melalui halaman yang sama. Nama outlet muncul di atas halaman pengelolaan.

Pendaftaran umum selalu menghasilkan akun Pelanggan. Jika outlet dinonaktifkan, akses pengelolaan manager berhenti sampai outlet aktif kembali atau Admin memindahkan penugasan. Perubahan peran atau outlet mengakhiri sesi database akun tersebut.

## Pembaruan aplikasi

Jalankan `php artisan migrate` untuk menambahkan relasi `users.managed_outlet_id` ke `outlets.id`. Akun Admin tetap dikenali melalui `is_admin`. Akun lainnya menjadi Manager Outlet jika memiliki penugasan, atau Pelanggan jika tidak memilikinya. Perintah ini tidak mengganti akun atau pesanan lama.

Untuk menguji batas akses, jalankan `php artisan test --filter=OutletManagerTest`. Data contoh manager hanya dibuat oleh seeder pada lingkungan lokal dan pengujian.
