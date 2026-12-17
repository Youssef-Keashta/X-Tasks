<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Builds the JSON envelope used by every API response (SRS and API > API conventions).
 *
 * Shared by the ApiResponse trait (controllers) and the exception renderers in
 * bootstrap/app.php, so success and error shapes cannot drift apart.
 */
final class ApiEnvelope
{
    /**
     * A success response: {"status":"success","message":...,"data":...}.
     */
    public static function success(mixed $data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            // Translated through Laravel's lang files when a translation exists; otherwise returned as written.
            'message' => __($message),
            'data' => $data,
        ], $status);
    }

    /**
     * A page of results: `data` is the list, `meta` is the pagination state plus any extra keys
     * (for example `unread_count` on the notifications list).
     *
     * @param  class-string<JsonResource>  $resource
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        string $resource,
        array $extraMeta = [],
        string $message = 'Success',
    ): JsonResponse {
        return response()->json([
            'status' => 'success',
            'message' => __($message),
            'data' => $resource::collection($paginator->getCollection()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'has_more' => $paginator->hasMorePages(),
            ] + $extraMeta,
        ]);
    }

    /**
     * An error response: {"status":"error","code":...,"message":...,"errors":...}.
     *
     * `code` is the machine-readable value the Flutter app switches on (for example
     * `invalid_transition`); two errors can share an HTTP status but never a code.
     * `errors` is added only when there are field errors (422).
     *
     * @param  array<string, array<int, string>>  $errors
     */
    public static function error(string $code, string $message, int $status, array $errors = []): JsonResponse
    {
        $body = [
            'status' => 'error',
            'code' => $code,
            'message' => __($message),
        ];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
