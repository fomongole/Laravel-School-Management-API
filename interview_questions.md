# Laravel Readiness Interview — Author Verification Battery

> Goal: determine whether the candidate genuinely understands the Laravel application they submitted (coming from a Node.js background), or whether it was assembled by copy/paste.
>
> **No question set alone yields 100% certainty.** Use three independent signals and require all three:
> 1. **Explain** — can they explain *their own* code, line by line, and the framework magic behind it?
> 2. **Predict** — can they predict behavior/outcomes of a request before running it?
> 3. **Perform** — can they debug, modify, and test live, in front of you, without a tutorial?
>
> A copy-paster can sometimes do (1) for the happy path. They almost never do (2) and (3). Weight the hands-on sections heaviest.

---

## Scoring rubric (use per question)

| Score | Meaning |
|---|---|
| 0 | Blank, wrong, or confidently incorrect |
| 1 | Recites a definition/memory, cannot apply it; needs leading |
| 2 | Correct with reasoning; can connect to their code |
| 3 | Correct + tradeoffs + edge cases + alternative approaches |

**Production-ready bar:** average ≥ 2.5 across sections B–E, **no score of 0** in section D (security) or I (live exercises), and they must independently find at least 3 of the 7 P0 bugs when prompted "what's wrong here?".

---

## Section A — Node.js → Laravel mental model (transfer)

A.1 Walk me through a Laravel request from `public/index.php` to the JSON response. Where does your code get involved?
> Green: HTTP kernel → bootstrap → global/route middleware → router → controller → service → response. Names middleware and container. Red: "Laravel handles it" with no sequence.

A.2 In Express you `app.use()` middleware. What is the equivalent in Laravel, and what are the two kinds (global vs route) and how are they ordered?
A.3 What problem does the service container solve that Node's manual `import`/DI doesn't? Why does Laravel need it at all?
A.4 What is a facade actually doing under the hood? Why is `Cache::get()` not a static method call in the usual sense?
A.5 Compare Eloquent to Prisma/Sequelize. What does "Active Record" mean, and what's the tradeoff vs a data-mapper ORM?
A.6 Node keeps one process alive; PHP is request-per-process. What does that change about singletons, static state, and in-memory caching?
A.7 Why is `env()` only safe inside `config/*.php`? What breaks when you run `php artisan config:cache`?
A.8 You used queued jobs. How does that compare to BullMQ/Bull? What is a queue worker and what happens if none is running?

## Section B — Laravel fundamentals

B.1 Service providers: `register()` vs `boot()`. Why does order matter? Point to where this project registers its listeners.
B.2 Route model binding: how does `{student}` become a `User`? Implicit vs explicit. What HTTP status on a missing model? How would you scope binding to the tenant?
B.3 `auth` vs `auth:sanctum` — what's actually different? Which one does the API use and why?
B.4 Form Request lifecycle: `authorize()` then `rules()`. When do they run? What exception on failure, and why does the API get JSON but a web form gets a redirect?
B.5 `exists:users,id` — what exactly does it check? Why is it *not* an ownership/tenancy check?
B.6 API Resources: what do they do? Why not return Eloquent models directly? How does pagination get wrapped?
B.7 Casts: what does `'status' => AttendanceStatus::class` do on read and on write? How is a backed enum serialized to JSON? What does `decimal:2` do?
B.8 Mass assignment: why `#[Fillable]` / `$fillable`? What attack does it prevent? Where do you create records?
B.9 `$hidden` / `#[Hidden]` — how is the password kept out of responses? Is it also out of `toArray()` in logs?
B.10 What is the difference between `$request->validate()`, a Form Request, and `Validator::make()`?
B.11 What does `php artisan` actually do that `npm run` doesn't? Name 5 commands you use and why.
B.12 What's the difference between `php artisan serve`, PHP-FPM + Nginx, and a Node server? Which would you deploy?
B.13 Config vs env vs runtime: how do you deploy this with `APP_DEBUG=false` and cached config/routes?
B.14 Dependency injection: how does `__construct(private FinanceService $service)` get resolved? What if the class has its own dependencies?
B.15 `artisan tinker` — when do you reach for it? Show a query you'd run.

