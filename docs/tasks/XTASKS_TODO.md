# Xinfinity Tasks (XTasks) — Agent To-Do List

This task list breaks down the Xinfinity Tasks backend implementation into phases **P1 to P9**, following the roadmap in `docs/SRS_AND_API.md` and the schema in `docs/Database.md`.

Work on **one task at a time** in phase order. A task is complete only when its success criteria are met, its verification check passes without false positives, `./vendor/bin/pint` is clean, and `docs/AGENT_CHANGELOG.md` is updated.

---

## Phase 1 (P1): Foundation, Auth, Roles, Users, Departments & Seed Data
*Release 1 | Needs: None*

- [x] **P1.1: Configure API routing, response envelope, and exception handling**
  - **Success criteria:**
    - `routes/api.php` is registered under `/api/v1` (via `php artisan install:api` if missing, installing Sanctum).
    - `app/Support/ApiEnvelope.php` and `app/Traits/ApiResponse.php` implement the exact SRS response envelope (`status`, `message`, `data`, `meta` for lists, `code` and `errors` for errors).
    - `bootstrap/app.php` renders API exceptions (401 `unauthenticated`, 403 `forbidden`, 404 `not_found`, 422 `validation_failed`, 429 `rate_limited`, 500 `server_error`) using `ApiEnvelope`.
    - `app/Support/WorkingWeek.php` (or equivalent helper) centralizes the Sunday–Thursday working week rule.
  - **Verification check:**
    - Run `php artisan route:list --path=api/v1` and verify `/api/v1` prefix is active.
    - Feature test hits a non-existent `/api/v1/does-not-exist` route and an unauthenticated protected route; assert JSON matches the exact error envelope (`status: "error"`, `code`, `message`) with no HTML or Laravel default exception payload.

- [x] **P1.2: Create core PHP backed enums**
  - **Success criteria:**
    - `app/Enums/` contains `Role`, `TaskType`, `TaskStatus`, `Priority`, `StageStatus`, `LoadState`, `DeliverableKind`, `DeliverableState`, `HeadsUpDays`, `ActivityType`, `NotificationType`, and `Permission` backed enums.
    - `Role::permissions()` maps the three roles to their approved permission keys; task and stage scope checks remain policy responsibilities.
  - **Verification check:**
    - Unit test verifies every enum case value matches `docs/SRS_AND_API.md > Enums` and that `Role` maps to the approved permission keys in `Roles and permissions`.

- [x] **P1.3: Create P1 migrations and models (`departments`, `users`, `skills`, `skill_user`)**
  - **Success criteria:**
    - Migrations match `docs/Database.md > Schema: people` (including soft deletes on `users`, department leader and user department/manager foreign keys, boolean `users.out_of_office`, and indexes).
    - All migrations have reversible `down()` methods and are SQLite-compatible for `phpunit.xml` if SQLite is configured.
    - `User`, `Department`, and `Skill` models have relationships, casts (including the `Role` enum), and `HasApiTokens` / `SoftDeletes` on `User`.
  - **Verification check:**
    - Run `php artisan migrate:fresh` and `php artisan migrate:rollback` cleanly without errors.
    - Feature/Unit test creates a department with a leader and member, soft-deletes a user, and verifies `leader`, `department`, and `reportsTo` relationships resolve properly.

- [x] **P1.4: Implement Sanctum authentication (`POST /auth/login`, `POST /auth/logout`, `GET /me`)**
  - **Success criteria:**
    - `POST /api/v1/auth/login` validates email/password via Form Request; optional `device_name` defaults to `mobile`; enforces 5 attempts/minute per email+IP; returns generic `422 invalid_credentials` and a token + user payload on success.
    - `POST /api/v1/auth/logout` revokes the current Sanctum token.
    - `GET /api/v1/me` returns the authenticated user with role, department, and permission keys.
    - Sanctum tokens expire after 30 days without use.
    - Other API routes enforce 60 requests/minute per user rate limit.
  - **Verification check:**
    - Feature tests cover: valid login and `/me` payload; identical wrong-password/unknown-email `422 invalid_credentials`; validation errors; 6th login attempt returns `429`; logout invalidates token; 30-day idle expiry; and 60-request per-user limit.

- [x] **P1.5: Create idempotent reference & demo seeders**
  - **Success criteria:**
    - `php artisan db:seed` creates four confirmed departments plus six skills, a CEO, four department leaders, and two employees per department outside production.
    - All P1.5 seeders are demo-only; default and direct seeder calls create nothing in production.
  - **Verification check:**
    - Run `php artisan db:seed` twice and the explicit DemoSeeder twice; verify no duplicates and stable counts.
  - **Verification:** `php artisan test --compact` passed all tests; seeder tests run both reference and demo seeders twice and compare counts.

