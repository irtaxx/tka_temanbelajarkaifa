<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttemptAnswer extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'answer', 'is_flagged', 'is_correct'];

    protected function casts(): array
    {
        return ['answer' => 'array', 'is_flagged' => 'boolean', 'is_correct' => 'boolean'];
    }

    public function attempt() { return $this->belongsTo(Attempt::class); }
    public function question() { return $this->belongsTo(Question::class); }
}
