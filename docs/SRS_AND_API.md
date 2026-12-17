# Xinfinity Tasks: Product and Build Spec

Dec 8, 2026 · @Youssef

Status: draft 0.2. Sources: the 11 Figma screens so far and the team's answers of 8 and 14 December. Companion tab: Database.

## Overview and scope

Xinfinity Tasks is an internal mobile task app for the company: personal tasks, team workload, and staged work that passes from one team to the next. The Figma design is still incomplete, so this spec will change; anything marked "proposed" still needs a yes from the team.

Basics:

- One company only (not multi-tenant). Nile Café is a client record, not a tenant.
- Backend: Laravel REST API, JSON, token login with Sanctum (proposed).
- Database: MySQL 8 (proposed). See the Database tab.
- Mobile app: Flutter. The design is mobile only; no web or admin screens exist yet.
- Working days are Sunday to Thursday. Staff sometimes work from home on Friday or Saturday.
- Dates: task and stage dates are plain dates. Timestamps are stored in UTC and shown in Africa/Cairo time (proposed).
- Language: the design is English only. Arabic and right-to-left are not in the design (open question).
- The design spells the name "Xinfinty". This spec uses "Xinfinity".

## Roadmap and execution order

Build in this order. Each phase needs the ones named in the last column.

| Phase | Release | Deliverables | Needs |
| --- | --- | --- | --- |
| P1 | 1 | Login and logout, roles, users, departments, seed data | None |
| P2 | 1 | Clients, projects, tasks, subtasks, watchers, priority, dates, assignee | P1 |
| P3 | 1 | Review flow (submit, approve, request changes, re-open) and activity log | P2 |
| P4 | 1 | Comments, files, My Day lists, My week data | P2 |
| P5 | 1 | In-app notifications for assignment, comments and review | P3, P4 |
| P6 | 2 | Workload service, team list, assign-time conflict warning, profile edit, out of office | P2 |
| P7 | 2 | Team leader and CEO overview numbers | P6 |
| P8 | 3 | Staged tasks: stages, parallel steps, hand-off, deliverables, rework | P3, P6 |
| P9 | 3 | Heads-up notices (scheduled job), upcoming work, follow | P5, P8 |
| Later | None | Meetings, calendar sync, repeating tasks, push (FCM) and email | None |

## Roles and permissions

There are three roles: employee, team leader (tech, social media and so on) and CEO. Team leaders and the CEO approve work in Review. The design lets a regular employee assign tasks, so assigning is open to everyone (proposed).

| Action | Employee | Team leader | CEO |
| --- | --- | --- | --- |
| Create and assign a single task | Yes | Yes | Yes |
| Edit task details, dates, assignee | Own created | Own team | All |
| Change status, subtasks | Assigned to them | Own team | All |
| View a task and comment | Creator, assignee, watcher | Own team | All |
| Approve work in Review | No | Own team | All |
| Re-open finished work | No | Own team | All |
| Create a staged task | No | Yes | Yes |
| Finish a stage | If on that stage | Yes | Yes |
| View team workload | Yes | Yes | Yes |
| View overview | No | Own team | All |
| Manage users and departments (proposed) | No | No | Yes |

Controllers check permission keys through Laravel policies, never role names. One enum holds the role-to-key matrix, so changing what a role may do is one line.

- `tasks.create`, `tasks.assign`
- `tasks.update.own`, `tasks.update.team`, `tasks.update.all`
- `tasks.approve`, `tasks.reopen`
- `stages.create`, `stages.complete`
- `team.view`, `overview.view`
- `users.manage`

"Own team" means the department a team leader leads (`departments.leader_id`). A person belongs to one department (proposed).

## Screens and requirements

The design has 11 screens.

