<?php
// Server-side only: credentials stay in the server environment, never Actions logs.
use Illuminate\Contracts\Console\Kernel;

$root = getenv('NCSA_APP_PATH') ?: dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || count($argv) !== 2) {
    fwrite(STDERR, "Usage: php tools/deployment-db-backup.php /private/backup/database.sql\n");
    exit(1);
}
$connection = $app['db']->connection()->getConfig();
if (($connection['driver'] ?? '') !== 'mysql') {
    fwrite(STDERR, "Production backup requires a MySQL/MariaDB connection.\n");
    exit(1);
}
$directory = realpath(dirname($argv[1]));
$output = $directory ? $directory.DIRECTORY_SEPARATOR.basename($argv[1]) : null;
$public = realpath(public_path());
if (!$directory || !$output || file_exists($output) ||
    ($public && ($directory === $public || strpos($directory, $public.DIRECTORY_SEPARATOR) === 0))) {
    fwrite(STDERR, "Backup destination must be a new file in an existing private directory.\n");
    exit(1);
}
umask(0077);
$defaults = tempnam($directory, '.mysql-');
if (!$defaults) exit(1);
chmod($defaults, 0600);
$escape = static fn($value) => '"'.str_replace(["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', '\\r'], (string)$value).'"';
$exitCode = 0;
try {
    $ini = "[client]\n";
    foreach (['host'=>'host','port'=>'port','username'=>'user','password'=>'password','unix_socket'=>'socket'] as $key=>$option) {
        if (isset($connection[$key]) && $connection[$key] !== '') $ini .= $option.'='.$escape($connection[$key])."\n";
    }
    if (file_put_contents($defaults, $ini) === false) throw new RuntimeException();
    $command = ['mysqldump', '--defaults-extra-file='.$defaults, '--single-transaction', '--quick', '--skip-lock-tables', '--hex-blob', '--no-tablespaces', '--databases', $connection['database']];
    $process = proc_open($command, [0=>['pipe','r'],1=>['file',$output,'x'],2=>['pipe','w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException();
    fclose($pipes[0]);
    // Never echo provider/connection errors, which may include connection information.
    stream_get_contents($pipes[2]); fclose($pipes[2]);
    if (proc_close($process) !== 0 || !is_file($output) || filesize($output) === 0) throw new RuntimeException();
    chmod($output, 0600);
    echo "Database backup completed.\n";
} catch (Throwable $e) {
    if (is_file($output)) unlink($output);
    fwrite(STDERR, "Database backup failed. Deployment stopped. Check server dump permissions/configuration.\n");
    $exitCode = 1;
} finally {
    if (is_file($defaults)) unlink($defaults);
}
exit($exitCode);
