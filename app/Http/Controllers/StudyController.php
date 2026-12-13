<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Quiz;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Chat with your note" and quiz / flashcard generation.
 */
class StudyController extends Controller
{
    public function chat(Request $request, Note $note): JsonResponse
    {
        $this->authorizeNote($request, $note);
        $data = $request->validate(['message' => ['required', 'string', 'max:4000']]);

        $history = $note->chatMessages()->latest('id')->take(20)->get()->reverse()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->values()->all();

        $note->chatMessages()->create(['role' => 'user', 'content' => $data['message']]);

        $context = trim(($note->generated_notes ?? '')."\n\n".($note->transcript ? "--- ORIGINAL TRANSCRIPT ---\n".$note->transcript : ''));
        $answer = AiService::for($request->user())->chat($context, $history, $data['message']);
        $saved = $note->chatMessages()->create(['role' => 'assistant', 'content' => $answer]);

        return response()->json([
            'message' => [
                'id' => $saved->id,
                'role' => 'assistant',
                'content' => $answer,
                'html' => (string) \Illuminate\Support\Str::markdown($answer, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
            ],
        ]);
    }

    public function clearChat(Request $request, Note $note): RedirectResponse
    {
        $this->authorizeNote($request, $note);
        $note->chatMessages()->delete();

        return redirect()->route('notes.show', $note)->with('success', 'Chat cleared.');
    }

    public function generateQuiz(Request $request, Note $note): RedirectResponse
    {
        $this->authorizeNote($request, $note);
        $data = $request->validate(['type' => ['required', Rule::in(['mcq', 'flashcard'])]]);

        if (! $note->contentForAi()) {
            return back()->with('error', 'This note has no content to build a quiz from yet.');
        }

        $questions = AiService::for($request->user())->generateQuiz($note->contentForAi(), $data['type']);

        $note->quizzes()->create([
            'quiz_type' => $data['type'],
            'questions' => $questions,
            'total_q' => count($questions),
        ]);

        return redirect()->route('notes.show', [$note, 'tab' => $data['type'] === 'mcq' ? 'quiz' : 'flashcards'])
            ->with('success', $data['type'] === 'mcq' ? 'Quiz generated!' : 'Flashcards generated!');
    }

    public function saveScore(Request $request, Quiz $quiz): JsonResponse
    {
        $this->authorizeNote($request, $quiz->note);
        $data = $request->validate(['score' => ['required', 'integer', 'min:0', 'max:'.($quiz->total_q ?? 100)]]);

        $quiz->update(['score' => $data['score']]);

        return response()->json(['ok' => true]);
    }

    public function destroyQuiz(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeNote($request, $quiz->note);
        $tab = $quiz->quiz_type === 'mcq' ? 'quiz' : 'flashcards';
        $note = $quiz->note;
        $quiz->delete();

        return redirect()->route('notes.show', [$note, 'tab' => $tab])->with('success', 'Deleted.');
    }
}
