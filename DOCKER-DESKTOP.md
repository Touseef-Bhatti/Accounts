# Docker Desktop setup

This is a PHP 8.2/Apache application with MySQL 8, Composer dependencies for PDF generation and SMTP, MailHog for local email, and phpMyAdmin for database administration. No Redis, Node service, or worker is required by this project.

Use the standalone `compose.desktop.yml` through `docker-desktop.ps1`. The wrapper explicitly selects Docker Desktop's `desktop-linux` context and the `bhatti-accounts-desktop` project. The original `docker-compose.yml` and hosting `.env` are preserved.

## Start and manage

Run in PowerShell from `D:\accounts`:

```powershell
.\docker-desktop.ps1 up       # Start services and wait for readiness
.\docker-desktop.ps1 status
.\docker-desktop.ps1 logs
.\docker-desktop.ps1 stop     # Stop only this project; preserve all data
.\docker-desktop.ps1 start
.\docker-desktop.ps1 down     # Remove only this project's containers/network; keep volumes
```

If PowerShell blocks script execution, use `powershell -NoProfile -ExecutionPolicy Bypass -File .\docker-desktop.ps1 up` (or another action).

The running web container mounts the PHP app source and quotation maker from the workspace as read-only files. Edit application code, HTML, CSS, or JavaScript and refresh the browser; those changes appear without rebuilding or restarting the container. Normal `up` also does not build an image. `vendor/`, Docker configuration, and PHP/Composer dependencies remain in the image; if you change `composer.json`, `composer.lock`, or a Dockerfile, rebuild the web image explicitly with `docker --context desktop-linux compose --project-name bhatti-accounts-desktop --env-file docker/.env.desktop -f compose.desktop.yml build web`, then run `.\docker-desktop.ps1 up`. No manual Composer installation or browser installation step is needed.

## Access

| Service | Address | Login |
| --- | --- | --- |
| Accounts application | http://localhost:8082/login.php | `admin@example.com`; password is `DESKTOP_LOGIN_PASSWORD` in `docker/.env.desktop` |
| Local OTP inbox | http://localhost:8026 | No login required |
| phpMyAdmin | http://localhost:8083 | Automatic login as `bhatti`; no password |
| MySQL | `db:3306` inside this project | Database `bhatti_accounts`, user `bhatti`, empty password |

Enter the application email/password, then open MailHog to retrieve the verification code. Emails stay in this local inbox. MailHog messages are temporary and may disappear when its container restarts.

The local `bhatti` database user has an empty password, and phpMyAdmin logs in automatically using its [config authentication settings](https://docs.phpmyadmin.net/en/latest/setup.html#docker-environment-variables). MySQL remains internal to this project's network and phpMyAdmin is bound to localhost. The first `up` generates random root and application passwords in the ignored `docker/.env.desktop` file. Keep this file with your local setup; it is excluded from the image. Editing password variables later does not change passwords already stored in MySQL or in the application. The two company accounts are seeded in a fresh database. No existing business records have been imported.

## Bhatti Chemicals Industry documents

All six BCI document types use the live quotation maker source in `quotationMaker/index.html` for their theme, form controls, preview, and PDF encoder. The create page loads `documents/bci-editor.php`; document-specific fields are added by `documents/bci-editor.js`. Bhatti Trader continues to use the export forms.

Save document stores the editable fields and matching PDF together. Download PDF, Open PDF, and Share PDF also save the current version before exporting. Reopen records from the document list to edit them on the same page. Existing BCI records are loaded into the new editor; their original values remain stored until saved. BCI PDF links return the saved preview PDF.

The additive `bci_documents` table stores the editable JSON and PDF, linked to `document_sets` with cascade deletion. Existing document tables are also updated for document lists and search. Include `bci_documents` in database backups. No Docker rebuild is needed for these source changes.

## Isolation and persistence

All published ports bind to `127.0.0.1`. MySQL and SMTP have no host ports. The accounts application, database, and email service join only `bhatti-accounts-desktop_default`.

Persistent volumes belong exclusively to this project:

- `bhatti-accounts-desktop_db_data`: database
- `bhatti-accounts-desktop_uploads`: uploaded files and logos
- `bhatti-accounts-desktop_storage`: application storage

Application temporary files, PHP sessions, and Dompdf font-cache files use container-local `tmpfs` storage and disappear when the web container stops. App responses disable browser caching. MySQL's `/tmp` is temporary; its named data volume contains the actual database, not a cache. MailHog keeps messages in memory.

The existing `accounts_db_data` volume and other projects' containers, networks, and volumes are not used. Dependency images are referenced by their existing digests, and the application uses its own image name. Project scoping follows [Docker's project isolation guidance](https://docs.docker.com/compose/how-tos/project-name/).

Use the wrapper for this setup; plain `docker compose up` selects the original configuration, which references an existing external database volume. Do not add `-v` to `down` if you want to preserve this project's database and uploads.

The local Apache configuration blocks web access to the installer and Docker configuration. Initialization runs through PHP CLI at container startup. The web health check verifies both database access and an HTTP response from the application. Docker Desktop still maintains its own shared image and build-layer cache outside the containers; container tmpfs settings do not control Docker's engine-level build cache.