| Screen | Must show | User can | Endpoints |
| --- | --- | --- | --- |
| My Day | Greeting, done count (3 of 7), week label, today's meetings; tabs My tasks, Assigned by me, Team; per task: priority, due date, who it is from or "personal" | Tick a task to send it to Review, open it, create a task | `GET /home`, `GET /tasks` |
| Task detail | Priority, status, assignee, assigner, dates, watchers, progress, subtasks, files with who added them, comments and activity | Change status, add or tick subtasks, upload or download files, comment | `GET /tasks/{id}`, `PATCH /tasks/{id}`, subtasks, comments, attachments |
| New task | Name, description, assignee picker with load colour, the assignee's week with a "This task" bar, conflict banner with a suggested start, priority, dates, project, repeat, files | Create; accept the suggested start date | `GET /team`, `GET /users/{id}/week`, `GET /users/{id}/availability`, `POST /tasks` |
| My week | Week strip, task timeline from start to due, selected day's tasks and meetings | Move between weeks, pick a day | `GET /calendar` |
| Team | Search, department chips; per person: role, load state and %, current task, open and urgent counts, free-from date | Search, filter by department, assign | `GET /team` |
| Overview | Open, due, overdue, done counts; needs attention; tasks assigned by me; team load bars | Switch week or month, open a task | `GET /overview` |
| Profile | Initials or photo, name, title, department, state chip ("Busy until 17 Nov"), counts (open, due this week, done this month), job description, skills, reports to, email, phone, joined | Open edit and settings | `GET /me`, `GET /users/{id}` |
| Edit profile | Photo, name, title, department, reports to, description (400 characters), skills with add, working hours, out of office, work email, phone | Save or cancel | `PATCH /me`, `POST /me/photo`, `GET /skills` |
| New staged task | Single or Staged switch, name, client, priority, dates, ordered stages with drag handle, people and dates, add-stage chips, heads-up timing (1 day, 2 days, 1 week) | Add, remove, reorder stages; create | `GET /stage-templates`, `POST /staged-tasks` |
| Staged task detail | Priority, client, creator, dates, "Now: stage N of M", team avatars, stages with people, dates, status, subtask count, progress, heads-up sent | Finish the current stage and hand off | `GET /tasks/{id}`, `POST /stages/{id}/complete` |
| Your part is coming | Banner with task, stage, who sent it, expected start; stage strip; what you will receive (Ready, In progress, Waiting); coming up list | View task, follow | `GET /me/upcoming-stages`, `POST /tasks/{id}/follow` |

## Business rules

### Single tasks

- Status moves To do → In progress → Review → Done.
- Every assigned task needs Review for now. Personal tasks (`creator == assignee`) bypass Review and move directly to Done when completed.
- The assignee's team leader or the CEO approves, or sends it back to In progress with a comment (proposed).
- A team leader's own task goes to the CEO. The CEO approves their own (proposed).
- Only team leaders and the CEO can re-open a Done task. It returns to In progress, with a reason in the activity log (proposed).
- Progress = done subtasks ÷ all subtasks. With no subtasks, it is 0% until Done.
- A task is overdue while it is To do or In progress after its due date. A task waiting in Review is not overdue (proposed).
- The app warns when a due date falls on Friday or Saturday, but allows it (proposed).
- Every status, assignee or date change writes an activity entry.
- A task whose creator and assignee are the same person is a personal task (To-Do). It is listed under `scope=personal` (excluded from `mine`, `assigned`, `team`), cannot have stages, and may omit `priority` (defaults to `medium`), `weight` (defaults to `10`), and `due_date`.
- Repeat (`never`, `daily`, `weekly`, `biweekly`, `monthly`; default `never`) is stored from release 1. Creating the next copy when a task is Done is a later feature (proposed).
- Ticking every subtask does not move the task to Review by itself (proposed).
- Files: up to 20 MB each; PDF, images, Word, Excel, PowerPoint and ZIP (proposed).
- Watchers are notified of comments and status changes. "Following" a task makes you a watcher (proposed).

### Workload (proposed, waiting for the team's rule)

Load is the sum of weights of a person's unfinished assigned tasks (`creator_id != assignee_id`) that overlap the current Sunday to Thursday week, capped at 100%. Weekend work does not add capacity, and tasks waiting in Review or personal tasks do not count.

| Priority | Weight |
| --- | --- |
| Urgent | 30 |
| High | 25 |
| Medium | 20 |
| Low | 10 |

- Below 60% is Available, 60 to 89% is Busy, 90% and above is Full.
- Out of office overrides the label and shows the person as unavailable.
- Assigning to a busy person warns and suggests a later start. It never blocks.

### Overview and My Day numbers (proposed)

