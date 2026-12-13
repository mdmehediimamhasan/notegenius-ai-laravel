<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudyController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/pricing', 'pricing')->name('pricing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Notes
    Route::get('/upload', [NoteController::class, 'create'])->name('notes.create');
    Route::get('/record', [NoteController::class, 'record'])->name('notes.record');
    Route::get('/history', [NoteController::class, 'history'])->name('notes.history');
    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::post('/notes', [NoteController::class, 'store'])->name('notes.store')->middleware('throttle:20,1');
    Route::get('/notes/{note}', [NoteController::class, 'show'])->name('notes.show');
    Route::patch('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
    Route::post('/notes/{note}/regenerate', [NoteController::class, 'regenerate'])->name('notes.regenerate');
    Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');

    // Study tools
    Route::post('/notes/{note}/chat', [StudyController::class, 'chat'])->name('notes.chat')->middleware('throttle:30,1');
    Route::delete('/notes/{note}/chat', [StudyController::class, 'clearChat'])->name('notes.chat.clear');
    Route::post('/notes/{note}/quizzes', [StudyController::class, 'generateQuiz'])->name('notes.quizzes.store');
    Route::patch('/quizzes/{quiz}', [StudyController::class, 'saveScore'])->name('quizzes.score');
    Route::delete('/quizzes/{quiz}', [StudyController::class, 'destroyQuiz'])->name('quizzes.destroy');

    // Settings
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::patch('/settings/keys', [SettingsController::class, 'updateKeys'])->name('settings.keys');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
});
