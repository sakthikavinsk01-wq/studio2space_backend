<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_name',
        'location',
        'project_type',
        'start_date',
        'end_date',
        'steel_used',
        'cement_brand',
        'concrete_rmc_detail',
        'paint_brand',
        'electrical_switch_brand',
        'electrical_wire_brand',
        'plumbing_brand',
        'materials_used',
        'status',
        'description',
        'created_by',
    ];

    /**
     * The superadmin who created the project
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Admins and users/clients assigned to this project
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'project_user');
    }

    /**
     * Workers on this project
     */
    public function workers()
    {
        return $this->hasMany(Worker::class);
    }

    /**
     * WorkersInfo / Specialized project contacts
     */
    public function workersInfo()
    {
        return $this->hasOne(WorkersInfo::class);
    }

    /**
     * Documents uploaded to this project
     */
    public function documents()
    {
        return $this->hasMany(Document::class);
    }
}
