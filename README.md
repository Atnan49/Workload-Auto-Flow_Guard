# WafGuard (Workload Auto-Flow Guard)

Techcomfest 2027, Web Application Competition (Sub-Tema 3: Smart Lifestyle & Digital Wellbeing, SDG 3 & SDG 8).

WafGuard menyaring dan membagikan laporan operasional berdasarkan kapasitas nyata tiap anggota tim. Saat sebuah laporan masuk dari pelanggan, CS, atau webhook eksternal, `JevDecisionService` menilainya lewat TypeSafe AI System One (`jev-latest`) lalu meneruskannya ke `CircuitBreakerEngine`. Jika API AI lambat lebih dari 3 detik atau tidak tersedia, `DeterministicFallbackEvaluator` langsung mengambil alih supaya antrean operasional tetap berjalan.

- Aplikasi live: https://wafguard.my.id
- Portal pelapor publik (workspace uji): https://wafguard.my.id/lapor/wafguard-ops
- Halaman masuk: https://wafguard.my.id/login
- Pendaftaran workspace baru (tanpa OTP): https://wafguard.my.id/register

## Akses Akun Pengujian untuk Juri

Keempat akun uji di bawah ini terhubung ke workspace WafGuard Ops (slug `wafguard-ops`) dengan kata sandi yang sama: `WafGuard#2026`.

| Peran | Email | Halaman Utama | Ruang Lingkup Akses |
| :--- | :--- | :--- | :--- |
| Team Lead (`lead`) | `lead@wafguard.my.id` | `/control-room` | Akses penuh ke Control Room, Rilis Digest, Manual Override, Meja CS, Workspace, Audit + Ekspor CSV, serta Pengaturan Tim dan Webhook |
| Customer Support (`cs`) | `cs@wafguard.my.id` | `/cs-desk` | Meja Triage & Eskalasi CS, Workspace pribadi, dan tampilan baca Control Room tanpa tombol aksi Lead |
| Backend Engineer (`member`) | `backend@wafguard.my.id` | `/workspace` | Workspace fokus pribadi, mode Deep Focus, antrean jeda, dan pelaporan kondisi kerja |
| Standby (`member`, siaga) | `standby@wafguard.my.id` | `/workspace` | Workspace fokus pribadi dengan status Standby aktif untuk menerima alihan insiden saat rekan penuh, sakit, atau di luar jam kerja |

Sesi login memakai batas diam (*idle timeout*) 5 menit; jika tidak ada interaksi aktif melewati batas tersebut, sistem mengeluarkan akun secara otomatis ke `/login`. Juri juga bisa membuat workspace kosong baru lewat `/register` tanpa kode OTP untuk mencoba alur setup awal dari nol, baik bagi tim maupun bagi pekerja lepas (*solo freelancer*).

## Masalah yang Diselesaikan

Infrastruktur server hampir selalu punya *load balancer* dan *circuit breaker* agar tidak tumbang saat trafik melonjak. Tim manusia yang menanggapi laporan pelanggan jarang mendapatkan perlindungan seperti itu. Di banyak startup dan agensi digital, tiket baru dan revisi acak terus menumpuk pada satu atau dua orang yang paling cepat merespons.

Aplikasi ticketing konvensional memang mencatat status pekerjaan dengan rapi, tetapi tidak menyimpan kapasitas kognitif maupun kondisi kesehatan staf yang mengerjakannya. Karyawan yang bebannya sudah tinggi, baru menyelesaikan insiden berat, sedang menjalani sesi fokus, atau sedang sakit tetap menerima tugas baru. Di luar jam kerja, pesan non-kritis tetap masuk dan memicu kebiasaan selalu siaga (*always-on*) yang mengikis waktu istirahat.

WafGuard memutus pola itu lewat tiga lapis mekanisme yang saling terhubung:

- `CircuitBreakerEngine` menghitung beban aktif setiap anggota (`CLOSED` di bawah 65%, `HALF-OPEN` pada 65-84%, `OPEN` mulai 85%) lalu mengalihkan tugas ke rekan yang lebih longgar atau menahannya sebelum beban melampaui batas.
- Karyawan bekerja dari satu tugas aktif utama di `/workspace`. Selama mode Deep Focus aktif, revisi ringan ditahan di *Next-Break Queue*. Ketika karyawan mengubah kondisinya menjadi Sedang Sakit atau Tidak Bisa Bekerja, mesin routing otomatis mengecualikannya dari penugasan baru.
- Di luar jam shift, laporan rutin ditahan ke *Morning Digest* hingga jam kerja berikutnya, sedangkan insiden darurat diarahkan ke anggota Standby. Pelapor tetap mendapat kode lacak dan progres di `/lapor/{slug}` tanpa pernah melihat nama staf, status sakit, ataupun persentase beban internal.

Seluruh keputusan routing disimpan permanen di `/audit` bersama *state snapshot* JSON dan grafik perbandingan beban 7 hari. Team Lead tetap memegang kendali akhir lewat tombol Manual Override apabila sebuah situasi membutuhkan penugasan khusus. Pekerja lepas (*solo freelancer*) juga dapat memakai workspace 1 anggota untuk memberi pintu pelaporan klien yang menjaga batas jam istirahat secara otomatis.

## Panduan Pengujian untuk Juri

Urutan 5 langkah di bawah ini menunjukkan alur kerja penuh aplikasi di https://wafguard.my.id:

