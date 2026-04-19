<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = ['participant_1_id', 'participant_2_id'];

    public function participant1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_1_id');
    }

    public function participant2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_2_id');
    }

    public function conversationUsers(): HasMany
    {
        return $this->hasMany(ConversationUser::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->latest();
    }

    /** Get the other participant from the current user's perspective. */
    public function otherUser(int $currentUserId): User
    {
        return (int) $this->participant_1_id === (int) $currentUserId
            ? $this->participant2
            : $this->participant1;
    }

    public function isParticipant(int $userId): bool
    {
        return (int) $this->participant_1_id === (int) $userId || (int) $this->participant_2_id === (int) $userId;
    }
}
