<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attempt extends Model
{
    protected $fillable = [
        'package_id', 'user_id', 'attempt_no', 'status', 'started_at', 'deadline_at', 'submitted_at',
        'submit_reason', 'question_order', 'option_order', 'total_questions', 'correct_count', 'score',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'question_order' => 'array',
            'option_order' => 'array',
            'score' => 'decimal:2',
        ];
    }

    public function package() { return $this->belongsTo(Package::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function answers() { return $this->hasMany(AttemptAnswer::class); }

    public function isOngoing(): bool { return $this->status === 'ongoing'; }
    public function isSubmitted(): bool { return $this->status === 'submitted'; }

    public function remainingSeconds(): ?int
    {
        if (! $this->deadline_at) {
            return null;
        }

        return max(0, (int) floor(now()->diffInSeconds($this->deadline_at, false)));
    }

    public function isExpired(): bool
    {
        return $this->deadline_at !== null && now()->gte($this->deadline_at);
    }
}
