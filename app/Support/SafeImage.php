<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Simpan gambar upload dengan aman: nama acak, disk privat, dan di-encode ulang (membuang payload/EXIF tersembunyi). */
class SafeImage
{
    public static function store(UploadedFile $file, string $dir, string $format = 'jpg', string $field = 'image'): string
    {
        $raw = (string) file_get_contents($file->getRealPath());
        $name = trim($dir, '/').'/'.Str::uuid();

        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($raw)) !== false) {
            $w = imagesx($img);
            $h = imagesy($img);

            ob_start();
            if ($format === 'png') {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                imagepng($img, null, 6);
                $name .= '.png';
            } else {
                $bg = imagecreatetruecolor($w, $h);          // latar putih bila PNG transparan
                imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
                imagecopy($bg, $img, 0, 0, 0, 0, $w, $h);
                imagejpeg($bg, null, 88);
                imagedestroy($bg);
                $name .= '.jpg';
            }
            $data = (string) ob_get_clean();
            imagedestroy($img);
            Storage::disk('local')->put($name, $data);

            return $name;
        }

        $ext = in_array($file->guessExtension(), ['jpg', 'jpeg', 'png', 'webp'], true) ? $file->guessExtension() : null;
        if (! $ext || @getimagesizefromstring($raw) === false) {
            throw ValidationException::withMessages([$field => 'File bukan gambar yang valid.']);
        }
        Storage::disk('local')->put($name.'.'.$ext, $raw);

        return $name.'.'.$ext;
    }
}
