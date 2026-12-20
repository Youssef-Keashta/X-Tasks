## [2026-12-20 17:30] Implement My Day and My Week endpoints

**Task:** P4.3: Implement My Day (`GET /home`) and My Week (`GET /calendar?from=...&to=...`)
**SRS reference:** `docs/SRS_AND_API.md` > 3 My Day numbers; 5 My week; `docs/DATABASE.md` > Schema: tasks
**Type:** Added

### Summary
Added authenticated My Day and calendar endpoints with calculated data from task dates and ownership. Sunday–Thursday working-week bounds are centralized in `WorkingWeek`; calendar queries include inclusive date overlap and one-date tasks while excluding undated tasks.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Support/WorkingWeek.php` | Modified | Adds Sunday–Thursday bounds and week labels used by My Day. |
| `app/Services/MyDayService.php` | Added | Calculates weekly done and total counts for assigned non-personal tasks. |
| `app/Services/CalendarService.php` | Added | Finds and shapes assigned tasks overlapping an inclusive date range. |
| `app/Http/Controllers/Api/V1/HomeController.php` | Added | Returns the authenticated user's My Day summary. |
| `app/Http/Controllers/Api/V1/CalendarController.php` | Added | Returns task schedule and empty meetings list. |
| `app/Http/Requests/Calendar/CalendarRequest.php` | Added | Requires valid ISO dates and rejects reversed ranges. |
| `routes/api.php` | Modified | Registers authenticated `/home` and `/calendar` endpoints. |
| `tests/Feature/HomeCalendarEndpointsTest.php` | Added | Covers week counts, ownership, date overlap, validation, and authentication. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Marks P4.3 complete after passing checks. |

### API changes (if any)
**`GET /api/v1/home`**: returns My Day greeting, workweek bounds, done/total counts, and meetings.
- **Auth:** bearer token.
- **Request:** none.
- **Success response:** `200` + `greeting_name`, `week` (`label`, `starts_on`, `ends_on`), `done_count`, `total_count`, and `meetings: []`.
- **Error responses:** 401 `unauthenticated`.

**`GET /api/v1/calendar?from=YYYY-MM-DD&to=YYYY-MM-DD`**: returns the viewer's overlapping assigned tasks.
- **Auth:** bearer token.
- **Request:** required `from` and `to` ISO dates; `to` must be on or after `from`.
- **Success response:** `200` + `tasks` with `id`, `title`, `priority`, `status`, `start_date`, and `due_date`; `meetings: []`.
- **Error responses:** 401 `unauthenticated`; 422 `validation_failed` for missing, invalid, or reversed dates.

### Data / schema changes (if any)
- N/A. Counts and calendar results are calculated from `tasks` for each request.

### Business logic & behavior
- My Day counts assigned, non-personal tasks whose due dates fall within the current Sunday–Thursday week. Done count includes only tasks with status `done`.
- Calendar includes assigned tasks with both dates when intervals overlap; a single present date acts as that task's calendar day. Undated tasks are excluded; dated personal tasks are included.
- Meetings remain empty until the SRS defines their source and scope.

### Return types / contracts
- Added `WorkingWeek::bounds()` and `WorkingWeek::label()`.
- Added `MyDayService::summary()` and `CalendarService::tasks()`.

### Tests
- `php artisan test --compact` passed all 66 tests (345 assertions).
- Pint passed. `php artisan route:list --path=api/v1` showed both endpoints; `git diff --check` passed.

### Breaking changes / migration steps
- None.

### Deviations from SRS / open questions
- Applied the proposed My Day count rule and the user's resolution of the count open question: assigned non-personal tasks due this working week.
- Applied the user's calendar ownership and missing-date decisions. Meetings remain out of scope per the unresolved SRS meeting-source question.

## [2026-12-20 17:15] Verify P4.2 attachment endpoints

**Task:** P4.2 verification follow-up
**SRS reference:** `docs/SRS_AND_API.md` > Security and concurrency checklist; API reference > 3 Task detail; `docs/DATABASE.md` > Schema: content around a task
**Type:** Fixed

### Summary
Recorded successful P4.2 verification after the attachment authorization envelope fix. Marked the todo item complete based on the user's full test and Pint results.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Marks P4.2 complete after reported passing checks. |
| `docs/AGENT_CHANGELOG.md` | Modified | Appends the user-reported verification result. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User reported `php artisan test --compact` passed all 62 tests (320 assertions).
- User reported `./vendor/bin/pint` passed across 97 files.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- None.

## [2026-12-20 17:00] Fix attachment authorization error envelopes

**Task:** P4.2 verification follow-up
**SRS reference:** `docs/SRS_AND_API.md` > Security and concurrency checklist; API reference > 3 Task detail
**Type:** Fixed

### Summary
Mapped attachment policy denials to the API's explicit not-found and forbidden exception types. The user-reported suite showed that an invisible attachment download produced `http_error` rather than `not_found`.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Controllers/Api/V1/AttachmentController.php` | Modified | Checks the attachment policy and throws explicit 404/403 HTTP exceptions so API rendering uses the expected error codes. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Keeps P4.2 incomplete until the corrected test run passes. |
| `docs/AGENT_CHANGELOG.md` | Modified | Records the authorization fix and reported test failure. |

### API changes (if any)
N/A. Existing download/delete routes now render the intended `not_found` and `forbidden` codes for denied access.

### Data / schema changes (if any)
N/A

### Business logic & behavior
- Invisible attachments return 404. Visible attachments that the caller cannot delete return 403.

### Return types / contracts
N/A

### Tests
- User reported 61 tests passed and one failed because invisible attachment download returned `http_error` instead of `not_found`.
- Pint check passed after the fix. The local tool runner could not start PHPUnit because it could not open `vendor/autoload.php`; corrected tests remain unverified.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- None. P4.2 remains unchecked pending a passing test run.

## [2026-12-20 16:45] Implement private task attachments

**Task:** P4.2: Implement File Attachments (`attachments` migration, private disk upload & authenticated download)
**SRS reference:** `docs/SRS_AND_API.md` > Business rules > Single tasks; API reference > 3 Task detail; Security and concurrency checklist; `docs/DATABASE.md` > Schema: content around a task
**Type:** Added

