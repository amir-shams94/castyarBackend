<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CollaborationRequest;
use App\Models\Project;
use App\Models\Profile;
use App\Services\ChatService;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollaborationRequestController extends Controller
{
    public function apply(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:projects,id',
            'crew_role_id' => 'nullable|integer|exists:crew_roles,id',
            'message' => 'nullable|string|max:2000',
        ]);

        $project = Project::findOrFail($validated['project_id']);
        $userId = $request->user()->id;

        if ($project->owner_id === $userId) {
            return response()->json(['message' => 'نمی‌توانید به پروژه خودتان درخواست بدهید.'], 422);
        }

        $exists = CollaborationRequest::where('project_id', $project->id)->where('applicant_id', $userId)->exists();
        if ($exists) {
            return response()->json(['message' => 'قبلاً برای این پروژه درخواست داده‌اید.'], 422);
        }

        $membership = app(MembershipService::class);
        if (! $membership->canSendCollaborationRequest($request->user())) {
            $used = $membership->collaborationRequestsUsedThisMonth($request->user());
            $limit = $membership->collaborationRequestLimitPerMonth($request->user());
            return response()->json([
                'message' => 'محدودیت ارسال درخواست همکاری. برای ارسال بیشتر اشتراک نقره‌ای یا بالاتر تهیه کنید.',
                'used_this_month' => $used,
                'limit' => $limit,
            ], 402);
        }

        CollaborationRequest::create([
            'project_id' => $project->id,
            'applicant_id' => $userId,
            'crew_role_id' => $validated['crew_role_id'] ?? null,
            'message' => $validated['message'] ?? null,
            'status' => 'pending',
        ]);

        $chatService = app(ChatService::class);
        $conversation = $chatService->getOrCreateConversation($project->owner_id, $userId);

        $response = ['message' => 'درخواست همکاری ارسال شد. می‌توانید از طریق چت با صاحب پروژه در ارتباط باشید.'];
        if ($conversation) {
            $response['conversation_id'] = $conversation->id;
        }

        return response()->json($response, 201, [], JSON_UNESCAPED_UNICODE);
    }

    public function myApplications(Request $request): JsonResponse
    {
        $list = CollaborationRequest::with(['project:id,title,type,status', 'crewRole:id,name'])
            ->where('applicant_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 20));

        $data = $list->getCollection()->map(function (CollaborationRequest $cr) {
            return [
                'id' => $cr->id,
                'project' => [
                    'id' => $cr->project->id,
                    'title' => $cr->project->title,
                    'type' => $cr->project->type,
                    'status' => $cr->project->status,
                ],
                'role' => $cr->crewRole?->name,
                'message' => $cr->message,
                'status' => $cr->status,
                'created_at' => $cr->created_at->toIso8601String(),
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $list->currentPage(),
                'last_page' => $list->lastPage(),
                'total' => $list->total(),
            ],
        ]);
    }

    public function myProjects(Request $request): JsonResponse
    {
        $projects = Project::with(['projectRoles.crewRole:id,name'])
            ->where('owner_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 15));

        $data = $projects->getCollection()->map(function (Project $p) {
            return [
                'id' => $p->id,
                'title' => $p->title,
                'type' => $p->type,
                'genre' => $p->genre,
                'city' => $p->city,
                'status' => $p->status,
                'roles_needed' => $p->projectRoles->map(fn ($pr) => $pr->crewRole->name)->toArray(),
                'deadline' => $p->deadline?->format('Y/m/d'),
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'total' => $projects->total(),
            ],
        ]);
    }

    public function applications(Request $request, string $projectId): JsonResponse
    {
        $project = Project::where('owner_id', $request->user()->id)->findOrFail($projectId);

        $list = CollaborationRequest::with(['applicant.profile.crewRoles', 'crewRole:id,name'])
            ->where('project_id', $project->id)
            ->orderByDesc('created_at')
            ->get();

        $data = $list->map(function (CollaborationRequest $cr) {
            $profile = Profile::where('user_id', $cr->applicant_id)->with('crewRoles')->first();
            $roleName = $profile && $profile->crewRoles->isNotEmpty() ? $profile->crewRoles->first()->name : null;
            return [
                'id' => $cr->id,
                'applicant' => [
                    'id' => $cr->applicant->id,
                    'name' => $cr->applicant->name,
                ],
                'role' => $cr->crewRole?->name ?? $roleName,
                'message' => $cr->message,
                'status' => $cr->status,
                'shortlisted' => $cr->shortlisted,
                'owner_notes' => $cr->owner_notes,
                'created_at' => $cr->created_at->toIso8601String(),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,accepted,rejected',
            'shortlisted' => 'nullable|boolean',
            'owner_notes' => 'nullable|string|max:5000',
        ]);

        $cr = CollaborationRequest::with('project')->findOrFail($id);
        if ($cr->project->owner_id !== $request->user()->id) {
            abort(403);
        }

        if (array_key_exists('status', $validated) && $validated['status'] !== null) {
            $cr->status = $validated['status'];
        }
        if (array_key_exists('shortlisted', $validated)) {
            $cr->shortlisted = (bool) $validated['shortlisted'];
        }
        if (array_key_exists('owner_notes', $validated)) {
            $cr->owner_notes = $validated['owner_notes'];
        }
        $cr->save();

        return response()->json([
            'message' => 'به‌روز شد.',
            'status' => $cr->status,
            'shortlisted' => $cr->shortlisted,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
