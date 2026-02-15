<?php
$rawDir = 'raw/';
$outputDir = 'output/';
$file = isset($_GET['file']) ? $_GET['file'] : '';
$filePath = $rawDir . $file;

if (!$file || !file_exists($filePath)) {
    die("Datei nicht gefunden.");
}

$info = pathinfo($file);
$slug = $info['filename'];
$targetFolder = $outputDir . $slug . "/";
$metaPath = $targetFolder . "meta.json";

// Meta-Daten laden
$meta = file_exists($metaPath) ? json_decode(file_get_contents($metaPath), true) : ['log' => []];

// Workflows laden
$workflowsFile = 'workflows.json';
$workflows = [];
if (file_exists($workflowsFile)) {
    $workflows = json_decode(file_get_contents($workflowsFile), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $workflows = [];
        $status = "⚠️ JSON FEHLER: workflows.json ist nicht valide.";
    }
}

// FUNKTION: Bild generieren
function processImage($source, $dest, $targetW, $targetH, $format, &$meta)
{
    $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
    $finalW = (int)$targetW;
    $finalH = (int)$targetH;

    if ($ext === 'svg') {
        $im = new Imagick();
        $im->setBackgroundColor(new ImagickPixel('transparent'));
        $im->readImage($source);
        $im->thumbnailImage($finalW, $finalH, true);
        $im->setImageFormat($format === 'webp' ? 'webp' : 'png');
        $im->writeImage($dest);
        $im->clear();
        $im->destroy();
    } else {
        list($origW, $origH) = getimagesize($source);
        $srcImg = imagecreatefromstring(file_get_contents($source));
        $targetImg = imagecreatetruecolor($finalW, $finalH);

        imagealphablending($targetImg, false);
        imagesavealpha($targetImg, true);
        imagefill($targetImg, 0, 0, imagecolorallocatealpha($targetImg, 0, 0, 0, 127));

        if ($format === 'png') {
            $ratio = min($finalW / $origW, $finalH / $origH);
            $newW = (int)round($origW * $ratio);
            $newH = (int)round($origH * $ratio);
            $dstX = (int)round(($finalW - $newW) / 2);
            $dstY = (int)round(($finalH - $newH) / 2);
            imagecopyresampled($targetImg, $srcImg, $dstX, $dstY, 0, 0, $newW, $newH, $origW, $origH);
        } else {
            $ratio = max($finalW / $origW, $finalH / $origH);
            $w = $finalW / $ratio;
            $h = $finalH / $ratio;
            $x = (int)round(($origW - $w) / 2);
            $y = (int)round(($origH - $h) / 2);
            imagecopyresampled($targetImg, $srcImg, 0, 0, $x, $y, $finalW, $finalH, (int)round($w), (int)round($h));
        }

        if ($format == 'webp') imagewebp($targetImg, $dest, 85);
        else imagepng($targetImg, $dest);

        imagedestroy($targetImg);
        if (isset($srcImg)) imagedestroy($srcImg);
    }
    $sizeKB = round(filesize($dest) / 1024, 1);
    $meta['log'][] = date("Y-m-d H:i:s") . ": Generated " . basename($dest) . " ({$targetW}x{$targetH}, {$sizeKB} KB)";
}

// ZIP DOWNLOAD LOGIK
if (isset($_GET['download_zip'])) {
    $zipFolder = $_GET['download_zip'];
    $zipPath = $targetFolder . $zipFolder . ".zip";
    $sourcePath = $targetFolder . $zipFolder . "/";

    if (is_dir($sourcePath)) {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            $files = array_diff(scandir($sourcePath), ['.', '..']);
            foreach ($files as $f) $zip->addFile($sourcePath . $f, $f);
            $zip->close();

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $slug . '-' . $zipFolder . '.zip"');
            readfile($zipPath);
            unlink($zipPath);
            exit;
        }
    }
}

