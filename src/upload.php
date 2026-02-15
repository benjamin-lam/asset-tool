<?php
$targetDir = "raw/";
$outputDir = "output/";
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image'])) {
    $fileName = basename($_FILES["image"]["name"]);
    $cleanName = pathinfo($fileName, PATHINFO_FILENAME);
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
        // Erstelle den zugehörigen Output-Ordner für die Metadaten
        $folderPath = $outputDir . $cleanName;
        if (!is_dir($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        // Initiale Meta-Datei anlegen
        $metaData = [
            "tag" => isset($_POST['tag']) ? $_POST['tag'] : 'GENERAL',
            "desc" => isset($_POST['desc']) ? $_POST['desc'] : '',
            "created" => date("Y-m-d H:i:s"),
            "log" => ["Initial upload of $fileName"]
        ];
        file_put_contents($folderPath . "/meta.json", json_encode($metaData, JSON_PRETTY_PRINT));

        $message = "<div style='background: #00ff00; color: #000; padding: 10px; margin-bottom: 20px;'>DATEI ERFOLGREICH HOCHGELADEN!</div>";
    } else {
        $message = "<div style='background: #ff0000; color: #fff; padding: 10px; margin-bottom: 20px;'>ERROR BEIM UPLOAD.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Upload // Bildarchiv</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .upload-area { border: 4px dashed var(--primary); padding: 50px; text-align: center; background: #fff; cursor: pointer; transition: 0.3s; }
        .upload-area:hover { border-color: var(--accent); background: #fdfdfd; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; text-transform: uppercase; margin-bottom: 5px; }
        input[type="text"], textarea, select { width: 100%; padding: 10px; border: 2px solid var(--primary); font-family: inherit; }
    </style>
</head>
<body>
<header>
    <div class="container">
        <h1>Neues Asset hochladen</h1>
        <a href="index.php" style="color: #fff; text-decoration: none;">&larr; ZURÜCK ZUR GALLERY</a>
    </div>
</header>

<div class="container">
    <?php echo $message; ?>
    <form action="upload.php" method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label>Bild auswählen</label>
            <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                Dateien hierher ziehen oder klicken
                <input type="file" name="image" id="fileInput" hidden required>
            </div>
        </div>

        <div class="form-group">
            <label>Verwendungszweck (Tag)</label>
            <label>
                <select name="tag">
                    <option value="HERO-IMAGE">HERO-IMAGE</option>
                    <option value="PRODUKTKACHEL">PRODUKTKACHEL</option>
                    <option value="AVATAR">AVATAR</option>
                    <option value="PWA-ICON">PWA-ICON</option>
                    <option value="FAVICON">FAVICON</option>
                </select>
            </label>
        </div>

        <div class="form-group">
            <label>Kurzbeschreibung</label>
            <label>
                <textarea name="desc" rows="3" placeholder="Wofür ist dieses Bild gedacht?"></textarea>
            </label>
        </div>

        <button type="submit" class="btn">Asset Speichern</button>
    </form>
</div>

<script>
    // Einfaches Drag & Drop Feedback
    const area = document.querySelector('.upload-area');
    area.addEventListener('dragover', (e) => { e.preventDefault(); area.style.borderColor = '#ff3e00'; });
    area.addEventListener('dragleave', () => { area.style.borderColor = '#000'; });
    area.addEventListener('drop', (e) => {
        e.preventDefault();
        const files = e.dataTransfer.files;
        document.getElementById('fileInput').files = files;
        area.innerHTML = files[0].name + " bereit zum Upload!";
    });
</script>
</body>
</html>
