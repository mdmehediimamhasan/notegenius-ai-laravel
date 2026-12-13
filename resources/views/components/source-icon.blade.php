@props(['type'])
@php
    $map = [
        'audio' => ['music', 'from-violet-500 to-indigo-500 shadow-violet-500/40'],
        'video' => ['video', 'from-sky-500 to-cyan-400 shadow-sky-500/40'],
        'recording' => ['mic', 'from-rose-500 to-pink-500 shadow-rose-500/40'],
        'text' => ['text', 'from-emerald-500 to-teal-400 shadow-emerald-500/40'],
    ];
    [$icon, $classes] = $map[$type] ?? $map['text'];
@endphp
<span {{ $attributes->merge(['class' => "grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-lg $classes"]) }} title="{{ ucfirst($type) }}">
    <x-icon :name="$icon" :size="18" />
</span>
