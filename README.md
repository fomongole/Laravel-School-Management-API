# School Management System API

A Laravel API for managing school operations across multiple schools. The codebase includes token authentication, school-scoped academic records, attendance, assessments and marks, student reports, fee invoices and payments, and parent/payment notifications.

## Project Overview

The application models schools as tenants and associates school users and operational records with a `school_id`. A `super_admin` can work across schools; school-scoped users are restricted to their own school's records in the relevant service methods.

Current capabilities include:

- **Authentication:** registration, login, current-user lookup, and logout using Sanctum personal access tokens.
- **Academics:** school years, subjects, classes, teachers, students, and student enrollments.
- **Attendance:** bulk attendance marking, with absence notifications to linked parents.
- **Assessments:** assessment creation, bulk mark entry, and student/class performance reports.
- **Finance:** invoice generation and payment recording.
- **Notifications:** queued notifications for recorded payments and student absences, delivered through Laravel's database and mail notification channels.

The endpoints currently implemented are listed in the [API Endpoints Directory](#api-endpoints-directory). That directory reflects the routes in `routes/api.php`; for example, there are no invoice listing or read endpoints in the current route set.

## Tech Stack & Tools

| Tool | Purpose in this project |
| --- | --- |
| PHP `^8.3` | Runtime requirement declared in `composer.json` (PHP 8.3 through PHP 8.x; PHP 9 is outside this constraint). |
| Laravel Framework `^13.17` | Routing, dependency injection, validation, Eloquent ORM, migrations, queues, events, and notifications. |
| Laravel Sanctum `^4.0` | Issues and authenticates API personal access tokens through `auth:sanctum`. |
| SQLite (default) | Local and test database choice in `.env.example` and `phpunit.xml`; tests use an in-memory SQLite database. |
| MySQL, MariaDB, PostgreSQL, SQL Server | Alternative database connections available in `config/database.php`. The project does not include a Docker Compose file or provision a database container. |
| Laravel database queue | Default queue backend in `.env.example`; stores queued listener jobs in the database `jobs` table. |
| Laravel Notifications | Sends payment and absence notifications to database and mail channels. The example environment uses the `log` mailer. |
| Pest and PHPUnit | Test suite and test runner; Pest is configured with the Laravel plugin and PHPUnit provides the underlying test framework. |
| Faker | Generates test and seed data through model factories. |
| Laravel Pint | PHP code formatting. |
| Laravel Tinker | Interactive Laravel console for local development. |
| Laravel Pail | Command-line log viewer available for local troubleshooting. |
| Laravel PAO | Development dependency included in Composer for agent-oriented test output. |

Docker is an optional way to run a local MySQL database, not a required or preconfigured project component.

## Architecture & Intentional Design Decisions

### Service-oriented request handling

The API generally follows a layered Laravel structure:

- **Controllers** accept the HTTP request, delegate domain work to a service, and construct the HTTP response.
- **Form Requests** validate the inputs for the API's write operations before controller logic runs.
- **Services** implement the main workflows, including tenant checks and business rules.
- **Eloquent Models** represent users, schools, academic records, attendance, assessments, invoices, and payments.
- **API Resources** shape selected responses, including school years, subjects, classes, students, teachers, enrollments, and assessments.

This is a service-oriented Laravel architecture, rather than a strict Clean Architecture implementation: response formatting is not uniform across every controller, and some endpoints return models or report arrays directly instead of using a Resource.

### Multi-tenancy and school ownership

School-owned records contain a `school_id`. Services use the authenticated user's role and `school_id` to scope list queries, assign ownership during creation, or reject cross-school operations. For example, enrollment validates that the student, class, and school year belong to the authenticated user's school; finance, attendance, assessment, marks, and reports also perform relevant ownership checks.

`super_admin` is the explicit cross-school exception in these workflows. The current implementation does **not** register a universal Eloquent tenant scope or a dedicated tenant middleware in `routes/api.php`; isolation is enforced in the relevant service methods. Review each new service operation for tenant ownership rules when adding endpoints.

### Roles and users without a school

`UserRole` is a backed PHP enum with `super_admin`, `admin`, `teacher`, `student`, and `parent` values. The user model casts its `role` attribute to this enum. The database seeder creates a `super_admin` user with `school_id = null`, while school users receive a school ID.

Super-admin behavior is implemented explicitly in relevant services: super admins can query across schools or provide a school ID when creating school-owned records. The API route group itself applies authentication (`auth:sanctum`) but does not define separate role middleware. Seeded credentials are for local development only; change or disable them outside a disposable local environment.

### Backed enums

Native PHP enums provide constrained domain values and are cast by the relevant models:

- `UserRole`: super admin, admin, teacher, student, parent.
- `InvoiceStatus`: unpaid, partial, paid, cancelled.
- `AttendanceStatus`: present, absent, late, excused.
- `AssessmentType`: quiz, test, exam, assignment, project.

Using backed enums centralizes these values and makes model attributes typed rather than relying on arbitrary strings throughout the application.

### Transactions and idempotent bulk operations

Transactions protect multi-step operations that must stay consistent. They are used for creating a user with a teacher/student profile, school-year activation, bulk attendance and mark updates, and payment recording. In finance, the payment and invoice balance/status update happen together; an overpayment raises a validation error and rolls back that transaction.

Bulk attendance and marks use `updateOrCreate` rather than unconditionally inserting rows. Attendance matches a student and date; marks match an assessment and student. Repeating a bulk request therefore updates the matching record instead of intentionally adding another one.

### Event-driven notifications

The finance and attendance workflows dispatch domain events rather than directly performing notification delivery:

- `PaymentReceived` is dispatched after the payment transaction completes. `SendPaymentReceipt`, a queued listener, handles notifying the student.
- `StudentMarkedAbsent` is dispatched when an attendance record is marked absent. `NotifyParentsOfAbsence`, a queued listener, looks up the student's linked parents and notifies them.

Listeners are registered in `AppServiceProvider` and implement Laravel's `ShouldQueue` contract. This keeps notification delivery out of the main request workflow; run a queue worker for notifications to be processed. The notification classes use database and mail channels. With the example `.env`, mail is logged rather than delivered by an external mail provider.

## API Design & Flow

The API routes are defined in `routes/api.php` and receive Laravel's `/api` prefix through application routing configuration. The request flow is generally:

```text
Route -> API middleware -> Form Request validation (write endpoints)
      -> Controller -> Service -> Eloquent Model -> API Resource/JSON response
```

Not every endpoint uses every stage: reads do not need a write Form Request, and some controller responses return a model or report array directly. Public routes are limited to registration and login. Other application routes are grouped under `auth:sanctum`.

### Response conventions

Responses commonly include one or both of `data` and `message`, but there is no custom global response envelope applied uniformly across the API.

Example create response:

```json
{
  "message": "Student enrolled successfully",
  "data": {
    "...": "..."
  }
}
```

Validation errors use Laravel's JSON validation format, including `message` and `errors`. Resource collections use Laravel's resource collection structure, which may include `data`, `links`, and `meta` for pagination. Some successful bulk operations return a `message` without a `data` field.

### HTTP status codes

Typical outcomes include:

| Status | Meaning |
| --- | --- |
| `200 OK` | Successful reads, login/logout, and bulk attendance/mark operations. |
| `201 Created` | Successful registration and resource creation, including invoices and payments. |
| `401 Unauthorized` | A protected route is called without valid Sanctum authentication. |
| `404 Not Found` | A route or implicitly bound model cannot be found. |
| `422 Unprocessable Content` | Form Request or service-level validation fails, including invalid business rules. |
| `500 Internal Server Error` | An unexpected, unhandled server error. |

## API Endpoints Directory

All paths below are relative to the local base URL `http://localhost:8000`. Public endpoints do not require a bearer token. Every other endpoint has the `auth:sanctum` middleware in addition to Laravel's API route middleware. GET routes also support HEAD requests.

### Authentication

| Method | URI | Middleware | Description |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Public | Register a user and issue an access token. |
| `POST` | `/api/login` | Public | Authenticate credentials and issue an access token. |
| `GET` | `/api/me` | `auth:sanctum` | Return the authenticated user. |
| `POST` | `/api/logout` | `auth:sanctum` | Revoke the current access token. |

### Academics and school setup

| Method | URI | Middleware | Description |
| --- | --- | --- | --- |
| `GET` | `/api/school-years` | `auth:sanctum` | List school years visible to the authenticated user (paginated). |
| `POST` | `/api/school-years` | `auth:sanctum` | Create a school year; a super admin supplies the target school. |
| `GET` | `/api/subjects` | `auth:sanctum` | List subjects visible to the authenticated user (paginated). |
| `POST` | `/api/subjects` | `auth:sanctum` | Create a subject for the user's school or a super admin-selected school. |
| `GET` | `/api/classes` | `auth:sanctum` | List classes visible to the authenticated user (paginated). |
| `POST` | `/api/classes` | `auth:sanctum` | Create a class associated with a school year. |

### Students, teachers, and enrollment

| Method | URI | Middleware | Description |
| --- | --- | --- | --- |
| `POST` | `/api/teachers` | `auth:sanctum` | Create a teacher user and profile for a school. |
| `POST` | `/api/students` | `auth:sanctum` | Create a student user and profile for a school. |
| `POST` | `/api/enrollments` | `auth:sanctum` | Enroll a student in a class and school year. |

### Attendance

| Method | URI | Middleware | Description |
| --- | --- | --- | --- |
| `POST` | `/api/attendance/bulk` | `auth:sanctum` | Create or update attendance records for a class and date; marking a student absent triggers the absence-notification workflow. |

### Assessments and reports

| Method | URI | Middleware | Description |
| --- | --- | --- | --- |
| `POST` | `/api/assessments` | `auth:sanctum` | Create an assessment for a class and subject. |
| `POST` | `/api/marks/bulk` | `auth:sanctum` | Create or update student marks for an assessment. |
| `GET` | `/api/reports/students/{student}` | `auth:sanctum` | Return a student's attendance and academic summary. |
| `GET` | `/api/reports/classes/{class}` | `auth:sanctum` | Return a class enrollment, performance, and attendance summary. |

### Finance

| Method | URI | Middleware | Description |
| --- | --- | --- | --- |
| `POST` | `/api/invoices` | `auth:sanctum` | Generate an invoice for a student. |
| `POST` | `/api/invoices/{invoice}/payments` | `auth:sanctum` | Record a payment against an invoice and dispatch the payment notification event. |

## Local Setup Instructions

### Prerequisites

- PHP **8.3 or newer within the Composer `^8.3` constraint** (PHP 8.x), with the extensions required by Laravel and the selected PDO database driver.
- Composer.
- Docker **only if** you choose the optional containerized MySQL setup below.

The default configuration uses SQLite. There is no Docker Compose file in the project; the MySQL container example below is an optional local database setup.

### Install and configure

1. Clone the repository and enter the project directory:

   ```bash
   git clone <repository-url>
   cd school-management
   ```

2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Create the local environment file and application key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. For the default SQLite setup, create the database file if it does not exist:

   ```bash
   touch database/database.sqlite
   ```

   `.env.example` sets `DB_CONNECTION=sqlite`; Laravel uses `database/database.sqlite` by default. Keep the SQLite setting for this setup.

5. Run the migrations and seed the local database:

   ```bash
   php artisan migrate:fresh --seed
   ```

   **Warning:** `migrate:fresh` drops all tables in the configured database. Use it only with a disposable local database.

### Optional: use MySQL in Docker

No Compose configuration is included. To start a disposable local MySQL container with Docker:

```bash
docker run --name school-management-mysql \
  -e MYSQL_ROOT_PASSWORD=local-dev-password \
  -e MYSQL_DATABASE=school_management \
  -p 3306:3306 \
  -d mysql:8
```

After the container is ready, update the database values in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=school_management
DB_USERNAME=root
DB_PASSWORD=local-dev-password
```

Ensure PHP has the `pdo_mysql` extension enabled, then run `php artisan migrate:fresh --seed` as above. The password shown is only an example for local development; do not reuse it in a shared or production environment.

### Run the API, tests, and queue worker

Run the test suite:

```bash
php artisan test
```

Start the local HTTP server:

```bash
php artisan serve
```

In another terminal, start a worker:

```bash
php artisan queue:work
```

The example environment uses the database queue, and payment/absence listeners are queued. The worker is required to process those notifications. Configure a real mail transport in `.env` if email should be delivered; the example `MAIL_MAILER=log` setting writes mail output to the application log.

The database seeder creates a development-only super-admin account (`superadmin@system.com`, password `password`) and sample schools and users. Do not use these seeded credentials outside a disposable local environment.
