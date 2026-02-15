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
$meta = json_decode(file_get_contents($metaPath), true);

// FUNKTION: Bild generieren & Loggen
function processImage($source, $dest, $width, $height, $format, &$meta) {
    list($origW, $origH) = getimagesize($source);
    $imgString = file_get_contents($source);
    $srcImg = imagecreatefromstring($imgString);

    // Proportional skalieren (Crop to fit)
    $targetImg = imagecreatetruecolor($width, $height);
    imagealphablending($targetImg, false);
    imagesavealpha($targetImg, true);

    $ratio = max($width / $origW, $height / $origH);
    $h = $height / $ratio;
    $x = ($origW - $width / $ratio) / 2;
    $w = $width / $ratio;

    imagecopyresampled($targetImg, $srcImg, 0, 0, $x, 0, $width, $height, $w, $h);

    $finalName = basename($dest);
    if ($format == 'webp') imagewebp($targetImg, $dest, 85);
    elseif ($format == 'png') imagepng($targetImg, $dest);

    $meta['log'][] = date("Y-m-d H:i:s") . ": Generated $finalName ({$width}x{$height})";
    imagedestroy($targetImg);
    imagedestroy($srcImg);
}

// AKTIONEN VERARBEITEN
if (isset($_POST['action'])) {
    if ($_POST['action'] == 'generate_pwa') {
        $sizes = [192, 512];
        foreach ($sizes as $s) {
            processImage($filePath, $targetFolder . "icon-{$s}x{$s}.png", $s, $s, 'png', $meta);
        }
    } elseif ($_POST['action'] == 'generate_thumb') {
        processImage($filePath, $targetFolder . "thumbnail.webp", 400, 300, 'webp', $meta);
    }
    file_put_contents($metaPath, json_encode($meta, JSON_PRETTY_PRINT));
    $status = "Erfolgreich generiert!";
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Asset Detail // <?php echo $file; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .split { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
        .log-box { background: #000; color: #00ff00; padding: 15px; font-family: monospace; font-size: 0.85rem; max-height: 200px; overflow-y: auto; }
        .preview-large { width: 100%; border: 5px solid #000; }
        .action-card { background: #fff; border: 2px solid #000; padding: 20px; margin-bottom: 20px; }
        .file-list { list-style: none; padding: 0; }
        .file-list li { padding: 5px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
<header>
    <div class="container">
        <h1>Asset: <?php echo htmlspecialchars($slug); ?></h1>
        <a href="index.php" style="color: #fff;">&larr; ZURÜCK</a>
    </div>
</header>

<div class="container">
    <?php if(isset($status)) echo "<p style='color:var(--accent); font-weight:bold;'>$status</p>"; ?>

    <div class="split">
        <div>
            <img src="<?php echo $filePath; ?>" class="preview-large" alt="">
            <h3>Metadaten & Log</h3>
            <div class="log-box">
                <?php foreach(array_reverse($meta['log']) as $entry) echo htmlspecialchars($entry) . "<br>"; ?>
            </div>
        </div>

        <div>
            <div class="action-card">
                <h3>Workflows</h3>
                <form method="post">
                    <button name="action" value="generate_pwa" class="btn">PWA Icon Set (192, 512)</button>
                    <button name="action" value="generate_thumb" class="btn btn-alt">WebP Thumbnail</button>
                </form>
            </div>

            <div class="action-card">
                <h3>Generierte Dateien in /output/<?php echo $slug; ?>/</h3>
                <ul class="file-list">
                    <?php
                    $outFiles = array_diff(scandir($targetFolder), ['.', '..', 'meta.json']);
                    foreach($outFiles as $f): ?>
                        <li>
                            <span><?php echo $f; ?></span>
                            <a href="<?php echo $targetFolder . $f; ?>" target="_blank">View</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
</body>
</html>
