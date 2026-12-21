import {execFileSync} from 'node:child_process';

const paths = execFileSync('git', ['ls-files', '-z'], {encoding: 'utf8'}).split('\0').filter(Boolean);
const blocked = paths.filter(path => {
  const name = path.toLowerCase();
  if (name.endsWith('/.gitignore')) return false;
  return name === '.env' || (name.startsWith('.env.') && name !== '.env.example') ||
    /^(?:storage|public\/storage|public\/assets\/uploads|public\/uploads|uploads|tmp|\.composer-local)\//.test(name) ||
    (name.startsWith('bootstrap/cache/') && !name.endsWith('/.gitignore')) ||
    /\.(?:sql|sqlite|sqlite3|zip|bak|log)$/.test(name) ||
    /(?:^|\/)(?:auth\.json|id_rsa|id_ed25519)$/.test(name);
});

if (blocked.length) {
  console.error('Commit blocked: runtime data, uploads, secrets or backups are tracked:\n' + blocked.join('\n'));
  console.error('Keep these files on the server and remove them from the Git index before committing.');
  process.exit(1);
}
console.log(`Repository data check passed (${paths.length} tracked source/design files).`);
