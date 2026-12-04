# StudyAid — API Documentation

Base URL: `/api/v1`  
Auth: Laravel Sanctum Bearer token (except public auth/register endpoints)

## Response Contract

### Success
```json
{
  "success": true,
  "message": "Optional human message",
  "data": {},
  "meta": {}
}
```

### Error
```json
{
  "success": false,
  "message": "Error summary",
  "errors": {
    "field": ["Validation message"]
  }
}
```

HTTP codes: `200`, `201`, `400`, `401`, `403`, `404`, `422`, `429`, `500`

---

## Authentication

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/auth/register` | No | Student registration |
| POST | `/auth/login` | No | Login → token + user |
| POST | `/auth/logout` | Yes | Revoke current token |
| GET | `/auth/profile` | Yes | Current user + roles |
| PUT | `/auth/profile` | Yes | Update profile |
| POST | `/auth/forgot-password` | No | Password reset link |
| POST | `/auth/reset-password` | No | Reset with token |

### POST `/auth/register`
```json
{
  "name": "Student Name",
  "email": "student@example.com",
  "phone": "01700000000",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

### POST `/auth/login`
```json
{
  "email": "student@example.com",
  "password": "secret123"
}
```

Response `data`:
```json
{
  "token": "1|xxxx",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Student Name",
    "email": "student@example.com",
    "roles": ["student"]
  }
}
```

---

## Academic (Phase 2 — live)

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/categories` | No | Active exam categories (`?with_counts=1`) |
| GET | `/subjects` | No | Active subjects (`?category_id=`, `?syllabus_id=`) |
| GET | `/syllabuses` | No | Active syllabuses (`?category_id=`, `?with_chapters=1`) |
| GET | `/syllabuses/{id}` | No | Syllabus detail with subjects, chapters, topics |
| GET | `/chapters` | No | Active chapters (`?syllabus_id=`, `?subject_id=`, `?with_topics=1`) |
| GET | `/topics` | No | Active topics (`?chapter_id=`) |

## Planned Modules (later phases)

### Exams & Engine (Phase 4–5 — live)
- `GET /exams` — published/scheduled exams (`?category_id=`, `?available_only=1`, `?is_free=1`)
- `GET /exams/{id}` — exam detail + rules (no question bank / correct answers)
- `POST /exams/{id}/start` — auth required; creates attempt + snapshots
- `GET /attempts/{id}` — auth + ownership; no correct answers while active
- `POST /attempts/{id}/answers` — `{ attempt_question_id, selected_label?, clear?, bookmark? }`
- `POST /attempts/{id}/submit` — `{ reason?: manual|auto_expiry|auto_violation }`
- `GET /attempts/{id}/result` — finalized score + per-question review
- `POST /attempts/{id}/proctoring` — update session `{ camera_status?, microphone_status?, fullscreen_active?, preflight_passed? }`
- `POST /attempts/{id}/violations` — `{ event_type, details?, duration_seconds?, client_occurred_at? }` → may auto-submit

### Packages & Payments (Phase 8 — live)
- `GET /packages` — active packages (public)
- `GET /packages/{id}` — package detail
- `POST /packages/{id}/purchase` — auth; creates pending purchase + payment
- `GET /me/purchases` — auth; purchase list with active window
- `POST /payments/initiate` — `{ payment_id }` → redirect/instructions
- `GET /payments/{id}` — auth + ownership; status only (does not grant access)
- `POST /payments/{id}/confirm` — manual gateway server confirm/cancel
- `GET /payments/history` — auth
- `POST /payments/webhook/{gateway}` — public; secret/signature verified; idempotent

### Student portal (Phase 9 — live)
- `GET /me/dashboard` — auth; attempt/result/practice summary + trend
- `GET /leaderboard` — public top averages by finalized results

### Results & Practice (Phase 7 — live)
- `GET /results` — auth; student's finalized exam results
- `GET /results/{id}` — auth + ownership; includes review details
- `GET /practice/wrong-answers` — `?filter=wrong|unanswered|all` (no correct labels until submit)
- `POST /practice/attempts` — `{ result_detail_id? , question_id?, selected_label }` → graded practice row
- `GET /practice/history` — recent practice attempts
- `GET /bookmarks` — bookmarked questions (+ options for practice)
- `POST /bookmarks` — `{ question_id, source_exam_attempt_id?, note? }`
- `DELETE /bookmarks/{id}`

---

## Cross-cutting (Phase 10 freeze)

- Rate limiting on auth, catalog, exam, payment, and webhook endpoints
- Sanctum routes require an **active** account (`403` if suspended)
- Pagination: `?page=1&per_page=15` → `meta.pagination`
- Never return correct answers during an active attempt
- Server time is authoritative for exam expiry
- Payment webhooks: gateway must be `manual|sslcommerz|bkash|nagad` + secret verification
- Security response headers applied globally (see `docs/SECURITY.md`)
