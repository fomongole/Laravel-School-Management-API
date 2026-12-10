# Fix TODOs — School Management Backend

> Generated from a full code review. Scope: **only features that are built**. Missing features (invoice listing, parent-onboarding endpoints, school creation, etc.) are intentionally **not** listed here.
>
> Current baseline after fixes: `php artisan test` → **55 passed / 160 assertions**. `vendor/bin/pint --test` → **passing**.
> Each item below was confirmed by reading the code; items marked ✅ were additionally reproduced with throwaway probe tests.

Legend: **P0** = release blocker, **P1** = high, **P2** = medium, **P3** = craft/polish.

### Implementation notes (decisions taken)

- Cross-tenant access now returns **404** (not 403/422) via the shared `App\Services\Concerns\EnsuresTenantAccess` trait, so other schools' record ids are indistinguishable from missing ones. Intra-school domain errors (enrollment, duplicates, overpayment, wrong year) remain **422**.
- Invoice numbers now include the school id (`INV-S{school}-{year}-{sequence}`) because `invoice_no` has a global unique index; the sequence is still per school and generated under `lockForUpdate()`.
- Parent onboarding was added (`POST /api/parents`, `POST /api/parents/{parent}/students`) so the existing absence-notification listener is reachable end-to-end.
- `App\Models\Fee` is intentionally retained (documented in the model) because the `fees` table exists but fee-head billing is not wired into the current invoice flow.
- `declare(strict_types=1)` was added across `app/`; the whole codebase was formatted with Pint and a CI workflow runs `pint --test` + `php artisan test`.

---

## P0 — Release blockers

- [x] **✅ Public registration allows `role=super_admin` (critical auth bypass).**
  - Where: `app/Http/Requests/Auth/RegisterRequest.php:22`, `app/Services/AuthService.php` (`register()`).
  - Problem: `role` is validated against `UserRole::values()`, which includes `super_admin` and `admin`. `school_id` is never set. `POST /api/register` with `role=super_admin` returns `201` + a working token.
  - Fix: only allow `student`/`parent`/`teacher` (or restrict to `student`/`parent`) on public registration, or move staff creation behind authenticated admin endpoints. Never trust a client-supplied `super_admin`/`admin` role. Assign `school_id` server-side (or require a valid, non-null school for school-scoped roles).
  - Test: `POST /api/register` with each disallowed role must return `422` and create no super-admin user.

- [x] **✅ Attendance accepts students from another school / outside the class.**
  - Where: `app/Services/AttendanceService.php` (`markBulk()`), `app/Http/Requests/Attendance/StoreAttendanceRequest.php:25`.
  - Problem: only the *class* is tenant-checked. `records.*.student_id` is validated with `exists:users,id` only. A School A teacher can mark attendance for School B students → `200`, row written. Students not enrolled in the class are also accepted.
  - Fix: inside the transaction, verify every `student_id` (a) belongs to `$schoolClass->school_id` and (b) is an enrolled student in `$schoolClass->id`. Reject the whole batch with `422` if any record fails. Consider validating uniqueness of `records.*.student_id`.
  - Test: cross-school student → `422`; unenrolled student → `422`; no rows written.

- [x] **✅ Marks accept students from another school / outside the assessment's class.**
  - Where: `app/Services/MarkService.php` (`storeBulk()`), `app/Http/Requests/Mark/StoreMarkRequest.php:20`.
  - Problem: same as attendance. `marks.*.student_id` only checked for existence. Cross-school grading returns `200` and writes the row. Also no check that the user is a `student` role.
  - Fix: verify each student belongs to the assessment's school, is enrolled in `assessment->school_class_id`, and has role `student`. Reject the batch atomically.
  - Test: cross-school grading → `422`; grading a teacher/parent → `422`.

