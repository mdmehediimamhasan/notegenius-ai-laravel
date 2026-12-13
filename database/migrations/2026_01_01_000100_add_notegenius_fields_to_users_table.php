<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            // Personal AI provider keys (stored encrypted via model casts)
            $table->text('gemini_api_key')->nullable();
            $table->text('groq_api_key')->nullable();
            $table->text('mistral_api_key')->nullable();
            $table->text('openrouter_api_key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'gemini_api_key', 'groq_api_key', 'mistral_api_key', 'openrouter_api_key']);
        });
    }
};
