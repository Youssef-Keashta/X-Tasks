<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calendar\CalendarRequest;
use App\Services\CalendarService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Return the authenticated user's dated tasks from SRS and API > 5 My week. */
class CalendarController extends Controller
{
    use ApiResponse;

    /** List assigned tasks overlapping the validated inclusive date range. */
    public function index(CalendarRequest $request, CalendarService $service): JsonResponse
    {
        return $this->success([
            'tasks' => $service->tasks($request->user(), $request->validated('from'), $request->validated('to')),
            'meetings' => [],
        ]);
    }
}
