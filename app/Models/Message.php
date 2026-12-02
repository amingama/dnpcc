<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'reply_to_id',
        'forward_from_id',
        'body',
        'type',
        'is_edited',
        'edited_at',
        'deleted_for_all',
    ];

    protected $casts = [
        'is_edited' => 'boolean',
        'deleted_for_all' => 'boolean',
        'edited_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reply_to_id')->with('sender', 'attachments');
    }

    public function forwardFrom(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'forward_from_id')->with('sender');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class, 'message_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(MessageRead::class, 'message_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class, 'message_id')->with('user');
    }

    public function userDeletes(): HasMany
    {
        return $this->hasMany(MessageUserDelete::class, 'message_id');
    }

    public function isReadBy(User $user): bool
    {
        return $this->reads()->where('user_id', $user->id)->exists();
    }

    public function getDeliveryStatusAttribute(): string
    {
        $conversation = $this->conversation;
        if (!$conversation) return 'sent';

        $totalOtherMembers = $conversation->members()->where('user_id', '!=', $this->sender_id)->count();
        if ($totalOtherMembers === 0) return 'read';

        $readCount = $this->reads()->where('user_id', '!=', $this->sender_id)->count();
        if ($readCount >= $totalOtherMembers && $totalOtherMembers > 0) {
            return 'read'; // Double check blue
        }

        if ($readCount > 0) {
            return 'delivered'; // Double check gray
        }

        return 'sent'; // Single check
    }
}
