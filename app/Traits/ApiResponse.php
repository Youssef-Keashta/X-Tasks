<?php

namespace App\Traits;

use App\Support\ApiEnvelope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Validation\ValidationException;

/**
 * Controller helpers that return the API envelope (SRS and API > API conventions).
 *
 * Thin wrappers over ApiEnvelope. Failures raised outside controllers (policies,
 * Form Requests, missing models, unknown routes) are rendered by bootstrap/app.php
 * through the same ApiEnvelope class.
 */
trait ApiResponse
{
    /**
     * Return a success JSON response.
     */
    protected function success(mixed $data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        return ApiEnvelope::success($data, $message, $status);
    }

    /**
     * Return a 201 response for a newly created resource.
     */
    protected function created(mixed $data = null, string $message = 'Created'): JsonResponse
    {
        return ApiEnvelope::success($data, $message, 201);
    }

    /**
     * A page of results: `data` is the list, `meta` the pagination state.
     *
     * @param  class-string<JsonResource>  $resource
     */
    protected function paginated(LengthAwarePaginator $paginator, string $resource, array $extraMeta = [], string $message = 'Success'): JsonResponse
    {
        return ApiEnvelope::paginated($paginator, $resource, $extraMeta, $message);
    }

    /**
     * Return an error JSON response with a machine-readable `code`.
     *
     * @param  array<string, array<int, string>>  $errors
     */
    protected function error(string $code, string $message, int $status = 400, array $errors = []): JsonResponse
    {
        return ApiEnvelope::error($code, $message, $status, $errors);
    }

    /**
     * Format validation errors (422 validation_failed).
     */
    protected function validationError(ValidationException $e): JsonResponse
    {
        return ApiEnvelope::error('validation_failed', $e->getMessage(), 422, $e->errors());
    }

    /**
     * 401: token missing, expired or revoked.
     */
    protected function unauthorized(string $message = 'Unauthenticated.'): JsonResponse
    {
        return ApiEnvelope::error('unauthenticated', $message, 401);
    }

    /**
     * 403: the person can see the resource but a policy refuses the action.
     */
    protected function forbidden(string $message = 'You are not allowed to do this.'): JsonResponse
    {
        return ApiEnvelope::error('forbidden', $message, 403);
    }

    /**
     * 404: missing, or not visible to this person (SRS: hide tasks they may not see).
     */
    protected function notFound(string $message = 'Not found.'): JsonResponse
    {
        return ApiEnvelope::error('not_found', $message, 404);
    }

    /**
     * 409: the status change is not allowed from the current state (for example approving a task not in Review).
     */
    protected function invalidTransition(string $message = 'This action is not allowed in the current status.'): JsonResponse
    {
        return ApiEnvelope::error('invalid_transition', $message, 409);
    }

    /**
     * 409: completing a stage that is not in progress.
     */
    protected function stageNotActive(string $message = 'This stage is not in progress.'): JsonResponse
    {
        return ApiEnvelope::error('stage_not_active', $message, 409);
    }
}