- "Free from" is the day after the due date of the person's last unfinished task.
- My Day "3 of 7 done": my tasks due this week, Done ÷ all.
- Open: tasks not Done, for people the viewer may see. "Across 6 people" counts distinct assignees.
- Due: not Done, due from today to the end of the working week (Thursday).
- Overdue: as defined above. The urgent count is overdue tasks with Urgent priority.
- Done: tasks approved in the selected week or month.
- Needs attention: overdue tasks, most late first, three shown.
- Team load: the people the viewer may see, highest load first.
- Profile counts: Open, Due this week, Done this month.

### Staged tasks

&#91;embedded content: stage lifecycle · 4 states\]

- Stages run in ordered steps. A step holds one stage, or several that run in parallel.
- The next step starts only when every stage in the current step is done, and its people are notified.
- Whether a stage also needs approval before hand-off is not yet decided.
- Team leaders and the CEO can re-open a finished stage. Stages in later steps that are in progress go back to Up next and keep their work (proposed).
- The heads-up goes out 1, 2 or 7 working days before the planned start of a stage (proposed).
- If an earlier stage runs late, planned dates stay, the late stage is flagged, and a team leader edits the dates (proposed).
- Files from finished stages are visible to everyone on later steps.
- A stage can list deliverables: the files or links the next team needs, for example "Live site link for screen recording". A deliverable is Ready when its file or link exists, In progress while its stage runs, otherwise Waiting.
- Stage templates (Copywriting, QA testing, Social posts, Photography) fill the add-stage chips. Any other stage name can be typed.
- A staged task's progress is done stages ÷ all stages. Each stage also shows its own subtask progress (proposed).
- Only a team leader or the CEO creates, reorders or removes stages. A started stage cannot be removed (proposed).
- Following a staged task makes you a watcher.

## API conventions

Everything here is proposed until the Flutter developer agrees.

- Base path `/api/v1`. JSON only. Every route needs `Authorization: Bearer <token>` except `POST /auth/login`.
- Success: `{"status":"success","message":"...","data":...}`. Lists add `"meta":{"current_page":1,"per_page":20,"total":47,"last_page":3,"has_more":true}`. `per_page` is capped at 50. Examples below leave out `message` for brevity.
- Failure: `{"status":"error","code":"validation_failed","message":"...","errors":{"field":["..."]}}`. `errors` appears on 422 only.
- Task and stage dates are plain dates (`2026-11-16`). Timestamps are UTC (`2026-11-16T10:12:00Z`).
- Enums are lowercase strings (see Enums). The app must treat an unknown value as a fallback, never crash.
- Task and stage responses carry a `permissions` object so the Flutter app never re-implements the rules.
- Actions (`submit`, `approve`, `complete` and so on) are idempotent: repeating one on a task already in the target state returns 200 with the current state; one from the wrong state returns 409.
- Limits: login 5 attempts a minute per email and IP; other routes 60 requests a minute per user.

| HTTP | code | When | App action |
| --- | --- | --- | --- |
| 401 | `unauthenticated` | Token missing, expired or revoked | Clear session, show login |
| 403 | `forbidden` | A policy refuses | Show the message |
| 404 | `not_found` | Missing, or not visible to this person | Go back |
| 409 | `invalid_transition` | Status change not allowed from the current state | Reload the task |
| 409 | `stage_not_active` | Completing a stage that is not in progress | Reload the task |
| 422 | `validation_failed` | Bad input | Show errors beside the fields |
| 422 | `invalid_credentials` | Wrong email or password | Show on the login form |
| 429 | `too_many_requests` | Rate limit | Wait and retry |
| 500 | `server_error` | Bug | Show a generic message |

## API reference

The last column is the release. Contracts follow the table.

