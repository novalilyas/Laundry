<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use Illuminate\Http\JsonResponse;

class LayananApiController extends Controller
{
    /**
     * Get active services, categories, multipliers and addons.
     */
    public function index(): JsonResponse
    {
        $categories = ServiceCategory::with(['services' => function ($query) {
            $query->where('is_active', true);
        }])->get();

        $multipliers = ServiceMultiplier::where('is_active', true)->get();
        $addons = Addon::where('is_active', true)->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'categories' => $categories,
                'multipliers' => $multipliers,
                'addons' => $addons,
            ],
        ]);
    }
}
