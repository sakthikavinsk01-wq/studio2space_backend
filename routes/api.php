<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WorkerController;
use App\Http\Controllers\Api\DocumentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth profile & logout
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);

    // Project routes (accessible by all roles, filtered inside controller)
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/dashboard-stats', [ProjectController::class, 'dashboardStats']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    // Document Uploads (accessible by all roles, validated inside UploadDocumentRequest)
    Route::get('/projects/{project}/documents', [DocumentController::class, 'index']);
    Route::post('/projects/{project}/documents', [DocumentController::class, 'store']);

    // Worker listing & detail (accessible by all roles, filtered inside controller)
    Route::get('/workers', [WorkerController::class, 'index']);
    Route::get('/workers/{worker}', [WorkerController::class, 'show']);

    // --- Superadmin Only Routes ---
    Route::middleware('role:superadmin')->group(function () {
        // Project CRUD
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::put('/projects/{project}', [ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);

        // User CRUD (for creating clients, admins, superadmins)
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        // Worker CRUD
        Route::post('/workers', [WorkerController::class, 'store']);
        Route::put('/workers/{worker}', [WorkerController::class, 'update']);
        Route::delete('/workers/{worker}', [WorkerController::class, 'destroy']);

        // Document Deletion
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);
    });
});
