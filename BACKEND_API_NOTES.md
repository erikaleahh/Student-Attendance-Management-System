# Backend & API Verification Notes

Checked `backend/routes/api.php` (read-only) against `frontend/src/` API calls. Zero edits were made under `backend/`.

## Checked Endpoints

- **Auth & Session (`/api/login`, `/api/register-options`, `/api/register`, `/api/me`, `/api/logout`, `/api/change-password`)**
  - **Status:** Matches frontend `src/stores/auth.ts`, `Welcome.vue`, `Register.vue`, and `ChangePassword.vue`.
  - **Notes:** Uses Sanctum Bearer token (`sams_token` in `localStorage`) with `auth:sanctum` and `EnsureUserIsActive` middleware.
- **Student Self-Service (`/api/my-attendance`)**
  - **Status:** Matches `MyAttendance.vue` (`student` role).
- **School Operations (`/api/school/dashboard`, `/students`, `/attendance`, `/records`, `/reports`, `/reports/export`, `/schedules`)**
  - **Status:** Matches `Dashboard.vue`, `Students.vue`, `Attendance.vue`, `Records.vue`, `Reports.vue`, and `Schedules.vue` (`admin,teacher` roles).
- **Admin-Only Endpoints (`/api/school/setup`, `/subjects`, `/users`, `/audit`)**
  - **Status:** Matches `Setup.vue`, `Subjects.vue`, `Users.vue`, and `Audit.vue` (`admin` role).

## Inertia / Routing Notes

- The frontend is a standalone Vue 3 + Vue Router SPA (`frontend/src/router/index.ts`) communicating with Laravel 13 via JSON `/api/*` endpoints, not Inertia.js.
- No broken or mismatched backend/API/Inertia contracts were observed during static verification.