- [x] **✅ Student `update()` / `delete()` are fatally broken (missing import).**
  - Where: `app/Services/StudentService.php` lines ~61 and ~89.
  - Problem: throws `ValidationException` but never imports `Illuminate\Validation\ValidationException`, so PHP resolves `App\Services\ValidationException`. Probe result: `Error: Class "App\Services\ValidationException" not found`. The Livewire "Edit" and "Delete" student actions hit this path every time.
  - Fix: add `use Illuminate\Validation\ValidationException;`. Search the rest of `app/Services` for the same unqualified usage.
  - Test: feature tests for student update and delete, including the cross-tenant rejection path.

- [x] **UI logout returns 404.**
  - Where: `resources/views/layouts/admin.blade.php:56` posts to `/logout`; only `POST /api/logout` exists (`routes/api.php:24`).
  - Problem: the form is a session/web request against an API route that doesn't exist in the web route table.
  - Fix: add a web logout route/handler (e.g. `Route::post('/logout', ...)` calling `Auth::logout()` + `session()->invalidate()`), or convert the button to a Livewire action.
  - Test: authenticated user posts `/logout`, is logged out and redirected to login.

- [x] **✅ Invoice numbering collides and is not tenant-scoped.**
  - Where: `app/Services/FinanceService.php:26`.
  - Problem: `'INV-'.year.'-'.str_pad(Invoice::count() + 1, 4, '0', ...)`. Deleting any invoice makes the next insert collide with an existing number → `500` (probe: delete invoice 1 of 2, next create → `500`). Also a single global sequence, so schools share/leak numbering.
  - Fix: use a dedicated per-school sequence table or `Invoice::max()` inside a transaction with a lock, or a database sequence. Scope the number per school (e.g. include a school code), and handle unique-constraint retries.
  - Test: create → delete → create must not 500; two schools get independent numbering; concurrent creation never duplicates.

- [x] **✅ Invoice accepts another school's `school_year_id`.**
  - Where: `app/Services/FinanceService.php` (`generateInvoice()`), `app/Http/Requests/Finance/StoreInvoiceRequest.php`.
  - Problem: `exists:school_years,id` checks existence only. Probe: School A admin creates an invoice with School B's year → `201`. Also no check that the target user is a `student` or that the student/year belong together.
  - Fix: resolve the year and verify `school_year_id` belongs to the student's school; verify `student->role === STUDENT`. Add tests.

---

## P1 — High severity

- [x] **No role authorization on report read endpoints.**
  - Where: `routes/api.php` (`/reports/students/{student}`, `/reports/classes/{class}`), `app/Http/Controllers/ReportController.php`, `app/Services/ReportService.php`.
  - Problem: routes have `auth:sanctum` only. Any authenticated student/parent in the same school can read another student's report. `ReportService` checks tenant but not role. Also `{student}` is any `User`, not necessarily a student.
  - Fix: add role authorization (policy/FormRequest/middleware) — e.g. admins/super-admins/teachers only, and restrict students/parents to self/their children. Verify the bound user is a `student`.

- [x] **Money is float/loose-comparison and not locked.**
  - Where: `app/Services/FinanceService.php` (`recordPayment()`).
  - Problem: `$invoice->amount_paid + $data['amount']`, `==` comparisons, and no `lockForUpdate()`. Concurrent payments can both pass the balance check.
  - Fix: store minor units (integers) or use `bcmath`; wrap the read-modify-write in `DB::transaction` with `$invoice->lockForUpdate()`; compare with strict integer/string math.

- [x] **Cancelled invoices can still receive payments.**
  - Where: `app/Services/FinanceService.php` (`recordPayment()`).
  - Problem: only `InvoiceStatus::PAID` is blocked; `CANCELLED` is ignored.
  - Fix: reject payments for `PAID` **and** `CANCELLED` invoices.

- [x] **Duplicate enrollment returns `500`, and a test asserts it.**
  - Where: `app/Services/EnrollmentService.php`, `tests/Feature/EnrollmentTest.php:86`.
  - Problem: relies on the DB unique constraint and lets `QueryException` bubble. The test literally expects `500`, codifying the bug.
  - Fix: catch the unique violation (or pre-check) and return a `422` validation error. Update the test to assert `422`.

