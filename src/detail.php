<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

require_csrf_for_post();

$file = isset($_GET['file']) ? basename((string) $_GET['file']) : '';
$rawRealPath = realpath(RAW_DIR);
$filePath = RAW_DIR . $file;
$fileRealPath = realpath($filePath);

if (
    $file === ''
    || !$rawRealPath
    || !$fileRealPath
    || strpos($fileRealPath, $rawRealPath) !== 0
    || !is_file($fileRealPath)
) {
    http_response_code(403);
    exit('Access Denied: Invalid file');
}

$info = pathinfo($file);
$slug = $info['filename'];
$targetFolder = OUTPUT_DIR . $slug . '/';
$metaPath = $targetFolder . 'meta.json';

$meta = load_json_file($metaPath, ['log' => []]);
$workflows = load_json_file(WORKFLOW_FILE, []);
if ($workflows === []) {
    $status = '⚠️ JSON FEHLER: workflows.json ist nicht valide oder leer.';
}

function get_source_dimensions(string $sourcePath): array
{
    $size = @getimagesize($sourcePath);
    if (is_array($size) && isset($size[0], $size[1])) {
        return [(int) $size[0], (int) $size[1]];
    }

    if (class_exists('Imagick')) {
        try {
            $im = new Imagick();
            $im->readImage($sourcePath);
            $geo = $im->getImageGeometry();
            $im->clear();
            $im->destroy();
            if (isset($geo['width'], $geo['height']) && (int) $geo['width'] > 0 && (int) $geo['height'] > 0) {
                return [(int) $geo['width'], (int) $geo['height']];
            }
        } catch (Throwable $e) {
            app_log('Failed to detect dimensions for ' . $sourcePath . ': ' . $e->getMessage());
        }
    }

    return [512, 512];
}

function processImage(string $source, string $dest, int $targetW, int $targetH, string $format, array &$meta): void
{
    $ext = strtolower((string) pathinfo($source, PATHINFO_EXTENSION));

    if ($ext === 'svg') {
        $im = new Imagick();
        $im->setBackgroundColor(new ImagickPixel('transparent'));
        $im->readImage($source);
        $im->thumbnailImage($targetW, $targetH, true);
        $im->setImageFormat($format === 'webp' ? 'webp' : 'png');
        $im->writeImage($dest);
        $im->clear();
        $im->destroy();
    } else {
        [$origW, $origH] = get_source_dimensions($source);
        $srcImg = imagecreatefromstring((string) file_get_contents($source));
        $targetImg = imagecreatetruecolor($targetW, $targetH);

        imagealphablending($targetImg, false);
        imagesavealpha($targetImg, true);
        imagefill($targetImg, 0, 0, imagecolorallocatealpha($targetImg, 0, 0, 0, 127));

        if ($format === 'png') {
            $ratio = min($targetW / $origW, $targetH / $origH);
            $newW = (int) round($origW * $ratio);
            $newH = (int) round($origH * $ratio);
            $dstX = (int) round(($targetW - $newW) / 2);
            $dstY = (int) round(($targetH - $newH) / 2);
            imagecopyresampled($targetImg, $srcImg, $dstX, $dstY, 0, 0, $newW, $newH, $origW, $origH);
        } else {
            $ratio = max($targetW / $origW, $targetH / $origH);
            $w = $targetW / $ratio;
            $h = $targetH / $ratio;
            $x = (int) round(($origW - $w) / 2);
            $y = (int) round(($origH - $h) / 2);
            imagecopyresampled($targetImg, $srcImg, 0, 0, $x, $y, $targetW, $targetH, (int) round($w), (int) round($h));
        }

        if ($format === 'webp') {
            imagewebp($targetImg, $dest, 85);
        } else {
            imagepng($targetImg, $dest);
        }

        imagedestroy($targetImg);
        if (isset($srcImg)) {
            imagedestroy($srcImg);
        }
    }

    $sizeKB = round(filesize($dest) / 1024, 1);
    $meta['log'][] = date('Y-m-d H:i:s') . ': Generated ' . basename($dest) . " ({$targetW}x{$targetH}, {$sizeKB} KB)";
}

if (isset($_GET['download_zip'])) {
    $zipFolder = basename((string) $_GET['download_zip']);
    $zipPath = $targetFolder . $zipFolder . '.zip';
    $sourcePath = $targetFolder . $zipFolder . '/';

    if (is_dir($sourcePath)) {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $files = array_diff(scandir($sourcePath), ['.', '..']);
            foreach ($files as $f) {
                $zip->addFile($sourcePath . $f, $f);
            }
            $zip->close();

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $slug . '-' . $zipFolder . '.zip"');
            readfile($zipPath);
            unlink($zipPath);
            exit;
        }
    }
}

