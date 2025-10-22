<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppBanner;
use Illuminate\Http\JsonResponse;

class BannerController extends Controller
{
    public function index(): JsonResponse
    {
        $banners = AppBanner::query()
            ->where('is_active', true)
            ->where('camara_id', 1)
            ->orderBy('orden')
            ->pluck('imagen_url')
            ->filter()
            ->values();

        return response()->json([
            'data' => $banners,
        ]);
    }
}