| Method and route | Purpose | Module | Release |
| --- | --- | --- | --- |
| `POST /auth/login` | Log in, returns a token | 1 Auth | 1 |
| `POST /auth/logout` | Revoke the current token | 1 Auth | 1 |
| `POST /auth/change-password` | Settings (no design yet) | 1 Auth | 1 |
| `GET /me`, `PATCH /me` | Own profile | 2 People | 1 |
| `POST /me/photo` | Upload profile photo | 2 People | 2 |
| `GET /users/{id}` | Another person's profile | 2 People | 2 |
| `GET /departments` | Pickers and filters | 2 People | 1 |
| `GET /skills?search=` | Skill autocomplete | 2 People | 2 |
| `POST /users`, `PATCH /users/{id}`, `POST /departments` | CEO manages people (no design yet) | 2 People | 1 |
| `GET /home` | My Day numbers and meetings | 3 Tasks | 1 |
| `GET /tasks?scope=` | Task lists; scope is `mine`, `assigned`, `team` (assigned tasks only), or `personal` (To-Do list: `creator == assignee`) | 3 Tasks | 1 |
| `POST /tasks` | Create a single task | 3 Tasks | 1 |
| `GET /tasks/{id}`, `PATCH /tasks/{id}`, `DELETE /tasks/{id}` | Read, edit, delete | 3 Tasks | 1 |
| `POST /tasks/{id}/subtasks`, `PATCH /subtasks/{id}`, `DELETE /subtasks/{id}` | Subtasks | 3 Tasks | 1 |
| `GET /tasks/{id}/feed` | Comments and activity together | 3 Tasks | 1 |
| `POST /tasks/{id}/comments` | Add a comment | 3 Tasks | 1 |
| `POST /tasks/{id}/attachments`, `GET /attachments/{id}`, `DELETE /attachments/{id}` | Files | 3 Tasks | 1 |
| `POST /tasks/{id}/follow`, `DELETE /tasks/{id}/follow` | Follow or unfollow | 3 Tasks | 1 |
| `GET /projects`, `GET /clients` | Pickers | 3 Tasks | 1 |
| `POST /tasks/{id}/submit` | Send to Review | 4 Review | 1 |
| `POST /tasks/{id}/approve` | Approve | 4 Review | 1 |
| `POST /tasks/{id}/request-changes` | Send back with a comment | 4 Review | 1 |
| `POST /tasks/{id}/reopen` | Re-open a Done task with a reason | 4 Review | 1 |
| `GET /calendar?from=&to=` | My week | 5 Calendar | 1 |
| `GET /team?department=&search=` | People with load | 6 Team | 2 |
| `GET /users/{id}/week?from=` | One person's week | 6 Team | 2 |
| `GET /users/{id}/availability?start=&due=` | Conflict check for a new task | 6 Team | 2 |
| `GET /overview?period=` | Overview numbers; period is week or month | 7 Overview | 2 |
| `GET /stage-templates` | Add-stage chips | 8 Staged | 3 |
| `POST /staged-tasks` | Create a staged task with its stages | 8 Staged | 3 |
| `PATCH /stages/{id}` | Edit a stage's name, people or dates | 8 Staged | 3 |
| `POST /stages/{id}/complete` | Finish and hand off | 8 Staged | 3 |
| `POST /stages/{id}/reopen` | Send a finished stage back | 8 Staged | 3 |
| `POST /stages/{id}/deliverables`, `PATCH /deliverables/{id}` | Define and fill deliverables | 8 Staged | 3 |
| `GET /me/upcoming-stages` | Your part is coming | 8 Staged | 3 |
| `GET /notifications` | Bell list with unread count | 9 Notifications | 1 |
| `POST /notifications/{id}/read`, `POST /notifications/read-all` | Mark read | 9 Notifications | 1 |

### 1 Login: `POST /auth/login`

```json
{ "email": "rawan@company.com", "password": "********", "device_name": "flutter" }
```

```json
{
  "status": "success",
  "data": {
    "token": "1|a8Kc...",
    "user": {
      "id": 5, "name": "Rawan", "email": "rawan@company.com",
      "role": "employee", "job_title": "UI/UX Designer",
      "department": { "id": 1, "name": "Design" },
      "photo_url": null,
      "permissions": ["tasks.create", "tasks.assign", "tasks.update.own", "team.view"]
    }
  }
}
```

### 3 My Day numbers: `GET /home`

The three task lists come from `GET /tasks?scope=mine`, `assigned` and `team`. `meetings` stays empty until meetings are built.

```json
{
  "status": "success",
  "data": {
    "greeting_name": "Rawan",
    "week": { "label": "W47", "starts_on": "2026-11-15", "ends_on": "2026-11-19" },
    "done_count": 3,
    "total_count": 7,
    "meetings": []
  }
}
```

