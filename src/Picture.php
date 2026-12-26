<?php

declare(strict_types=1);

namespace Market;

/**
 * Convierte un archivo subido en una imagen limpia del tamaño pedido.
 * La imagen se vuelve a dibujar desde cero: lo que no sea imagen (un script escondido, metadatos con la ubicación) se pierde.
 */
final class Picture
{
    public const MAX_BYTES = 5_000_000;
    private const MAX_PIXELS = 30_000_000;

    /** @return string los bytes de la imagen nueva, en JPEG o WebP */
    public static function redraw(string $path, int $width, int $height, string $format = 'webp'): string
    {
        $info = is_file($path) ? @getimagesize($path) : false;
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || filesize($path) > self::MAX_BYTES) {
            throw new Rejected('Usa una imagen JPG, PNG o WebP de hasta 5 MB.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS || !($original = @imagecreatefromstring((string) file_get_contents($path)))) {
            throw new Rejected('No pude abrir esa imagen. Prueba con una más pequeña.');
        }
        // Se recorta al centro para llenar el tamaño sin deformar
        $scale = max($width / $info[0], $height / $info[1]);
        [$cropWidth, $cropHeight] = [(int) round($width / $scale), (int) round($height / $scale)];
        $picture = imagecreatetruecolor($width, $height);
        imagefill($picture, 0, 0, imagecolorallocate($picture, 255, 255, 255));
        imagecopyresampled($picture, $original, 0, 0, intdiv($info[0] - $cropWidth, 2), intdiv($info[1] - $cropHeight, 2), $width, $height, $cropWidth, $cropHeight);
        ob_start();
        $format === 'webp' ? imagewebp($picture, null, 82) : imagejpeg($picture, null, 85);

        return (string) ob_get_clean();
    }
}
