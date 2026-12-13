<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Speech-to-text with Groq Whisper (whisper-large-v3-turbo, then whisper-large-v3).
 */
class TranscriptionService
{
    public const SUPPORTED_EXTENSIONS = ['mp3', 'wav', 'm4a', 'mp4', 'ogg', 'oga', 'aac', 'flac', 'amr', 'webm', 'mpeg', 'mpga'];

    public function __construct(private ?User $user = null) {}

    public static function for(?User $user): self
    {
        return new self($user);
    }

    /**
     * @return array{text: string, language: string, duration: float, transcribed_by: string}
     *
     * @throws RuntimeException when no provider could transcribe the file
     */
    public function transcribe(string $absolutePath, string $fileName): array
    {
        $key = $this->user?->apiKey('groq') ?: config('services.groq.key');
        if (! $key) {
            throw new RuntimeException('No Groq API key configured. Add your Groq API key in Settings to transcribe audio.');
        }

        $errors = [];
        foreach (config('services.groq.whisper_models') as $model) {
            try {
                $res = Http::withToken($key)
                    ->timeout(300)
                    ->attach('file', fopen($absolutePath, 'r'), $fileName)
                    ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                        'model' => $model,
                        'response_format' => 'verbose_json',
                    ]);

                $text = trim((string) $res->json('text'));
                if ($res->successful() && $text !== '') {
                    return [
                        'text' => $text,
                        'language' => (string) ($res->json('language') ?: 'auto'),
                        'duration' => (float) ($res->json('duration') ?: 0),
                        'transcribed_by' => "Groq ({$model})",
                    ];
                }
                $errors[] = "{$model}: ".($res->json('error.message') ?: 'HTTP '.$res->status());
            } catch (Throwable $e) {
                $errors[] = "{$model}: ".$e->getMessage();
            }
        }

        Log::warning('Transcription failed', $errors);

        throw new RuntimeException('Transcription failed. '.implode(' | ', $errors));
    }
}