### 3 Task list item: `GET /tasks?scope=mine&page=1`

```json
{
  "id": 412, "type": "single",
  "title": "Homepage wireframes",
  "project": { "id": 7, "name": "Spring campaign" },
  "priority": "urgent", "status": "in_progress",
  "start_date": "2026-11-14", "due_date": "2026-11-16",
  "is_overdue": false, "is_personal": false,
  "progress": 60,
  "assignee": { "id": 5, "name": "Rawan" },
  "assigned_by": { "id": 3, "name": "Mariam Adel" },
  "repeat": "never"
}
```

A staged task has `"type": "staged"`, no `assignee`, and a `current_stages` array instead.

### 3 Task detail: `GET /tasks/{id}`

```json
{
  "status": "success",
  "data": {
    "id": 412, "type": "single",
    "title": "Homepage wireframes for the Spring campaign",
    "description": "Desktop and mobile wireframes for the new homepage.",
    "priority": "urgent", "status": "in_progress",
    "project": { "id": 7, "name": "Spring campaign" }, "client": null,
    "start_date": "2026-11-14", "due_date": "2026-11-16",
    "is_overdue": false, "repeat": "never",
    "assignee": { "id": 5, "name": "Rawan" },
    "creator": { "id": 3, "name": "Mariam Adel" },
    "watchers": [ { "id": 4, "name": "Ahmed Samir" }, { "id": 6, "name": "Karim Fathy" } ],
    "progress": 60,
    "subtasks": [
      { "id": 1, "title": "Review the client brief", "is_done": true },
      { "id": 4, "title": "Wireframes: mobile", "is_done": false }
    ],
    "attachments": [
      { "id": 9, "file_name": "spring-campaign-brief.pdf", "size": 1258291,
        "added_by": { "id": 3, "name": "Mariam Adel" }, "download_url": "/api/v1/attachments/9" }
    ],
    "submitted_at": null, "approved_by": null,
    "permissions": {
      "can_edit": true, "can_change_status": true, "can_submit": true,
      "can_approve": false, "can_reopen": false, "can_comment": true
    }
  }
}
```

`GET /tasks/{id}/feed` returns comments and events in time order:

```json
{ "kind": "comment", "id": 55, "user": { "id": 3, "name": "Mariam Adel" }, "body": "Client wants the hero to feature the new bundle offer.", "created_at": "2026-11-16T08:12:00Z" }
{ "kind": "event", "type": "status_changed", "user": { "id": 5, "name": "Rawan" }, "data": { "from": "todo", "to": "in_progress" }, "created_at": "2026-11-15T09:00:00Z" }
```

### 3 Create a task: `POST /tasks`

Files are uploaded afterwards with `POST /tasks/{id}/attachments` (multipart). Returns 201 and the task detail.

```json
{
  "title": "Logo options for Nile Café", "description": "",
  "assignee_id": 5, "priority": "high",
  "start_date": "2026-11-16", "due_date": "2026-11-19",
  "project_id": 7, "repeat": "never", "watcher_ids": [4]
}
```

Rules: `title` required, up to 200 characters; `assignee_id` required and must exist; `due_date` is not before `start_date`. A busy assignee never blocks creation.

### 4 Review actions

`POST /tasks/{id}/submit` has no body. `request-changes` needs `{ "comment": "..." }`. `reopen` needs `{ "reason": "..." }`. Each returns the task detail, or 409 `invalid_transition`.

| Action | From | To | Who |
| --- | --- | --- | --- |
| `submit` | `todo`, `in_progress` | `review` | Assignee, team leader of the team, CEO |
| `approve` | `review` | `done` | Team leader of the assignee's team, CEO |
| `request-changes` | `review` | `in_progress` | Same as approve |
| `reopen` | `done` | `in_progress` | Team leader of the assignee's team, CEO |

### 5 My week: `GET /calendar?from=2026-11-15&to=2026-11-19`

```json
{
  "status": "success",
  "data": {
    "tasks": [
      { "id": 412, "title": "Homepage wireframes", "priority": "urgent", "status": "in_progress", "start_date": "2026-11-14", "due_date": "2026-11-16" }
    ],
    "meetings": []
  }
}
```

