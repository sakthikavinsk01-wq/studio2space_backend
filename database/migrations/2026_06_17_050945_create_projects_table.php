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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('project_name');
            $table->string('location');
            $table->string('project_type')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('steel_used')->nullable();
            $table->string('cement_brand')->nullable();
            $table->string('concrete_rmc_detail')->nullable();
            $table->string('paint_brand')->nullable();
            $table->string('electrical_switch_brand')->nullable();
            $table->string('electrical_wire_brand')->nullable();
            $table->string('plumbing_brand')->nullable();
            $table->text('materials_used')->nullable();
            $table->string('status')->default('Ongoing'); // Ongoing, Completed, Planning, On Hold
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
