# PromoHub — Developer Setup Guide

Multi-vendor promotions web app · Laravel 13 · Breeze (Blade) · MySQL 8.0 · Tailwind

This guide gets a new laptop from zero to a running PromoHub in about 30–45 minutes.
**Every team member must complete it and tick the checklist at the end (Sprint 2 exit criterion).**

---

## 0. Required versions (everyone uses the same)

| Tool | Version | Check with |
|---|---|---|
| PHP | 8.4 (minimum 8.3 — Laravel 13 requirement) | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | current LTS | `node -v` / `npm -v` |
| MySQL | 8.0 | `mysql --version` |
| Git | latest | `git --version` |
| Editor | VS Code (latest) | — |
| DB viewer | MySQL Workbench | — |

> If you change a version for the team, update this table in the same PR.

---

## 1. Install the tools (Windows 11)

1. **Git** — install from git-scm.com, then in PowerShell:
   ```powershell
   git config --global user.name "Your Name"
   git config --global user.email "you@example.com"
   git config --global core.autocrlf true
   ```
2. **Laravel Herd** (free) — install from herd.laravel.com. It provides PHP, Composer and the `laravel` installer.
   In Herd → *PHP*, select **8.4** as the global version.
   Install **Node.js LTS** from nodejs.org if `node -v` doesn't work.
3. **MySQL Community Server 8.0** — install from dev.mysql.com.
   **Write down the root password you choose** — there is no default and it can't be recovered.
   Keep the default port **3306**. The Windows service is called **MySQL80**.
4. **MySQL Workbench** — install from dev.mysql.com/downloads/workbench (install the Visual C++ Redistributable first if asked).
5. **VS Code** — install from code.visualstudio.com.

Make MySQL start with Windows (PowerShell **as Administrator**):

```powershell
Set-Service MySQL80 -StartupType Automatic
Start-Service MySQL80
```

Close and reopen PowerShell, then verify everything:

```powershell
php -v; composer -V; node -v; npm -v; git --version; Get-Service MySQL80
```

If a command is "not recognized", restart the computer (PATH refresh) and try again.
If Composer downloads time out on a slow connection:

```powershell
composer config --global process-timeout 2000
```

---

## 2. VS Code extensions

The repo contains `.vscode/extensions.json`, so VS Code will prompt you to install these when you open the folder:

| Extension | Purpose |
|---|---|
| Laravel (official) | Blade, routes, views, config autocomplete |
| PHP Intelephense | PHP autocomplete & error detection |
| Tailwind CSS IntelliSense | Tailwind class suggestions |
| DotENV | `.env` highlighting |
| EditorConfig | Same indentation/line endings for everyone |
| GitLens *(optional)* | Git history inline |
| Antigravity / GitHub Copilot *(optional)* | AI assistant — the project ships Laravel Boost guidelines for both |

---

## 3. Get the project running

### 3.1 Clone

Clone **inside the Herd folder** so the site is served automatically:

```powershell
cd $HOME\Herd
git clone <REPO-URL> promohub
cd promohub
git checkout develop
code .
```