### 6 Conflict check: `GET /users/{id}/availability?start=2026-11-16&due=2026-11-19`

`conflict` is `null` when the person is free.

```json
{
  "status": "success",
  "data": {
    "user": { "id": 8, "name": "Salma Hany" },
    "load": { "percent": 70, "state": "busy", "open_count": 3, "free_from": "2026-11-20" },
    "conflict": {
      "task": { "id": 390, "title": "Onboarding screens copy", "priority": "high", "start_date": "2026-11-16", "due_date": "2026-11-19" },
      "suggested_start_date": "2026-11-20"
    }
  }
}
```

`GET /users/{id}/week?from=2026-11-15` returns the person's tasks for the strip: `{ "tasks": [ { "id", "title", "priority", "start_date", "due_date" } ] }`.

### 6 Team: `GET /team?department=1&search=sal`

```json
{
  "id": 1, "name": "Youssef Kamal", "job_title": "Graphic Designer",
  "department": { "id": 1, "name": "Design" },
  "load": { "percent": 100, "state": "full" },
  "current_task": { "id": 377, "title": "Billboard key visual" },
  "open_count": 5, "urgent_count": 2,
  "free_from": "2026-11-23", "has_room_now": false, "out_of_office": false
}
```

### 7 Overview: `GET /overview?period=week`

```json
{
  "status": "success",
  "data": {
    "open": { "count": 19, "people": 6 },
    "due": { "count": 12, "by": "2026-11-19" },
    "overdue": { "count": 3, "urgent_count": 2 },
    "done": { "count": 14 },
    "needs_attention": [
      { "task_id": 301, "title": "Print ads for Nile Café", "assignee": { "id": 1, "name": "Youssef" }, "priority": "urgent", "late_days": 2 }
    ],
    "assigned_by_me": [
      { "task_id": 310, "title": "Q1 pitch deck", "assignee": { "id": 2, "name": "Mariam" }, "status": "in_progress", "due_date": "2026-11-19", "progress": 70 }
    ],
    "team_load": [
      { "user": { "id": 1, "name": "Youssef" }, "state": "full", "percent": 100, "active_count": 5 }
    ]
  }
}
```

### 8 Create a staged task: `POST /staged-tasks`

Stages with the same `position` run in parallel. `heads_up_days` is 1, 2 or 7. Returns 201 with the task detail and its stages.

```json
{
  "title": "Nile Café website", "client_id": 2, "priority": "high",
  "start_date": "2026-11-10", "due_date": "2026-12-04", "heads_up_days": 2,
  "stages": [
    { "name": "Logo & brand", "position": 1, "start_date": "2026-11-10", "due_date": "2026-11-14", "user_ids": [1] },
    { "name": "UI design", "position": 2, "start_date": "2026-11-15", "due_date": "2026-11-20", "user_ids": [5, 1] },
    { "name": "Development", "position": 3, "start_date": "2026-11-21", "due_date": "2026-11-28", "user_ids": [6] }
  ]
}
```

The first position starts `in_progress`, the next `up_next`, the rest `waiting`.

### 8 Hand off: `POST /stages/{id}/complete`

No body. Returns 409 `stage_not_active` if the stage is not in progress.

```json
{
  "status": "success",
  "data": {
    "stage": { "id": 88, "name": "UI design", "status": "done" },
    "started": [ { "id": 89, "name": "Development", "status": "in_progress" } ],
    "notified_user_ids": [6]
  }
}
```

`started` is empty while other stages in the same step are still running. `POST /stages/{id}/reopen` takes `{ "reason": "..." }` and returns the re-opened stage plus a `paused` array of later stages sent back to `up_next`.

### 8 Deliverables

`POST /stages/{id}/deliverables` takes `{ "title": "Live site link for screen recording", "kind": "link" }`. `PATCH /deliverables/{id}` sets `url`, or uploads a file. `state` is calculated.

```json
{ "id": 31, "title": "Live site link for screen recording", "kind": "link", "url": null, "state": "waiting", "stage": { "id": 89, "name": "Development" } }
```

### 8 Your part is coming: `GET /me/upcoming-stages`

