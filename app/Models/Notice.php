<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Notice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'user_id',
        'title',
        'slug',
        'summary',
        'content',
        'priority',
        'status',
        'author_name',
        'author_position',
        'author_department',
        'featured_image',
        'published_at',
        'valid_from',
        'valid_until',
        'approved_by',
        'approved_at',
        'approval_notes',
        'views_count',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'approved_at' => 'datetime',
        'views_count' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(NoticeCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(NoticeAttachment::class, 'notice_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(NoticeRead::class, 'notice_id');
    }

    public function isReadBy(User $user): bool
    {
        return $this->reads()->where('user_id', $user->id)->exists();
    }

    public function isNew(): bool
    {
        if (!$this->published_at) return false;
        return $this->published_at->gt(now()->subDays(3));
    }

    public function isExpired(): bool
    {
        if (!$this->valid_until) return false;
        return $this->valid_until->lt(now()->startOfDay());
    }

    public function isExpiringSoon(): bool
    {
        if (!$this->valid_until || $this->isExpired()) return false;
        return $this->valid_until->lte(now()->addDays(2)->endOfDay());
    }

    public function getPriorityBadgeAttribute(): array
    {
        return match ($this->priority) {
            'kritiku' => [
                'label' => 'KRÍTIKU',
                'badge' => 'danger',
                'bg' => '#dc3545',
                'icon' => 'bi-exclamation-octagon-fill',
                'card_border' => 'border-danger border-2',
                'pulse' => true,
            ],
            'urjente' => [
                'label' => 'URJENTE',
                'badge' => 'warning text-dark',
                'bg' => '#fd7e14',
                'icon' => 'bi-exclamation-triangle-fill',
                'card_border' => 'border-warning border-2',
                'pulse' => false,
            ],
            'importante' => [
                'label' => 'IMPORTANTE',
                'badge' => 'primary',
                'bg' => '#0d6efd',
                'icon' => 'bi-info-circle-fill',
                'card_border' => 'border-primary',
                'pulse' => false,
            ],
            default => [
                'label' => 'NORMAL',
                'badge' => 'secondary',
                'bg' => '#6c757d',
                'icon' => 'bi-check-circle-fill',
                'card_border' => '',
                'pulse' => false,
            ],
        };
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'publikadu' => ['label' => 'Publikadu', 'badge' => 'success'],
            'hein_aprovasaun' => ['label' => 'Hein Aprovasaun', 'badge' => 'warning text-dark'],
            'rascunhu' => ['label' => 'Rascunhu (Draft)', 'badge' => 'secondary'],
            'arkivadu' => ['label' => 'Arkivadu', 'badge' => 'dark'],
            default => ['label' => ucfirst($this->status), 'badge' => 'secondary'],
        };
    }

    // Query Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'publikadu')
                     ->whereNotNull('published_at')
                     ->where('published_at', '<=', now());
    }

    public function scopeValid($query)
    {
        return $query->where(function($q) {
            $q->whereNull('valid_until')
              ->orWhere('valid_until', '>=', now()->startOfDay());
        });
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('valid_until')
                     ->where('valid_until', '<', now()->startOfDay());
    }

    public function scopePending($query)
    {
        return $query->where('status', 'hein_aprovasaun');
    }
}
