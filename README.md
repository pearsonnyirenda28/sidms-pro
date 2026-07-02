# SIDMS-PRO v2 — Enterprise Municipal Management System

**Integrated Meter Readings and Municipal Police Management System**
*Enterprise Edition — CIA Triad · WebSockets · Virtual Meetings · Print Protection*

---

## 🚀 Quick Start (XAMPP / Local)

The fastest path is the bundled setup script:
```bash
bash setup.sh
```
It installs Composer + npm dependencies, creates `.env`, runs migrations and seeders, links storage, and builds assets. Or follow the manual steps below.

```bash
# 1. Place project in htdocs or any web root
# 2. Install dependencies
composer install
npm install

# 3. Environment setup
cp .env.example .env
php artisan key:generate

# 4. Edit .env — set your DB credentials
#    DB_DATABASE=sidms_pro_v2
#    DB_USERNAME=root
#    DB_PASSWORD=

# 5. Create the database in phpMyAdmin or MySQL CLI
#    CREATE DATABASE sidms_pro_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 6. Run migrations (in order — circular FK resolved automatically)
php artisan migrate

# 7. Seed all roles, departments, and users
php artisan db:seed

# 8. Build frontend assets
npm run build        # production
npm run dev          # development (hot reload)

# 9. Link storage
php artisan storage:link

# 10. Start the app
php artisan serve

# 11. (Optional) Start WebSocket server (Reverb)
php artisan reverb:start

# 12. (Optional) Start queue worker for OCR processing
php artisan queue:work --queue=default --tries=3
```

---

## 👤 Default Login Credentials

> ⚠️ Change all passwords immediately after first login.

| Role             | Email                       | Password         |
|------------------|-----------------------------|------------------|
| **Super User 1** | superuser1@sidms.local      | SuperUser@1234!  |
| **Super User 2** | superuser2@sidms.local      | SuperUser@5678!  |
| Exec Boss 1      | boss1@sidms.local           | Boss@1234!       |
| Exec Boss 2      | boss2@sidms.local           | Boss@5678!       |
| PA 1             | pa1@sidms.local             | PA@1234!         |
| PA 2             | pa2@sidms.local             | PA@1234!         |
| HOD Finance      | hod.finance@sidms.local     | HOD@1234!        |
| HOD Water        | hod.water@sidms.local       | HOD@1234!        |
| HOD Police       | hod.police@sidms.local      | HOD@1234!        |
| HOD HR           | hod.hr@sidms.local          | HOD@1234!        |
| HOD Housing      | hod.housing@sidms.local     | HOD@1234!        |
| HOD ICT          | hod.ict@sidms.local         | HOD@1234!        |
| Staff (×6)       | staff.{dept}@sidms.local    | Staff@1234!      |
| Auditor          | auditor@sidms.local         | Auditor@1234!    |

---

## 🔧 Database & Bootstrap Fixes (this release)

- **Circular foreign key resolved**: `departments.hod_id`/`boss_id` reference `users`, while `users.department_id` references `departments`. This is split across two migrations (`011` then `012`) so each table exists before the other references it. **Verified by executing the actual generated SQL against a live MariaDB 10.11 instance** — 16 tables, 31 foreign keys, zero errors.
- **Removed duplicate/broken migrations**: two conflicting `is_admin` migrations, an `access_logs.file_id` migration that lacked a nullable guard, and `workflow_steps`/`workflow_submissions` migrations that referenced a non-existent `workflows` table.
- **All migrations are now idempotent**: every `ALTER TABLE` is guarded with `Schema::hasColumn()` checks, so re-running migrations on a partially-migrated database never errors.
- **Seeder order fixed and verified**: `RolesAndPermissionsSeeder` → `DepartmentsSeeder` → `EnterpriseUsersSeeder`, with the department↔HOD circular reference resolved via a post-insert `UPDATE` (also verified live).
- **Critical bootstrap bug fixed**: this project ships an `app/Http/Kernel.php`, but Laravel 11's `public/index.php` boots directly from `bootstrap/app.php` and never loads that class — so `HandleInertiaRequests` and `SessionSecurityMiddleware` were silently never running, meaning Inertia pages had no shared `auth.user` prop. Fixed by registering both in `bootstrap/app.php`'s `withMiddleware()`.
- **Performance fix**: `SessionSecurityMiddleware` was writing an activity-log database row on *every single HTTP request* for every logged-in user. Changed to log only once per new session, preserving the hijack-detection behaviour.
- **Known pre-existing gap (not introduced by this release)**: `AuthController::showVerifyOTP()` renders `Auth/VerifyOTP`, but that Vue page was never created in the original project. Add a page at `resources/js/Pages/Auth/VerifyOTP.vue` if you use the OTP login flow.