---

## Phase 2 (P2): Clients, Projects, Tasks, Subtasks & Watchers
*Release 1 | Needs: P1*

- [x] **P2.1: Create P2 migrations and models (`clients`, `projects`, `tasks`, `subtasks`, `task_watchers`)**
  - **Verification:** `migrate:fresh` and `migrate:rollback` passed per user report after duplicate task foreign key removal.
  - **Success criteria:**
    - Migrations match `docs/Database.md > Schema: tasks` (`DATE` for `start_date`/`due_date`, `needs_review` default `true`, soft deletes on `tasks`, indexes).
    - Models (`Client`, `Project`, `Task`, `Subtask`) define relationships, enum casts (`TaskStatus`, `TaskPriority`), and soft deletes on `Task`.
  - **Verification check:**
    - Run `php artisan migrate:fresh` and `php artisan migrate:rollback`.
    - Test creating a task with subtasks and watchers, then soft-deleting the task and verifying `Task::withTrashed()` retains it.

- [x] **P2.2: Implement `TaskPolicy` and `TaskResource` with `permissions` object**
  - **Verification:** Full test suite passed per user report; Pint passed. `can_submit` reflects status-change access until P3 defines review-flow state rules.
  - **Success criteria:**
    - `TaskPolicy` enforces visibility (creator, assignee, watcher, own team leader, CEO) and mutation rules using permission keys—never comparing role strings in controllers.
    - Invisible tasks return `404` (not `403`) to prevent ID probing; visible but uneditable tasks return `403`.
    - `TaskResource` includes the `permissions` object (`can_edit`, `can_approve`, `can_reopen`, etc.) matching the SRS.
  - **Verification check:**
    - Feature/Unit test verifies: unrelated employee gets `404` on `GET /tasks/{id}`; watcher gets `200` on `GET` but `403` on `PATCH`; team leader of another department gets `404`; CEO gets `200` on all.

- [x] **P2.3: Implement Task CRUD & list endpoints (`GET /tasks`, `GET /tasks/{id}`, `POST /tasks`, `PATCH /tasks/{id}`, `DELETE /tasks/{id}`)**
  - **Verification:** All tests and Pint passed per user report, covering nullable-date, partial-date, scope, query-count, timestamp-precision, and resource-field audit fixes.
  - **Success criteria:**
    - `GET /tasks` supports `scope=mine|assigned|team` (excludes personal tasks) and `scope=personal` (To-Do list: `creator_id == assignee_id`), with pagination `meta` envelope; `POST /tasks` defaults `priority=medium`, `weight=10`, `due_date=null` for personal tasks.
    - `POST /tasks` validates via Form Request (whitelisted fields, `DATE` format, assignee/client/project/watchers), sets creator from auth user, and returns `201`.
    - `PATCH /tasks/{id}` updates allowed fields per policy; `DELETE /tasks/{id}` soft-deletes.
  - **Verification check:**
    - Feature tests cover: creating a task with subtasks & watchers, listing with `scope=mine` pagination `meta`, updating dates/assignee, validation failures (`422`), and policy enforcement (`404`/`403`).

- [x] **P2.4: Implement Subtasks & Watchers endpoints**
  - **Verification:** All tests and Pint passed per user report, covering 404 hiding of inaccessible POST targets. Follow/unfollow is deferred to P9 per user decision.
  - **Success criteria:**
    - Subtasks: `POST /tasks/{id}/subtasks`, `PATCH /subtasks/{id}`, `DELETE /subtasks/{id}` (gated by `TaskPolicy`; ticking all subtasks does not auto-move task to Review).
    - Watchers (manage others): `POST /tasks/{id}/watchers` and `DELETE /tasks/{id}/watchers/{userId}` let creator, team leader (own team), or CEO add/remove other users as watchers.
  - **Verification check:**
    - Feature test verifies assignee can toggle subtask completion, creator/leader can add/remove watchers, and unauthorized users receive `403` or `404`.
  - **Deferred to P9:** Follow and unfollow task endpoints.

---

## Phase 3 (P3): Review Flow & Activity Log
*Release 1 | Needs: P2*

- [x] **P3.1: Create `activities` migration and append-only `Activity` model**
  - **Success criteria:**
    - Migration matches `docs/Database.md > Schema: content around a task` (`activities` table, indexed by `task_id` and `created_at`).
    - `Activity` model is append-only (no `updated_at`, no update/delete endpoints).
  - **Verification check:**
    - Migration runs cleanly; unit/feature test confirms activity records are created with actor, action, and metadata.
  - **Verification:** Pint passed; all 48 tests passed, including activity persistence and append-only checks.

