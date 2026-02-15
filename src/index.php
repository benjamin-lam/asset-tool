<?php
$rawDir = 'raw/';
$outputDir = 'output/';
$files = array_diff(scandir($rawDir), array('.', '..'));
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Bildarchiv // Asset Manager</title>
    <link rel="stylesheet" href="style.css">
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
            $info = pathinfo($file);
            $metaPath = $outputDir . $info['filename'] . '/meta.json';
            $meta = file_exists($metaPath) ? json_decode(file_get_contents($metaPath), true) : ['tag' => 'RAW', 'desc' => 'Keine Beschreibung'];
            ?>
            <div class="card">
                <span class="tag"><?php echo htmlspecialchars($meta['tag']); ?></span>
                <img src="raw/<?php echo $file; ?>" alt="Vorschau">
                <h3><?php echo $file; ?></h3>
                <p><?php echo htmlspecialchars($meta['desc']); ?></p>
                <a href="detail.php?file=<?php echo urlencode($file); ?>" class="btn">Edit & Export</a>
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