```json
{
  "id": 90, "task": { "id": 420, "title": "Nile Café website" }, "name": "Videos",
  "created_by": { "id": 4, "name": "Ahmed Samir" },
  "expected_start": "2026-11-29",
  "waiting_on": [ { "id": 89, "name": "Development", "status": "up_next" } ],
  "deliverables": [
    { "id": 30, "title": "Logo & brand files", "from": { "id": 1, "name": "Youssef" }, "state": "ready" },
    { "id": 31, "title": "Live site link for screen recording", "from": { "id": 6, "name": "Karim" }, "state": "waiting" }
  ],
  "is_following": false
}
```

### 9 Notifications: `GET /notifications`

```json
{
  "status": "success",
  "data": [
    {
      "id": "9f1c2a7e-0b3d-4c1a-9a55-2f5c1d7e0a11", "type": "stage_heads_up",
      "title": "Your part is coming", "body": "Nile Café website: Videos starts 29 Nov",
      "data": { "task_id": 420, "stage_id": 90 },
      "read_at": null, "created_at": "2026-11-27T06:00:00Z"
    }
  ],
  "meta": { "current_page": 1, "per_page": 20, "total": 14, "unread_count": 1 }
}
```

## Enums

Stored as short strings and validated by PHP enums, so adding a value is a code change.

```
Role             employee, team_leader, ceo
TaskType         single, staged
TaskStatus       todo, in_progress, review, done
Priority         urgent, high, medium, low
StageStatus      waiting, up_next, in_progress, done
LoadState        available, busy, full, out_of_office   (calculated)
DeliverableKind  file, link
DeliverableState waiting, in_progress, ready             (calculated)
HeadsUpDays      1, 2, 7
ActivityType     created, status_changed, assignee_changed, dates_changed,
                 submitted, approved, changes_requested, reopened,
                 attachment_added, subtask_added, subtask_done,
                 stage_started, stage_done, stage_reopened
```

## Notification events

In-app only in release 1; push and email are later. Stored with Laravel's database notifications. All events are proposed except the heads-up, which the design shows.

| Type | To | When |
| --- | --- | --- |
| `task_assigned` | Assignee | A task is created for them or reassigned to them |
| `task_comment` | Assignee, creator, watchers (not the author) | A comment is added |
| `task_status_changed` | Creator, watchers | Status changes |
| `review_requested` | Team leader of the assignee, or the CEO | Task is sent to Review |
| `task_approved` | Assignee | Task is approved |
| `changes_requested` | Assignee | Task is sent back, with the comment |
| `task_reopened` | Assignee | A Done task is re-opened, with the reason |
| `task_due_soon` | Assignee | The working day before the due date |
| `task_overdue` | Assignee, team leader | The first working day after the due date |
| `stage_heads_up` | People on the next stage | N days before the planned start ("Your part is coming") |
| `stage_started` | People on the stage | The step before it is done |
| `stage_reopened` | People on later stages | An earlier stage is re-opened and theirs goes back to Up next |

## Background jobs

All run on Laravel's scheduler in the Africa/Cairo time zone. Each job can run twice without sending anything twice.

| Job | Schedule | What it does | Why it is safe to repeat |
| --- | --- | --- | --- |
| Stage heads-up | 08:00 on working days | Sends `stage_heads_up` for stages starting in N working days | Sets `stages.heads_up_sent_at`; skips stages that have it |
| Due and overdue | 08:00 on working days | Sends `task_due_soon` and `task_overdue` | Checks for an existing notification of that type for the task and day |
| Prune notifications | Weekly | Deletes read notifications older than 90 days | Plain delete |
| Orphan files | Weekly | Deletes uploads that never got a database row | Plain delete |
| Repeating tasks | Later | Creates the next copy of a repeating task | Not built yet |

## Security, concurrency and reliability checklist

