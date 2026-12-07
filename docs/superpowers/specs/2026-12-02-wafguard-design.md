# WafGuard (Workload Auto-Flow) — Design Specification & Requirements

**Date:** 2026-12-02  
**Competition:** Techcomfest 2027 — Web Application Competition (Sub-Tema 3: *Smart Lifestyle & Digital Wellbeing*, SDG 3)  
**Submission Deadline:** 18 December 2026, 23:59 WIB  
**Repository:** `https://github.com/Atnan49/Workload-Auto-Flow_Guard.git` (local workspace: `D:\Lomba Web\Workload-Auto-Flow_Guard`)  
**Team Roles:** Atnan (Backend), Faqih (Database), Wibi (Frontend)

---

## 1. Intent & Why

Online-service companies and startups run cross-functional teams—IT/Engineering, Customer Service (CS), Operations, Finance, and Creative—under a continuous stream of customer bug reports, escalations, and internal or client revisions. Teams suffer silent burnout and broken prioritization because they lack an **objective, real-time boundary and load-aware router**:

- Pseudo-urgent requests (*"urgent, please change this banner color tonight"*) interrupt recovery hours alongside real production blockers.
- Reliable senior staff accumulate hidden load until they burn out, while peers with spare capacity sit idle.
- Employees hesitate to refuse after-hours or overloaded work out of fear of looking uncommitted.

**WafGuard** applies distributed-systems resilience (**Circuit Breaker + Cognitive Load Balancer**) to human teams, powered by **Jev (`typesafe.ai` System One decision model)**—which produces fast, structured, calibrated probabilities (`0–1`) instead of conversational chat prose. One unified company workspace handles both IT and non-IT staff simultaneously, protecting recovery boundaries while keeping critical operations running smoothly.

---

## 2. Goals, Non-Goals, and Anti-Goals

### Goals
- **Multi-Workspace SaaS Onboarding (Email Registration + Login):** Pendaftaran workspace langsung via `/register` (Nama, Email Kerja, Perusahaan, Password) membuat `User` (`role = 'lead'`) dan `Workspace` aktif secara instan tanpa OTP/hambatan verifikasi email, lalu mengarahkan ke `/onboarding` untuk menambah anggota tim pertama (tanpa dummy data).
- **Complete End-to-End Lifecycle:** Public customer report (`/lapor/{slug}` dengan tampilan bersih khusus pelapor tanpa membocorkan beban internal karyawan), CS multi-channel triage & pemantauan tiket tertahan (`/cs-desk`), inbound webhook → Jev System One decisioning → Circuit Breaker & Load Balancer routing → Employee Focus Workspace (`/workspace`: Start/Deep Focus, Minta Bantuan, Complete + Cooldown 30m) → live reporter status sync & transparent Decision Audit (`/audit`).
- **Role-Based Company Auth:** Standard login `/login` untuk `lead`, `cs`, dan `member` yang akunnya dibuatkan oleh Lead di `/onboarding` atau `/settings`, otomatis masuk ke workspace perusahaan masing-masing.
- **Zero-Crash AI Resilience:** Real-time direct TypeSafe AI Jev calls (`noul`, `score`, `choice`) backed by a deterministic local heuristic fallback if `JEV_API_KEY` is missing, rate-limited, or times out, explicitly tagged in audit logs (`jev` vs `fallback`).
- **Human Agency & Auditability:** Every decision logs raw probabilities and confidence and supports Team Lead `Manual Override` with an audited reason.

### Non-Goals (Out of Scope for Dec 18)
- Billing/subscriptions atau enterprise SSO (SAML/OIDC).
- Verifikasi OTP SMTP wajib yang memblokir pengguna baru/juri mencoba workspace secara langsung.
- Conversational AI chatbots, psychological diagnosis/therapy advice, or auto-generated customer replies.
- Native mobile apps or mandatory third-party OAuth setups (GitHub/Jira/Slack OAuth) to run core workflows.

### Anti-Goals
- Menampilkan tombol "Demo Sandbox" / "Demo Prototype" di halaman produk utama alih-alih alur registrasi email & onboarding workspace nyata.
- Membocorkan nama staf teknis beserta persentase beban kerja internal di portal pelaporan publik `/lapor`.
- Allowing concurrent workspaces to collide on shared mutable records.
- Using any pre-made UI/admin template or website builder (strictly prohibited by Techcomfest Rulebook).
- Letting AI silently reject or reassign work with no transparent probability trail or manual override.