1. Masuk ke `/workspace` memakai `backend@wafguard.my.id`. Pada panel Laporkan Kondisi Kerja, pilih Sedang Sakit, isi catatan singkat, lalu klik Simpan Kondisi.
2. Buka `/lapor/wafguard-ops` di tab lain atau jendela *incognito*, lalu kirim satu laporan kategori Insiden / Sistem atau Bug Tampilan. Pelapor akan menerima kode lacak dan status progres (`01 -> 02 -> 03`) tanpa bocornya data internal tim.
3. Masuk sebagai `lead@wafguard.my.id` di `/control-room`. Kartu Backend Engineer tampil dengan status Sedang Sakit dan tidak menerima tiket baru, sedangkan laporan yang baru dikirim dialihkan Jev AI ke rekan tersedia atau Standby lengkap dengan alasan dan skor probabilitasnya. Klik Manual Override pada log keputusan untuk mencoba pengalihan manual oleh Lead.
4. Buka `/cs-desk` (melalui akun Lead atau `cs@wafguard.my.id`), catat satu keluhan dari kanal CS, simpan catatan triage, lalu pilih menyelesaikan langsung di Tier-1 atau mengeskalasikan ke WafGuard Jev.
5. Periksa `/audit` untuk melihat grafik beban vs proteksi 7 hari, detail Inspeksi JSON, dan ekspor CSV. Lanjutkan ke `/settings` untuk mengubah jam kerja, ambang Amber/Red, memulihkan status anggota sakit lewat tombol Pulihkan Aktif, menyalin tautan portal publik, serta melihat endpoint Webhook beserta contoh `cURL`.

## Keamanan dan Isolasi Data

Middleware dan komponen Livewire mengunci setiap halaman berdasarkan peran (`lead`, `cs`, `member`). Jika pengguna membuka URL di luar hak aksesnya, server merespons dengan halaman HTTP 403 bertema WafGuard yang menyediakan tombol kembali ke halaman utama perannya.

Semua kueri tiket, anggota, dan log audit selalu menyaring berdasarkan `workspace_id` aktif untuk mencegah akses lintas perusahaan (IDOR). Halaman login dan portal pelaporan memakai *rate limiting*, setiap respons menyertakan header `X-Frame-Options`, `X-Content-Type-Options`, dan `Referrer-Policy`, ekspor CSV mensterilkan awalan formula (*CSV injection*), dan rahasia webhook (`X-WafGuard-Secret`) tidak dicetak ke HTML sebelum Lead menekannya secara eksplisit.

## Peta Rute

| Rute | Akses | Fungsi |
| :--- | :--- | :--- |
| `/` | Publik | Halaman pengenalan produk dan arsitektur WafGuard (tombol otomatis berubah menjadi `Workspace` selama sesi aktif) |
| `/login`, `/register` | Tamu | Masuk ke akun terdaftar atau membuat workspace perusahaan baru tanpa OTP |
| `/lapor/{slug?}` | Publik | Portal pelaporan dan pelacak kode tiket yang menjaga privasi internal tim |
| `/onboarding` | `lead` | Penambahan anggota awal setelah pendaftaran workspace baru |
| `/control-room` | `lead`, `cs` (baca) | Pantauan kapasitas anggota, status sirkuit, antrean Digest, dan Manual Override |
| `/cs-desk` | `lead`, `cs` | Triage keluhan pelanggan Tier-1 dan eskalasi ke Jev AI |
| `/workspace` | `lead`, `cs`, `member` | Fokus satu tugas aktif, Deep Focus, antrean jeda, dan pelaporan kondisi kerja |
| `/audit` | `lead` | Grafik beban 7 hari, log keputusan permanen, inspeksi JSON, dan ekspor CSV |
| `/settings` | `lead` | Jam kerja, ambang Circuit Breaker, direktori anggota dan divisi kustom, tautan portal, serta Webhook HMAC |
| `POST /api/webhooks/{slug}/intake` | API (`X-WafGuard-Secret`) | Integrasi laporan otomatis dari website atau sistem monitoring perusahaan |

## Stack Teknologi

Aplikasi ini dibangun di atas PHP 8.3+, Laravel 13, dan Livewire 4. Lapisan antarmuka memakai Tailwind CSS v4, Alpine.js, serta Three.js (*lazy-loaded*) untuk maskot 3D Jev Buddy dengan fallback SVG statis. Penyimpanan data menggunakan MariaDB 10.11 di produksi dan SQLite untuk pengembangan lokal maupun pengujian otomatis. Keputusan routing memakai TypeSafe AI System One (`jev-latest`) bersama `DeterministicFallbackEvaluator` dan mendukung kategori divisi karyawan kustom per workspace.

## Menjalankan Secara Lokal

Siapkan PHP 8.3+ (ekstensi `pdo_sqlite`/`pdo_mysql`, `curl`, `openssl`, `mbstring`, `zip`), Composer, dan Node.js 20+.

```bash
git clone https://github.com/Atnan49/Workload-Auto-Flow_Guard.git
cd Workload-Auto-Flow_Guard
composer install
cp .env.example .env
php artisan key:generate
```

Buat file SQLite lokal (atau arahkan `.env` ke MySQL/MariaDB), jalankan migrasi beserta seeder 4 akun uji, lalu bangun aset frontend:

```bash
# PowerShell: New-Item database/database.sqlite -ItemType File
touch database/database.sqlite
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Jika `JEV_API_KEY` di `.env` dikosongkan saat pengujian lokal, sistem otomatis memakai `DeterministicFallbackEvaluator`. Untuk memverifikasi seluruh suite pengujian otomatis (44 test, 416 assertion):

```bash
php artisan test
```
