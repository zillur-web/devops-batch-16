# StudyAid — Local Docker + ngrok Run Guide (Step by Step)

Ei guide follow kore StudyAid-er backend (Laravel) ar frontend (Next.js) Docker-e chalaben, tarpor ngrok diye internet-e live korben.

> Docker file gulo kivabe banano hoyeche ar keno — seta [NGROK-IMPLEMENTATION.md](NGROK-IMPLEMENTATION.md)-e ache. Ei file shudhu **chalanor** jonno.

---

## Shortcut: `studyaid.ps1` script

Niche-er manual step gulo script diye ek command-e kora jay:

```powershell
# Prothombar PowerShell script chalanor permission (ekbar)
Set-ExecutionPolicy -Scope CurrentUser RemoteSigned

.\studyaid.ps1 setup     # ngrok token/domain jiggesh korbe; .env, .env.docker, APP_KEY, DB password auto
.\studyaid.ps1 up        # build + start, ready hole URL dekhabe
.\studyaid.ps1 seed      # prothombar DB seed
.\studyaid.ps1 live      # ngrok soho public
.\studyaid.ps1 help      # sob command
```

Onnano: `status`, `logs [service]`, `unlive`, `stop`, `down`, `rebuild [service]`, `migrate`, `artisan <args>`, `shell`, `backup`, `import <file.sql>`, `import-storage`, `domain <new-domain>`, `reset`.

---

## Ki ki live hobe

| URL path | Ki |
|---|---|
| `/` | Next.js student frontend |
| `/api/v1/...` | Laravel student API |
| `/admin/login` | Laravel admin panel |
| `/storage/...` | Upload kora image/file |

Sob ekta URL-e: `https://your-domain.ngrok-free.app`

---

## Step 0 — Prerequisites (ekbar-i korte hobe)

### 0.1 Docker Desktop

1. https://www.docker.com/products/docker-desktop download + install.
2. Install-er shomoy **Use WSL 2** tick rakhun.
3. Restart-er por Docker Desktop open korun, niche-bame **Engine running** (sobuj) asha porjonto wait.
4. Check:
   ```powershell
     docker --version
     docker compose version
   ```

### 0.2 ngrok account

1. https://dashboard.ngrok.com/signup — free account.
2. **Getting Started → Your Authtoken** → token copy kore rakhun.
3. **Domains → New Domain** (ba "Create static domain") → free domain pabe, jemon `studyaid-xyz.ngrok-free.app`. Copy kore rakhun.

### 0.3 XAMPP bondho

XAMPP Control Panel → **Apache** ar **MySQL** Stop. (Docker MySQL host-e expose hoy na, tobu port 8200 / resource-er jonno bondho rakha bhalo.)

### 0.4 Line ending

`backend/docker/entrypoint.sh` file Cursor-e khulun → niche-dan status bar-e `CRLF` thakle click kore `LF` korun → save.

---

## Step 1 — Config file

### 1.1 Root `.env`

Project root (`c:\xampp\htdocs\studyaid\.env`)-e:

```env
COMPOSE_PROJECT_NAME=studyaid
NGROK_AUTHTOKEN=paste_your_token_here
NGROK_DOMAIN=studyaid-xyz.ngrok-free.app
MYSQL_DATABASE=studyaid
MYSQL_USER=studyaid
MYSQL_PASSWORD=Strong_Pass_123
MYSQL_ROOT_PASSWORD=Root_Pass_456
NGINX_PORT=8200
```

> `NGROK_DOMAIN`-e `https://` likhben na.

### 1.2 Backend env

```powershell
cd c:\xampp\htdocs\studyaid
Copy-Item backend\.env.example backend\.env.docker
```

`backend/.env.docker` khule ei line gulo bodlan:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://studyaid-xyz.ngrok-free.app
FRONTEND_URL=https://studyaid-xyz.ngrok-free.app
LOG_CHANNEL=stderr
DB_HOST=mysql
DB_DATABASE=studyaid
DB_USERNAME=studyaid
DB_PASSWORD=Strong_Pass_123
SESSION_SECURE_COOKIE=true
```

> `DB_PASSWORD` ar root `.env`-er `MYSQL_PASSWORD` **hubohu same** hote hobe.

### 1.3 Config check

```powershell
docker compose config --quiet
```

Kono output na ashle sob thik.

---

## Step 2 — Prothom build ar run

```powershell
docker compose up -d --build
```

Prothombar 5-10 minute lagte pare (image download + composer + npm build).

Status dekhun:

```powershell
docker compose ps
```

Expected:

```
NAME                  STATUS
studyaid-mysql-1      Up (healthy)
studyaid-backend-1    Up
studyaid-queue-1      Up
studyaid-frontend-1   Up
studyaid-nginx-1      Up
```

Kono container `Restarting` / `Exited` hole: `docker compose logs <service-name>`.

---

## Step 3 — APP_KEY ar database

### 3.1 APP_KEY

```powershell
docker compose exec backend php artisan key:generate --show
```

Output (`base64:xxxx...`) copy → `backend/.env.docker`-e `APP_KEY=base64:xxxx...` → save. Tarpor:

```powershell
docker compose up -d --force-recreate backend queue
```

### 3.2 Seed (notun DB hole)

```powershell
docker compose exec backend php artisan db:seed --force
```

### 3.3 Ba XAMPP-er existing data ana (optional)

XAMPP MySQL **temporarily start** kore:

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root studyaid > studyaid.sql
Get-Content studyaid.sql | docker compose exec -T mysql mysql -ustudyaid -pStrong_Pass_123 studyaid
```

