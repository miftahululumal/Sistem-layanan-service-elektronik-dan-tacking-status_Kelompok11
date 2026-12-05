<?php

namespace App\Services;

use App\Enums\ImageType;
use App\Models\ServiceImage;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\SafeImage;
use Illuminate\Http\UploadedFile;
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

        $path = SafeImage::store($file, 'service-images/'.$order->id, 'jpg', 'image');

        return $order->images()->create([
            'uploaded_by' => $by->id,
            'image_path' => $path,
            'image_type' => $type,
            'caption' => $caption,
        ]);
    }
}