## Section C — Database, migrations, Eloquent

C.1 Walk me through the `schools` → `users` → `enrollments` → `marks` schema. Why does `users.school_id` cascade on delete? What happens if I delete a school?
C.2 Why `unique(['school_id','name'])` on subjects but global `unique()` on `admission_no`? Is the latter correct for multi-tenant? What would you change?
C.3 `cascadeOnDelete` vs `nullOnDelete`: find both in the migrations and explain the intent (`marked_by`, `graded_by`).
C.4 `DB::transaction()` — what does it guarantee? If the overpayment throw happens mid-payment, what rolls back?
C.5 `updateOrCreate` — what SQL does it run? Why is it "idempotent"? What race condition remains without a unique index?
C.6 Find two N+1 queries in the Livewire views. How would you fix them with `with()`?
C.7 Money: why `decimal(10,2)` and not `float`? What is still wrong with `$invoice->amount_paid + $data['amount']` and `==`?
C.8 Indexes: does `foreignId()->constrained()` create one? Why does `['school_class_id','date']` exist on attendance? What query does it serve?
C.9 Why is attendance unique on `(student_id, date)` and marks unique on `(assessment_id, student_id)`? What business rule is each encoding?
C.10 Why one enrollment per `(student_id, school_year_id)`? What does the app do if you try twice — and what *should* it do?
C.11 Soft deletes aren't used. Deleting a student cascades to marks, attendance, invoices, payments. Is that acceptable? What's the alternative?
C.12 What is `withTimestamps()` on the parent/student pivot doing? Why is the pivot not a model?
C.13 How would you add a global tenant scope? What are the pitfalls (super-admin, writes, route binding, raw DB queries)?
C.14 How do you make a migration backwards-compatible for zero-downtime deploy?

## Section D — Auth, security, multi-tenancy (highest bar)

D.1 How does a Sanctum personal access token work end-to-end? Where is it stored, how is it hashed, how does the guard resolve the user?
D.2 Difference between token mode and SPA cookie mode. Which does this app use, and why does it matter?
D.3 Open `RegisterRequest`. I send `role=super_admin` to `/api/register`. Walk me through what happens. Then fix it.
D.4 Where is the "tenant boundary" enforced in this app? Name every service that checks it. Now name the ones that *don't* check the student/record ownership.
D.5 Attendance: a teacher submits a `student_id` from another school. What happens today? What should happen? Where exactly would you add the check?
D.6 Marks: same question. Why is checking the assessment's school not enough?
D.7 Invoices: how can a School A admin reference School B's `school_year_id`? Why doesn't `exists` stop it?
D.8 Reports: who can call `/api/reports/students/{student}`? Can a student read another student's report? What's the fix?
D.9 Authentication vs authorization. Policies vs gates vs middleware vs `FormRequest::authorize()`. Which would you use for report access, and why?
D.10 How is the password hashed? Does the `hashed` cast double-hash if you pass an already-hashed value? What is `Hash::check` doing?
D.11 Token revocation and expiry. How would you add token abilities/scopes? Why might you want that?
D.12 How would you rate-limit login? Where does that live?
D.13 CSRF: why doesn't the token API need it but Livewire forms do? Where does the token come from?
D.14 XSS: does Blade escape by default? Where could a raw `{!! !!}` or a Livewire property introduce XSS?
D.15 Mass assignment: what could a client inject into `StudentService::create()` if fields were unfillable? Trace `$this->all()` in the Livewire student page — is that safe?
D.16 Livewire public methods are callable from the browser. How could someone abuse `edit($id)` / `startPayment($id)`? How do you protect them?
D.17 If you had to prove tenant isolation with tests, what negative cases would you write? (This is where the current suite is blind.)
D.18 What is the single scariest line in this codebase from a security standpoint, and why?

## Section E — Events, listeners, queues, notifications

