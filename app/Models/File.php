<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;

class File extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'uuid',
        'uploaded_by',
        'original_name',
        'encrypted_name',
        'file_size',
        'mime_type',
        'file_hash',
        'category',
        'description',
        'is_public',
        'visibility',
        'encryption_iv',
        'encryption_auth_tag',
        'access_count',
        'last_accessed_at',
        'expires_at',
        'ai_summary',
        'ai_tags',
        'ai_classification',
        'is_scanned',
        'scan_status',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'is_scanned' => 'boolean',
        'access_count' => 'integer',
        'file_size' => 'integer',
        'last_accessed_at' => 'datetime',
        'expires_at' => 'datetime',
        'ai_tags' => 'array',
    ];

    protected static $logFillable = true;
    protected static $logName = 'file';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function sharedWith()
    {
        return $this->belongsToMany(User::class, 'file_shares', 'file_id', 'user_id')
            ->withPivot('permission', 'expires_at')
            ->withTimestamps();
    }

    public function accessLogs()
    {
        return $this->hasMany(AccessLog::class);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function scopePrivate(Builder $query): Builder
    {
        return $query->where('is_public', false);
    }

    public function scopeAccessibleBy(Builder $query, int $userId): Builder
    {
        return $query->where('uploaded_by', $userId)
            ->orWhereHas('sharedWith', function (Builder $q) use ($userId) {
                $q->where('user_id', $userId)
                  ->where(function ($sub) {
                      $sub->whereNull('expires_at')->orWhere('expires_at', '>', now());
                  });
            })
            ->orWhere('is_public', true);
    }

    public function scopeExpiring(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(7));
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')
            ->where('expires_at', '<', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at < now();
    }

    public function canBeAccessedBy(User $user): bool
    {
        if ($this->uploaded_by === $user->id) return true;
        if ($user->isAdmin()) return true;
        if ($this->is_public) return true;

        return $this->sharedWith()
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    public function logAccess(?int $userId, string $action = 'viewed'): void
    {
        AccessLog::create([
            'file_id' => $this->id,
            'user_id' => $userId,
            'action' => $action,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->increment('access_count');
        $this->update(['last_accessed_at' => now()]);
    }

    public function getFormattedSize(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getExtension(): string
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    public function isDocument(): bool
    {
        $documentTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'];
        return in_array($this->getExtension(), $documentTypes);
    }
}