<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role_id',
        'position',
        'department',
        'municipio_id',
        'posto_id',
        'phone',
        'avatar',
        'is_active',
        'locale',
        'presence_status',
        'last_seen_at',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    public function posto(): BelongsTo
    {
        return $this->belongsTo(Posto::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role && $this->role->name === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role && $this->role->name === 'admin';
    }

    public function isFieldUser(): bool
    {
        return $this->role && $this->role->name === 'user';
    }

    public function hasRole(string $role): bool
    {
        return $this->role && $this->role->name === $role;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->permissions->contains('name', $permission);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function conversationMembers(): HasMany
    {
        return $this->hasMany(ConversationMember::class, 'user_id');
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_members', 'user_id', 'conversation_id')
                    ->withPivot(['role', 'is_muted', 'is_archived', 'is_starred', 'last_read_message_id', 'last_read_at', 'joined_at'])
                    ->withTimestamps();
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function totalUnreadMessagesCount(): int
    {
        $members = $this->conversationMembers()->get();
        if ($members->isEmpty()) {
            return 0;
        }

        $total = 0;
        foreach ($members as $member) {
            $lastReadId = $member->last_read_message_id ?? 0;
            $unread = Message::where('conversation_id', $member->conversation_id)
                ->where('id', '>', $lastReadId)
                ->where('sender_id', '!=', $this->id)
                ->where('deleted_for_all', false)
                ->count();
            $total += $unread;
        }

        return $total;
    }

    public function isOnline(): bool
    {
        if ($this->presence_status === 'offline') {
            return false;
        }

        if (!$this->last_seen_at) {
            return false;
        }

        // Online if active within the last 5 minutes
        return $this->last_seen_at->gt(now()->subMinutes(5));
    }

    public function getPresenceDisplayAttribute(): array
    {
        if ($this->isOnline()) {
            $status = $this->presence_status ?: 'online';
            return match($status) {
                'busy' => ['label' => 'Ocupadu (Busy)', 'badge' => 'danger', 'color' => '#dc3545', 'dot' => 'bg-danger'],
                'away' => ['label' => 'Ausente (Away)', 'badge' => 'warning', 'color' => '#ffc107', 'dot' => 'bg-warning'],
                default => ['label' => 'Online', 'badge' => 'success', 'color' => '#198754', 'dot' => 'bg-success'],
            };
        }

        $lastSeen = $this->last_seen_at ? 'Vistu ikus ' . $this->last_seen_at->diffForHumans() : 'Offline';
        return ['label' => $lastSeen, 'badge' => 'secondary', 'color' => '#6c757d', 'dot' => 'bg-secondary'];
    }
}
