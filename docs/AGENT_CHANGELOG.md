## [2026-12-14 14:30] Match model mass-assignment style

**Task:** Follow the provided `User.php` model style
**SRS reference:** `docs/Database.md` > Schema: people
**Type:** Refactored

### Summary
Changed `User`, `Department`, and `Skill` from Laravel `Fillable`/`Hidden` class attributes to protected `$fillable` and `$hidden` properties inside each model, matching the provided example. The allowed and hidden attribute lists, casts, traits, relationships, and timestamp behavior remain unchanged.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Models/User.php` | Modified | Move mass-assignment and serialization settings into in-class properties. |
| `app/Models/Department.php` | Modified | Move the fillable list into the model class. |
| `app/Models/Skill.php` | Modified | Move the fillable list into the model class. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the style-only refactor and verification. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A; the refactor preserves the existing fillable and hidden fields.

### Return types / contracts
N/A

### Tests
- `php artisan test`: 23 tests and 33 assertions passed.
- Pint passed on all three changed models.
- `git diff --check` passed.

### Breaking changes / migration steps
None.

### Deviations from SRS / open questions
None.

## [2026-12-14 14:19] Record P1.3 proposed data rules

**Task:** P1.3: Create P1 migrations and models (`departments`, `users`, `skills`, `skill_user`)
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; Retention and deletion
**Type:** Modified

### Summary
This append-only note records two SRS rules marked proposed that P1.3 implements through the approved people schema: each user has one department, and user removal uses soft deletes. The migration follows `docs/Database.md` and preserves user rows when they are soft-deleted.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/AGENT_CHANGELOG.md` | Modified | Record each proposed SRS rule used by the P1.3 migration. |

### API changes (if any)
N/A

### Data / schema changes (if any)
- `users.department_id` is a single nullable department FK.
- `users.deleted_at` supports soft deletes; removal does not purge the user row.

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- Covered by `PeopleRelationshipsTest`; the full suite passed with 23 tests and 33 assertions.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- These two behaviors are marked proposed in the SRS and were implemented as working defaults, as required by AGENTS.md.

## [2026-12-14 14:16] Add people schema and relationships

**Task:** P1.3: Create P1 migrations and models (`departments`, `users`, `skills`, `skill_user`)
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; `docs/Database.md` > Schema: people
**Type:** Added

### Summary
Added one reversible migration for departments, people profile fields, skills, and the user-skill pivot, while preserving Laravel's existing base migration. Added `Department` and `Skill` models and extended `User` with Sanctum tokens, soft deletes, the `Role` cast, and the documented relationships. The schema follows `docs/Database.md`: `manager_id` and boolean `out_of_office`, with no out-of-office date columns.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/migrations/2026_12_14_140000_create_people_schema.php` | Added | Creates departments, adds people fields/FKs/indexes to users, and creates skills and skill_user. |
| `app/Models/User.php` | Modified | Adds `Role`/profile casts, Sanctum tokens, soft deletes, and department/reporting/skill relationships. |
| `app/Models/Department.php` | Added | Defines the department leader and member relationships. |
| `app/Models/Skill.php` | Added | Defines skill membership; disables timestamps because the table has none. |
| `tests/Feature/PeopleRelationshipsTest.php` | Added | Covers department leader/member, manager, skill, and soft-delete behavior. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Corrects the schema criteria to `manager_id` and boolean `out_of_office`; marks P1.3 complete. |
| `docs/AGENT_CHANGELOG.md` | Modified | Records schema, rollback, relationship, and verification details. |

### API changes (if any)
N/A

### Data / schema changes (if any)
- Added `departments` (`name` unique, nullable `leader_id` FK) and `skills` (`name` unique), plus `skill_user` with a composite primary key and cascading FKs.
- Added nullable `phone`, `department_id`, `manager_id`, `job_title`, `job_description`, `photo_path`, and `joined_at`; added `role` defaulting to `employee`, work-hour defaults, boolean `out_of_office` defaulting false, and `deleted_at` to `users`.
- Added `idx_users_department` and `idx_users_manager`; narrowed `users.name` to 150 and `users.email` to 180 characters per the database spec.
- **Rollback notes:** The migration removes the new tables and user columns and widens `name`/`email` to the original Laravel scaffold lengths. Rolling back deletes data stored in the added people fields and tables; it preserves the original `users` table and Laravel auth columns.

### Business logic & behavior
- `User::reportsTo()` uses the `manager_id` column; `Department::leader()` uses `leader_id`.
- `User` soft deletes leave the row and its relationships available through `withTrashed()`.
- `Role` is cast to the backed enum added in P1.2.

### Return types / contracts
- `User`, `Department`, and `Skill` expose Eloquent `BelongsTo`, `HasMany`, and `BelongsToMany` relationships for the people schema.

