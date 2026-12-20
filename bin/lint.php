<?php
/**
 * @File Name: Lint - PHP Syntax Checker
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Developer utility — recursively runs `php -l` on all project PHP files and reports syntax errors.
 */
// bin/lint.php — Run: php bin/lint.php
$root = dirname(__DIR__);
$dirs = [$root . '/includes', $root . '/admin', $root . '/api'];
$files = [$root . '/index.php', $root . '/config.php'];
foreach ($dirs as $d) {
    if (!is_dir($d)) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && $f->getExtension() === 'php') $files[] = $f->getPathname();
    }
}
$bad = 0;
foreach ($files as $file) {
    $out = [];
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    if ($code !== 0) { $bad++; echo "ERR: $file\n" . implode("\n", $out) . "\n"; }
}
echo 'Checked ' . count($files) . " files, errors: $bad\n";
exit($bad ? 1 : 0);
