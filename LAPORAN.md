# Laporan Praktikum Pengembangan REST API Laravel & Client Percakapan AI

## 1. Ringkasan Arsitektur & Batasan Sistem

Proyek ini memisahkan tanggung jawab **Backend REST API** dan **Frontend/Client Percakapan Bahasa Karakter AI** ke dalam dua direktori terpisah agar tidak terjadi bentrok port, dependensi, maupun proses pengembangan:

| Komponen | Direktori | Teknologi | Port | Tanggung Jawab |
| :--- | :--- | :--- | :--- | :--- |
| **Backend REST API** | `backend/` | Laravel 13 + Sanctum + SQLite | `8000` | Authentication (Bearer Token), Authorization (Policy), CRUD Karakter & Percakapan, Validation (`FormRequest`), generasi balasan teks & catatan latihan bahasa (`LanguageTutorReplyService`), Unit & Feature Testing. |
| **Frontend Client** | `frontend/` | Vite + Vanilla ES Modules | `5173` | Antarmuka login/register, pengelolaan karakter AI, sesi percakapan bahasa, tampilan avatar emoji karakter, dan penanganan error JSON (`401`, `403`, `422`). |

> **Batasan Teknis:** Backend Laravel murni melayani pertukaran data REST API JSON dan logika teks tutor bahasa. Tidak ada rendering 3D maupun integrasi VTube Studio di sisi backend.

---

## 2. Alur Kerja Multi-Terminal

| Terminal | Direktori Kerja (`cwd`) | Port | Perintah Utama | Peran |
| :--- | :--- | :--- | :--- | :--- |
| **Terminal 1 (Backend Server)** | `backend/` | `8000` | `php artisan serve --host=127.0.0.1 --port=8000` | Menjalankan server REST API Laravel secara persisten. |
| **Terminal 2 (Frontend & Git)** | `frontend/` (dev) & root `.` (Git) | `5173` | `npm run dev` dan perintah `git` | Menjalankan client percakapan AI dan mengelola repositori Git lokal. |
| **Terminal 3 (Testing & Artisan)** | `backend/` | *Tanpa port* | `php artisan test`, `php artisan migrate:fresh --seed` | Menjalankan migrasi dan pengujian tanpa menghentikan server Terminal 1. |

### Cara Instalasi & Menjalankan Lokal

1. **Setup Backend (Terminal 3):**
   ```bash
   cd backend
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan migrate:fresh --seed
   ```
   *(Seeder membuat akun demo `demo@example.com` dengan password `password123`, dua karakter tutor `Hana Sensei` dan `Alex Mentor`, serta satu percakapan awal.)*

2. **Jalankan Backend (Terminal 1):**
   ```bash
   cd backend
   php artisan serve --host=127.0.0.1 --port=8000
   ```

3. **Setup & Jalankan Frontend (Terminal 2):**
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
   Akses client di `http://127.0.0.1:5173`.

---

## 3. Spesifikasi Endpoint REST API

Seluruh endpoint berada di bawah prefix `/api` dan mengembalikan JSON (`Accept: application/json`).