### Summary
Added private task attachment uploads, authenticated downloads, deletion, and attachment metadata in task detail responses. Uploads use UUID paths, server-validated file size and MIME types, and append-only activity records; P8.1 must add the deferred stage foreign key after `stages` exists.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/migrations/2026_12_20_150000_create_attachments_table.php` | Added | Creates attachment metadata and task/user constraints; defers the stage constraint to P8.1. |
| `app/Models/Attachment.php` | Added | Defines attachment fields and task/uploader relations. |
| `app/Models/Task.php` | Modified | Adds the attachments relation and eager-loads uploader metadata in detail responses. |
| `app/Policies/AttachmentPolicy.php` | Added | Limits downloads to task viewers and deletion to uploaders or task editors. |
| `app/Http/Requests/Attachments/StoreAttachmentRequest.php` | Added | Validates upload size/type and task visibility. |
| `app/Http/Resources/AttachmentResource.php` | Added | Exposes SRS metadata without private storage paths. |
| `app/Http/Controllers/Api/V1/AttachmentController.php` | Added | Stores, streams, and deletes private files; records upload activity and cleans up on DB failure. |
| `app/Http/Resources/TaskResource.php` | Modified | Includes attachment metadata when the detail relation is loaded. |
| `config/filesystems.php` | Modified | Adds a non-servable private local disk. |
| `routes/api.php` | Modified | Registers authenticated upload, download, and delete routes. |
| `tests/Feature/AttachmentEndpointsTest.php` | Added | Covers upload, validation, visibility, download, deletion, and task detail metadata. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Records implementation and pending automated verification. |

### API changes (if any)
**`POST /api/v1/tasks/{task}/attachments`**: uploads a private file and returns attachment metadata.
- **Auth:** bearer token; task visibility required.
- **Request:** multipart `file`, required, maximum 20 MB; PDF, raster image, Word, Excel, PowerPoint, or ZIP.
- **Success response:** `201` + `id`, `file_name`, `size`, `added_by`, and authenticated `download_url`.
- **Error responses:** 401 unauthenticated; 404 not_found for missing/invisible task; 422 validation_failed.

**`GET /api/v1/attachments/{attachment}`**: downloads a private file.
- **Auth:** bearer token; task visibility required.
- **Request:** attachment route ID.
- **Success response:** `200` streamed file with original filename and stored MIME type.
- **Error responses:** 401 unauthenticated; 404 not_found for missing attachment, missing file, or invisible task.

**`DELETE /api/v1/attachments/{attachment}`**: deletes a private file and its metadata.
- **Auth:** bearer token; uploader or task editor.
- **Request:** attachment route ID.
- **Success response:** `200` + `data: null`.
- **Error responses:** 401 unauthenticated; 403 forbidden for visible unauthorized users; 404 not_found for missing/invisible attachment.

### Data / schema changes (if any)
- Added `attachments` columns and indexes matching `docs/DATABASE.md`; task deletion cascades and `stage_id` remains nullable without a foreign key until P8.1.
- **Rollback notes:** the migration drops the new table. Rollback removes attachment metadata; remove corresponding private files separately if data was uploaded.

### Business logic & behavior
- Uploaded files use UUID filenames on the non-servable `private` disk. Failed database/activity writes remove the stored file.
- Upload creates an `attachment_added` activity with attachment ID and original filename. Deletion removes the file and metadata.
- Any task viewer can upload/download; the uploader or a task editor may delete.

### Return types / contracts
- Added `Task::attachments(): HasMany`, `Attachment` relations, and `AttachmentResource` metadata fields.

### Tests
- Added feature cases for accepted/rejected files, hidden-task responses, download headers, delete permissions, storage cleanup, and task detail output.
- `php -l` passed for all changed PHP files. `./vendor/bin/pint --test` passed. `php artisan route:list --path=api/v1` showed the three attachment routes.
- The focused test command could not start PHPUnit: `Cannot open bootstrap script "C:\\Users\\HP\\Xinfinity\\XTasks\\vendor\\autoload.php"`.

### Breaking changes / migration steps
- None. Run the attachments migration before using these endpoints.

### Deviations from SRS / open questions
- Relied on the proposed SRS 20 MB and file-type rule; SVG is excluded.
- Deferred the `stage_id` foreign key until P8.1 because `stages` is introduced there.
- Automated feature verification remains outstanding because PHPUnit bootstrap failed in this tool environment.

## [2026-12-20 16:30] Verify P4.1 comments and feed

**Task:** P4.1 verification follow-up
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; Task detail and `GET /tasks/{id}/feed`; `docs/DATABASE.md` > Schema: content around a task
**Type:** Fixed

### Summary
Recorded the successful verification result for P4.1 after correcting comment authorization error rendering and the unauthenticated feature test. Marked the todo item complete based on the user's test and Pint run.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Marks P4.1 complete after reported successful Pint and full test run. |
| `docs/AGENT_CHANGELOG.md` | Modified | Appends the verification result and corrects the prior pending-verification status. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User reported `php artisan test --compact` passed all 56 tests (290 assertions).
- User reported `./vendor/bin/pint` passed across 90 files.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- None.

## [2026-12-20 16:00] Implement comments and task feed

**Task:** P4.1: Implement Comments (`comments` migration, model, CRUD endpoints)
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; Task detail and `GET /tasks/{id}/feed`; `docs/DATABASE.md` > Schema: content around a task
**Type:** Added

### Summary
Added soft-deletable task comments, visible-viewer comment creation, author-only editing and deletion, and a combined newest-first task feed. Added the deferred `Task::loadDetail()` helper to keep detail-resource relation and count loading consistent across task and review endpoints.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/migrations/2026_12_20_130000_create_comments_table.php` | Added | Creates comments with the documented task/user foreign keys, soft deletes, timestamps, and task/time index. |
| `app/Models/Comment.php` | Added | Defines comment mass assignment, soft deletion, and task/author relations. |
| `app/Models/Task.php` | Modified | Adds comments relation and shared detail eager-loading helper. |
| `app/Policies/CommentPolicy.php` | Added | Limits comment edits/deletes to authors and hides comments on invisible tasks. |
| `app/Http/Requests/Comments/StoreCommentRequest.php` | Added | Validates comment creation and task visibility. |
| `app/Http/Requests/Comments/UpdateCommentRequest.php` | Added | Validates author edits and distinguishes hidden-task 404 from non-author 403. |
| `app/Http/Controllers/Api/V1/CommentController.php` | Added | Implements feed, create, edit, and soft-delete behavior. |
| `app/Http/Controllers/Api/V1/TaskController.php` | Modified | Uses `Task::loadDetail()` for task detail response paths. |
| `routes/api.php` | Modified | Registers task feed/comment creation and flat comment edit/delete routes. |
| `tests/Feature/CommentEndpointsTest.php` | Added | Covers comment lifecycle, authorization, validation, feed ordering, and task detail counts. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Records implementation while leaving P4.1 unchecked until verification succeeds. |

### API changes (if any)
**`GET /api/v1/tasks/{task}/feed`**: returns visible task comments and activity events newest-first.
- **Auth:** bearer token; task visibility required.
- **Request:** route task ID.
- **Success response:** `200` + `data` array containing `kind`, comment/event fields, and `created_at`.
- **Error responses:** 401 unauthenticated; 404 not_found for missing or invisible task.

**`POST /api/v1/tasks/{task}/comments`**: creates a comment as the authenticated user.
- **Auth:** bearer token; task visibility required.
- **Request:** required `body` string, maximum 5,000 characters.
- **Success response:** `201` + comment fields and author.
- **Error responses:** 401 unauthenticated; 404 not_found for missing or invisible task; 422 validation_failed.

**`PATCH /api/v1/comments/{comment}`**: edits an authored comment.
- **Auth:** bearer token; comment author required.
- **Request:** required `body` string, maximum 5,000 characters.
- **Success response:** `200` + updated comment and author.
- **Error responses:** 401 unauthenticated; 403 forbidden for visible comments by another author; 404 not_found for missing or invisible task; 422 validation_failed.

**`DELETE /api/v1/comments/{comment}`**: soft-deletes an authored comment.
- **Auth:** bearer token; comment author required.
- **Request:** route comment ID.
- **Success response:** `200` + `data: null`.
- **Error responses:** 401 unauthenticated; 403 forbidden for visible comments by another author; 404 not_found for missing or invisible task.

### Data / schema changes (if any)
- Added `comments` with `task_id`, `user_id`, `body`, soft-delete timestamp, timestamps, and `(task_id, created_at)` index. Both foreign keys are constrained; task deletion cascades.
- **Rollback notes:** the migration's `down()` drops the new comments table.

### Business logic & behavior
- Any task viewer may list or add comments; only comment authors may edit or soft-delete them.
- Feed entries include comment authors and activity actors/data, ordered newest-first.

### Return types / contracts
- Added `Task::comments(): HasMany` and `Task::loadDetail(): self`.
- Added `Comment` model relations and `CommentPolicy` update/delete decisions.

### Tests
- Added feature coverage for comment lifecycle, author and task visibility rules, validation, authentication, merged feed ordering, and task detail progress counts.
- `php -l` passed for all changed PHP files. Pint passed. The user-provided run exposed two test failures: authorization returned `http_error` instead of `forbidden`, and the test called unsupported `RequestGuard::logout()`. Updated Form Requests to throw the renderer-specific 403/404 exceptions and moved the unauthenticated assertion before authentication.
- A post-fix `php artisan test --compact` run in this tool environment still cannot bootstrap PHPUnit (`Cannot open bootstrap script ".../vendor/autoload.php"`), despite the file being present and readable. Post-fix test results remain unverified.

### Breaking changes / migration steps
- None. Apply the new migration before using comment endpoints.

### Deviations from SRS / open questions
- SRS does not specify feed order; implemented newest-first as selected in the P4.1 plan.
- SRS does not specify comment body limits; used the selected 5,000-character limit.
- Relied on the proposed database rule that comments are soft-deleted and never purged.
- P4.1 remains unchecked until the corrected tests run successfully.

## [2026-12-20 15:00] Fix review retry and authorization edge cases

**Task:** P3.2 correctness follow-up
**SRS reference:** `docs/SRS_AND_API.md` > API reference > 4 Review actions; Roles and permissions; `docs/Database.md` > Schema: content around a task
**Type:** Fixed

### Summary
Fixed idempotent review retries by reading the latest review activity's raw stored type, so comments or other activity rows cannot break retries. Standardized review authorization failures through Laravel's 404/403 exceptions, blocked team leaders from approving their own assigned tasks, and cleared stale approval fields on reopen.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Services/ReviewService.php` | Modified | Makes retries action-aware, ignores non-review activity types, and clears approval fields on reopen. |
| `app/Http/Requests/Tasks/ReviewActionRequest.php` | Modified | Uses standard 404 handling for invisible tasks and 403 for visible unauthorized actions. |
| `app/Policies/TaskPolicy.php` | Modified | Prevents a team leader from approving a task assigned to themselves. |
| `tests/Feature/ReviewEndpointsTest.php` | Modified | Covers retry behavior, error envelope codes, hidden tasks, and self-approval denial. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
- Repeating submit, approve, request-changes, or reopen returns current task detail without creating a duplicate activity.
- Reopen clears current approval fields; the approval remains in activity history.

### Return types / contracts
N/A

### Tests
- User reported all 51 tests passed (266 assertions); Pint passed.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- None.

## [2026-12-20 14:00] Implement task review transitions

**Task:** P3.2: Implement `ReviewService` and review endpoints (`submit`, `approve`, `request-changes`, `reopen`)
**SRS reference:** `docs/SRS_AND_API.md` > API reference > 4 Review actions; Roles and permissions; `docs/Database.md` > Schema: content around a task
**Type:** Added

### Summary
Added four authenticated task review endpoints backed by a transactional `ReviewService`. Valid transitions update task review timestamps and append typed activity records; invalid state jumps return `409 invalid_transition`, and repeated actions return the current task state without adding duplicate activity rows.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Services/ReviewService.php` | Added | Locks the task in a transaction, enforces transition states, updates review fields, and appends activities. |
| `app/Http/Requests/Tasks/ReviewActionRequest.php` | Added | Applies action policies and validates required review notes. |
| `app/Http/Controllers/Api/V1/TaskController.php` | Modified | Adds thin handlers for the four review actions and returns current task detail. |
| `routes/api.php` | Modified | Registers authenticated submit, approve, request-changes, and reopen routes. |
| `tests/Feature/ReviewEndpointsTest.php` | Added | Covers review flow, repeated approval, invalid transitions, authorization, reopen, validation, and activity rows. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Marks P3.2 complete after reported test and Pint success. |

