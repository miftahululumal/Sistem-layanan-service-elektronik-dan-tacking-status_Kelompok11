<?php

namespace App\Services;

use App\Enums\ImageType;
use App\Models\ServiceImage;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImageService
{
    public const MAX_PER_ORDER = 20;

    /**
     * File disimpan di disk PRIVAT (bukan public) dengan nama acak, dan gambar di-encode ulang via GD
     * untuk membuang payload tersembunyi (polyglot/EXIF). Akses lewat controller + policy.
     */
    public function store(ServiceOrder $order, UploadedFile $file, User $by, ImageType $type, ?string $caption): ServiceImage
    {
        if ($order->images()->count() >= self::MAX_PER_ORDER) {
            throw ValidationException::withMessages(['image' => 'Jumlah foto maksimum per order tercapai ('.self::MAX_PER_ORDER.').']);
        }

        $raw = file_get_contents($file->getRealPath());
        $path = 'service-images/'.$order->id.'/'.Str::uuid();

        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($raw)) !== false) {
            ob_start();
            imagejpeg($img, null, 85);
            $data = ob_get_clean();
            imagedestroy($img);
            $path .= '.jpg';
            Storage::disk('local')->put($path, $data);
        } else {
            $ext = in_array($file->guessExtension(), ['jpg', 'jpeg', 'png', 'webp'], true) ? $file->guessExtension() : null;
            if (! $ext || @getimagesizefromstring($raw) === false) {
                throw ValidationException::withMessages(['image' => 'File bukan gambar yang valid.']);
            }
            $path .= '.'.$ext;
            Storage::disk('local')->put($path, $raw);
        }

        return $order->images()->create([
            'uploaded_by' => $by->id,
            'image_path' => $path,
            'image_type' => $type,
            'caption' => $caption,
        ]);
    }
}
