<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

ensure_directory(RAW_DIR);
$files = array_diff(scandir(RAW_DIR), ['.', '..']);
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Bildarchiv // Asset Manager</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .raw-info { background: #eee; padding: 8px; border: 2px solid #000; margin-top: -10px; margin-bottom: 10px; font-size: 0.75rem; font-family: monospace; line-height: 1.2; }
        .card h3 { margin-top: 10px; font-size: 1.1rem; }
        .delete-form { display: inline-flex; margin: 0; }
    </style>
</head>
<body>
<header>
    <div class="container">
        <h1>Bildarchiv</h1>
        <p>POC & MVP ASSET PIPELINE</p>
    </div>
</header>

<div class="container">
    <div class="controls">
        <a href="upload.php" class="btn">+ Upload New</a>
        <button onclick="toggleView('grid')" class="btn btn-alt">Grid</button>
        <button onclick="toggleView('list')" class="btn btn-alt">Liste</button>
    </div>

    <div id="gallery" class="gallery">
        <?php foreach($files as $file):
            $currentFile = RAW_DIR . $file;
            $info = pathinfo($file);
            $metaPath = OUTPUT_DIR . $info['filename'] . '/meta.json';
            $meta = load_json_file($metaPath, ['tag' => 'RAW', 'desc' => 'Keine Beschreibung']);

            $dims = 'N/A';
            $size = '0';
            if (file_exists($currentFile) && !is_dir($currentFile)) {
                $size = (string) round(filesize($currentFile) / 1024, 1);
                $imgData = @getimagesize($currentFile);
                if ($imgData) {
                    $dims = $imgData[0] . 'x' . $imgData[1] . ' px';
                }
            }
            ?>
            <div class="card">
                <span class="tag"><?php echo htmlspecialchars((string) ($meta['tag'] ?? 'RAW'), ENT_QUOTES, 'UTF-8'); ?></span>

                <img src="<?php echo 'raw/' . rawurlencode($file); ?>" alt="Vorschau">

                <div class="raw-info">
                    <strong>RAW SOURCE:</strong><br>
                    <?php echo htmlspecialchars($dims, ENT_QUOTES, 'UTF-8'); ?> | <?php echo htmlspecialchars($size, ENT_QUOTES, 'UTF-8'); ?> KB
                </div>

                <h3><?php echo htmlspecialchars($file, ENT_QUOTES, 'UTF-8'); ?></h3>
                <p><?php echo htmlspecialchars((string) ($meta['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>

                <div class="card-actions" style="display: flex; gap: 10px; margin-top: 15px;">
                    <a href="detail.php?file=<?php echo urlencode($file); ?>" class="btn" style="flex: 1; text-align: center;">Edit & Export</a>

                    <form method="post" action="delete.php" class="delete-form" onsubmit="return confirm('Asset und alle generierten Sets wirklich löschen?');">
                        <input type="hidden" name="file" value="<?php echo htmlspecialchars($file, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn btn-alt" style="color: #ff3e00; border-color: #ff3e00;">🗑️</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<footer>
    &copy; <?php echo date('Y'); ?> Asset Manager - Lokaler Docker LAMP Stack
</footer>

<script>
    function toggleView(view) {
        const g = document.getElementById('gallery');
        if(view === 'list') g.classList.add('list-view');
        else g.classList.remove('list-view');
    }
</script>
</body>
</html>