### Tests
- `php artisan test`: 23 tests and 33 assertions passed.
- `migrate:fresh` and `migrate:rollback` both passed against SQLite `:memory:` in one process.
- Pint passed on changed PHP files; `git diff --check` passed.

### Breaking changes / migration steps
- Existing `users.name` values over 150 characters or emails over 180 characters must be shortened before applying the migration; the migration does not truncate values.

### Deviations from SRS / open questions
- Followed `docs/Database.md` as directed: `manager_id` and boolean `out_of_office`. The todo's `reports_to` and `out_of_office_*` references were corrected; date fields are deferred unless the SRS adds them.
- Laravel scaffold columns `email_verified_at` and `remember_token` remain because the migration preserves the existing users table.

## [2026-12-14 13:57] Align the P1.3 todo with the SRS role name

**Task:** P1.2: Create core PHP backed enums
**SRS reference:** `docs/SRS_AND_API.md` > Enums
**Type:** Modified

### Summary
Corrected the P1.3 todo's model-cast reference from `UserRole` to `Role`, matching the SRS type name and the enum created in P1.2. This prevents the next task from building a model cast against a nonexistent enum.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Refer to the SRS `Role` enum in P1.3 model-cast criteria. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the append-only correction to the todo contract. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- Documentation-only correction; enum and suite verification is recorded in the P1.2 entry.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-14 13:56] Add SRS enums and role permissions

**Task:** P1.2: Create core PHP backed enums
**SRS reference:** `docs/SRS_AND_API.md` > Enums; Notification events; Roles and permissions
**Type:** Added

### Summary
Added all 10 enum types named in the SRS `Enums` section, plus `NotificationType` from the notification event table and `Permission` for policy keys. `Role::permissions()` returns the employee, team leader, and CEO keys; assignment and stage membership scope remain checks for their future policies.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Enums/Role.php` | Added | Defines the role values and role-to-permission matrix. |
| `app/Enums/TaskType.php` | Added | Defines `single` and `staged` task types. |
| `app/Enums/TaskStatus.php` | Added | Defines task lifecycle values. |
| `app/Enums/Priority.php` | Added | Defines task priority values. |
| `app/Enums/StageStatus.php` | Added | Defines stage lifecycle values. |
| `app/Enums/LoadState.php` | Added | Defines calculated workload labels. |
| `app/Enums/DeliverableKind.php` | Added | Defines file and link deliverable kinds. |
| `app/Enums/DeliverableState.php` | Added | Defines calculated deliverable states. |
| `app/Enums/HeadsUpDays.php` | Added | Defines integer-backed 1, 2, and 7 day intervals. |
| `app/Enums/ActivityType.php` | Added | Defines task activity event values. |
| `app/Enums/NotificationType.php` | Added | Defines notification event values from the SRS table. |
| `app/Enums/Permission.php` | Added | Defines the 12 permission keys used by policies. |
| `tests/Unit/CoreEnumsTest.php` | Added | Verifies exact enum values and role permission keys. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Records the exact enum names and marks P1.2 complete after verification. |
| `docs/AGENT_CHANGELOG.md` | Modified | Records the P1.2 contracts, proposed rules, and test results. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
- `Role::permissions()` assigns employees `tasks.create`, `tasks.assign`, `tasks.update.own`, `stages.complete`, and `team.view`.
- Team leaders receive team-scoped task updates, review and stage actions, team view, and overview view. CEO receives all-scope task updates, review and stage actions, company views, and user management.
- Policies must apply the user's specified creator/assignee and stage-assignment checks; the enum only provides permission keys.

### Return types / contracts
- Backed enum names and values match the SRS names. `Role::permissions(): array` returns `list<Permission>`.
- `HeadsUpDays` is integer-backed to preserve SRS values `1`, `2`, and `7`.

### Tests
- `php artisan test`: 22 tests and 24 assertions passed, including exact values for all 12 enums and each role's permission keys.
- `./vendor/bin/pint` on the 12 enum files and unit test: passed.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- The todo previously called the role enum `UserRole` and priority enum `TaskPriority`; per the user's direction and SRS names, the implemented types are `Role` and `Priority`.
- The SRS names 10 types under `Enums`; this change adds those 10 plus `NotificationType` and `Permission` (12 total).
- This includes proposed behavior: regular users can assign tasks; CEO-only `users.manage`; notification types other than `stage_heads_up`; and the role permission mapping approved by the user. `LoadState` and `DeliverableState` remain value enums; their calculations are not implemented here.

## [2026-12-14 13:42] Verify the named HTTP feature suite

**Task:** P1.1: Configure API routing, response envelope, and exception handling
**SRS reference:** `docs/SRS_AND_API.md` > API conventions
**Type:** Modified

### Summary
The `ApplicationHttpTest` rename is verified. This entry supersedes the earlier pending test note: PHPUnit discovers the renamed suite and all tests pass.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/AGENT_CHANGELOG.md` | Modified | Record the completed verification without rewriting the prior append-only entry. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- `php artisan test`: 8 tests and 10 assertions passed.
- `./vendor/bin/pint tests/Feature/ApplicationHttpTest.php`: passed.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-14 13:42] Name HTTP foundation tests by behavior

