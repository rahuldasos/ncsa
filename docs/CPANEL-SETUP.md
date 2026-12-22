# Live setup: /home2/uccgedlh/public_html

CI is configured in `.github/workflows/ci-cd.yml`. Production deployment stays disabled until the server works manually and the SSH connection is configured. Replace `YOUR_DOMAIN`, `SERVER_HOST`, database credentials, and the administrator email below with your values. Do not paste private keys or database passwords into an issue or chat.

## 1. Hosting settings

- Enable SSH/Terminal and HTTPS for the domain.
- Project/checkout path: `/home2/uccgedlh/public_html`.
- Keep the domain document root at `/home2/uccgedlh/public_html` when your host locks it there. This repository already contains a root `index.php` and `.htaccess` for that layout: website requests enter Laravel through the root controller, design assets are served from `public/assets`, and direct access to application internals is denied. Do not move `public/index.php`, flatten the `public` directory, or replace the root `.htaccess` with the one inside `public/`.
- Apache/LiteSpeed must honor the root `.htaccess` and support rewrite rules. Check the private-file HTTP responses in step 4 before opening the website. The root configuration denies requests if Apache has no rewrite module; if your host ignores `.htaccess` altogether, have the host enable it before launch.
- If a host does permit a custom document root, serving only `/home2/uccgedlh/public_html/public` is also supported. It is not required for the locked-root layout above. In both cases use `APP_URL=https://YOUR_DOMAIN`, not a URL ending in `/public`, and keep `DEPLOY_PATH=/home2/uccgedlh/public_html`.
- Configure the web PHP version and CLI PHP consistently. The project currently tests PHP 8.0.30 compatibility; its Laravel 9 dependency baseline needs a separate upgrade for current security support. A different hosting PHP version must pass Composer's platform check and application testing.
- Enable the PHP extensions required by Composer, including PDO MySQL, mbstring, intl, gd, dom/xml, curl, fileinfo, zip and bcmath. The host must allow `proc_open` for the database backup helper.
- In cPanel MySQL Databases, create a database and user and grant that user database privileges. Typical names are `uccgedlh_ncsa`; use the actual names shown by cPanel. Do not use the local XAMPP root account.

On the **server terminal**, check prerequisites:

```bash
whoami
printf 'HOME=%s\n' "$HOME"
php -v
composer --version
for tool in git php composer mysqldump tar gzip flock curl realpath sha256sum mktemp; do
  command -v "$tool" || { echo "Ask hosting support to enable $tool"; exit 1; }
done
php -r 'if (!function_exists("proc_open")) {fwrite(STDERR,"Enable proc_open for deployment backups.\n"); exit(1);}'
```

The account home should be `/home2/uccgedlh`. Check PHP/Composer from an actual SSH command too: CI uses non-interactive SSH. If only the interactive terminal has the correct PHP PATH, ask the host to configure the account's non-interactive PATH before enabling deployments. Do not assume an alias will work in CI.

## 2. Install source (first installation only)

For an **empty** `public_html` directory only:

```bash
cd /home2/uccgedlh/public_html
git clone --branch main https://github.com/rahuldasos/ncsa.git .
```

If cloning fails because the folder contains files, stop and preserve/review those files. Do not delete an existing site to make the command work. If this project is already installed here, skip cloning and preserve its `.env`, database and uploads.

After the source is installed:

```bash
cd /home2/uccgedlh/public_html
mkdir -p storage/app storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/assets/uploads
find storage bootstrap/cache -type d -exec chmod 750 {} +
find storage bootstrap/cache -type f -exec chmod 640 {} +
chmod 755 public/assets/uploads
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs --no-dev
test -f .env || cp .env.example .env
chmod 600 .env
nano .env
```

These private-directory permissions assume PHP runs as this cPanel account. If your host uses a separate PHP user, have the host set the correct shared group/ACL; do not use `chmod 777`. The compiled frontend assets are committed, so Node/npm are not required on the live server.

Set these values in `.env` (leave all other needed settings in place):

