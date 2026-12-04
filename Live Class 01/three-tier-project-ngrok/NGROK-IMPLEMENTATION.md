# StudyAid — Docker + ngrok Implementation Plan (Detailed)

Ei document-e StudyAid-er backend (Laravel 11) ar frontend (Next.js 16) Docker-e chalano ebong ngrok diye public kora-r **full implementation plan** ache: ki file banate hobe, keno, kon code bodlate hobe, ar protiti phase-er por ki verify korben.

Chalanor step-by-step guide: [RUN-LOCAL-DOCKER-NGROK.md](RUN-LOCAL-DOCKER-NGROK.md)

---

## 0. Current project analysis (code dekhe paowa tottho)

| Bishoy | Ki ache | Docker/ngrok-e prova |
|---|---|---|
| Backend | Laravel 11, PHP ^8.2, Sanctum, spatie/permission, maatwebsite/excel | PHP extension `pdo_mysql`, `zip`, `gd`, `bcmath`, `intl` lagbe |
| Student API | `routes/api.php` → `/api/v1/*`, **Bearer token** auth | Cookie/CSRF lagbe na, same-origin-e easy |
| Admin panel | `routes/admin.php` → `/admin/*`, `web` middleware (session + CSRF), Blade | Session cookie `Secure` hote hobe, `trustProxies` lagbe, nahole login loop / 419 error |
| Root `/` | `routes/web.php` → `/admin/login`-e redirect | Frontend `/` nibe, tai eta ar dorkar nei (nginx frontend-e pathabe) |
| Health | `/up` | Docker healthcheck-e use kora jabe |
| Session/Cache/Queue | sob `database` driver | Alada Redis lagbe na; `queue:work` container lagbe |
| File upload | `QuestionService`, `QuestionImage` → `Storage` | `storage/app/public` persistent volume + `/storage` URL serve |
| Backend assets | `public/js` already ache, Vite build script ache | Build lagle Dockerfile-e node stage; na lagle skip |
| `public/storage` | Host-e symlink | Docker build context theke bad, nginx alias diye serve |
| Frontend API client | `src/lib/api.ts`, `NEXT_PUBLIC_API_URL`, token `localStorage`-e | Shob call browser theke → relative `/api/v1` kaj korbe |
| Frontend config | `cacheComponents`, `partialPrefetching` | `output: "standalone"` add korte hobe |

---

## 1. Target architecture

```
                    ┌──────────────────────── Docker network: studyaid ───────────────────────┐
Browser ──HTTPS──▶ ngrok cloud ──▶ ngrok (container) ──▶ nginx:80 (host 8200)                │
                                                        │                                    │
                                                        ├─ /api/*, /admin/*, /sanctum/*, /up ─▶ backend:9000 (php-fpm)
                                                        ├─ /storage/*  ─▶ storage volume (static)
                                                        ├─ /js/*, /favicon.ico (Laravel public) ─▶ static
                                                        └─ /*  ─▶ frontend:3000 (Next.js)
                                                                                             │
                                  backend ─┬─▶ mysql:3306 (volume: mysql_data)               │
                                  queue  ──┘                                                 │
                    └─────────────────────────────────────────────────────────────────────────┘
```

**Keno ekta domain-e sob?**
1. ngrok free plan-e 1 ta static domain.
2. Same origin → CORS, preflight, cookie SameSite jhamela nei.
3. Frontend-e API URL relative (`/api/v1`) → ngrok domain bodlaleo frontend rebuild lagbe na.

### Services

| Service | Image | Port (internal) | Host port | Kaj |
|---|---|---|---|---|
| `mysql` | `mysql:8.0` | 3306 | — (expose na) | Database |
| `backend` | custom (php-fpm) | 9000 | — | Laravel API + admin |
| `queue` | backend image | — | — | `queue:work` |
| `scheduler` (optional) | backend image | — | — | `schedule:work` |
| `frontend` | custom (node) | 3000 | — | Next.js |
| `nginx` | `nginx:1.27-alpine` | 80 | **8200** | Reverse proxy |
| `ngrok` | `ngrok/ngrok` | 4040 | 4040 | Public tunnel + inspector |

---

## 2. File checklist