### API changes (if any)
**`POST /api/v1/tasks/{task}/submit`**: Send task to Review.
- **Auth:** bearer; assignee, own team leader, or CEO.
- **Request:** no body.
- **Success response:** `200` + task detail.
- **Error responses:** 403 `forbidden`; 404 `not_found` for invisible task; 409 `invalid_transition`.

**`POST /api/v1/tasks/{task}/approve`**: Approve task in Review.
- **Auth:** bearer; own team leader or CEO with `tasks.approve`.
- **Request:** no body.
- **Success response:** `200` + task detail.
- **Error responses:** 403 `forbidden`; 404 `not_found`; 409 `invalid_transition`.

**`POST /api/v1/tasks/{task}/request-changes`**: Return task to In Progress.
- **Auth:** bearer; own team leader or CEO with `tasks.approve`.
- **Request:** required `comment` string, maximum 5,000 characters.
- **Success response:** `200` + task detail.
- **Error responses:** 403 `forbidden`; 404 `not_found`; 409 `invalid_transition`; 422 `validation_failed`.

**`POST /api/v1/tasks/{task}/reopen`**: Reopen a Done task.
- **Auth:** bearer; own team leader or CEO with `tasks.reopen`.
- **Request:** required `reason` string, maximum 5,000 characters.
- **Success response:** `200` + task detail.
- **Error responses:** 403 `forbidden`; 404 `not_found`; 409 `invalid_transition`; 422 `validation_failed`.

### Data / schema changes (if any)
N/A

### Business logic & behavior
- `submit`: `todo` or `in_progress` to `review`; sets `submitted_at`.
- `approve`: `review` to `done`; sets approver and approval/completion timestamps.
- `request-changes`: `review` to `in_progress`; records the required comment in activity metadata.
- `reopen`: `done` to `in_progress`; increments `reopened_count`, clears `completed_at`, and records the reason.
- Every successful transition appends a typed `Activity`; idempotent repeats do not append duplicates.

### Return types / contracts
- Added `ReviewService::transition(Task, User, string, ?string): bool`; `false` means the same action was already applied.

### Tests
- Added `ReviewEndpointsTest` covering primary transition flows, activities, invalid transitions, idempotency, permissions, and note validation.
- User reported `php artisan test`: 50 passed, 255 assertions. User reported Pint passed.

### Breaking changes / migration steps
- No schema change. Clients can call the four new routes.

### Deviations from SRS / open questions
- SRS gives no note length limit. Per user direction, `comment` and `reason` use `max:5000`, matching the `TEXT` comment storage capacity documented in `docs/Database.md`.

## [2026-12-20 12:00] Add append-only task activity history

**Task:** P3.1: Create `activities` migration and append-only `Activity` model
**SRS reference:** `docs/Database.md` > Schema: content around a task; `docs/SRS_AND_API.md` > API reference > 4 Review actions; Enums
**Type:** Added

### Summary
Added the `activities` table and Eloquent model so task history can retain actor, event type, metadata, and creation time. The model omits `updated_at` and rejects Eloquent updates and deletes, matching the append-only history rule.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/migrations/2026_12_20_120000_create_activities_table.php` | Added | Creates activity rows with task and optional user foreign keys, JSON data, and task/time index. |
| `app/Models/Activity.php` | Added | Exposes task/user relationships and enum/JSON casts; blocks model updates and deletes. |
| `tests/Feature/ActivitySchemaTest.php` | Added | Checks activity persistence, relationships, casts, and append-only behavior. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Marks P3.1 complete after reported verification. |

### API changes (if any)
N/A

### Data / schema changes (if any)
- Added `activities` with `task_id`, nullable `user_id`, `type`, nullable JSON `data`, and nullable `created_at`; indexed by `(task_id, created_at)`.
- **Rollback notes:** Reversible migration drops `activities`; this removes its history rows.

### Business logic & behavior
- Activity entries are append-only through Eloquent; task deletion cascades to its activity rows as specified by the database schema.

### Return types / contracts
- Added `Activity` relationships `task(): BelongsTo` and `user(): BelongsTo`; `type` casts to `ActivityType` and `data` casts to array.

### Tests
- Added `ActivitySchemaTest` for actor, action, metadata, relationships, and blocked updates/deletes.
- User reported Pint passed and all 48 tests passed. Migration fresh/rollback were reported passed earlier.

### Breaking changes / migration steps
- Run `php artisan migrate` to create the new table.

### Deviations from SRS / open questions
- None.

## [2026-12-20 10:58] Mark Phase 2 verified and complete

**Task:** P2.1, P2.3, P2.4
**SRS reference:** `docs/Database.md` > Schema: tasks; `docs/SRS_AND_API.md` > API reference > Tasks, Subtasks, Watchers
**Type:** Config

### Summary
Marked P2.1, P2.3, and P2.4 complete in `docs/tasks/XTASKS_TODO.md` after user confirmation that Pint, the full test suite, `migrate:fresh`, and `migrate:rollback` all passed. Phase 2 is now completely done (with follow/unfollow deferred to P9 as previously decided).

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Checked off P2.1, P2.3, and P2.4 and replaced pending progress notes with verification status. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record Phase 2 completion and verification results. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User reported Pint, full test suite, `migrate:fresh`, and `migrate:rollback` passed.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- Follow/unfollow task endpoints remain deferred to P9 per earlier user decision.

## [2026-12-17 00:00] Allow nullable task dates in PATCH validation

**Task:** Phase 2 correctness review > partial date validation
**SRS reference:** `docs/Database.md` > Schema: tasks
**Type:** Fixed

### Summary
Guarded date ordering so it runs only when both effective dates are non-null. Added regression tests proving clients can set a start date without a due date and clear an existing due date.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Requests/Tasks/UpdateTaskRequest.php` | Modified | Skip ordering comparison when either effective date is null. |
| `tests/Feature/TaskEndpointsTest.php` | Modified | Cover start-date-only and due-date-clearing PATCH requests. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the nullable-date fix and pending verification. |

### API changes (if any)
`PATCH /tasks/{task}` accepts `due_date: null` and valid start-only updates.

### Data / schema changes (if any)
N/A

### Business logic & behavior
Compare effective dates only when both exist.

### Return types / contracts
N/A

### Tests
- Added two regression tests. Run pending.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-17 00:00] Validate partial task start-date updates

**Task:** Phase 2 correctness review > partial date validation
**SRS reference:** `docs/Database.md` > Schema: tasks; `docs/SRS_AND_API.md` > API reference > Create a task
**Type:** Fixed

### Summary
Updated `UpdateTaskRequest` to compare effective dates whenever either date appears in a PATCH. An omitted field now falls back to the stored task value, preventing `start_date` from moving past the existing `due_date`.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Requests/Tasks/UpdateTaskRequest.php` | Modified | Validate both date-only PATCH directions against persisted values. |
| `tests/Feature/TaskEndpointsTest.php` | Modified | Cover changing only `start_date` past stored `due_date`. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the bug fix and verification status. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Keep Phase 2 unchecked pending test and Pint rerun. |

### API changes (if any)
`PATCH /tasks/{task}` returns `422 validation_failed` when effective `due_date` precedes effective `start_date`.

### Data / schema changes (if any)
N/A

### Business logic & behavior
Partial date updates validate the merged persisted and submitted date pair.

### Return types / contracts
N/A

### Tests
- Added regression test for start-date-only update beyond existing due date.
- Test and Pint rerun pending; prior local environment lacked vendor dependencies and write access to one request file.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-17 00:00] Fix Phase 2 audit findings

**Task:** Phase 2 correctness and security review
**SRS reference:** `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist; `docs/SRS_AND_API.md` > Single tasks; `docs/Database.md` > Schema: tasks
**Type:** Fixed

