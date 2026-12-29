<?php

// Draws the picture again and saves it as WebP. Hidden code and location data stay behind.
function save_image(string $from, string $to, int $longestSide = 2000): void
{
    [$width, $height] = @getimagesize($from) ?: [0, 0];
    if ($width < 1 || $height < 1 || $width * $height > MAX_PIXELS) {
        throw new UploadProblem('The picture is damaged or has too many pixels.');
    }
    $image = @imagecreatefromstring(file_get_contents($from));
    if ($image === false) {
        throw new UploadProblem('The picture cannot be read.');
    }

    $scale = min(1, $longestSide / max($width, $height));
    $small = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
    imagealphablending($small, false);
    imagesavealpha($small, true);
    imagecopyresampled($small, $image, 0, 0, 0, 0, imagesx($small), imagesy($small), $width, $height);

    $small = turn_upright($small, $from);
    if (!imagewebp($small, $to, 82)) {
        throw new UploadProblem('The server could not save the picture.');
    }
}

// Phones save the picture as the sensor saw it and only note how to turn it.
function turn_upright(GdImage $image, string $from): GdImage
{
    $orientation = exif_imagetype($from) === IMAGETYPE_JPEG ? (@exif_read_data($from)['Orientation'] ?? 1) : 1;
    $degrees = match ($orientation) {
        3 => 180,
        6 => 270,
        8 => 90,
        default => 0,
    };
    return $degrees === 0 ? $image : imagerotate($image, $degrees, 0);
}