### Confidentiality
- Documents are **private by default** (`is_public = false`)
- Files stored with **UUID-encrypted storage names** (not original filename on disk)
- Downloads via **signed, time-limited URLs** (15 min expiry)
- **Department isolation**: users can only access their own department's data
- **RBAC**: 6 roles with 30+ granular permissions
- **Content Security Policy** headers on every response
- **Print protection**: CSS `@media print` + JS `beforeprint` + `window.print()` override

### Integrity
- **SHA-256 file hash** computed on upload and verified on every download
- **Tamper detection**: `is_tampered` flag set automatically on hash mismatch
- **Immutable edit log** (`document_edit_logs`): append-only, each row self-hashes
- **Version counter** incremented on every edit
- **Extracted text hash** stored after OCR (detects text modification)
- Full **audit trail** on all sensitive operations (Spatie Activity Log)

### Availability
- **Database indexes** on all queried columns
- **Caching** with `Cache::remember()` for dashboards
- **Queue workers** for OCR (non-blocking upload flow)
- **Health endpoint**: `/up`
- **3 retry attempts** on failed OCR jobs with 30s backoff
- Graceful error handling + fallback paths in OCR extraction

---

## 📡 WebSocket Real-Time Notifications

### Architecture
```
User action (edit doc, start meeting)
        ↓
Controller fires Event (e.g. DocumentModified)
        ↓
Event implements ShouldBroadcast
        ↓
Laravel Reverb (local) / Pusher (cloud)
        ↓
Frontend Echo listener (Vue NotificationBell)
        ↓
Toast popup + badge count + database notification
```

### Channels
| Channel | Who subscribes | Events |
|---|---|---|
| `private-user.{id}` | Each user (personal) | `notification.new` |
| `private-department.{id}` | Dept members + super | `document.modified`, `meeting.started` |
| `private-super.global` | Super users only | All document + meeting events |
| `meetings.public` | All (global meetings) | `meeting.started` |

### Start Reverb (local WebSocket server)
```bash
php artisan reverb:start
# or with specific host/port:
php artisan reverb:start --host=0.0.0.0 --port=8080
```

---

## 🎙️ Virtual Board Meetings

Powered by **Jitsi Meet** (open-source, no licence, works without account).

### Flow
1. Authorised user schedules meeting → invitations sent via WebSocket notifications
2. Host clicks **▶ Start** → meeting goes **live** → all invitees get real-time toast alert
3. Attendees click **🔴 Join Live** → Jitsi room loads in full-screen
4. Host/secretary types **meeting minutes** in side panel — saved to DB
5. Host clicks **⏹ End Meeting** → duration recorded, attendee log updated

### Configuration
```env
JITSI_SERVER=https://meet.jit.si   # default (public, free)
# For self-hosted Jitsi:
JITSI_SERVER=https://jitsi.yourmuni.gov
```

---

## 📄 OCR Document Intelligence

### Supported Formats
PDF, PNG, JPG, JPEG, TIFF, BMP (max 20MB)

### Processing Flow
```
Upload → UUID rename → SHA-256 hash → queue OCR job
     → Tesseract / pdftotext extraction
     → Named entity detection (amounts, dates, IDs, invoices)
     → AI summary generation
     → Full-text index for search
```

### Extracted Entity Types
`invoice_number` · `amount` · `date` · `id_number` (ZW format) · `phone` · `case_reference`

### Print Prevention & Watermarking (identity-traceable)
1. **CSS** — print-blocked documents render nothing on paper; print-allowed documents hide UI chrome (`print:hidden` on buttons/tabs) but keep the content.
2. **JavaScript** — `beforeprint` listener + Ctrl+P/Cmd+P intercept + `window.print()` override, active only when `print_protected` is true.
3. **HTTP header** — `Permissions-Policy: print-src 'none'` (browser support varies).
4. **Identity watermark** (`Components/DocumentWatermark.vue`) — a tiled, rotated, semi-transparent SVG pattern showing the **viewing user's name, email, organization name, and classification** (CONFIDENTIAL / INTERNAL based on `is_public`). Shown on screen at all times — this deters phone-camera photos, which print-blocking can't stop — and, for documents where printing is explicitly allowed, survives into the printed page so a leaked paper copy traces back to whoever printed it.
5. **Copyright footer** (`Components/CopyrightFooter.vue`) — "© {year} {Organization} — confidential property of {Organization}" plus the document ID, shown on screen and forced visible in print.

