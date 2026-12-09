# Panduan Kontribusi

## Alur kerja

1. Buka issue terlebih dahulu untuk perubahan besar atau fitur baru.
2. Buat branch dari `main`.
3. Pastikan perintah berikut lulus sebelum membuka pull request:

   ```bash
   composer lint
   composer analyse
   composer test
   ```

4. Perbarui `CHANGELOG.md` bagian `Unreleased` bila perilaku aplikasi berubah.

## Standar kode

- PHP 8.3 dengan `declare(strict_types=1);` di setiap file.
- PSR-12 lewat Laravel Pint; PHPStan level 6.
- Logika bisnis di Action class (`app/Domain/<Modul>/Actions`), bukan di controller atau komponen Livewire.
- Status dan pilihan tetap memakai PHP enum.
- Otorisasi lewat Policy dan permission; jangan memeriksa nama peran secara langsung.
- Teks antarmuka lewat `lang/id` dengan padanan `lang/en`.
- Setiap aturan bisnis dan permission disertai test.

## Pesan commit

Gunakan [Conventional Commits](https://www.conventionalcommits.org/), misalnya `feat(risks): add risk register`.

## Data

Jangan pernah meng-commit `.env`, kredensial, dump database, atau data PDAM dan pelanggan yang nyata.