| # | File | Notun / Bodlano | Phase |
|---|---|---|---|
| 1 | `.env` (root) | Notun | 1 |
| 2 | `.gitignore` (root) | Bodlano | 1 |
| 3 | `backend/.env.docker` | Notun | 1 |
| 4 | `backend/Dockerfile` | Notun | 2 |
| 5 | `backend/docker/entrypoint.sh` | Notun | 2 |
| 6 | `backend/docker/php.ini` | Notun | 2 |
| 7 | `backend/.dockerignore` | Notun | 2 |
| 8 | `backend/bootstrap/app.php` | Bodlano (trustProxies) | 2 |
| 9 | `frontend/Dockerfile` | Notun | 3 |
| 10 | `frontend/.dockerignore` | Notun | 3 |
| 11 | `frontend/next.config.ts` | Bodlano (standalone) | 3 |
| 12 | `frontend/src/lib/api.ts` | Bodlano (ngrok header) | 3 |
| 13 | `docker/nginx/default.conf` | Notun | 4 |
| 14 | `docker-compose.yml` | Notun | 5 |
| 15 | `.gitattributes` (root) | Notun (`*.sh` LF) | 2 |

---

## Phase 1 — Environment & secrets

### 1.1 Root `.env` (docker compose eta auto-read kore)

```env
COMPOSE_PROJECT_NAME=studyaid

# ngrok
NGROK_AUTHTOKEN=your_ngrok_authtoken
NGROK_DOMAIN=your-domain.ngrok-free.app

# MySQL
MYSQL_DATABASE=studyaid
MYSQL_USER=studyaid
MYSQL_PASSWORD=change_me_strong
MYSQL_ROOT_PASSWORD=change_me_root

# Host port
NGINX_PORT=8200
```

### 1.2 Root `.gitignore`-e add

```
.env
backend/.env.docker
```

### 1.3 `backend/.env.docker`

`backend/.env.example` copy kore ei value gulo bodlan:

```env
APP_NAME=StudyAid
APP_ENV=production
APP_KEY=                      # Phase 6-e generate
APP_DEBUG=false
APP_URL=https://your-domain.ngrok-free.app
FRONTEND_URL=https://your-domain.ngrok-free.app

LOG_CHANNEL=stderr            # docker logs-e dekha jabe
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=mysql                 # service name, 127.0.0.1 na
DB_PORT=3306
DB_DATABASE=studyaid
DB_USERNAME=studyaid
DB_PASSWORD=change_me_strong  # root .env-er MYSQL_PASSWORD-er sathe mil

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true    # admin login HTTPS-e
SESSION_DOMAIN=null
SANCTUM_STATEFUL_DOMAINS=     # Bearer token, tai faka

QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

> **Note:** `env_file`-e quote/space-er niyom alada. Value-te space thakle `"..."` din, `${APP_NAME}` type interpolation docker env_file-e kaj kore na — literal value likhun.

**Verify:** `docker compose config` chalale error chara full config dekhabe.

---

## Phase 2 — Backend image

### 2.1 `backend/Dockerfile`

```dockerfile
# ---------- Stage 1: composer dependencies ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
      --no-dev --no-scripts --no-autoloader \
      --prefer-dist --no-interaction --ignore-platform-reqs

# ---------- Stage 2: runtime ----------
FROM php:8.2-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libonig-dev libicu-dev unzip default-mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip gd bcmath mbstring intl opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-studyaid.ini

WORKDIR /var/www
COPY --from=vendor /app/vendor ./vendor
COPY . .

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000
ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
```

**Keno multi-stage?** Composer cache layer alada thake → shudhu code bodlale `composer install` abar chalbe na, build fast.

> `package:discover` build-e `.env` chara chalate somossa hole line-ta bad diye entrypoint-e niye jan.

### 2.2 `backend/docker/php.ini`

```ini
memory_limit = 256M
upload_max_filesize = 20M
post_max_size = 25M
max_execution_time = 120
expose_php = Off

opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
```

> `validate_timestamps = 0` mane code bodlale container restart/rebuild lagbe. Dev-e live edit chaile `1` korun.

### 2.3 `backend/docker/entrypoint.sh`

```sh
#!/bin/sh
set -e

cd /var/www

