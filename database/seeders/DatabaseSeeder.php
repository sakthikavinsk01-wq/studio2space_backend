<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Project;
use App\Models\WorkersInfo;
use App\Models\Worker;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Superadmin
        $superadmin = User::create([
            'name' => 'Super Admin',
            'phone_number' => '9999999999',
            'alternate_phone_number' => '9999999998',
            'email' => 'superadmin@s25.com',
            'role' => 'superadmin',
            'password' => Hash::make('password'),
        ]);

        // 2. Create Admin
        $admin = User::create([
            'name' => 'Site Admin',
            'phone_number' => '8888888888',
            'alternate_phone_number' => '8888888887',
            'email' => 'admin@s25.com',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        // 3. Create User (Client)
        $user = User::create([
            'name' => 'Test Client',
            'phone_number' => '7777777777',
            'alternate_phone_number' => '7777777776',
            'email' => 'test@123.com',
            'role' => 'user',
            'password' => Hash::make('password'),
        ]);

        // 4. Create Project 1: Green Villa Project
        $project1 = Project::create([
            'project_name' => 'Green Villa Project',
            'location' => 'Coimbatore, Tamil Nadu',
            'project_type' => 'duplex house',
            'start_date' => '2026-06-05',
            'end_date' => '2027-06-05',
            'steel_used' => 'Tata Tiscon',
            'cement_brand' => 'Ultratech',
            'concrete_rmc_detail' => 'M25 Grade RMC',
            'paint_brand' => 'Asian Paints',
            'electrical_switch_brand' => 'Legrand',
            'electrical_wire_brand' => 'Finolex',
            'plumbing_brand' => 'Astral',
            'materials_used' => 'Bricks, Cement, Sand, Steel, Wires, Pipes',
            'status' => 'Ongoing',
            'description' => 'A luxury two-story villa with modern landscaping.',
            'created_by' => $superadmin->id,
        ]);

        // 5. Create Project 2: Skyline Heights
        $project2 = Project::create([
            'project_name' => 'Skyline Heights',
            'location' => 'Chennai, Tamil Nadu',
            'project_type' => 'apartment',
            'start_date' => '2026-01-15',
            'end_date' => '2028-12-20',
            'status' => 'Ongoing',
            'created_by' => $superadmin->id,
        ]);

        // 6. Create Project 3: Royal Castle
        $project3 = Project::create([
            'project_name' => 'Royal Castle',
            'location' => 'Madurai, Tamil Nadu',
            'project_type' => 'commercial complex',
            'status' => 'On Hold',
            'created_by' => $superadmin->id,
        ]);

        // 7. Assign projects to Admin and User
        // Admin has access to all projects but let's assign them explicitly for testing
        // User/Client is assigned to Green Villa Project
        $project1->users()->attach([$admin->id, $user->id]);
        $project2->users()->attach([$admin->id]);
        $project3->users()->attach([$admin->id]);

        // 8. Create Specialized Project Contacts (WorkersInfo) for Green Villa Project
        WorkersInfo::create([
            'project_id' => $project1->id,
            'site_supervisor_name' => 'Ramesh Kumar',
            'site_supervisor_phone' => '1234567890',
            'site_supervisor_alt_phone' => '1234567891',
            'electrician_name' => 'Suresh Babu',
            'electrician_phone' => '2345678901',
            'plumber_name' => 'Manoj Kumar',
            'plumber_phone' => '3456789012',
            'painter_name' => 'Priya Nair',
            'painter_phone' => '4567890123',
            'carpenter_name' => 'Karthik R',
            'carpenter_phone' => '5678901234',
            'tiles_contractor_name' => 'Arun Prakash',
            'tiles_contractor_phone' => '6789012345',
            'interior_carpenter_name' => 'Vikram Singh',
            'interior_carpenter_phone' => '7890123456',
        ]);

        // 9. Add some default generic workers (Worker) to Green Villa Project
        Worker::create([
            'project_id' => $project1->id,
            'worker_name' => 'Kumarasamy',
            'skill_trade' => 'Mason',
            'daily_wage' => 800,
            'contact_info' => '9080706050',
        ]);
        Worker::create([
            'project_id' => $project1->id,
            'worker_name' => 'Muthu',
            'skill_trade' => 'Helper',
            'daily_wage' => 500,
            'contact_info' => '9080706051',
        ]);
    }
}
