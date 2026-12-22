# GitHub Actions CI/CD

Workflow: `.github/workflows/ci-cd.yml`.

For the supplied `/home2/uccgedlh/public_html` hosting path, follow the [server commands and cPanel setup guide](CPANEL-SETUP.md).

## What runs

- Pull requests to `main`, pushes to `main`, and manual runs: upload/data tracking guard, PHP syntax, deployment preservation tests, the isolated SQLite application suite, frontend build and view compilation. Generated static assets must match the committed build so later deployments keep a clean checkout; run `npm ci` and `npm run build` and commit changed design bundles when updating frontend source.
- Production deployment: only after successful CI on `main`, with repository variable `DEPLOY_ENABLED` set to `true`.
- Production jobs are serialized and never automatically cancelled mid-deployment. Older commits are rejected when a newer main commit exists.
- The runner uses PHP 8.0 for the application's current compatibility baseline. This does not remove the unsupported Laravel/PHP maintenance limitation.

## One-time live-server preparation

Use a Linux SSH server and a permanent, already-installed production checkout on branch `main` (for example `/var/www/ncsa`). Where available, serve that checkout's `public/` directory. For hosting locked to `/home2/uccgedlh/public_html`, keep the checkout at that root and use the repository's existing root `index.php` and `.htaccess`; follow the cPanel guide's HTTP checks to confirm that application internals are blocked. Configure HTTPS, production `.env`, database, permissions and scheduler as described in the README. Initialize the database only when first installing an empty database; deployment never initializes or seeds it.

The deployment user needs writable application code, `storage/`, `bootstrap/cache/`, and `public/assets/uploads/`; Git read access to this repository; and these commands on PATH: `bash`, `php`, `composer`, `git`, `mysqldump`, `tar`, `gzip`, `flock`, `curl`, `realpath`, `sha256sum`. PHP CLI must have the same required extensions as the application. The database user must be able to dump the application database and run reviewed migrations. SSH deployment uses no sudo and no database credentials from GitHub.

On the server, prepare a dedicated SSH login/deployment account. Add the public part of your GitHub-to-server deployment key to that account's `~/.ssh/authorized_keys`. Keep the private part only in GitHub Secrets. Separately configure the server's read access to the GitHub repository (a read-only repository deploy key is suitable). Do not put either private key in source control.

Before enabling deployment, verify as that account:

```bash
cd /var/www/ncsa
git branch --show-current
git status --porcelain
git fetch origin main
php artisan migrate:status
composer check-platform-reqs --no-dev
command -v mysqldump flock tar gzip curl
```

Git status must be clean; the site must already work over HTTPS. Set PHP's OPcache to revalidate changed files or configure an appropriate PHP-FPM reload through your hosting setup; the workflow does not assume sudo rights to restart system services.

## GitHub settings

In repository **Settings → Secrets and variables → Actions**, add these **secrets**:

| Secret | Value |
|---|---|
| `DEPLOY_HOST` | Server DNS name or IPv4 address, without scheme |
| `DEPLOY_USER` | SSH deployment username |
| `SSH_PRIVATE_KEY` | Dedicated deployment private key, usable non-interactively |
| `SSH_KNOWN_HOSTS` | Verified server host-key lines; use `[host]:port` for a nonstandard port |

Verify the SSH host-key fingerprint through your host's trusted console before saving the known-hosts entry. Host verification is required; the workflow never disables it or blindly trusts a network scan.

Add these repository **variables**:

| Variable | Value |
|---|---|
| `DEPLOY_PATH` | Absolute permanent checkout path, e.g. `/var/www/ncsa` (no spaces) |
| `DEPLOY_URL` | Public HTTPS root URL, e.g. `https://example.com` or `https://example.com/ncsa` |
| `DEPLOY_PORT` | SSH port, default `22` |
| `DEPLOY_ENABLED` | Leave `false` until all configuration is ready; then set `true` |

Configure the `production` environment under Settings → Environments. Where your GitHub plan supports it, restrict deployment branches to `main` and add a required reviewer. Workflow tests never access production secrets on pull requests. Enable branch protection/rulesets to require the **Test and build** check before merging, if available on your plan.

After setting the values, open Actions → NCSA CI/CD → Run workflow → `main`. Future pushes to main run the same tests and deploy when they pass. Until the server secrets/variables are supplied and deployment is enabled, CI runs and the deployment job is intentionally skipped.

## Data preservation and backups

Each deployment verifies the tested commit, takes the website into maintenance mode, backs up the production database and `.env`/private storage/public uploads, then fast-forwards the source. It installs locked production dependencies, overlays the built static assets, runs incremental migrations, refreshes configuration/views, restarts queue workers and verifies `/login` over HTTPS.

Backups are stored outside the application in `$HOME/ncsa-backups/<UTC timestamp>-<commit>/` with private permissions. Set `NCSA_BACKUP_ROOT` in the server account environment to change this location. Backups contain confidential data and the original APP_KEY: protect them and maintain separate off-server copies. No automatic backup deletion is configured; monitor free space and set an appropriate retention policy separately. Large upload directories increase deployment/backup time; the job currently permits 45 minutes.

The workflow never sends the database, uploads or `.env` to GitHub. It never runs seeders, `migrate:fresh`, `db:wipe`, `key:generate`, `git clean`, or deletion synchronization on the live application. Existing `storage/` and uploaded files stay in the permanent checkout. New migrations still require review: automated backups do not make destructive schema changes harmless.

## If deployment fails

Before maintenance begins, a failed prerequisite leaves the site untouched. After maintenance begins, a failure leaves maintenance enabled for investigation. Read the Actions error and server logs; backups and `previous-commit.txt` remain in the private backup directory. Do not rerun seeders or reset the database to fix deployment errors.

Repair the cause and run the required commands manually, then `php artisan up` when ready. For a source rollback, review compatibility with any migrations already applied; do not automatically restore an old database because that can erase newer student activity. The workflow performs no automatic database rollback.

Configure the production Razorpay webhook to the live HTTPS `/payments/razorpay/webhook` route. Maintenance can cause retries; payment handlers must remain idempotent. SMTP and gateway secrets continue to live in the server's application settings and `.env`, not in this workflow.
