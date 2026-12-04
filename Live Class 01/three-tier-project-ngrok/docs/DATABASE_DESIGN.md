# StudyAid — Database Design

Normalized MySQL/MariaDB schema. Soft deletes where business entities may be retired without losing history.

## Entity Relationship Overview

```
users ──┬── roles/permissions (Spatie)
        ├── exam_attempts ── attempt_questions ── student_answers
        │                 └── exam_results ── result_details
        │                 └── proctoring_sessions ── proctoring_events
        │                 └── exam_violations
        ├── package_purchases ── payment_transactions ── payment_logs
        ├── bookmarks
        └── wrong_answer_practices

exam_categories ── subjects
                 └── syllabuses ── chapters ── topics

questions ── question_options
          ├── question_images
          └── question_syllabus (M2M: syllabus/chapter/topic)

exams ── exam_rules
      ├── exam_syllabus / exam_subjects / exam_question_rules
      └── packages (M2M via package_exams)
```

## Core Tables (Phase 1)

### users
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| name | VARCHAR(150) | |
| email | VARCHAR(191) UNIQUE | |
| phone | VARCHAR(30) NULLABLE UNIQUE | |
| password | VARCHAR(255) | hashed |
| email_verified_at | TIMESTAMP NULL | |
| status | ENUM(active,inactive,banned) | default active |
| last_login_at | TIMESTAMP NULL | |
| remember_token | VARCHAR | |
| timestamps + softDeletes | | |

### settings
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| key | VARCHAR(100) UNIQUE | |
| value | TEXT NULL | |
| type | VARCHAR(50) | string/bool/json/int |
| group | VARCHAR(50) | general, exam, payment |
| timestamps | | |

### audit_logs
| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| user_id | FK NULL | |
| action | VARCHAR(100) | |
| auditable_type | VARCHAR | morph |
| auditable_id | BIGINT | morph |
| old_values | JSON NULL | |
| new_values | JSON NULL | |
| ip_address | VARCHAR(45) NULL | |
| user_agent | VARCHAR(500) NULL | |
| created_at | TIMESTAMP | |

### Spatie tables
`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`

## Academic (Phase 2 — implemented)

- `exam_categories` — name, slug, description, status, sort_order (+ soft deletes)
- `subjects` — exam_category_id, name, code, description, status (unique code per category)
- `syllabuses` — exam_category_id, name, academic_year, description, status
- `syllabus_subject` — M2M pivot with sort_order
- `chapters` — syllabus_id, subject_id, name, sort_order, status (subject must belong to syllabus)
- `topics` — chapter_id, name, sort_order, status

## Question Bank (Phase 3 — implemented)

- `questions` — type (text/math/image), question_text, explanation, difficulty, default_marks, content_hash, status, subject_id, created_by (+ soft deletes)
- `question_options` — question_id, label (A–D), option_text, is_correct, sort_order
- `question_images` — question_id, path, alt, sort_order
- `question_syllabus` — reusable mappings: question_id + optional syllabus/subject/chapter/topic

## Exams (Phase 4 — implemented)

- `exams` — category, syllabus, name, slug, description, totals, duration, schedule, max_attempts, is_free, question_mode (fixed/random), status
- `exam_rules` — scoring, navigation, time, attempt, submission, proctoring policy columns
- `exam_subject` / `exam_chapter` — exam scope pivots
- `exam_questions` — fixed mode question mapping (+ marks, sort_order)
- `exam_question_rules` — random distribution (subject/chapter/topic/difficulty + count)

## Examination Engine (Phase 5 — implemented)

- `exam_attempts` — exam_id, user_id, attempt_no, started_at, expires_at, submitted_at, status, submission_reason, meta
- `attempt_questions` — immutable snapshot: question_text, options_json, correct_label, marks, sort_order, bookmark
- `student_answers` — attempt_question_id, selected_label, answered_at, is_correct (set on submit)
- `exam_results` — immutable aggregates (score/percentage/pass-fail)
- `result_details` — per-question grading snapshot for review

## Results & Practice (Phase 7 — implemented)

- `exam_results` / `result_details` — immutable (from Phase 5); practice never updates them
- `bookmarks` — user_id + question_id (unique), optional source attempt + note
- `wrong_answer_practices` — separate practice history with question snapshot + selected/correct

## Packages & Payments (Phase 8 — implemented)

- `packages` — price/discount, duration_days, access_type, status (soft deletes)
- `package_exams` / `package_syllabuses` — included access scope
- `package_purchases` — pending→active after verified payment; starts_at/ends_at
- `payment_transactions` — unique reference, amount, gateway, status, paid_at
- `payment_logs` — request/response/ipn/webhook payloads (never trust client status)

## Proctoring (Phase 6 — implemented)

- `proctoring_sessions` — attempt_id, camera/mic status, fullscreen_active, preflight_passed, started_at/ended_at
- `proctoring_events` — event_type, details JSON, is_violation, action_taken, client_occurred_at
- `exam_violations` — counted policy hits with count_index, severity, action_taken

## Indexing Strategy

- Foreign keys on all relations
- Unique: users.email, payment reference, (attempt_id + question snapshot uniqueness)
- Composite indexes: exam_attempts(user_id, exam_id), student_answers(attempt_id), questions(subject_id, difficulty, status)

## Architectural Notes

1. **Snapshots:** Attempt questions store denormalized question/option text so later edits never change history.
2. **Correct answers:** Never exposed via exam-taking APIs until result finalized.
3. **Money:** `DECIMAL(12,2)`; marks: `DECIMAL(8,2)`.
4. **Soft deletes:** users, questions, exams, packages — hard-delete rare, prefer status flags for exams in progress.
