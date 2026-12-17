# Xinfinity Tasks: database

MySQL 8 (proposed). Every change is a new migration; migrations that already ran on staging are never edited. Enum-like columns are short strings validated by PHP enums. The SQL further down is a reference: translate it into Laravel migrations.

## Map

Mermaid source. Paste it into any Mermaid viewer.

```mermaid
erDiagram
    departments ||--o{ users : "has members"
    departments }o--o| users : "led by"
    users |o--o{ users : "manages"
    users ||--o{ skill_user : ""
    skills ||--o{ skill_user : ""
    clients ||--o{ projects : ""
    clients ||--o{ tasks : ""
    projects ||--o{ tasks : ""
    users ||--o{ tasks : "creates"
    users |o--o{ tasks : "is assigned"
    tasks ||--o{ task_watchers : ""
    users ||--o{ task_watchers : ""
    tasks ||--o{ subtasks : ""
    tasks ||--o{ comments : ""
    tasks ||--o{ attachments : ""
    tasks ||--o{ activities : ""
    tasks ||--o{ stages : "staged only"
    stages ||--o{ stage_user : ""
    users ||--o{ stage_user : ""
    stages ||--o{ subtasks : "optional"
    stages ||--o{ stage_deliverables : ""
    stage_deliverables }o--o| attachments : "file"
```

Standalone: `stage_templates`, Laravel's `notifications`, Sanctum's `personal_access_tokens`, `password_reset_tokens`, `jobs`, `failed_jobs`. Later: `meetings`, `meeting_attendees`, `device_tokens`.

## Decisions and why

| Decision | Why |
| --- | --- |
| **One `tasks` table** for single and staged tasks | My Day, Overview and notifications read one table. A staged task only adds rows in `stages`. |
| **Enum-like columns as short strings** validated by PHP enums | Adding a value is a code change, not an `ALTER TABLE`. |
| **Load, availability, progress and overdue are not stored** | They change whenever a task, date or status moves. One service class calculates them, so they cannot go stale. |
| **Task and stage dates are `DATE`** | The design only has dates. Plain dates avoid time zone shifts, and the Sunday to Thursday rules work on dates. Timestamps are UTC. |
| **`stages.position` is not unique** | Stages sharing a position run in parallel. The next step opens when all stages at the current position are done. |
| **`needs_review` defaults to true** | "Every task needs Review for now" is one default to change later, not code spread around. |
| **Permission keys checked by policies**, role matrix in one enum | Code asks `can('tasks.approve')`, never a role name. Changing a role is one line. |
| **Soft deletes** on users and tasks | History and the activity log must survive. A removed user's email is renamed so it can be reused. |
| **`activities` is append-only; `comments` is separate** | Comments can be edited or deleted. Events cannot. The feed merges both by time. |
| **Deliverable state is calculated** | Ready if a file or link exists, In progress while its stage runs, otherwise Waiting. There is no state to keep in sync. |
| **`heads_up_sent_at` on the stage** | The daily job can run twice and still send once. |
| **Hand-off in one transaction with a row lock on the task** | Two people finishing parallel stages together must not start the next step twice. |
| **A person has one department**, and `departments.leader_id` names its leader | "Approve for my team" is one join. If this changes, `users.department_id` becomes a link table. |
| **Files on a private disk**, rows in `attachments` | No public URLs. The app downloads through an authenticated route. |
| **Laravel database notifications** | Mark-as-read and pagination come built in. The API `type` is read from `data.type`. |
| **No counter columns** (open count, urgent count) | A team of tens of people is answered by the indexed queries below. Add counters only when a query is measured slow. |

## Not stored on purpose

- Workload percent, load state and "free from" date: calculated.
- Task progress: done subtasks ÷ all subtasks; for a staged task, done stages ÷ all stages.
- Overview numbers: calculated per request and cached for 60 seconds (proposed).
- Deliverable state: calculated.
- Chat: there is none. Comments are the only conversation.
- Meetings: not in release 1. The tables are sketched under Later.

## Reference data

`php artisan db:seed` runs only idempotent seeders (safe on every deploy):

