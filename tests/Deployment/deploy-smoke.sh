#!/usr/bin/env bash
# Integration checks use throwaway Git repositories and fake PHP/Composer only.
set -Eeuo pipefail
source_root=$(cd "$(dirname "$0")/../.." && pwd)
fixture=$(mktemp -d)
trap 'rm -rf -- "$fixture"' EXIT
mkdir -p "$fixture/bin" "$fixture/home" "$fixture/upstream"
cat > "$fixture/bin/php" <<'PHP'
#!/usr/bin/env bash
set -e
printf 'php %s\n' "$*" >> "$COMMAND_LOG"
if [[ "$1" == */db-backup.php ]]; then
  [[ "${FAIL_BACKUP:-0}" != 1 ]] || exit 9
  printf 'synthetic database backup\n' > "$2"
elif [[ "${2:-}" == down ]]; then
  touch storage/framework/down
elif [[ "${2:-}" == up ]]; then
  rm -f storage/framework/down
fi
PHP
cat > "$fixture/bin/composer" <<'COMPOSER'
#!/usr/bin/env bash
printf 'composer %s\n' "$*" >> "$COMMAND_LOG"
COMPOSER
printf '#!/usr/bin/env bash\nexit 0\n' > "$fixture/bin/mysqldump"
printf '#!/usr/bin/env bash\nprintf 200\n' > "$fixture/bin/curl"
chmod +x "$fixture/bin/"*
export PATH="$fixture/bin:$PATH"
export COMMAND_LOG="$fixture/commands.log"
git init -q -b main "$fixture/upstream"
git -C "$fixture/upstream" config user.name 'Deployment Test'
git -C "$fixture/upstream" config user.email 'deployment@example.test'
mkdir -p "$fixture/upstream/tools" "$fixture/upstream/public/assets"
cp "$source_root/tools/deployment-db-backup.php" "$fixture/upstream/tools/"
printf '' > "$fixture/upstream/artisan"
printf 'old-design' > "$fixture/upstream/public/assets/design.css"
printf '.env\nstorage/\nvendor/\npublic/assets/uploads/\n' > "$fixture/upstream/.gitignore"
git -C "$fixture/upstream" add .
git -C "$fixture/upstream" commit -qm initial
initial=$(git -C "$fixture/upstream" rev-parse HEAD)
git clone -q "$fixture/upstream" "$fixture/server"
printf 'new-design' > "$fixture/upstream/public/assets/design.css"
git -C "$fixture/upstream" commit -qam update
target=$(git -C "$fixture/upstream" rev-parse HEAD)
mkdir -p "$fixture/server/storage/app/students" "$fixture/server/storage/framework" "$fixture/server/public/assets/uploads" "$fixture/server/vendor"
printf 'APP_KEY=keep-this-test-key\n' > "$fixture/server/.env"
printf 'private-student-certificate' > "$fixture/server/storage/app/students/certificate.pdf"
printf 'uploaded-study-material' > "$fixture/server/public/assets/uploads/lesson.pdf"
archive_name=".ncsa-assets-$target-123.tar.gz"
mkdir -p "$fixture/assets/public/assets"
printf 'new-design' > "$fixture/assets/public/assets/design.css"
tar -czf "$fixture/home/$archive_name" -C "$fixture/assets" public/assets
export HOME="$fixture/home"
export NCSA_BACKUP_ROOT="$fixture/backups"
bash "$source_root/tools/deploy-production.sh" "$target" "$fixture/server" "$archive_name" https://example.test
[[ "$(git -C "$fixture/server" rev-parse HEAD)" == "$target" ]]
[[ "$(cat "$fixture/server/.env")" == APP_KEY=keep-this-test-key ]]
[[ "$(cat "$fixture/server/storage/app/students/certificate.pdf")" == private-student-certificate ]]
[[ "$(cat "$fixture/server/public/assets/uploads/lesson.pdf")" == uploaded-study-material ]]
[[ "$(cat "$fixture/server/public/assets/design.css")" == new-design ]]
[[ ! -f "$fixture/server/storage/framework/down" ]]
[[ "$(find "$fixture/backups" -name database.sql.gz | wc -l)" -eq 1 ]]
backup_tar=$(find "$fixture/backups" -name runtime.tar.gz)
tar -tzf "$backup_tar" | grep -q storage/app/students/certificate.pdf
tar -tzf "$backup_tar" | grep -q public/assets/uploads/lesson.pdf
! grep -E 'migrate:(fresh|refresh|reset)|db:(seed|wipe)|key:generate' "$COMMAND_LOG"
echo 'PASS: update preserves database backup, APP_KEY, private documents and public uploads.'

# Re-deploying the same commit must also work, without dirtying the checkout.
tar -czf "$fixture/home/$archive_name" -C "$fixture/assets" public/assets
bash "$source_root/tools/deploy-production.sh" "$target" "$fixture/server" "$archive_name" https://example.test
[[ -z "$(git -C "$fixture/server" status --porcelain)" ]]
[[ "$(find "$fixture/backups" -name database.sql.gz | wc -l)" -eq 2 ]]
echo 'PASS: repeat deployment keeps the checkout clean and creates a separate backup.'

# A failed backup must leave the source untouched and never run migrations.
git clone -q "$fixture/upstream" "$fixture/failure-server"
git -C "$fixture/failure-server" reset -q --hard "$initial"
mkdir -p "$fixture/failure-server/storage/app" "$fixture/failure-server/storage/framework" "$fixture/failure-server/public/assets/uploads" "$fixture/failure-server/vendor"
printf 'APP_KEY=unchanged\n' > "$fixture/failure-server/.env"
tar -czf "$fixture/home/$archive_name" -C "$fixture/assets" public/assets
export FAIL_BACKUP=1
: > "$COMMAND_LOG"
if bash "$source_root/tools/deploy-production.sh" "$target" "$fixture/failure-server" "$archive_name" https://example.test; then
  echo 'FAIL: deployment continued after backup failure' >&2; exit 1
fi
[[ "$(git -C "$fixture/failure-server" rev-parse HEAD)" == "$initial" ]]
[[ -f "$fixture/failure-server/storage/framework/down" ]]
! grep -q 'artisan migrate' "$COMMAND_LOG"
! grep -q composer "$COMMAND_LOG"
echo 'PASS: backup failure prevents code/dependency/database changes and leaves maintenance enabled.'
