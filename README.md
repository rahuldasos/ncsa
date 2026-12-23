# National Council of Skill Academy (NCSA)

Laravel-based academy website and learning management system with an administration panel, course catalogue, student enrollment, subject learning materials, MCQ examinations, payments, academic documents, and public verification.

## Requirements

- PHP 8.0.30-compatible environment and Composer
- MySQL/MariaDB
- Node.js and npm to rebuild frontend assets
- Apache with rewrite support, or an equivalent web-server configuration

The project currently uses Laravel 9 to retain the requested PHP 8.0 compatibility. This framework version is outside security support; review the runtime and dependency upgrade path before production deployment.

## Local setup

1. Clone into `C:\xampp\htdocs\ncsa` (or configure another deployment location).
2. Run `composer install`.
3. Copy `.env.example` to `.env` and configure the database and application URL.
4. Run `php artisan key:generate`.
5. For a fresh installation only, create the configured database and run `php artisan migrate --seed`.
6. Run `npm ci` and `npm run build` when rebuilding frontend assets.
7. Create an administrator using `php artisan ncsa:admin your-email@example.com`. Save the generated temporary password and change it after login.

For the supplied XAMPP subdirectory setup:

- Website: `http://localhost/ncsa`
- Shared login: `http://localhost/ncsa/login`
- Registration: `http://localhost/ncsa/student`
- Student dashboard: `http://localhost/ncsa/student/dashboard`
- Administration: `http://localhost/ncsa/admin/dashboard`

Set `APP_URL` and `SESSION_PATH` for the actual deployment path. Production web-server configuration must prevent direct access to application internals and private storage.

Hosting locked to `public_html` can use the included root `index.php` and `.htaccess` without changing the domain root. Keep the `public/` directory in place, enable Apache/LiteSpeed rewrite and `.htaccess` support, and verify the private-file checks in the [cPanel setup guide](docs/CPANEL-SETUP.md) before launch.

## Configuration and content

Manage branding, public content, courses, subjects, questions, staff permissions, mail, and payment settings through the administration panel. Configure your own SMTP and Razorpay credentials before enabling email delivery or online payments. The catalogue seed contains initial course information and explicitly marked demonstration learning material; review curricula and admission settings before accepting students.

Published custom pages use root URLs such as `/our-trust`. Previous `/pages/our-trust` links redirect permanently to the canonical root URL. Page slug changes preserve both URL forms, and the sitemap lists canonical URLs. Application paths such as `/login` and `/student` are reserved; pre-existing pages with reserved slugs remain available under `/pages/`.

Run `php artisan schedule:run` from a scheduler every minute to process scheduled work, including queued email delivery.

## Automated CI/CD

GitHub Actions runs tests and builds on pull requests and pushes to `main`. Production SSH deployment is available after configuring the server connection secrets and enabling `DEPLOY_ENABLED=true`. See [CI/CD setup and data-preserving deployment](docs/CI-CD.md) for the exact settings, prerequisites, backup behavior and failure recovery. Deployment never seeds or resets the live database.

## Repository contents

Source code, migrations, seed data, dependency lockfiles, public design assets, and compiled frontend bundles are included. Local `.env` files, database dumps, uploaded media, student documents, runtime caches/logs, dependencies, and ZIP archives are excluded. Back up databases and uploaded/private files separately.

## Updating a live installation without replacing student data

- Keep the production database and `.env` on the server. Git does not contain student records, enrollment/payment data, or admin-created course records.
- Preserve `storage/` and `public/assets/uploads/` across every deployment. With release directories or containers, mount/link both to persistent shared directories outside each release.
- Take a database and upload backup before deploying. Install locked dependencies using `composer install --no-dev --optimize-autoloader` and run `php artisan migrate --force` for incremental schema changes. Review new migrations before applying them.
- Never run `migrate:fresh`, `db:wipe`, demo seeders, or catalogue seeders on a populated production database as part of routine deployment.
- Do not run cleanup or synchronization commands that delete ignored runtime files (for example `git clean -fdx` or a deployment sync with deletion against upload directories).
- Run `php artisan optimize:clear` after updating code, then restart any workers as required. Existing uploaded files and database records must remain in place.

To prevent accidental upload commits, enable the included repository hook after cloning with `git config core.hooksPath .githooks`. It runs `node tools/check-repository-data.mjs` before commits and rejects tracked runtime data, uploads, credentials and database dumps. Static design images belong in `public/assets/images/`; admin/user uploads belong in the excluded upload/private-storage directories.
