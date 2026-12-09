# ADR 0001: Bootstrap 5 sebagai framework CSS

- Status: digantikan oleh [ADR 0002](0002-react-inertia-shadcn.md)
- Tanggal: 2026-12-07

## Konteks

BRD bagian 9 merekomendasikan Tailwind CSS untuk frontend. Tim sudah memiliki tema monokrom berbasis Bootstrap 5 (Sass) yang lengkap: layout sidebar dan topbar, kartu statistik, tabel dengan toolbar, badge status, timeline, form, dan halaman login.

## Keputusan

Frontend memakai Bootstrap 5 dengan Sass (`resources/scss/app.scss`), bersama Livewire 3, Alpine.js, Chart.js, dan ikon Lucide. Tailwind tidak dipakai.

## Konsekuensi

- Komponen tema yang sudah ada bisa langsung dipakai tanpa porting.
- Komponen JavaScript Bootstrap (modal, dropdown, toast) tersedia tanpa dependensi tambahan.
- Warna merek diekspos sebagai CSS custom property `--rms-*` agar dapat ditimpa dari konfigurasi aplikasi (OSR-09).
- Bootstrap 5.3 masih memakai `@import` Sass; peringatan deprecation dari dependensi dibungkam di `vite.config.js` sampai Bootstrap merilis versi berbasis `@use`.