- Departments from the Team screen chips: Design, Accounts, Content, Dev. Tech and Social Media are named by the team and need confirming.
- Stage templates: Copywriting, QA testing, Social posts, Photography.
- One CEO account, with email and password from environment variables.
- A separate demo seeder (never on production) creates the people and tasks from the Figma screens.

## Schema: people

```sql
CREATE TABLE departments (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  leader_id   BIGINT UNSIGNED NULL,
  created_at  TIMESTAMP NULL,
  updated_at  TIMESTAMP NULL
);

CREATE TABLE users (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(150) NOT NULL,
  email            VARCHAR(180) NOT NULL UNIQUE,
  phone            VARCHAR(30)  NULL UNIQUE,
  password         VARCHAR(255) NOT NULL,
  role             VARCHAR(20)  NOT NULL DEFAULT 'employee',  -- employee, team_leader, ceo
  department_id    BIGINT UNSIGNED NULL,
  manager_id       BIGINT UNSIGNED NULL,                      -- "Reports to"
  job_title        VARCHAR(100) NULL,
  job_description  VARCHAR(400) NULL,
  photo_path       VARCHAR(255) NULL,
  work_from        TIME NOT NULL DEFAULT '09:00:00',
  work_to          TIME NOT NULL DEFAULT '17:00:00',
  out_of_office    TINYINT(1) NOT NULL DEFAULT 0,
  joined_at        DATE NULL,
  deleted_at       TIMESTAMP NULL,
  created_at       TIMESTAMP NULL,
  updated_at       TIMESTAMP NULL,
  INDEX idx_users_department (department_id),
  INDEX idx_users_manager (manager_id),
  CONSTRAINT fk_users_department FOREIGN KEY (department_id) REFERENCES departments(id),
  CONSTRAINT fk_users_manager    FOREIGN KEY (manager_id)    REFERENCES users(id)
);

ALTER TABLE departments
  ADD CONSTRAINT fk_departments_leader FOREIGN KEY (leader_id) REFERENCES users(id);

CREATE TABLE skills (
  id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE skill_user (
  user_id   BIGINT UNSIGNED NOT NULL,
  skill_id  BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, skill_id),
  CONSTRAINT fk_skill_user_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_skill_user_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);
```

## Schema: tasks

For a staged task, `assignee_id` is null and `status` is set by the hand-off code: `in_progress` while any stage is not done, `done` after the last one.

