<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const API_KEY_FIELDS = ['gemini_api_key', 'groq_api_key', 'mistral_api_key', 'openrouter_api_key'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'gemini_api_key',
        'groq_api_key',
        'mistral_api_key',
        'openrouter_api_key',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'gemini_api_key',
        'groq_api_key',
        'mistral_api_key',
        'openrouter_api_key',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'gemini_api_key' => 'encrypted',
            'groq_api_key' => 'encrypted',
            'mistral_api_key' => 'encrypted',
            'openrouter_api_key' => 'encrypted',
        ];
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function quizzes(): HasManyThrough
    {
        return $this->hasManyThrough(Quiz::class, Note::class);
    }

    /**
     * The user's own key for a provider, falling back to the server-wide key from .env.
     */
    public function apiKey(string $provider): ?string
    {
        $own = $this->{$provider.'_api_key'} ?? null;

        return $own ?: config("services.{$provider}.key") ?: null;
    }

    /** Masked version of a stored key for display, e.g. ••••••••abcd */
    public function maskedKey(string $provider): string
    {
        $key = $this->{$provider.'_api_key'} ?? null;

        return $key ? '••••••••'.substr($key, -4) : '';
    }
}
