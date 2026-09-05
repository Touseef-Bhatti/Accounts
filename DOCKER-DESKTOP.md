# Docker Desktop setup

This is a PHP 8.2/Apache application with MySQL 8, Composer dependencies for PDF generation and SMTP, MailHog for local email, and phpMyAdmin for database administration. No Redis, Node service, or worker is required by this project.

Use the standalone `compose.desktop.yml` through `docker-desktop.ps1`. The wrapper explicitly selects Docker Desktop's `desktop-linux` context and the `bhatti-accounts-desktop` project. The original `docker-compose.yml` and hosting `.env` are preserved.

## Start and manage

Run in PowerShell from `D:\accounts`:

```powershell
.\docker-desktop.ps1 up       # Build, initialize database, and wait for readiness
.\docker-desktop.ps1 status
.\docker-desktop.ps1 logs
.\docker-desktop.ps1 stop     # Stop only this project; preserve all data
.\docker-desktop.ps1 start
.\docker-desktop.ps1 down     # Remove only this project's containers/network; keep volumes
```

If PowerShell blocks script execution, use `powershell -NoProfile -ExecutionPolicy Bypass -File .\docker-desktop.ps1 up` (or another action).

Source code is copied into the image. Run `up` again after code changes to rebuild. No manual Composer installation or browser installation step is needed.

## Access

| Service | Address | Login |
| --- | --- | --- |
| Application | http://localhost:8082/login.php | `admin@example.com`; password is `DESKTOP_LOGIN_PASSWORD` in `docker/.env.desktop` |
| Local OTP inbox | http://localhost:8026 | No login required |
| phpMyAdmin | http://localhost:8083 | Automatic login as `bhatti`; no password |
| MySQL | `db:3306` inside this project | Database `bhatti_accounts`, user `bhatti`, empty password |

Enter the application email/password, then open MailHog to retrieve the verification code. Emails stay in this local inbox. MailHog messages are temporary and may disappear when its container restarts.

The local `bhatti` database user has an empty password, and phpMyAdmin logs in automatically using its [config authentication settings](https://docs.phpmyadmin.net/en/latest/setup.html#docker-environment-variables). MySQL remains internal to this project's network and phpMyAdmin is bound to localhost. The first `up` generates random root and application passwords in the ignored `docker/.env.desktop` file. Keep this file with your local setup; it is excluded from the image. Editing password variables later does not change passwords already stored in MySQL or in the application. The two company accounts are seeded in a fresh database. No existing business records have been imported.

## Isolation and persistence

All published ports bind to `127.0.0.1`. MySQL and SMTP have no host ports. All four containers join only `bhatti-accounts-desktop_default`.

Persistent volumes belong exclusively to this project:

- `bhatti-accounts-desktop_db_data`: database
- `bhatti-accounts-desktop_uploads`: uploaded files and logos
- `bhatti-accounts-desktop_storage`: application storage

The existing `accounts_db_data` volume and other projects' containers, networks, and volumes are not used. Dependency images are referenced by their existing digests, and the application uses its own image name. Project scoping follows [Docker's project isolation guidance](https://docs.docker.com/compose/how-tos/project-name/).

Use the wrapper for this setup; plain `docker compose up` selects the original configuration, which references an existing external database volume. Do not add `-v` to `down` if you want to preserve this project's database and uploads.

The local Apache configuration blocks web access to the installer and Docker configuration. Initialization runs through PHP CLI at container startup. The web health check verifies both database access and an HTTP response from the application.
