<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Talks to the LLM providers. Every call tries the providers in order
 * (Groq → Gemini → OpenRouter → Mistral) and falls back to a local,
 * rule-based result when none of them answers, so the app keeps working
 * without any API key.
 */
class AiService
{
    public function __construct(private ?User $user = null) {}

    public static function for(?User $user): self
    {
        return new self($user);
    }

    // ------------------------------------------------------------------
    // Public features
    // ------------------------------------------------------------------

    /**
     * @return array{markdown: string, title: string, summary: string, generated_by: string}
     */
    public function generateNotes(string $transcript, ?string $fallbackTitle = null): array
    {
        $prompt = $this->notesPrompt(Str::limit($transcript, 12000, "\n\n[Transcript truncated for length...]"));

        [$text, $by] = $this->complete([['role' => 'user', 'content' => $prompt]]);

        if (! $text) {
            $text = $this->fallbackNotes($transcript, $fallbackTitle);
            $by = 'Smart Note Engine (Fallback)';
        }

        $title = $fallbackTitle ?: 'Audio Note';
        if (preg_match('/^#\s+(.+)$/m', $text, $m)) {
            $title = trim($m[1]);
        }

        return [
            'markdown' => $text,
            'title' => Str::limit($title, 180, ''),
            'summary' => $this->extractOverview($text),
            'generated_by' => $by,
        ];
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    public function chat(string $noteContent, array $history, string $message): string
    {
        $system = "You are a helpful AI study assistant inside a note-taking app. The user is reading the note below "
            ."(AI-generated notes, followed by the original transcript when available). "
            ."Answer accurately using ONLY this content. If the answer is not in the note, say so briefly. "
            ."Keep answers concise and use Markdown lists where helpful. Respond in the same language as the user's question "
            ."(Bangla question → Bangla answer).\n\n"
            ."--- NOTE CONTENT ---\n".Str::limit($noteContent, 14000)."\n--- END NOTE ---";

        $messages = array_merge(
            [['role' => 'system', 'content' => $system]],
            array_slice($history, -10),
            [['role' => 'user', 'content' => $message]],
        );

        [$text] = $this->complete($messages);

        return $text ?: 'I could not reach an AI provider right now. Please add an API key in Settings, '
            .'or try again in a moment. Here is the start of your note: '.Str::limit($noteContent, 200);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function generateQuiz(string $noteContent, string $type = 'mcq'): array
    {
        $content = Str::limit($noteContent, 8000);
        $prompt = $type === 'mcq'
            ? "Generate 10 multiple-choice questions based strictly on these notes:\n\n{$content}\n\n"
                .'Return ONLY a JSON object of the form {"questions": [{"question": string, "options": [4 strings], "correctAnswer": index 0-3, "explanation": string}]}. '
                .'Write the questions in the same language as the notes.'
            : "Generate 15 flashcards based strictly on these notes:\n\n{$content}\n\n"
                .'Return ONLY a JSON object of the form {"questions": [{"front": string, "back": string}]}. '
                .'Write the cards in the same language as the notes.';

        [$text] = $this->complete([['role' => 'user', 'content' => $prompt]], json: true);

        $items = $this->normaliseQuiz($this->parseJson($text), $type);

        return $items ?: $this->fallbackQuiz($noteContent, $type);
    }

    // ------------------------------------------------------------------
    // Provider chain
    // ------------------------------------------------------------------

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{0: string, 1: string} [text, providerName]
     */
    public function complete(array $messages, bool $json = false): array
    {
        $providers = [
            'groq' => fn ($key) => $this->openAiCompatible('https://api.groq.com/openai/v1/chat/completions', $key, config('services.groq.models'), $messages, $json, 'Groq'),
            'gemini' => fn ($key) => $this->gemini($key, $messages),
            'openrouter' => fn ($key) => $this->openAiCompatible('https://openrouter.ai/api/v1/chat/completions', $key, config('services.openrouter.models'), $messages, $json, 'OpenRouter'),
            'mistral' => fn ($key) => $this->openAiCompatible('https://api.mistral.ai/v1/chat/completions', $key, config('services.mistral.models'), $messages, $json, 'Mistral AI'),
        ];

        foreach ($providers as $name => $call) {
            $key = $this->key($name);
            if (! $key) {
                continue;
            }
            $result = $call($key);
            if ($result) {
                return $result;
            }
        }

        return ['', ''];
    }

    public function hasAnyProvider(): bool
    {
        foreach (['groq', 'gemini', 'openrouter', 'mistral'] as $p) {
            if ($this->key($p)) {
                return true;
            }
        }

        return false;
    }

    private function key(string $provider): ?string
    {
        return $this->user?->apiKey($provider) ?: (config("services.{$provider}.key") ?: null);
    }

    /** @return array{0: string, 1: string}|null */
    private function openAiCompatible(string $url, string $key, array $models, array $messages, bool $json, string $label): ?array
    {
        foreach ($models as $model) {
            try {
                $body = ['model' => $model, 'messages' => $messages];
                if ($json) {
                    $body['response_format'] = ['type' => 'json_object'];
                }

                $res = Http::withToken($key)->acceptJson()->timeout(60)->post($url, $body);

                $content = trim((string) $res->json('choices.0.message.content'));
                if ($res->successful() && $content !== '') {
                    return [$this->stripThinking($content), "{$label} ({$model})"];
                }
                Log::warning("{$label} model {$model} failed", ['status' => $res->status(), 'body' => Str::limit($res->body(), 300)]);
            } catch (Throwable $e) {
                Log::warning("{$label} model {$model} error: ".$e->getMessage());
            }
        }

        return null;
    }

    /** @return array{0: string, 1: string}|null */
    private function gemini(string $key, array $messages): ?array
    {
        // Gemini takes a single prompt here; fold the conversation into text.
        $prompt = collect($messages)->map(fn ($m) => match ($m['role']) {
            'system' => $m['content'],
            'assistant' => "Assistant: {$m['content']}",
            default => count($messages) > 1 ? "User: {$m['content']}" : $m['content'],
        })->implode("\n\n");

        foreach (config('services.gemini.models') as $model) {
            try {
                $res = Http::timeout(60)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}",
                    ['contents' => [['parts' => [['text' => $prompt]]]]]
                );
                $text = trim((string) $res->json('candidates.0.content.parts.0.text'));
                if ($res->successful() && $text !== '') {
                    return [$text, "Google Gemini ({$model})"];
                }
                Log::warning("Gemini model {$model} failed", ['status' => $res->status()]);
            } catch (Throwable $e) {
                Log::warning("Gemini model {$model} error: ".$e->getMessage());
            }
        }

        return null;
    }

