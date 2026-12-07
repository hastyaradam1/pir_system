<?php

namespace Database\Seeders;

use App\Models\Teacher;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // Create all roles
        $this->call(RolesSeeder::class);

        // Create Admin user
        $admin = User::firstOrCreate(
            ['email' => 'superadmin@pcir.info'],
            [
                'name'              => 'SuperAdmin PCIR',
                'email_verified_at' => now(),
                'password'          => Hash::make('super@2025'),
                'profile_picture'   => 'avatar.png',
            ]
        );

        // Assign Admin role
        $admin->syncRoles(['SuperAdmin']);

        $this->call([
            SettingsSeeder::class,
            GradesTableSeeder::class,
            TeacherTableSeeder::class,
            SubjectTableSeeder::class,
            GradeSubjectTableSeeder::class,
        ]);


        
    }
}
