<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\Project;
use App\Http\Requests\UploadDocumentRequest;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * Display a listing of documents for a specific project.
     */
    public function index(Request $request, $projectId)
    {
        $user = $request->user();
        $project = Project::find($projectId);

        if (!$project) {
            return response()->json([
                'status' => 'error',
                'message' => 'Project not found.'
            ], 404);
        }

        // Authorization check
        if (!$user->isSuperadmin() && !$user->isAdmin()) {
            $isAssigned = $user->projects()->where('projects.id', $projectId)->exists();
            if (!$isAssigned) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Forbidden. You are not assigned to this project.'
                ], 403);
            }
        }

        $documents = Document::where('project_id', $projectId)->with('uploader')->latest()->get();

        return response()->json([
            'status' => 'success',
            'documents' => $documents
        ], 200);
    }

    /**
     * Store a newly uploaded document.
     */
    public function store(UploadDocumentRequest $request, $projectId)
    {
        $user = $request->user();
        $project = Project::find($projectId);

        if (!$project) {
            return response()->json([
                'status' => 'error',
                'message' => 'Project not found.'
            ], 404);
        }

        if (!$request->hasFile('file')) {
            return response()->json([
                'status' => 'error',
                'message' => 'No file uploaded.'
            ], 422);
        }

        try {
            $file = $request->file('file');
            
            // Generate distinct filename to prevent conflicts
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            // Store file in public/documents folder
            $path = $file->storeAs('documents/' . $projectId, $filename, 'public');

            // Save record in database
            $document = Document::create([
                'project_id' => $projectId,
                'uploaded_by' => $user->id,
                'file_path' => $path,
                'file_type' => $file->getClientOriginalExtension(),
                'file_size' => $file->getSize(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Document uploaded successfully',
                'document' => $document->load('uploader')
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to upload document: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete the specified document (Superadmin only).
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isSuperadmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only superadmins can delete documents.'
            ], 403);
        }

        $document = Document::find($id);
        if (!$document) {
            return response()->json([
                'status' => 'error',
                'message' => 'Document not found.'
            ], 404);
        }

        // Delete physical file from storage
        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Document deleted successfully'
        ], 200);
    }
}
