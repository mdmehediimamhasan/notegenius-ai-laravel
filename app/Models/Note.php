<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Note extends Model
{
    public const SOURCE_TYPES = ['audio', 'video', 'recording', 'text'];

    protected $fillable = [
        'title',
        'source_type',
        'original_file_name',
        'audio_path',
        'transcript',
        'generated_notes',
        'summary',
        'language',
        'duration',
        'status',
        'error_message',
        'transcribed_by',
        'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'duration' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // Remove the stored audio file when a note is deleted.
        static::deleting(function (Note $note) {
            if ($note->audio_path) {
                Storage::disk('public')->delete($note->audio_path);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->latest('id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            // whereLike is case-insensitive on every driver (ILIKE on PostgreSQL)
            $q->whereLike('title', "%{$term}%")
                ->orWhereLike('transcript', "%{$term}%")
                ->orWhereLike('generated_notes', "%{$term}%");
        });
    }

    public function audioUrl(): ?string
    {
        // On hosts with a temporary disk the file can be gone after a restart; hide the player then.
        if (! $this->audio_path || ! Storage::disk('public')->exists($this->audio_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->audio_path);
    }

    /** Text the AI should work from: generated notes if present, otherwise the raw transcript. */
    public function contentForAi(): string
    {
        return (string) ($this->generated_notes ?: $this->transcript ?: '');
    }

    public function notesHtml(): string
    {
        return Str::markdown($this->generated_notes ?? '', [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    public function excerpt(int $length = 140): string
    {
        $text = $this->summary ?: $this->generated_notes ?: $this->transcript ?: '';
        // Drop Markdown headings (the title repeats there) and formatting marks.
        $text = preg_replace('/^#{1,6}\s.*$/m', '', $text);
        $plain = preg_replace('/[*_>`]+|^\s*[-+]\s+/m', '', $text);

        return Str::limit(trim(preg_replace('/\s+/', ' ', $plain)), $length);
    }

    public function sourceIcon(): string
    {
        return match ($this->source_type) {
            'audio' => '🎵',
            'video' => '🎬',
            'recording' => '🎙️',
            default => '📄',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            'completed' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
            'transcribing' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
            'generating' => 'bg-violet-500/10 text-violet-400 border-violet-500/20',
            'error' => 'bg-red-500/10 text-red-400 border-red-500/20',
            default => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
        };
    }

    public function formattedDuration(): string
    {
        $seconds = (int) ($this->duration ?? 0);

        return sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }
}