```dotenv
APP_NAME="National Council of Skill Academy"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR_DOMAIN
APP_KEY=

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=uccgedlh_ncsa
DB_USERNAME=uccgedlh_ncsa
DB_PASSWORD="YOUR_DATABASE_PASSWORD"

CACHE_DRIVER=file
SESSION_DRIVER=file
SESSION_PATH=/
SESSION_SECURE_COOKIE=true
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
LOG_LEVEL=warning
```

`APP_KEY=` is blank **only for a brand-new installation**. When moving an existing project/database, keep its original APP_KEY: encrypted gateway settings, SMTP settings and queued email depend on it. Quote/escape environment values correctly, especially passwords containing spaces, `#`, quotes or backslashes.

## 3. Choose ONE database path

### A. New empty production database

Run this only once, against an empty database:

```bash
cd /home2/uccgedlh/public_html
php artisan config:clear
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=CoreSeeder --force
php artisan db:seed --class=CatalogueSeeder --force
php artisan ncsa:admin admin@YOUR_DOMAIN --name="NCSA Administrator"
```

Save the displayed administrator password and change it after login. This creates the initial public catalogue/content and roles, without the demonstration examination materials. Review the catalogue, subjects, prices, policies and enrollment settings before opening admissions.

### B. Move the existing local database and uploads

Skip path A completely. Transfer the database export, original APP_KEY, `storage/app/` and `public/assets/uploads/` using SFTP or your host's private restore tools; GitHub does not contain them. Keep transfer archives/SQL outside `public_html`, for example `/home2/uccgedlh/private-import/`, with directory permission 700 and file permission 600.

Import only into a newly created, empty destination database. For example:

```bash
mysql -u uccgedlh_ncsa -p uccgedlh_ncsa < /home2/uccgedlh/private-import/ncsa.sql
```

Restore the uploaded files into the same two relative directories and set `.env` to the new database credentials and the **original** APP_KEY. Then:

```bash
cd /home2/uccgedlh/public_html
php artisan config:clear
php artisan migrate --force
```

Do not run seeders or generate a new key after importing your existing database. If the site is already live/populated, do not import an old dump over it; use the existing database and incremental migrations.

## 4. Finish and test the live installation

```bash
cd /home2/uccgedlh/public_html
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan migrate:status
git status --porcelain
SITE_URL=https://YOUR_DOMAIN
curl --fail --silent --show-error -o /dev/null -w 'Login HTTP %{http_code}\n' "$SITE_URL/login"
for path in .env .git/config composer.json storage/logs/laravel.log; do
  printf '%s: ' "$path"
  curl --silent --show-error -o /dev/null -w '%{http_code}\n' "$SITE_URL/$path"
done
mkdir -p "$HOME/ncsa-backups"
chmod 700 "$HOME/ncsa-backups"
backup_check=$(mktemp -d "$HOME/ncsa-backups/preflight-XXXXXX")
php tools/deployment-db-backup.php "$backup_check/database.sql"
gzip "$backup_check/database.sql"
gzip -t "$backup_check/database.sql.gz"
```

Login must return 200. Private-file checks must return 403 or 404. Git status must be empty; if cPanel has added PHP handler directives to a tracked `.htaccess`, resolve the hosting configuration/source difference before enabling deployment, instead of discarding it blindly.

In cPanel **Cron Jobs**, add an every-minute task. Get the correct PHP executable with `command -v php` and use its absolute path in this command (replace `/ABSOLUTE/PATH/TO/php`):

```cron
* * * * * cd /home2/uccgedlh/public_html && /ABSOLUTE/PATH/TO/php artisan schedule:run >> /home2/uccgedlh/ncsa-scheduler.log 2>&1
```

When using cPanel's form, set every minute in its timing fields and paste only the command after the five `*` fields. This scheduler processes the application's email outbox. Configure SMTP, sender address, company details and Razorpay in the admin panel. Test email and Razorpay test-mode payments before enabling live payments; use the live HTTPS `/payments/razorpay/webhook` URL with matching webhook secret.

## 5. Create GitHub-to-server SSH access