// WORKFLOWS AUSFÜHREN
if (isset($_POST['run_workflow'])) {
    $wfKey = $_POST['run_workflow'];
    if (isset($workflows[$wfKey])) {
        $wfFolder = $targetFolder . $wfKey . "/";
        if (!is_dir($wfFolder)) mkdir($wfFolder, 0777, true);

        list($origW, $origH) = getimagesize($filePath);

        foreach ($workflows[$wfKey]['tasks'] as $task) {
            $dest = $wfFolder . $task['suffix'] . "." . $task['fmt'];
            $tW = (!empty($task['w'])) ? $task['w'] : $origW;
            $tH = (!empty($task['h'])) ? $task['h'] : $origH;

            if ($task['fmt'] === 'json') {
                file_put_contents($dest, json_encode(["name" => $slug, "gen" => date("c")], JSON_PRETTY_PRINT));
            } elseif ($task['fmt'] === 'ico') {
                processImage($filePath, $dest, 48, 48, 'png', $meta);
            } else {
                processImage($filePath, $dest, $tW, $tH, $task['fmt'], $meta);
            }
        }
        file_put_contents($metaPath, json_encode($meta, JSON_PRETTY_PRINT));
        $status = "Set '{$workflows[$wfKey]['name']}' generiert!";
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Asset Detail // <?php echo htmlspecialchars($file); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }

        .log-box {
            background: #000;
            color: #00ff00;
            padding: 15px;
            font-family: monospace;
            font-size: 0.85rem;
            max-height: 200px;
            overflow-y: auto;
        }

        .preview-large {
            width: 100%;
            border: 5px solid #000;
            background: #fff;
        }

        .action-card {
            background: #fff;
            border: 2px solid #000;
            padding: 20px;
            margin-bottom: 20px;
        }

        .file-list {
            list-style: none;
            padding: 0;
        }

        .file-list li {
            padding: 5px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
        }

        .btn-small {
            padding: 4px 8px;
            font-size: 0.7rem;
            text-decoration: none;
        }
    </style>
</head>
<body>
<header>
    <div class="container">
        <h1>Asset: <?php echo htmlspecialchars($slug); ?></h1>
        <a href="index.php" style="color: #fff; text-decoration: none;">&larr; ZURÜCK</a>
    </div>
</header>
<div class="container">
    <?php if (isset($status)) echo "<p style='background: #000; color: #00ff00; padding: 10px;'>$status</p>"; ?>
    <div class="split">
        <div>
            <img src="<?php echo $filePath; ?>" class="preview-large">
            <h3>Metadaten & Log</h3>
            <div class="log-box">
                <?php foreach (array_reverse(isset($meta['log']) ? $meta['log'] : []) as $entry) echo htmlspecialchars($entry) . "<br>"; ?>
            </div>
        </div>
        <div>
            <div class="action-card">
                <h3>Workflows</h3>
                <form method="post">
                    <?php foreach ($workflows as $key => $wf): ?>
                        <button name="run_workflow" value="<?php echo $key; ?>" class="btn"
                                style="width:100%; margin-bottom: 8px; text-align: left;">
                            RUN: <?php echo htmlspecialchars($wf['name']); ?>
                        </button>
                    <?php endforeach; ?>
                </form>
            </div>
            <div class="action-card">
                <h3>Output Pipeline</h3>
                <?php
                if (is_dir($targetFolder)) {
                    // Scanne nach Workflow-Unterordnern
                    $subfolders = array_diff(scandir($targetFolder), ['.', '..', 'meta.json']);

                    if (empty($subfolders)) {
                        echo "<p style='color:#666; font-style:italic;'>Noch keine Sets generiert. Nutze die Workflow-Buttons oben.</p>";
                    }

                    foreach ($subfolders as $sub):
                        $subPath = $targetFolder . $sub;
                        if (!is_dir($subPath)) continue;

                        $displayName = isset($workflows[$sub]) ? $workflows[$sub]['name'] : strtoupper($sub);
                        $filesInSub = array_diff(scandir($subPath), ['.', '..']);
                        $fileCount = count($filesInSub);
                        ?>
                        <details style="margin-bottom: 10px; border: 1px solid #000; background: #fafafa;">
                            <summary
                                    style="padding: 10px; cursor: pointer; font-weight: bold; background: #eee; display: flex; justify-content: space-between; align-items: center;">
                                <span>📁 <?php echo htmlspecialchars($displayName); ?> (<?php echo $fileCount; ?> Dateien)</span>
                                <small style="color: var(--accent);">KLICKEN ZUM ÖFFNEN</small>
                            </summary>

                            <div style="padding: 15px; border-top: 1px solid #000; background: #fff;">
                                <ul class="file-list" style="margin-bottom: 15px;">
                                    <?php foreach ($filesInSub as $f):
                                        $fPath = $subPath . '/' . $f;
                                        $fSize = round(filesize($fPath) / 1024, 1);
                                        $fDim = "";
                                        if (getimagesize($fPath)) {
                                            $imgData = getimagesize($fPath);
                                            $fDim = " | {$imgData[0]}x{$imgData[1]} px";
                                        }
                                        ?>
                                        <li>
        <span style="font-family: monospace; font-size: 0.8rem;">
            <strong><?php echo $f; ?></strong>
            <span style="color: #666;">(<?php echo $fSize; ?> KB<?php echo $fDim; ?>)</span>
        </span>
                                            <a href="<?php echo $fPath; ?>" target="_blank"
                                               class="btn btn-small">VIEW</a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <a href="detail.php?file=<?php echo urlencode($file); ?>&download_zip=<?php echo urlencode($sub); ?>"
                                   class="btn btn-small"
                                   style="display: block; width: 100%; text-align: center; text-decoration: none; background: var(--primary);">
                                    GESAMTES SET ALS .ZIP HERUNTERLADEN
                                </a>
                            </div>
                        </details>
                    <?php endforeach;
                }
                ?>
            </div>

        </div>
    </div>
</div>
</body>
</html>
