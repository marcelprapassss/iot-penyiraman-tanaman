Backend REST API dan dashboard monitoring berbasis web untuk proyek mata kuliah **Proyek Informatika**, Program Studi S1 Teknik Informatika, Universitas Semarang (2026).

## Tim Pengembang
- Marcel Prapas Krissanta (G.231.23.0014)
- Izzan Faris Prasetyo (G.231.23.0058)
- Agung Dwi Susilo (G.231.22.0038)

## Teknologi
- Backend: PHP Native (8.1+)
- Database: MySQL / MariaDB
- Frontend Dashboard: Tailwind CSS (Play CDN) & Chart.js

## Endpoint API
- `GET /api/v1/device/config` — Ambil konfigurasi ambang batas (header `X-Device-Token`)
- `POST /api/v1/readings` — Kirim pembacaan sensor kelembapan & status relay (header `X-Device-Token`)
- `POST /api/v1/watering-logs` — Kirim riwayat siklus penyiraman selesai (header `X-Device-Token`)
- `GET /api/v1/dashboard` — Data JSON untuk dashboard web
- `POST /api/v1/settings` — Ubah parameter `threshold_min`, `threshold_max`, dan `max_watering_sec`

## Cara Menjalankan di Lokal
1. Import database `schema.sql` (dan `seed_dummy.sql` jika ingin data uji).
2. Salin `config.example.php` menjadi `config.php`, lalu sesuaikan kredensial database.
3. Jalankan server lokal:
   ```bash
   php -S 0.0.0.0:8000 router.php
4. Buka http://localhost:8000 di browser.