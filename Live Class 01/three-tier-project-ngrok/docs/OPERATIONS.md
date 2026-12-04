# StudyAid — Operations Runbook (Phase 10 freeze)

## Local stack

| Service | URL |
|---------|-----|
| Student (Next.js) | http://localhost:3000 |
| API | http://127.0.0.1:8000/api/v1 |
| Admin | http://127.0.0.1:8000/admin/login |
| Health | http://127.0.0.1:8000/up |

### Start

```bash
# Backend
cd backend
composer install
cp .env.example .env   # then set DB_* + APP_KEY
php artisan key:generate
php artisan migrate --seed
php artisan serve

# Frontend
cd frontend
cp .env.example .env.local   # NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api/v1
npm install
npm run dev
```

### Seeded users (password: `password`)

| Email | Role |
|-------|------|
| admin@studyaid.test | super_admin |
| manager@studyaid.test | admin |
| teacher@studyaid.test | teacher |
| student@studyaid.test | student |

## Tests

```bash
cd backend
php artisan test
```

SQLite in-memory is used by PHPUnit (`phpunit.xml`).

## Common ops

- **Reseed demo content:** `php artisan migrate:fresh --seed` (destroys data)
- **Clear caches:** `php artisan optimize:clear`
- **Queue (database driver):** `php artisan queue:work`
- **Manual payment webhook:** `POST /api/v1/payments/webhook/manual` with `{ reference, status: "success", secret }`

## Performance notes

- Leaderboard cached 60s (`leaderboard:top:*`); invalidated on exam submit.
- Phase 10 indexes on `exam_results`, `result_details`, `package_purchases`, `payment_transactions`, `exam_attempts`.
- Prefer eager-loading on admin DataTables and student result history.

## Backups

Dump MariaDB regularly (`mysqldump studyaid`). Store `.env` secrets outside the repo.
