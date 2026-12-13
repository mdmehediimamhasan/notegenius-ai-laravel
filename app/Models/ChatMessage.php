<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['role', 'content'];

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }
}
