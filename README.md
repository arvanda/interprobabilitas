# Praktikum REST API Laravel & Client Percakapan Karakter AI

Repositori multi-terminal untuk praktikum pengembangan REST API berbasis **Laravel 13 + Sanctum** (`backend/`) dan client percakapan bahasa dengan karakter AI berbasis **Vite** (`frontend/`).

Lihat dokumentasi lengkap dan hasil pengujian pada [LAPORAN.md](./LAPORAN.md).

## Struktur Direktori

```text
.
├── backend/       # Laravel REST API (Port 8000)
├── frontend/      # Client Percakapan Karakter AI (Port 5173)
├── LAPORAN.md     # Laporan praktikum terstruktur
└── README.md
```

## Menjalankan Proyek (Multi-Terminal)

- **Terminal 1 (Backend):**
  ```bash
  cd backend
  php artisan serve --host=127.0.0.1 --port=8000
  ```
- **Terminal 2 (Frontend):**
  ```bash
  cd frontend
  npm run dev
  ```
- **Terminal 3 (Testing):**
  ```bash
  cd backend
  php artisan test
  ```
