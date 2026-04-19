<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlockedUser;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\ConversationUser;
use App\Models\ReportedMessage;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    public function __construct(
        protected ChatService $chatService
    ) {}

    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $conversationIds = ConversationUser::where('user_id', $user->id)
            ->when($request->boolean('archived') === false, fn ($q) => $q->where('archived', false))
            ->when($request->boolean('archived') === true, fn ($q) => $q->where('archived', true))
            ->pluck('conversation_id');

        $conversations = Conversation::with(['participant1:id,name', 'participant2:id,name'])
            ->whereIn('id', $conversationIds)
            ->get();

        $lastMessageByConv = ChatMessage::whereIn('conversation_id', $conversationIds)
            ->selectRaw('conversation_id, id, body, type, user_id, created_at')
            ->orderByDesc('created_at')
            ->get()
            ->unique('conversation_id')
            ->keyBy('conversation_id');

        $myMeta = ConversationUser::where('user_id', $user->id)->whereIn('conversation_id', $conversationIds)->get()->keyBy('conversation_id');

        $data = $conversations->map(function (Conversation $c) use ($user, $lastMessageByConv, $myMeta) {
            $other = $c->otherUser($user->id);
            $last = $lastMessageByConv->get($c->id);
            $meta = $myMeta->get($c->id);
            $lastRead = $meta?->last_read_at;
            $unread = $last && $last->user_id !== $user->id && ($lastRead === null || $last->created_at->isAfter($lastRead))
                ? ChatMessage::where('conversation_id', $c->id)->where('user_id', '!=', $user->id)
                    ->where(function ($q) use ($lastRead) {
                        if ($lastRead) {
                            $q->where('created_at', '>', $lastRead);
                        }
                    })->count()
                : 0;
            return [
                'id' => $c->id,
                'user' => ['id' => $other->id, 'name' => $other->name],
                'last_message' => $last ? [
                    'body' => $last->type === 'text' ? $last->body : ($last->type === 'voice' ? 'پیام صوتی' : 'فایل'),
                    'is_me' => (int) $last->user_id === (int) $user->id,
                    'time' => $last->created_at->format('H:i'),
                    'created_at' => $last->created_at->toIso8601String(),
                ] : null,
                'unread' => $unread,
                'archived' => $meta?->archived ?? false,
                'muted' => $meta?->muted ?? false,
            ];
        })->sortByDesc(fn ($i) => $i['last_message']['created_at'] ?? '')->values();

        return response()->json(compact('data'), 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $conversation = Conversation::with(['participant1:id,name', 'participant2:id,name'])->findOrFail($id);
        if (! $conversation->isParticipant($user->id)) {
            return response()->json(['message' => 'دسترسی به این مکالمه ندارید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $other = $conversation->otherUser($user->id);
        ConversationUser::where('conversation_id', $conversation->id)->where('user_id', $user->id)->update(['last_read_at' => now()]);
        ChatMessage::where('conversation_id', $conversation->id)->where('user_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        $perPage = (int) $request->query('per_page', 30);
        $messages = ChatMessage::where('conversation_id', $conversation->id)
            ->with('sender:id,name')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $items = $messages->getCollection()->map(fn (ChatMessage $m) => [
            'id' => $m->id,
            'type' => $m->type,
            'body' => $m->body,
            'file_url' => $m->file_path ? asset(Storage::url($m->file_path)) : null,
            'file_name' => $m->file_name,
            'is_me' => (int) $m->user_id === (int) $user->id,
            'sender' => $m->sender ? ['id' => $m->sender->id, 'name' => $m->sender->name] : null,
            'time' => $m->created_at->format('H:i'),
            'created_at' => $m->created_at->toIso8601String(),
            'read_at' => $m->read_at?->toIso8601String(),
        ])->values();

        return response()->json([
            'id' => $conversation->id,
            'user' => ['id' => $other->id, 'name' => $other->name],
            'messages' => $items,
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function storeConversation(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate(['user_id' => 'required|integer|exists:users,id']);
        $otherId = (int) $validated['user_id'];
        if ($otherId === $user->id) {
            return response()->json(['message' => 'نمی‌توانید با خودتان مکالمه شروع کنید.'], 422, [], JSON_UNESCAPED_UNICODE);
        }
        if ($this->chatService->isBlocked($user->id, $otherId)) {
            return response()->json(['message' => 'این کاربر را مسدود کرده‌اید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }
        if ($this->chatService->isBlocked($otherId, $user->id)) {
            return response()->json(['message' => 'امکان شروع مکالمه با این کاربر وجود ندارد.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $conversation = $this->chatService->getOrCreateConversation($user->id, $otherId);
        return response()->json(['id' => $conversation->id, 'message' => 'مکالمه برقرار شد.'], 201, [], JSON_UNESCAPED_UNICODE);
    }

    public function messages(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $conversation = Conversation::findOrFail($id);
        if (! $conversation->isParticipant($user->id)) {
            return response()->json(['message' => 'دسترسی به این مکالمه ندارید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $perPage = (int) $request->query('per_page', 30);
        $messages = ChatMessage::where('conversation_id', $conversation->id)
            ->with('sender:id,name')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = $messages->getCollection()->map(fn (ChatMessage $m) => [
            'id' => $m->id,
            'type' => $m->type,
            'body' => $m->body,
            'file_url' => $m->file_path ? asset(Storage::url($m->file_path)) : null,
            'file_name' => $m->file_name,
            'file_size' => $m->file_size,
            'is_me' => (int) $m->user_id === (int) $user->id,
            'sender' => $m->sender ? ['id' => $m->sender->id, 'name' => $m->sender->name] : null,
            'created_at' => $m->created_at->toIso8601String(),
            'read_at' => $m->read_at?->toIso8601String(),
        ]);

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function sendMessage(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $check = $this->chatService->canSendMessage($user);
        if (! $check['allowed']) {
            return response()->json(['message' => $check['message']], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $conversation = Conversation::findOrFail($id);
        if (! $conversation->isParticipant($user->id)) {
            return response()->json(['message' => 'دسترسی به این مکالمه ندارید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $otherId = $conversation->otherUser($user->id)->id;
        if ($this->chatService->hasBlockBetween($user->id, $otherId)) {
            return response()->json(['message' => 'امکان ارسال پیام وجود ندارد.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in(['text', 'image', 'video', 'file', 'voice'])],
            'body' => 'nullable|string|max:10000',
            'file' => 'required_if:type,image,video,file,voice|file|max:' . (int) ($this->chatService->getMaxFileSizeBytes() / 1024),
        ], [], ['file.max' => 'حداکثر حجم فایل ' . \App\Models\ChatSetting::get(\App\Models\ChatSetting::KEY_MAX_FILE_SIZE_MB, 20) . ' مگابایت است.']);

        if ($validated['type'] === 'text' && empty(trim($validated['body'] ?? ''))) {
            return response()->json(['message' => 'متن پیام نمی‌تواند خالی باشد.'], 422, [], JSON_UNESCAPED_UNICODE);
        }

        if ($this->chatService->containsBanKeyword($validated['body'] ?? null)) {
            return response()->json(['message' => 'پیام حاوی کلمات غیرمجاز است.'], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $filePath = null;
        $fileName = null;
        $fileSize = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store('chat/' . $id, 'public');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
        }

        $message = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'type' => $validated['type'],
            'body' => $validated['body'] ?? null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
        ]);

        return response()->json([
            'id' => $message->id,
            'type' => $message->type,
            'body' => $message->body,
            'file_url' => $filePath ? asset(Storage::url($filePath)) : null,
            'file_name' => $message->file_name,
            'created_at' => $message->created_at->toIso8601String(),
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $conversation = Conversation::findOrFail($id);
        if (! $conversation->isParticipant($user->id)) {
            return response()->json(['message' => 'دسترسی به این مکالمه ندارید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        ConversationUser::where('conversation_id', $conversation->id)->where('user_id', $user->id)->update(['last_read_at' => now()]);
        ChatMessage::where('conversation_id', $conversation->id)->where('user_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'خوانده شد.'], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function archive(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate(['archived' => 'required|boolean']);
        $conversation = Conversation::findOrFail($id);
        if (! $conversation->isParticipant($user->id)) {
            return response()->json(['message' => 'دسترسی به این مکالمه ندارید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        ConversationUser::where('conversation_id', $conversation->id)->where('user_id', $user->id)->update(['archived' => $validated['archived']]);
        return response()->json(['message' => $validated['archived'] ? 'مکالمه آرشیو شد.' : 'مکالمه از آرشیو خارج شد.', 'archived' => $validated['archived']], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function block(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate(['user_id' => 'required|integer|exists:users,id']);
        $blockedId = (int) $validated['user_id'];
        if ($blockedId === $user->id) {
            return response()->json(['message' => 'نمی‌توانید خودتان را مسدود کنید.'], 422, [], JSON_UNESCAPED_UNICODE);
        }

        BlockedUser::firstOrCreate(['blocker_id' => $user->id, 'blocked_id' => $blockedId]);
        return response()->json(['message' => 'کاربر مسدود شد.'], 201, [], JSON_UNESCAPED_UNICODE);
    }

    public function unblock(Request $request, string $userId): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $deleted = BlockedUser::where('blocker_id', $user->id)->where('blocked_id', $userId)->delete();
        return response()->json(['message' => $deleted ? 'کاربر از مسدودیت خارج شد.' : 'این کاربر مسدود نبود.'], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function blockedList(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $list = BlockedUser::with('blocked:id,name')
            ->where('blocker_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (BlockedUser $b) => ['user_id' => $b->blocked_id, 'name' => $b->blocked->name ?? '']);

        return response()->json(['data' => $list], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function reportMessage(Request $request, string $messageId): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate(['reason' => 'nullable|string|max:500']);
        $message = ChatMessage::with('conversation')->findOrFail($messageId);
        if (! $message->conversation->isParticipant($user->id)) {
            return response()->json(['message' => 'دسترسی به این پیام ندارید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        ReportedMessage::firstOrCreate(
            ['message_id' => $message->id, 'reporter_id' => $user->id],
            ['reason' => $validated['reason'] ?? null, 'status' => ReportedMessage::STATUS_PENDING]
        );
        return response()->json(['message' => 'گزارش ثبت شد و پس از بررسی اقدام خواهد شد.'], 201, [], JSON_UNESCAPED_UNICODE);
    }

    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->chatService->userCanUseChat($user)) {
            return response()->json(['message' => 'دسترسی به چت برای شما فعال نیست.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $q = $request->query('q');
        if (! is_string($q) || trim($q) === '') {
            return response()->json(['data' => []], 200, [], JSON_UNESCAPED_UNICODE);
        }

        $conversationIds = ConversationUser::where('user_id', $user->id)->pluck('conversation_id');
        $messages = ChatMessage::whereIn('conversation_id', $conversationIds)
            ->where('body', 'like', '%' . addcslashes($q, '%_\\') . '%')
            ->with(['conversation', 'sender:id,name'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $data = $messages->map(function (ChatMessage $m) use ($user) {
            $other = $m->conversation->otherUser($user->id);
            return [
                'id' => $m->id,
                'conversation_id' => $m->conversation_id,
                'body' => $m->body,
                'sender' => $m->sender ? ['id' => $m->sender->id, 'name' => $m->sender->name] : null,
                'with_user' => ['id' => $other->id, 'name' => $other->name],
                'created_at' => $m->created_at->toIso8601String(),
            ];
        });

        return response()->json(compact('data'), 200, [], JSON_UNESCAPED_UNICODE);
    }
}
