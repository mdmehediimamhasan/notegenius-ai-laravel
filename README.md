<div align="center">

# NoteGenius AI

**Record the lecture. Read the notes. Pass the quiz.**

NoteGenius turns audio, video or pasted text into clean, structured study notes, then lets you chat with each note, take quizzes and review flashcards, in English and বাংলা.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3-8BC0D0?logo=alpinedotjs&logoColor=white)
![Tests](https://img.shields.io/badge/tests-18_passing-22c55e)

**[Live demo → notegenius-laravel.onrender.com](https://notegenius-laravel.onrender.com)**

<img src="docs/screenshots/landing.jpg" alt="NoteGenius landing page" width="100%">

</div>

---

## Contents

- [Screenshots](#screenshots)
- [Features](#features)
- [How to use NoteGenius](#how-to-use-notegenius)
- [Installation](#installation)
- [Deploy for free](#deploy-for-free)
- [Getting API keys](#getting-api-keys)
- [Configuration](#configuration)
- [Troubleshooting](#troubleshooting)
- [Running the tests](#running-the-tests)
- [Tech stack](#tech-stack)
- [Project structure](#project-structure)
- [Author](#author)

---

## Screenshots

### Dashboard
Stats, a 7-day activity chart, quick actions and your most recent notes.

<img src="docs/screenshots/dashboard.jpg" alt="Dashboard" width="100%">

### A note, with its own AI chat
Structured notes on the left. On the right, a chat that answers only from this note. Ask in বাংলা and it answers in বাংলা.

<img src="docs/screenshots/note.jpg" alt="Note page with AI chat" width="100%">

<table>
  <tr>
    <td width="50%"><b>Quiz</b><br><img src="docs/screenshots/quiz.jpg" alt="Quiz"></td>
    <td width="50%"><b>Transcript</b><br><img src="docs/screenshots/transcript.jpg" alt="Transcript"></td>
  </tr>
  <tr>
    <td><b>Upload audio, video or text</b><br><img src="docs/screenshots/upload.jpg" alt="Upload"></td>
    <td><b>Record in the browser</b><br><img src="docs/screenshots/record.jpg" alt="Record"></td>
  </tr>
  <tr>
    <td><b>All notes, with search and filters</b><br><img src="docs/screenshots/notes.jpg" alt="Notes list"></td>
    <td><b>বাংলা notes</b><br><img src="docs/screenshots/note-bangla.jpg" alt="Bangla note"></td>
  </tr>
  <tr>
    <td><b>History</b><br><img src="docs/screenshots/history.jpg" alt="History"></td>
    <td><b>Settings and API keys</b><br><img src="docs/screenshots/settings.jpg" alt="Settings"></td>
  </tr>
</table>

### Light mode

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/dashboard-light.jpg" alt="Dashboard in light mode"></td>
    <td width="50%"><img src="docs/screenshots/note-light.jpg" alt="Note in light mode"></td>
  </tr>
</table>

### Mobile

<p>
  <img src="docs/screenshots/mobile-dashboard.jpg" alt="Mobile dashboard" width="280">
  &nbsp;&nbsp;
  <img src="docs/screenshots/mobile-note.jpg" alt="Mobile note" width="280">
</p>

---

## Features

| | |
|---|---|
| **Upload** | MP3, M4A, WAV, MP4, OGG, AAC, FLAC, AMR or WebM, up to 25 MB by default. Real upload progress, then each processing step. |
| **Record** | Record straight from the browser with a live waveform and live captions. The captions act as a backup transcript. |
| **Paste text** | Skip transcription and turn any transcript or text into notes. |
| **Transcription** | Groq Whisper (`whisper-large-v3-turbo`, then `whisper-large-v3`). English and বাংলা are detected automatically. |
| **AI notes** | Markdown notes with an overview, key takeaways, detailed notes, action items and open questions. |
| **Ask this note** | A chat panel beside every note that answers only from that note and its transcript. Select any text in the note and press **Ask AI** to ask about it. |
| **Quizzes** | 10 multiple-choice questions with explanations. Your score is saved. |
| **Flashcards** | 15 cards per deck. Click to flip, arrow keys to move. |
| **Export** | Download Markdown, or print a clean PDF. |
| **Reliable AI** | Providers are tried in order: Groq → Gemini → OpenRouter → Mistral. If none is reachable, a built-in offline engine still produces notes. |
| **Your own keys** | Each user can save personal API keys. They are encrypted and take priority over the server keys. |
| **Design** | Glass UI with dark and light themes, subtle background motion, and a responsive layout for phones. Motion is turned off for users who prefer reduced motion. |

---

## How to use NoteGenius

### 1. Create an account
Open the app, click **Get started**, and register with your name, email and a password.

### 2. Add an API key (one time)
Go to **Settings → AI provider keys** and paste at least a **Groq** key. Groq is needed to transcribe audio and is free to start with ([how to get one](#getting-api-keys)). The other providers are optional backups.

> If the server owner has already set keys in `.env`, you can skip this step. Settings shows "Server key in use".

### 3. Make a note
Pick one of three ways:

- **Upload**: click **New note**, drop an audio or video file, optionally give it a title, and press **Generate notes**.
- **Record**: click **Record**, press the red button and allow the microphone. Speak or play the lecture (you can pause in between), press the red button again to stop, then press **Generate notes**.
- **Paste text**: on the upload page, switch to **Paste text**, paste a transcript and press **Generate notes**.

A 1-hour lecture usually takes about a minute. When it is done, the note opens by itself.

### 4. Study the note
On the note page:

- **AI notes**: read the structured notes. Use **Copy Markdown**, **.md** to download, or **PDF** to print.
- **Transcript**: the full text of the recording, with the audio player above it.
- **Ask this note**: type a question in the chat on the right. On a phone, tap **Ask AI** at the bottom. You can also select any sentence in the note and press **Ask AI**.
- **Quiz**: press **New quiz** to get 10 questions. Pick an answer to see whether it is right and why.
- **Flashcards**: press **New deck**, then click a card to flip it and use ← → to move.

### 5. Find notes later
- **My notes** lists every note. Search by title, transcript or notes, and filter by type or status.
- **History** shows a timeline of everything you have made.
- The search bar at the top works from any page.

### Tips
- Clear audio gives the best transcript. Record close to the speaker.
- Ask the chat for things like *"Summarise this in 5 points"*, *"Explain the hardest idea simply"* or *"Give me 3 likely exam questions"*.
- Use **Regenerate** to rewrite a note with the AI again.
- The sun/moon button in the top bar switches between light and dark mode.

---

## Installation

### Requirements
- PHP 8.4 or newer, with the `sqlite3`, `mbstring`, `fileinfo` and `curl` extensions
- Composer 2
- Node.js 20 or newer, with npm

### Steps

```bash
# 1. Get the code
git clone https://github.com/mdmehediimamhasan/notegenius-ai-laravel.git
cd notegenius-ai-laravel

# 2. Install dependencies
composer install
npm install

# 3. Set up the environment
cp .env.example .env
php artisan key:generate

# 4. Create the database
touch database/database.sqlite
php artisan migrate
php artisan storage:link

# 5. Build the frontend and start the server
npm run build
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser.

While developing, run `npm run dev` in a second terminal instead of `npm run build`, so CSS and JS reload as you edit.

---

## Deploy for free

NoteGenius runs on **[Render](https://render.com)** (free web service, Docker) with a **[Neon](https://neon.com)** database (free Postgres). No credit card is needed for either.

### 1. Create the database on Neon
1. Sign up at [neon.com](https://neon.com) and create a project (choose a region, and use the matching Render region in `render.yaml`).
2. On the project dashboard, click **Connect** and copy the connection string. It looks like
   `postgresql://user:password@ep-xxxx.ap-southeast-1.aws.neon.tech/neondb?sslmode=require`

### 2. Deploy the app on Render
1. Sign up at [render.com](https://render.com) with your GitHub account and allow access to this repository.
2. Click **New → Blueprint**, pick this repository, and Render reads [`render.yaml`](render.yaml).
3. Fill in the values it asks for:
   - `DB_URL`: the Neon connection string from step 1
   - `GROQ_API_KEY` (needed for audio), and optionally `GEMINI_API_KEY`, `OPENROUTER_API_KEY`, `MISTRAL_API_KEY`
4. Click **Apply**. The first build takes about 5–10 minutes. Database tables are created automatically.
5. Open the URL Render shows (for example `https://notegenius.onrender.com`) and create your account.

Every push to `main` redeploys automatically.

### Good to know about the free plan
- The app **sleeps after 15 minutes** without visitors. The next visit takes about a minute to wake it up.
- Notes, transcripts, chats and quizzes are stored in Neon and are **kept**. Uploaded **audio files are not kept** after the app sleeps or redeploys, so the audio player disappears on older notes, but the transcript and notes stay.
- `APP_KEY` is generated by Render and the site URL is detected automatically.

---

## Getting API keys

| Provider | Used for | Where to get a key |
|---|---|---|
| **Groq** (recommended) | Audio transcription and fast note generation | [console.groq.com/keys](https://console.groq.com/keys) |
| Google Gemini | Notes, chat and quizzes | [aistudio.google.com/apikey](https://aistudio.google.com/apikey) |
| OpenRouter | Free fallback models | [openrouter.ai/keys](https://openrouter.ai/keys) |
| Mistral AI | Fallback provider | [console.mistral.ai/api-keys](https://console.mistral.ai/api-keys) |

You only need **one** key for text notes, and a **Groq** key for audio. Keys can be added per user in **Settings**, or for the whole server in `.env`.

---

## Configuration

All settings live in `.env`:

```env
APP_NAME=NoteGenius
APP_TIMEZONE=Asia/Dhaka

GROQ_API_KEY=            # needed for audio transcription
GEMINI_API_KEY=
OPENROUTER_API_KEY=
MISTRAL_API_KEY=

UPLOAD_MAX_MB=25
```

To change which models are used, set `GROQ_MODELS`, `GEMINI_MODELS`, `OPENROUTER_MODELS`, `MISTRAL_MODELS` or `GROQ_WHISPER_MODELS` as comma-separated lists. The defaults are in `config/services.php`.

The database is SQLite by default. To use MySQL or PostgreSQL, change the `DB_*` values in `.env` and run `php artisan migrate`.

---

## Troubleshooting

| Problem | Fix |
|---|---|
| **"This site can't be reached"** | The server is not running. Run `php artisan serve` again and open http://127.0.0.1:8000. |
| **Page has no styling** | Run `npm run build` (or keep `npm run dev` running). |
| **Upload fails for large files** | Raise `upload_max_filesize` and `post_max_size` in `php.ini` above `UPLOAD_MAX_MB`, then restart the server. Find the file with `php --ini`. |
| **Audio is not transcribed** | Add a Groq key in Settings or `.env`. Without it, recordings fall back to the browser's live captions. |
| **"cURL error 60" with Gemini** | Your network is intercepting secure connections. Try another network or a VPN. The other providers will still work. |
| **Audio does not play** | Run `php artisan storage:link`. |
| **Notes look generic** | No AI provider was reachable, so the offline engine was used. Check your keys, then press **Regenerate**. |

---

## Running the tests

```bash
php artisan test
```

18 feature tests cover registration and login, every page, the upload → transcription → notes pipeline, provider fallback order, the offline engine, chat, quizzes, flashcards, note privacy between users, and API key encryption. All AI calls are faked, so no key or network is needed.

---

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.4+ |
| Views | Blade components |
| Styling | Tailwind CSS 4 + Typography plugin |
| Interactivity | Alpine.js |
| Build | Vite |
| Database | SQLite (MySQL and PostgreSQL also work) |
| Transcription | Groq Whisper |
| AI models | Groq, Google Gemini, OpenRouter, Mistral via Laravel's HTTP client |
| Browser APIs | MediaRecorder, Web Audio, Web Speech (live captions) |

---

## Project structure

```
app/
├── Http/Controllers/
│   ├── Auth/AuthController.php     Register, login, logout
│   ├── DashboardController.php     Stats and activity chart
│   ├── NoteController.php          Upload, record, list, show, edit, regenerate, download, delete, history
│   ├── StudyController.php         Chat, quizzes, flashcards
│   └── SettingsController.php      Profile, API keys, password
├── Models/                         User, Note, ChatMessage, Quiz
└── Services/
    ├── TranscriptionService.php    Groq Whisper
    ├── AiService.php               Provider chain, prompts, offline fallback
    └── NoteProcessor.php           Audio → transcript → notes pipeline
resources/
├── views/                          Blade pages and components
├── js/app.js                       Alpine components (uploader, recorder, player, chat, quiz, flashcards)
└── css/app.css                     Theme tokens, glass UI, animations
tests/Feature/NoteGeniusTest.php
docs/screenshots/                   Images used in this README
```

---

## Author

**Mehedi Imam Hasan**: [@mdmehediimamhasan](https://github.com/mdmehediimamhasan)

This is the Laravel version of [notegenius-ai](https://github.com/mdmehediimamhasan/notegenius-ai), originally built with Next.js.
