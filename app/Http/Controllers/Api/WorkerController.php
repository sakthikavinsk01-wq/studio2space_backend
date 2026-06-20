<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Worker;
use App\Models\Project;

class WorkerController extends Controller
{
    /**
     * Display a listing of workers.
     */
    public function index(Request $request)
    {
        $request->validate([
            'project_id' => 'nullable|exists:projects,id'
        ]);

        $projectId = $request->project_id;

        if ($projectId) {
            // Check project assignment authorization
            $user = $request->user();
            if (!$user->isSuperadmin() && !$user->isAdmin()) {
                $isAssigned = $user->projects()->where('projects.id', $projectId)->exists();
                if (!$isAssigned) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Forbidden. You are not assigned to this project.'
                    ], 403);
                }
            }
            $workers = Worker::where('project_id', $projectId)->latest()->get();
        } else {
            // Only superadmins or admins can view all workers across all projects
            $user = $request->user();
            if (!$user->isSuperadmin() && !$user->isAdmin()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized. Must filter by assigned project_id.'
                ], 403);
            }
            $workers = Worker::with('project')->latest()->get();
        }

        return response()->json([
            'status' => 'success',
            'workers' => $workers
        ], 200);
    }

    /**
     * Store a newly created worker (Superadmin only).
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can create workers.'
            ], 403);
        }

        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'worker_name' => 'required|string|max:255',
            'skill_trade' => 'required|string|max:255',
            'daily_wage' => 'required|integer|min:0',
            'contact_info' => 'nullable|string|max:255',
        ]);

        $worker = Worker::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Worker created successfully',
            'worker' => $worker
        ], 201);
    }

    /**
     * Display the specified worker.
     */
    public function show(Request $request, $id)
    {
        $worker = Worker::with('project')->find($id);

        if (!$worker) {
            return response()->json([
                'status' => 'error',
                'message' => 'Worker not found.'
            ], 404);
        }

        // Authorization check
        $user = $request->user();
        if (!$user->isSuperadmin() && !$user->isAdmin()) {
            $isAssigned = $user->projects()->where('projects.id', $worker->project_id)->exists();
            if (!$isAssigned) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Forbidden.'
                ], 403);
            }
        }

        return response()->json([
            'status' => 'success',
            'worker' => $worker
        ], 200);
    }

    /**
     * Update the specified worker (Superadmin only).
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can update workers.'
            ], 403);
        }

        $worker = Worker::find($id);
        if (!$worker) {
            return response()->json([
                'status' => 'error',
                'message' => 'Worker not found.'
            ], 404);
        }

        $validated = $request->validate([
            'worker_name' => 'sometimes|required|string|max:255',
            'skill_trade' => 'sometimes|required|string|max:255',
            'daily_wage' => 'sometimes|required|integer|min:0',
            'contact_info' => 'nullable|string|max:255',
        ]);

        $worker->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Worker updated successfully',
            'worker' => $worker
        ], 200);
    }

    /**
     * Remove the specified worker (Superadmin only).
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can delete workers.'
            ], 403);
        }

        $worker = Worker::find($id);
        if (!$worker) {
            return response()->json([
                'status' => 'error',
                'message' => 'Worker not found.'
            ], 404);
        }

        $worker->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Worker deleted successfully'
        ], 200);
    }
}
