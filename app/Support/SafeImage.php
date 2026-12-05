<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Simpan gambar upload dengan aman: nama acak, disk privat, dan di-encode ulang (membuang payload/EXIF tersembunyi). */
class SafeImage
{
    public static function store(UploadedFile $file, string $dir, string $format = 'jpg', string $field = 'image'): string
    {
        $realPath = $file->getRealPath();
        $raw = $realPath && is_readable($realPath) ? (string) file_get_contents($realPath) : '';
        if ($raw === '') {
            throw ValidationException::withMessages([$field => 'File gambar tidak dapat dibaca.']);
        }

        $name = trim($dir, '/').'/'.Str::uuid();

        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($raw)) !== false) {
            $info = @getimagesizefromstring($raw);
            $isJpeg = ($info[2] ?? null) === IMAGETYPE_JPEG;
            unset($raw);

            ob_start();
            if ($format === 'png') {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                imagepng($img, null, 6);
                $name .= '.png';
            } elseif ($isJpeg) {
                imagejpeg($img, null, 88);
                $name .= '.jpg';
            } else {
                $w = imagesx($img);
                $h = imagesy($img);
                $bg = imagecreatetruecolor($w, $h);          // latar putih bila PNG/WebP transparan
                imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
                imagecopy($bg, $img, 0, 0, 0, 0, $w, $h);
                imagejpeg($bg, null, 88);
                imagedestroy($bg);
                $name .= '.jpg';
            }
            $data = (string) ob_get_clean();
            imagedestroy($img);
            self::putOrFail($name, $data);

            return $name;
        }

        $ext = in_array($file->guessExtension(), ['jpg', 'jpeg', 'png', 'webp'], true) ? $file->guessExtension() : null;
        if (! $ext || @getimagesizefromstring($raw) === false) {
            throw ValidationException::withMessages([$field => 'File bukan gambar yang valid.']);
        }
        $name .= '.'.$ext;
        self::putOrFail($name, $raw);

        return $name;
    }

    /**
     * Ambil dan kirim gambar dari storage tanpa HeadObject/StreamedResponse berulang
     * agar kompatibel dengan S3-compatible storage (mis. Supabase Storage) di Vercel.
     */
    public static function response(string $path): Response
    {
        try {
            $contents = Storage::disk()->get($path);
        } catch (\Throwable $e) {
            report($e);
            abort(404);
        }

        abort_if($contents === null || $contents === '', 404);

        return response($contents, 200, [
            'Content-Type' => self::detectMimeType($contents, $path),
            'Content-Length' => (string) strlen($contents),
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
        ]);
    }

    private static function putOrFail(string $path, string $data): void
    {
        if (! Storage::disk()->put($path, $data)) {
            throw new \RuntimeException("Gagal menyimpan file gambar ke storage [{$path}].");
        }
    }

    private static function detectMimeType(string $contents, string $path): string
    {
        if (class_exists(\finfo::class)) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
            if (is_string($mime) && $mime !== '' && $mime !== 'application/octet-stream') {
                return $mime;
            }
        }

        $info = @getimagesizefromstring($contents);
        if (is_array($info) && ! empty($info['mime'])) {
            return $info['mime'];
        }

        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }
}