```sql
CREATE TABLE clients (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  created_at  TIMESTAMP NULL,
  updated_at  TIMESTAMP NULL
);

CREATE TABLE projects (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  client_id   BIGINT UNSIGNED NULL,
  created_at  TIMESTAMP NULL,
  updated_at  TIMESTAMP NULL,
  CONSTRAINT fk_projects_client FOREIGN KEY (client_id) REFERENCES clients(id)
);

CREATE TABLE tasks (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type             VARCHAR(10)  NOT NULL DEFAULT 'single',   -- single, staged
  title            VARCHAR(200) NOT NULL,
  description      TEXT NULL,
  status           VARCHAR(20)  NOT NULL DEFAULT 'todo',     -- todo, in_progress, review, done
  priority         VARCHAR(10)  NOT NULL DEFAULT 'medium',   -- urgent, high, medium, low
  start_date       DATE NULL,
  due_date         DATE NULL,
  project_id       BIGINT UNSIGNED NULL,
  client_id        BIGINT UNSIGNED NULL,
  creator_id       BIGINT UNSIGNED NOT NULL,
  assignee_id      BIGINT UNSIGNED NULL,
  needs_review     TINYINT(1) NOT NULL DEFAULT 1,
  heads_up_days    TINYINT UNSIGNED NULL,                    -- 1, 2 or 7; staged only
  repeat_rule      VARCHAR(20) NOT NULL DEFAULT 'never',
  submitted_at     DATETIME NULL,
  approved_by      BIGINT UNSIGNED NULL,
  approved_at      DATETIME NULL,
  completed_at     DATETIME NULL,
  reopened_count   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  deleted_at       TIMESTAMP NULL,
  created_at       TIMESTAMP NULL,
  updated_at       TIMESTAMP NULL,
  INDEX idx_tasks_assignee   (assignee_id, status, due_date),
  INDEX idx_tasks_creator    (creator_id, status, due_date),
  INDEX idx_tasks_status_due (status, due_date),
  INDEX idx_tasks_project    (project_id),
  CONSTRAINT chk_tasks_dates CHECK (due_date IS NULL OR start_date IS NULL OR due_date >= start_date),
  CONSTRAINT fk_tasks_project  FOREIGN KEY (project_id)  REFERENCES projects(id),
  CONSTRAINT fk_tasks_client   FOREIGN KEY (client_id)   REFERENCES clients(id),
  CONSTRAINT fk_tasks_creator  FOREIGN KEY (creator_id)  REFERENCES users(id),
  CONSTRAINT fk_tasks_assignee FOREIGN KEY (assignee_id) REFERENCES users(id),
  CONSTRAINT fk_tasks_approver FOREIGN KEY (approved_by) REFERENCES users(id)
);

CREATE TABLE task_watchers (
  task_id     BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NULL,
  PRIMARY KEY (task_id, user_id),
  INDEX idx_watchers_user (user_id),
  CONSTRAINT fk_watchers_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_watchers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Schema: stages

```sql
CREATE TABLE stages (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id           BIGINT UNSIGNED NOT NULL,
  position          SMALLINT UNSIGNED NOT NULL,              -- step number; same number = parallel
  name              VARCHAR(100) NOT NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'waiting',  -- waiting, up_next, in_progress, done
  start_date        DATE NULL,
  due_date          DATE NULL,
  heads_up_sent_at  DATETIME NULL,
  started_at        DATETIME NULL,
  completed_at      DATETIME NULL,
  completed_by      BIGINT UNSIGNED NULL,
  reopened_count    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at        TIMESTAMP NULL,
  updated_at        TIMESTAMP NULL,
  INDEX idx_stages_task     (task_id, position),
  INDEX idx_stages_headsup  (status, start_date, heads_up_sent_at),
  CONSTRAINT fk_stages_task FOREIGN KEY (task_id)      REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_stages_done FOREIGN KEY (completed_by) REFERENCES users(id)
);

