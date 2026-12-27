# Local installation and upgrade

## Requirements

Use Apache 2.4 with PHP 8.2 or later, PDO MySQL, mysqlnd and mbstring. Use MariaDB 10.6+ or MySQL 8.0.16+ with InnoDB and utf8mb4. Check the actual database version with `SELECT VERSION();` since XAMPP bundles vary. Tested versions are listed in Test_Report.md. Composer and a JavaScript build step are unnecessary.

1. Extract the ZIP. Copy the enclosed muhendislik_platform directory to `C:\xampp\htdocs\muhendislik_platform`. Keep the parent documentation and any backups outside htdocs.
2. Start **Apache** and **MySQL** in XAMPP Control Panel. In Apache's directory configuration for htdocs, allow the shipped .htaccess rules. On a private development machine use `AllowOverride All` and restart Apache. Confirm PHP is enabled and forwards Authorization. In PowerShell run `C:\xampp\php\php.exe -m` to check pdo_mysql and mbstring.
3. In phpMyAdmin's SQL tab or a local SQL administrator session create one database and a dedicated local account. Replace the password placeholder with a unique random value before executing. This example creates the disposable demonstration database. For an empty installation choose a different name in all commands and skip the seed.

```sql
CREATE DATABASE unibridge_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ub_local'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_YOUR_GENERATED_PASSWORD';
GRANT ALL PRIVILEGES ON unibridge_demo.* TO 'ub_local'@'127.0.0.1';
```

4. In PowerShell run the following commands. Enable display of file extensions in Explorer to avoid creating .env.txt.

```powershell
Set-Location C:\xampp\htdocs\muhendislik_platform\backend
Copy-Item .env.example .env
notepad.exe .env
```

Set DB_HOST=127.0.0.1, DB_PORT=3306 (or your actual port), DB_NAME=unibridge_demo, DB_USER=ub_local and DB_PASS to the password you generated. Leave APP_ALLOWED_ORIGIN empty and APP_ENV=local. Save. Process environment values override this file.

5. Apply the schema. The second run should show each of the four migrations already applied.

```powershell
C:\xampp\php\php.exe cli\migrate.php
C:\xampp\php\php.exe cli\migrate.php
C:\xampp\php\php.exe cli\preflight.php
```

6. For the hackathon, follow [Demo.md](Demo.md) to generate all six demo accounts, including its administrator. For a clean installation use [Admin.md](Admin.md) to create your first administrator.
7. Open http://localhost/muhendislik_platform/frontend/ and sign in. The dashboard shows the signed-in user's work. Sign out, verify the dashboard requires login and sign in again. For a clean installation create a university, faculty and department before registering a student and requesting academic review.
8. The API address is derived from the URL of frontend/js/api.js. The default API root is http://localhost/muhendislik_platform/backend/api/. Keep frontend and backend as siblings. If Apache listens on another port, include it on both URLs. Opening HTML through file:// loses the API connection. For separate hosts, configure API_URL in api.js and set APP_ALLOWED_ORIGIN to the exact frontend origin including scheme and any non-default port.

## Upgrade a copy

Back up both code and database first. Use [Deployment.md](Deployment.md) to restore a copy. Keep your existing .env and change its DB_NAME to that copy. For an existing database run preflight before migration and resolve unexpected warnings. Run migrate twice and compare row counts and sample records before replacing an installation. All four earlier migration files and database.sql retain their Phase 5 bytes. Never import database.sql over existing data. For a fresh DB the CLI installs only the schema portion of that file. On a partial schema or migration checksum mismatch, stop and inspect the backup and migration history.

## Troubleshooting

| Symptom | Check |
|---|---|
| Apache or database won't start | Read the service log and check occupied ports. Match DB_PORT to the database service. |
| Database login fails | Check credentials, account host, process environment overrides, and DB name. |
| API shows a 500 error | Check Apache/PHP logs, PHP extensions and applied migrations. Avoid displaying errors publicly. |
| Authentication lost | Check bearer header forwarding. A new login replaces an older session for that account. Session storage is tab-scoped. |
| Access denied to mentorship | Both the individual profile and the technical department must be approved. |
| Too many requests | Respect Retry-After. Authentication uses 15-minute windows. Use a separate disposable test DB for automated reruns. |
| Styles or scripts appear stale | Refresh without cache after deploying the complete frontend and backend. |
