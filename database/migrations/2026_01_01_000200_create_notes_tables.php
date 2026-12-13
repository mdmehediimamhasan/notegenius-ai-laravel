<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title')->default('Untitled Note');
            $table->string('source_type')->default('audio'); // audio | video | recording | text
            $table->string('original_file_name')->nullable();
            $table->string('audio_path')->nullable();
            $table->longText('transcript')->nullable();
            $table->longText('generated_notes')->nullable(); // Markdown
            $table->text('summary')->nullable();
            $table->string('language')->default('en');
            $table->float('duration')->nullable();
            $table->string('status')->default('pending'); // pending | transcribing | generating | completed | error
            $table->text('error_message')->nullable();
            $table->string('transcribed_by')->nullable();
            $table->string('generated_by')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained()->cascadeOnDelete();
            $table->string('role'); // user | assistant
            $table->text('content');
            $table->timestamps();
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained()->cascadeOnDelete();
            $table->string('quiz_type')->default('mcq'); // mcq | flashcard
            $table->json('questions');
            $table->unsignedInteger('score')->nullable();
            $table->unsignedInteger('total_q')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('notes');
    }
};
