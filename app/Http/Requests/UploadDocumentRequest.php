<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        $project = $this->route('project');
        $projectId = $project instanceof \App\Models\Project ? $project->id : $project;

        // Superadmin and Admin have access to upload to any project
        if ($user->isSuperadmin() || $user->isAdmin()) {
            return true;
        }

        // Regular User must be assigned to the project
        return $user->projects()->where('projects.id', $projectId)->exists();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,jpg,jpeg,png',
                'max:10240', // 10MB max size
                function ($attribute, $value, $fail) {
                    $user = $this->user();
                    $project = $this->route('project');
                    $projectId = $project instanceof \App\Models\Project ? $project->id : $project;

                    if ($user->isUser()) {
                        $count = \App\Models\Document::where('project_id', $projectId)
                            ->where('uploaded_by', $user->id)
                            ->count();

                        if ($count >= 10) {
                            $fail('You have reached the upload limit of 10 documents for this project.');
                        }
                    }
                }
            ]
        ];
    }
}