CREATE TABLE stage_user (
  stage_id  BIGINT UNSIGNED NOT NULL,
  user_id   BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (stage_id, user_id),
  INDEX idx_stage_user_user (user_id, stage_id),
  CONSTRAINT fk_stage_user_stage FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE CASCADE,
  CONSTRAINT fk_stage_user_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

CREATE TABLE stage_templates (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0
);
```

## Schema: content around a task

```sql
CREATE TABLE subtasks (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id     BIGINT UNSIGNED NOT NULL,
  stage_id    BIGINT UNSIGNED NULL,
  title       VARCHAR(200) NOT NULL,
  is_done     TINYINT(1) NOT NULL DEFAULT 0,
  position    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NULL,
  updated_at  TIMESTAMP NULL,
  INDEX idx_subtasks_task  (task_id, position),
  INDEX idx_subtasks_stage (stage_id),
  CONSTRAINT fk_subtasks_task  FOREIGN KEY (task_id)  REFERENCES tasks(id)  ON DELETE CASCADE,
  CONSTRAINT fk_subtasks_stage FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE CASCADE
);

CREATE TABLE comments (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id     BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  body        TEXT NOT NULL,
  deleted_at  TIMESTAMP NULL,
  created_at  TIMESTAMP NULL,
  updated_at  TIMESTAMP NULL,
  INDEX idx_comments_task (task_id, created_at),
  CONSTRAINT fk_comments_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE attachments (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id     BIGINT UNSIGNED NOT NULL,
  stage_id    BIGINT UNSIGNED NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  disk        VARCHAR(20)  NOT NULL DEFAULT 'private',
  path        VARCHAR(255) NOT NULL,
  file_name   VARCHAR(255) NOT NULL,
  mime        VARCHAR(100) NOT NULL,
  size        BIGINT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NULL,
  INDEX idx_attachments_task  (task_id),
  INDEX idx_attachments_stage (stage_id),
  CONSTRAINT fk_attachments_task  FOREIGN KEY (task_id)  REFERENCES tasks(id)  ON DELETE CASCADE,
  CONSTRAINT fk_attachments_stage FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE SET NULL,
  CONSTRAINT fk_attachments_user  FOREIGN KEY (user_id)  REFERENCES users(id)
);

CREATE TABLE stage_deliverables (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  stage_id       BIGINT UNSIGNED NOT NULL,
  title          VARCHAR(150) NOT NULL,
  kind           VARCHAR(10) NOT NULL DEFAULT 'file',   -- file, link
  attachment_id  BIGINT UNSIGNED NULL,
  url            VARCHAR(500) NULL,
  created_by     BIGINT UNSIGNED NOT NULL,
  created_at     TIMESTAMP NULL,
  updated_at     TIMESTAMP NULL,
  INDEX idx_deliverables_stage (stage_id),
  CONSTRAINT fk_deliverables_stage      FOREIGN KEY (stage_id)      REFERENCES stages(id)      ON DELETE CASCADE,
  CONSTRAINT fk_deliverables_attachment FOREIGN KEY (attachment_id) REFERENCES attachments(id) ON DELETE SET NULL,
  CONSTRAINT fk_deliverables_creator    FOREIGN KEY (created_by)    REFERENCES users(id)
);

CREATE TABLE activities (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id     BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NULL,
  type        VARCHAR(40) NOT NULL,
  data        JSON NULL,
  created_at  TIMESTAMP NULL,
  INDEX idx_activities_task (task_id, created_at),
  CONSTRAINT fk_activities_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_activities_user FOREIGN KEY (user_id) REFERENCES users(id)
);
```

## Schema: Laravel and later

Laravel's `notifications` table is used as generated. Its `type` column holds the PHP class name, so the API's `type` (for example `stage_heads_up`) is stored in `data.type`.

```sql
CREATE TABLE notifications (
  id               CHAR(36) PRIMARY KEY,
  type             VARCHAR(255) NOT NULL,
  notifiable_type  VARCHAR(255) NOT NULL,
  notifiable_id    BIGINT UNSIGNED NOT NULL,
  data             TEXT NOT NULL,
  read_at          TIMESTAMP NULL,
  created_at       TIMESTAMP NULL,
  updated_at       TIMESTAMP NULL,
  INDEX idx_notifications_notifiable (notifiable_type, notifiable_id)
);
```

Later, not built in release 1 (the Home and My week screens already show meetings):

```sql
CREATE TABLE meetings (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  starts_at   DATETIME NOT NULL,
  ends_at     DATETIME NOT NULL,
  created_by  BIGINT UNSIGNED NOT NULL,
  INDEX idx_meetings_starts (starts_at),
  CONSTRAINT fk_meetings_creator FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE meeting_attendees (
  meeting_id  BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (meeting_id, user_id),
  CONSTRAINT fk_attendees_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_attendees_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
);

CREATE TABLE device_tokens (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     BIGINT UNSIGNED NOT NULL,
  fcm_token   VARCHAR(255) NOT NULL,
  platform    VARCHAR(10) NOT NULL,
  updated_at  TIMESTAMP NULL,
  UNIQUE KEY uq_device_tokens (user_id, fcm_token),
  CONSTRAINT fk_device_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Index plan

| Query | Served by |
| --- | --- |
| My Day, My tasks | `tasks (assignee_id, status, due_date)` |
| My Day, Assigned by me | `tasks (creator_id, status, due_date)` |
| Overdue count, needs attention | `tasks (status, due_date)` |
| Load, open and urgent counts per person | `tasks (assignee_id, status, due_date)` |
| Task feed | `comments (task_id, created_at)` and `activities (task_id, created_at)` |
| Stages of a task in order | `stages (task_id, position)` |
| Heads-up job | `stages (status, start_date, heads_up_sent_at)` |
| Upcoming work for me | `stage_user (user_id, stage_id)`, then `stages` by status |
| Unread notifications | `notifications (notifiable_type, notifiable_id)` |

## Retention and deletion

- Tasks, comments and users are soft-deleted and never purged (proposed).
- Hard-deleting a task removes its subtasks, comments, files, activity and stages.
- Read notifications older than 90 days are deleted by the weekly job.
- A removed user keeps their name on old tasks and comments. Their email is renamed so a new person can use it.