if (isset($_POST['run_workflow'])) {
    if (!apply_rate_limit('workflow_run', 20, 60)) {
        $status = '⚠️ Zu viele Workflow-Requests. Bitte kurz warten.';
    } else {
        $wfKey = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $_POST['run_workflow']);
        if ($wfKey && isset($workflows[$wfKey])) {
            $wfFolder = $targetFolder . $wfKey . '/';
            if (!ensure_directory($wfFolder)) {
                app_log('Failed to create workflow output folder: ' . $wfFolder);
                $status = '❌ Konnte Workflow-Ordner nicht erstellen.';
            } else {
                [$origW, $origH] = get_source_dimensions($fileRealPath);

                foreach ($workflows[$wfKey]['tasks'] as $task) {
                    $dest = $wfFolder . $task['suffix'] . '.' . $task['fmt'];
                    $tW = !empty($task['w']) ? (int) $task['w'] : $origW;
                    $tH = !empty($task['h']) ? (int) $task['h'] : $origH;

                    if ($task['fmt'] === 'json') {
                        file_put_contents($dest, json_encode(['name' => $slug, 'gen' => date('c')], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                    } elseif ($task['fmt'] === 'ico') {
                        processImage($fileRealPath, $dest, 48, 48, 'png', $meta);
                    } else {
                        processImage($fileRealPath, $dest, $tW, $tH, (string) $task['fmt'], $meta);
                    }
                }

                file_put_contents($metaPath, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                $status = "Set '{$workflows[$wfKey]['name']}' generiert!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Asset Detail // <?php echo htmlspecialchars($file, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>.split{display:grid;grid-template-columns:1fr 1fr;gap:40px}.log-box{background:#000;color:#00ff00;padding:15px;font-family:monospace;font-size:.85rem;max-height:220px;overflow-y:auto}.preview-large{width:100%;border:5px solid #000;background:#fff}.action-card{background:#fff;border:2px solid #000;padding:20px;margin-bottom:20px}</style>
</head>
<body>
<header>
    <div class="container">
        <h1>Asset: <?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?></h1>
        <a href="index.php" style="color: #fff; text-decoration: none;">&larr; ZURÜCK</a>
    </div>
</header>
<div class="container">
    <?php if (isset($status)) echo "<p style='background: #000; color: #00ff00; padding: 10px;'>" . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</p>'; ?>
    <div class="split">
        <div>
            <img src="<?php echo 'raw/' . rawurlencode($file); ?>" class="preview-large" alt="Preview">
            <h3>Metadaten & Log</h3>
            <div class="log-box">
                <?php foreach (array_reverse($meta['log'] ?? []) as $entry) echo htmlspecialchars((string) $entry, ENT_QUOTES, 'UTF-8') . "<br>"; ?>
            </div>
        </div>
        <div>
            <div class="action-card">
                <h3>Workflows</h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php foreach ($workflows as $key => $wf): ?>
                        <button name="run_workflow" value="<?php echo htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8'); ?>" class="btn" style="width:100%; margin-bottom: 8px; text-align: left;">
                            RUN: <?php echo htmlspecialchars((string) ($wf['name'] ?? $key), ENT_QUOTES, 'UTF-8'); ?>
                        </button>
                    <?php endforeach; ?>
                </form>
            </div>
            <div class="action-card">
                <h3>Output Pipeline</h3>
                <?php
                if (is_dir($targetFolder)) {
                    $subfolders = array_diff(scandir($targetFolder), ['.', '..', 'meta.json']);

                    if (empty($subfolders)) {
                        echo "<p style='color:#666; font-style:italic;'>Noch keine Sets generiert. Nutze die Workflow-Buttons oben.</p>";
                    }

                    foreach ($subfolders as $sub):
                        $subPath = $targetFolder . $sub;
                        if (!is_dir($subPath)) continue;

                        $displayName = isset($workflows[$sub]) ? $workflows[$sub]['name'] : strtoupper((string) $sub);
                        $filesInSub = array_diff(scandir($subPath), ['.', '..']);
                        ?>
                        <details style="margin-bottom: 10px; border: 1px solid #000; background: #fafafa;">
                            <summary style="padding: 10px; cursor: pointer; font-weight: bold; background: #eee; display: flex; justify-content: space-between; align-items: center;">
                                <span>📁 <?php echo htmlspecialchars((string) $displayName, ENT_QUOTES, 'UTF-8'); ?> (<?php echo count($filesInSub); ?> Dateien)</span>
                                <small style="color: var(--accent);">KLICKEN ZUM ÖFFNEN</small>
                            </summary>

                            <div style="padding: 15px; border-top: 1px solid #000; background: #fff;">
                                <ul style="list-style:none; padding:0; margin-bottom:15px;">
                                    <?php foreach ($filesInSub as $f):
                                        $fPath = $subPath . '/' . $f;
                                        $fSize = round(filesize($fPath) / 1024, 1);
                                        $fDim = '';
                                        $imgData = @getimagesize($fPath);
                                        if ($imgData) {
                                            $fDim = " | {$imgData[0]}x{$imgData[1]} px";
                                        }
                                        ?>
                                        <li style="padding:5px 0; border-bottom:1px solid #eee; display:flex; justify-content:space-between; font-size:.8rem;">
                                            <span style="font-family: monospace;"><strong><?php echo htmlspecialchars((string) $f, ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <span style="color: #666;">(<?php echo $fSize; ?> KB<?php echo htmlspecialchars($fDim, ENT_QUOTES, 'UTF-8'); ?>)</span>
                                            </span>
                                            <a href="<?php echo htmlspecialchars('output/' . rawurlencode($slug) . '/' . rawurlencode((string) $sub) . '/' . rawurlencode((string) $f), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn" style="padding:4px 8px; font-size:.7rem; text-decoration:none;">VIEW</a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <a href="detail.php?file=<?php echo urlencode($file); ?>&download_zip=<?php echo urlencode((string) $sub); ?>" class="btn" style="display:block; width:100%; text-align:center; text-decoration:none; background:var(--primary); padding:6px 10px;">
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
