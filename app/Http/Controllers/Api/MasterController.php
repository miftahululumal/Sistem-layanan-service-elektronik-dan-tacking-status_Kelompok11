<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;

class MasterController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'categories' => Category::active()->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::active()->orderBy('name')->get(['id', 'name']),
            'service_types' => ServiceType::active()->orderBy('name')->get(['id', 'name', 'base_price']),
        ]);
    }
}
