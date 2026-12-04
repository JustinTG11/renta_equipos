{{-- Círculo con las iniciales del usuario. Uso: <x-avatar :usuario="$u" chico /> --}}
@props(['usuario', 'chico' => false])
@php
    $iniciales = collect(preg_split('/\s+/', trim($usuario->name)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('');
@endphp
<span {{ $attributes->class(['avatar', 'chico' => $chico, 'c'.($usuario->id % 5)]) }} aria-hidden="true">{{ $iniciales }}</span>