- [x] **P3.2: Implement `ReviewService` and review endpoints (`submit`, `approve`, `request-changes`, `reopen`)**
  - **Success criteria:**
    - Status transitions run inside a DB transaction checking current status; invalid transitions return `409 invalid_transition`.
    - Repeating an already-applied action returns `200` with current state (idempotent).
    - `approve` and `reopen` require `tasks.approve` / `tasks.reopen` (team leader for own team, CEO for all).
    - Every transition appends an entry to `activities`.
  - **Verification check:**
    - Feature test covers: valid submit -> approve flow; valid submit -> request-changes -> resubmit -> approve flow; reopen flow; `409 invalid_transition` on illegal jump (e.g., approve a draft/todo task); `200` idempotency on repeated approve; `403` when employee tries to approve; `activities` rows asserted after each step.
  - **Verification:** User reported Pint passed; all 51 tests passed (266 assertions), including repeated review actions, hidden-task error codes, and leader self-approval denial.

---

## Phase 4 (P4): Comments, Files, My Day & My Week
*Release 1 | Needs: P2*

- [x] **P4.1: Implement Comments (`comments` migration, model, CRUD endpoints)**
  - **Verification:** User reported Pint passed across 90 files and `php artisan test --compact` passed all 56 tests (290 assertions) after the authorization and test-guard fixes.
  - **Success criteria:**
    - `comments` table matches `docs/Database.md`.
    - Task viewers (creator, assignee, watcher, own team leader, CEO) can list and post comments; authors can edit/delete their own comments.
  - **Verification check:**
    - Feature test covers posting, editing, deleting comments, `403` when editing another user's comment, and `404` when commenting on an invisible task.

- [x] **P4.2: Implement File Attachments (`attachments` migration, private disk upload & authenticated download)**
  - **Verification:** User reported Pint passed across 97 files and `php artisan test --compact` passed all 62 tests (320 assertions) after the attachment authorization fix.
  - **Success criteria:**
    - `attachments` table matches `docs/Database.md`.
    - Uploads validate file size and MIME type server-side, store with random filenames on the `private` disk (never public URLs).
    - Download route is authenticated and gated by `TaskPolicy` (`404` if user cannot view task).
  - **Verification check:**
    - Feature test using `Storage::fake('private')` verifies: valid upload stores random filename on `private` disk; oversized/disallowed file returns `422`; authorized user can download; unauthorized user gets `404`.

- [x] **P4.3: Implement My Day (`GET /home`) and My Week (`GET /calendar?from=...&to=...`)**
  - **Verification:** Pint passed; `php artisan test --compact` passed all 66 tests (345 assertions); route listing showed both endpoints.
  - **Success criteria:**
    - `GET /home` returns calculated My Day numbers and lists per `SRS_AND_API.md > 3 My Day numbers`.
    - `GET /calendar` validates `from`/`to` dates and returns tasks overlapping the range.
  - **Verification check:**
    - Feature test seeds tasks with due dates today, overdue, and next week; asserts `GET /home` counts and `GET /calendar` date filtering match exact expected IDs.

---

## Phase 5 (P5): In-App Notifications (Closes Release 1)
*Release 1 | Needs: P3, P4*

- [ ] **P5.1: Implement Laravel database notifications & `GET /notifications` endpoints**
  - **Success criteria:**
    - Uses Laravel's `notifications` table with `data.type` matching `NotificationType` enum.
    - Notifications dispatched for: task assignment, new comment, review submitted/approved/changes-requested.
    - `GET /notifications` (paginated) and mark-as-read endpoints work for the authenticated user only.
  - **Verification check:**
    - Feature test triggers assignment, comment, and review actions; asserts `notifications` rows exist for the right recipients (and not the actor), `data.type` is set, and mark-as-read updates `read_at`.

---

## Phase 6 (P6): Workload Service, Team, Availability, Profile & Out of Office
*Release 2 | Needs: P2*

- [ ] **P6.1: Implement `WorkloadService` (calculated load & availability)**
  - **Success criteria:**
    - `app/Services/WorkloadService.php` calculates user load and availability dynamically from active assigned tasks (`creator_id != assignee_id`, excluding personal tasks) and `WorkingWeek` (Sunday–Thursday), never storing load/availability in the DB.
  - **Verification check:**
    - Unit tests cover: free user, partially loaded user, overloaded user, Sunday–Thursday working days vs Friday–Saturday weekend, and out-of-office overlap.