    private function stripThinking(string $text): string
    {
        return trim(preg_replace('/<think>.*?<\/think>/s', '', $text));
    }

    // ------------------------------------------------------------------
    // Prompts, parsing and fallbacks
    // ------------------------------------------------------------------

    private function notesPrompt(string $transcript): string
    {
        return <<<PROMPT
You are an expert AI Note Generator.

Your task is to analyze the provided transcript and transform it into a clear, well-structured, and comprehensive set of notes.

Input Spoken Transcript:
"""{$transcript}"""

Requirements:
1. Read the entire transcript carefully before writing.
2. Extract only the important information, concepts, explanations, examples, decisions, and action items.
3. Remove filler words, repeated sentences, pauses, greetings, and unrelated conversations.
4. Rewrite the content in a professional and easy-to-understand style while preserving the original meaning.
5. Organize the notes using proper Markdown formatting.

Use the following structure whenever applicable:

# Title
Generate a short descriptive title based on the discussion.

## Overview
Write a concise summary (3-6 sentences) explaining what the discussion is about.

## Key Takeaways
Bullet points summarizing the most critical points.

## Detailed Notes
Sub-sections breaking down each main topic with clear bullet points.

## Action Items
List tasks, responsibilities, deadlines, or follow-up work if mentioned.

## Questions Raised
Include unanswered questions or discussion points.

## Conclusion
Provide a short conclusion summarizing the discussion.

Formatting Rules:
- Use Markdown headings.
- Use bullet points for readability.
- Do not invent information.
- Do not omit important facts.
- Keep the notes detailed but concise.
- Preserve the language of the transcript.
- If the transcript is in Bangla, generate the notes in Bangla.
- If the transcript is in English, generate the notes in English.
- If both languages are used, generate the notes primarily in the dominant language while preserving important technical terms.
PROMPT;
    }

    private function extractOverview(string $markdown): string
    {
        if (preg_match('/^##\s+(Overview|সারসংক্ষেপ|Summary)[^\n]*\n+(.+?)(?=\n#|\z)/msu', $markdown, $m)) {
            return Str::limit(trim($m[2]), 600);
        }

        return '';
    }