- [x] **`admission_no` and `employee_no` are globally unique.**
  - Where: `database/migrations/2026_12_08_074154_create_student_profiles_table.php:16`, `database/migrations/2026_12_08_074153_create_teacher_profiles_table.php:16`.
  - Problem: two schools can never both use `ADM-001` / `EMP-001`. Wrong for multi-tenant.
  - Fix: change to composite unique `['school_id', 'admission_no']` and `['school_id', 'employee_no']`; update Form Request uniqueness rules to be school-scoped.

---

## P2 — Medium

- [x] **Report math is semantically wrong.**
  - Where: `app/Services/ReportService.php` (`getStudentReport()`, `getClassReport()`).
  - Problem: averages raw `score` across assessments with different `max_score` (a 20-mark quiz weighted equal to a 100-mark exam); attendance rate counts only `present`, so `late`/`excused` are treated as absent.
  - Fix: normalize scores by `max_score` (percentage) before averaging, or weight by max_score; define attendance policy explicitly (e.g. present + late = attended) and document it.

- [x] **Notification bell is never rendered; notification links are dead.**
  - Where: `resources/views/components/⚡notification-bell.blade.php`, both layouts, `app/Notifications/*.php`.
  - Problem: the component exists but is not included in `layouts/admin.blade.php` or `layouts/app.blade.php`. Email actions point to `/api/invoices/{id}` and `/api/attendance`, which don't exist.
  - Fix: render the bell in the admin layout; point notification actions at real routes or remove them.

- [x] **Absence notifications cannot be exercised end-to-end.**
  - Where: `app/Listeners/NotifyParentsOfAbsence.php`, `database/migrations/...parent_student...`.
  - Problem: the pivot + listener exist, but there is no endpoint/UI to create parents or attach them to students, so in practice nobody receives these notifications.
  - Fix: add the minimal parent create/link path (or seed/link in an admin flow) so the built feature is actually reachable. If intentionally out of scope, document it.

- [x] **Tenant rejection uses `422` and isolation is ad hoc.**
  - Where: all `app/Services/*`.
  - Problem: cross-tenant access returns validation errors instead of `403`/`404`; every service re-implements the `role !== SUPER_ADMIN` + `school_id` check. One forgotten `if` = one data leak.
  - Fix: introduce policies or a tenant global scope + role middleware; standardize `403`/`404` for authorization failures.

- [x] **Livewire methods can load other tenants' records into public state.**
  - Where: `resources/views/pages/⚡manage-students.blade.php` (`edit($id)`), `⚡manage-invoices.blade.php` (`startPayment($id)`).
  - Problem: `findOrFail($id)` with no tenant check; public Livewire methods are callable from the client, so crafted payloads can pull another school's record into public properties.
  - Fix: scope the lookup by `auth()->user()->school_id` (except super-admin) or route through tenant-checked services.

- [x] **Password editing silently does nothing.**
  - Where: `resources/views/pages/⚡manage-students.blade.php`, `app/Services/StudentService.php` (`update()`).
  - Problem: the UI offers "Leave blank to keep" but the service never updates `password`.
  - Fix: if a password is provided, hash and persist it; otherwise leave unchanged. Cover with a test.

- [x] **Invoice `total_amount` has no upper bound.**
  - Where: `app/Http/Requests/Finance/StoreInvoiceRequest.php`.
  - Problem: `numeric|min:1` with a `decimal(10,2)` column; oversized input causes a DB error.
  - Fix: add `max:99999999.99` (or derive from column precision).

---

## P3 — Craft / polish

- [x] **Remove dead / unrouted code.**
  - `StudentService::update()/delete()` are only reachable from Livewire (and currently broken).
  - `AssessmentService::getForUser()` and `FinanceService::getForUser()` are used only by Livewire, not the API — keep intentionally or move.
  - Unused: `app/Models/Fee.php` (no table usage anywhere in flows), `MarkService::$now`.
  - Decide and document, or delete.

