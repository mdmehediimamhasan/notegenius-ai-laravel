# NoteGenius AI (Laravel)

NoteGenius turns audio, video or pasted text into AI-generated notes, then lets you chat with those notes and practise with quizzes and flashcards. It handles English and বাংলা.

This repository is a Laravel rewrite of [notegenius-ai](https://github.com/mdmehediimamhasan/notegenius-ai), which was built with Next.js.

## Features

- **Upload** MP3, M4A, WAV, MP4, OGG, AAC, FLAC, AMR or WebM files (up to 25 MB by default), or **paste a transcript**.
- **Record** in the browser with a live waveform and live captions. The captions are a backup transcript if Whisper fails.
- **Transcription** with Groq Whisper (`whisper-large-v3-turbo`, then `whisper-large-v3`).
- **AI notes** in Markdown: overview, key takeaways, detailed notes, action items and questions.
  - The providers are tried in this order: Groq → Gemini → OpenRouter → Mistral.
  - If none of them is reachable, a built-in offline engine still produces notes.
- **Ask AI**: a chat that answers only from the content of the note.
- **Quizzes**: 10 multiple-choice questions with explanations. Your best score is saved.
- **Flashcards**: 15 cards per deck, with keyboard navigation.
- **Your notes**: dashboard with stats and a 7-day activity chart, notes list with search and filters, a history timeline, Markdown download and a print-friendly PDF view.
- **Settings**: each user can save their own API keys. Keys are stored encrypted, and the user's keys take priority over the server keys.
- **Themes**: dark and light mode, with a responsive layout.

## Tech stack

| Layer | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.4+ |
| Views | Blade components |
| Styling | Tailwind CSS 4 with the typography plugin |
| Interactivity | Alpine.js |
| Database | SQLite by default; MySQL and PostgreSQL also work |
| AI | Groq, Google Gemini, OpenRouter, Mistral (all called through Laravel's HTTP client, no SDKs needed) |

## Getting started

```bash
git clone https://github.com/mdmehediimamhasan/notegenius-ai-laravel.git
cd notegenius-ai-laravel

composer install
npm install

cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link

npm run build          # or: npm run dev   (while developing)
php artisan serve
```

Open http://127.0.0.1:8000, create an account, and add an API key under **Settings**.

You can also set server-wide keys in `.env`. The app works without any key, but then it uses only the offline note engine and cannot transcribe audio.

```env
GROQ_API_KEY=        # needed for audio transcription
GEMINI_API_KEY=
OPENROUTER_API_KEY=
MISTRAL_API_KEY=
UPLOAD_MAX_MB=25
APP_TIMEZONE=Asia/Dhaka
```

To change the model lists, set `GROQ_MODELS`, `GEMINI_MODELS`, `OPENROUTER_MODELS`, `MISTRAL_MODELS` or `GROQ_WHISPER_MODELS` as comma-separated values (see `config/services.php`).

PHP's own upload limits must allow your files. If uploads fail, raise `upload_max_filesize` and `post_max_size` in `php.ini` above `UPLOAD_MAX_MB`.

## Tests

```bash
php artisan test
```

There are 18 feature tests. They cover:

- registration and login
- every page rendering
- upload → transcription → notes
- the fallback to browser captions and to the offline engine
- the order in which AI providers are tried
- chat, quizzes and flashcards
- users not being able to open each other's notes
- API key encryption and masking

All AI calls in the tests are faked, so no key or network is needed.

## Project structure

```
app/
  Http/Controllers/
    Auth/AuthController.php    register, login, logout
    DashboardController.php    stats and activity chart
    NoteController.php         upload, record, list, show, update, regenerate, download, delete, history
    StudyController.php        chat, quizzes, flashcards
    SettingsController.php     profile, API keys, password
  Models/                      User, Note, ChatMessage, Quiz
  Services/
    TranscriptionService.php   Groq Whisper
    AiService.php              LLM provider chain, prompts, JSON parsing, offline fallbacks
    NoteProcessor.php          pipeline: audio → transcript → notes
resources/
  views/                       Blade pages and components (components/layouts/*)
  js/app.js                    Alpine components: uploader, recorder, player, chat, quiz, flashcards
  css/app.css                  Tailwind theme (dark and light tokens)
tests/Feature/NoteGeniusTest.php
```

## Notes

- Processing runs during the request itself, so no queue worker is needed. The upload page shows the real upload progress, followed by the transcription and note-writing steps.
- Audio files are stored on the `public` disk (`storage/app/public/audio`). They are deleted together with their note.
