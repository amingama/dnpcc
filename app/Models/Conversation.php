<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'title',
        'description',
        'avatar',
        'created_by',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ConversationMember::class, 'conversation_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'conversation_members', 'conversation_id', 'user_id')
                    ->withPivot(['role', 'is_muted', 'is_archived', 'is_starred', 'last_read_message_id', 'last_read_at', 'joined_at'])
                    ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id');
    }

    public function lastMessage(): BelongsTo
    {
        // Link to latest message
        return $this->belongsTo(Message::class, 'id', 'conversation_id')
                    ->latestOfMany();
    }

    public function isDirect(): bool
    {
        return $this->type === 'direct';
    }

    public function isGroup(): bool
    {
        return $this->type === 'group';
    }

    public function getOtherUser(User $viewer): ?User
    {
        if ($this->isGroup()) {
            return null;
        }

        return $this->users->firstWhere('id', '!=', $viewer->id);
    }

    public function getDisplayName(User $viewer): string
    {
        if ($this->isGroup()) {
            return $this->title ?: 'Grupu Sem Naran';
        }

        $other = $this->getOtherUser($viewer);
        return $other ? $other->name : 'Utilizadór Deskoñesidu';
    }

    public function getDisplayAvatar(User $viewer): ?string
    {
        if ($this->isGroup()) {
            return $this->avatar ? asset('storage/' . $this->avatar) : null;
        }

        $other = $this->getOtherUser($viewer);
        return ($other && $other->avatar) ? asset('storage/' . $other->avatar) : null;
    }

    public function getDisplaySubtitle(User $viewer): string
    {
        if ($this->isGroup()) {
            $memberCount = $this->members()->count();
            return "{$memberCount} membru";
        }

        $other = $this->getOtherUser($viewer);
        if (!$other) return '';

        $parts = [];
        if ($other->position) $parts[] = $other->position;
        if ($other->department) $parts[] = $other->department;
        return implode(' • ', $parts);
    }

    public function unreadCountFor(User $viewer): int
    {
        $member = $this->members->firstWhere('user_id', $viewer->id);
        if (!$member) return 0;

        $lastReadId = $member->last_read_message_id ?? 0;

        return $this->messages()
            ->where('id', '>', $lastReadId)
            ->where('sender_id', '!=', $viewer->id)
            ->where('deleted_for_all', false)
            ->count();
    }
}
