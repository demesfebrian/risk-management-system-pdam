# ADR 0002: React, Inertia, dan shadcn/ui untuk antarmuka

- Status: diterima, menggantikan [ADR 0001](0001-bootstrap-sebagai-framework-css.md)
- Tanggal: 2026-12-08

## Konteks

Pemilik proyek memilih tampilan dan komponen [shadcn/ui](https://github.com/shadcn-ui/ui). shadcn/ui adalah kumpulan komponen React di atas Radix UI dan Tailwind CSS; kodenya disalin ke repo, bukan dipasang sebagai paket. Komponen tersebut tidak bisa dipakai langsung di Blade dan Livewire.

## Keputusan

Antarmuka dipindahkan ke React 19 + TypeScript lewat Inertia.js (inertia-laravel), dengan Tailwind CSS v4 dan komponen shadcn/ui (gaya new-york, warna dasar neutral, mode terang, font Geist). Ikon memakai lucide-react dan grafik memakai Recharts lewat komponen chart shadcn/ui.

Migrasi dilakukan bertahap per modul (selesai): layout, login, dashboard; register risiko dan penilaian; mitigasi dan KRI; insiden, laporan, data master, pengguna, audit trail. Selama transisi, halaman Livewire dan Inertia hidup berdampingan dengan entri Vite terpisah. Setelah semua halaman dimigrasi, Livewire, Bootstrap (Sass), Alpine.js, dan entri Blade lama dihapus; satu-satunya entri adalah esources/css/app.css + esources/js/app.tsx, dan semua tautan memakai kunjungan Inertia.

Aturan arsitektur tetap: logika bisnis di Action, otorisasi lewat Policy dan permission, validasi lewat Form Request. Controller menyiapkan props; teks UI tetap dari `lang/` dan dikirim sebagai props. URL dikirim dari server sebagai props (tanpa Ziggy) agar daftar route tidak terekspos.

## Konsekuensi

- Pemeriksaan tipe `npm run types` (`tsc --noEmit`) ditambahkan ke gerbang kualitas dan CI.
- Test halaman Inertia memakai `assertInertia` pada props, bukan mencocokkan HTML.
- Bundle halaman dipecah per halaman (`import.meta.glob` tanpa `eager`), sehingga Recharts hanya dimuat di halaman yang memakai grafik (dashboard, detail KRI).
- Chart.js dihapus pada tahap 3 karena grafik tren KRI kini memakai Recharts. Bootstrap, Livewire, dan Alpine.js dihapus pada tahap 4e.
- Warna merek tetap berupa CSS custom property (`--primary` dan kawan-kawan) agar dapat ditimpa dari konfigurasi aplikasi (OSR-09).
