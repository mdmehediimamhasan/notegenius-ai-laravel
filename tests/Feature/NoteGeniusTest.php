<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NoteGeniusTest extends TestCase
{
    use RefreshDatabase;

    private const NOTES_MD = "# Photosynthesis Basics\n\n## Overview\nPlants turn light into chemical energy.\n\n## Key Takeaways\n- Chlorophyll absorbs light";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // No server-wide keys unless a test sets them.
        foreach (['groq', 'gemini', 'openrouter', 'mistral'] as $p) {
            config(["services.$p.key" => null]);
        }
        Http::preventStrayRequests();
    }

    private function groqUser(): User
    {
        return User::factory()->create(['groq_api_key' => 'gsk_test_1234']);
    }

    private function fakeGroq(string $chatContent = self::NOTES_MD): void
    {
        Http::fake([
            'api.groq.com/openai/v1/audio/transcriptions' => Http::response([
                'text' => 'Photosynthesis is how plants make food from sunlight. Chlorophyll absorbs light.',
                'language' => 'english',
                'duration' => 42.5,
            ]),
            'api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => $chatContent]]],
            ]),
        ]);
    }

    private function note(User $user, array $attrs = []): Note
    {
        return $user->notes()->create(array_merge([
            'title' => 'Cell biology',
            'source_type' => 'audio',
            'transcript' => 'Cells are the basic unit of life. Mitochondria produce energy for the cell. The nucleus stores DNA.',
            'generated_notes' => "# Cell biology\n\n## Overview\nCells are the unit of life.",
            'status' => 'completed',
        ], $attrs));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/notes')->assertRedirect('/login');
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Record the lecture');
        $this->get('/pricing')->assertOk()->assertSee('Simple plans');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_user_can_register_login_and_logout(): void
    {
        $this->post('/register', [
            'name' => 'Rayya',
            'email' => 'RAYYA@Example.com ',
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'rayya@example.com']);
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', ['email' => 'rayya@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'rayya@example.com', 'password' => 'secret12'])->assertRedirect('/dashboard');
    }

    public function test_all_app_pages_render_with_data(): void
    {
        $user = User::factory()->create();
        $note = $this->note($user);
        $note->chatMessages()->create(['role' => 'user', 'content' => 'What is a cell?']);
        $note->chatMessages()->create(['role' => 'assistant', 'content' => '**A cell** is the basic unit of life.']);
        $note->quizzes()->create(['quiz_type' => 'mcq', 'questions' => [['question' => 'Q?', 'options' => ['a', 'b'], 'correctAnswer' => 1, 'explanation' => 'x']], 'total_q' => 1]);
        $note->quizzes()->create(['quiz_type' => 'flashcard', 'questions' => [['front' => 'F', 'back' => 'B']], 'total_q' => 1]);

        $this->actingAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Cell biology');
        $this->get('/upload')->assertOk();
        $this->get('/record')->assertOk();
        $this->get('/notes')->assertOk()->assertSee('Cell biology');
        $this->get('/notes?search=nothing-matches')->assertOk()->assertSee('No notes match');
        $this->get('/history')->assertOk()->assertSee('Today');
        $this->get('/settings')->assertOk();
        $this->get(route('notes.show', $note))->assertOk()->assertSee('<h2>Overview</h2>', false)->assertSee('A cell', false);
        $this->get(route('notes.show', [$note, 'tab' => 'quiz']))->assertOk();
    }

    public function test_uploading_audio_transcribes_and_generates_notes(): void
    {
        $this->fakeGroq();
        $user = $this->groqUser();

        $res = $this->actingAs($user)->post('/notes', [
            'mode' => 'file',
            'audio' => UploadedFile::fake()->create('lecture.mp3', 500, 'audio/mpeg'),
        ]);

        $note = Note::first();
        $res->assertRedirect(route('notes.show', $note));
        $this->assertSame('completed', $note->status);
        $this->assertSame('Photosynthesis Basics', $note->title);
        $this->assertSame('Plants turn light into chemical energy.', $note->summary);
        $this->assertStringContainsString('Chlorophyll absorbs light', $note->transcript);
        $this->assertSame(42.5, $note->duration);
        $this->assertStringStartsWith('Groq (whisper-large-v3-turbo)', $note->transcribed_by);
        Storage::disk('public')->assertExists($note->audio_path);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'transcriptions') && $r->hasHeader('Authorization', 'Bearer gsk_test_1234'));
    }

    public function test_recording_upload_returns_json_for_ajax(): void
    {
        $this->fakeGroq();
        $user = $this->groqUser();

        $this->actingAs($user)->postJson('/notes', [
            'mode' => 'file',
            'source_type' => 'recording',
            'audio' => UploadedFile::fake()->create('recording.webm', 100, 'audio/webm'),
            'duration' => 12,
        ])->assertCreated()->assertJsonPath('status', 'completed')->assertJsonStructure(['redirect']);

        $this->assertSame('recording', Note::first()->source_type);
    }

    public function test_browser_captions_are_used_when_whisper_fails(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['error' => ['message' => 'rate limited']], 429)]);
        $user = $this->groqUser();

        $this->actingAs($user)->post('/notes', [
            'mode' => 'file',
            'audio' => UploadedFile::fake()->create('r.webm', 50, 'audio/webm'),
            'client_transcript' => 'Today we review the exam topics. You must finish chapter three. We decided to meet on Monday.',
        ]);

        $note = Note::first();
        $this->assertSame('completed', $note->status);
        $this->assertSame('Browser Speech Recognition (Fallback)', $note->transcribed_by);
        $this->assertSame('Smart Note Engine (Fallback)', $note->generated_by);
        $this->assertStringContainsString('## Action Items', $note->generated_notes);
    }

    public function test_audio_without_any_key_is_saved_with_a_clear_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'mode' => 'file',
            'audio' => UploadedFile::fake()->create('a.mp3', 50, 'audio/mpeg'),
        ])->assertSessionHas('error');

        $note = Note::first();
        $this->assertSame('error', $note->status);
        $this->assertStringContainsString('No Groq API key', $note->error_message);
    }

    public function test_pasted_text_works_offline_with_fallback_engine(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'mode' => 'text',
            'transcript' => 'Machine learning lets computers learn from data. Supervised learning uses labelled examples. We should review gradient descent next week.',
        ]);

        $note = Note::first();
        $this->assertSame('completed', $note->status);
        $this->assertSame('text', $note->source_type);
        $this->assertStringStartsWith('# ', $note->generated_notes);
    }

    public function test_unsupported_and_missing_uploads_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/notes', ['mode' => 'file', 'audio' => UploadedFile::fake()->create('x.exe', 10)])
            ->assertSessionHasErrors('audio');
        $this->actingAs($user)->post('/notes', ['mode' => 'text', 'transcript' => 'short'])
            ->assertSessionHasErrors('transcript');
        $this->assertSame(0, Note::count());
    }

    public function test_users_cannot_see_or_change_other_users_notes(): void
    {
        $owner = User::factory()->create();
        $note = $this->note($owner);
        $other = User::factory()->create();

        $this->actingAs($other);
        $this->get(route('notes.show', $note))->assertNotFound();
        $this->patch(route('notes.update', $note), ['title' => 'hacked'])->assertNotFound();
        $this->delete(route('notes.destroy', $note))->assertNotFound();
        $this->postJson(route('notes.chat', $note), ['message' => 'hi'])->assertNotFound();
        $this->assertSame('Cell biology', $note->fresh()->title);
    }

    public function test_chat_answers_from_the_note_and_saves_history(): void
    {
        $this->fakeGroq('Mitochondria produce **energy**.');
        $user = $this->groqUser();
        $note = $this->note($user);

        $this->actingAs($user)->postJson(route('notes.chat', $note), ['message' => 'What makes energy?'])
            ->assertOk()
            ->assertJsonPath('message.content', 'Mitochondria produce **energy**.')
            ->assertJsonPath('message.html', "<p>Mitochondria produce <strong>energy</strong>.</p>\n");

        $this->assertSame(['user', 'assistant'], $note->chatMessages()->pluck('role')->all());
        Http::assertSent(fn ($r) => str_contains(json_encode($r->data()), 'Mitochondria produce energy for the cell'));

        $this->delete(route('notes.chat.clear', $note))->assertRedirect();
        $this->assertSame(0, $note->chatMessages()->count());
    }

    public function test_quiz_generation_scoring_and_flashcards(): void
    {
        $this->fakeGroq(json_encode(['questions' => [
            ['question' => 'What stores DNA?', 'options' => ['Nucleus', 'Ribosome', 'Wall', 'Vacuole'], 'correctAnswer' => 0, 'explanation' => 'The nucleus.'],
            ['question' => 'Powerhouse?', 'options' => ['Golgi', 'Mitochondria'], 'correctAnswer' => 'Mitochondria', 'explanation' => ''],
        ]]));
        $user = $this->groqUser();
        $note = $this->note($user);

        $this->actingAs($user)->post(route('notes.quizzes.store', $note), ['type' => 'mcq'])
            ->assertRedirect(route('notes.show', [$note, 'tab' => 'quiz']));
        $quiz = $note->quizzes()->first();
        $this->assertSame(2, $quiz->total_q);
        $this->assertSame(1, $quiz->questions[1]['correctAnswer']); // text answer mapped to its index

        $this->patchJson(route('quizzes.score', $quiz), ['score' => 2])->assertOk();
        $this->assertSame(2, $quiz->fresh()->score);
        $this->patchJson(route('quizzes.score', $quiz), ['score' => 9])->assertUnprocessable();

        // Flashcards fall back to offline cards when no provider answers.
        Http::fake(['*' => Http::response([], 500)]);
        $this->post(route('notes.quizzes.store', $note), ['type' => 'flashcard'])->assertRedirect();
        $deck = $note->quizzes()->where('quiz_type', 'flashcard')->first();
        $this->assertNotEmpty($deck->questions);
        $this->assertArrayHasKey('front', $deck->questions[0]);
    }

    public function test_note_update_regenerate_download_and_delete(): void
    {
        $this->fakeGroq();
        $user = $this->groqUser();
        $note = $this->note($user, ['audio_path' => 'audio/x.mp3']);
        Storage::disk('public')->put('audio/x.mp3', 'fake');

        $this->actingAs($user);
        $this->patch(route('notes.update', $note), ['title' => 'Renamed'])->assertRedirect();
        $this->assertSame('Renamed', $note->fresh()->title);

        $this->post(route('notes.regenerate', $note))->assertRedirect(route('notes.show', $note));
        $this->assertSame('Photosynthesis Basics', $note->fresh()->title);

        $this->get(route('notes.download', $note))->assertOk()->assertDownload('photosynthesis-basics.md');

        $this->delete(route('notes.destroy', $note))->assertRedirect(route('notes.index'));
        $this->assertModelMissing($note);
        Storage::disk('public')->assertMissing('audio/x.mp3');
    }

    public function test_api_keys_are_encrypted_masked_and_removable(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('settings.keys'), ['gemini_api_key' => 'AIzaSECRET9876'])->assertRedirect();

        $raw = DB::table('users')->where('id', $user->id)->value('gemini_api_key');
        $this->assertNotSame('AIzaSECRET9876', $raw);
        $this->assertSame('AIzaSECRET9876', $user->fresh()->gemini_api_key);

        $this->get('/settings')->assertSee('••••••••9876')->assertDontSee('AIzaSECRET9876');

        // Blank input keeps the key; the remove box clears it.
        $this->patch(route('settings.keys'), ['gemini_api_key' => ''])->assertRedirect();
        $this->assertSame('AIzaSECRET9876', $user->fresh()->gemini_api_key);
        $this->patch(route('settings.keys'), ['remove_gemini_api_key' => '1'])->assertRedirect();
        $this->assertNull($user->fresh()->gemini_api_key);
    }

    public function test_provider_fallback_order_uses_next_provider(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response(['error' => 'down'], 503),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => "# From Gemini\n\n## Overview\nWorks."]]]]],
            ]),
        ]);
        $user = User::factory()->create(['groq_api_key' => 'g', 'gemini_api_key' => 'm']);

        $this->actingAs($user)->post('/notes', ['mode' => 'text', 'transcript' => str_repeat('Some lecture content here. ', 5)]);

        $note = Note::first();
        $this->assertSame('From Gemini', $note->title);
        $this->assertStringStartsWith('Google Gemini', $note->generated_by);
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'oldpass1']);
        $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'nope', 'password' => 'newpass1', 'password_confirmation' => 'newpass1',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('settings.password'), [
            'current_password' => 'oldpass1', 'password' => 'newpass1', 'password_confirmation' => 'newpass1',
        ])->assertSessionHasNoErrors();
    }
}
