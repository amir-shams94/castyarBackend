<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrewRole;
use App\Models\Project;
use App\Models\ProjectRole;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Project::with(['owner:id,name', 'projectRoles.crewRole:id,name']);

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }
        if ($city = $request->query('city')) {
            $query->where('city', $city);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $projects = $query->orderByDesc('created_at')->paginate($request->query('per_page', 15));

        $data = $projects->getCollection()->map(function (Project $p) {
            $rolesNeeded = $p->projectRoles->map(fn ($pr) => $pr->crewRole->name)->toArray();
            $ownerRole = Profile::where('user_id', $p->owner_id)->with('crewRoles')->first();
            $ownerRoleName = $ownerRole && $ownerRole->crewRoles->isNotEmpty()
                ? $ownerRole->crewRoles->first()->name
                : 'تهیه‌کننده';
            return [
                'id' => $p->id,
                'title' => $p->title,
                'type' => $p->type,
                'genre' => $p->genre,
                'city' => $p->city,
                'status' => $p->status,
                'roles_needed' => $rolesNeeded,
                'deadline' => $p->deadline?->format('Y/m/d'),
                'owner' => ['id' => $p->owner->id, 'name' => $p->owner->name, 'role' => $ownerRoleName],
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'per_page' => $projects->perPage(),
                'total' => $projects->total(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function show(string $id): JsonResponse
    {
        $project = Project::with(['owner:id,name', 'projectRoles.crewRole:id,name'])
            ->findOrFail($id);

        $ownerProfile = Profile::where('user_id', $project->owner_id)->with('crewRoles')->first();
        $ownerRoleName = $ownerProfile && $ownerProfile->crewRoles->isNotEmpty()
            ? $ownerProfile->crewRoles->first()->name
            : 'تهیه‌کننده';

        $rolesNeeded = $project->projectRoles->map(function (ProjectRole $pr) {
            $roleName = $pr->crewRole?->name ?? 'نقش';
            return [
                'role' => $roleName,
                'description' => $pr->description,
                'age_range' => $pr->age_range,
                'gender' => $pr->gender,
                'skills' => $pr->skills ?? [],
                'suggested_salary' => $pr->suggested_salary !== null ? (string) $pr->suggested_salary : null,
            ];
        })->toArray();

        $posterUrl = null;
        if ($project->poster_image) {
            $posterUrl = str_starts_with($project->poster_image, 'http')
                ? $project->poster_image
                : Storage::disk('public')->url($project->poster_image);
        }

        $payload = [
            'id' => $project->id,
            'title' => $project->title,
            'type' => $project->type,
            'genre' => $project->genre,
            'story_summary' => $project->story_summary,
            'city' => $project->city,
            'location' => $project->location,
            'status' => $project->status ?? 'open',
            'owner' => ['id' => $project->owner->id, 'name' => $project->owner->name, 'role' => $ownerRoleName],
            'roles_needed' => $rolesNeeded,
            'start_date' => $project->start_date?->format('Y/m/d'),
            'deadline' => $project->deadline?->format('Y/m/d'),
            'budget_visibility' => $project->budget_visibility ?? 'confidential',
            'applications_count' => $project->collaborationRequests()->count(),
            'poster' => $posterUrl,
            'poster_image' => $posterUrl,
        ];
        if (($project->budget_visibility ?? 'confidential') === 'public' && $project->budget !== null) {
            $payload['budget'] = (int) $project->budget;
        }
        return response()->json($payload, 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $canByPermission = $user->hasPermission('manage_projects');
        $canByProfileType = $user->profiles()->whereHas('profileType', fn ($q) => $q->where('can_create_projects', true))->exists();
        if (! $user->canCreateProject()) {
            return response()->json([
                'message' => 'شما مجاز به ایجاد پروژه نیستید. نوع پروفایل شما باید در تنظیمات «امکان ایجاد پروژه» را داشته باشد یا نقش شما این دسترسی را بدهد.',
            ], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'nullable|in:film,theater,series,commercial',
            'project_type' => 'nullable|in:film,theater,series,commercial',
            'genre' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:255',
            'filming_location' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'deadline' => 'nullable|date',
            'story_summary' => 'nullable|string',
            'budget' => 'nullable|numeric',
            'budget_visibility' => 'nullable|in:public,confidential',
            'roles' => 'nullable|array',
            'roles.*.crew_role_id' => 'nullable|integer|exists:crew_roles,id',
            'roles.*.roleTitle' => 'nullable|string|max:255',
            'roles.*.description' => 'nullable|string',
            'roles.*.roleDescription' => 'nullable|string',
            'roles.*.age_range' => 'nullable|string|max:50',
            'roles.*.ageRangeMin' => 'nullable|integer',
            'roles.*.ageRangeMax' => 'nullable|integer',
            'roles.*.gender' => 'nullable|string|max:20',
            'roles.*.skills' => 'nullable|array',
            'roles.*.skills.*' => 'string|max:100',
            'roles.*.requiredSkills' => 'nullable|array',
            'roles.*.requiredSkills.*' => 'string|max:100',
            'roles.*.suggested_salary' => 'nullable|numeric',
            'roles.*.proposedSalary' => 'nullable|string|max:50',
        ]);

        if (! empty($validated['roles'])) {
            foreach ($validated['roles'] as $i => $r) {
                $crewRoleId = $r['crew_role_id'] ?? null;
                $roleTitle = isset($r['roleTitle']) ? trim((string) $r['roleTitle']) : '';

                if ($crewRoleId === null && $roleTitle !== '') {
                    $crewRole = CrewRole::where('name', $roleTitle)
                        ->orWhere('slug', \Illuminate\Support\Str::slug($roleTitle))
                        ->first();
                    if ($crewRole) {
                        $crewRoleId = $crewRole->id;
                    } else {
                        $crewRole = CrewRole::firstOrCreate(
                            ['name' => $roleTitle],
                            ['slug' => \Illuminate\Support\Str::slug($roleTitle), 'sort_order' => 255]
                        );
                        $crewRoleId = $crewRole->id;
                    }
                }

                if ($crewRoleId === null) {
                    if ($roleTitle === '') {
                        $validated['roles'][$i]['_skip'] = true;
                        continue;
                    }
                    throw ValidationException::withMessages([
                        "roles.{$i}.crew_role_id" => ['نقش را انتخاب کنید یا عنوان نقش معتبر وارد کنید.'],
                    ]);
                }

                $validated['roles'][$i]['_crew_role_id'] = $crewRoleId;
                $validated['roles'][$i]['_description'] = $r['description'] ?? $r['roleDescription'] ?? null;
                $ageRange = $r['age_range'] ?? null;
                if ($ageRange === null && isset($r['ageRangeMin'], $r['ageRangeMax'])) {
                    $ageRange = $r['ageRangeMin'] . '-' . $r['ageRangeMax'];
                }
                $validated['roles'][$i]['_age_range'] = $ageRange;
                $validated['roles'][$i]['_gender'] = $r['gender'] ?? null;
                $validated['roles'][$i]['_skills'] = $r['skills'] ?? $r['requiredSkills'] ?? null;
                $salary = $r['suggested_salary'] ?? $r['proposedSalary'] ?? null;
                $validated['roles'][$i]['_suggested_salary'] = is_numeric($salary) ? (float) $salary : null;
            }
        }

        $project = new Project;
        $project->owner_id = $request->user()->id;
        $project->title = $validated['title'];
        $project->type = $validated['type'] ?? $validated['project_type'] ?? null;
        $project->genre = $validated['genre'] ?? null;
        $project->city = $validated['city'] ?? null;
        $project->location = $validated['location'] ?? $validated['filming_location'] ?? null;
        $project->story_summary = $validated['story_summary'] ?? null;
        $project->start_date = $validated['start_date'] ?? null;
        $project->deadline = $validated['deadline'] ?? null;
        $project->budget = $validated['budget'] ?? null;
        $project->budget_visibility = $validated['budget_visibility'] ?? 'confidential';
        $project->status = 'open';
        $project->save();

        if (! empty($validated['roles'])) {
            $sortOrder = 0;
            foreach ($validated['roles'] as $i => $r) {
                if (! empty($r['_skip']) || empty($r['_crew_role_id'] ?? null)) {
                    continue;
                }
                ProjectRole::create([
                    'project_id' => $project->id,
                    'crew_role_id' => $r['_crew_role_id'],
                    'description' => $r['_description'] ?? null,
                    'age_range' => $r['_age_range'] ?? null,
                    'gender' => $r['_gender'] ?? null,
                    'skills' => $r['_skills'] ?? null,
                    'suggested_salary' => $r['_suggested_salary'] ?? null,
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        return response()->json([
            'id' => $project->id,
            'title' => $project->title,
            'status' => $project->status,
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }
}
