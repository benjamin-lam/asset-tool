<?php
$rawDir = 'raw/';
$outputDir = 'output/';

// Sicherstellen, dass der Ordner existiert
if (!is_dir($rawDir)) mkdir($rawDir, 0777, true);
$files = array_diff(scandir($rawDir), array('.', '..'));
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Bildarchiv // Asset Manager</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Kleiner Fix für die Info-Box in der Grid-Ansicht */
        .raw-info {
            background: #eee;
            padding: 8px;
            border: 2px solid #000;
            margin-top: -10px;
            margin-bottom: 10px;
            font-size: 0.75rem;
            font-family: monospace;
            line-height: 1.2;
        }
        .card h3 { margin-top: 10px; font-size: 1.1rem; }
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
            $currentFile = $rawDir . $file;

            // Metadaten laden
            $info = pathinfo($file);
            $metaPath = $outputDir . $info['filename'] . '/meta.json';
            $meta = file_exists($metaPath) ? json_decode(file_get_contents($metaPath), true) : ['tag' => 'RAW', 'desc' => 'Keine Beschreibung'];

            // Datei-Infos sicher auslesen
            $dims = "N/A";
            $size = "0";
            if (file_exists($currentFile) && !is_dir($currentFile)) {
                $size = round(filesize($currentFile) / 1024, 1);
                $imgData = @getimagesize($currentFile);
                if ($imgData) {
                    $dims = $imgData[0] . "x" . $imgData[1] . " px";
                }
            }
            ?>
            <div class="card">
                <span class="tag"><?php echo htmlspecialchars(isset($meta['tag']) ? $meta['tag'] : 'RAW'); ?></span>

                <img src="<?php echo $currentFile; ?>" alt="Vorschau">

                <div class="raw-info">
                    <strong>RAW SOURCE:</strong><br>
                    <?php echo $dims; ?> | <?php echo $size; ?> KB
                </div>

                <h3><?php echo htmlspecialchars($file); ?></h3>
                <p><?php echo htmlspecialchars(isset($meta['desc']) ? $meta['desc'] : ''); ?></p>

                <div class="card-actions" style="display: flex; gap: 10px; margin-top: 15px;">
                    <a href="detail.php?file=<?php echo urlencode($file); ?>" class="btn" style="flex: 1; text-align: center;">Edit & Export</a>

                    <a href="delete.php?file=<?php echo urlencode($file); ?>"
                       class="btn btn-alt"
                       style="color: #ff3e00; border-color: #ff3e00;"
                       onclick="return confirm('Asset und alle generierten Sets wirklich löschen?');">
                        🗑️
                    </a>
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