**Task:** P1.1: Configure API routing, response envelope, and exception handling
**SRS reference:** `docs/SRS_AND_API.md` > API conventions
**Type:** Refactored

### Summary
Renamed the default Laravel `ExampleTest` file to `ApplicationHttpTest.php`, which now contains the root route smoke check and API routing/error-envelope checks. The filename now tells maintainers that these tests cover application HTTP behavior rather than an unspecified example.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `tests/Feature/ExampleTest.php` | Removed | Replaced the generic scaffold filename with one that describes its HTTP coverage. |
| `tests/Feature/ApplicationHttpTest.php` | Added | Holds the root-route smoke check and API 401/404 envelope checks under a behavior-based name. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the test-file rename and its verification. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- Pending rerun of `php artisan test` and Pint after the rename.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-14 13:30] Configure the versioned API foundation

**Task:** P1.1: Configure API routing, response envelope, and exception handling
**SRS reference:** `docs/SRS_AND_API.md` > Overview and scope; API conventions
**Type:** Modified

### Summary
Configured Laravel's API route prefix as `/api/v1` and standardized API 500 responses so local debug mode cannot expose framework exception details. Added the shared Sunday-through-Thursday workday helper and tests for the API error envelope and week boundaries. The existing `ApiEnvelope` and `ApiResponse` already provide the required success, pagination, and error shapes, so they needed no code changes.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `routes/api.php` | Modified | Keep the protected scaffold user route as a normal API route under the configured prefix. |
| `bootstrap/app.php` | Modified | Set `/api/v1` as the API route prefix, keep 500 errors generic in debug mode, and use the selected 429 code. |
| `app/Support/WorkingWeek.php` | Added | Centralize Sunday–Thursday workday checks. |
| `tests/Feature/ExampleTest.php` | Modified | Assert exact 404 and unauthenticated API error envelopes. |
| `tests/Unit/WorkingWeekTest.php` | Added | Cover Sunday, Thursday, Friday, and Saturday classification. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Mark P1.1 done after verification. |
| `docs/AGENT_CHANGELOG.md` | Added | Record P1.1 behavior, contract, verification, and deviation. |

### API changes (if any)
**`GET /api/v1/user`**: Retained Laravel's protected scaffold user route under the versioned API prefix for the unauthenticated-route check; it is not a product endpoint in the SRS.
- **Auth:** bearer token via Sanctum
- **Request:** no body or query parameters
- **Success response:** `200` + authenticated user
- **Error responses:**
  | Status | code | When | Body |
  |--------|------|------|------|
  | 401 | `unauthenticated` | Token missing, expired, or revoked | `status`, `code`, `message` |
  | 403 | `forbidden` | A policy refuses access | `status`, `code`, `message` |
  | 404 | `not_found` | Route or resource is missing | `status`, `code`, `message` |
  | 422 | `validation_failed` | Input validation fails | `status`, `code`, `message`, `errors` |
  | 429 | `rate_limited` | Request limit is exceeded | `status`, `code`, `message` |
  | 500 | `server_error` | An unhandled API exception occurs | `status`, `code`, generic `message` |

### Data / schema changes (if any)
N/A

### Business logic & behavior
- All API 500 failures return a generic message, including when `app.debug` is enabled.
- The working week helper treats Sunday through Thursday as workdays and Friday/Saturday as non-working days.

### Return types / contracts
- `WorkingWeek::isWorkingDay(CarbonInterface $date): bool` is the shared weekday check.
- Existing `ApiEnvelope` and `ApiResponse` contracts remain unchanged.

### Tests
- `php artisan route:list --path=api/v1` lists `GET|HEAD api/v1/user`.
- `php artisan test`: 8 tests and 10 assertions passed.
- `./vendor/bin/pint` ran on changed PHP files; `git diff --check` passed.

### Breaking changes / migration steps
- The protected scaffold route moved from `/api/user` to `/api/v1/user`; this route is not listed as a product endpoint in the SRS.

### Deviations from SRS / open questions
- The SRS `API conventions` table specifies `too_many_requests` for HTTP 429. Per the user's decision, P1.1 and AGENTS.md section 4a, this implementation uses `rate_limited` instead.
- The SRS API conventions are marked proposed; this work follows their envelope and versioned-route structure, with the 429 code deviation above.
