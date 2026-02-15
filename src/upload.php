<?php
$targetDir = "raw/";
$outputDir = "output/";
$domainFile = "domains.json";
$message = "";

// 1. Verzeichnisse prüfen/erstellen (Baseline Security)
if (!is_dir($targetDir)) @mkdir($targetDir, 0777, true);
if (!is_dir($outputDir)) @mkdir($outputDir, 0777, true);

// 2. Domains laden
$domains = file_exists($domainFile) ? json_decode(file_get_contents($domainFile), true) : ["Allgemein", "POC-Default"];

// 3. Hilfsfunktion für saubere Dateinamen
function slugify($text) {
    $pathInfo = pathinfo($text);
    $filename = $pathInfo['filename'];
    $extension = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';

    // 1. Alles außer Buchstaben und Zahlen durch Bindestrich ersetzen
    $filename = preg_replace('~[^\pL\d]+~u', '-', $filename);
    // 2. Transliteration (ä -> ae, etc.)
    if (function_exists('iconv')) {
        $filename = iconv('utf-8', 'us-ascii//TRANSLIT', $filename);
    }
    // 3. Alles entfernen, was jetzt noch kein Buchstabe, Zahl oder Bindestrich ist
    $filename = preg_replace('~[^-\w]+~', '', $filename);
    // 4. Mehrfache Bindestriche zu einem machen
    $filename = preg_replace('~-+~', '-', $filename);
    // 5. Trimmen und Kleinschreibung
    $filename = strtolower(trim($filename, '-'));

    return (empty($filename) ? 'asset-' . time() : $filename) . $extension;
}


// 4. Upload Prozess
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image'])) {
    $originalName = $_FILES["image"]["name"];
    $cleanFileName = slugify($originalName);
    $cleanName = pathinfo($cleanFileName, PATHINFO_FILENAME);
    $targetFile = $targetDir . $cleanFileName;

    // Domain/Projekt Logik
    $selectedDomain = $_POST['domain_select'];
    if (isset($_POST['create_new_domain']) && !empty($_POST['new_domain_name'])) {
        $selectedDomain = trim($_POST['new_domain_name']);
        if (!in_array($selectedDomain, $domains)) {
            $domains[] = $selectedDomain;
            file_put_contents($domainFile, json_encode($domains, JSON_PRETTY_PRINT));
        }
    }

    // Versuche Datei zu verschieben
    if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {

        // Ordner in Output erstellen
        $folderPath = $outputDir . $cleanName;
        if (!is_dir($folderPath)) {
            if (!@mkdir($folderPath, 0777, true)) {
                $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ ERROR: Konnte Ordner in $outputDir nicht erstellen. Prüfe Rechte!</div>";
            }
        }

        if (is_dir($folderPath)) {
            $metaData = [
                    "tag" => $selectedDomain,
                    "desc" => isset($_POST['desc']) ? htmlspecialchars($_POST['desc']) : '',
                    "created" => date("Y-m-d H:i:s"),
                    "log" => ["Initial upload to Domain: $selectedDomain"]
            ];
            file_put_contents($folderPath . "/meta.json", json_encode($metaData, JSON_PRETTY_PRINT));

            $message = "<div style='background:#00ff00;color:#000;padding:15px;border:2px solid #000;'>✔️ ERFOLG: $cleanFileName hochgeladen & Projekt '$selectedDomain' zugewiesen.</div>";
        }
    } else {
        // Detaillierte Fehlersuche
        $error = $_FILES['image']['error'];
        $phpError = error_get_last();
        $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>
            ❌ <strong>UPLOAD FEHLGESCHLAGEN</strong><br>
            Docker-Fehlercode: $error <br>
            System-Meldung: " . (isset($phpError['message']) ? $phpError['message'] : 'Keine Schreibrechte auf /raw Ordner') . "<br>
            <em>Tipp: Führe 'sudo chmod -R 777 raw output src' im Terminal aus!</em>
        </div>";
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
        .upload-area { border: 4px dashed var(--primary); padding: 40px; text-align: center; background: #fff; cursor: pointer; transition: 0.2s; }
        .upload-area.has-file { border-style: solid; background: #f0fff4; border-color: #27ae60; }
        .form-group { margin-bottom: 20px; padding: 15px; background: #fff; border: 1px solid #ddd; }
        label { display: block; font-weight: bold; margin-bottom: 8px; font-size: 0.8rem; text-transform: uppercase; }
        input[type="text"], textarea, select { width: 100%; padding: 10px; border: 2px solid var(--primary); font-family: inherit; }
        #file-name-display { display: block; margin-top: 10px; font-weight: bold; color: var(--accent); }
    </style>
</head>
<body>
<header>
    <div class="container">
        <h1>Asset Upload</h1>
        <a href="index.php" style="color:#fff; text-decoration:none;">&larr; ZURÜCK</a>
    </div>
</header>

<div class="container" style="max-width: 700px;">
    <?php echo $message; ?>

    <form action="upload.php" method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label>Bilddatei</label>
            <div class="upload-area" id="drop-zone" onclick="document.getElementById('fileInput').click()">
                <span id="label-text">Datei hierher ziehen oder klicken</span>
                <input type="file" name="image" id="fileInput" hidden required onchange="showFileName(this)">
                <span id="file-name-display"></span>
            </div>
        </div>

        <div class="form-group">
            <label>Domain / Projekt</label>
            <select name="domain_select" id="domain_select">
                <?php foreach($domains as $d): ?>
                    <option value="<?php echo htmlspecialchars($d); ?>"><?php echo htmlspecialchars($d); ?></option>
                <?php endforeach; ?>
            </select>
            <div style="margin-top:10px;">
                <input type="checkbox" name="create_new_domain" id="create_new_domain" onchange="toggleNew(this)">
                <label style="display:inline; text-transform:none;" for="create_new_domain">Neue Domain anlegen</label>
                <div id="new_input_box" style="display:none; margin-top:10px;">
                    <input type="text" name="new_domain_name" placeholder="z.B. neue-domain.de">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label>Beschreibung</label>
            <textarea name="desc" rows="2"></textarea>
        </div>

        <button type="submit" class="btn" style="width:100%;">Asset Speichern</button>
    </form>
</div>

<script>
    function showFileName(input) {
        const display = document.getElementById('file-name-display');
        const label = document.getElementById('label-text');
        const zone = document.getElementById('drop-zone');
        if (input.files && input.files[0]) {
            display.innerText = "Ausgewählt: " + input.files[0].name;
            label.innerText = "Bild bereit:";
            zone.classList.add('has-file');
        }
    }

    function toggleNew(cb) {
        document.getElementById('new_input_box').style.display = cb.checked ? 'block' : 'none';
        document.getElementById('domain_select').disabled = cb.checked;
    }

    // Drag and Drop
    const dz = document.getElementById('drop-zone');
    ['dragover', 'dragenter'].forEach(e => dz.addEventListener(e, (ev) => { ev.preventDefault(); dz.style.borderColor = 'var(--accent)'; }));
    ['dragleave', 'drop'].forEach(e => dz.addEventListener(e, (ev) => { ev.preventDefault(); dz.style.borderColor = 'var(--primary)'; }));
    dz.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        document.getElementById('fileInput').files = files;
        showFileName(document.getElementById('fileInput'));
    });
</script>
</body>
</html>
