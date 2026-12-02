# WafGuard (Workload Auto-Flow)

**Techcomfest 2027 — Web Application Competition (Sub-Tema 3: Smart Lifestyle & Digital Wellbeing, SDG 3)**  
*Human Circuit Breaker & Cognitive Load Balancer* untuk perusahaan/startup layanan online lintas divisi (IT, CS, Operasional, Finance, Kreatif), ditenagai **TypeSafe AI Jev (System One Decision Model)**.

---

## Dokumen Perencanaan
- Desain & Spesifikasi: [docs/superpowers/specs/2026-12-02-wafguard-design.md](docs/superpowers/specs/2026-12-02-wafguard-design.md)
- Rencana Implementasi (TDD): [docs/superpowers/plans/2026-12-02-wafguard.md](docs/superpowers/plans/2026-12-02-wafguard.md)

---

## Setup Lokal (Tanpa XAMPP)

Prasyarat: **PHP 8.3+**, **Composer**, **Node.js 20+**.

### Opsi 1: SQLite Zero-Config (Tercepat untuk Dev & Testing)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
composer run dev
```

### Opsi 2: MySQL 8 via Docker (Opsional, Kompatibel MySQL Workbench)
```bash
docker compose up -d
```
Lalu ubah bagian DB di `.env` ke:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wafguard
DB_USERNAME=wafguard
DB_PASSWORD=secret
```
Jalankan `php artisan migrate --seed` dan `php artisan test`.

### Konfigurasi TypeSafe AI Jev
Isi API key pada `.env`:
```env
JEV_PROVIDER=typesafe
JEV_ENDPOINT=https://api.typesafe.ai/v1/systemone
JEV_MODEL=jev-latest
JEV_API_KEY=your_api_key_here
JEV_TIMEOUT_MS=3000
```
*(Jika `JEV_API_KEY` kosong saat demo/testing lokal, sistem otomatis memakai `DeterministicFallbackEvaluator` tanpa error.)*

---

## Struktur Branch & Aturan Anti-Konflik Tim

| Branch | Pemilik | Area File Eksklusif |
| :--- | :--- | :--- |
| `main` | Bersama (Protected) | Rilis stabil & siap submit Techcomfest |
| `develop` | Integrasi | Target merge fitur sebelum ke `main` |
| `feat/database-schema` | **Faqih** | `database/migrations/*`, `database/factories/*`, `database/seeders/*`, `app/Enums/*`, `app/Models/*` |
| `feat/backend-engine` | **Atnan** | `app/Services/*`, `app/Http/*`, `routes/api.php`, `tests/Unit/*`, `tests/Feature/*` |
| `feat/frontend-ui` | **Wibi** | `resources/views/*`, `resources/css/*`, `resources/js/*`, `app/Livewire/*`, `routes/web.php` |

### Urutan Kerja & Merge Anti-Konflik
1. **Jangan mengubah `composer.json`, `package.json`, `.env.example`, `config/*`, atau `bootstrap/app.php` di branch fitur** tanpa diskusi di `develop` (semua dependensi dasar sudah dikunci di `main` & `develop`).
2. **Urutan merge ke `develop`:**
   1. **Faqih (`feat/database-schema`)** merge duluan ke `develop`.
   2. **Atnan (`feat/backend-engine`)** `git pull origin develop` (atau `git merge origin/develop`), lanjutkan service/controller/tests, lalu merge ke `develop`.
   3. **Wibi (`feat/frontend-ui`)** `git pull origin develop` (mendapat Models & Services yang sudah stabil), selesaikan UI & Livewire, lalu merge ke `develop`.
3. Selalu jalankan `php artisan test` dan `npm run build` sebelum merge ke `develop` dan `main`.