### Summary
Fixed confirmed Phase 2 review defects: duplicate task foreign keys, visibility responses, policy response truthiness, partial date validation, stale timestamp precision, and task resource N+1/missing fields. Added regression coverage for task scopes, query counts, invalid partial dates, and hidden subtask/watcher creation. Local tests and Pint could not complete because this environment lacks `vendor/autoload.php` and denied a write to `StoreSubtaskRequest.php`.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/migrations/2026_12_17_120000_create_task_schema.php` | Modified | Remove duplicate FK declarations already created by `constrained()`. |
| `app/Policies/TaskPolicy.php` | Modified | Inspect `Response::allowed()` and reuse loaded watchers before querying. |
| `app/Http/Requests/Tasks/StoreSubtaskRequest.php` | Modified | Return 404 for invisible parent tasks. |
| `app/Http/Requests/Tasks/StoreWatcherRequest.php` | Modified | Return 404 for invisible parent tasks. |
| `app/Http/Requests/Tasks/StoreTaskRequest.php` | Modified | Validate due/start ordering only when both dates are non-null. |
| `app/Http/Requests/Tasks/UpdateTaskRequest.php` | Modified | Validate due date against persisted or changed start date. |
| `app/Http/Controllers/Api/V1/TaskController.php` | Modified | Eager-load resource relations and compare full timestamp precision. |
| `app/Http/Resources/TaskResource.php` | Modified | Add overdue, personal, and calculated progress fields. |
| `tests/Feature/TaskEndpointsTest.php` | Modified | Cover assigned/team scopes, query bounds, and partial date validation. |
| `tests/Feature/TaskSubtaskWatcherEndpointsTest.php` | Modified | Cover 404 for hidden subtask and watcher creation. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record review fixes and blocked verification. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Track outstanding verification and Phase 2 review completion status. |

### API changes (if any)
Task responses now include SRS fields `is_overdue`, `is_personal`, and `progress`. Hidden task targets on subtask/watcher creation return 404.

### Data / schema changes (if any)
- Removed redundant `tasks` foreign-key definitions; `foreignId()->constrained()` remains the sole declaration.
- **Rollback notes:** No data changes; migration schema now has one FK per relation.

### Business logic & behavior
- Due date cannot precede an existing start date on partial updates.
- Stale-write comparison now checks Carbon datetime equality, including subsecond precision.
- `is_overdue` applies to `todo` and `in_progress` tasks with a past due date; `progress` is completed subtasks divided by all subtasks, with done tasks at 100%.

### Return types / contracts
`TaskResource` adds three calculated response fields required by the SRS task payload.

### Tests
- Added assertions for scopes, bounded task list queries, partial date validation, and hidden POST endpoints.
- Focused tests did not start: `vendor/autoload.php` is unavailable in this environment.
- Pint could not write `StoreSubtaskRequest.php`; formatting remains pending.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- None. Follow/unfollow remains deferred to P9 per user direction.

## [2026-12-17 00:00] Complete P2.4 verification

**Task:** P2.4: Implement Subtasks & Watchers endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; `docs/SRS_AND_API.md` > API reference > Tasks
**Type:** Modified

### Summary
The user confirms all tests and Pint pass after the authorization exception fix. Marked P2.4 complete and updated the todo to defer follow/unfollow to P9, per the user's resolution of the roadmap conflict.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Mark P2.4 complete and explicitly defer follow/unfollow to P9. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record final test and formatting verification. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User confirms full `php artisan test` suite passes.
- User confirms Pint passes.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- Follow/unfollow is deferred to P9 by user decision, resolving the roadmap and endpoint-table conflict.

## [2026-12-17 00:00] Fix hidden subtask authorization response

**Task:** P2.4: Implement Subtasks & Watchers endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Fixed

### Summary
The user-run suite reported 40 passing tests and one failure because `AuthorizationException` received the HTTP status in its previous-exception argument. Both task and subtask update requests now set the status through `withStatus()`, preserving 404 for invisible resources and 403 for visible unauthorized resources.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Requests/Tasks/UpdateSubtaskRequest.php` | Modified | Set authorization status through the exception's status API. |
| `app/Http/Requests/Tasks/UpdateTaskRequest.php` | Modified | Correct the same constructor misuse in task update authorization. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record test failure and correction. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Leave P2.4 pending rerun. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
Invisible task/subtask targets retain 404 behavior; visible unauthorized updates retain 403.

### Return types / contracts
N/A

### Tests
- User-provided full suite: 40 passed, one failed at outsider subtask update.
- Pint reported successful per user, before this fix; rerun required for changed files.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- Follow/unfollow deferred to P9 per user decision.

## [2026-12-17 00:00] Add subtask and watcher endpoints

**Task:** P2.4: Implement Subtasks & Watchers endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; `docs/SRS_AND_API.md` > API reference > Tasks
**Type:** Added

### Summary
Added task subtask creation, completion toggling, and deletion, plus creator/team-leader/CEO watcher management. Subtask changes do not move task status, and watcher additions avoid duplicate pivot rows. Follow/unfollow is deferred to P9 per the user's resolution of the roadmap conflict.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Requests/Tasks/StoreSubtaskRequest.php` | Added | Validate subtask creation and policy access. |
| `app/Http/Requests/Tasks/UpdateSubtaskRequest.php` | Added | Validate completion toggles and hide invisible parent tasks. |
| `app/Http/Requests/Tasks/StoreWatcherRequest.php` | Added | Validate watcher target and management policy. |
| `app/Http/Controllers/Api/V1/TaskController.php` | Modified | Add subtask and watcher endpoint actions. |
| `app/Policies/TaskPolicy.php` | Modified | Add watcher-management permission. |
| `routes/api.php` | Modified | Register authenticated and rate-limited subtask and watcher routes. |
| `tests/Feature/TaskSubtaskWatcherEndpointsTest.php` | Added | Cover subtask actions, watcher management, and invalid watcher IDs. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Record P2.4 implementation and pending verification. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record P2.4 routes, rules, and verification status. |

### API changes (if any)
**`POST /tasks/{task}/subtasks`**: Create a checklist item. Authenticated; requires `tasks.update.own` assignee or own-team/all scope; returns 201.
**`PATCH /subtasks/{subtask}`**: Set `is_done` boolean. Authenticated; requires task status-change permission; returns 200.
**`DELETE /subtasks/{subtask}`**: Delete checklist item. Authenticated; requires task status-change permission; returns 200.
**`POST /tasks/{task}/watchers`**: Add `user_id` watcher. Authenticated; task creator, own team leader, or CEO; returns 200.
**`DELETE /tasks/{task}/watchers/{userId}`**: Remove watcher. Authenticated; task creator, own team leader, or CEO; returns 200.

### Data / schema changes (if any)
N/A

### Business logic & behavior
- Invisible task access returns 404; visible tasks without action permission return 403.
- Toggling all subtasks does not change task status.
- Follow/unfollow remains deferred to P9 by user direction.

### Return types / contracts
Responses use the existing API envelope and return subtask `id`, `title`, and `is_done` fields.

### Tests
- Added feature coverage for assignee subtask create/toggle/delete, outsider denial, watcher add/remove, and watcher validation.
- Pint and test run pending; user will verify.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- Follow/unfollow appears under P2.4 todo/API endpoints and P9 roadmap. Per user decision, defer it to P9.

## [2026-12-17 00:00] Complete P2.3 verification

**Task:** P2.3: Implement Task CRUD & list endpoints
**SRS reference:** `docs/SRS_AND_API.md` > API conventions; `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Modified

### Summary
The user confirms the full test suite and Pint pass after the task visibility test fixture correction. Marked P2.3 complete in the task list.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Mark P2.3 complete after user verification. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record final test and formatter results. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User confirms `php artisan test` passes.
- User confirms `./vendor/bin/pint` passes.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- Stale timestamp updates use `409 invalid_transition` because API error conventions define no dedicated concurrency code.

## [2026-12-17 00:00] Correct task visibility test fixture

**Task:** P2.3: Implement Task CRUD & list endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions
**Type:** Fixed

### Summary
The latest user run reports Pint passed across 73 files, while one feature test failed because it expected a user to be invisible after assigning the task to that same user. The test now uses a separate unrelated user for the 404 checks.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `tests/Feature/TaskEndpointsTest.php` | Modified | Keep the new assignee distinct from the unrelated user used in visibility assertions. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the observed test failure and fixture correction. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Keep P2.3 pending a clean test rerun. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User-run Pint passed across 73 files.
- User-run `php artisan test` reported 38 passed and one failed due to the test fixture's user overlap.
- Rerun after fixture correction is pending.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-17 00:00] Cover task reassignment and forbidden delete

**Task:** P2.3: Implement Task CRUD & list endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Modified

### Summary
Extended `TaskEndpointsTest` to assert task reassignment persists and a watcher who can view a task but cannot edit it receives 403 on delete. These cases close the identified feature-test gaps; the user will run Pint and the suite.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `tests/Feature/TaskEndpointsTest.php` | Modified | Cover assignee update persistence and visible-but-forbidden delete. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record added test coverage and pending user verification. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Keep P2.3 pending Pint and test results. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- Added reassignment assertion and watcher delete `403` assertion.
- User will run Pint and `php artisan test`.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
N/A

## [2026-12-17 00:00] Complete P2.3 formatting verification

**Task:** P2.3: Implement Task CRUD & list endpoints
**SRS reference:** `docs/SRS_AND_API.md` > API conventions; `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Modified

### Summary
Recorded the user-run Pint result for `StoreTaskRequest.php`: Pint fixed import ordering and strict type formatting. Together with the user's report that the full test suite passes, P2.3 verification requirements are satisfied.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Requests/Tasks/StoreTaskRequest.php` | Modified | Pint applied ordered imports and fully qualified strict types. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Mark P2.3 complete after user-reported passing tests and Pint. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record final verification. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User reports full `php artisan test` suite passed.
- User reports Pint fixed one style issue in `StoreTaskRequest.php`.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- Stale timestamp updates use `409 invalid_transition` because the API error contract defines no separate concurrency code.