    /** @return array<int, string> */
    private function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?।\n])\s+/u', trim($text)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn ($s) => mb_strlen($s) > 3));
    }

    public function fallbackNotes(string $transcript, ?string $title = null): string
    {
        $sentences = $this->sentences($transcript);
        $title = $title ?: (isset($sentences[0]) ? Str::limit($sentences[0], 60) : 'Audio Note');

        $keyPoints = array_slice($sentences, 0, 6);
        $paragraphs = array_map(fn ($chunk) => implode(' ', $chunk), array_chunk($sentences, 3));
        $actions = array_slice(array_values(array_filter($sentences, fn ($s) => preg_match('/\b(must|should|need|will|action|task|plan|review|check|complete)\b|সম্পন্ন|করুন|প্রয়োজন|কাজ/iu', $s))), 0, 4);

        $md = "# {$title}\n\n## Overview\n".(implode(' ', array_slice($sentences, 0, 3)) ?: 'Transcript summary.')."\n\n";
        $md .= "## Key Takeaways\n".implode("\n", array_map(fn ($k) => "- {$k}", $keyPoints))."\n\n";
        $md .= "## Detailed Notes\n### Notes & Key Information\n".implode("\n\n", $paragraphs)."\n\n";
        $md .= "## Action Items\n".($actions ? implode("\n", array_map(fn ($a) => "- {$a}", $actions)) : '- No specific action items identified.');

        return $md;
    }

    public function parseJson(?string $text): mixed
    {
        if (! $text) {
            return null;
        }

        $clean = trim(preg_replace(['/```json\s*/i', '/```\s*/'], '', $text));
        $starts = array_filter([strpos($clean, '{'), strpos($clean, '[')], fn ($p) => $p !== false);
        if ($starts) {
            $start = min($starts);
            $end = $clean[$start] === '[' ? strrpos($clean, ']') : strrpos($clean, '}');
            if ($end !== false && $end > $start) {
                $clean = substr($clean, $start, $end - $start + 1);
            }
        }

        $decoded = json_decode($clean, true);
        if ($decoded === null) {
            $decoded = json_decode(preg_replace('/[\x00-\x1F\x7F]/', ' ', $clean), true);
        }

        return $decoded;
    }

    /** @return array<int, array<string, mixed>> */
    private function normaliseQuiz(mixed $data, string $type): array
    {
        if (! is_array($data)) {
            return [];
        }
        // Accept {"questions": [...]}, {"flashcards": [...]}, or a bare list.
        if (! array_is_list($data)) {
            $data = collect($data)->first(fn ($v) => is_array($v) && array_is_list($v)) ?? [];
        }

        $out = [];
        foreach ($data as $item) {
            if (! is_array($item)) {
                continue;
            }
            if ($type === 'mcq') {
                $options = array_values(array_map('strval', (array) ($item['options'] ?? [])));
                $answer = $item['correctAnswer'] ?? $item['correct_answer'] ?? $item['answer'] ?? 0;
                if (! is_numeric($answer)) {
                    $found = array_search($answer, $options, true);
                    $answer = $found === false ? 0 : $found;
                }
                if (empty($item['question']) || count($options) < 2) {
                    continue;
                }
                $out[] = [
                    'question' => (string) $item['question'],
                    'options' => $options,
                    'correctAnswer' => max(0, min((int) $answer, count($options) - 1)),
                    'explanation' => (string) ($item['explanation'] ?? ''),
                ];
            } else {
                $front = $item['front'] ?? $item['question'] ?? null;
                $back = $item['back'] ?? $item['answer'] ?? null;
                if ($front && $back) {
                    $out[] = ['front' => (string) $front, 'back' => (string) $back];
                }
            }
        }

        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    private function fallbackQuiz(string $noteContent, string $type): array
    {
        $sentences = array_values(array_filter(
            $this->sentences(preg_replace('/^[#\-*\s]+/m', '', $noteContent)),
            fn ($s) => mb_strlen($s) > 20
        ));

        if ($type === 'flashcard') {
            $cards = [];
            foreach (array_slice($sentences, 0, 10) as $i => $s) {
                $cards[] = ['front' => 'Key point #'.($i + 1), 'back' => $s];
            }

            return $cards ?: [['front' => 'Main Topic', 'back' => Str::limit($noteContent, 200) ?: 'No content yet.']];
        }

        $quiz = [];
        $pool = array_slice($sentences, 0, 12);
        foreach (array_slice($pool, 0, 5) as $i => $correct) {
            $distractors = array_values(array_diff($pool, [$correct]));
            shuffle($distractors);
            $options = array_merge([$correct], array_slice($distractors, 0, 3));
            if (count($options) < 2) {
                break;
            }
            shuffle($options);
            $quiz[] = [
                'question' => 'Which statement appears in your notes as key point #'.($i + 1).'?',
                'options' => array_map(fn ($o) => Str::limit($o, 140), $options),
                'correctAnswer' => array_search($correct, $options, true),
                'explanation' => 'Generated offline from your notes because no AI provider was available.',
            ];
        }

        return $quiz ?: [[
            'question' => 'What is the primary topic of these notes?',
            'options' => ['The recorded content and its key discussion', 'Unrelated topics', 'Design mockups only', 'Database schema'],
            'correctAnswer' => 0,
            'explanation' => 'The notes focus on the actual transcript content.',
        ]];
    }
}
