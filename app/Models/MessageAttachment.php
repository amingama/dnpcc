<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'file_name',
        'file_path',
        'file_type',
        'mime_type',
        'file_size',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        } elseif ($bytes > 0) {
            return $bytes . ' B';
        }
        return '0 B';
    }

    public function getIsImageAttribute(): bool
    {
        return in_array(strtolower($this->file_type), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    }

    public function getIsPdfAttribute(): bool
    {
        return strtolower($this->file_type) === 'pdf';
    }

    public function getFileIconClassAttribute(): string
    {
        $ext = strtolower($this->file_type);
        return match ($ext) {
            'pdf' => 'bi bi-file-earmark-pdf-fill text-danger',
            'doc', 'docx' => 'bi bi-file-earmark-word-fill text-primary',
            'xls', 'xlsx', 'csv' => 'bi bi-file-earmark-excel-fill text-success',
            'ppt', 'pptx' => 'bi bi-file-earmark-ppt-fill text-warning',
            'zip', 'rar', '7z', 'tar', 'gz' => 'bi bi-file-earmark-zip-fill text-secondary',
            'txt', 'text' => 'bi bi-file-earmark-text-fill text-info',
            'jpg', 'jpeg', 'png', 'webp', 'gif' => 'bi bi-file-earmark-image-fill text-success',
            default => 'bi bi-file-earmark-fill text-secondary',
        };
    }
}
