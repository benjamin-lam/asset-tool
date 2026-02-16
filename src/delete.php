<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (isset($_GET['file'])) {
    $file = basename((string) $_GET['file']);
    $slug = pathinfo($file, PATHINFO_FILENAME);

    $rawRealPath = realpath(RAW_DIR);
    $candidatePath = realpath(RAW_DIR . $file);
    if ($rawRealPath && $candidatePath && strpos($candidatePath, $rawRealPath) === 0 && is_file($candidatePath)) {
        unlink($candidatePath);
    }

    $targetFolder = OUTPUT_DIR . $slug;
    if (is_dir($targetFolder)) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($targetFolder, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $finfo) {
            $todo = ($finfo->isDir() ? 'rmdir' : 'unlink');
            $todo($finfo->getRealPath());
        }
        rmdir($targetFolder);
    }

    header('Location: index.php?msg=deleted');
    exit;
}