| Method | Endpoint | Auth | Deskripsi | Status Sukses |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/health` | Tidak | Cek status layanan REST API | `200 OK` |
| `POST` | `/api/auth/register` | Tidak | Registrasi user baru & terbitkan Bearer token | `201 Created` |
| `POST` | `/api/auth/login` | Tidak | Autentikasi email/password & terbitkan Bearer token | `200 OK` |
| `GET` | `/api/auth/me` | Bearer | Mengambil profil user aktif | `200 OK` |
| `POST` | `/api/auth/logout` | Bearer | Mencabut (`delete`) token akses aktif | `200 OK` |
| `GET` | `/api/characters` | Bearer | Daftar karakter AI milik user aktif | `200 OK` |
| `POST` | `/api/characters` | Bearer | Membuat karakter tutor AI baru | `201 Created` |
| `GET` | `/api/characters/{character}` | Bearer | Detail karakter (dilindungi `CharacterPolicy`) | `200 OK` |
| `PUT/PATCH` | `/api/characters/{character}` | Bearer | Memperbarui karakter (dilindungi `CharacterPolicy`) | `200 OK` |
| `DELETE` | `/api/characters/{character}` | Bearer | Menghapus karakter (dilindungi `CharacterPolicy`) | `200 OK` |
| `GET` | `/api/conversations` | Bearer | Daftar percakapan milik user aktif | `200 OK` |
| `POST` | `/api/conversations` | Bearer | Membuat sesi percakapan baru + greeting awal | `201 Created` |
| `GET` | `/api/conversations/{conversation}` | Bearer | Detail percakapan beserta daftar pesan | `200 OK` |
| `PUT/PATCH` | `/api/conversations/{conversation}` | Bearer | Mengubah judul/fokus percakapan | `200 OK` |
| `DELETE` | `/api/conversations/{conversation}` | Bearer | Menghapus percakapan beserta pesannya | `200 OK` |
| `GET` | `/api/conversations/{conversation}/messages` | Bearer | Mengambil riwayat pesan percakapan | `200 OK` |
| `POST` | `/api/conversations/{conversation}/messages` | Bearer | Mengirim pesan user & menghasilkan balasan AI | `201 Created` |

---

## 4. Implementasi Authentication, Authorization, Validation & CORS

### A. Authentication (`Laravel Sanctum`)
- Model `App\Models\User` menggunakan trait `Laravel\Sanctum\HasApiTokens`.
- `App\Http\Controllers\Api\AuthController` menerbitkan token melalui `$user->createToken('api-client')->plainTextToken` saat register/login dan mencabut token aktif melalui `$request->user()->currentAccessToken()?->delete()` saat logout.
- Permintaan tanpa token valid pada rute terproteksi menghasilkan respons JSON `401 Unauthorized` (dikonfigurasi melalui `$exceptions->shouldRenderJsonWhen(...)` pada `backend/bootstrap/app.php`).

### B. Authorization (`Policy` & `Gate`)
- `App\Policies\CharacterPolicy` membatasi operasi `view`, `update`, dan `delete` hanya jika `$character->user_id === $user->id`.
- `App\Policies\ConversationPolicy` membatasi operasi `view`, `update`, dan `delete` hanya jika `$conversation->user_id === $user->id`.
- Pada `ConversationController::store`, kepemilikan karakter juga diverifikasi via `Gate::authorize('view', $character)` sehingga user lain tidak dapat membuat percakapan memakai karakter milik user lain (`403 Forbidden`).

### C. Validation (`FormRequest`)
Seluruh input divalidasi oleh class `FormRequest` khusus dan mengembalikan JSON `422 Unprocessable Content` saat gagal:
- `RegisterRequest`: `name` (`min:2`, `max:100`), `email` (`email`, `unique:users,email`), `password` (`min:8`, `confirmed`).
- `LoginRequest`: `email` (`required`, `email`), `password` (`required`).
- `StoreCharacterRequest` / `UpdateCharacterRequest`: `name` (`min:2`, `max:80`), `target_language` (`in:en,ja,ko,id,es,fr`), `proficiency_level` (`in:beginner,intermediate,advanced`), `persona_prompt` (`min:10`, `max:1000`).
- `StoreConversationRequest` / `UpdateConversationRequest`: `character_id` (`exists:characters,id`), `title` (`min:2`, `max:120`), `language_focus` (`nullable`, `max:80`).
- `StoreMessageRequest`: `content` (`required`, `string`, `min:1`, `max:2000`).

### D. CORS (`backend/config/cors.php`)
- `paths`: `['api/*', 'sanctum/csrf-cookie']`
- `allowed_origins`: `['http://localhost:5173', 'http://127.0.0.1:5173', 'http://localhost:3000', 'http://127.0.0.1:3000']`
- `allowed_methods` & `allowed_headers`: `['*']`
- `supports_credentials`: `false` (autentikasi menggunakan header `Authorization: Bearer <token>`).

---

## 5. Verifikasi Koneksi Frontend & Backend

Verifikasi langsung terhadap server `127.0.0.1:8000` mengonfirmasi:
1. `GET /api/health` mengembalikan `{"status":"ok","service":"laravel-ai-language-api",...}`.
2. Preflight `OPTIONS /api/conversations` dengan `Origin: http://127.0.0.1:5173` mengembalikan `204 No Content` beserta header:
   - `Access-Control-Allow-Origin: http://127.0.0.1:5173`
   - `Access-Control-Allow-Methods: POST`
   - `Access-Control-Allow-Headers: Authorization, Content-Type, Accept`
