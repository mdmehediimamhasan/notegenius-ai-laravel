<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quiz extends Model
{
    protected $fillable = ['quiz_type', 'questions', 'score', 'total_q'];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'score' => 'integer',
            'total_q' => 'integer',
        ];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }
}