---

## 3. Constraints & Verified Environment

- **Techcomfest 2027 Rulebook (`Rulebook WEB APP Techcomfest 2027.pdf`):**
  - Original custom-built code; no templates, no Wix/WordPress.
  - Publicly hosted live URL + GitHub monorepo + demo video due **18 December 2026, 23:59 WIB**.
  - Judging criteria: Functionality & Web Performance (**30%**), Theme & Solution Fit (**25%**), UI/UX & Visual Aesthetics (**25%**), Demo Video (**20%**).
  - Security & AI accountability: protect user data; team must understand and verify all source code during the offline final (27 January 2027).
- **Verified Local Tooling (No XAMPP):**
  - PHP `8.4.27` (active extensions: `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `curl`, `openssl`, `mbstring`, `gd`, `zip`; `pdo_pgsql` not enabled), Composer `2.8.12`, Node `v22.17.0`, Git `2.56.1` (`Atnan49`).
  - Docker + MySQL Workbench 8.0 CE available locally; target GitHub repo currently empty.

---

## 4. Architecture Approach, Local Env & Database Choice

### Chosen Approach: Laravel Monolith (Blade + Livewire 3 + Alpine.js + Tailwind CSS via Vite)
- **Why chosen (by user):** Single monorepo ideal for Atnan (Backend), Faqih (Database), and Wibi (Frontend); fastest bug-free delivery in 16 days; no CORS/SPA token friction; simple PHP VPS/PaaS hosting.
- **Local Development Stack *(No XAMPP)*:**
  - App & frontend served via **`composer run dev`** (`php artisan serve` + `npm run dev` on PHP `8.4.27`).
  - **SQLite** (`database/database.sqlite`) as zero-config default for local dev & `php artisan test`, plus an optional **`docker-compose.yml`** MySQL 8 service (inspectable with local MySQL Workbench 8.0 CE) for production-DB parity.
  - **DB-Agnostic Migration Rule:** All migrations use indexed `string` columns + PHP 8.4 backed Enums (never raw MySQL-only SQL or DB-level `ENUM` columns), keeping schemas 100% portable across SQLite, MySQL 8, and PostgreSQL.
- **Real-Time Update Mechanism *(our call)*:** Livewire 3 polling (`wire:poll.2s`) on active telemetry screens (`/control-room`, `/workspace`, `/cs-desk`, `/lapor` tracker). Zero separate WebSocket daemon required at hosting time.

---

## 5. Auth Scope, Email Registration & Multi-Workspace Isolation

### 5.1 Real Production Onboarding & Auth (No Demo Prototype)
1. **Email Workspace Registration (`/register` → `/onboarding`):**
   - Pendaftar mengisi **Nama Lengkap, Nama Perusahaan, Email Kerja, dan Kata Sandi**. Sistem langsung membuat `User` (`role = 'lead'`), membuat `Workspace` baru (`owner_user_id = user->id`, `is_demo = false`), mendaftarkan owner sebagai anggota pertama, dan langsung login tanpa verifikasi OTP.
   - Setelah daftar, user langsung masuk ke **`/onboarding`** (tanpa dummy data awal) untuk menambah anggota tim pertama (Nama, Email Login, Divisi, Jabatan, Skill Tags, Status Standby) dan menyalin link publik `/lapor/{slug}`.
2. **Role-Based Company Login (`/login`):**
   - Team Lead (`lead`), CS (`cs`), maupun anggota (`member`) yang akunnya didaftarkan oleh Lead melalui `/onboarding` atau `/settings` masuk melalui `/login` menggunakan email & password mereka.
   - `ResolveWorkspace` otomatis menautkan `session('active_workspace_id')` dari `Workspace::where('owner_user_id', $user->id)` atau `Member::where('user_id', $user->id)->first()?->workspace_id`.
   - **RBAC Boundaries (`users.role`):**
     - `lead`: full access to `/onboarding`, `/control-room` (Manual Override, Digest release, `ESCALATE_LEAD` resolution), `/cs-desk`, `/workspace` (own linked member if any), `/audit`, `/settings` (team config, member CRUD + creating/linking `users` accounts to `members.user_id`), and `/lapor/{slug}`.
     - `cs`: full access to `/cs-desk` and `/lapor/{slug}`; read-only access to `/control-room` telemetry/feed and `/audit`; access to `/workspace` if linked to a `member`. Blocked from `Manual Override` and `/settings`.
     - `member`: full execution access on `/workspace` for their own linked `members` record (Start/Deep Focus, Escalate, Complete + Cooldown 30m); read-only access to `/control-room` and `/audit`; access to `/lapor/{slug}`. Blocked from `/cs-desk`, `Manual Override`, and `/settings`.

---

## 6. Page Mapping & End-to-End Flows (8 Core Pages)

1. **`/` — Landing & Product Overview**
   - Value proposition Apple-style + preview arsitektur Jev Gatekeeper + ringkasan alur 3 langkah + CTA **Buat Workspace Tim (Email)** (`/register`) & **Masuk ke Akun** (`/login`).

2. **`/register`, `/login`, & `/onboarding` — Daftar Email, Login & Setup Anggota Tim**
   - `/register`: Daftar langsung dengan Nama, Nama Perusahaan, Email Kerja, dan Kata Sandi → langsung aktif sebagai Team Lead dan diarahkan ke `/onboarding`.
   - `/login`: Masuk dengan Email & Kata Sandi untuk Lead, CS, atau Anggota Tim → otomatis masuk ke halaman sesuai peran.
   - `/onboarding`: Penambahan anggota tim pertama (Nama, Email Login, Divisi, Jabatan, Skill, Standby) tanpa dummy data + salin link portal `/lapor/{slug}`.

3. **`/lapor/{slug?}` — Portal Pelaporan Publik (Customer & Reporter Portal)**
   - `{slug}` mengarahkan ke workspace perusahaan terkait (tampilan bersih khusus pelapor tanpa menu navigasi internal/admin dan tanpa membocorkan nama/persentase beban pribadi staf).
   - Public form: `ticket_type`, `title`, `description`, `reporter_name`, `reporter_contact`, optional `parent_tracking_code`.
   - **Immediate Jev Routing:** Submission langsung dievaluasi `JevDecisionService` + `CircuitBreakerEngine`, menghasilkan `tracking_code` (`WAF-xxxx`) dan menampilkan status pelapor (*Diterima*, *Dijadwalkan ke Antrean Aman*, *Sedang Ditangani*, *Selesai*).

4. **`/cs-desk` — Meja Eskalasi & Pemantauan CS**
   - Dua tab terpisah yang jelas:
     - **Triage Baru (`cs_triage`):** Laporan dari telepon/chat/WA yang belum masuk Jev → CS memilih **Selesaikan di CS (Tier-1)** (`cs_resolved`) atau **Eskalasi ke WafGuard** (mengirim ke Jev AI).
     - **Dipantau Jev / Standby:** Tiket portal seperti `THROTTLE` / `REROUTE` yang sudah disaring Jev ke Standby (`Budi`), sehingga CS memantau progres untuk menjawab pelanggan atau meminta eskalasi ke Lead bila mendesak.

5. **`/control-room` — Team Control Room ★ (Hero Telemetry View)**
   - **Live Circuit Telemetry Grid:** Cards for all members across `IT`, `CS`, `Operations`, `Finance`, and `Creative` displaying skills, WIP count, `active_load_pct` (0–100%), active status (`Available`, `Deep Focus`, `Cooldown`, `After-Hours`), and Circuit State (`CLOSED` Green, `HALF-OPEN` Amber, `OPEN` Red).
   - **Live Decision Stream:** Real-time feed of tickets evaluated with Jev probabilities (`critical_blocker_prob`, `recovery_violation_prob`, `cognitive_impact_score`, `sticky_revision_prob`, `confidence`), action badge (`ALLOW`, `THROTTLE`, `REROUTE`, `TRIP_CIRCUIT`, `ESCALATE_LEAD`), `decision_source` (`jev`/`fallback`), and target/protected members.
   - **Simulated Clock Control (Opsional untuk Pengujian / Webhook Deterministik):**
     - **Simulated Clock Toggle** persisted on `workspaces.simulated_clock` (`Realtime Clock` | `Jam Kerja 10:30` | `Jam Istirahat 22:30`) agar pengujian shift kerja/jam istirahat dan webhook stateless berjalan deterministik.
   - **Digest & Escalation Drawer:**
     - View `queued_digest` and `parked_circuit` tickets with 1-click **"Rilis Digest"** (re-evaluates each ticket against current daytime telemetry via Jev + Circuit Breaker).
     - View `escalated_lead` critical blockers with Lead actions: **Force Assign (`Manual Override`)**, **Self-Assign**, or **Defer to Digest**.
   - **Manual Override Modal:** Reassign or change status on any active ticket with mandatory `override_reason`.

6. **`/workspace` — Employee Focus Workspace**
   - Terkunci ke record `member` yang tertaut dengan akun yang sedang login (serta tampilan informasi bila akun `lead`/`cs` belum ditautkan ke `member`, dengan opsi tambah/kelola akun di `/settings`).
   - **Active Queue (`assigned` / `in_progress`):**
     - **"Mulai Kerjakan"**: moves ticket to `in_progress`, sets `started_at`, sets `deep_focus_until = now + 45m`, adds `+15%` focus buffer.
     - **"Minta Bantuan Rekan / Escalate"**: finds lowest-load healthy (`CLOSED`) matching peer to assist/reassign (or raises `escalated_lead` if none healthy).
     - **"Tandai Selesai"**: records `resolution_note`, sets `resolved` + `resolved_at`, clears `deep_focus_until` if no other `in_progress` ticket, and sets `cooldown_until = now + workspace.cooldown_minutes` when `cognitive_weight >= 4` or worked after-hours.
   - **Next-Break Queue (`queued_break`) & Fase Cooldown Pemulihan:** Light sticky revisions queued gently during active `Deep Focus`, with **"Akhiri Fokus & Ambil Antrean Jeda"** and status visual **Fase Cooldown Pemulihan (30 Mnt)** saat pemulihan aktif.
   - **Protection Shield Log:** Displays concrete count (`protected_count`) and items held (`THROTTLE` / `TRIP_CIRCUIT`) or `REROUTE`d away to safeguard this employee's focus and recovery.

7. **`/audit` & `/settings` — Decision Audit Trail, Wellbeing Analytics & Config**
   - **`/audit`:** Filterable table (`action`, `decision_source`, `department`, `overridden`) with expandable `state_snapshot` + `raw_response` JSON inspection, plus SDG 3 Wellbeing KPIs (After-Hours Interruptions Prevented, Tasks Balanced via `REROUTE`, Burnout Trips Prevented, Load Balance Variance).
   - **`/settings`:**
     - Edit `work_start`, `work_end`, `amber_threshold`, `red_threshold`, `cooldown_minutes`.
     - Member CRUD + user account provisioning/linking (`name`, `email`, `password`, `role` → links `members.user_id`) for single-company auth mode.
     - Copyable Inbound Webhook (`POST /api/webhooks/{slug}/intake`) with `X-WafGuard-Secret` header, JSON payload example, and active Jev Engine badge (`TypeSafe Live` / `OpenRouter` / `Deterministic Fallback`).

---

## 7. Database Schema (6 Core Tables — Faqih)

DB-agnostic migrations (`string` + PHP backed Enums, JSON columns, foreign keys):

1. **`users`**
   - `id`, `name`, `email` (unique), `password`, `role` (`string(16)`, default `'member'`: `lead`/`cs`/`member`), `remember_token`, `timestamps`
2. **`workspaces`**
   - `id`, `owner_user_id` (nullable FK → `users.id`, nullOnDelete)
   - `name`, `slug` (`string(64)`, unique), `is_demo` (`boolean`, default `false`), `demo_template` (`boolean`, default `false`)
   - `work_start` (`string(5)`, default `'09:00'`), `work_end` (`string(5)`, default `'18:00'`), `timezone` (`string(40)`, default `'Asia/Jakarta'`)
   - `simulated_clock` (`string(5)`, nullable — e.g. `'10:30'` or `'22:30'`, `null` = real clock)
   - `amber_threshold` (`unsignedTinyInteger`, default `65`), `red_threshold` (`unsignedTinyInteger`, default `85`), `cooldown_minutes` (`unsignedSmallInteger`, default `30`)
   - `webhook_secret` (`string(64)`), `timestamps`, index `(is_demo, demo_template, created_at)`
3. **`members`**
   - `id`, `workspace_id` (FK → `workspaces.id`, cascadeOnDelete), `user_id` (nullable FK → `users.id`, nullOnDelete)
   - `name`, `role_title` (`string(80)`), `department` (`string(24)`: `IT`/`CS`/`Operations`/`Finance`/`Creative`)
   - `skills` (`json` — lowercase tags), `is_standby` (`boolean`, default `false`), `shift_start` (`string(5)`, nullable), `shift_end` (`string(5)`, nullable)
   - `active_load_pct` (`unsignedTinyInteger`, default `0`), `circuit_state` (`string(16)`, default `'CLOSED'`)
   - `deep_focus_until` (`timestamp`, nullable), `cooldown_until` (`timestamp`, nullable), `circuit_tripped_until` (`timestamp`, nullable)
   - `late_night_count_48h` (`unsignedTinyInteger`, default `0`), `protected_count` (`unsignedInteger`, default `0`)
   - `timestamps`, index `(workspace_id, circuit_state)`, index `(workspace_id, department)`
4. **`tickets`**
   - `id`, `workspace_id` (FK → `workspaces.id`, cascadeOnDelete), `tracking_code` (`string(24)`, unique)
   - `source` (`string(24)`: `customer_portal`/`cs_desk`/`webhook`/`simulator`)
   - `ticket_type` (`string(24)`: `bug`/`incident`/`revision`/`complaint`/`request`)
   - `title` (`string(180)`), `description` (`text`)
   - `reporter_name` (`string(100)`, nullable), `reporter_contact` (`string(100)`, nullable), `cs_notes` (`text`, nullable)
   - `parent_ticket_id` (nullable self-FK → `tickets.id`, nullOnDelete)
   - `status` (`string(24)`: `intake`/`cs_triage`/`queued_digest`/`queued_break`/`parked_circuit`/`escalated_lead`/`assigned`/`in_progress`/`resolved`/`cs_resolved`)
   - `assigned_member_id` (nullable FK → `members.id`, nullOnDelete)
   - `cognitive_weight` (`unsignedTinyInteger`, default `2`)
   - `scheduled_release_at` (`timestamp`, nullable), `resolution_note` (`text`, nullable)
   - `started_at` (`timestamp`, nullable), `resolved_at` (`timestamp`, nullable), `timestamps`
   - index `(workspace_id, status)`, index `(assigned_member_id, status)`
5. **`ticket_events`**
   - `id`, `ticket_id` (FK → `tickets.id`, cascadeOnDelete)
   - `actor_type` (`string(24)`: `reporter`/`cs`/`system`/`member`/`lead`), `actor_name` (`string(100)`)
   - `event_type` (`string(32)`), `metadata` (`json`, nullable), `created_at` (`timestamp`)
   - index `(ticket_id, created_at)`
6. **`decision_logs`**
   - `id`, `workspace_id` (FK → `workspaces.id`, cascadeOnDelete), `ticket_id` (FK → `tickets.id`, cascadeOnDelete)
   - `decision_source` (`string(16)`: `jev`/`fallback`), `action` (`string(24)`: `ALLOW`/`THROTTLE`/`REROUTE`/`TRIP_CIRCUIT`/`ESCALATE_LEAD`)
   - `target_member_id` (nullable FK → `members.id`, nullOnDelete), `protected_member_id` (nullable FK → `members.id`, nullOnDelete)
   - `critical_blocker_prob` (`decimal(4,3)`), `recovery_violation_prob` (`decimal(4,3)`), `cognitive_impact_score` (`unsignedTinyInteger`), `sticky_revision_prob` (`decimal(4,3)`), `confidence` (`decimal(4,3)`)
   - `raw_response` (`json`), `state_snapshot` (`json`), `reason_summary` (`string(500)`)
   - `overridden_by_user_id` (nullable FK → `users.id`, nullOnDelete), `override_reason` (`text`, nullable), `overridden_at` (`timestamp`, nullable)
   - `timestamps`, index `(workspace_id, action)`, index `(workspace_id, created_at)`

---

## 8. Backend Services, Math & TypeSafe Jev Contract (Atnan)

### 8.1 Deterministic Cognitive Load & Circuit State Calculation (`TelemetryCalculator`)
Recomputed after every assignment, focus start, completion, escalation, override, or cooldown check:
- `wip_points` = sum of `(ticket.cognitive_weight * 12)` for member's tickets in `assigned` or `in_progress`
- `focus_buffer` = `+15` if member has an `in_progress` ticket or `deep_focus_until > now`
- `fatigue_penalty` = `(late_night_count_48h * 10)` + (`cooldown_until > now ? 20 : 0`)
- `active_load_pct` = `min(100, wip_points + focus_buffer + fatigue_penalty)`
- `circuit_state`:
  - `OPEN` if `circuit_tripped_until > now` OR `active_load_pct >= workspace.red_threshold` (85) OR (`cooldown_until > now` AND `active_load_pct >= 50`)
  - `HALF-OPEN` if `active_load_pct >= workspace.amber_threshold` (65) OR `deep_focus_until > now` OR `cooldown_until > now`
  - `CLOSED` otherwise

### 8.2 Direct TypeSafe AI Jev Integration (`JevDecisionService`)
- **Primary Configuration (`.env`):**
  - `JEV_PROVIDER=typesafe` *(primary per user; `openrouter` also supported via `https://openrouter.ai/api/alpha/decisions`)*
  - `JEV_ENDPOINT=https://api.typesafe.ai/v1/systemone`
  - `JEV_MODEL=jev-latest`
  - `JEV_API_KEY=`
  - `JEV_TIMEOUT_MS=3000`
- **Verified Wire Schema (`POST https://api.typesafe.ai/v1/systemone`):**
  - Sends `model`, concise structured `state` (ticket title/description/type, effective timestamp vs work hours, parent ticket owner if revision, and active candidate member states), and parallel typed `questions`:
    1. `is_critical_blocker` (`type: "noul"`) → returns `answers.is_critical_blocker.noul` (`0–1`)
    2. `violates_recovery_boundary` (`type: "noul"`) → returns `answers.violates_recovery_boundary.noul` (`0–1`)
    3. `is_sticky_revision` (`type: "noul"`) → returns `answers.is_sticky_revision.noul` (`0–1`)
    4. `cognitive_load_impact` (`type: "score"`, 5 ordered `criteria` levels 0..4) → returns `answers.cognitive_load_impact.score` (`0.0–4.0`) + `probabilities[]` → mapped deterministically to `cognitive_weight = clamp((int) round(score) + 1, 1, 5)`
    5. `recommended_domain` (`type: "choice"`, `criteria` map for `IT`, `CS`, `Operations`, `Finance`, `Creative`) → returns `choice` + `probabilities`
    6. `recommended_action` (`type: "choice"`, `criteria` map for `allow`, `throttle_to_digest`, `reroute_to_peer`, `trip_circuit_breaker`) → returns `choice` + `probabilities`
    7. `selected_member_id` (`type: "choice"`, `criteria` map for eligible `member_<id>` + `none`) → returns `choice` + `probabilities`
- **Composite `confidence` Calculation (`decimal(4,3)`):**
  - `action_prob = probabilities[recommended_action.choice] ?? 0.5`
  - `domain_prob = probabilities[recommended_domain.choice] ?? 0.5`
  - `blocker_certainty = abs(is_critical_blocker - 0.5) * 2`
  - `confidence = round(0.5 * action_prob + 0.3 * domain_prob + 0.2 * blocker_certainty, 3)`
- **Deterministic Fallback (`DeterministicFallbackEvaluator`):**
  - Triggered cleanly if `JEV_API_KEY` is blank, HTTP fails, times out (`>3000ms`), or schema validation fails. Returns the identical normalized DTO + composite `confidence` and logs `decision_source = 'fallback'`.

### 8.3 Circuit Breaker Routing Policy & Digest Release (`CircuitBreakerEngine`)
1. **Effective Time:** Uses `workspaces.simulated_clock` if set, otherwise workspace local time (`now($workspace->timezone)`).
2. **After-Hours Guard:** If outside `[work_start, work_end]` (or `violates_recovery_boundary >= 0.70`) AND `is_critical_blocker < 0.65` → **`THROTTLE`** (`status = queued_digest`, `scheduled_release_at = next work_start`), increment `protected_count` on primary matched member.
3. **After-Hours Critical Blocker:** If outside `[work_start, work_end]` AND `is_critical_blocker >= 0.65` → route (**`REROUTE`** / **`ALLOW`**) to lowest-load matching `is_standby` or shift-active `CLOSED` peer; if none available → **`ESCALATE_LEAD`** (`status = escalated_lead`).
4. **Daytime Sticky Revision:** During work hours, if `parent_ticket_id` exists and `is_sticky_revision >= 0.65` and `cognitive_weight <= 2` and original owner `circuit_state != 'OPEN'`:
   - If original owner has active `deep_focus_until > now` → **`ALLOW`** (`status = queued_break`, Next-Break Queue).
   - Otherwise → **`ALLOW`** (`status = assigned`) directly to original owner.
5. **Daytime Load Balancing & Circuit Trip:**
   - If preferred/matched member is `OPEN` or (`HALF-OPEN` during `Deep Focus` for tasks `cognitive_weight >= 3`), route to lowest-load matching peer with `circuit_state == 'CLOSED'` → **`REROUTE`** (increment `protected_count` on protected member).
   - If preferred member would cross `red_threshold` (`>= 85%`) and no `CLOSED` peer exists:
     - Set `circuit_tripped_until = now + cooldown_minutes` & `cooldown_until = now + cooldown_minutes` on target member (**`TRIP_CIRCUIT`**), forcing `OPEN`.
     - Park non-critical ticket (`status = parked_circuit`) or raise **`ESCALATE_LEAD`** (`status = escalated_lead`) for critical blockers.
   - Otherwise assign to healthiest matching `CLOSED`/`HALF-OPEN` peer (**`ALLOW`**, `status = assigned`).
6. **Cronless Morning Digest Release (`DigestReleaseService`):** Triggered manually by Lead OR automatically on Control Room/Workspace load/poll when effective clock enters `[work_start, work_end]` for due `queued_digest` / `parked_circuit` tickets—re-running `JevDecisionService` + `CircuitBreakerEngine` against current daytime loads.

---

## 9. Non-Functional Requirements (Security, Performance, Quality, Testing)

- **Security:** Server-side `.env` for `JEV_API_KEY`; webhook authentication via `X-WafGuard-Secret` (`hash_equals`); CSRF + Laravel `FormRequest` validation + rate limiting (`throttle:20,1`) on `/lapor` and webhook routes; RBAC gates enforced in authenticated company mode.
- **UI/UX Quality (Wibi — Techcomfest 25% Visual Aesthetics):** Custom Blade + Tailwind CSS + Alpine.js UI built from scratch (no pre-built templates); crisp telemetry color hierarchy (`CLOSED` emerald, `HALF-OPEN` amber, `OPEN` rose), accessible contrast, and responsive mobile layout.
- **Automated Verification (`php artisan test`):** Feature & Unit tests covering `TelemetryCalculator`, `CircuitBreakerEngine` (Daytime Bug Reroute, Sticky Revision Deep-Focus vs Available, After-Hours Throttle, After-Hours Critical Escalation, Persistent `TRIP_CIRCUIT` + Cooldown), `DigestReleaseService`, `/lapor` direct Jev intake + tracker, `/cs-desk` Tier-1 vs escalation, RBAC boundaries, Demo Session Isolation, Webhook secret validation, Manual Override audit, and `JevDecisionService` live schema parsing + timeout fallback.

---

## 10. Summary of Engineering Calls Made (Review While Reading)

1. **Per-Session Cloned Demo Workspaces + Persisted `simulated_clock`:** Isolates concurrent judges on the hosted URL while ensuring stateless inbound webhooks honor the Simulated Clock Toggle.
2. **Explicit `parked_circuit` & `escalated_lead` Statuses + `circuit_tripped_until`:** Ensures tripped breakers remain persistently `OPEN` until cooldown expires or Lead intervenes, and gives Lead clear actions (`Force Assign`, `Self-Assign`, `Defer`).
3. **Cronless Digest Re-Evaluation:** Releasing `queued_digest` / `parked_circuit` tickets re-runs Jev + Circuit Breaker against live daytime loads without requiring background queue/cron daemons on basic hosting.
4. **Composite `confidence` Formula + Direct TypeSafe System One Schema:** Maps TypeSafe's actual `noul`/`score` (0–4)/`choice` responses cleanly into `decision_logs` (`confidence` `0.000–1.000`).
5. **Local Dev Stack Without XAMPP:** Uses local PHP `8.4.27` (`composer run dev`) + SQLite for instant dev/tests + optional Docker MySQL 8 (`docker-compose.yml`), keeping migrations DB-agnostic.
