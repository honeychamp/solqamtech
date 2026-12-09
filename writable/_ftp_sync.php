<?php

declare(strict_types=1);

/**
 * Owner-authorized FTP sync. Never overwrites remote .env.
 */

$host = 'solqamtech.com';
$user = 'solqamtech';
$pass = getenv('FTP_PASS') ?: '';
$localRoot = dirname(__DIR__);

if ($pass === '') {
    fwrite(STDERR, "FTP_PASS missing\n");
    exit(1);
}

$jobs = [
    ['app/Config', '/app/Config', true],
    ['app/Controllers', '/app/Controllers', true],
    ['app/Database', '/app/Database', true],
    ['app/Filters', '/app/Filters', true],
    ['app/Helpers', '/app/Helpers', true],
    ['app/Language', '/app/Language', true],
    ['app/Libraries', '/app/Libraries', true],
    ['app/Models', '/app/Models', true],
    ['app/Views', '/app/Views', true],
    ['public/.htaccess', '/public_html/.htaccess', false],
    ['public/robots.txt', '/public_html/robots.txt', false],
    ['public/index.php', '/public_html/index.php', false],
    ['public/assets/css', '/public_html/assets/css', true],
    ['public/assets/js', '/public_html/assets/js', true],
    ['public/assets/img', '/public_html/assets/img', true],
    ['public/assets/video', '/public_html/assets/video', true],
    ['writable/institute', '/writable/institute', true],
    ['writable/site.json', '/writable/site.json', false],
    ['writable/institute.json', '/writable/institute.json', false],
    ['spark', '/spark', false],
    ['composer.json', '/composer.json', false],
    ['composer.lock', '/composer.lock', false],
    ['preload.php', '/preload.php', false],
];

$conn = ftp_connect($host, 21, 90);
if ($conn === false) {
    fwrite(STDERR, "FTP connect failed\n");
    exit(1);
}
if (! ftp_login($conn, $user, $pass)) {
    fwrite(STDERR, "FTP login failed\n");
    exit(1);
}
ftp_pasv($conn, true);
echo "FTP connected\n";

function ftp_ensure_dir($conn, string $remote): void
{
    $parts = array_values(array_filter(explode('/', trim($remote, '/'))));
    $path  = '';
    foreach ($parts as $part) {
        $path .= '/' . $part;
        @ftp_mkdir($conn, $path);
    }
}

function ftp_put_file($conn, string $local, string $remote): void
{
    $parent = str_replace('\\', '/', dirname($remote));
    if ($parent !== '/' && $parent !== '.') {
        ftp_ensure_dir($conn, $parent);
    }
    if (! ftp_put($conn, $remote, $local, FTP_BINARY)) {
        echo "FAIL {$remote}\n";

        return;
    }
    echo "OK  {$remote}\n";
}

function ftp_put_tree($conn, string $localDir, string $remoteDir): void
{
    ftp_ensure_dir($conn, $remoteDir);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($localDir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        /** @var SplFileInfo $file */
        if (! $file->isFile()) {
            continue;
        }
        if (in_array($file->getFilename(), ['.DS_Store', 'Thumbs.db'], true)) {
            continue;
        }
        $rel    = str_replace('\\', '/', substr($file->getPathname(), strlen($localDir)));
        $remote = rtrim($remoteDir, '/') . $rel;
        ftp_put_file($conn, $file->getPathname(), $remote);
    }
}

foreach ($jobs as [$rel, $remote, $recursive]) {
    $local = $localRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (! file_exists($local)) {
        echo "SKIP missing {$rel}\n";
        continue;
    }
    if ($recursive && is_dir($local)) {
        ftp_put_tree($conn, $local, $remote);
    } elseif (is_file($local)) {
        ftp_put_file($conn, $local, $remote);
    }
}

ftp_close($conn);
echo "DONE\n";
