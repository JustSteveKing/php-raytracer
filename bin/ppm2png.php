<?php

declare(strict_types=1);

[$script, $input, $output] = $argv;

$data = file_get_contents($input);
preg_match('/^P6\s+(\d+)\s+(\d+)\s+255\s/', $data, $header);
[$all, $width, $height] = array_map('intval', $header);
$offset = strlen($header[0]);

$image = imagecreatetruecolor($width, $height);

for ($y = 0; $y < $height; $y++) {
    for ($x = 0; $x < $width; $x++) {
        $i = $offset + 3 * ($y * $width + $x);
        imagesetpixel($image, $x, $y, imagecolorallocate(
            $image,
            ord($data[$i]),
            ord($data[$i + 1]),
            ord($data[$i + 2]),
        ));
    }
}

imagepng($image, $output);
