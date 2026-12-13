<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Users may only see and change their own notes. */
    protected function authorizeNote(Request $request, Note $note): void
    {
        abort_unless($note->user_id === $request->user()->id, 404);
    }
}
