<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\WorkersInfo;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    /**
     * Display a listing of projects.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isSuperadmin() || $user->isAdmin()) {
            // Can see all projects
            $projects = Project::with('users')->latest()->get();
        } else {
            // Normal user can only see assigned projects
            $projects = $user->projects()->latest()->get();
        }

        return response()->json([
            'status' => 'success',
            'projects' => $projects
        ], 200);
    }

    /**
     * Get dashboard summary statistics.
     */
    public function dashboardStats(Request $request)
    {
        $user = $request->user();

        if ($user->isSuperadmin() || $user->isAdmin()) {
            $totalProjects = Project::count();
            $ongoingSites = Project::where('status', 'Ongoing')->count();
            $completedCount = Project::where('status', 'Completed')->count();
        } else {
            // Filtered stats for normal user/client based on their assignments
            $assignedProjectIds = $user->projects()->pluck('projects.id');
            $totalProjects = $assignedProjectIds->count();
            $ongoingSites = Project::whereIn('id', $assignedProjectIds)->where('status', 'Ongoing')->count();
            $completedCount = Project::whereIn('id', $assignedProjectIds)->where('status', 'Completed')->count();
        }

        return response()->json([
            'status' => 'success',
            'stats' => [
                'total_projects' => $totalProjects,
                'ongoing_sites' => $ongoingSites,
                'completed_count' => $completedCount
            ]
        ], 200);
    }

    /**
     * Store a newly created project.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can create projects.'
            ], 403);
        }

        $validated = $request->validate([
            'project_name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'project_type' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'steel_used' => 'nullable|string|max:255',
            'cement_brand' => 'nullable|string|max:255',
            'concrete_rmc_detail' => 'nullable|string|max:255',
            'paint_brand' => 'nullable|string|max:255',
            'electrical_switch_brand' => 'nullable|string|max:255',
            'electrical_wire_brand' => 'nullable|string|max:255',
            'plumbing_brand' => 'nullable|string|max:255',
            'materials_used' => 'nullable|string',
            'status' => 'nullable|string|in:Ongoing,Completed,On Hold',
            'description' => 'nullable|string',
            
            // Project assignment
            'assigned_users' => 'nullable|array',
            'assigned_users.*' => 'exists:users,id',

            // Worker Info (contacts)
            'workers_info' => 'nullable|array',
            'workers_info.site_supervisor_name' => 'nullable|string',
            'workers_info.site_supervisor_phone' => 'nullable|string',
            'workers_info.site_supervisor_alt_phone' => 'nullable|string',
            'workers_info.electrician_name' => 'nullable|string',
            'workers_info.electrician_phone' => 'nullable|string',
            'workers_info.electrician_alt_phone' => 'nullable|string',
            'workers_info.plumber_name' => 'nullable|string',
            'workers_info.plumber_phone' => 'nullable|string',
            'workers_info.plumber_alt_phone' => 'nullable|string',
            'workers_info.painter_name' => 'nullable|string',
            'workers_info.painter_phone' => 'nullable|string',
            'workers_info.painter_alt_phone' => 'nullable|string',
            'workers_info.carpenter_name' => 'nullable|string',
            'workers_info.carpenter_phone' => 'nullable|string',
            'workers_info.carpenter_alt_phone' => 'nullable|string',
            'workers_info.tiles_contractor_name' => 'nullable|string',
            'workers_info.tiles_contractor_phone' => 'nullable|string',
            'workers_info.tiles_contractor_alt_phone' => 'nullable|string',
            'workers_info.interior_carpenter_name' => 'nullable|string',
            'workers_info.interior_carpenter_phone' => 'nullable|string',
            'workers_info.interior_carpenter_alt_phone' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Create project
            $validated['created_by'] = $user->id;
            $project = Project::create($validated);

            // Assign users/admins
            if (!empty($request->assigned_users)) {
                $project->users()->sync($request->assigned_users);
            }

            // Create workers info
            $workersInfoData = $request->input('workers_info', []);
            $workersInfoData['project_id'] = $project->id;
            WorkersInfo::create($workersInfoData);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Project created successfully',
                'project' => $project->load('users', 'workersInfo')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified project.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $project = Project::with(['users', 'workers', 'workersInfo', 'documents.uploader'])->find($id);

        if (!$project) {
            return response()->json([
                'status' => 'error',
                'message' => 'Project not found.'
            ], 404);
        }

        // Authorization checks
        if (!$user->isSuperadmin() && !$user->isAdmin()) {
            // Normal user must be assigned to the project
            $isAssigned = $project->users()->where('users.id', $user->id)->exists();
            if (!$isAssigned) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Forbidden. You are not assigned to this project.'
                ], 403);
            }
        }

        return response()->json([
            'status' => 'success',
            'project' => $project
        ], 200);
    }

    /**
     * Update the specified project.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can modify projects.'
            ], 403);
        }

        $project = Project::find($id);
        if (!$project) {
            return response()->json([
                'status' => 'error',
                'message' => 'Project not found.'
            ], 404);
        }

        $validated = $request->validate([
            'project_name' => 'sometimes|required|string|max:255',
            'location' => 'sometimes|required|string|max:255',
            'project_type' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'steel_used' => 'nullable|string|max:255',
            'cement_brand' => 'nullable|string|max:255',
            'concrete_rmc_detail' => 'nullable|string|max:255',
            'paint_brand' => 'nullable|string|max:255',
            'electrical_switch_brand' => 'nullable|string|max:255',
            'electrical_wire_brand' => 'nullable|string|max:255',
            'plumbing_brand' => 'nullable|string|max:255',
            'materials_used' => 'nullable|string',
            'status' => 'sometimes|required|string|in:Ongoing,Completed,On Hold',
            'description' => 'nullable|string',
            
            // Project assignment
            'assigned_users' => 'nullable|array',
            'assigned_users.*' => 'exists:users,id',

            // Worker Info (contacts)
            'workers_info' => 'nullable|array',
            'workers_info.site_supervisor_name' => 'nullable|string',
            'workers_info.site_supervisor_phone' => 'nullable|string',
            'workers_info.site_supervisor_alt_phone' => 'nullable|string',
            'workers_info.electrician_name' => 'nullable|string',
            'workers_info.electrician_phone' => 'nullable|string',
            'workers_info.electrician_alt_phone' => 'nullable|string',
            'workers_info.plumber_name' => 'nullable|string',
            'workers_info.plumber_phone' => 'nullable|string',
            'workers_info.plumber_alt_phone' => 'nullable|string',
            'workers_info.painter_name' => 'nullable|string',
            'workers_info.painter_phone' => 'nullable|string',
            'workers_info.painter_alt_phone' => 'nullable|string',
            'workers_info.carpenter_name' => 'nullable|string',
            'workers_info.carpenter_phone' => 'nullable|string',
            'workers_info.carpenter_alt_phone' => 'nullable|string',
            'workers_info.tiles_contractor_name' => 'nullable|string',
            'workers_info.tiles_contractor_phone' => 'nullable|string',
            'workers_info.tiles_contractor_alt_phone' => 'nullable|string',
            'workers_info.interior_carpenter_name' => 'nullable|string',
            'workers_info.interior_carpenter_phone' => 'nullable|string',
            'workers_info.interior_carpenter_alt_phone' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Update project
            $project->update($validated);

            // Sync assigned users
            if ($request->has('assigned_users')) {
                $project->users()->sync($request->assigned_users);
            }

            // Update workers info
            if ($request->has('workers_info')) {
                $workersInfo = WorkersInfo::firstOrNew(['project_id' => $project->id]);
                $workersInfo->fill($request->input('workers_info'));
                $workersInfo->save();
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Project updated successfully',
                'project' => $project->load('users', 'workersInfo')
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update project: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified project.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can delete projects.'
            ], 403);
        }

        $project = Project::find($id);
        if (!$project) {
            return response()->json([
                'status' => 'error',
                'message' => 'Project not found.'
            ], 404);
        }

        $project->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Project deleted successfully'
        ], 200);
    }
}
