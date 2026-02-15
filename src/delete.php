<?php
// delete.php
$rawDir = 'raw/';
$outputDir = 'output/';

if (isset($_GET['file'])) {
    $file = basename($_GET['file']); // Security: Pfad-Traversierung verhindern
    $slug = pathinfo($file, PATHINFO_FILENAME);

    // 1. Original in RAW löschen
    if (file_exists($rawDir . $file)) {
        unlink($rawDir . $file);
    }

    // 2. Output-Ordner rekursiv löschen
    $targetFolder = $outputDir . $slug;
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

    header("Location: index.php?msg=deleted");
    exit;
}
