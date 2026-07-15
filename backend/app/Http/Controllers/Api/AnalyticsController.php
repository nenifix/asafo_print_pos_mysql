<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;

class AnalyticsController extends Controller
{
    public function __invoke(AnalyticsService $analytics)
    {
        return response()->json($analytics->snapshot());
    }
}
