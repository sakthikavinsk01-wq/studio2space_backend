<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'uploaded_by',
        'file_path',
        'file_type',
        'file_size',
    ];

    /**
     * Appended attribute for absolute file URL
     */
    protected $appends = ['file_url'];

    /**
     * Get the project this document belongs to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the user who uploaded the document
     */
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the public URL to access the file
     */
    public function getFileUrlAttribute()
    {
        return asset(Storage::url($this->file_path));
    }
}
