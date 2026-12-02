# WafGuard (Workload Auto-Flow)

**Techcomfest 2027 — Web Application Competition (Sub-Tema 3: Smart Lifestyle & Digital Wellbeing, SDG 3)**  
*Human Circuit Breaker & Cognitive Load Balancer* untuk perusahaan/startup layanan online lintas divisi (IT, CS, Operasional, Finance, Kreatif), ditenagai **TypeSafe AI Jev (System One Decision Model)**.

---

## Dokumen Perencanaan
- Desain & Spesifikasi: [docs/superpowers/specs/2026-12-02-wafguard-design.md](docs/superpowers/specs/2026-12-02-wafguard-design.md)
- Rencana Implementasi (TDD): [docs/superpowers/plans/2026-12-02-wafguard.md](docs/superpowers/plans/2026-12-02-wafguard.md)

---

## Prasyarat Device (Tanpa XAMPP)
- **PHP 8.3+** (pastikan ekstensi `pdo_sqlite` / `pdo_mysql`, `curl`, `openssl`, `mbstring`, `zip` aktif)
- **Composer** & **Node.js 20+ (npm)**
- **Git**
- *(Opsional)* **Docker** + MySQL Workbench jika ingin menjalankan MySQL 8 lokal tanpa XAMPP

---

## Setup Pertama Kali di Device Wibi (Frontend — `feat/frontend-ui`)

1. **Clone & masuk ke branch khusus Frontend:**
   ```bash
   git clone https://github.com/Atnan49/Workload-Auto-Flow_Guard.git
   cd Workload-Auto-Flow_Guard
   git checkout -b feat/frontend-ui origin/feat/frontend-ui
   ```
2. **Install dependensi & siapkan environment lokal (SQLite zero-config):**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   touch database/database.sqlite   # di PowerShell: New-Item database/database.sqlite -ItemType File
   php artisan migrate
   npm install
   ```
3. **Jalankan server lokal & Tailwind Vite:**
   ```bash
   composer run dev
   ```
   *(Atau 2 terminal terpisah: `php artisan serve` dan `npm run dev`.)*
4. **Cek file yang menjadi tanggung jawab Wibi** (semuanya sudah diberi komentar `INSTRUKSI WIBI`):
   - `app/Livewire/*`
   - `resources/views/livewire/*` & `resources/views/components/*`
   - `resources/views/layouts/app.blade.php`
   - `resources/css/app.css` & `resources/js/app.js`
   - `routes/web.php`

---

## Setup Pertama Kali di Device Faqih (Database — `feat/database-schema`)

1. **Clone & masuk ke branch khusus Database:**
   ```bash
   git clone https://github.com/Atnan49/Workload-Auto-Flow_Guard.git
   cd Workload-Auto-Flow_Guard
   git checkout -b feat/database-schema origin/feat/database-schema
   ```
2. **Install dependensi & siapkan database lokal (pilih salah satu):**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   npm install
   ```
   - **Opsi A — SQLite (tercepat, langsung jalan):**
     ```bash
     touch database/database.sqlite   # di PowerShell: New-Item database/database.sqlite -ItemType File
     php artisan migrate
     ```
   - **Opsi B — MySQL 8 via Docker (tanpa XAMPP):**
     ```bash
     docker compose up -d
     ```
     Lalu ubah bagian DB di `.env` menjadi `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=wafguard`, `DB_USERNAME=wafguard`, `DB_PASSWORD=secret`, lalu jalankan `php artisan migrate`.
3. **Cek file yang menjadi tanggung jawab Faqih** (semuanya sudah diberi komentar `INSTRUKSI FAQIH`):
   - `app/Enums/*`
   - `database/migrations/2026_12_02_*`
   - `app/Models/*` (termasuk `User.php`)
   - `database/factories/*`
   - `database/seeders/WafGuardDemoSeeder.php` & `DatabaseSeeder.php`

---

## Setup di Device Atnan (Backend — `feat/backend-engine`)

```bash
git checkout -b feat/backend-engine origin/feat/backend-engine
# Isi JEV_API_KEY di .env (jika kosong, otomatis pakai DeterministicFallbackEvaluator)
```
File tanggung jawab Atnan (komentar `INSTRUKSI ATNAN`):
- `app/DTOs/*`, `app/Services/*`, `app/Http/*`, `bootstrap/app.php`, `routes/api.php`, `routes/actions.php`, `tests/*`

---

## Struktur Branch & Aturan Anti-Konflik Tim

| Branch | Pemilik | Area File Eksklusif |
| :--- | :--- | :--- |
| `main` | Bersama (Protected) | Rilis stabil & siap submit Techcomfest |
| `develop` | Integrasi | Target merge fitur sebelum ke `main` |
| `feat/database-schema` | **Faqih** | `database/migrations/*`, `database/factories/*`, `database/seeders/*`, `app/Enums/*`, `app/Models/*` |
| `feat/backend-engine` | **Atnan** | `app/DTOs/*`, `app/Services/*`, `app/Http/*`, `bootstrap/app.php`, `routes/api.php`, `routes/actions.php`, `tests/*` |
| `feat/frontend-ui` | **Wibi** | `resources/views/*`, `resources/css/*`, `resources/js/*`, `app/Livewire/*`, `routes/web.php` |

### Aturan Anti-Konflik Wajib
1. **Jangan mengedit file milik branch lain** dan **jangan ubah `composer.json`, `package.json`, `.env.example`, atau `config/*` di branch fitur** tanpa koordinasi dulu di `develop`.
2. **Urutan merge yang disarankan ke `develop`:**
   1. **Faqih (`feat/database-schema`)** selesai & merge ke `develop` dulu.
   2. **Atnan (`feat/backend-engine`)** jalankan `git fetch origin && git merge origin/develop`, implementasi engine/tests, lalu merge ke `develop`.
   3. **Wibi (`feat/frontend-ui`)** jalankan `git fetch origin && git merge origin/develop` (sehingga semua Model & Service sudah tersedia), selesaikan UI/Livewire, lalu merge ke `develop`.
3. Sebelum push/merge, wajib verifikasi:
   ```bash
   php artisan test
   npm run build
   ```
