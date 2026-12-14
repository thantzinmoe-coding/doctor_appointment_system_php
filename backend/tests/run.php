<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Tests\Architecture\ArchitectureTest;

$root = dirname(__DIR__);
$lintDirs = [$root . '/src', $root . '/public', $root . '/scripts', $root . '/tests'];
$lintFiles = [];
foreach ($lintDirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getExtension() === 'php') {
            $lintFiles[] = $file->getPathname();
        }
    }
}
foreach ($lintFiles as $phpFile) {
    $output = [];
    $code = 0;
    exec('php -l ' . escapeshellarg($phpFile) . ' 2>&1', $output, $code);
    if ($code !== 0) {
        fwrite(STDERR, implode("\n", $output) . "\n");
        exit(1);
    }
}
echo '[PASS] PHP syntax lint passed for ' . count($lintFiles) . " files.\n";

$srcDir = $root . '/src';
$checkedFiles = ArchitectureTest::run($srcDir);
echo "[PASS] ArchitectureTest verified {$checkedFiles} PSR-4 classes with zero boundary violations.\n";

$testFiles = glob(__DIR__ . '/Module/*Test.php') ?: [];
sort($testFiles);
foreach ($testFiles as $testFile) {
    require_once $testFile;
    $className = 'Tests\\Module\\' . basename($testFile, '.php');
    if (class_exists($className) && method_exists($className, 'run')) {
        $assertions = $className::run();
        echo "[PASS] {$className} ({$assertions} assertions)\n";
    }
}

echo "ALL TESTS PASSED.\n";
