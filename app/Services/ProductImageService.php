<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductImageService
{
    public const DISK = 'public';

    private const DIRECTORY = 'products';

    private const SIZE = 1024;

    private const BACKGROUND = [255, 255, 255];

    public function store(string $sourcePath, string $name): string
    {
        $image = $this->squareCanvas($this->load($sourcePath));
        $path = self::DIRECTORY.'/'.$name;
        $disk = Storage::disk(self::DISK);

        foreach (['avif', 'webp', 'jpg'] as $format) {
            $disk->put("{$path}.{$format}", $this->encode($image, $format));
        }

        return $path;
    }

    private function load(string $sourcePath): GdImage
    {
        $contents = is_file($sourcePath) ? @file_get_contents($sourcePath) : false;
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        return $image ?: throw new RuntimeException("Gambar tidak bisa dibaca: {$sourcePath}");
    }

    private function squareCanvas(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, ...self::BACKGROUND));
        imagecopyresampled($canvas, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);

        return $canvas;
    }

    private function encode(GdImage $image, string $format): string
    {
        ob_start();
        match ($format) {
            'avif' => imageavif($image, null, 60),
            'webp' => imagewebp($image, null, 82),
            'jpg' => imagejpeg($image, null, 85),
        };

        return ob_get_clean();
    }
}