## [2026-12-17 00:00] Record P2.3 test result

**Task:** P2.3: Implement Task CRUD & list endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Modified

### Summary
The user reports the full test suite passes after the task visibility fix. P2.3 remains unchecked because Pint could not write `StoreTaskRequest.php` in this environment; formatting verification is still required by `AGENTS.md`.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Record the passing test report and blocked Pint requirement. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record verification status without claiming completion. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User reports `php artisan test` passes.
- Pint attempted on changed P2.3 files but could not write `StoreTaskRequest.php` due to file permissions.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
N/A

## [2026-12-17 00:00] Hide inaccessible task endpoints

**Task:** P2.3: Implement Task CRUD & list endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Fixed

### Summary
The user-run test suite showed 38 passing tests and a task visibility failure: inaccessible task detail returned 403 instead of 404. `TaskPolicy::view` now denies with a not-found response, and update authorization returns 404 for invisible tasks while retaining 403 for visible tasks the user cannot edit.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Policies/TaskPolicy.php` | Modified | Return 404 authorization denial for tasks outside a user's visibility scope. |
| `app/Http/Requests/Tasks/UpdateTaskRequest.php` | Modified | Map invisible update targets to 404 and visible unauthorized targets to 403. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record user test failure and fix. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Keep P2.3 pending the user's rerun. |

### API changes (if any)
`GET` and `PATCH /tasks/{task}` now conceal inaccessible tasks with 404 as required.

### Data / schema changes (if any)
N/A

### Business logic & behavior
Visible but non-editable task updates remain 403; invisible task detail and update requests return 404.

### Return types / contracts
`TaskPolicy::view` returns Laravel authorization `Response` to select the not-found status.

### Tests
- User-provided `php artisan test` output: 38 passed, one assertion failed on inaccessible task GET returning 403.
- Test rerun after the policy fix is pending.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-17 00:00] Fix task endpoint test failures

**Task:** P2.3: Implement Task CRUD & list endpoints
**SRS reference:** `docs/SRS_AND_API.md` > Single tasks; `docs/SRS_AND_API.md` > API reference > Create a task; `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Fixed

### Summary
The user-run suite found two P2.3 test failures: task creation did not apply the documented default priority, and the stale-write test sent two writes within one timestamp second. Added the medium priority default and advanced test time before the first update so the stale timestamp becomes observably old.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Controllers/Api/V1/TaskController.php` | Modified | Default omitted task priority to `medium`. |
| `tests/Feature/TaskEndpointsTest.php` | Modified | Advance Carbon test time to assert stale update conflict reliably. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record failure evidence and fixes. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
Task creation now persists `priority=medium` when omitted.

### Return types / contracts
N/A

### Tests
- User-run `php artisan test` reported 37 passing tests and 2 failures before these fixes.
- Rerun pending.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
None.

## [2026-12-17 00:00] Add task CRUD endpoints and tests

**Task:** P2.3: Implement Task CRUD & list endpoints (`GET /tasks`, `GET /tasks/{id}`, `POST /tasks`, `PATCH /tasks/{id}`, `DELETE /tasks/{id}`)
**SRS reference:** `docs/SRS_AND_API.md` > Single tasks; `docs/SRS_AND_API.md` > API conventions; `docs/SRS_AND_API.md` > API reference > Tasks; `docs/SRS_AND_API.md` > Security, concurrency and reliability checklist
**Type:** Added

### Summary
Added authenticated task list, detail, create, update, and soft-delete endpoints. Requests validate fields and task scope; task lists exclude personal work from assigned scopes, paginate, and eager-load the resource relations. Endpoint tests are written but not run; the user will run Pint and tests.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Requests/Tasks/TaskListRequest.php` | Added | Validate list scope and pagination. |
| `app/Http/Requests/Tasks/StoreTaskRequest.php` | Added | Whitelist and validate task creation fields. |
| `app/Http/Requests/Tasks/UpdateTaskRequest.php` | Added | Validate edits, concurrency timestamp, and visibility/edit authorization. |
| `app/Http/Controllers/Api/V1/TaskController.php` | Added | Implement task list, detail, create, update, and soft delete. |
| `app/Policies/TaskPolicy.php` | Modified | Add create permission and require visibility before edits. |
| `routes/api.php` | Modified | Register authenticated, rate-limited task routes. |
| `tests/Feature/TaskEndpointsTest.php` | Added | Cover create defaults, list scopes/pagination, validation, updates, stale writes, visibility, and deletion. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Record implementation and pending verification. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record P2.3 contracts and verification status. |

### API changes (if any)
**`GET /tasks`**: Authenticated paginated task scopes (`mine`, `assigned`, `team`, `personal`).
- **Auth:** bearer token; 60 requests/minute per user
- **Request:** query `scope` required; `page` and `per_page` optional; `per_page` 1–50
- **Success response:** `200` + task resources and pagination metadata
- **Error responses:** `401 unauthenticated`, `422 validation_failed`, `429 rate_limited`

**`GET /tasks/{task}`**: Return visible task detail.
- **Auth:** bearer token; task view policy
- **Request:** route task ID
- **Success response:** `200` + task detail resource
- **Error responses:** `401 unauthenticated`, `404 not_found` when missing or invisible, `429 rate_limited`

**`POST /tasks`**: Create a single task.
- **Auth:** bearer token; `tasks.create`
- **Request:** title required (max 200), assignee required, optional description, priority, dates, project/client IDs, repeat, watcher IDs
- **Success response:** `201` + task detail resource
- **Error responses:** `401 unauthenticated`, `403 forbidden`, `422 validation_failed`, `429 rate_limited`

**`PATCH /tasks/{task}`**: Update authorized task details.
- **Auth:** bearer token; visible task plus update policy
- **Request:** `updated_at` required; optional whitelisted task details
- **Success response:** `200` + updated task detail
- **Error responses:** `401 unauthenticated`, `403 forbidden`, `404 not_found` when missing or invisible, `409 invalid_transition` for stale timestamps, `422 validation_failed`, `429 rate_limited`

**`DELETE /tasks/{task}`**: Soft-delete an editable task.
- **Auth:** bearer token; visible task plus update policy
- **Request:** route task ID
- **Success response:** `200` + null data
- **Error responses:** `401 unauthenticated`, `403 forbidden`, `404 not_found` when missing or invisible, `429 rate_limited`

### Data / schema changes (if any)
N/A

### Business logic & behavior
- The authenticated user is always `creator_id`; personal tasks use the supplied self-assignee ID.
- `mine`, `assigned`, and `team` exclude personal tasks; `personal` selects tasks where creator and assignee match.
- `updated_at` guards against stale writes; task status remains outside update request fields.

### Return types / contracts
- Added three task Form Requests and `TaskController`; responses use existing `TaskResource` and `ApiEnvelope` pagination.

### Tests
- Added `TaskEndpointsTest` for create defaults, scopes, pagination, input validation, stale updates, visibility hiding, and soft delete.
- Tests and Pint were not run per user instruction; user will run them.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- `updated_at` stale writes use existing `409 invalid_transition` envelope code because no separate concurrency code is defined in the API error table.
- User-directed personal-task creation supplies the authenticated user's ID as `assignee_id`.

## [2026-12-17 00:00] Verify P2.2 task policy and resource

**Task:** P2.2: Implement `TaskPolicy` and `TaskResource` with `permissions` object
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; `docs/SRS_AND_API.md` > API reference > Task detail
**Type:** Modified

### Summary
Recorded the user's successful full test run after explicitly setting employee roles in `TaskPolicyTest`. This closes P2.2 verification. Pint also passed for the updated test.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `tests/Feature/TaskPolicyTest.php` | Modified | Set explicit employee roles so policy tests evaluate the intended role enum. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Mark P2.2 complete after the reported passing suite. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record verification results. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- User reports `php artisan test` passed after the employee-role fixture fix.
- `./vendor/bin/pint tests/Feature/TaskPolicyTest.php`: passed.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- `can_submit` reflects status-change access until P3 review-flow rules define state eligibility.

## [2026-12-17 00:00] Add task policy and resource

**Task:** P2.2: Implement `TaskPolicy` and `TaskResource` with `permissions` object
**SRS reference:** `docs/SRS_AND_API.md` > Roles and permissions; `docs/SRS_AND_API.md` > API reference > Task detail
**Type:** Added

