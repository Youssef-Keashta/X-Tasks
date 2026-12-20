<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\MyDayService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Return calculated My Day data from SRS and API > 3 My Day numbers. */
class HomeController extends Controller
{
    use ApiResponse;

    /** Show the authenticated user's current working-week completion summary. */
    public function show(Request $request, MyDayService $service): JsonResponse
    {
        return $this->success($service->summary($request->user()));
    }
}
