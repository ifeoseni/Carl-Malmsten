<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;

/** Turns one large picture into the sizes each screen needs, and finds them again. */
class Imagery
{
    /** name => [width, ratio]. Phones get a taller 4:3 crop, wider screens 16:9. */
    public const SIZES = ['480' => [480, 4 / 3], '800' => [800, 4 / 3], '1200' => [1200, 16 / 9], '1920' => [1920, 16 / 9]];

    public static function path(string $slot, string $size): string
    {
        return config('imagery.dir').'/'.config("imagery.slots.$slot.file")."-$size.webp";
    }

    public static function exists(string $slot): bool
    {
        return config("imagery.slots.$slot") !== null
            && collect(array_keys(self::SIZES))->every(fn ($size) => is_file(public_path(self::path($slot, (string) $size))));
    }

    /** The 1200×630 JPEG that social networks show for a shared link. */
    public static function sharePath(string $slot): string
    {
        return config('imagery.dir').'/'.config("imagery.slots.$slot.file").'-share.jpg';
    }

    public static function save(string $slot, string $bytes): void
    {
        $source = @imagecreatefromstring($bytes) ?: throw new RuntimeException("$slot: that is not a picture.");
        [$w, $h] = [imagesx($source), imagesy($source)];
        File::ensureDirectoryExists(public_path(config('imagery.dir')));

        foreach (self::SIZES as $size => [$width, $ratio]) {
            // Largest centred area with the wanted shape.
            $cropW = (int) min($w, round($h * $ratio));
            $cropH = (int) round($cropW / $ratio);
            $out = imagecreatetruecolor($width, (int) round($width / $ratio));
            imagecopyresampled($out, $source, 0, 0, intdiv($w - $cropW, 2), intdiv($h - $cropH, 2), $width, imagesy($out), $cropW, $cropH);
            imagewebp($out, public_path(self::path($slot, (string) $size)), 74);
        }

        $cropW = (int) min($w, round($h * 1200 / 630));
        $cropH = (int) round($cropW * 630 / 1200);
        $out = imagecreatetruecolor(1200, 630);
        imagecopyresampled($out, $source, 0, 0, intdiv($w - $cropW, 2), intdiv($h - $cropH, 2), 1200, 630, $cropW, $cropH);
        imagejpeg($out, public_path(self::sharePath($slot)), 82);
    }
}
