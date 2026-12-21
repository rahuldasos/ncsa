#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

die() { printf 'Deployment stopped: %s\n' "$*" >&2; exit 1; }
[[ $# == 4 ]] || die 'Expected commit, application path, asset archive name and HTTPS URL.'
commit=$1
app=$2
archive_name=$3
site_url=$4
[[ "$commit" =~ ^[a-f0-9]{40}$ ]] || die 'Invalid commit.'
[[ "$app" =~ ^/[A-Za-z0-9_./-]+$ && "$app" != / ]] || die 'Invalid application directory.'
[[ "$archive_name" =~ ^\.ncsa-assets-[a-f0-9]{40}-[0-9]+\.tar\.gz$ ]] || die 'Invalid asset archive.'
[[ "$site_url" =~ ^https://[A-Za-z0-9][A-Za-z0-9./:_-]*$ ]] || die 'An HTTPS site URL is required.'
for tool in git php composer mysqldump tar gzip flock curl realpath sha256sum; do command -v "$tool" >/dev/null || die "Required server command missing: $tool"; done
app=$(realpath "$app")
[[ "$app" != / && -f "$app/artisan" && -f "$app/.env" && -d "$app/vendor" ]] || die 'Deploy only into an already configured Laravel installation.'
cd "$app"
[[ "$(git rev-parse --show-toplevel)" == "$app" ]] || die 'Unexpected Git root.'
[[ "$(git branch --show-current)" == main ]] || die 'Server checkout must be on main.'
[[ -z "$(git status --porcelain)" ]] || die 'Server source has uncommitted changes.'
[[ ! -f storage/framework/down && ! -f storage/framework/maintenance.php ]] || die 'Site is already in maintenance mode; investigate before deploying.'
backup_root=$(realpath -m "${NCSA_BACKUP_ROOT:-$HOME/ncsa-backups}")
[[ "$backup_root" != "$app" && "$backup_root" != "$app/"* ]] || die 'Backups must be outside the application/web directory.'
mkdir -p "$backup_root"
chmod 700 "$backup_root"
exec 9>"$backup_root/deploy.lock"
flock -n 9 || die 'Another production deployment is running.'
asset_archive="$HOME/$archive_name"
[[ -f "$asset_archive" ]] || die 'Built asset archive is missing.'
while IFS= read -r member; do
  [[ "$member" != /* && "$member" != *../* && "$member" != *\\* ]] || die 'Unsafe archive path.'
  [[ "$member" == public/assets/ || "$member" == public/assets/* || "$member" == resources/data/calling-codes.json ]] || die 'Archive contains non-design files.'
  [[ "$member" != public/assets/uploads && "$member" != public/assets/uploads/* ]] || die 'Archive contains runtime uploads.'
done < <(tar -tzf "$asset_archive")
tar -tzf "$asset_archive" >/dev/null || die 'Invalid asset archive.'
git fetch origin main
[[ "$(git rev-parse origin/main)" == "$commit" ]] || die 'This run is stale; a newer main commit exists.'
git merge-base --is-ancestor HEAD "$commit" || die 'Server history cannot fast-forward to the tested commit.'
if git ls-tree -r --name-only "$commit" | grep -E '^(storage/|public/assets/uploads/|public/storage/|uploads/|\.env$)' | grep -v '/\.gitignore$' >/dev/null; then
  die 'Target commit tracks runtime/private data.'
fi
backup=$(mktemp -d "$backup_root/$(date -u +%Y%m%dT%H%M%SZ)-${commit:0:12}-XXXXXX")
git rev-parse HEAD > "$backup/previous-commit.txt"
env_digest=$(sha256sum .env | cut -d' ' -f1)
maintenance=0
failed() {
  rc=$?
  if (( rc != 0 )); then
    if (( maintenance == 1 )); then printf 'Deployment failed; site remains in maintenance. Backups: %s\n' "$backup" >&2; fi
    printf 'No automatic database rollback or reseeding was performed.\n' >&2
  fi
}
trap failed EXIT
php artisan down --retry=60
maintenance=1
git show "$commit:tools/deployment-db-backup.php" > "$backup/db-backup.php"
NCSA_APP_PATH="$app" php "$backup/db-backup.php" "$backup/database.sql"
gzip "$backup/database.sql"
gzip -t "$backup/database.sql.gz"
tar -czf "$backup/runtime.tar.gz" .env storage/app public/assets/uploads
tar -tzf "$backup/runtime.tar.gz" >/dev/null
git merge --ff-only "$commit"
# New application dependencies and design assets must be readable by the web server.
# The backup directory and its contents keep their existing private permissions.
umask 022
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs --no-dev
# Overlay only static assets: no deletion and no copy of production uploads.
tar -xzf "$asset_archive" --no-same-owner --no-same-permissions
[[ -z "$(git status --porcelain)" ]] || die 'Built assets differ from the tested source commit.'
php artisan optimize:clear
# Incremental migrations only. Never seed, reset, refresh or replace the database.
php artisan migrate --force
php artisan config:cache
php artisan view:cache
php artisan queue:restart
[[ "$(sha256sum .env | cut -d' ' -f1)" == "$env_digest" ]] || die 'Production environment changed unexpectedly.'
php artisan up
if ! health_status=$(curl --fail --silent --show-error --max-time 30 -o /dev/null -w '%{http_code}' "${site_url%/}/login") || [[ "$health_status" != 200 ]]; then
  php artisan down --retry=60
  die 'Post-deploy health check failed.'
fi
maintenance=0
rm -f -- "$asset_archive"
printf 'Deployed %s successfully. Backup: %s\n' "$commit" "$backup"
