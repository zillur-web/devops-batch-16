# StudyAid — Project Plan

Online MCQ Examination & Learning Platform (production-oriented).

## Architecture

```
studyaid/
├── backend/     # Laravel (Admin Blade + REST API + exam engine)
├── frontend/    # Next.js App Router (student portal)
└── docs/        # Design & progress documentation
```

| Layer | Responsibility |
|-------|----------------|
| Laravel | Admin panel, REST APIs, auth, business logic, exam engine, payments, results, proctoring |
| Next.js | Public site, student auth UI, dashboard, packages, exam UI, practice, analytics |
| MySQL/MariaDB | Normalized relational data |
| Redis (optional later) | Queues/cache — Phase 1 uses `database`/`file` drivers |

## Roles

1. Super Admin  
2. Admin  
3. Teacher / Question Manager  
4. Student  

Permissions via Spatie Laravel Permission (configurable).

## Development Phases

| Phase | Scope | Status |
|-------|--------|--------|
| 1 | Foundation: monorepo, Laravel, Next.js, auth, RBAC seed, docs | **Completed** |
| 2 | Academic management (categories, subjects, syllabus hierarchy) | **Completed** |
| 3 | Question bank (MCQ types, KaTeX, import, reuse) | **Completed** |
| 4 | Exam management + rules + dynamic question selection | **Completed** |
| 5 | Examination engine (start, snapshot, answers, submit) | **Completed** |
| 6 | Proctoring system | **Completed** |
| 7 | Results + wrong-answer practice | **Completed** |
| 8 | Packages + payment abstraction | **Completed** |
| 9 | Student portal polish + admin dashboard/charts | **Completed** |
| 10 | Hardening, tests, performance, docs freeze | **Completed** |

## Phase 1 Checklist

- [x] Inspect environment (PHP 8.2, Composer, Node 22, MariaDB)
- [x] Laravel backend scaffold + packages (Sanctum, Spatie Permission, Flasher)
- [x] Next.js frontend scaffold (TS, App Router, Bootstrap)
- [x] Core migrations & seeders (roles, permissions, admin user, settings)
- [x] Auth API (`/api/v1/auth/*`)
- [x] Admin web auth foundation + layout shell
- [x] API response contract + exception handling
- [x] Verify migrations & smoke tests

## Tech Decisions (Phase 1)

- **Auth (API):** Laravel Sanctum personal access tokens for students (SPA/mobile-ready).
- **Auth (Admin):** Session-based web guard + Blade.
- **CORS:** Allow Next.js origin (`localhost:3000` in local).
- **Queues:** `database` driver until Redis is available.
- **Money/marks:** `decimal` columns; never float for money.
- **IDs:** Bigint auto-increment (UUID optional later for public refs).

## Environment Notes

- PHP 8.2.12 (XAMPP)
- Composer 2.8+
- Node 22 / npm 10
- MariaDB 10.4 (XAMPP MySQL)
- Redis PHP extension not confirmed — defer Redis dependency

## Risks / Watchouts

1. Exam integrity must be server-authoritative (timers, scores, answers).
2. Proctoring is best-effort browser signals — policies must allow grace periods.
3. Payment status must never be trusted from the client.
4. Question edits must not mutate historical attempt snapshots/results.