Organization name is configurable via `ORGANIZATION_NAME` in `.env` (falls back to `APP_NAME`). Note: the watermark/copyright are applied to the **in-app viewer and its print output**, not burned into the raw downloaded file's bytes — the download endpoint is protected separately via private-by-default access, signed time-limited URLs, and SHA-256 integrity verification.

---

## 🏗️ System Hierarchy

```
SUPER USERS (2)
│ └─ Full global governance, emergency controls, all OCR, all audits
│
EXECUTIVE BOSSES (2)
│ └─ Multi-department oversight, approve escalated workflows
│
PERSONAL ASSISTANTS (2)
│ └─ Scheduling, document uploads, workflow submission
│
HEADS OF DEPARTMENTS (6)  — Finance | Water | Police | HR | Housing | ICT
│ └─ Dept staff management, approve readings/incidents, dept OCR
│
AUDITOR
│ └─ Read-only access across all departments
│
DEPARTMENT STAFF (×6)
  └─ Meter entry, incident reports, document uploads
```

---

## 🔑 Key Routes

| Route | Description | Min Role |
|---|---|---|
| `/super/dashboard` | Global analytics + emergency controls | Super User |
| `/super/audit-logs` | System-wide activity log | Super User |
| `/super/system-health` | DB/storage/OCR/queue health | Super User |
| `/meetings` | Board meeting list | All |
| `/meetings/create` | Schedule new meeting | HOD + |
| `/meetings/{id}/room` | Jitsi video room | Invited |
| `/ocr` | Document list | Dept members |
| `/ocr/{id}` | Document view (print-protected) | Access-checked |
| `/notifications` | Notification centre | All |
| `/meters` | Meter readings | Water dept |
| `/police` | Incident management | Police dept |
| `/departments` | Department management | Super User |

---

## ⚡ Performance Features
- Composite DB indexes on all multi-column query patterns
- `Cache::remember(60)` on dashboard stats
- Chunked notifications (100 at a time) for global broadcasts
- Eager loading with `.with()` to eliminate N+1 queries
- Queue workers offload OCR (CPU-heavy) from HTTP cycle
- `softDeletes` on documents — no permanent data loss
- `SESSION_ENCRYPT=true` in .env for session confidentiality

---

## 🧰 Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2 · Laravel 11 |
| Frontend | Vue 3 · Inertia.js · Tailwind CSS |
| Database | MySQL 8 |
| Auth | Laravel Jetstream + Fortify |
| Authorization | Spatie Laravel Permission |
| WebSockets | **Laravel Reverb** (local) / Pusher (cloud) |
| OCR Engine | Tesseract OCR + pdftotext (poppler-utils) |
| Video Meetings | **Jitsi Meet** (self-hosted or meet.jit.si) |
| Activity Logs | Spatie Laravel Activitylog |
| API Security | Laravel Sanctum + signed URLs |
| Queue | Database (dev) · Redis/Horizon (prod) |

---

## 📦 New Files in v2

```
app/Events/
  DocumentModified.php      ← CIA-I broadcast on every doc change
  NewSystemNotification.php ← per-user WebSocket push
  MeetingStarted.php        ← broadcast to dept/global when meeting goes live

app/Services/
  NotificationService.php        ← create + broadcast notifications
  DocumentIntegrityService.php   ← SHA-256 hash, tamper detect, signed URLs
  OCR/OcrService.php             ← Tesseract + entity extraction

app/Http/Controllers/
  Meetings/BoardMeetingController.php
  NotificationController.php
  OcrDocumentController.php      ← updated with CIA + notifications

app/Http/Middleware/
  SecurityHeadersMiddleware.php  ← CIA Triad headers (CSP, HSTS, etc.)
  SuperUserMiddleware.php
  DepartmentMiddleware.php

app/Models/
  BoardMeeting.php  MeetingAttendee.php  MeetingMinute.php
  SystemNotification.php
  OcrDocument.php   DocumentEntity.php

app/Jobs/ProcessOcrDocumentJob.php

resources/js/
  Components/NotificationBell.vue  ← real-time bell with toast popups
  Pages/Meetings/Index.vue
  Pages/Meetings/Create.vue
  Pages/Meetings/Room.vue          ← Jitsi embed + minutes sidebar
  Pages/Notifications/Index.vue
  Pages/OCR/Show.vue               ← print prevention + CIA-I indicators

database/migrations/               ← 9 clean, ordered migrations (no circular FKs)
database/seeders/                  ← 3 seeders in correct dependency order
routes/enterprise.php              ← all new routes
routes/channels.php                ← WebSocket channel authorization
```

---

*SIDMS-PRO v2 — Built for enterprise municipal governance.*
