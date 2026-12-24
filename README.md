# RMS - Perumda Air Minum

Aplikasi web manajemen risiko untuk Perumda Air Minum (PDAM), mengikuti siklus ISO 31000:2018: penetapan konteks, identifikasi, penilaian risiko inheren dan residual, persetujuan, mitigasi, pemantauan (KRI dan insiden), serta pelaporan.

Status: tahap awal pengembangan. Fondasi proyek sudah tersedia; modul fungsional menyusul bertahap (lihat `CHANGELOG.md`).

## Tampilan

Tangkapan layar memakai data contoh generik (lihat bagian Data contoh), bukan data nyata.

![Dashboard](docs/screenshots/dashboard.png)

| Register risiko | Detail risiko |
| --- | --- |
| ![Register risiko](docs/screenshots/register-risiko.png) | ![Detail risiko](docs/screenshots/detail-risiko.png) |
| ![Rencana mitigasi](docs/screenshots/rencana-mitigasi.png) | ![Key Risk Indicator](docs/screenshots/key-risk-indicator.png) |
| ![Insiden dan loss event](docs/screenshots/insiden.png) | ![Delegasi approval](docs/screenshots/delegasi-approval.png) |

## Persyaratan

- PHP 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `fileinfo`
- Composer 2
- MySQL 8.x
- Node.js 20 atau lebih baru

## Instalasi

```bash
git clone <url-repositori> rms-perumda-air-minum
cd rms-perumda-air-minum
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`, lalu:

```bash
php artisan migrate --seed
php artisan rms:install
npm run build
php artisan serve
php artisan queue:work
```

`rms:install` menyiapkan peran dan membuat akun Super Admin pertama. Password awal ditampilkan sekali dan wajib diganti saat login pertama. Akun lain dibuat Super Admin dari menu Pengguna; tidak ada registrasi mandiri.

`SESSION_SECURE_COOKIE=true` mengharuskan HTTPS. Untuk pengembangan lokal tanpa HTTPS, isi `false` di `.env`. Atur `APP_DISPLAY_TIMEZONE` sesuai zona waktu PDAM (WIB, WITA, atau WIT).

Notifikasi in-app tersimpan langsung; email notifikasi dikirim oleh `queue:work` ke pengguna yang punya alamat email, memakai pengaturan `MAIL_*` di `.env`. Laporan PDF/Excel juga dibuat oleh `queue:work`. Pengingat tenggat mitigasi, nilai KRI, dan eskalasi approval yang menggantung (batas hari kerja diatur di Data Master > Notifikasi) dikirim `php artisan rms:send-reminders` setiap pagi, dan file laporan yang lebih dari 7 hari dihapus `model:prune`, keduanya lewat scheduler Laravel, jadi di server produksi tambahkan cron berikut:

```text
* * * * * cd /path/ke/rms && php artisan schedule:run >> /dev/null 2>&1
```

Untuk monitoring, arahkan pemeriksa ke `GET /health`: status `ok` atau `degraded` (queue macet atau scheduler mati) menjawab HTTP 200, sedangkan status `down` (basis data, cache, atau penyimpanan gagal) menjawab 503. `php artisan rms:health` menampilkan hasil yang sama di terminal. `/up` bawaan Laravel hanya memeriksa bahwa aplikasi menyala.


## Matriks dan taksonomi BPKP

Instalasi baru berisi 12 kategori BPKP dan sembilan area proses, dengan matriks 5x5 hasil perkalian. Untuk memakai matriks BPKP, yang besarannya diatur per sel:

```bash
php artisan rms:install-bpkp-matrix --activate
```

Pada instalasi lama yang masih memakai kategori sebelumnya, buat backup lalu pindahkan risikonya:

```bash
php artisan rms:install-bpkp-taxonomy                      # kategori lama dinonaktifkan, tidak dihapus
php artisan rms:migrate-risk-taxonomy --sheet=periksa.xlsx # mode uji, menulis lembar untuk diperiksa pemilik risiko
php artisan rms:migrate-risk-taxonomy --decisions=periksa.xlsx --by=<username> --execute
```

Tanpa `--execute` perintah hanya melaporkan. Pemindahan dibatalkan dengan `--undo=<nomor>`. Risiko aktif yang belum dinilai dengan matriks aktif ditandai "Perlu dinilai ulang".

## Backup dan pemulihan

`php artisan rms:backup` dijalankan scheduler setiap hari pukul 02:00 (atur `RMS_BACKUP_TIME`) dan membuat arsip zip berisi dump MySQL serta file privat (lampiran, logo, foto). Setiap Minggu arsip disalin sebagai salinan mingguan. Arsip harian disimpan 30 hari dan mingguan 1 tahun (NFR-07). Server perlu `mysqldump` dan `mysql` pada PATH, atau isi `RMS_MYSQLDUMP_BINARY` dan `RMS_MYSQL_BINARY`.

Arsip ditulis ke `storage/app/backups`; arahkan `RMS_BACKUP_PATH` ke volume terpisah dan salin berkala ke luar server, karena backup di disk yang sama tidak menolong bila server rusak. Isi `RMS_BACKUP_PASSWORD` untuk mengenkripsi arsip (AES-256) dan simpan password itu terpisah dari arsip; tanpa password arsip tidak dapat dipulihkan.

Untuk memulihkan:

```bash
php artisan rms:restore rms-backup-20270322-020000-daily.zip
php artisan migrate
```

Perintah ini meminta konfirmasi, mengaktifkan mode pemeliharaan, menimpa seluruh data dan file privat dengan isi arsip, lalu mengaktifkannya kembali. Gunakan `--password=` bila password arsip berbeda dari `.env`. Jalankan `migrate` bila arsip berasal dari versi aplikasi yang lebih lama. Uji pemulihan di server lain secara berkala.
## Data contoh

Untuk demo atau pengembangan, isi database kosong dengan data contoh generik PDAM (unit, pengguna, risiko, penilaian, mitigasi, KRI, insiden):

```bash
php artisan migrate:fresh --seed
php artisan db:seed --class="Database\Seeders\Demo\DemoDataSeeder"
```

Seeder menolak berjalan di produksi dan dilewati bila data contoh sudah ada. Akun contoh berpassword acak yang tidak ditampilkan; Super Admin dapat mengatur ulang password akun tertentu dari menu Pengguna bila ingin masuk sebagai peran itu. Seluruh nama dan angka adalah rekaan.

## Pengembangan

```bash
composer dev          # server, queue, log, dan Vite sekaligus
composer lint         # Laravel Pint (PSR-12)
composer analyse      # PHPStan (Larastan) level 6
composer test         # Pest
npm run types         # pemeriksaan tipe TypeScript
```

Test memakai database MySQL `rms_testing` (lihat `phpunit.xml`); buat database tersebut sebelum menjalankan test.

## Teknologi

Laravel 13, Inertia.js, React, TypeScript, Tailwind CSS, shadcn/ui, Recharts, spatie/laravel-permission, PhpSpreadsheet, DomPDF. Keputusan antarmuka dicatat di [ADR 0002](docs/adr/0002-react-inertia-shadcn.md).

## Kontribusi dan keamanan

Lihat [CONTRIBUTING.md](CONTRIBUTING.md). Laporkan kerentanan sesuai [SECURITY.md](SECURITY.md), bukan lewat issue publik.

## Lisensi

[MIT](LICENSE)
