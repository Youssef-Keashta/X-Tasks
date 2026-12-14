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
