<?php

namespace App\Services;

use App\Models\Note;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Runs the pipeline for one note: audio → transcript → AI notes.
 */
class NoteProcessor
{
    /**
     * @param  string|null  $clientTranscript  text captured by the browser's speech recognition, used if Whisper fails
     */
    public function process(Note $note, ?string $clientTranscript = null): Note
    {
        set_time_limit(600);
        $user = $note->user;

        // 1. Transcribe audio when we have a file but no transcript yet.
        if (! $note->transcript && $note->audio_path) {
            $note->update(['status' => 'transcribing', 'error_message' => null]);

            try {
                $result = TranscriptionService::for($user)->transcribe(
                    Storage::disk('public')->path($note->audio_path),
                    $note->original_file_name ?: basename($note->audio_path),
                );
                $note->fill([
                    'transcript' => $result['text'],
                    'language' => $result['language'],
                    'duration' => $result['duration'] ?: $note->duration,
                    'transcribed_by' => $result['transcribed_by'],
                ]);
            } catch (Throwable $e) {
                if ($clientTranscript && mb_strlen(trim($clientTranscript)) > 3) {
                    $note->fill([
                        'transcript' => trim($clientTranscript),
                        'language' => 'auto',
                        'transcribed_by' => 'Browser Speech Recognition (Fallback)',
                    ]);
                } else {
                    $note->update(['status' => 'error', 'error_message' => $e->getMessage()]);

                    return $note;
                }
            }
            $note->save();
        }

        if (! $note->transcript) {
            $note->update(['status' => 'error', 'error_message' => 'There is no transcript to generate notes from.']);

            return $note;
        }

        // 2. Generate structured notes.
        return $this->generate($note);
    }

    public function generate(Note $note): Note
    {
        set_time_limit(600);
        $note->update(['status' => 'generating', 'error_message' => null]);

        $result = AiService::for($note->user)->generateNotes(
            $note->transcript,
            $note->title !== 'Untitled Note' ? $note->title : $note->original_file_name,
        );

        $note->update([
            'title' => $result['title'],
            'generated_notes' => $result['markdown'],
            'summary' => $result['summary'],
            'generated_by' => $result['generated_by'],
            'status' => 'completed',
        ]);

        return $note;
    }
}