### Summary
Added `TaskPolicy` visibility and task action checks using the permission keys already mapped by `Role`. Added task and subtask JSON resources with task detail fields and policy-derived permission flags. P2.2 remains unverified because the local environment lacks `vendor/autoload.php`.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Policies/TaskPolicy.php` | Added | Enforce task visibility, detail edits, status changes, approval, and reopen rules. |
| `app/Http/Resources/TaskResource.php` | Added | Shape task detail data and viewer permissions. |
| `app/Http/Resources/SubtaskResource.php` | Added | Shape subtask data for task detail. |
| `tests/Feature/TaskPolicyTest.php` | Added | Cover creator, assignee, watcher, own team leader, other team leader, outsider, and CEO access. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Record implementation and pending verification. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record P2.2 implementation and verification status. |

### API changes (if any)
`TaskResource` defines the task detail representation for use by P2.3 endpoints; no route is added in P2.2.

### Data / schema changes (if any)
N/A

### Business logic & behavior
- View access is granted to creator, assignee, watcher, the assignee's department leader, and users with `tasks.update.all`.
- Edit, status change, approve, and reopen checks use permission enum values and team scope.
- Permission booleans are calculated through Laravel Gate when serializing the task resource.

### Return types / contracts
- Added `TaskPolicy` methods `view`, `update`, `changeStatus`, `approve`, and `reopen`.
- Added `TaskResource` and `SubtaskResource` JSON contracts.

### Tests
- Added `TaskPolicyTest` for role and relationship scopes.
- Pint passed for changed PHP files.
- `php artisan test --compact --filter=TaskPolicyTest` could not start because `vendor/autoload.php` is missing. Full test suite remains pending.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
- `can_submit` currently reflects `changeStatus` permission because review-flow state rules belong to P3. Verify and refine when implementing P3 review actions.

## [2026-12-17 00:00] Add P2 task schema and models

**Task:** P2.1: Create P2 migrations and models (`clients`, `projects`, `tasks`, `subtasks`, `task_watchers`)
**SRS reference:** `docs/Database.md` > Schema: tasks; `docs/SRS_AND_API.md` > Business rules > Single tasks
**Type:** Added

### Summary
Added the P2 clients, projects, tasks, subtasks, and task watchers schema, plus Eloquent models and user/task relationships. Task weight is not stored; it remains derived from priority as directed. P2.1 remains incomplete because the focused test could not start without `vendor/autoload.php`.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/migrations/2026_12_17_120000_create_task_schema.php` | Added | Create five P2 tables with documented dates, defaults, indexes, and foreign keys. |
| `app/Models/Client.php` | Added | Add client project and task relationships. |
| `app/Models/Project.php` | Added | Add project client and task relationships. |
| `app/Models/Task.php` | Added | Add enum/date casts, task relationships, and soft deletes. |
| `app/Models/Subtask.php` | Added | Add subtask task relationship and completion cast. |
| `app/Models/User.php` | Modified | Add created, assigned, and watched task relationships. |
| `tests/Feature/TaskSchemaTest.php` | Added | Cover P2 task defaults, relations, casts, and soft deletes. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Leave P2.1 unchecked and record blocked verification. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record implementation and verification status. |

### API changes (if any)
N/A

### Data / schema changes (if any)
- Added `clients`, `projects`, `tasks`, `subtasks`, and `task_watchers` per `docs/Database.md`.
- **Rollback notes:** The migration drops these five new tables in dependency order. It does not alter existing tables.

### Business logic & behavior
- `Task` casts type, status, priority, dates, review flag, and timestamps. Repeat remains the agreed string value with default `never`.
- Task weight is computed from priority and is not persisted.

### Return types / contracts
Added `Client`, `Project`, `Task`, and `Subtask` Eloquent model relationships.

### Tests
- User-provided `php artisan migrate:fresh --seed` output confirms migrations and demo seeding completed successfully.
- User-provided `php artisan test` output shows 33 passing tests and `TaskSchemaTest` first failing because SQLite referenced the not-yet-created P8 `stages` table. Removed that premature foreign-key constraint; the nullable `stage_id` remains for P8 integration.
- The next user-provided run reached 155 assertions and found the test reading DB defaults before refreshing the model. Added `refresh()` before assertions. This fix awaits rerun.
- Pint passed after the migration fix. Local rerun remains blocked because this execution environment lacks `vendor/autoload.php`.
- Migration rollback verification remains pending.

### Breaking changes / migration steps
Run the new migration to create the P2 task tables.

### Deviations from SRS / open questions
- Reuses `App\Enums\Priority` as directed. Weight is computed from priority as directed. No schema column stores weight.
- Repeat is represented by the agreed string values (`never`, `daily`, `weekly`, `biweekly`, `monthly`) from the current schema docs.

## [2026-12-17 13:37] Clarify P2.4 Subtasks, Follow, and Watchers endpoints

**Task:** P2.4: Implement Subtasks & Watchers endpoints
**SRS reference:** `docs/SRS_AND_API.md` > API reference > Endpoints
**Type:** Modified

### Summary
Clarified P2.4 in `docs/tasks/XTASKS_TODO.md` to explicitly separate self-service follow/unfollow (`/follow`) from creator/leader watcher management (`/watchers`), alongside the subtask endpoints.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Spelled out exact subtask, `/follow`, and `/watchers` endpoints and permission rules under P2.4. |
| `docs/AGENT_CHANGELOG.md` | Modified | Logged this TODO clarification. |

### API changes (if any)
N/A (TODO clarification only; no code implemented).

### Data / schema changes (if any)
N/A

### Business logic & behavior
- `POST/DELETE /tasks/{id}/follow`: current user adds/removes themselves as a watcher on a viewable task.
- `POST/DELETE /tasks/{id}/watchers` (`/{userId}`): creator, team leader (own team), or CEO adds/removes other users as watchers.

### Return types / contracts
N/A

### Tests
N/A (documentation-only change).

### Breaking changes / migration steps
- None.

### Deviations from SRS / open questions
- `docs/SRS_AND_API.md` lists `/follow` but not `/watchers`; both are now required by P2.4.

---

## [2026-12-15 15:27] Change task repeat_rule from JSON to string enum

**Task:** Spec & schema update for task repeat field
**SRS reference:** `docs/SRS_AND_API.md` > Business rules > Single tasks, `docs/Database.md` > Schema: tasks
**Type:** Modified

### Summary
Changed `repeat_rule` from an untyped `JSON NULL` column to a `VARCHAR(20) NOT NULL DEFAULT 'never'` enum (`never`, `daily`, `weekly`, `biweekly`, `monthly`). Updated SRS examples from `"repeat": null` to `"repeat": "never"` so the API contract and validation are explicit before implementation.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/SRS_AND_API.md` | Modified | Defined `repeat` enum values (`never`, `daily`, `weekly`, `biweekly`, `monthly`) and updated JSON examples. |
| `docs/Database.md` | Modified | Changed `tasks.repeat_rule` from `JSON NULL` to `VARCHAR(20) NOT NULL DEFAULT 'never'`. |
| `docs/AGENT_CHANGELOG.md` | Modified | Logged this spec and schema update. |

### API changes (if any)
- `repeat` field on `POST /tasks` and task responses now uses enum strings (`never`, `daily`, `weekly`, `biweekly`, `monthly`; default `never`) instead of `null`/JSON.

### Data / schema changes (if any)
- `tasks.repeat_rule`: `JSON NULL` -> `VARCHAR(20) NOT NULL DEFAULT 'never'`.
- **Rollback notes:** Revert column type to `JSON NULL` if custom repeat rules are needed later.

### Business logic & behavior
- Storing `repeat_rule` from release 1; generating the next task copy on `Done` remains a Later feature.

### Return types / contracts
N/A

### Tests
N/A (documentation-only change).

### Breaking changes / migration steps
- Flutter client should send/expect string enum values (`never`, `daily`, `weekly`, `biweekly`, `monthly`) for `repeat`.

### Deviations from SRS / open questions
- None.

---

## [2026-12-15 13:50] Separate Personal Tasks into To-Do List via route filtering

**Task:** Spec & TODO update for Personal Tasks (To-Do List)
**SRS reference:** `docs/SRS_AND_API.md` > Business rules > Single tasks, Workload, API reference > Endpoints
**Type:** Modified

### Summary
Updated the SRS and task list so personal tasks (`creator_id == assignee_id`) stay in the `tasks` table but are separated into a To-Do list via `GET /tasks?scope=personal`. Personal tasks bypass the Review step, are excluded from workload calculations, cannot have stages, and default optional fields (`priority`, `weight`, `due_date`) on creation.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/SRS_AND_API.md` | Modified | Added `scope=personal`, direct-to-Done rule, workload exclusion, no-stages rule, and field defaults for personal tasks. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Updated P2.3 (`GET /tasks` scopes & defaults) and P6.1 (`WorkloadService` exclusion) to match the updated SRS. |
| `docs/AGENT_CHANGELOG.md` | Modified | Logged this spec and TODO update. |

### API changes (if any)
- `GET /tasks?scope=personal`: returns personal tasks (`creator_id == assignee_id`); `mine`, `assigned`, and `team` scopes exclude personal tasks.

### Data / schema changes (if any)
N/A (reuses existing `tasks` table).

### Business logic & behavior
- Personal tasks (`creator_id == assignee_id`) bypass Review and move directly to `Done` on completion.
- Personal tasks are excluded from `WorkloadService` load/capacity calculations.
- Personal tasks cannot have stages; `priority` defaults to `medium`, `weight` to `10`, and `due_date` to `null` if omitted.

### Return types / contracts
N/A

### Tests
N/A (documentation-only change).

### Breaking changes / migration steps
- Flutter client should use `GET /tasks?scope=personal` for the To-Do list instead of expecting personal tasks in `scope=mine`.

### Deviations from SRS / open questions
- None.

---

## [2026-12-14 17:16] Keep every seeder out of production