1. HTTPS only. Sanctum tokens expire after 30 days of no use and are revoked on logout and password change.
2. Passwords are hashed with Laravel's default hasher. Login is rate limited.
3. Every route goes through a policy. A person who cannot see a task gets 404, not 403, so ids cannot be probed.
4. Uploads: check size and type on the server, store on a private disk with random names, and serve only through `GET /attachments/{id}` after a policy check.
5. The stage hand-off runs in one database transaction that locks the task row. Two people finishing parallel stages at the same moment must not start the next step twice.
6. Status changes check the current status inside the transaction and return 409 `invalid_transition` otherwise.
7. `PATCH /tasks/{id}` accepts an `updated_at` value and returns 409 if the task changed since the app loaded it (proposed).
8. The activity log is append-only. Nothing updates or deletes its rows.
9. Users and tasks use soft deletes. A removed user's email is renamed so it can be reused.
10. Mass assignment is whitelisted per request class. Roles and ids are never taken from the body.
11. List endpoints eager-load relations and are covered by a query-count test to stop N+1 queries.
12. Daily database backup, tested by one restore before go-live.

## Flutter client notes

- Keep the token in secure storage. On any 401, clear it and go to login.
- Show or hide buttons from the response's `permissions`; never from the role name.
- Ticking a task or subtask updates the screen at once and rolls back on 403, 409 or 422.
- Treat enum values the app does not know as a neutral fallback.
- Send dates as plain dates and show timestamps in the phone's time zone.
- Push notifications (FCM) are a later phase; the bell reads `GET /notifications` until then.

## Open questions and design gaps

None of these block release 1.

- [ ] Does each stage need approval before the hand-off?
- [ ] Should Review stay required for every task? (Team to confirm.)
- [ ] What is the workload rule? (Team to decide.)
- [ ] Where do meetings come from: created in the app, or synced from a calendar? (Team to decide.)
- [ ] Is a staged task also a project? New task has a Project field, but "Nile Café website" is a staged task with a client and no project.
- [ ] Who defines a stage's deliverables: the creator or the stage's own people?
- [ ] Can one person be in more than one department, and can a single task have more than one assignee? (Assumed no.)
- [ ] What does "3 of 7 done" on My Day count?
- [ ] My week shows "14:00" beside a task, but tasks only have dates. Where does the time come from?
- [ ] Are Arabic and right-to-left needed?
- [ ] Are users created only by the CEO, or can people sign up? (Assumed CEO only.)
- [ ] What happens to a person's tasks when they leave? (Assumed: account is soft-deleted, tasks keep their name.)

Screens still to design:

- [ ] Login and password reset
- [ ] Notifications list (the bell has no destination)
- [ ] Settings (gear on Profile) and the grid menu on My Day
- [ ] Edit or delete a task
- [ ] Project and client management
- [ ] Admin: add users and departments
- [ ] Empty, loading and error states
- [ ] Re-open for rework (task and stage)
- [ ] Review and approve, for team leaders and the CEO
- [ ] Change password (Settings)
- [ ] Stage deliverables: add, attach a link, mark ready
- [ ] Follow and unfollow a task

Mockup conflicts to fix with the designer:

- [ ] Heads-up is set to 2 days, but on 16 November it already shows as sent for Development (starts 21) and Videos (starts 29).
- [ ] UI design shows 4 of 6 subtasks (67%) but 65% progress.
- [ ] The assign picker says "Free"; the Team screen says "Available".
- [ ] My week starts on Monday; the company week starts on Sunday.
- [ ] Staged task screens assume one active stage; they need a way to set and show parallel stages.
- [ ] The design assumes a Monday to Friday week. Sample stages end on Friday 20 Nov and Saturday 28 Nov; the company works Sunday to Thursday.
- [ ] Task detail names the assigner "Menna Amharo"; My Day and the comments say Mariam Adel (both MA).
- [ ] Profile shows "Reports to Sameh Abd elsalam" with initials AS; the CEO is Ahmed Samir.

## Build order

Start with one thin path that works end to end: log in, create a task, see it on My Day.

1. P1: Laravel project, Sanctum login, roles enum, policies, seeders.
2. P1 to P2: migrations and models for users, departments, clients, projects, tasks, subtasks, watchers.
3. P2: task endpoints with policies and feature tests.
4. P3: review flow and activity log.
5. P4: comments, files, My Day, calendar.
6. P5: notifications. This closes release 1.
7. P6 and P7: workload service with unit tests, team, availability, profile, overview.
8. P8: stages, the hand-off transaction with a row lock, deliverables, rework.
9. P9: heads-up job, upcoming work, follow. This closes release 3.
