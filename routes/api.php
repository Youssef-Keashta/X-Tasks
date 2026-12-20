<?php

use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CalendarController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\TaskController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware(['auth:sanctum', 'throttle:api']);
Route::get('/me', [AuthController::class, 'me'])->middleware(['auth:sanctum', 'throttle:api']);

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::get('/tasks', [TaskController::class, 'index']);
    Route::get('/home', [HomeController::class, 'show']);
    Route::get('/calendar', [CalendarController::class, 'index']);
    Route::post('/tasks/{task}/attachments', [AttachmentController::class, 'store']);
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show']);
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy']);
    Route::get('/tasks/{task}/feed', [CommentController::class, 'feed']);
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store']);
    Route::patch('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::get('/tasks/{task}', [TaskController::class, 'show']);
    Route::patch('/tasks/{task}', [TaskController::class, 'update']);
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);
    Route::post('/tasks/{task}/subtasks', [TaskController::class, 'storeSubtask']);
    Route::patch('/subtasks/{subtask}', [TaskController::class, 'updateSubtask']);
    Route::delete('/subtasks/{subtask}', [TaskController::class, 'destroySubtask']);
    Route::post('/tasks/{task}/watchers', [TaskController::class, 'storeWatcher']);
    Route::delete('/tasks/{task}/watchers/{userId}', [TaskController::class, 'destroyWatcher']);
    Route::post('/tasks/{task}/submit', [TaskController::class, 'submit']);
    Route::post('/tasks/{task}/approve', [TaskController::class, 'approve']);
    Route::post('/tasks/{task}/request-changes', [TaskController::class, 'requestChanges']);
    Route::post('/tasks/{task}/reopen', [TaskController::class, 'reopen']);
});
