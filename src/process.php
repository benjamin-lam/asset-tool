<?php
// Einfache Funktion zum Resizen
function generateImage($sourcePath, $destPath, $width, $height, $format = 'webp') {
    list($origW, $origH) = getimagesize($sourcePath);
    $image = imagecreatefromstring(file_get_contents($sourcePath));
    $tmp = imagecreatetruecolor($width, $height);

    // Transparenz erhalten
    imagealphablending($tmp, false);
    imagesavealpha($tmp, true);

    imagecopyresampled($tmp, $image, 0, 0, 0, 0, $width, $height, $origW, $origH);

    if($format == 'webp') imagewebp($tmp, $destPath, 85);
    else imagepng($tmp, $destPath);
}

// Beispiel: Wenn PWA-Set angefordert wird
if (isset($_GET['action']) && $_GET['action'] == 'pwa') {
    $file = $_GET['file'];
    $sizes = [192, 512];
    foreach ($sizes as $size) {
        generateImage("raw/$file", "output/icon-{$size}x{$size}.png", $size, $size, 'png');
    }
    header("Location: index.php?status=done");
}
?>