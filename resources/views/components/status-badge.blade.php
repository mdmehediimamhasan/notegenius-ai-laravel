@props(['note'])
<span {{ $attributes->merge(['class' => 'badge '.$note->statusClasses()]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>{{ ucfirst($note->status) }}
</span>
