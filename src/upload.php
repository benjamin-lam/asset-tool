<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$message = '';

ensure_directory(RAW_DIR);
ensure_directory(OUTPUT_DIR);

require_csrf_for_post();

$domains = load_json_file(DOMAIN_FILE, ['Allgemein', 'POC-Default']);

function slugify(string $text): string
{
    $pathInfo = pathinfo($text);
    $filename = $pathInfo['filename'] ?? 'asset';
    $extension = isset($pathInfo['extension']) ? '.' . strtolower($pathInfo['extension']) : '';

    $filename = preg_replace('~[^\pL\d]+~u', '-', $filename);
    if (function_exists('iconv')) {
        $filename = iconv('utf-8', 'us-ascii//TRANSLIT', $filename);
    }
    $filename = preg_replace('~[^-\w]+~', '', (string) $filename);
    $filename = preg_replace('~-+~', '-', (string) $filename);
    $filename = strtolower(trim((string) $filename, '-'));

    return (empty($filename) ? 'asset-' . time() : $filename) . $extension;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    if (!apply_rate_limit('upload', 10, 60)) {
        $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Too many upload requests. Try again in a minute.</div>";
    } else {
        $upload = $_FILES['image'];
        $originalName = (string) ($upload['name'] ?? '');
        $cleanFileName = slugify($originalName);
        $cleanName = pathinfo($cleanFileName, PATHINFO_FILENAME);
        $targetFile = RAW_DIR . $cleanFileName;

        $selectedDomain = trim((string) ($_POST['domain_select'] ?? 'Allgemein'));
        if (isset($_POST['create_new_domain']) && !empty($_POST['new_domain_name'])) {
            $newDomain = trim((string) $_POST['new_domain_name']);
            if (strlen($newDomain) < 3 || strlen($newDomain) > 100) {
                $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Domain name must be 3-100 characters.</div>";
            } elseif (!preg_match('/^[a-zA-Z0-9\-_.]+$/', $newDomain)) {
                $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Invalid domain name format.</div>";
            } else {
                $selectedDomain = $newDomain;
                if (!in_array($selectedDomain, $domains, true)) {
                    $domains[] = $selectedDomain;
                    file_put_contents(DOMAIN_FILE, json_encode($domains, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                }
            }
        }

        if ($message === '') {
            $fileExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $size = (int) ($upload['size'] ?? 0);
            $tmpName = (string) ($upload['tmp_name'] ?? '');
            $uploadError = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);

            if ($uploadError !== UPLOAD_ERR_OK) {
                if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                    $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ File too large (max 10 MB).</div>";
                } elseif ($uploadError === UPLOAD_ERR_NO_FILE) {
                    $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Please select a file to upload.</div>";
                } else {
                    $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Upload failed. Please try again.</div>";
                }
            } elseif ($tmpName === '') {
                $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Upload failed. Temporary file missing.</div>";
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = $finfo ? finfo_file($finfo, $tmpName) : '';
                if ($finfo) {
                    finfo_close($finfo);
                }

                if (!in_array($fileExt, ALLOWED_EXTENSIONS, true) || !in_array((string) $mime, ALLOWED_MIMES, true)) {
                    $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Invalid file type. Allowed: jpg, jpeg, png, webp, svg.</div>";
                } elseif ($size > MAX_UPLOAD_SIZE) {
                    $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ File too large (max 10 MB).</div>";
                } elseif (!move_uploaded_file($tmpName, $targetFile)) {
                    app_log('move_uploaded_file failed for ' . $originalName);
                    $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Upload failed. Please check server logs.</div>";
                } else {
                    $folderPath = OUTPUT_DIR . $cleanName;
                    if (!ensure_directory($folderPath)) {
                        app_log('Failed to create output folder: ' . $folderPath);
                        $message = "<div style='background:#ff3e00;color:#fff;padding:15px;'>❌ Could not create output folder.</div>";
                    } else {
                        $metaData = [
                            'tag' => $selectedDomain,
                            'desc' => htmlspecialchars((string) ($_POST['desc'] ?? ''), ENT_QUOTES, 'UTF-8'),
                            'created' => date('Y-m-d H:i:s'),
                            'log' => ["Initial upload to Domain: {$selectedDomain}"],
                        ];
                        file_put_contents($folderPath . '/meta.json', json_encode($metaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                        $message = "<div style='background:#00ff00;color:#000;padding:15px;border:2px solid #000;'>✔️ ERFOLG: {$cleanFileName} hochgeladen & Projekt '{$selectedDomain}' zugewiesen.</div>";
                    }
                }
            }
        }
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
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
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
                    <option value="<?php echo htmlspecialchars((string) $d, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $d, ENT_QUOTES, 'UTF-8'); ?></option>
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
