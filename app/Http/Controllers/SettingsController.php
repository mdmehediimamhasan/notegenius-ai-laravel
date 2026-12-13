<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const PROVIDERS = [
        'groq' => ['name' => 'Groq', 'use' => 'Whisper transcription + fastest note generation', 'url' => 'https://console.groq.com/keys'],
        'gemini' => ['name' => 'Google Gemini', 'use' => 'Note generation, chat and quizzes', 'url' => 'https://aistudio.google.com/app/apikey'],
        'openrouter' => ['name' => 'OpenRouter', 'use' => 'Free fallback models', 'url' => 'https://openrouter.ai/keys'],
        'mistral' => ['name' => 'Mistral AI', 'use' => 'Fallback model provider', 'url' => 'https://console.mistral.ai/api-keys'],
    ];

    public function edit(Request $request): View
    {
        return view('settings', [
            'user' => $request->user(),
            'providers' => self::PROVIDERS,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $request->user()->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function updateKeys(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (User::API_KEY_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:500'];
            $rules['remove_'.$field] = ['nullable', 'boolean'];
        }
        $data = $request->validate($rules);

        $user = $request->user();
        foreach (User::API_KEY_FIELDS as $field) {
            if (! empty($data['remove_'.$field])) {
                $user->{$field} = null;
            } elseif (! empty($data[$field])) {
                // Empty input means "keep the current key".
                $user->{$field} = trim($data[$field]);
            }
        }
        $user->save();

        return back()->with('success', 'API keys saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('success', 'Password changed.');
    }
}
