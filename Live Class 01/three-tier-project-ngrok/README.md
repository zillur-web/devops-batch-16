# StudyAid

Production-oriented Online MCQ Examination & Learning Platform.

```
studyaid/
├── backend/   # Laravel 11 — Admin Blade + REST API + exam/payment engine
├── frontend/  # Next.js App Router — student portal
└── docs/      # Architecture, API, security, operations (frozen at Phase 10)
```

## Features (Phases 1–10)

- RBAC (Spatie), Sanctum student API, session admin
- Academic hierarchy, question bank (KaTeX + import), exam rules
- Examination engine: immutable snapshots, server timer, grading
- Proctoring signals + configurable violation policies
- Results history, wrong-answer practice, bookmarks
- Packages + payment gateway abstraction (manual live; SSLCommerz/bKash/Nagad stubs)
- Student portal polish + admin Chart.js dashboard
- Hardening: headers, active-user gate, throttles, indexes, docs freeze

## Requirements

- PHP 8.2+, Composer
- Node 20+/22, npm
- MariaDB / MySQL (XAMPP OK)

## Quick start

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_* for studyaid database
php artisan migrate --seed
php artisan serve
```

- Admin: http://127.0.0.1:8000/admin/login  
- API: http://127.0.0.1:8000/api/v1  

Seeded password for all demo users: `password`  
(`admin@`, `manager@`, `teacher@`, `student@` · `studyaid.test`)

### Frontend

```bash
cd frontend
npm install
# .env.local → NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api/v1
npm run dev
```

Student portal: http://localhost:3000

### Tests

```bash
cd backend && php artisan test
cd frontend && npm run build
```

## Documentation (frozen)

| Doc | Purpose |
|-----|---------|
| [PROJECT_PLAN.md](docs/PROJECT_PLAN.md) | Architecture & phase status |
| [DATABASE_DESIGN.md](docs/DATABASE_DESIGN.md) | Schema notes |
| [API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md) | `/api/v1` contract |
| [SECURITY.md](docs/SECURITY.md) | Auth, payments, headers |
| [OPERATIONS.md](docs/OPERATIONS.md) | Runbook |
| [DEVELOPMENT_PROGRESS.md](docs/DEVELOPMENT_PROGRESS.md) | Phase checklist |

## License

Proprietary / project coursework — adjust as needed for your deployment.