- [x] **Events dispatched inside transactions with queued listeners.**
  - Where: `app/Services/AttendanceService.php`, `app/Services/FinanceService.php`.
  - Problem: queued listeners can be processed before commit unless `after_commit` is configured.
  - Fix: use `->afterCommit()` / `after_commit` config, or dispatch after the transaction returns.

- [x] **Formatting / CI.**
  - `vendor/bin/pint --test` currently fails on ~100 files (EOF newline, braces, import order, etc.).
  - Fix: run `./vendor/bin/pint`, commit the result, and add a CI step (`pint --test` + `php artisan test`) so it can't regress.

- [x] **Add `declare(strict_types=1);`** across `app/` for consistent typing (optional but cheap).

- [x] **Fix N+1s in the admin UI.**
  - `SchoolClassService::getForUser()` → views access `$class->schoolYear->name` without eager loading.
  - `EnrollmentService::getForUser()` eager-loads `student` but not `student.studentProfile`.

- [x] **Dashboard is empty for super-admins.**
  - `resources/views/pages/⚡dashboard.blade.php` filters by `auth()->user()->school_id`, which is `null` for super-admins → all counts are zero.
  - Fix: branch on super-admin and count globally (or add a school selector).

- [x] **No rate limiting on login / registration.**
  - `AuthService::login()` and the Livewire login page have no throttle. Add `throttle` middleware / `RateLimiter` on auth endpoints.

---

## Test-suite gaps (add these as part of the fixes)

- [x] Public registration cannot create privileged roles.
- [x] Cross-school attendance and marks are rejected.
- [x] Student update / delete works and rejects cross-tenant access.
- [x] Invoice numbering survives deletes and is per-school.
- [x] Invoice rejects a foreign `school_year_id`.
- [x] Reports require an allowed role (student/parent cannot read others).
- [x] Concurrent/partial payments cannot overpay (lock + money math).
- [x] Duplicate enrollment returns `422`.
- [x] `pint --test` and `php artisan test` run in CI.

---

## CRUD completion pass (2026-12-09)

Follow-up audit found the API was create + list only: no `PUT/PATCH/DELETE`, no show endpoints,
and several modules had no admin UI. This pass completed the CRUD surface without touching Auth.

> Current baseline: `php artisan test` → **107 passed / 296 assertions**. `vendor/bin/pint --test` → **passing**.

### API

- [x] Students: `GET /students`, `GET /students/{student}`, `PATCH /students/{student}`, `DELETE /students/{student}`.
- [x] Teachers: list/show/update/delete + `UpdateTeacherRequest`.
- [x] School years / subjects / classes: show/update/delete, with delete guards when classes, enrollments or assessments still reference the record.
- [x] Parents: list/show/update/delete, plus `DELETE /parents/{parent}/students` to unlink children.
- [x] Enrollments: list/show/update (`active` / `completed` / `withdrawn`) and delete.
- [x] Assessments: list/show/update/delete; moving an assessment that already has marks is rejected.
- [x] Invoices: list/show/cancel + `GET /invoices/{invoice}/payments`; `CANCELLED` is now reachable and unpaid-only.
- [x] Added `InvoiceResource` and `PaymentResource`.

### Authorization

- [x] Added `App\Http\Controllers\Concerns\AuthorizesRoles` for controller actions without a FormRequest.
- [x] Destructive and money-moving endpoints are admin-only; reads are limited to staff (teachers for academic data, admins for finance/parent directories).
- [x] Cross-tenant access still returns `404` via `EnsuresTenantAccess`; role failures return `403`.

### Admin UI

- [x] New pages: Subjects, Teachers, Parents (full create/edit/delete, child linking).
- [x] School years, classes, enrollments, assessments and invoices now expose edit/delete/withdraw/cancel actions.
- [x] Sidebar links added for the new pages.
- [x] Added `tests/Feature/AdminUiTest.php` to render every admin page with and without records.

### Tests

- [x] Feature coverage for every new endpoint, tenant-hiding path and role denial (`WriteAuthorizationTest`).
