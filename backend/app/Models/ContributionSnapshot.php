<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributionSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'project_id', 'user_id', 'period_start', 'period_end',
        'tasks_completed', 'tasks_on_time', 'weight_completed', 'comments_count', 'score',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
            'score' => 'decimal:2',
            'generated_at' => 'datetime',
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
