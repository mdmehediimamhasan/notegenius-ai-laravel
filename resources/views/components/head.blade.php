@props(['title' => null])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' · NoteGenius' : 'NoteGenius · AI notes from any audio' }}</title>
<meta name="description" content="Turn lectures, meetings and recordings into structured AI notes, quizzes and flashcards.">
<script>
    document.documentElement.dataset.theme = localStorage.getItem('notegenius-theme') || 'dark';
</script>
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|noto-sans-bengali:400,600,700&display=swap" rel="stylesheet">
<script type="speculationrules">
{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":"/notes/*/download"}},{"not":{"selector_matches":"[data-no-prefetch]"}}]},"eagerness":"moderate"}]}
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