E.1 Walk through `PaymentReceived` → `SendPaymentReceipt` → notification. Why events instead of calling the notifier directly?
E.2 Why `ShouldQueue` on the listener? What happens if the worker isn't running, and how would you detect that in production?
E.3 Why is the payment event dispatched *after* the transaction but the absence event *inside* it? Is the inside-transaction dispatch safe with a queued listener? (`afterCommit`)
E.4 `SerializesModels` — why does an event need it, and what does it do with a deleted model?
E.5 Notification channels: what does `via()` return here and why? How are database notifications stored and read (polymorphic `notifiable`)?
E.6 The database notification bell — why can't the user see any notifications right now?
E.7 The email actions point to `/api/invoices/{id}` and `/api/attendance`. What's wrong, and what would you do?
E.8 Retries and failure: how many times does a job retry? Where do failures go? How do you make the receipt idempotent so a retry doesn't send twice?
E.9 How would you test a queued listener without a worker? (They used `Notification::fake()` + manual `handle()` — is that enough?)
E.10 What's the difference between `Event::fake()` and `Queue::fake()`? What does each hide from the test?

## Section F — Code archaeology (authorship interrogation)

> Ask them to open random files. A real author navigates their own code; a copy-paster stalls, guesses, or reads it like a stranger.

F.1 Open `AttendanceService`. Why `Y-m-d H:i:s` for a `date` column? Explain the cast and whether this is clean or a workaround.
F.2 Why does `markBulk()` return a count of records processed rather than rows changed? Is that misleading?
F.3 Open `MarkService`. Why is `$now` there? What does that tell you?
F.4 Open `FinanceService::generateInvoice`. Defend — or condemn — `Invoice::count() + 1`. What happens after a delete?
F.5 Why does `FinanceService` have a `getForUser()` that no route calls? Dead code or intended?
F.6 Open `StudentService::update()`. Try to edit a student. What error appears, and why? (If they can't debug this live, stop.)
F.7 Why does `update()` ignore the password field the UI offers?
F.8 Show me the super-admin bypass pattern. It's repeated in ~10 services. How would you centralize it, and what breaks if you do?
F.9 `EnrollmentService::create()` — for a super-admin, can a student from School A be enrolled in School B's class? Trace it.
F.10 `AttendanceService` dispatches an event per absent record. A class of 40 absent students = ? Any concern?
F.11 `ReportService` averages raw scores across assessments with different max scores. Is that statistically valid? What would you do instead?
F.12 `ReportService` counts only `present` toward attendance. What happens to `late` and `excused`?
F.13 Why does `AssessmentResource` return the enum directly? How does that serialize?
F.14 Why do some controllers return Resources and others return raw models/arrays? Is that intentional?
F.15 What happens if two requests create the last school year marked active at the same time?
F.16 Point to the line that would fail if the `schools` table had no seed data and a super-admin tried to create a school year via public registration. Trace it.
F.17 If I delete a student, list every table that loses rows. Walk the FK graph from memory.
F.18 Which part of this codebase did you write last, and what did you learn doing it?
F.19 What's the one thing you're least proud of, and how would you fix it?
F.20 If I asked you to add invoice listing tomorrow, what files would you touch and in what order?

## Section G — Livewire

G.1 How does Livewire differ from React + REST? What is hydration/dehydration and what crosses the wire per interaction?
G.2 `wire:model` vs `wire:model.live` vs `.blur` — when does the server actually re-render?
G.3 Why are public properties dangerous? What can a client send back?
G.4 How does validation work in Livewire (`$rules`, `$this->validate()`, error bags)? How is it different from a Form Request?
G.5 How does `Route::livewire()` map a full-page component to a route? What does `#[Layout]` do?
G.6 You reuse the same service in the API and in Livewire. Pros and cons of that.
G.7 The notification bell uses `wire:poll.15s`. What's the cost at scale, and what's the alternative?
G.8 Why is the logout form a plain POST rather than a Livewire action — and why is it currently broken?

## Section H — Testing

H.1 Feature vs Unit test — what belongs in each? What does `RefreshDatabase` do, and why SQLite in memory?
H.2 `actingAs($user, 'sanctum')` — what does the guard argument change?
H.3 What do `assertDatabaseHas`, `assertJsonPath`, `assertJsonValidationErrors` actually assert?
H.4 In `PaymentNotificationTest`, why fake the event in one test and manually call `handle()` in another? What is each proving?
H.5 Find `assertStatus(500)` in the enrollment test. Why is that a bad test? What should it assert, and what code change does it require?
H.6 The suite is green but has security holes. What class of bug do happy-path feature tests miss, and how do you close that gap?
H.7 How do you test a queued job/listener in isolation? `Queue::fake()` vs `Bus::fake()` vs running the queue.
H.8 How do you test time-dependent logic (e.g., `before_or_equal:today`)? (`travelTo`, `freezeTime`)
H.9 How would you write a test that proves tenant isolation? Give the exact assertions.
H.10 What would you add to CI, and what would make the build fail?

## Section I — Live exercises (the real test — do not skip)

I.1 **Trace a 500.** "Editing a student returns 500." Watch them use logs/`dd`/`tinker`/stack trace to find the missing import. Time-box 10 min.
I.2 **Trace a 422.** Give them a validation error and ask: did it come from the Form Request or the Service? How do you tell?
I.3 **Predict the output.** Send two attendance records for the same student/date. How many rows? What does the response count say? Why?
I.4 **Find the leak.** "Here are two schools and a teacher from one. Show me how to write another school's data." Watch their reasoning, then have them patch it.
I.5 **Add a feature live.** "Add `GET /api/invoices` with tenant scoping, a Resource, a Form Request (none needed), and a test." Watch process, not just result.
I.6 **Write the failing test first.** Pick a P0 bug, write a test that reproduces it, then fix it.
I.7 **Refactor live.** Extract the repeated tenant check into a policy or global scope without breaking the suite.
I.8 **Break/fix.** You delete an import or rename a method. They must diagnose from the error alone.

## Section J — Production readiness

J.1 Deploy checklist for this app: config cache, route cache, `APP_DEBUG=false`, `APP_KEY`, storage perms, migrations.
J.2 Queue in production: supervisor/systemd, retries, `failed_jobs`, monitoring. What's Horizon?
J.3 How do you monitor errors and performance? Health checks? Sentry? Slow query log?
J.4 How would you find and fix N+1s under real traffic?
J.5 What are the first five bottlenecks if this served 1M users? (Connections, N+1, queue throughput, invoice numbering race, per-request tenancy queries.)
J.6 Data retention and privacy for minors' records — what would you change?
J.7 How do you handle secrets? What's wrong with committing `.env`?
J.8 Backups and disaster recovery for the database.
J.9 How would you roll back a bad deploy that included a migration?
J.10 What would you insist on fixing before this goes live? (If they don't name the P0s, that's a red flag.)

---

## Red flags (any one is disqualifying for production ownership)

- Cannot explain a randomly chosen line from their own file.
- Says "the tutorial/doc did it that way" without understanding.
- Confuses `auth` with `auth:sanctum`.
- Believes `exists:` enforces ownership/tenancy.
- Cannot trace a request or read a stack trace.
- Cannot articulate why a transaction is used, or what rolls back.
- Cannot name a single weakness in their own code.
- Adds a feature by copying a sibling file without adapting the tests.
- Writes a test that asserts a 500 (accepts a bug as behavior).
- No mental model of multi-tenancy beyond "there's a school_id".

## Green flags

- Predicts behavior before running.
- Volunteers the bugs and the tradeoffs.
- Distinguishes validation from authorization unprompted.
- Uses logs/tinker/stack traces methodically.
- Knows *why* Laravel's magic works, not just that it works.
- Can say "I don't know, here's how I'd find out."

---

## 60-minute interview script (if you only have one hour)

1. (5 min) Section A.1, A.3, A.6 — mental model + transfer.
2. (10 min) Section D.3, D.5, D.8 — security instinct. Have them fix one live.
3. (10 min) Section F.4, F.6, F.11 — authorship + judgment.
4. (15 min) Section I.1 + I.5 — debug and add a feature live.
5. (10 min) Section H.5, H.9 — testing maturity.
6. (5 min) Section J.10 — what they'd fix before shipping.
7. (5 min) Their questions for you.

**Go/no-go:** they must pass I.1 and I.5 unaided, score ≥2 on D.3/D.5/D.8, and score ≥2.5 average on B–E. Anything less = not production-ready yet; a supervised trial on one real endpoint is the next honest step.