Upload kora file:

```powershell
docker compose cp backend/storage/app/public/. backend:/var/www/storage/app/public/
docker compose exec backend chown -R www-data:www-data storage
```

Tarpor XAMPP MySQL abar Stop.

---

## Step 4 — Local test (ngrok-er age)

Browser-e:

| URL | Expected |
|---|---|
| http://localhost:8200/up | "Application up" / 200 |
| http://localhost:8200 | Next.js home page |
| http://localhost:8200/admin/login | Admin login page |

> Local `http`-e admin login cookie `Secure` howay **kaj na-o korte pare** — eta normal. Admin login ngrok (HTTPS) URL-e test korun.

Student register/login korun → dashboard ashle API kaj korche.

---

## Step 5 — ngrok diye live

```powershell
docker compose --profile public up -d
docker compose logs ngrok
```

Log-e `started tunnel ... url=https://studyaid-xyz.ngrok-free.app` dekhle live.

Ekhon:

1. Browser-e `https://studyaid-xyz.ngrok-free.app` khulun.
2. Prothombar ngrok warning page → **Visit Site**.
3. Student login, admin login (`/admin/login`), image upload test korun.
4. Mobile data diye phone theke khule check korun.
5. Live request dekhte: http://localhost:4040

---

## Step 6 — Final checklist

- [ ] Home page HTTPS-e load hoy
- [ ] DevTools Console-e **Mixed Content** error nei
- [ ] Student register + login + dashboard
- [ ] Admin login, redirect loop / 419 nei
- [ ] Question image upload, image dekha jay
- [ ] Excel import → `docker compose logs queue`-e job processed
- [ ] `docker compose restart` er por data thake

---

## Daily use

```powershell
# Shuru (local only)
docker compose up -d

# Shuru + live
docker compose --profile public up -d

# Shudhu ngrok bondho (app chalu thakbe)
docker compose stop ngrok

# Sob bondho (data thakbe)
docker compose --profile public down

# Code bodlanor por
docker compose up -d --build backend queue   # backend code
docker compose up -d --build frontend        # frontend code

# Notun migration
docker compose exec backend php artisan migrate --force

# .env.docker bodlanor por
docker compose up -d --force-recreate backend queue
```

### Logs

```powershell
docker compose logs -f backend
docker compose logs -f frontend
docker compose logs -f nginx
docker compose logs -f queue
docker compose logs -f ngrok
```

### Container-e dhuka

```powershell
docker compose exec backend sh
docker compose exec backend php artisan tinker
docker compose exec mysql mysql -ustudyaid -p studyaid
```

### Backup

```powershell
docker compose exec -T mysql mysqldump -ustudyaid -pStrong_Pass_123 studyaid > backup-$(Get-Date -Format yyyyMMdd).sql
```

### Sob muche notun kore shuru (⚠ DB data jabe)

```powershell
docker compose --profile public down -v
docker compose up -d --build
```

---

## Troubleshooting (quick)

| Dekhchen | Korun |
|---|---|
| `backend` Restarting, log-e `\r` / `not found` | `entrypoint.sh` LF kore `docker compose up -d --build backend` |
| `SQLSTATE[HY000] [2002]` | `DB_HOST=mysql` ache kina; `docker compose ps`-e mysql healthy kina |
| `Access denied for user 'studyaid'` | Duto `.env`-er password mil korun → `docker compose down -v` → abar up |
| Admin login-e 419 / loop | ngrok HTTPS URL use korchen kina; `trustProxies` add ache kina |
| Mixed Content | `APP_URL` `https://` diye; `--force-recreate backend` |
| 502 Bad Gateway | `docker compose logs backend frontend` |
| `bind: An attempt was made to access a socket in a way forbidden` | Windows port reserve kore rekheche. `netsh int ipv4 show excludedportrange protocol=tcp` dekhe range-er baire port `.env`-e `NGINX_PORT`-e din |
| Port 8200 busy | Root `.env`-e `NGINX_PORT=8300` → up |
| Frontend API bhul URL-e jacche | `docker compose build --no-cache frontend` → up |
| ngrok `ERR_NGROK_4018` | Authtoken bhul |
| ngrok `ERR_NGROK_334` | Onno jaygay ngrok chalu, seta bondho korun |
| `.env.docker` bodlalam, kichu hoy na | `docker compose up -d --force-recreate backend queue` |

Detail troubleshooting: [NGROK-IMPLEMENTATION.md → Phase 10](NGROK-IMPLEMENTATION.md#phase-10--troubleshooting)

---

## Mone rakhun

- ngrok free = demo/testing. Bandwidth/request limit ache, PC bondho hole site-o bondho.
- Payment gateway (SSLCommerz/bKash/Nagad) sandbox callback URL: `https://<domain>/api/v1/...`
- Live shesh hole `docker compose stop ngrok`.
