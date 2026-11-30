<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    protected $fillable = ['question_id', 'sort', 'content', 'is_correct', 'correct_category'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'correct_category' => 'integer'];
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
