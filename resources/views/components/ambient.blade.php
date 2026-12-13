{{-- Slow floating orbs and rising sparkles behind every page. Pure CSS, pointer-events off. --}}
@php
    $orbs = [
        ['left: 8%;  top: 18%; width: 22rem; height: 22rem;', '--c1: rgb(139 92 246 / 0.35); --t: 28s; --x: 60px;  --y: -40px;'],
        ['right: 6%; top: 8%;  width: 18rem; height: 18rem;', '--c1: rgb(34 211 238 / 0.25);  --t: 34s; --x: -50px; --y: 50px; --d: -8s;'],
        ['left: 40%; bottom: -6rem; width: 26rem; height: 26rem;', '--c1: rgb(236 72 153 / 0.18); --t: 40s; --x: 70px; --y: -60px; --d: -15s;'],
    ];
    // left %, size px, duration s, delay s, drift px, colour
    $sparks = [
        [6, 4, 19, 0, 30, '#c4b5fd'], [14, 3, 24, -6, -20, '#67e8f9'], [22, 5, 21, -12, 40, '#f0abfc'],
        [31, 3, 26, -3, -30, '#c4b5fd'], [39, 4, 18, -14, 20, '#67e8f9'], [47, 3, 23, -8, -40, '#c4b5fd'],
        [55, 5, 27, -18, 30, '#f0abfc'], [63, 3, 20, -2, -20, '#67e8f9'], [71, 4, 25, -11, 35, '#c4b5fd'],
        [79, 3, 22, -16, -25, '#f0abfc'], [87, 5, 28, -5, 20, '#67e8f9'], [94, 3, 19, -9, -30, '#c4b5fd'],
    ];
@endphp
<div class="ambient" aria-hidden="true">
    @foreach ($orbs as [$pos, $vars])
        <span class="orb" style="{{ $pos }} {{ $vars }}"></span>
    @endforeach
    @foreach ($sparks as [$left, $size, $t, $d, $x, $c])
        <span class="spark" style="left: {{ $left }}%; --s: {{ $size }}px; --t: {{ $t }}s; --d: {{ $d }}s; --x: {{ $x }}px; --c: {{ $c }};"></span>
    @endforeach
</div>
