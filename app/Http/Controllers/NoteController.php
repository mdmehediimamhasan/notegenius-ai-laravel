<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteProcessor;
use App\Services\TranscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NoteController extends Controller
{
    public function __construct(private NoteProcessor $processor) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'source_type' => ['nullable', Rule::in(Note::SOURCE_TYPES)],
            'status' => ['nullable', Rule::in(['pending', 'transcribing', 'generating', 'completed', 'error'])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'title'])],
        ]);

        $notes = $request->user()->notes()
            ->search($filters['search'] ?? null)
            ->when($filters['source_type'] ?? null, fn ($q, $t) => $q->where('source_type', $t))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->withCount(['chatMessages', 'quizzes'])
            ->when(($filters['sort'] ?? 'newest'), function ($q, $sort) {
                return match ($sort) {
                    'oldest' => $q->oldest(),
                    'title' => $q->orderBy('title'),
                    default => $q->latest(),
                };
            })
            ->paginate(12)
            ->withQueryString();

        return view('notes.index', compact('notes', 'filters'));
    }

    public function create(): View
    {
        return view('notes.upload', [
            'extensions' => TranscriptionService::SUPPORTED_EXTENSIONS,
            'maxMb' => (int) config('services.upload_max_mb'),
        ]);
    }

    public function record(): View
    {
        return view('notes.record');
    }

    /**
     * Create a note from an uploaded/recorded audio file or from pasted text,
     * then run transcription + note generation.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $maxKb = (int) config('services.upload_max_mb') * 1024;

        $data = $request->validate([
            'mode' => ['required', Rule::in(['file', 'text'])],
            'audio' => [
                'required_if:mode,file', 'nullable', 'file', "max:{$maxKb}",
                'extensions:'.implode(',', TranscriptionService::SUPPORTED_EXTENSIONS),
            ],
            'transcript' => ['required_if:mode,text', 'nullable', 'string', 'min:20', 'max:100000'],
            'title' => ['nullable', 'string', 'max:180'],
            'source_type' => ['nullable', Rule::in(Note::SOURCE_TYPES)],
            'client_transcript' => ['nullable', 'string', 'max:100000'],
            'duration' => ['nullable', 'numeric', 'min:0'],
        ], [
            'audio.extensions' => 'Unsupported format. Please upload '.strtoupper(implode(', ', TranscriptionService::SUPPORTED_EXTENSIONS)).'.',
            'audio.max' => 'File too large. The maximum size is '.config('services.upload_max_mb').'MB.',
            'transcript.min' => 'Please paste at least a few sentences of text.',
        ]);

        $note = new Note([
            'title' => ($data['title'] ?? null) ?: 'Untitled Note',
            'status' => 'pending',
            'duration' => $data['duration'] ?? null,
        ]);
        $note->user()->associate($request->user());

        if ($data['mode'] === 'file') {
            $file = $request->file('audio');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
            $note->original_file_name = $file->getClientOriginalName();
            $note->source_type = $data['source_type']
                ?? (str_starts_with((string) $file->getMimeType(), 'video/') || $ext === 'mp4' ? 'video' : 'audio');
            $note->audio_path = $file->storeAs('audio', Str::uuid().'.'.$ext, 'public');
            if (empty($data['title'])) {
                $note->title = Str::limit(pathinfo($note->original_file_name, PATHINFO_FILENAME), 180, '');
            }
        } else {
            $note->source_type = 'text';
            $note->transcript = trim($data['transcript'] ?? '');
            $note->transcribed_by = 'Pasted text';
        }
        $note->save();

        $this->processor->process($note, $data['client_transcript'] ?? null);

        $redirect = route('notes.show', $note);
        $message = $note->status === 'completed'
            ? 'Your AI notes are ready!'
            : 'Note saved, but processing failed: '.$note->error_message;

        if ($request->expectsJson()) {
            return response()->json([
                'note_id' => $note->id,
                'status' => $note->status,
                'message' => $message,
                'redirect' => $redirect,
            ], $note->status === 'completed' ? 201 : 422);
        }

        return redirect($redirect)->with($note->status === 'completed' ? 'success' : 'error', $message);
    }

    public function show(Request $request, Note $note): View
    {
        $this->authorizeNote($request, $note);
        $note->load(['chatMessages', 'quizzes']);

        return view('notes.show', [
            'note' => $note,
            'tab' => $request->query('tab', 'notes'),
        ]);
    }

    public function update(Request $request, Note $note): RedirectResponse|JsonResponse
    {
        $this->authorizeNote($request, $note);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'transcript' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'generated_notes' => ['sometimes', 'nullable', 'string', 'max:200000'],
            'duration' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ]);

        $note->update($data);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Note updated.');
    }

    public function regenerate(Request $request, Note $note): RedirectResponse
    {
        $this->authorizeNote($request, $note);

        $note->transcript
            ? $this->processor->generate($note)
            : $this->processor->process($note);

        return redirect()->route('notes.show', $note)->with(
            $note->status === 'completed' ? 'success' : 'error',
            $note->status === 'completed' ? 'Notes regenerated.' : 'Processing failed: '.$note->error_message,
        );
    }

    public function download(Request $request, Note $note): StreamedResponse
    {
        $this->authorizeNote($request, $note);

        $content = $note->generated_notes ?: $note->transcript ?: '';

        return response()->streamDownload(
            fn () => print ($content),
            Str::slug($note->title ?: 'note').'.md',
            ['Content-Type' => 'text/markdown; charset=UTF-8'],
        );
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        $this->authorizeNote($request, $note);
        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Note deleted.');
    }

    public function history(Request $request): View
    {
        $groups = $request->user()->notes()
            ->latest()
            ->take(200)
            ->get()
            ->groupBy(function (Note $n) {
                return match (true) {
                    $n->created_at->isToday() => 'Today',
                    $n->created_at->isYesterday() => 'Yesterday',
                    $n->created_at->gt(now()->subDays(7)) => 'This week',
                    $n->created_at->gt(now()->subDays(30)) => 'This month',
                    default => 'Older',
                };
            });

        return view('notes.history', compact('groups'));
    }
}