# storage volume prothombar faka thake — folder structure banao
mkdir -p storage/app/public \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# shudhu main backend container migrate/cache korbe, queue/scheduler na
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    echo "Waiting for database..."
    until php artisan db:show > /dev/null 2>&1; do
        sleep 2
    done

    php artisan migrate --force
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
```

**Important:** file-ta **LF** line ending-e thakte hobe. Root-e `.gitattributes`:

```
*.sh text eol=lf
```

Ar VS Code/Cursor-e niche-dan corner theke `CRLF` → `LF` kore save korun.

### 2.4 `backend/.dockerignore`

```
.git
vendor
node_modules
.env
.env.*
!.env.example
public/storage
storage/logs/*
storage/framework/cache/*
storage/framework/sessions/*
storage/framework/views/*
storage/app/public/*
bootstrap/cache/*.php
.phpunit.result.cache
tests
```

`public/storage` host-er symlink — container-e bhanga link hoye jabe, tai bad.

### 2.5 `backend/bootstrap/app.php` — trust proxies

`->withMiddleware(...)` block-er bhetore add korun:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->trustProxies(at: '*');

    $middleware->alias([
        // ...existing aliases
    ]);
    // ...
})
```

**Keno?** ngrok → nginx → php-fpm chain-e Laravel request-ke `http` mone kore. Fole:
- `url()`, `route()`, `asset()` `http://` link banabe → mixed content block.
- `SESSION_SECURE_COOKIE=true` thakle cookie set hobe na → admin login loop / 419.

`trustProxies` + nginx-er `X-Forwarded-Proto: https` mile ei somossa thik hoy.

### 2.6 `config/cors.php`

Ekhon `allowed_origins` `array_filter([...])` diye ache, `supports_credentials => true`. Same-origin-e CORS trigger-i hobe na, tai bodlanor dorkar nei. Shudhu nishchit korun list-e `env('FRONTEND_URL')` ache, jate pore frontend alada domain-e gele kaj kore.

**Phase 2 verify:**
```powershell
docker build -t studyaid-backend ./backend
docker run --rm studyaid-backend php -m      # pdo_mysql, gd, zip, intl list-e ache kina
docker run --rm studyaid-backend php artisan --version
```

---

## Phase 3 — Frontend image

### 3.1 `frontend/next.config.ts`

```ts
import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "standalone",
  cacheComponents: true,
  partialPrefetching: true,
};

export default nextConfig;
```

`standalone` output-e shudhu dorkari `node_modules` copy hoy → image ~1GB theke ~150-200MB.

### 3.2 `frontend/src/lib/api.ts`

```ts
const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api/v1";

export const api = axios.create({
  baseURL: API_URL,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
    "ngrok-skip-browser-warning": "true",
  },
});
```

- Docker build-e `NEXT_PUBLIC_API_URL=/api/v1` dewa hobe → browser same origin-e call korbe.
- Local `npm run dev`-e `.env.local`-er value-i thakbe, kichu bhangbe na.
- Token `localStorage` theke ashe ar `typeof window` check ache → shob API call client-side. Server component theke API call **nei**, tai relative URL safe.

> Future-e jodi server component / route handler theke API call add koren, tokhon `API_INTERNAL_URL=http://nginx/api/v1` env add kore server-side-e seta use korte hobe (server-e relative URL resolve hoy na).

### 3.3 `frontend/Dockerfile`

```dockerfile
# ---------- deps ----------
FROM node:20-alpine AS deps
WORKDIR /app
RUN apk add --no-cache libc6-compat
COPY package.json package-lock.json ./
RUN npm ci

# ---------- build ----------
FROM node:20-alpine AS builder
WORKDIR /app
ARG NEXT_PUBLIC_API_URL=/api/v1
ENV NEXT_PUBLIC_API_URL=$NEXT_PUBLIC_API_URL
ENV NEXT_TELEMETRY_DISABLED=1
COPY --from=deps /app/node_modules ./node_modules
COPY . .
RUN npm run build

# ---------- runtime ----------
FROM node:20-alpine AS runner
WORKDIR /app
ENV NODE_ENV=production
ENV NEXT_TELEMETRY_DISABLED=1
ENV PORT=3000
ENV HOSTNAME=0.0.0.0

RUN addgroup -S nodejs && adduser -S nextjs -G nodejs

COPY --from=builder /app/public ./public
COPY --from=builder --chown=nextjs:nodejs /app/.next/standalone ./
COPY --from=builder --chown=nextjs:nodejs /app/.next/static ./.next/static

USER nextjs
EXPOSE 3000
CMD ["node", "server.js"]
```

### 3.4 `frontend/.dockerignore`

```
.git
node_modules
.next
.env.local
.env*.local
npm-debug.log*
```

> `frontend/.git` alada repo hisebe ache — eta build context-e jabe na, kono effect nei.

**Phase 3 verify:**
```powershell
docker build -t studyaid-frontend ./frontend
docker run --rm -p 3000:3000 studyaid-frontend
# http://localhost:3000 khulun (API kaj korbe na ekhono, page load hoy kina dekhun)
```

---

## Phase 4 — Nginx reverse proxy

### 4.1 `docker/nginx/default.conf`

```nginx
upstream frontend_upstream { server frontend:3000; }

# ngrok X-Forwarded-Proto: https pathay; local-e header nei -> http
map $http_x_forwarded_proto $fwd_proto {
    default $http_x_forwarded_proto;
    ""      $scheme;
}
map $fwd_proto $fwd_https {
    https   on;
    default off;
}

server {
    listen 80;
    server_name _;

    client_max_body_size 25M;
    root /var/www/public;

    gzip on;
    gzip_types text/plain text/css application/json application/javascript image/svg+xml;

    # ---- Laravel: API, admin panel, sanctum, health ----
    location ~ ^/(api|admin|sanctum|up)(/|$) {
        try_files /nonexistent /index.php?$query_string;
    }

    # ---- Laravel static assets (admin panel-er js/css) ----
    location ^~ /js/ {
        try_files $uri =404;
        expires 7d;
        access_log off;
    }

    # ---- Uploaded files (storage/app/public) ----
    location ^~ /storage/ {
        alias /var/www/storage/app/public/;
        expires 7d;
        access_log off;
    }

    # ---- PHP-FPM ----
    location = /index.php {
        include fastcgi_params;
        fastcgi_pass backend:9000;
        fastcgi_param SCRIPT_FILENAME /var/www/public/index.php;
        fastcgi_param DOCUMENT_ROOT /var/www/public;
        fastcgi_param HTTPS $fwd_https;
        fastcgi_param HTTP_X_FORWARDED_PROTO $fwd_proto;
        fastcgi_read_timeout 120;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
    }

    # ---- Baki sob Next.js ----
    location / {
        proxy_pass http://frontend_upstream;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $fwd_proto;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_read_timeout 60s;
    }
}
```

**Routing table:**

| Request | Jabe | Keno |
|---|---|---|
| `/api/v1/...` | backend | Student API |
| `/admin/...` | backend | Blade admin panel |
| `/sanctum/...` | backend | Sanctum route (thakle) |
| `/up` | backend | Health check |
| `/js/...` | nginx static | Laravel `public/js` |
| `/storage/...` | nginx static | Uploaded question image |
| `/`, `/login`, `/dashboard`, `/_next/...` | frontend | Next.js page + asset |

> **Frontend-e `/admin` route thakle conflict hobe.** Thakle Laravel admin-er prefix bodlan (jemon `/panel`) ba nginx-e regex-e `admin` bad din.

> `/favicon.ico` ar `/robots.txt` Next.js-er `public/` theke ashbe. Laravel-er ta lagle alada `location =` din.

---

## Phase 5 — docker-compose.yml

```yaml
name: studyaid

x-backend-common: &backend-common
  build:
    context: ./backend
  image: studyaid-backend:latest
  restart: unless-stopped
  env_file: ./backend/.env.docker
  volumes:
    - backend_storage:/var/www/storage
  networks: [studyaid]

services:
  mysql:
    image: mysql:8.0
    restart: unless-stopped
    command: --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
    environment:
      MYSQL_DATABASE: ${MYSQL_DATABASE}
      MYSQL_USER: ${MYSQL_USER}
      MYSQL_PASSWORD: ${MYSQL_PASSWORD}
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
    volumes:
      - mysql_data:/var/lib/mysql
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "127.0.0.1", "-uroot", "-p${MYSQL_ROOT_PASSWORD}"]
      interval: 5s
      timeout: 5s
      retries: 30
    networks: [studyaid]

  backend:
    <<: *backend-common
    environment:
      CONTAINER_ROLE: app
    depends_on:
      mysql:
        condition: service_healthy

  queue:
    <<: *backend-common
    environment:
      CONTAINER_ROLE: queue
    command: ["php", "artisan", "queue:work", "--sleep=3", "--tries=3", "--max-time=3600"]
    depends_on:
      - backend

  # scheduler:            # routes/console.php-e schedule thakle uncomment
  #   <<: *backend-common
  #   environment:
  #     CONTAINER_ROLE: scheduler
  #   command: ["php", "artisan", "schedule:work"]
  #   depends_on: [backend]

  frontend:
    build:
      context: ./frontend
      args:
        NEXT_PUBLIC_API_URL: /api/v1
    image: studyaid-frontend:latest
    restart: unless-stopped
    networks: [studyaid]

  nginx:
    image: nginx:1.27-alpine
    restart: unless-stopped
    ports:
      - "${NGINX_PORT:-8200}:80"
    volumes:
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
      - ./backend/public:/var/www/public:ro
      - backend_storage:/var/www/storage:ro
    depends_on:
      - backend
      - frontend
    networks: [studyaid]

  ngrok:
    image: ngrok/ngrok:latest
    restart: unless-stopped
    command: ["http", "nginx:80", "--url=https://${NGROK_DOMAIN}", "--log=stdout"]
    environment:
      NGROK_AUTHTOKEN: ${NGROK_AUTHTOKEN}
    ports:
      - "4040:4040"
    depends_on:
      - nginx
    networks: [studyaid]
    profiles: ["public"]     # shudhu `--profile public` dile chalbe

volumes:
  mysql_data:
  backend_storage:

networks:
  studyaid:
```

**Design decision:**
- `x-backend-common` anchor → backend, queue, scheduler ek image, ek config.
- `CONTAINER_ROLE` → migrate shudhu ekbar (backend-e) chalbe, queue container-e na.
- nginx `./backend/public` **host bind mount** read-only → named volume-er moto stale hoy na.
- `ngrok` `profiles: ["public"]` → local test-e tunnel off thake, live korar shomoy `--profile public`.
- MySQL host-e port expose kora hoyni → XAMPP MySQL-er sathe conflict nei, bahire theke DB access nei. DB GUI lagle temporarily `ports: ["3307:3306"]` din.

---

## Phase 6 — First run & data

```powershell
docker compose up -d --build
docker compose exec backend php artisan key:generate --show
```

Output key (`base64:...`) copy kore `backend/.env.docker`-e `APP_KEY=` boshan, tarpor:

```powershell
docker compose up -d --force-recreate backend queue
docker compose exec backend php artisan db:seed --force
docker compose exec backend php artisan storage:link
```

### Existing XAMPP data migrate (optional)

```powershell
# XAMPP MySQL chalu rekhe dump nin
C:\xampp\mysql\bin\mysqldump.exe -u root studyaid > studyaid.sql

# Docker MySQL-e import
Get-Content studyaid.sql | docker compose exec -T mysql mysql -ustudyaid -pchange_me_strong studyaid
```

Uploaded file thakle:

```powershell
docker compose cp backend/storage/app/public/. backend:/var/www/storage/app/public/
docker compose exec backend chown -R www-data:www-data storage
```

---

## Phase 7 — ngrok live

1. https://dashboard.ngrok.com → **Your Authtoken** copy → root `.env`-e `NGROK_AUTHTOKEN`.
2. **Domains** → free static domain claim → `NGROK_DOMAIN`.
3. `backend/.env.docker`-e `APP_URL` ar `FRONTEND_URL` oi domain diye update.
4. Chalan:
   ```powershell
   docker compose --profile public up -d
   docker compose exec backend php artisan config:cache
   ```
5. http://localhost:4040 → inspector-e live request dekhun.

### Optional: basic auth diye protect

Demo private rakhte `ngrok` command-e add:

```yaml
command: ["http", "nginx:80", "--url=https://${NGROK_DOMAIN}", "--basic-auth=demo:strongpass123", "--log=stdout"]
```

### Optional: ngrok container chara (host theke)

```powershell
ngrok config add-authtoken <token>
ngrok http 8200 --url=https://your-domain.ngrok-free.app
```

---

## Phase 8 — Verification checklist

| # | Test | Expected |
|---|---|---|
| 1 | `docker compose ps` | Sob `running`, mysql `healthy` |
| 2 | `http://localhost:8200/up` | 200 |
| 3 | `http://localhost:8200/` | Next.js home |
| 4 | `http://localhost:8200/api/v1/<public-endpoint>` | JSON |
| 5 | `http://localhost:8200/admin/login` | Blade login page, CSS/JS load |
| 6 | `https://<domain>/` | Same, HTTPS, mixed-content warning nei (DevTools console) |
| 7 | Student register/login | Token `localStorage`-e, dashboard load |
| 8 | Admin login (ngrok URL) | Redirect loop / 419 nei |
| 9 | Question image upload (admin) | `/storage/...` URL-e image dekha jay |
| 10 | Excel import | Queue job process hoy (`docker compose logs queue`) |
| 11 | Container restart (`docker compose restart`) | Data/upload thake |
| 12 | Mobile data diye ngrok URL | Bahire theke access hoy |

---

## Phase 9 — Security checklist

- [ ] `APP_DEBUG=false`
- [ ] Root `.env` ar `backend/.env.docker` git-e nei (`git status` check)
- [ ] Strong `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD`
- [ ] Default/seeded admin password bodlano
- [ ] MySQL host-e expose nei
- [ ] `PAYMENT_MANUAL_WEBHOOK_SECRET` default value (`studyaid-manual-secret`) bodlano
- [ ] Demo private hole ngrok `--basic-auth`
- [ ] Demo shesh hole `docker compose stop ngrok`
- [ ] ngrok authtoken leak hole dashboard theke reset

---

## Phase 10 — Troubleshooting

| Somossa | Karon | Somadhan |
|---|---|---|
| `entrypoint.sh: not found` / `\r` error | CRLF line ending | File LF-e save, `.gitattributes`, rebuild |
| `SQLSTATE[HY000] [2002]` | DB_HOST bhul ba mysql ready na | `DB_HOST=mysql`, healthcheck wait |
| Access denied for user | `.env` ar `.env.docker` password mile na | Duto mil korun; prothom run-er por bodlale `docker compose down -v` |
| Admin login loop / 419 | Secure cookie + proxy | `trustProxies(at: '*')`, `SESSION_SECURE_COOKIE=true`, `config:cache` |
| Mixed content | Laravel http URL banacche | Same (trustProxies + `APP_URL` https) |
| `/api` 404 (Next.js page) | nginx regex match hoyni | `docker compose exec nginx nginx -T` diye config check |
| 502 Bad Gateway | backend/frontend down | `docker compose logs backend frontend` |
| 413 Request Entity Too Large | upload boro | `client_max_body_size` + `php.ini` barano |
| Image 404 | storage volume-e file nei | Upload path check, `docker compose exec backend ls storage/app/public` |
| Frontend puran API URL | `NEXT_PUBLIC_*` build-time | `docker compose build --no-cache frontend` |
| `.env` bodlalam, effect nei | config cached | `php artisan config:clear && config:cache` ba recreate |
| Port 8200 in use | Onno app | Root `.env`-e `NGINX_PORT=8300` |
| `ERR_NGROK_334` / domain already online | Onno jaygay ngrok chalu | Onno agent bondho korun |
| `ERR_NGROK_4018` | Authtoken nei/bhul | `NGROK_AUTHTOKEN` check |
| Docker build slow (Windows) | Project `C:\xampp`-e, WSL file system-e na | Optional: project WSL (`\\wsl$\...`) e move |

---

## Phase 11 — Pore ja kora jete pare

- Dev mode compose (`docker-compose.dev.yml`): code bind mount + `npm run dev` + opcache validate on.
- Redis add kore session/cache/queue Redis-e.
- GitHub Actions / CI-te image build.
- VPS-e same compose + Caddy/Let's Encrypt diye real domain (ngrok bad).
