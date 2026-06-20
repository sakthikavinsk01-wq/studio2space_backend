<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workers_info', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
            
            // Site Supervisor
            $table->string('site_supervisor_name')->nullable();
            $table->string('site_supervisor_phone')->nullable();
            $table->string('site_supervisor_alt_phone')->nullable();
            
            // Electrician
            $table->string('electrician_name')->nullable();
            $table->string('electrician_phone')->nullable();
            $table->string('electrician_alt_phone')->nullable();
            
            // Plumber
            $table->string('plumber_name')->nullable();
            $table->string('plumber_phone')->nullable();
            $table->string('plumber_alt_phone')->nullable();
            
            // Painter
            $table->string('painter_name')->nullable();
            $table->string('painter_phone')->nullable();
            $table->string('painter_alt_phone')->nullable();
            
            // Carpenter
            $table->string('carpenter_name')->nullable();
            $table->string('carpenter_phone')->nullable();
            $table->string('carpenter_alt_phone')->nullable();
            
            // Tiles Contractor
            $table->string('tiles_contractor_name')->nullable();
            $table->string('tiles_contractor_phone')->nullable();
            $table->string('tiles_contractor_alt_phone')->nullable();
            
            // Interior Carpenter
            $table->string('interior_carpenter_name')->nullable();
            $table->string('interior_carpenter_phone')->nullable();
            $table->string('interior_carpenter_alt_phone')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workers_info');
    }
};
