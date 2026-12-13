<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Helper;

defined('_JEXEC') or die;

/**
 * Skaliert hochgeladene Einsatzbilder und korrigiert dabei die EXIF-Ausrichtung.
 *
 * Handykameras speichern Fotos oft unverändert und vermerken die Drehung nur
 * im EXIF-Feld "Orientation". GD ignoriert dieses Feld und verwirft EXIF beim
 * Speichern — ohne Korrektur erscheinen solche Fotos gedreht.
 */
final class BildHelper
{
    /**
     * Lädt ein Bild, richtet es nach EXIF aus, skaliert es auf maximal
     * $maxW x $maxH und speichert es unter $destPath.
     */
    public static function verarbeiten(string $srcPath, string $destPath, int $maxW, int $maxH, int $quality): void
    {
        if (!function_exists('imagecreatefromjpeg')) {
            return;
        }

        $info = getimagesize($srcPath);

        if ($info === false) {
            return;
        }

        $type = $info[2];

        $src = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($srcPath),
            IMAGETYPE_PNG  => imagecreatefrompng($srcPath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($srcPath) : false,
            IMAGETYPE_GIF  => imagecreatefromgif($srcPath),
            default        => false,
        };

        if ($src === false) {
            return;
        }

        if ($type === IMAGETYPE_JPEG) {
            $src = self::ausrichten($src, self::leseOrientierung($srcPath));
        }

        // Maße nach der Drehung neu lesen (Hoch- und Querformat tauschen ggf.)
        $origW = imagesx($src);
        $origH = imagesy($src);

        $ratio = min($maxW / $origW, $maxH / $origH, 1.0);
        $newW  = max(1, (int) round($origW * $ratio));
        $newH  = max(1, (int) round($origH * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);

        if ($type === IMAGETYPE_PNG) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        } else {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        match ($type) {
            IMAGETYPE_JPEG => imagejpeg($dst, $destPath, $quality),
            IMAGETYPE_PNG  => imagepng($dst, $destPath, (int) min(9, (int) round((100 - $quality) / 11))),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($dst, $destPath, $quality) : imagejpeg($dst, $destPath, $quality),
            IMAGETYPE_GIF  => imagegif($dst, $destPath),
            default        => null,
        };
    }

    /**
     * Liest das EXIF-Feld "Orientation" (1–8). 1 = keine Korrektur nötig.
     */
    private static function leseOrientierung(string $path): int
    {
        if (!function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    }

    /**
     * Dreht bzw. spiegelt das Bild gemäß EXIF-Orientation.
     * imagerotate() dreht gegen den Uhrzeigersinn, -90 also im Uhrzeigersinn.
     */
    private static function ausrichten(\GdImage $img, int $orientation): \GdImage
    {
        if (in_array($orientation, [2, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }

        if (in_array($orientation, [4, 5], true)) {
            imageflip($img, IMG_FLIP_VERTICAL);
        }

        $winkel = match ($orientation) {
            3       => 180,
            5, 6, 7 => -90,
            8       => 90,
            default => 0,
        };

        if ($winkel === 0) {
            return $img;
        }

        $gedreht = imagerotate($img, $winkel, 0);

        return $gedreht === false ? $img : $gedreht;
    }
}
