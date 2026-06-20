<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkersInfo extends Model
{
    use HasFactory;

    protected $table = 'workers_info';

    protected $fillable = [
        'project_id',
        
        'site_supervisor_name',
        'site_supervisor_phone',
        'site_supervisor_alt_phone',
        
        'electrician_name',
        'electrician_phone',
        'electrician_alt_phone',
        
        'plumber_name',
        'plumber_phone',
        'plumber_alt_phone',
        
        'painter_name',
        'painter_phone',
        'painter_alt_phone',
        
        'carpenter_name',
        'carpenter_phone',
        'carpenter_alt_phone',
        
        'tiles_contractor_name',
        'tiles_contractor_phone',
        'tiles_contractor_alt_phone',
        
        'interior_carpenter_name',
        'interior_carpenter_phone',
        'interior_carpenter_alt_phone',
    ];

    /**
     * The project this contact info belongs to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