- [ ] **P6.2: Implement Conflict Check (`GET /users/{id}/availability`), Team (`GET /team`), and Profile/OOO endpoints**
  - **Success criteria:**
    - `GET /users/{id}/availability?start=...&due=...` returns conflict/availability status using `WorkloadService`.
    - `GET /team` supports `department` and `search` filters and returns team members with calculated availability.
    - Profile edit and out-of-office (`out_of_office_from`, `out_of_office_to`) endpoints update the authenticated user's profile.
  - **Verification check:**
    - Feature tests verify `GET /users/{id}/availability` detects date-range conflicts, `GET /team` filters by department and search term, and OOO dates reflect in availability.

---

## Phase 7 (P7): Team Leader & CEO Overview
*Release 2 | Needs: P6*

- [ ] **P7.1: Implement `OverviewService` and `GET /overview?period=week`**
  - **Success criteria:**
    - `GET /overview` requires `overview.view` (`403` for regular employees).
    - Team leader sees only their own department's numbers; CEO sees all departments.
    - All counts (open, overdue, completed, etc.) are calculated dynamically, never stored.
  - **Verification check:**
    - Feature test verifies: employee gets `403`; team leader sees only own department totals; CEO sees company-wide totals; overdue count excludes completed tasks.

---

## Phase 8 (P8): Staged Tasks, Parallel Steps, Hand-Off, Deliverables & Rework
*Release 3 | Needs: P3, P6*

- [ ] **P8.1: Create P8 migrations and models (`stages`, `stage_user`, `stage_deliverables`, `stage_templates`)**
  - **Success criteria:**
    - Migrations match `docs/Database.md > Schema: stages` (`stages.position` non-unique for parallel stages, `heads_up_sent_at`, `stage_deliverables` linking optional `attachment_id`).
    - Deliverable state (`Ready`, `In progress`, `Waiting`) is calculated, not stored.
  - **Verification check:**
    - Run `php artisan migrate:fresh` and `php artisan migrate:rollback`; unit test verifies deliverable state calculation across all three states.

- [ ] **P8.2: Implement `POST /staged-tasks` and stage creation**
  - **Success criteria:**
    - Requires `stages.create` (`403` for regular employees).
    - Creates a task in `tasks` plus ordered/parallel `stages` and `stage_user` assignments in one transaction.
    - Activates position 1 stage(s) immediately.
  - **Verification check:**
    - Feature test verifies: employee gets `403`; team leader/CEO creates staged task with parallel stages at position 1 and sequential stage at position 2; position 1 stages are active and position 2 is waiting.

- [ ] **P8.3: Implement Stage Hand-Off (`POST /stages/{id}/complete`), Deliverables, and Rework**
  - **Success criteria:**
    - `POST /stages/{id}/complete` runs in a DB transaction with a row lock (`lockForUpdate()`) on the parent task so parallel stages finishing together never start the next position twice.
    - Next position opens only when all stages at the current position are complete.
    - Deliverables can be attached (file or link) to stages; rework transitions send a stage back as specified in the SRS.
  - **Verification check:**
    - Feature test covers: completing 1 of 2 parallel stages does NOT open position 2; completing the 2nd opens position 2; repeating `complete` is idempotent (`200`); unauthorized user gets `403`/`404`.

---

## Phase 9 (P9): Scheduled Jobs, Upcoming Work & Follow (Closes Release 3)
*Release 3 | Needs: P5, P8*

- [ ] **P9.1: Implement `GET /me/upcoming-stages` and Follow/Watchers enhancements**
  - **Success criteria:**
    - `GET /me/upcoming-stages` returns stages assigned to the user that are waiting on earlier positions.
    - Follow/unfollow behavior works cleanly for staged and single tasks.
  - **Verification check:**
    - Feature test verifies `GET /me/upcoming-stages` returns only waiting stages assigned to the user and excludes completed or other users' stages.

- [ ] **P9.2: Implement scheduled jobs in `routes/console.php` (heads-up, due/overdue, pruning)**
  - **Success criteria:**
    - Scheduled jobs use `->timezone('Africa/Cairo')`.
    - Heads-up job sets `heads_up_sent_at` on the stage so running it twice never sends duplicate notifications.
    - Due/overdue and pruning jobs are idempotent and safe to re-run.
  - **Verification check:**
    - Feature test runs the heads-up command twice back-to-back; asserts notification count is 1 (not 2) and `heads_up_sent_at` is populated.
