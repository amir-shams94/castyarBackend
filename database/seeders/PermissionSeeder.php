<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'مدیریت پروژه‌ها', 'slug' => 'manage_projects', 'group' => 'projects', 'sort_order' => 10],
            ['name' => 'مدیریت اکران‌ها', 'slug' => 'manage_screenings', 'group' => 'screenings', 'sort_order' => 20],
            ['name' => 'مدیریت دوره‌ها', 'slug' => 'manage_courses', 'group' => 'education', 'sort_order' => 30],
            ['name' => 'مدیریت گروه‌ها', 'slug' => 'manage_groups', 'group' => 'groups', 'sort_order' => 40],
            ['name' => 'مدیریت محتوا', 'slug' => 'manage_content', 'group' => 'content', 'sort_order' => 50],
            ['name' => 'مدیریت کاربران', 'slug' => 'manage_users', 'group' => 'admin', 'sort_order' => 60],
            ['name' => 'مدیریت مالی', 'slug' => 'manage_finance', 'group' => 'admin', 'sort_order' => 70],
            ['name' => 'مدیریت تنظیمات', 'slug' => 'manage_settings', 'group' => 'admin', 'sort_order' => 80],
        ];

        foreach ($permissions as $p) {
            Permission::updateOrCreate(
                ['slug' => $p['slug']],
                array_merge($p, ['description' => $p['name']])
            );
        }

        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $adminRole->permissions()->sync(Permission::pluck('id'));
        }

        $producerRole = Role::where('slug', 'producer')->first();
        $directorRole = Role::where('slug', 'director')->first();
        $projectPerm = Permission::where('slug', 'manage_projects')->first();
        if ($producerRole && $projectPerm) {
            $producerRole->permissions()->syncWithoutDetaching([$projectPerm->id]);
        }
        if ($directorRole && $projectPerm) {
            $directorRole->permissions()->syncWithoutDetaching([$projectPerm->id]);
        }
    }
}
