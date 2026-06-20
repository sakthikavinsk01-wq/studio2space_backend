<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Project;
use App\Models\WorkersInfo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can view all users.'
            ], 403);
        }

        $users = User::latest()->get();
        return response()->json([
            'status' => 'success',
            'users' => $users
        ], 200);
    }

    /**
     * Store a newly created user (Client/Admin).
     * Supports full wizard creation: Client + Project + WorkersInfo.
     */
    public function store(Request $request)
    {
        $currentUser = $request->user();
        if (!$currentUser->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can create users.'
            ], 403);
        }

        $validated = $request->validate([
            // User Details
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string',
            'alternate_phone_number' => 'nullable|string|max:255',
            'email' => 'nullable|email',
            'password' => 'required|string|min:6',
            'role' => 'required|string|in:superadmin,admin,user',
            'profile_picture_file' => 'nullable|image|max:5120', // Max 5MB image

            // Project Details (Optional, for Multi-step Wizard creation)
            'create_project' => 'nullable|boolean',
            'project_name' => 'required_if:create_project,true|string|max:255',
            'location' => 'required_if:create_project,true|string|max:255',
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

            // Workers Info Details (Optional, part of step 3 contacts)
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

            // Find existing user by phone number
            $user = User::where('phone_number', $validated['phone_number'])->first();

            if ($user) {
                // Verify email is not already taken by ANOTHER user
                if (!empty($validated['email'])) {
                    $emailConflict = User::where('email', $validated['email'])
                        ->where('id', '!=', $user->id)
                        ->exists();
                    if ($emailConflict) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'The email id is already taken.',
                            'errors' => [
                                'email' => ['The email id is already taken.']
                            ]
                        ], 422);
                    }
                }

                // Update details of the existing user
                $user->name = $validated['name'];
                if (!empty($validated['alternate_phone_number'])) {
                    $user->alternate_phone_number = $validated['alternate_phone_number'];
                }
                if (!empty($validated['email'])) {
                    $user->email = $validated['email'];
                }
                $user->password = Hash::make($validated['password']);

                if ($request->hasFile('profile_picture_file')) {
                    // Delete old profile picture
                    if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
                        Storage::disk('public')->delete($user->profile_picture);
                    }
                    $file = $request->file('profile_picture_file');
                    $user->profile_picture = $file->store('profiles', 'public');
                }
                $user->save();

            } else {
                // Verify email is not taken by anyone
                if (!empty($validated['email'])) {
                    $emailConflict = User::where('email', $validated['email'])->exists();
                    if ($emailConflict) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'The email id is already taken.',
                            'errors' => [
                                'email' => ['The email id is already taken.']
                            ]
                        ], 422);
                    }
                }

                // Handle user profile picture upload
                $profilePicturePath = null;
                if ($request->hasFile('profile_picture_file')) {
                    $file = $request->file('profile_picture_file');
                    $profilePicturePath = $file->store('profiles', 'public');
                }

                // Create the User
                $user = User::create([
                    'name' => $validated['name'],
                    'phone_number' => $validated['phone_number'],
                    'alternate_phone_number' => $validated['alternate_phone_number'] ?? null,
                    'email' => $validated['email'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'role' => $validated['role'],
                    'profile_picture' => $profilePicturePath,
                ]);
            }

            // Check if we need to create and link a Project (step 2 & 3 wizard)
            if ($request->input('create_project') == true) {
                // Create Project
                $project = Project::create([
                    'project_name' => $validated['project_name'],
                    'location' => $validated['location'],
                    'project_type' => $validated['project_type'] ?? null,
                    'start_date' => $validated['start_date'] ?? null,
                    'end_date' => $validated['end_date'] ?? null,
                    'steel_used' => $validated['steel_used'] ?? null,
                    'cement_brand' => $validated['cement_brand'] ?? null,
                    'concrete_rmc_detail' => $validated['concrete_rmc_detail'] ?? null,
                    'paint_brand' => $validated['paint_brand'] ?? null,
                    'electrical_switch_brand' => $validated['electrical_switch_brand'] ?? null,
                    'electrical_wire_brand' => $validated['electrical_wire_brand'] ?? null,
                    'plumbing_brand' => $validated['plumbing_brand'] ?? null,
                    'materials_used' => $validated['materials_used'] ?? null,
                    'status' => $validated['status'] ?? 'Ongoing',
                    'description' => $validated['description'] ?? null,
                    'created_by' => $currentUser->id,
                ]);

                // Assign the newly created User to this Project
                $project->users()->attach($user->id);

                // Create WorkersInfo if provided
                $workersInfoData = $request->input('workers_info', []);
                $workersInfoData['project_id'] = $project->id;
                WorkersInfo::create($workersInfoData);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'User created successfully',
                'user' => $user,
                'project' => isset($project) ? $project->load('workersInfo') : null
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified user.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.'
            ], 403);
        }

        $targetUser = User::with('projects')->find($id);
        if (!$targetUser) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'user' => $targetUser
        ], 200);
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, $id)
    {
        $currentUser = $request->user();
        if (!$currentUser->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.'
            ], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found.'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone_number' => 'sometimes|required|string|unique:users,phone_number,' . $user->id,
            'alternate_phone_number' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'role' => 'sometimes|required|string|in:superadmin,admin,user',
            'profile_picture_file' => 'nullable|image|max:5120',
        ]);

        try {
            DB::beginTransaction();

            if ($request->hasFile('profile_picture_file')) {
                // Delete old profile picture if exists
                if ($user->profile_picture) {
                    Storage::disk('public')->delete($user->profile_picture);
                }
                $file = $request->file('profile_picture_file');
                $user->profile_picture = $file->store('profiles', 'public');
            }

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->fill(array_filter($validated, function ($key) {
                return $key !== 'password' && $key !== 'profile_picture_file';
            }, ARRAY_FILTER_USE_KEY));

            $user->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'User updated successfully',
                'user' => $user
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified user.
     */
    public function destroy(Request $request, $id)
    {
        $currentUser = $request->user();
        if (!$currentUser->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.'
            ], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found.'
            ], 404);
        }

        // Delete profile picture
        if ($user->profile_picture) {
            Storage::disk('public')->delete($user->profile_picture);
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'User deleted successfully'
        ], 200);
    }
}
