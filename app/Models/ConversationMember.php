<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'user_id',
        'role',
        'is_muted',
        'is_archived',
        'is_starred',
        'last_read_message_id',
        'last_read_at',
        'joined_at',
    ];

    protected $casts = [
        'is_muted' => 'boolean',
        'is_archived' => 'boolean',
        'is_starred' => 'boolean',
        'last_read_at' => 'datetime',
        'joined_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
