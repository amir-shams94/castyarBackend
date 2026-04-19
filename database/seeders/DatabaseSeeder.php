<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            CrewRoleSeeder::class,
            ProfileTypeSeeder::class,
            MembershipPlanSeeder::class,
            UserSeeder::class,
            ProjectSeeder::class,
            EducationSeeder::class,
            ScreenplayMetaSeeder::class,
            ClassifiedFilterSeeder::class,
            ContentSeeder::class,
        ]);
    }
}