**Task:** P1.5: Create idempotent reference & demo seeders
**SRS reference:** `docs/Database.md` > Reference data
**Type:** Modified

### Summary
Moved department creation under `DemoSeeder` and added a production guard to `DatabaseSeeder`. The previous change still seeded departments in production; this correction makes every P1.5 seeder a no-op there while keeping the full P1.5 dataset available from `migrate:fresh --seed` in local environments.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/seeders/DatabaseSeeder.php` | Modified | Return before calling any child seeder in production. |
| `database/seeders/DepartmentSeeder.php` | Removed | Replace the production-capable reference seeder with a demo-only department seeder. |
| `database/seeders/DemoDepartmentSeeder.php` | Added | Seed departments only outside production. |
| `database/seeders/DemoSeeder.php` | Modified | Call the demo-only department seeder. |
| `tests/Feature/DatabaseSeedersTest.php` | Modified | Verify default and direct production seed runs create no departments, skills, or users. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Record that all P1.5 seeders are demo-only. |
| `docs/AGENT_CHANGELOG.md` | Modified | Correct the previous P1.5 production behavior entry append-only. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
- In non-production, `DatabaseSeeder` runs `DemoSeeder`, which creates departments, skills, CEO, leaders, and employees.
- In production, `DatabaseSeeder`, `DemoSeeder`, and each demo child seeder warn and return before writing rows.

### Return types / contracts
N/A

### Tests
- `php artisan test --compact`: 33 tests and 154 assertions passed.
- Pint passed for changed PHP files.

### Breaking changes / migration steps
Production `php artisan db:seed` now creates no P1.5 rows. Local `php artisan migrate:fresh --seed` still creates the full P1.5 demo dataset.

### Deviations from SRS / open questions
- Per user instruction, `docs/Database.md` > Reference data no longer applies to P1.5 default production seeding; no departments or demo rows are seeded in production.

## [2026-12-14 17:09] Seed P1.5 demo data by default outside production

**Task:** P1.5: Create idempotent reference & demo seeders
**SRS reference:** `docs/Database.md` > Reference data; `docs/SRS_AND_API.md` > Roadmap and execution order
**Type:** Modified

### Summary
Added `DemoSeeder` to `DatabaseSeeder` so `php artisan migrate:fresh --seed` creates all P1.5 local data in one command: departments, skills, CEO, leaders, and employees. The demo coordinator and child seeders keep their production guards, so production `db:seed` creates departments only.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/seeders/DatabaseSeeder.php` | Modified | Run the demo coordinator after reference departments by default. |
| `tests/Feature/DatabaseSeedersTest.php` | Modified | Assert default seeding creates the complete P1.5 dataset and production seeding skips demo rows. |
| `docs/tasks/XTASKS_TODO.md` | Modified | State default local seed behavior and production guard. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the requested default-seeding behavior and verification. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
- Local/testing `DatabaseSeeder` calls `DepartmentSeeder` and `DemoSeeder`; demo seeder also ensures departments for explicit standalone runs.
- Production `DemoSeeder`, `DemoSkillSeeder`, and `DemoUserSeeder` warn and return without creating demo rows.

### Return types / contracts
N/A

### Tests
- `php artisan test --compact`: 33 tests and 154 assertions passed.
- Pint passed for changed PHP files; `git diff --check` passed.
- Did not rerun `migrate:fresh` because it drops tables; feature tests exercised the same default seeder twice on SQLite.

### Breaking changes / migration steps
In non-production, `php artisan db:seed` now creates the complete P1.5 demo roster. In production it creates reference departments only.

### Deviations from SRS / open questions
- The user requested all P1.5 data from the default local seed command. This means `DatabaseSeeder` invokes guarded demo seeders outside production, while production remains reference-only.

## [2026-12-14 17:00] Correct P1.5 demo seeder command

**Task:** P1.5: Create idempotent reference & demo seeders
**SRS reference:** `docs/Database.md` > Reference data
**Type:** Modified

### Summary
Corrected the P1.5 seeder instructions to use Laravel's registered short class name. `DemoSeeder` documents `php artisan db:seed --class=DemoSeeder`; no seeder behavior changed.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/AGENT_CHANGELOG.md` | Modified | Clarify the explicit demo seeder command. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
Use `php artisan db:seed --class=DemoSeeder` to create non-production demo data.

### Return types / contracts
N/A

### Tests
N/A; command documentation only.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
N/A; see the P1.5 seeder refactor entry below for the user-approved Database.md deviation.

## [2026-12-14 16:59] Match P1.5 seeder structure to project examples

**Task:** P1.5: Create idempotent reference & demo seeders
**SRS reference:** `docs/SRS_AND_API.md` > Roadmap and execution order; `docs/Database.md` > Reference data; Schema: people
**Type:** Refactored