From here, use the VS Code terminal (**Ctrl + `**).

### 3.2 Install dependencies

```powershell
composer install
npm install
```

### 3.3 Environment file

```powershell
copy .env.example .env
php artisan key:generate
```

### 3.4 Create the database (MySQL Workbench)

1. Open Workbench → click **Local instance MySQL80** → enter your root password.
2. In the **Query 1** tab, paste and run with **Ctrl + Enter**:
   ```sql
   CREATE DATABASE promohub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Click the refresh icon in the **Schemas** panel — `promohub` appears.

> `utf8mb4` is required for Arabic text (EN/AR/FR localization).

### 3.5 Edit `.env`

```dotenv
APP_NAME=PromoHub
APP_URL=http://promohub.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=promohub
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

MAIL_MAILER=log
```

`MAIL_MAILER=log` means verification and password-reset emails are written to
`storage/logs/laravel.log` instead of being sent — open that file and copy the link.

### 3.6 Migrate, seed, build

```powershell
php artisan config:clear
php artisan migrate --seed
php artisan storage:link
npm run dev
```

Leave `npm run dev` running in its own terminal while you work.

### 3.7 Open the site

- Inside `~\Herd`: **http://promohub.test**
- Elsewhere: run `php artisan serve` in another terminal and open **http://127.0.0.1:8000**

---

## 4. Test accounts (from the seeders)

Available once the Sprint 2 role seeders are merged. Development only.

| Role | Email | Password |
|---|---|---|
| Admin | _to be filled by the seeder author_ | |
| Vendor | | |
| Client | | |
| Delivery Manager | | |

---

## 5. Daily workflow

```powershell
git checkout develop
git pull
composer install        # if composer.lock changed
npm install             # if package-lock.json changed
php artisan migrate     # if new migrations arrived
git checkout -b feature/PH-123-short-description
```

Before opening a Pull Request into `develop`:

```powershell
./vendor/bin/pint       # format PHP code
php artisan test        # all tests must pass
```

Branch naming: `feature/PH-<jira#>-desc`, `fix/PH-<jira#>-desc`, `docs/...`.
Never push directly to `main` or `develop`.

### Resetting your local database

```powershell
php artisan migrate:fresh --seed
```

⚠️ Deletes all local data. Never run against a shared or production database.

---

## 6. Team rules

- **Never commit `.env`** (it holds passwords). Commit changes to `.env.example` instead.
- Every new setting added to `.env` must also be added to `.env.example` with a dummy value.
- All user-facing text goes through `__()` — no hard-coded strings in Blade views.
- Don't edit a migration that is already merged into `develop`; create a new migration.
- Keep versions in section 0 identical across all laptops.
- Only Mohammad merges into `main`, at the end of each sprint, via a PR from `develop`.
---

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| Workbench: `Access denied for user 'root'@'localhost'` | Wrong password. Clear the saved one (right-click connection → Edit Connection → Clear) and retype; if forgotten, see "Reset the MySQL root password" below |
| Workbench: `Unable to connect to localhost:3306` | MySQL isn't running → `Start-Service MySQL80` (PowerShell as Administrator) |
| Workbench freezes ("Not Responding") when starting the server | Wait a minute; otherwise end it in Task Manager and use `Start-Service MySQL80` instead |
| `could not find driver` | `php -v` isn't Herd's PHP, or `pdo_mysql` is disabled in Herd |
| `SQLSTATE[HY000] [1045] Access denied` | Wrong `DB_USERNAME` / `DB_PASSWORD` in `.env` |
| `SQLSTATE[HY000] [2002]` connection refused | MySQL service not running |
| `Unknown database 'promohub'` | Step 3.4 not done |
| `No application encryption key` | `php artisan key:generate` |
| Page has no styling / `Vite manifest not found` | Run `npm run dev` (or `npm run build`) |
| Changes to `.env` not applied | `php artisan config:clear` |
| Uploaded images don't show | `php artisan storage:link` |
| `promohub.test` doesn't load | Project isn't inside `~\Herd`, or Herd isn't running — use `php artisan serve` |

### Reset the MySQL root password (PowerShell as Administrator)

```powershell
Stop-Service MySQL80
Set-Content -Path C:\mysql-init.txt -Value "ALTER USER 'root'@'localhost' IDENTIFIED BY 'YourNewPassword';"
& "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqld.exe" --defaults-file="C:\ProgramData\MySQL\MySQL Server 8.0\my.ini" --init-file=C:\mysql-init.txt --console
```

Wait for `ready for connections`, press **Ctrl + C**, then:

```powershell
Start-Service MySQL80
Remove-Item C:\mysql-init.txt
```

---

## 8. Setup checklist (each member adds their ✔ in their first PR)

| Member | Tools verified | `migrate --seed` OK | Logged in as all 4 roles | Language switch works |
|---|---|---|---|---|
| Mohammad Mazraani | ☐ | ☐ | ☐ | ☐ |
| Batoul Jradi | ☐ | ☐ | ☐ | ☐ |
| Batoul Krayem | ☐ | ☐ | ☐ | ☐ |
| Ghada Almasri | ☐ | ☐ | ☐ | ☐ |
| Rana Issa | ☐ | ☐ | ☐ | ☐ |

The last two columns become possible once Sprint 2 (roles, seeders, language switcher) is merged.

---

## Appendix — How the project was created (reference only, done once)

```powershell
cd $HOME\Herd
laravel new promohub          # starter kit: None · testing: Pest · DB: MySQL · Boost: yes (Herd, Antigravity/Copilot)
cd promohub
composer require laravel/breeze --dev
php artisan breeze:install blade    # Blade with Alpine · dark mode: no · Pest
npm install
npm run build
php artisan migrate
```