<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Worker extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'worker_name',
        'skill_trade',
        'daily_wage',
        'contact_info',
    ];

    /**
     * The project this worker is assigned to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
