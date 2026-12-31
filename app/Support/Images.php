<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** Stores an upload, shrinking very large photographs so pages stay fast. */
class Images
{
    private const MAX_WIDTH = 1600;

    public static function store(UploadedFile $file): string
    {
        $path = 'storage/'.$file->store('uploads', 'public');
        $full = storage_path('app/public/'.substr($path, strlen('storage/')));
        $info = @getimagesize($full);

        if (extension_loaded('gd') && $info && $info[0] > self::MAX_WIDTH && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            // A large phone photograph needs more than the usual 128 MB while it is resized.
            if (($limit = ini_parse_quantity((string) ini_get('memory_limit'))) > 0 && $limit < 384 * 1024 * 1024) {
                ini_set('memory_limit', '384M');
            }
            $source = imagecreatefromstring(file_get_contents($full));
            // Phone cameras record rotation as metadata, which re-encoding would drop.
            $turn = function_exists('exif_read_data') && $info[2] === IMAGETYPE_JPEG ? (@exif_read_data($full)['Orientation'] ?? 1) : 1;
            if ($angle = [3 => 180, 6 => -90, 8 => 90][$turn] ?? 0) {
                $source = imagerotate($source, $angle, 0);
            }
            $small = imagescale($source, self::MAX_WIDTH);
            imagesavealpha($small, true);
            match ($info[2]) {
                IMAGETYPE_PNG => imagepng($small, $full, 9),
                IMAGETYPE_WEBP => imagewebp($small, $full, 82),
                default => imagejpeg($small, $full, 82),
            };
        }

        return $path;
    }
}
