<?php

namespace App\Http\Controllers;

use App\Services\StoreHours;
use Illuminate\Http\JsonResponse;

class StoreStatusController extends Controller
{
    public function show(StoreHours $hours): JsonResponse
    {
        return response()
            ->json($hours->status())
            ->header('Cache-Control', 'no-store');
    }
}