On your **local Windows PowerShell**, generate a dedicated key. Enter an empty passphrase at both prompts so Actions can use it non-interactively. Do not overwrite an existing key:

```powershell
New-Item -ItemType Directory -Force "$env:USERPROFILE\.ssh" | Out-Null
if (Test-Path "$env:USERPROFILE\.ssh\ncsa_actions") { throw 'Key already exists; reuse it or choose a new filename.' }
ssh-keygen -t ed25519 -C ncsa-github-actions -f "$env:USERPROFILE\.ssh\ncsa_actions"
Get-Content "$env:USERPROFILE\.ssh\ncsa_actions.pub"
```

Import and authorize that **public** key in cPanel SSH Access, or append its one-line contents on the server:

```bash
mkdir -p "$HOME/.ssh"
chmod 700 "$HOME/.ssh"
cat >> "$HOME/.ssh/authorized_keys" <<'PUBLIC_KEY'
PASTE_THE_SINGLE_LINE_FROM_ncsa_actions.pub_HERE
PUBLIC_KEY
chmod 600 "$HOME/.ssh/authorized_keys"
```

Obtain the server host key on your local computer (replace host and port):

```powershell
ssh-keyscan -p 22 -t ed25519 SERVER_HOST 2>$null | Set-Content -Encoding ascii "$env:USERPROFILE\.ssh\ncsa_known_hosts"
ssh-keygen -lf "$env:USERPROFILE\.ssh\ncsa_known_hosts"
```

Before trusting this scan, compare its fingerprint with the host's trusted console/support information. On hosts that allow it, their console can show `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub`. Do not use the unverified scan alone as proof of identity.

After verifying it, test non-interactive login from local PowerShell:

```powershell
ssh -i "$env:USERPROFILE\.ssh\ncsa_actions" -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=yes -o "UserKnownHostsFile=$env:USERPROFILE\.ssh\ncsa_known_hosts" -p 22 uccgedlh@SERVER_HOST 'cd /home2/uccgedlh/public_html && php -v && composer --version && command -v mysqldump flock && git status --porcelain'
```

## 6. Add GitHub Actions configuration

Open <https://github.com/rahuldasos/ncsa/settings/secrets/actions>. Add these secrets:

| Secret | Value |
|---|---|
| `DEPLOY_HOST` | Actual SSH host/IP, without `https://` |
| `DEPLOY_USER` | `uccgedlh` if confirmed by `whoami` |
| `SSH_PRIVATE_KEY` | Entire local `ncsa_actions` private-key file |
| `SSH_KNOWN_HOSTS` | Entire verified local `ncsa_known_hosts` file |

Use a local editor or `Get-Content -Raw ... | Set-Clipboard` to paste the key directly into GitHub's secret form. Never put it into a repository file.

Under the **Variables** tab, set:

| Variable | Value |
|---|---|
| `DEPLOY_PATH` | `/home2/uccgedlh/public_html` |
| `DEPLOY_URL` | `https://YOUR_DOMAIN` (no `/public`) |
| `DEPLOY_PORT` | Actual SSH port; normally `22` |
| `DEPLOY_ENABLED` | `true` only after all preceding checks pass |

Configure the `production` GitHub environment for the main branch as described in [CI-CD.md](CI-CD.md). Run **Actions → NCSA CI/CD → Run workflow → main**. Confirm both **Test and build** and **Deploy production** succeed. No production connection is configured merely by pushing the workflow file.

## 7. Later updates

On your local development computer, after making code changes:

```bash
git status --short
# When changing frontend source, run npm ci and npm run build first.
git add PATHS_YOU_CHANGED
git commit -m "Describe the update"
git push origin main
```

CI tests and builds; CD backs up the live database/uploads, updates source, runs pending migrations and checks login. It preserves `.env`, APP_KEY, database rows, uploaded media and private documents. No seeders or reset commands run during deployments. Monitor `$HOME/ncsa-backups` disk space and keep separate off-server backups. A failure after maintenance starts leaves the site in maintenance for investigation; see [failure recovery](CI-CD.md#if-deployment-fails).
