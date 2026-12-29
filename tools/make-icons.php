<?php

/**
 * One-off generator ikon PWA Y-POS (GD). Jalankan: php tools/make-icons.php
 * Hasil: public/icons/icon-192.png, icon-512.png, icon-maskable-512.png, apple-touch-icon.png
 */
$dir = __DIR__.'/../public/icons';

if (! is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$blue = [0x25, 0x63, 0xEB];
$white = [0xFF, 0xFF, 0xFF];

/**
 * Gambar monogram "Y" putih di tengah kanvas biru.
 */
$make = function (int $size, bool $maskable) use ($blue, $white) {
    $img = imagecreatetruecolor($size, $size);
    imagesavealpha($img, true);

    $bg = imagecolorallocate($img, $blue[0], $blue[1], $blue[2]);
    $fg = imagecolorallocate($img, $white[0], $white[1], $white[2]);

    if ($maskable) {
        imagefilledrectangle($img, 0, 0, $size, $size, $bg);
    } else {
        // Sudut membulat (radius ~22%): isi transparan lalu kotak membulat.
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, $size, $size, $transparent);

        $r = (int) round($size * 0.22);
        imagefilledrectangle($img, $r, 0, $size - $r, $size, $bg);
        imagefilledrectangle($img, 0, $r, $size, $size - $r, $bg);

        foreach ([[$r, $r], [$size - $r, $r], [$r, $size - $r], [$size - $r, $size - $r]] as [$cx, $cy]) {
            imagefilledellipse($img, $cx, $cy, $r * 2, $r * 2, $bg);
        }
    }

    // Skala glyph: 0.56 untuk maskable (safe zone), 0.62 untuk biasa.
    $scale = $maskable ? 0.56 : 0.62;
    $cx = (int) ($size / 2);
    $top = (int) ($size * (0.5 - $scale / 2));
    $bottom = (int) ($size * (0.5 + $scale / 2));
    $armY = (int) ($top + ($bottom - $top) * 0.42);
    $half = (int) ($size * $scale * 0.30);
    $thick = max(4, (int) round($size * 0.075));

    imagesetthickness($img, $thick);
    imageline($img, $cx - $half, $top, $cx, $armY, $fg);
    imageline($img, $cx + $half, $top, $cx, $armY, $fg);
    imageline($img, $cx, $armY, $cx, $bottom, $fg);

    // Tutup ujung garis (round cap sederhana).
    $capR = (int) round($thick / 2);
    imagefilledellipse($img, $cx - $half, $top, $thick, $thick, $fg);
    imagefilledellipse($img, $cx + $half, $top, $thick, $thick, $fg);
    imagefilledellipse($img, $cx, $bottom, $thick, $thick, $fg);
    imagefilledellipse($img, $cx, $armY, $thick, $thick, $fg);

    return $img;
};

$img = $make(192, false);
imagepng($img, $dir.'/icon-192.png', 9);
imagedestroy($img);

$img = $make(512, false);
imagepng($img, $dir.'/icon-512.png', 9);
imagedestroy($img);

$img = $make(512, true);
imagepng($img, $dir.'/icon-maskable-512.png', 9);
imagedestroy($img);

$img = $make(180, false);
imagepng($img, $dir.'/apple-touch-icon.png', 9);
imagedestroy($img);

echo "Icons generated in {$dir}\n";