### Summary
Restructured P1.5 to match the supplied seeder pattern: `DatabaseSeeder` calls an idempotent reference seeder list, while `DemoSeeder` coordinates separate skills and user seeders. Removed the per-feature config and credential environment keys; demo accounts now use fake `example.test` identities and a shared test-only password, with production guards on the demo coordinator and child seeders.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/seeders/DatabaseSeeder.php` | Modified | Call a reference seeder list, matching the supplied `DatabaseSeeder` structure. |
| `database/seeders/ReferenceSeeder.php` | Removed | Replace mixed reference/user seeding with a focused department seeder. |
| `database/seeders/DepartmentSeeder.php` | Added | Idempotently seed the four confirmed departments. |
| `database/seeders/DemoSeeder.php` | Modified | Coordinate child seeders and warn/return in production like the supplied `DemoSeeder`. |
| `database/seeders/DemoSkillSeeder.php` | Added | Idempotently add the six starter demo skills. |
| `database/seeders/DemoUserSeeder.php` | Added | Upsert the demo CEO, four leaders, and eight employees; skip production. |
| `config/seeding.php` | Removed | Drop the feature-specific config layer after credentials moved to test-only demo data. |
| `.env.example` | Modified | Remove CEO/demo password keys no longer used by seeders. |
| `tests/Feature/DatabaseSeedersTest.php` | Modified | Verify reference/demo repeatability, fake CEO credentials, relationships, and production guards. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Match P1.5 criteria to separate reference and demo seeders. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record the structure change and its approved deviation from Database.md. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
- `php artisan db:seed` creates only Design, Accounts, Content, and Dev. It needs no CEO environment variables.
- `php artisan db:seed --class="Database\\Seeders\\DemoSeeder"` creates demo skills and users in non-production environments. The CEO account is created like the other demo users and is not part of production seeding.
- Demo child seeders also warn and return in production, so invoking them directly cannot create demo records there.

### Return types / contracts
N/A

### Tests
- `php artisan test --compact`: 33 tests and 155 assertions passed.
- Pint passed for all changed PHP files.

### Breaking changes / migration steps
`php artisan db:seed` no longer requires or creates an environment-configured CEO. Run the explicit demo seeder to create the fake CEO and demo roster.

### Deviations from SRS / open questions
- `docs/Database.md` > Reference data asks for a CEO using environment credentials. The user directed a fake CEO in the guarded demo seeder instead; `DatabaseSeeder` therefore creates reference departments only. The demo seeder cannot run in production.
- Demo passwords are test-only code data, not real credentials, as directed by the user.

## [2026-12-14 16:23] Verify P1.5 seeders

**Task:** P1.5: Create idempotent reference & demo seeders
**SRS reference:** `docs/SRS_AND_API.md` > Roadmap and execution order; `docs/Database.md` > Reference data
**Type:** Modified

### Summary
The initial sandboxed PHPUnit run could not open the repository autoloader, but the same suite passed when rerun with approved elevated access. This entry corrects the P1.5 verification status recorded below; no seeder behavior changed during the rerun.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `docs/tasks/XTASKS_TODO.md` | Modified | Mark P1.5 complete after required verification passed. |
| `docs/AGENT_CHANGELOG.md` | Modified | Append the test and Pint results, correcting the earlier blocked status. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- `php artisan test --compact`: 33 tests and 154 assertions passed.
- Pint passed for all changed PHP files.
- The P1.5 feature tests run reference and demo seeders twice and verify stable counts, links, and the production guard.

### Breaking changes / migration steps
N/A

### Deviations from SRS / open questions
N/A; decisions and deviations are recorded in the preceding P1.5 entry.

## [2026-12-14 16:21] Add idempotent P1.5 seeders

**Task:** P1.5: Create idempotent reference & demo seeders
**SRS reference:** `docs/SRS_AND_API.md` > Roadmap and execution order; Roles and permissions; `docs/Database.md` > Reference data; Schema: people
**Type:** Added

### Summary
Replaced the generic test-user default seeder with an idempotent reference seeder for the four confirmed departments and one CEO whose email and password come from environment configuration. Added a separate production-blocked demo seeder with four department leaders, two employees per department, and the six starter skills requested for development data. The demo seeder reuses the reference seeder so it has exactly one CEO.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `database/seeders/DatabaseSeeder.php` | Modified | Run reference data only by default, safe for repeated deploy seeding. |
| `database/seeders/ReferenceSeeder.php` | Added | Idempotently create confirmed departments and environment-configured CEO. |
| `database/seeders/DemoSeeder.php` | Added | Add non-production roster and starter skills with stable example.test emails. |
| `config/seeding.php` | Added | Read CEO and demo credentials through Laravel configuration. |
| `.env.example` | Modified | Document `CEO_EMAIL`, `CEO_PASSWORD`, and `DEMO_PASSWORD` without values. |
| `tests/Feature/DatabaseSeedersTest.php` | Added | Cover repeat runs, roster relationships, counts, and production guard. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Record implemented scope and the missing dependency verification blocker; task remains unchecked. |
| `docs/AGENT_CHANGELOG.md` | Modified | Record P1.5 seed data, contracts, tests, and remaining verification. |

### API changes (if any)
N/A

### Data / schema changes (if any)
N/A. Seeders use existing `departments`, `users`, and `skills` tables. `stage_templates` remain deferred until P8, when their table is introduced; demo tasks remain deferred until P2 task schema exists.

### Business logic & behavior
- `php artisan db:seed` creates Design, Accounts, Content, Dev, and one CEO; missing CEO credentials stop seeding before writes.
- `php artisan db:seed --class="Database\\Seeders\\DemoSeeder"` adds four leaders, two employees per department, and Laravel, Flutter, UI/UX, Social Media, Copywriting, and Video Editing skills.
- Demo users use stable `example.test` email addresses, `DEMO_PASSWORD`, department membership, and manager links; reruns preserve records. Demo seeding throws in production before any database write.

### Return types / contracts
N/A

### Tests
- Added `DatabaseSeedersTest` for reference and demo repeatability, roster links/counts, and production rejection.
- `php artisan test --compact` could not start: PHPUnit reports it cannot open `C:\Users\HP\Xinfinity\XTasks\vendor\autoload.php`.
- Pint passed for all changed PHP files. P1.5 remains unchecked until tests run successfully.

### Breaking changes / migration steps
`php artisan db:seed` no longer creates `test@example.com`. Set `CEO_EMAIL` and `CEO_PASSWORD` before running it. Run DemoSeeder explicitly only in a non-production environment and set `DEMO_PASSWORD`.

### Deviations from SRS / open questions
- SRS and `docs/Database.md` define no skill names or demo roster. Used the six skills and four-department roster requested by the user; CEO name follows the SRS sample `Ahmed Samir`.
- Relied on the proposed SRS rule that each person belongs to one department; each demo leader and employee is assigned to one department.
- Skills are demo-only because production reference skills are not specified. Stage templates and demo tasks are deferred until their schemas exist in P8 and P2 respectively.
- Verification is incomplete because PHPUnit cannot open `vendor/autoload.php`; todo remains unchecked.

## [2026-12-14 16:04] Remove the auth scaffold route

**Task:** P1.4: Implement Sanctum authentication (`POST /auth/login`, `POST /auth/logout`, `GET /me`)
**SRS reference:** `docs/SRS_AND_API.md` > API conventions; API reference > 1 Login
**Type:** Modified

### Summary
Removed the temporary `/api/v1/user` scaffold route now that `/api/v1/me` provides the documented current-user response through `ApiEnvelope`. Removed the guessed 255-character cap from optional `device_name`; the SRS sets no limit, and the user chose only its optionality and default. This entry corrects those two details in the P1.4 entry below without rewriting it.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `routes/api.php` | Modified | Remove the temporary raw-model route; keep only the three P1.4 endpoints. |
| `app/Http/Requests/Auth/LoginRequest.php` | Modified | Validate optional `device_name` as a string without an unspecified maximum. |
| `tests/Feature/ApplicationHttpTest.php` | Modified | Check unauthenticated access on the real `/me` route. |
| `docs/AGENT_CHANGELOG.md` | Modified | Correct the prior P1.4 route and request-limit notes append-only. |

### API changes (if any)
- Removed `GET /api/v1/user`, a temporary scaffold route absent from the SRS.
- `POST /api/v1/auth/login` accepts optional nullable string `device_name` with no max length; omitted or empty values use `mobile`.

### Data / schema changes (if any)
N/A

### Business logic & behavior
N/A

### Return types / contracts
N/A

### Tests
- `php artisan test`: 30 tests and 129 assertions passed.
- `php artisan route:list --path=api/v1` lists only login, logout, and `/me`.
- Pint and `git diff --check` passed.

### Breaking changes / migration steps
The removed `/api/v1/user` path was a temporary scaffold route, not a product endpoint. Use `GET /api/v1/me` for the documented current-user payload.

### Deviations from SRS / open questions
None beyond the P1.4 entry's recorded decisions.

## [2026-12-14 16:02] Implement Sanctum login and current-user routes

**Task:** P1.4: Implement Sanctum authentication (`POST /auth/login`, `POST /auth/logout`, `GET /me`)
**SRS reference:** `docs/SRS_AND_API.md` > API conventions; API reference > 1 Login; Security, concurrency and reliability checklist
**Type:** Added

### Summary
Added public login and protected logout/current-user endpoints using Sanctum bearer tokens. Login failures share one `422 invalid_credentials` response, with limits of five attempts per normalized email and IP; protected API routes allow 60 requests per user per minute. Sanctum's existing `last_used_at` timestamp enforces a 30-day idle expiry without a new table or middleware.

### Files changed
| File | Action | What / why |
|------|--------|------------|
| `app/Http/Requests/Auth/LoginRequest.php` | Added | Validates login fields without checking whether an email exists. |
| `app/Http/Controllers/Api/V1/AuthController.php` | Added | Issues tokens, revokes the current token, and serves `/me`. |
| `app/Http/Resources/UserResource.php` | Added | Shares the role, department, photo, and permission payload for login and `/me`. |
| `app/Providers/AppServiceProvider.php` | Modified | Adds login/API rate limiters and the Sanctum idle-token validation callback. |
| `routes/api.php` | Modified | Registers login, logout, and `/me`; rate-limits the existing protected scaffold route too. |
| `tests/Feature/AuthenticationTest.php` | Added | Covers auth success/failure, validation, rate limits, logout, payload, and idle expiry. |
| `docs/tasks/XTASKS_TODO.md` | Modified | Records the chosen device-name default and 30-day idle rule; marks P1.4 complete. |
| `docs/AGENT_CHANGELOG.md` | Modified | Records the endpoint contracts and unresolved change-password requirement. |

### API changes (if any)
**`POST /api/v1/auth/login`**: Verify credentials and issue a Sanctum token.
- **Auth:** public
- **Request:** required `email` (string, valid email, max 180) and `password` (string); optional nullable `device_name` (string, max 255; defaults to `mobile`)
- **Success response:** `200` + `data.token` and `data.user`
- **Error responses:**
  | Status | code | When | Body |
  |--------|------|------|------|
  | 422 | `validation_failed` | Required fields are missing or invalid | `status`, `code`, `message`, `errors` |
  | 422 | `invalid_credentials` | Email/password pair is invalid | `status`, `code`, `message` |
  | 429 | `rate_limited` | Five attempts for the email/IP pair are used | `status`, `code`, `message` |

**`POST /api/v1/auth/logout`**: Revoke the bearer token used by this request.
- **Auth:** bearer token
- **Request:** no body
- **Success response:** `200` + standard success envelope with `data: null`
- **Error responses:** `401 unauthenticated`; `429 rate_limited`

**`GET /api/v1/me`**: Return the authenticated user's profile, department, role, and permission keys.
- **Auth:** bearer token
- **Request:** no body
- **Success response:** `200` + user object in `data`
- **Error responses:** `401 unauthenticated`; `429 rate_limited`

### Data / schema changes (if any)
N/A; uses Sanctum's existing `personal_access_tokens.last_used_at` field.

### Business logic & behavior
- Login does not query email existence through validation and returns the same generic failure for an unknown email and a wrong password.
- `device_name` defaults to `mobile` when omitted or empty.
- Sanctum accepts a token only while its `last_used_at` (or `created_at` before first use) is within the last 30 days. Sanctum updates `last_used_at` after successful authentication.
- Logout deletes only the current personal access token; the user and other tokens remain.
- The existing `/api/v1/user` scaffold endpoint remains protected and now uses the 60-per-user limiter.

### Return types / contracts
- `UserResource` emits the same user object for login and `/me`, including `permissions` as string keys and `photo_url: null`.

### Tests
- `php artisan test`: 30 tests and 129 assertions passed.
- `./vendor/bin/pint` passed on all changed PHP files.
- `php artisan route:list --path=api/v1` lists login, logout, `/me`, and the protected scaffold route.
- `git diff --check` passed.

### Breaking changes / migration steps
None.

### Deviations from SRS / open questions
- The SRS 429 code is `too_many_requests`; the user-approved project choice remains `rate_limited`.
- The SRS login example does not define `device_name` optionality; per the user's direction it is optional and defaults to `mobile`.
- The SRS lists `POST /auth/change-password` for Release 1 but provides no contract. Per the user's direction it remains unresolved and outside P1.4; token revocation on password change remains unimplemented until that contract is defined.
- The rate-limit rules are in the SRS `API conventions` section, marked proposed; P1.4 implements the documented limits.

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