3. `POST /api/auth/login` dengan akun seeder `demo@example.com` mengembalikan `token_type: Bearer` dan `access_token` yang valid untuk mengakses `GET /api/characters`.
4. `frontend/` berhasil di-build menggunakan `npm run build` (`vite build` menghasilkan `dist/` dalam 326ms tanpa error).

---

## 6. Hasil Unit Testing & Integration Testing

Pengujian dijalankan pada environment terisolasi menggunakan SQLite `:memory:` sesuai `backend/phpunit.xml` agar tidak mengganggu database development (`backend/database/database.sqlite`).

### A. Unit Testing (`backend/tests/Unit/`)
- `ExampleTest`: pengujian dasar suite.
- `LanguageTutorReplyServiceTest`:
  - Daftar bahasa (`en`, `ja`, `id`, dll.) dan level (`beginner`, `intermediate`, `advanced`).
  - Generasi balasan karakter bahasa Inggris level `beginner` dan saran panjang kalimat (< 3 kata).
  - Generasi balasan karakter bahasa Jepang level `intermediate` dengan topik spesifik.
  - Generasi balasan level `advanced` dan fallback bahasa ke English.
  - Pengujian langsung logika kepemilikan pada `CharacterPolicy`.

Hasil eksekusi `./vendor/bin/phpunit --testsuite=Unit`:
```text
{"tool":"phpunit","result":"passed","tests":6,"passed":6,"assertions":20,"duration_ms":82}
```

### B. Integration / Feature Testing (`backend/tests/Feature/`)
- `AuthApiTest`: register (`201`), validasi register (`422`), login (`200`), profile `/api/auth/me`, logout & pencabutan token (`401` setelah logout), invalid login (`401`), akses endpoint terproteksi tanpa token (`401`).
- `CharacterApiTest`: CRUD lengkap karakter milik user (`index`, `store`, `show`, `update`, `destroy`), validasi enum & panjang field (`422`), isolasi otorisasi antar user (`403 Forbidden`).
- `ConversationApiTest`: pembuatan percakapan dengan greeting otomatis, pengiriman pesan & balasan AI + `feedback_note`, pembacaan riwayat pesan, update/delete percakapan, larangan memakai karakter user lain (`403`), larangan akses/post ke percakapan user lain (`403`), validasi pesan kosong (`422`).
- `CorsAndHealthApiTest`: endpoint `/api/health` (`200`) dan preflight CORS `OPTIONS /api/conversations` (`204` dengan header `Access-Control-Allow-Origin`).

Hasil eksekusi `./vendor/bin/phpunit --testsuite=Feature`:
```text
{"tool":"phpunit","result":"passed","tests":15,"passed":15,"assertions":83,"duration_ms":2435}
```

Hasil gabungan `php artisan test`:
```text
{"tool":"phpunit","result":"passed","tests":21,"passed":21,"assertions":103,"duration_ms":13117}
```

---

## 7. Checklist Akhir (Lokal, Tanpa Upload GitHub)

- [x] `backend/.env`, `backend/vendor/`, `backend/database/*.sqlite`, dan `frontend/node_modules/` dikecualikan melalui `.gitignore`.
- [x] `backend/.env.example` dan `frontend/.env.example` tersedia tanpa kredensial asli.
- [x] Fitur Authentication, Authorization, CRUD, Validation, Unit Testing, dan Integration Testing terimplementasi dan seluruh 21 test lulus (`0 failed`).
- [x] Repositori Git diinisialisasi secara lokal tanpa menambahkan remote dan tanpa push ke GitHub.
