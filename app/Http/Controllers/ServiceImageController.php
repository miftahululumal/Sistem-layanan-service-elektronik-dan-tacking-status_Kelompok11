<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadImageRequest;
use App\Models\ServiceImage;
use App\Models\ServiceOrder;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ServiceImageController extends Controller
{
    /** Unggah foto: admin (order.manage) atau teknisi yang sedang ditugaskan (work). */
    public function store(UploadImageRequest $request, ServiceOrder $order, ImageService $images)
    {
        $user = $request->user();
        abort_unless(
            ($user->can('order.manage') && Gate::allows('manage', $order)) ||
            ($user->can('image.upload') && Gate::allows('work', $order)),
            403
        );

        $images->store($order, $request->file('image'), $user, \App\Enums\ImageType::from($request->image_type), $request->caption);

        return back()->with('status', 'Foto berhasil diunggah.');
    }

    /** Foto dilayani lewat controller (disk privat) setelah lolos policy. */
    public function show(Request $request, int $image): Response
    {
        $img = ServiceImage::with('serviceOrder.customer')->findOrFail($image);
        Gate::authorize('view', $img);

        abort_unless(Storage::disk('local')->exists($img->image_path), 404);

        return Storage::disk('local')->response($img->image_path, null, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
        ]);
    }
}
