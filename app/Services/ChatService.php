<?php

namespace App\Services;

use App\Models\BlockedUser;
use App\Models\ChatMessage;
use App\Models\ChatSetting;
use App\Models\Conversation;
use App\Models\ConversationUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChatService
{
    public function userCanUseChat(User $user): bool
    {
        return $user->profiles()->whereHas('profileType', fn ($q) => $q->where('can_use_chat', true))->exists();
    }

    public function isBlocked(int $blockerId, int $blockedId): bool
    {
        return BlockedUser::where('blocker_id', $blockerId)->where('blocked_id', $blockedId)->exists();
    }

    public function hasBlockBetween(int $user1Id, int $user2Id): bool
    {
        return BlockedUser::where(function ($q) use ($user1Id, $user2Id) {
            $q->where('blocker_id', $user1Id)->where('blocked_id', $user2Id)
                ->orWhere('blocker_id', $user2Id)->where('blocked_id', $user1Id);
        })->exists();
    }

    /** Check if message body contains banned keywords (auto-ban feature). */
    public function containsBanKeyword(?string $body): bool
    {
        if ($body === null || $body === '') {
            return false;
        }
        $keywords = ChatSetting::get(ChatSetting::KEY_BAN_KEYWORDS, []);
        $lower = mb_strtolower($body);
        foreach ($keywords as $keyword) {
            if ($keyword !== '' && mb_strpos($lower, mb_strtolower($keyword)) !== false) {
                return true;
            }
        }
        return false;
    }

    /** Check if user is "new" (registered within last N days) for rate limit. */
    public function isNewUser(User $user): bool
    {
        $days = ChatSetting::get(ChatSetting::KEY_NEW_USER_DAYS, 30);
        return $user->created_at->diffInDays(now(), false) <= $days;
    }

    /** Count messages sent today by user (for new user limit). */
    public function messagesSentTodayCount(int $userId): int
    {
        return ChatMessage::where('user_id', $userId)
            ->whereDate('created_at', today())
            ->count();
    }

    public function canSendMessage(User $user): array
    {
        if (! $this->userCanUseChat($user)) {
            return ['allowed' => false, 'message' => 'دسترسی به چت برای نوع پروفایل شما فعال نیست.'];
        }
        if ($this->isNewUser($user)) {
            $limit = ChatSetting::get(ChatSetting::KEY_NEW_USER_DAILY_MESSAGE_LIMIT, 50);
            $sent = $this->messagesSentTodayCount($user->id);
            if ($sent >= $limit) {
                return ['allowed' => false, 'message' => "محدودیت ارسال پیام برای کاربران جدید: حداکثر {$limit} پیام در روز."];
            }
        }
        return ['allowed' => true];
    }

    public function getOrCreateConversation(int $user1Id, int $user2Id): ?Conversation
    {
        if ($user1Id === $user2Id) {
            return null;
        }
        if ($this->hasBlockBetween($user1Id, $user2Id)) {
            return null;
        }
        $p1 = min($user1Id, $user2Id);
        $p2 = max($user1Id, $user2Id);
        $conversation = Conversation::where('participant_1_id', $p1)->where('participant_2_id', $p2)->first();
        if ($conversation) {
            return $conversation;
        }
        return DB::transaction(function () use ($p1, $p2) {
            $conversation = Conversation::create(['participant_1_id' => $p1, 'participant_2_id' => $p2]);
            ConversationUser::create(['conversation_id' => $conversation->id, 'user_id' => $p1]);
            ConversationUser::create(['conversation_id' => $conversation->id, 'user_id' => $p2]);
            return $conversation;
        });
    }

    public function getMaxFileSizeBytes(): int
    {
        $mb = (int) ChatSetting::get(ChatSetting::KEY_MAX_FILE_SIZE_MB, 20);
        return $mb * 1024 * 1024;
    }
}
