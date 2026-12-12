<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'user_id', 'role', 'joined_at'])]
class ProjectMember extends Model
{
    public const ROLES = ['owner', 'member', 'viewer'];

    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(fn (ProjectMember $member) => $member->joined_at ??= now());
    }

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
