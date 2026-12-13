@props(['type'])
@php
    $map = [
        'audio' => ['music', 'bg-violet-500/15 text-violet-400'],
        'video' => ['video', 'bg-sky-500/15 text-sky-400'],
        'recording' => ['mic', 'bg-rose-500/15 text-rose-400'],
        'text' => ['text', 'bg-emerald-500/15 text-emerald-400'],
    ];
    [$icon, $classes] = $map[$type] ?? $map['text'];
@endphp
<span {{ $attributes->merge(['class' => "grid size-10 shrink-0 place-items-center rounded-xl $classes"]) }} title="{{ ucfirst($type) }}">
    <x-icon :name="$icon" :size="18" />
</span>
