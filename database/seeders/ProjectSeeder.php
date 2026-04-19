<?php

namespace Database\Seeders;

use App\Models\CrewRole;
use App\Models\Project;
use App\Models\ProjectRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['producer', 'director', 'admin']))->first()
            ?? User::first();
        if (! $owner) {
            return;
        }

        $project = Project::updateOrCreate(
            ['title' => 'فیلم درام خانوادگی'],
            [
                'owner_id' => $owner->id,
                'type' => 'film',
                'genre' => 'درام',
                'story_summary' => 'خلاصه داستان پروژه برای تست.',
                'city' => 'تهران',
                'status' => 'open',
                'deadline' => now()->addMonths(2),
            ]
        );

        $actorRole = CrewRole::where('name', 'بازیگر')->first();
        $directorRole = CrewRole::where('name', 'کارگردان')->first();
        if ($actorRole && ! $project->projectRoles()->where('crew_role_id', $actorRole->id)->exists()) {
            ProjectRole::create([
                'project_id' => $project->id,
                'crew_role_id' => $actorRole->id,
                'description' => 'نقش اول مرد، ۲۵-۳۵ سال',
                'gender' => 'male',
                'sort_order' => 0,
            ]);
        }
        if ($directorRole && ! $project->projectRoles()->where('crew_role_id', $directorRole->id)->exists()) {
            ProjectRole::create([
                'project_id' => $project->id,
                'crew_role_id' => $directorRole->id,
                'description' => 'سابقه کار درام',
                'sort_order' => 1,
            ]);
        }
    }
}
