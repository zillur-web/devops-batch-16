# StudyAid — Security Notes (Phase 10 freeze)

## Auth

- Students: Sanctum personal access tokens (`Authorization: Bearer …`).
- Admins: session cookie + CSRF + Spatie permissions.
- Inactive accounts cannot log in; API middleware `active` revokes token and returns 403.
- API is **not** Sanctum-stateful (cookie SPA mode off) so Next.js Bearer calls do not require CSRF cookies.

## Exam integrity

- Timers, grading, and snapshots are **server-authoritative**.
- Correct answers are never returned while an attempt is `active`.
- Practice attempts never mutate `exam_results` / `result_details`.

## Payments

- Client payment status is **never trusted**.
- Access is granted only after gateway `verify` / signed webhook success.
- Manual confirm requires auth + ownership + `gateway=manual`.
- Webhook path is constrained to `manual|sslcommerz|bkash|nagad`; secrets via `config/payments.php`.

## Proctoring

- Browser signals are best-effort; policies use grace periods.
- No media upload in Phase 6–10; camera preview is local-only.

## Transport / headers

- `SecurityHeaders` middleware sets `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and `Cache-Control: no-store` on API responses.
- CORS origins limited to `FRONTEND_URL` (+ local Next defaults).

## Rate limits (selected)

| Area | Limit |
|------|--------|
| Register | 10/min |
| Login | 20/min |
| Public catalog | 120/min |
| Exam start/submit | 10/min |
| Answer save | 120/min |
| Payment webhook | 30/min |
| Purchase / confirm | 10–20/min |

## Production checklist

1. `APP_DEBUG=false`, strong `APP_KEY`
2. HTTPS only; set `SESSION_SECURE_COOKIE=true`
3. Real payment gateway credentials + rotate webhook secrets
4. Restrict admin IP / VPN if possible
5. Backups for MariaDB; never commit `.env`
